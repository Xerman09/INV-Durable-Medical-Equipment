<?php
header('Content-Type: application/json');
session_start();
include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);

// Sanitize and validate inputs
$id = intval($data['id'] ?? 0);
$code = trim($data['code'] ?? '');
$desc = trim($data['desc'] ?? '');
$option = trim($data['option'] ?? '');
$criteria_1 = trim($data['criteria_1'] ?? '');
$criteria_2 = trim($data['criteria_2'] ?? '');

if ($id <= 0) {
    $response['message'] = 'Invalid item ID';
    echo json_encode($response);
    exit;
}

// Get username and acc_no
$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

try {
    $sql = "UPDATE swo_bundle_item 
            SET code = ?, `desc` = ?, `option` = ?, criteria_1 = ?, criteria_2 = ?
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $code, $desc, $option, $criteria_1, $criteria_2, $id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'SWO Bundle Item updated successfully';

        // Log the update action
        $logger = new Logger($conn, $username);
        $activity = "Updated SWO Bundle Item (ID: $id, Code: $code)";
        $logger->log($activity);
    } else {
        $response['message'] = 'Update failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
