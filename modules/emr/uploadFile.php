<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once '../db_connect.php';
require_once '../../classes/Logger.php';
require_once '../function.php';

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Sanitize a filename base (no extension). */
function sanitize_filename_base(string $name): string
{
    $name = pathinfo(basename($name), PATHINFO_FILENAME);
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? '';
    $name = preg_replace('/_+/', '_', $name) ?? '';
    $name = trim($name, '._');
    if ($name === '')
        $name = 'file';
    if (strlen($name) > 150)
        $name = substr($name, 0, 150);
    return $name;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new RuntimeException('Method Not Allowed');
    }

    $conn = getDatabaseConnection(); // mysqli
    if ($conn->connect_error) {
        throw new RuntimeException('DB connection failed: ' . $conn->connect_error);
    }

    $username = getUsername('../../signin.php');
    $acc_no = acc_no('../../signin.php'); // int
    if (!$username || !$acc_no) {
        throw new RuntimeException('Unauthorized access');
    }

    // Validate inputs
    $folderIdStr = trim((string) ($_POST['id'] ?? ''));
    if ($folderIdStr === '' || !ctype_digit($folderIdStr)) {
        throw new RuntimeException('Folder id is required.');
    }
    $folderId = (int) $folderIdStr;

    if (!isset($_FILES['swoFile']) || $_FILES['swoFile']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['swoFile']['error'] ?? -1;
        throw new RuntimeException('Upload failed (error code ' . $err . ').');
    }

    // Validate file type & size
    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
    $maxBytes = 20 * 1024 * 1024; // 20 MB

    $origName = $_FILES['swoFile']['name'] ?? 'file';
    $size = (int) ($_FILES['swoFile']['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        throw new RuntimeException('Invalid file size. Max 20MB.');
    }

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Only PDF, JPG, JPEG, PNG are allowed.');
    }

    // Detect true mime type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $tmpPath = $_FILES['swoFile']['tmp_name'];
    $mime = $finfo->file($tmpPath) ?: 'application/octet-stream';

    $allowedMime = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];
    if (!in_array($mime, $allowedMime, true)) {
        throw new RuntimeException('File type not allowed.');
    }

    // Figure out folder scope
    $patientId = null;
    $isPatientFolder = false;

    $stmt = $conn->prepare("SELECT patient_id FROM erm_folder WHERE id = ?");
    $stmt->bind_param('i', $folderId);
    $stmt->execute();
    $stmt->bind_result($patientIdVal);
    if ($stmt->fetch()) {
        $isPatientFolder = true;
        $patientId = (int) $patientIdVal;
    } else {
        $patientId = $_GET['patient_id'] ?? $patientId;
    }
    $stmt->close();

    if (!$isPatientFolder) {
        $stmt = $conn->prepare("SELECT id FROM erm_all_folder WHERE id = ?");
        $stmt->bind_param('i', $folderId);
        $stmt->execute();
        $stmt->bind_result($dummy);
        $existsAll = $stmt->fetch();
        $stmt->close();

        if (!$existsAll) {
            throw new RuntimeException('Folder not found.');
        }
    }

    // Build storage path
    $baseDir = dirname(__DIR__, 2) . '/uploads/files';
    $safeAcc = (int) $acc_no;

    if ($isPatientFolder) {
        $subDir = $baseDir . '/' . $safeAcc . '/patient/' . $patientId . '/' . $folderId . '/';
    } else {
        $subDir = $baseDir . '/' . $safeAcc . '/all/' . $folderId . '/';
    }

    if (!is_dir($subDir) && !mkdir($subDir, 0775, true)) {
        throw new RuntimeException('Failed to create storage directory.');
    }

    // Build file name with datetime suffix (used both for storage and DB)
    $ts = date('Ymd_His');
    $base = sanitize_filename_base($origName);
    $finalName = $base . '_' . $ts . '.' . $ext;
    $destPath = $subDir . $finalName;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    // Insert into `erm_files`
    $createdAt = now();
    $pid = $_GET['patient_id'] ?? $patientId;

    $stmt = $conn->prepare("
        INSERT INTO erm_files
        (acc_no, folder_id, patient_id, file_name, created_by, created_time, update_by, update_time)
        VALUES (?, ?, ?, ?, ?, ?, NULL, NULL)
    ");
    $stmt->bind_param(
        'iiisss',
        $safeAcc,
        $folderId,
        $pid,
        $finalName,  // same as stored name
        $username,
        $createdAt
    );
    if (!$stmt->execute()) {
        @unlink($destPath);
        throw new RuntimeException('DB insert failed: ' . $stmt->error);
    }
    $newId = (int) $stmt->insert_id;
    $stmt->close();

    // Log activity
    $logger = new Logger($conn, $username);
    $scope = $isPatientFolder ? "patient_id={$patientId}" : "all-patient";
    $logger->log("Uploaded file to erm_files (id=$newId) folder_id={$folderId} ($scope) file='{$finalName}' original='{$origName}'");

    echo json_encode([
        'success' => true,
        'message' => 'File uploaded successfully.',
        'data' => [
            'id' => $newId,
            'acc_no' => $safeAcc,
            'folder_id' => $folderId,
            'patient_id' => $pid,
            'file_name' => $finalName,   // same as stored file name
            'created_by' => $username,
            'created_at' => $createdAt
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
