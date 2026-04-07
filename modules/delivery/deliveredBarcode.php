<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once '../db_connect.php'; // Adjust path

session_start();

    $conn = getDatabaseConnection(); // Ensure this returns MySQLi object
    $lastUpdatedBy = isset($_SESSION['id']) ? $_SESSION['id'] : '6';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid Request Method');
    }

    // Get barcode
    $barcode = $_POST['barcode'] ?? null;
    if (!$barcode) {
        parse_str(file_get_contents("php://input"), $parsed);
        $barcode = $parsed['barcode'] ?? null;
    }

    if (!$barcode) {
        throw new Exception('Missing barcode');
    }

    // ✅ Prepare values
    $deliverDate = date('Y-m-d H:i:s');
    $updatedDate = $deliverDate;

    // ✅ SQL Update
    $sql = "UPDATE barcodes 
            SET status = 'Delivered', 
                deliver_date = ?, 
                updated = ?, 
                last_update_by = ? 
            WHERE barcode = ?";

    if (!$conn) {
        throw new Exception('Database connection failed');
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param('ssis', $deliverDate, $updatedDate, $lastUpdatedBy, $barcode);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    echo json_encode([
        'success' => true,
        'deliver_date' => $deliverDate
    ]);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
