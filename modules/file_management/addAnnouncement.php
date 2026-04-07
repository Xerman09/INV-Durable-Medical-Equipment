<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$response = [];

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // Get username and acc_no from your function helpers
    $username = getUsername('../../signin.php');
    $acc_no = acc_no('../../signin.php');

    if (!$username || !$acc_no) {
        throw new Exception('User session not valid or missing acc_no');
    }

    // Get POST data safely
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $type = isset($_POST['type']) ? trim($_POST['type']) : '';

    if (empty($title) || empty($content) || empty($type)) {
        throw new Exception('Please fill all required fields');
    }

    // Posting date: current datetime
    $posting_date = date('Y-m-d H:i:s');

    // Hidden date: nullable
    $hidden_date = null;
    if (isset($_POST['hidden_date']) && $_POST['hidden_date'] !== '') {
        $hidden_date = date('Y-m-d H:i:s', strtotime($_POST['hidden_date']));
    }

    // Prepare insert statement
    $stmt = $conn->prepare("INSERT INTO announcement (acc_no, title, content, type, posting_date, hidden_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Bind params: for nullable hidden_date use null or string
    // Note: mysqli treats PHP null as SQL NULL correctly
    $stmt->bind_param(
        "issssss",
        $acc_no,
        $title,
        $content,
        $type,
        $posting_date,
        $hidden_date,
        $username
    );

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    // Get inserted ID
    $insertedId = $stmt->insert_id;

    // Log activity
    $logger = new Logger($conn, $username);
    $activity = "Added new announcement titled '{$title}'";
    $logger->log($activity);

    $stmt->close();
    $conn->close();

    // Return inserted announcement data
    $response = [
        'status' => 'success',
        'message' => 'Announcement added successfully',
        'announcement' => [
            'id' => $insertedId,
            'acc_no' => $acc_no,
            'title' => $title,
            'content' => $content,
            'type' => $type,
            'posting_date' => $posting_date,
            'hidden_date' => $hidden_date,
            'created_by' => $username,
        ],
    ];

} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);
