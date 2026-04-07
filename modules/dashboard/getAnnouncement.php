<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../db_connect.php';
include_once '../function.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    $acc_no = acc_no('../../signin.php');

    if (!$acc_no) {
        throw new Exception('User not authenticated or acc_no missing');
    }

    // Get latest 3 announcements where hidden_date is null or in the future
    $stmt = $conn->prepare("
        SELECT id, title, content, type
        FROM announcement 
        WHERE acc_no = ? 
          AND (hidden_date IS NULL OR hidden_date > NOW())
        ORDER BY posting_date DESC 
        LIMIT 3
    ");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $announcements = [];
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'status' => 'success',
        'announcements' => $announcements
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
