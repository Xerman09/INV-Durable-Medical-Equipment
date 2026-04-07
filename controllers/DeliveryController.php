<?php
session_start();
header('Content-Type: application/json');

require_once '../modules/db_connect.php'; // Adjust path if needed
require_once '../classes/DeliveryManager.php';

try {
    // Check user session
    if (!isset($_SESSION['inv_user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized user']);
        exit;
    }

    // Read JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $patientAcc = intval($input['patientAcc'] ?? 0);

    if ($action === 'insertBarcode') {
        if ($patientAcc <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid patient ID']);
            exit;
        }

        // Create DB connection
        $conn = getDatabaseConnection();
        $deliveryManager = new DeliveryManager($conn);

        // Default values for now (you can expand this)
        $category = null; // or get from form later
        $orderTakenBy = $_SESSION['inv_user_id'];
        $deliverDate = null; // optional for now
        $lastUpdateBy = $_SESSION['inv_user_id'];

        // Insert barcode
        $result = $deliveryManager->insertBarcode($category, $orderTakenBy, $patientAcc, $deliverDate, $lastUpdateBy);

        echo json_encode($result);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
