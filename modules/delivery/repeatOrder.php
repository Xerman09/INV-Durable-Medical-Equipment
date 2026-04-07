<?php
header('Content-Type: application/json');
session_start();

require_once '../../modules/db_connect.php'; // Adjust path if needed
require_once '../../classes/DeliveryManager.php';
require_once '../../classes/Logger.php';


try {
    // ✅ Read raw input
    $rawInput = file_get_contents('php://input');
    $conn = getDatabaseConnection(); // Ensure this returns MySQLi object

    if (!$rawInput) {
        echo json_encode(['success' => false, 'error' => 'No input data received']);
        exit;
    }

    // ✅ Decode JSON
    $input = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'error' => 'Invalid JSON format']);
        exit;
    }

    // ✅ Validate parameters
    if (!isset($input['barcode']) || !isset($input['patientAcc'])) {
        echo json_encode(['success' => false, 'error' => 'Missing parameters: barcode and patientAcc required']);
        exit;
    }

    $barcode = intval($input['barcode']);
    $patientAcc = intval($input['patientAcc']);

    // ✅ Validate session username
    $username = $_SESSION['username'] ?? null;
    if (!$username) {
        echo json_encode(['success' => false, 'error' => 'User not authenticated']);
        exit;
    }

    // ✅ Initialize classes
    $deliveryManager = new DeliveryManager($conn);
    $logger = new Logger($conn, $username);

    // ✅ Repeat order
    $result = $deliveryManager->repeatOrder($barcode, $patientAcc);

    // ✅ Log activity if success
    if ($result['success']) {
        $activity = "Repeated order from Barcode {$barcode} to new Barcode {$result['newBarcode']} for Patient {$patientAcc}";
        $logger->log($activity);
    }

    // ✅ Send response
    echo json_encode($result);
} catch (Throwable $e) {
    // ✅ Catch any unhandled errors and return as JSON
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
