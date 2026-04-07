<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../db_connect.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // ✅ Validate input
    if (!isset($_GET['barcode_id']) || !is_numeric($_GET['barcode_id'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid or missing barcode_id'
        ]);
        exit;
    }

    $barcodeId = intval($_GET['barcode_id']);

    // ✅ Count total files for pagination (optional)
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM barcode_file WHERE barcode_id = ?");
    $countStmt->bind_param("i", $barcodeId);
    $countStmt->execute();
    $countResult = $countStmt->get_result()->fetch_assoc();
    $totalFiles = $countResult['total'];

    // ✅ Fetch all files for given barcode_id
    $stmt = $conn->prepare("SELECT * FROM barcode_file WHERE barcode_id = ?");
    $stmt->bind_param("i", $barcodeId);
    $stmt->execute();
    $result = $stmt->get_result();

    $files = [];
    while ($row = $result->fetch_assoc()) {
        // Optional: Generate file URL if stored in a directory
        if (!empty($row['file'])) {
            $row['file_url'] = '/dm3/uploads/barcode_files/' . $row['file']; // Adjust path as needed
        }
        $files[] = $row;
    }

    echo json_encode([
        'success' => true,
        'barcode_id' => $barcodeId,
        'total' => $totalFiles,
        'files' => $files
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
