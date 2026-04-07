<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';
include '../../classes/Logger.php';
include_once '../function.php';

// ------ DEBUG SWITCH ------
// Enable by calling ?debug=1
$DEBUG = isset($_GET['debug']) && ($_GET['debug'] === '1' || strtolower($_GET['debug']) === 'true');

// optional: keep mysqli from throwing warnings that break JSON output
mysqli_report(MYSQLI_REPORT_OFF);

/** Format DATETIME strings to 'Y-m-d H:i:s' or null */
function fmtDT(?string $dt): ?string {
    if (!$dt) return null;
    $t = strtotime($dt);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}

/**
 * Normalize a DB "file" field into an array of string paths.
 * Accepts: null, "", plain path, CSV string, JSON array.
 */
function normalizeFileField($raw): array {
    if ($raw === null) return [];
    $raw = trim((string)$raw);
    if ($raw === '') return [];

    // JSON array?
    $json = json_decode($raw, true);
    if (is_array($json)) {
        return array_values(array_filter(array_map('strval', $json), fn($s) => trim($s) !== ''));
    }

    // CSV?
    if (strpos($raw, ',') !== false) {
        $parts = array_map('trim', explode(',', $raw));
        return array_values(array_filter($parts, fn($s) => $s !== ''));
    }

    // Single path
    return [$raw];
}

/** Merge an array of paths into a flat unique list */
function mergeFiles(array &$target, array $files): void {
    foreach ($files as $f) {
        if ($f !== '' && !in_array($f, $target, true)) {
            $target[] = $f;
        }
    }
}

/**
 * Prepare a statement or throw a descriptive exception.
 */
function prepare_or_throw(mysqli $conn, string $sql): mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException("SQL prepare() failed: {$conn->error} | SQL: {$sql}");
    }
    return $stmt;
}

/**
 * Execute a SELECT with robust error details.
 * Returns mysqli_result. Caller must $stmt->close() after fetching.
 */
function exec_select(mysqli $conn, string $sql, string $types = '', array $params = [], bool $DEBUG = false): mysqli_stmt {
    $stmt = prepare_or_throw($conn, $sql);

    if ($types !== '' || !empty($params)) {
        // bind_param requires references
        $bindParams = [];
        $bindParams[] = $types;
        foreach ($params as $k => $v) { $bindParams[] = &$params[$k]; }
        if (!@call_user_func_array([$stmt, 'bind_param'], $bindParams)) {
            $msg = "bind_param() failed";
            if ($DEBUG) $msg .= " | types={$types} | params=" . json_encode($params);
            throw new RuntimeException($msg);
        }
    }

    if (!$stmt->execute()) {
        $msg = "execute() failed: {$stmt->error}";
        if ($DEBUG) $msg .= " | SQL: {$sql}";
        throw new RuntimeException($msg);
    }

    return $stmt; // caller will fetch + close
}

