<?php
session_start();
header('Content-Type: application/json');

// Database connection
include '../db_connect.php';
$conn = getDatabaseConnection();

// Functions for acc_no and username
include_once '../function.php';
$acc_no   = acc_no('../../signin.php');
$username = getUsername('../../signin.php');

// Activity Logger
require_once '../../classes/Logger.php';
$logger = new Logger($conn, $username);

$id = $_SESSION['inv_user_id'] ?? null;

if (!$acc_no || !$id) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$category = isset($_POST['category']) ? trim($_POST['category']) : '';
$title    = isset($_POST['title']) ? trim($_POST['title']) : '';
$content  = isset($_POST['content']) ? trim($_POST['content']) : '';

if ($title === '' || $content === '') {
    echo json_encode(["success" => false, "message" => "Title and Content are required."]);
    exit;
}

// Insert into database
$stmt = $conn->prepare("INSERT INTO delivery_report_content (acc_no, id, title, content) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $acc_no, $category, $title, $content);

if ($stmt->execute()) {
    // Get the inserted ID
    $inserted_id = $conn->insert_id;

    // Log activity
    $activity = "Added delivery report content (Title: {$title})";
    $logger->log($activity);

    // Prepare the new record data to return
    $newRecord = [
        'id_content' => $inserted_id,
        'acc_no'     => $acc_no,
        'id'         => (int)$category,
        'title'      => $title,
        'content'    => $content
    ];

    echo json_encode([
        "success"   => true,
        "message"   => "Record added successfully.",
        "newRecord" => $newRecord
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
