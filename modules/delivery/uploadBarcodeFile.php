<?php
header('Content-Type: application/json');
include '../db_connect.php';

try {
    // Validate required fields
    if (!isset($_POST['barcode']) || !isset($_FILES['barcodeFile'])) {
        throw new Exception('Missing barcode or file');
    }

    $barcode = trim($_POST['barcode']);
    $file = $_FILES['barcodeFile'];

    if ($barcode === '') {
        throw new Exception('Barcode cannot be empty');
    }

    // Allowed file types
    $allowedTypes = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!array_key_exists($file['type'], $allowedTypes)) {
        throw new Exception('Only PDF, JPG, and PNG files are allowed');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error');
    }

    // Generate unique filename
    $extension = $allowedTypes[$file['type']];
    $randomNumber = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $newFileName = $barcode . '_' . $randomNumber . '.' . $extension;

    // Upload directory
    $uploadDir = '../../uploads/barcode_files/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $destination = $uploadDir . $newFileName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Failed to save uploaded file');
    }

    // Update database
    $conn = getDatabaseConnection();
    $sql = "UPDATE `barcodes` SET `file`=? WHERE `barcode`=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL Prepare failed: " . $conn->error);
    }

    $stmt->bind_param('ss', $newFileName, $barcode);

    if (!$stmt->execute()) {
        throw new Exception("SQL Execute failed: " . $stmt->error);
    }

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
?>
