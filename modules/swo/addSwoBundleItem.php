<?php
session_start();
header('Content-Type: application/json');

require_once '../db_connect.php';
require_once '../../classes/Logger.php';
require_once '../function.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

// ✅ Validate session
$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

if (!$username || !$acc_no) {
    $response['message'] = 'Unauthorized access';
    echo json_encode($response);
    exit;
}

$logger = new Logger($conn, $username);

// ✅ Decode and sanitize input
$data = json_decode(file_get_contents("php://input"), true);
$bundle_id = trim($data['bundle_id'] ?? '');
$code = trim($data['code'] ?? '');
$desc = trim($data['desc'] ?? '');
$option = trim($data['option'] ?? 'PURCHASE');
$criteria_1 = trim($data['criteria_1'] ?? '');
$criteria_2 = trim($data['criteria_2'] ?? '');

if (empty($bundle_id) || empty($code) || empty($desc)) {
    $response['message'] = 'Bundle ID, Code, and Description are required.';
    echo json_encode($response);
    exit;
}

try {
    $sql = "INSERT INTO swo_bundle_item (`bundle_id`, `acc_no`, `code`, `desc`, `option`, `criteria_1`, `criteria_2`) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $response['message'] = 'DB prepare failed: ' . $conn->error;
        echo json_encode($response);
        exit;
    }

    $stmt->bind_param("sssssss", $bundle_id, $acc_no, $code, $desc, $option, $criteria_1, $criteria_2);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'SWO bundle item added successfully';
        $response['data'] = [
            'id' => $stmt->insert_id,
            'bundle_id' => $bundle_id,
            'code' => $code,
            'desc' => $desc,
            'option' => $option,
            'criteria_1' => $criteria_1,
            'criteria_2' => $criteria_2
        ];

        // ✅ Log activity
        $activity = "Added SWO bundle item (Code: $code) to bundle ID: $bundle_id";
        $logger->log($activity);
    } else {
        $response['message'] = 'Insert failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
