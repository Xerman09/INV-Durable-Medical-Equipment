<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../db_connect.php';
$conn = getDatabaseConnection();

include_once '../function.php';
$acc_no = acc_no('../../signin.php');

require_once '../../classes/Logger.php';
$username = $_SESSION['inv_user_id'] ?? 'unknown';

// Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Validate
if (!isset($data['patientAcc'])) {
    echo json_encode(['success' => false, 'error' => 'Missing patient ID.']);
    exit;
}

$patientId = (int) $data['patientAcc'];

try {
    // Insert new barcode record into swo table
    $createdDate = date('Y-m-d H:i:s'); // current timestamp

    $stmt = $conn->prepare("INSERT INTO swo (acc_no, patient, created_by, created_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $acc_no, $patientId, $username, $createdDate);

    if (!$stmt->execute()) {
        throw new Exception("Failed to insert: " . $stmt->error);
    }

    $newBarcode = $stmt->insert_id;
    $stmt->close();

    // Log the activity
    $logger = new Logger($conn, $username);
    $logger->log("Created new SWO barcode: {$newBarcode} for patient: {$patientId}");

    echo json_encode(['success' => true, 'barcode' => $newBarcode]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