try {
    $conn = getDatabaseConnection(); // mysqli

    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php');
    if (!$username || !$acc_no) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    $logger = new Logger($conn, $username);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }

    $patientId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($patientId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid patient ID']);
        exit;
    }

    // --- Default folders ---
    $defaultFolders = ['delivery_ticket', 'swo_ticket'];

    // --- Global folders (erm_all_folder) ---
    $otherFolder = [];
    $sql = "
        SELECT id, acc_no, created_by, created_time, update_by, update_time, name
        FROM erm_all_folder
        WHERE acc_no = ?
        ORDER BY created_time ASC, id ASC
    ";
    try {
        $stmt = exec_select($conn, $sql, 'i', [$acc_no], $DEBUG);
        $rs = $stmt->get_result();
        while ($row = $rs->fetch_assoc()) {
            $otherFolder[] = [
                'id'           => (int)$row['id'],
                'acc_no'       => (int)$row['acc_no'],
                'name'         => $row['name'],
                'created_by'   => $row['created_by'],
                'created_time' => fmtDT($row['created_time']),
                'update_by'    => $row['update_by'],
                'update_time'  => fmtDT($row['update_time'])
            ];
        }
        $stmt->close();
    } catch (Throwable $e) {
        if ($DEBUG) {
            echo json_encode(['success' => false, 'stage' => 'erm_all_folder', 'message' => $e->getMessage()]);
            exit;
        }
        throw $e;
    }

    // --- Patient folders (erm_folder) ---
    $patientFolders = [];
    $sql = "
        SELECT id, acc_no, patient_id, created_by, created_time, update_by, update_time, name
        FROM erm_folder
        WHERE acc_no = ? AND patient_id = ?
        ORDER BY created_time ASC, id ASC
    ";
    try {
        $stmt = exec_select($conn, $sql, 'ii', [$acc_no, $patientId], $DEBUG);
        $rs = $stmt->get_result();
        while ($row = $rs->fetch_assoc()) {
            $otherFolder[] = [
                'id'           => (int)$row['id'],
                'acc_no'       => (int)$row['acc_no'],
                'patient_id'   => (int)$row['patient_id'],
                'name'         => $row['name'],
                'created_by'   => $row['created_by'],
                'created_time' => fmtDT($row['created_time']),
                'update_by'    => $row['update_by'],
                'update_time'  => fmtDT($row['update_time'])
            ];
        }
        $stmt->close();
    } catch (Throwable $e) {
        if ($DEBUG) {
            echo json_encode(['success' => false, 'stage' => 'erm_folder', 'message' => $e->getMessage()]);
            exit;
        }
        throw $e;
    }

    // --- Delivery Ticket files (barcode.file) ---
    // NOTE: Verify column names: table 'barcode' with fields 'file', 'acc_no', 'patient_acc', 'created_date', 'barcode'
    $deliveryFiles = [];
    $sql = "
        SELECT file
        FROM barcodes
        WHERE acc_no = ? AND patient_acc = ?
        ORDER BY created_date DESC, barcode DESC
    ";
    try {
        $stmt = exec_select($conn, $sql, 'ii', [$acc_no, $patientId], $DEBUG);
        $rs = $stmt->get_result();
        while ($row = $rs->fetch_assoc()) {
            mergeFiles($deliveryFiles, normalizeFileField($row['file']));
        }
        $stmt->close();
    } catch (Throwable $e) {
        if ($DEBUG) {
            echo json_encode(['success' => false, 'stage' => 'barcode_files', 'message' => $e->getMessage()]);
            exit;
        }
        // If barcode table/columns differ, we don't want to crash normal requests; just continue with empty list.
    }

    // --- SWO files (swo.file) ---
    // NOTE: Verify column names: table 'swo' with fields 'file', 'acc_no', 'patient_acc', 'created_date'
    $swoFiles = [];
    $sql = "
        SELECT file
        FROM swo
        WHERE acc_no = ? AND patient = ?
        ORDER BY created_date DESC
    ";
    try {
        $stmt = exec_select($conn, $sql, 'ii', [$acc_no, $patientId], $DEBUG);
        $rs = $stmt->get_result();
        while ($row = $rs->fetch_assoc()) {
            mergeFiles($swoFiles, normalizeFileField($row['file']));
        }
        $stmt->close();
    } catch (Throwable $e) {
        if ($DEBUG) {
            echo json_encode(['success' => false, 'stage' => 'swo_files', 'message' => $e->getMessage()]);
            exit;
        }
        // Same as above—fail soft.
    }

    // --- Other files (erm_files), grouped by folder_id ---
    $otherFilesByFolder = [];
    $sql = "
        SELECT id, acc_no, folder_id, patient_id, created_by, created_time, update_by, update_time, file_name
        FROM erm_files
        WHERE acc_no = ? AND patient_id = ?
        ORDER BY created_time DESC, id DESC
    ";
    try {
        $stmt = exec_select($conn, $sql, 'ii', [$acc_no, $patientId], $DEBUG);
        $rs = $stmt->get_result();
        while ($row = $rs->fetch_assoc()) {
            $folderId = (int)$row['folder_id'];
            if (!isset($otherFilesByFolder[$folderId])) {
                $otherFilesByFolder[$folderId] = [];
            }
            // Note: erm_files schema doesn’t include a file path column; we return metadata only.
            $otherFilesByFolder[$folderId][] = [
                'id'           => (int)$row['id'],
                'acc_no'       => (int)$row['acc_no'],
                'folder_id'    => $folderId,
                'patient_id'   => (int)$row['patient_id'],
                'file_name'    => $row['file_name'],
                'created_by'   => $row['created_by'],
                'created_time' => fmtDT($row['created_time']),
                'update_by'    => $row['update_by'],
                'update_time'  => fmtDT($row['update_time'])
            ];
        }
        $stmt->close();
    } catch (Throwable $e) {
        if ($DEBUG) {
            echo json_encode(['success' => false, 'stage' => 'erm_files', 'message' => $e->getMessage()]);
            exit;
        }
        throw $e;
    }

    // --- Assemble response ---
    $payload = [
        'patient_id' => $patientId,
        'acc_no'     => (int)$acc_no,
        'folders'    => [
            'default' => $defaultFolders,
            'others' => $otherFolder,
        ],
        'files'      => [
            'delivery_ticket' => $deliveryFiles,   // array of strings (paths/URLs)
            'swo_ticket'      => $swoFiles,        // array of strings (paths/URLs)
            'other'           => [
                'by_folder_id' => $otherFilesByFolder
            ],
        ],
    ];

    $logger->log("Fetched EMR (files-only for barcode/swo) for patient_id={$patientId}");

    echo json_encode(['success' => true, 'data' => $payload], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    // Global catch: include details only when debug is on
    $msg = $DEBUG
        ? ('Server error: ' . $e->getMessage())
        : 'Server error: An unexpected error occurred';
    echo json_encode([
        'success' => false,
        'message' => $msg
    ]);
}
