<?php
header('Content-Type: application/json');
session_start();

require_once '../modules/db_connect.php';
require_once '../classes/DeliveryManager.php';

$response = [
    'success' => false,
    'data' => null,
    'error' => null
];

try {
    // Validate ID
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception('Invalid or missing ID.');
    }

    $id = intval($_GET['id']);
    $patientAcc = isset($_GET['patient_acc']) && is_numeric($_GET['patient_acc']) ? intval($_GET['patient_acc']) : null;

    // Get DB connection
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // DeliveryManager instance
    $deliveryManager = new DeliveryManager($conn);

    // Fetch barcode info
    $result = $deliveryManager->getBarcodeInfo($id, $patientAcc);

    if ($result && isset($result['success']) && $result['success'] && !empty($result['data'])) {
        $response['success'] = true;
        $response['data'] = $result['data'];
    } else {
        $response['error'] = $result['error'] ?? 'No record found.';
    }

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

// Return JSON response
echo json_encode($response);
exit;
