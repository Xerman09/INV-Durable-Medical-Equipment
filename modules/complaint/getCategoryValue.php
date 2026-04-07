<?php
header('Content-Type: application/json');
session_start();
include '../db_connect.php';
include_once '../function.php';

$conn = getDatabaseConnection();
$acc_no = acc_no('../signin.php');

try {
    // Categories we want to fetch
    $categories = ['status', 'delivered_by', 'delivery_truck'];
    $data = [];

    foreach ($categories as $cat) {
        if ($acc_no == 1) {
            $sql = "SELECT value FROM complaint_info_select WHERE category = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('s', $cat);
        } else {
            $sql = "SELECT value FROM complaint_info_select WHERE category = ? AND acc_no = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $cat, $acc_no);
        }

        if (!$stmt) {
            error_log("DEBUG: Prepare failed for category $cat: " . $conn->error);
            continue; // skip this category if there's an error
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $values = [];
        while ($row = $result->fetch_assoc()) {
            $values[] = $row['value'];
        }

        $data[$cat] = $values;

        $stmt->close();
    }


    echo json_encode(['status' => 'success', 'data' => $data]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>