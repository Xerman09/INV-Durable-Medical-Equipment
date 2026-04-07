<?php
header('Content-Type: application/json');
require_once '../db_connect.php';

$conn = getDatabaseConnection();

$barcode = $_POST['barcode'] ?? '';
$route = $_POST['route'] ?? '';

if ($barcode === '') {
    echo json_encode(['success' => false, 'message' => 'No barcode provided']);
    exit;
}

$stmt = $conn->prepare("UPDATE `barcodes` SET `route` = ? WHERE `barcode` = ?");
$stmt->bind_param("si", $route, $barcode);
$success = $stmt->execute();

echo json_encode(['success' => $success]);
?>
