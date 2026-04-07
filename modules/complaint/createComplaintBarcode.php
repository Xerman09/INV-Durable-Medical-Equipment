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

// Validate input
if (!isset($data['patientAcc'])) {
    echo json_encode(['success' => false, 'error' => 'Missing patient ID.']);
    exit;
}

$patientId = (int) $data['patientAcc'];

try {
    // Prepare data
    $datetimeReceived = date('Y-m-d H:i:s'); // current timestamp
    $employeeReceiving = $username; // user from session

    // Insert new record into complaint table
    $stmt = $conn->prepare("
        INSERT INTO complaint (acc_no, patient_id, datetime_received, employee_receiving_concern)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("iiss", $acc_no, $patientId, $datetimeReceived, $employeeReceiving);

    if (!$stmt->execute()) {
        throw new Exception("Failed to insert: " . $stmt->error);
    }

    // The new barcode is the auto-increment ID
    $newBarcode = $stmt->insert_id;
    $stmt->close();

    // Log the activity
    $logger = new Logger($conn, $username);
    $logger->log("Created new Complaint barcode: {$newBarcode} for patient: {$patientId}");

    echo json_encode(['success' => true, 'barcode' => $newBarcode]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
