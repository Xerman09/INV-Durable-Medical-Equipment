<?php
header('Content-Type: application/json');
session_start();

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

try {
    // Check file and barcode input
    if (!isset($_POST['barcode']) || !isset($_FILES['swoFile'])) {
        throw new Exception('Missing barcode or file');
    }

    $barcode = trim($_POST['barcode']);
    $file = $_FILES['swoFile'];

    if ($barcode === '') {
        throw new Exception('Barcode cannot be empty');
    }

    // Allowed file types
    $allowedTypes = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png'
    ];

    if (!array_key_exists($file['type'], $allowedTypes)) {
        throw new Exception('Only PDF, JPG, and PNG files are allowed');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error');
    }

    // Unique filename
    $extension = $allowedTypes[$file['type']];
    $randomNumber = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $newFileName = $barcode . '_' . $randomNumber . '.' . $extension;

    // Upload directory
    $uploadDir = '../../uploads/swo_files/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $destination = $uploadDir . $newFileName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Failed to save uploaded file');
    }

    // DB connection
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    // Get username for logging
    $username = getUsername('../../signin.php');

    // Update database
    $sql = "UPDATE `swo` SET `file`=? WHERE `barcode`=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL Prepare failed: " . $conn->error);
    }

    $stmt->bind_param('ss', $newFileName, $barcode);
    if (!$stmt->execute()) {
        throw new Exception("SQL Execute failed: " . $stmt->error);
    }

    // Log activity
    $logger = new Logger($conn, $username);
    $activity = "Uploaded a file for SWO barcode: $barcode (filename: $newFileName)";
    $logger->log($activity);

    echo json_encode([
        'success' => true,
        'message' => 'File uploaded and barcode updated successfully',
        'barcode' => $barcode,
        'filename' => $newFileName
    ]);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
