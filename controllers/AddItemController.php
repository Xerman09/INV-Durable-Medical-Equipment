<?php
session_start();
header('Content-Type: application/json');

require_once '../modules/db_connect.php';
require_once '../classes/DeliveryManager.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
try {
    if (!isset($_SESSION['inv_user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized user']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $barcode = intval($input['barcode'] ?? 0);
    $qty = intval($input['qty'] ?? 0);
    $hcpc = trim($input['hcpc'] ?? '');
    $description = trim($input['description'] ?? '');
    $itemOption = trim($input['option'] ?? '');
    $billed = isset($input['billed']) ? floatval($input['billed']) : 0.00;
    $tax = isset($input['tax']) ? floatval($input['tax']) : 0.00;

    // Validate input
    if ($barcode <= 0 || $qty <= 0 || empty($hcpc) || empty($description)) {
        echo json_encode(['success' => false, 'error' => 'Missing or invalid data']);
        exit;
    }

    $conn = getDatabaseConnection();
    $deliveryManager = new DeliveryManager($conn);

    // Insert item
    $result = $deliveryManager->insertBarcodeItem($barcode, $qty, $hcpc, $description, $itemOption, $billed, $tax);
    echo json_encode($result);
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
