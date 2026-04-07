<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';
include '../../classes/Logger.php';
include_once '../function.php';

function now(): string { return date('Y-m-d H:i:s'); }

/**
 * Ensure `name` column exists on the given table.
 */
function ensureNameColumn(mysqli $conn, string $table, string $afterCol): void {
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'name'");
    if ($res && $res->num_rows === 0) {
        $after = preg_replace('/[^a-zA-Z0-9_]/', '', $afterCol) ?: 'id';
        $sql = "ALTER TABLE `$table` ADD COLUMN `name` VARCHAR(255) NOT NULL AFTER `$after`";
        if (!$conn->query($sql)) {
            throw new RuntimeException("Failed adding `name` column to `$table`: " . $conn->error);
        }
    }
    $res && $res->free();
}

/** Ensure a unique composite index exists (best-effort). */
function ensureUniqueIndex(mysqli $conn, string $table, string $indexName, array $cols): void {
    $idxRes = $conn->query(
        "SHOW INDEX FROM `$table` WHERE Key_name = '".$conn->real_escape_string($indexName)."'"
    );
    $exists = $idxRes && $idxRes->num_rows > 0;
    $idxRes && $idxRes->free();

    if (!$exists) {
        $colsSql = implode('`, `', array_map(fn($c) => str_replace('`','',$c), $cols));
        $sql = "CREATE UNIQUE INDEX `$indexName` ON `$table` (`$colsSql`)";
        $conn->query($sql); // best-effort; app-side checks still run
    }
}

/** ALL-PATIENT scope: exists if (acc_no, name). */
function folderAllExists(mysqli $conn, int $acc_no, string $name): bool {
    $sql = "SELECT 1 FROM erm_all_folder WHERE acc_no = ? AND name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $acc_no, $name);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

/** PATIENT scope: exists if (acc_no, patient_id, name). */
function folderPatientExists(mysqli $conn, int $acc_no, int $patientId, string $name): bool {
    $sql = "SELECT 1 FROM erm_folder WHERE acc_no = ? AND patient_id = ? AND name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iis', $acc_no, $patientId, $name);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

/** PATIENT scope: also treat (acc_no, name) as unique across any patient. */
function folderPatientExistsByAccNoName(mysqli $conn, int $acc_no, string $name): bool {
    $sql = "SELECT 1 FROM erm_folder WHERE acc_no = ? AND name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $acc_no, $name);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

/** Respond helper with status. */
function respond(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $conn = getDatabaseConnection(); // mysqli

    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php');
    if (!$username || !$acc_no) {
        respond(401, ['success' => false, 'message' => 'Unauthorized access']);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
    }

    // Accept JSON or form-encoded
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;
    $payload = $isJson
        ? (json_decode(file_get_contents('php://input') ?: '{}', true) ?? [])
        : $_POST;

    $allPatient = !empty($payload['allPatient']);
    $folderName = trim((string)($payload['folderName'] ?? ''));

    if ($folderName === '') {
        respond(422, ['success' => false, 'message' => 'Folder name is required.']);
    }
    if (mb_strlen($folderName) > 255) {
        respond(422, ['success' => false, 'message' => 'Folder name must be 255 characters or fewer.']);
    }

    $patientId  = isset($payload['patientId']) ? (int)$payload['patientId'] : 0;
    if (!$allPatient && $patientId <= 0) {
        respond(422, ['success' => false, 'message' => 'Missing/invalid patientId for patient-specific folder']);
    }

    $created_time = now();
    $logger = new Logger($conn, $username);

    // Ensure schema bits exist
    ensureNameColumn($conn, 'erm_all_folder', 'acc_no');
    ensureNameColumn($conn, 'erm_folder', 'patient_id');

    // Unique indexes (best-effort)
    ensureUniqueIndex($conn, 'erm_all_folder', 'uniq_accno_name', ['acc_no', 'name']);
    ensureUniqueIndex($conn, 'erm_folder', 'uniq_accno_name_any_patient', ['acc_no', 'name']);
    // (Optionally keep the more specific index too)
    ensureUniqueIndex($conn, 'erm_folder', 'uniq_accno_patient_name', ['acc_no', 'patient_id', 'name']);

    if ($allPatient) {
        // Duplicate check in ALL-PATIENT table
        if (folderAllExists($conn, (int)$acc_no, $folderName)) {
            respond(409, [
                'success' => false,
                'message' => 'Folder already exists for this account (ALL-PATIENT scope).',
                'data'    => ['scope' => 'all', 'acc_no' => (int)$acc_no, 'name' => $folderName]
            ]);
        }

        $stmt = $conn->prepare("
            INSERT INTO erm_all_folder (acc_no, created_by, created_time, name)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param('isss', $acc_no, $username, $created_time, $folderName);
        $stmt->execute();
        $newId = (int)$stmt->insert_id;
        $stmt->close();

        $logger->log("Added ALL-PATIENT folder (ID: $newId) acc_no=$acc_no name='$folderName'");

        respond(200, [
            'success' => true,
            'data' => [
                'scope' => 'all',
                'id' => $newId,
                'acc_no' => (int)$acc_no,
                'name' => $folderName
            ]
        ]);
    }

    // PATIENT-specific
    // A) NEW: also block if same name already exists in erm_all_folder for this acc_no
    if (folderAllExists($conn, (int)$acc_no, $folderName)) {
        respond(409, [
            'success' => false,
            'message' => 'Folder name conflicts with an ALL-PATIENT folder for this account.',
            'data'    => [
                'scope' => 'patient',
                'acc_no' => (int)$acc_no,
                'name' => $folderName
            ]
        ]);
    }

    // B) Block duplicates by (acc_no, name) across ANY patient
    if (folderPatientExistsByAccNoName($conn, (int)$acc_no, $folderName)) {
        respond(409, [
            'success' => false,
            'message' => 'Folder name already exists for this account (across patients).',
            'data'    => [
                'scope' => 'patient',
                'acc_no' => (int)$acc_no,
                'name' => $folderName
            ]
        ]);
    }

    // C) (Optional) also block exact duplicate by (acc_no, patient_id, name)
    if (folderPatientExists($conn, (int)$acc_no, $patientId, $folderName)) {
        respond(409, [
            'success' => false,
            'message' => 'Folder already exists for this patient and account.',
            'data'    => [
                'scope' => 'patient',
                'acc_no' => (int)$acc_no,
                'patient_id' => $patientId,
                'name' => $folderName
            ]
        ]);
    }

    $stmt = $conn->prepare("
        INSERT INTO erm_folder (acc_no, patient_id, created_by, created_time, name)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iisss', $acc_no, $patientId, $username, $created_time, $folderName);
    $stmt->execute();
    $newId = (int)$stmt->insert_id;
    $stmt->close();

    $logger->log("Added PATIENT folder (ID: $newId) acc_no=$acc_no patient_id=$patientId name='$folderName'");

    respond(200, [
        'success' => true,
        'data' => [
            'scope' => 'patient',
            'id' => $newId,
            'acc_no' => (int)$acc_no,
            'patient_id' => $patientId,
            'name' => $folderName
        ]
    ]);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
