<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

// ✅ Ensure acc_no exists in session
if (!isset($_SESSION['business_info']['acc_no'])) {
    $response['message'] = 'Unauthorized: acc_no missing from session';
    echo json_encode($response);
    exit;
}

$acc_no = $_SESSION['business_info']['acc_no'];

try {
    // ✅ Build query based on acc_no
    if ($acc_no === '1') {
        $sql = "SELECT `id`, `bundle_id`, `acc_no`, `code`, `desc`, `option`, `criteria_1`, `criteria_2` 
                FROM `swo_bundle_item`";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT `id`, `bundle_id`, `acc_no`, `code`, `desc`, `option`, `criteria_1`, `criteria_2` 
                FROM `swo_bundle_item` WHERE `acc_no` = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $acc_no);
    }

    if (!$stmt) {
        $response['message'] = 'Prepare failed: ' . $conn->error;
        echo json_encode($response);
        exit;
    }

    // ✅ Execute query
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }

        $response['success'] = true;
        $response['data'] = $items;
        $response['message'] = count($items) > 0 ? 'Items fetched successfully' : 'No items found';
    } else {
        $response['message'] = 'Query execution failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
