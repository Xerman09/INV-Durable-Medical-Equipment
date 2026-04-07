<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$barcode = isset($data['barcode']) ? trim($data['barcode']) : '';
$tax_value = isset($data['tax_value']) ? floatval($data['tax_value']) : null;

if (empty($barcode) || $tax_value === null) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$conn = getDatabaseConnection();

$query = "UPDATE barcodes SET tax_value = ? WHERE barcode = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => $conn->error]);
    exit;
}

$stmt->bind_param("ds", $tax_value, $barcode);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
