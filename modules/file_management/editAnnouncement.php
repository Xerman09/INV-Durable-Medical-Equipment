<?php
session_start();

header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    $username = getUsername('../../signin.php');
    $acc_no = acc_no('../../signin.php');

    if (!$username || !$acc_no) {
        throw new Exception('User session not valid or missing acc_no');
    }

    $id = isset($_POST['announcement_id']) ? intval($_POST['announcement_id']) : 0;
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $type = isset($_POST['type']) ? trim($_POST['type']) : '';

    if ($id <= 0 || empty($title) || empty($content) || empty($type)) {
        throw new Exception('Please fill all required fields correctly.');
    }

    if (isset($_POST['hidden_date']) && $_POST['hidden_date'] !== '') {
        $hidden_date = date('Y-m-d H:i:s', strtotime($_POST['hidden_date']));
    } else {
        $hidden_date = null;
    }

    $stmt = $conn->prepare("
        UPDATE announcement 
        SET title = ?, content = ?, type = ?, hidden_date = ?, created_by = ? 
        WHERE id = ? AND acc_no = ?
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssisi",
        $title,
        $content,
        $type,
        $hidden_date,
        $username,
        $id,
        $acc_no
    );

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    // Fetch updated row to send back to JS
    $result = $conn->query("SELECT * FROM announcement WHERE id = $id AND acc_no = $acc_no LIMIT 1");
    $updatedAnnouncement = $result->fetch_assoc();

    $logger = new Logger($conn, $username);
    $activity = "Edited announcement (ID: {$id}) titled '{$title}'";
    $logger->log($activity);

    $stmt->close();
    $conn->close();

    echo json_encode([
        'status' => 'success',
        'message' => 'Announcement updated successfully.',
        'announcement' => $updatedAnnouncement,
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
}
