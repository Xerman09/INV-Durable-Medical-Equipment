<?php
session_start();
header('Content-Type: application/json');

// Database connection
include '../db_connect.php';
$conn = getDatabaseConnection();

// Include utility functions
include_once '../function.php';
$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

if (!$username || !$acc_no) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$id_content = isset($_POST['id_content']) ? trim($_POST['id_content']) : '';

if ($id_content === '') {
    echo json_encode(["success" => false, "message" => "ID is required"]);
    exit;
}

// Include Logger
require_once '../../classes/Logger.php';
$logger = new Logger($conn, $username);

// Prepare delete statement
$stmt = $conn->prepare("DELETE FROM delivery_report_content WHERE id_content = ? AND acc_no = ?");
if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("ii", $id_content, $acc_no);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $logger->log("Deleted delivery report content (ID: {$id_content})");
        echo json_encode(["success" => true, "message" => "Record deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Record not found or no permission to delete."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
