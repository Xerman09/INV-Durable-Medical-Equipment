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
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$content = isset($_POST['content']) ? trim($_POST['content']) : '';

if ($id_content === '' || $title === '' || $content === '') {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}

// Include logger
require_once '../../classes/Logger.php';
$logger = new Logger($conn, $username);

// Prepare update statement
$stmt = $conn->prepare("UPDATE delivery_report_content SET title = ?, content = ? WHERE id_content = ? AND acc_no = ?");
if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("ssii", $title, $content, $id_content, $acc_no);

if ($stmt->execute()) {
    $activity = "Updated delivery report content (ID: {$id_content}, Title: {$title})";
    $logger->log($activity);

    echo json_encode(["success" => true, "message" => "Record updated successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
