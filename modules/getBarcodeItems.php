<?php
header('Content-Type: application/json');
session_start();

require_once '../modules/db_connect.php'; // adjust the path as needed
require_once '../classes/DeliveryManager.php';

try {
    // Validate barcode
    if (!isset($_GET['barcode']) || !is_numeric($_GET['barcode'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid barcode provided'
        ]);
        exit;
    }

    $barcode = intval($_GET['barcode']);

    // Database connection
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // Create DeliveryManager instance
    $deliveryManager = new DeliveryManager($conn);

    // Fetch items by barcode
    $result = $deliveryManager->getItemsByBarcode($barcode);

    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'items' => $result['data']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => $result['error']
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
