<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../db_connect.php';

$response = [
    'success' => false,
    'items' => [],
    'error' => ''
];

try {
    $conn = getDatabaseConnection();

    if (!isset($_GET['barcode']) || !is_numeric($_GET['barcode'])) {
        throw new Exception("Missing or invalid 'barcode' parameter.");
    }

    $barcode = intval($_GET['barcode']);

    $stmt = $conn->prepare("SELECT id, barcode, code, `desc`, `option`, criteria_1 , criteria_2 FROM swo_items WHERE barcode = ?");
    $stmt->bind_param("i", $barcode);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $response['success'] = true;
    $response['items'] = $items;

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
