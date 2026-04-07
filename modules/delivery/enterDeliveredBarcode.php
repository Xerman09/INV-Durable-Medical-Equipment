<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php'; // Database connection
include '../../classes/Logger.php'; // Path to your Logger class

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection(); // Ensure this returns MySQLi object

// ✅ Check if user is authenticated
if (!isset($_SESSION['business_info']['acc_no']) || !isset($_SESSION['username'])) {
    $response['message'] = 'Unauthorized access';
    echo json_encode($response);
    exit;
}

$username = $_SESSION['username']; // Assuming you store username in session
$logger = new Logger($conn, $username);

// ✅ Decode JSON input
$input = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_array($input)) {
    $barcode = trim($input['barcode'] ?? '');
    $delivery_date = trim($input['delivery_date'] ?? '');
    $status = trim($input['status'] ?? '');
    $delivered_by = trim($input['delivered_by'] ?? '');
    $delivery_truck = trim($input['delivery_truck'] ?? '');
    $acc_no = intval($_SESSION['business_info']['acc_no']);

    if (empty($barcode)) {
        $response['message'] = 'Barcode is required';
        echo json_encode($response);
        exit;
    }

    // ✅ Validate barcode format
    if (!preg_match('/^[a-zA-Z0-9\-]+$/', $barcode)) {
        $response['message'] = 'Invalid barcode format';
        echo json_encode($response);
        exit;
    }

    // ✅ Whitelist status
    $allowedStatuses = ['DELIVERED', 'PENDING', 'IN-TRANSIT', 'CANCELLED'];
    if (!in_array($status, $allowedStatuses)) {
        $response['message'] = 'Invalid status value';
        echo json_encode($response);
        exit;
    }

    $sql = "UPDATE `barcodes` 
            SET `deliver_date` = ?, `delivered_by` = ?, `delivery_truck` = ?, `status` = ?";

    if ($acc_no === 1) {
        $sql .= " WHERE `barcode` = ?";
    } else {
        $sql .= " WHERE `barcode` = ? AND `acc_no` = ?";
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("DB Prepare failed: " . $conn->error);
        $response['message'] = 'Internal server error';
        echo json_encode($response);
        exit;
    }

    if ($acc_no === 1) {
        $stmt->bind_param("sssss", $delivery_date, $delivered_by, $delivery_truck, $status, $barcode);
    } else {
        $stmt->bind_param("ssssss", $delivery_date, $delivered_by, $delivery_truck, $status, $barcode, $acc_no);
    }

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $response['success'] = true;
            $response['message'] = 'Update successful';

            // ✅ Log the activity
            $logger->log("Updated barcode {$barcode} with delivery date {$delivery_date}, status {$status}");
        } else {
            $response['message'] = 'No matching record or no changes made';
        }
    } else {
        error_log("DB Execute failed: " . $stmt->error);
        $response['message'] = 'Internal server error';
    }

    $stmt->close();
} else {
    $response['message'] = 'Invalid request';
}

echo json_encode($response);
