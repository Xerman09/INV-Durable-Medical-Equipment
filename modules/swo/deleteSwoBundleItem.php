<?php
header('Content-Type: application/json');
session_start();

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data['id'] ?? 0);

if ($id <= 0) {
    $response['message'] = 'Invalid item ID';
    echo json_encode($response);
    exit;
}

$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

try {
    $sql = "DELETE FROM swo_bundle_item WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'SWO bundle item deleted successfully';

        // Activity Log
        $logger = new Logger($conn, $username);
        $activity = "Deleted SWO bundle item with ID $id (Account: $acc_no)";
        $logger->log($activity);
    } else {
        $response['message'] = 'Delete failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
