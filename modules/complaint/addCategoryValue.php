<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';
include '../function.php';

$conn = getDatabaseConnection();
$acc_no   = acc_no('../../signin.php');
$username = getUsername('../../signin.php'); // Get logged-in username

// Include Logger
require_once '../../classes/Logger.php';
$logger = new Logger($conn, $username);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $value    = isset($_POST['option']) ? trim($_POST['option']) : '';

    if ($category === '' || $value === '') {
        echo json_encode(['status' => 'error', 'message' => 'Category and value are required.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO complaint_info_select (acc_no, category, value) VALUES (?, ?, ?)");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param('iss', $acc_no, $category, $value);

    if ($stmt->execute()) {
        // Log the activity
        $activity = "Added complaint info option: Category = '{$category}', Value = '{$value}' for account #{$acc_no}";
        $logger->log($activity);

        echo json_encode(['status' => 'success', 'message' => 'Option added successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
