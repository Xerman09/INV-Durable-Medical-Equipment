<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

require_once '../db_connect.php'; // Must return $conn (MySQLi)
require_once '../../classes/DeliveryManager.php';

try {
    // ✅ Check if barcode parameter exists
    if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
        error_log("DEBUG: Missing or empty barcode parameter");
        echo json_encode([
            'success' => false,
            'message' => 'Missing or invalid barcode parameter'
        ]);
        exit;
    }

    $barcode = trim($_GET['barcode']);
    error_log("DEBUG: API Called with barcode = " . $barcode);

    // ✅ Get DB connection (MySQLi)
    $conn = getDatabaseConnection(); // Ensure this returns MySQLi object

    // ✅ Initialize DeliveryManager
    $deliveryManager = new DeliveryManager($conn);

    $acc_no = $_SESSION['business_info']['acc_no'];
    // ✅ Fetch details from DeliveryManager
    $result = $deliveryManager->getDeliveryDetailsByBarcode($barcode, $acc_no);
    error_log("DEBUG: DeliveryManager result = " . print_r($result, true));

    if ($result) {
        echo json_encode([
            'success' => true,
            'data' => $result
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No record found for the provided barcode'
        ]);
    }

} catch (Exception $e) {
    error_log("DEBUG: Exception occurred = " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
