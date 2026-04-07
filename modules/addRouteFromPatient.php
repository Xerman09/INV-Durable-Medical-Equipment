<?php
header('Content-Type: application/json');
session_start();
require_once 'db_connect.php';
include_once 'function.php';

try {
    $conn = getDatabaseConnection();
    $acc_no = acc_no('../signin.php');

    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Validate input
    if (!isset($_POST['r1']) || empty(trim($_POST['r1']))) {
        throw new Exception("Route 1 (r1) is required.");
    }

    $r1 = trim($_POST['r1']);
    $r2 = isset($_POST['r2']) ? trim($_POST['r2']) : '';

    $stmt = $conn->prepare("INSERT INTO route (acc_no, r1, r2) VALUES (?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Failed to prepare statement.");
    }

    $stmt->bind_param("iss", $acc_no, $r1, $r2);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'id' => $stmt->insert_id,
            'r1' => $r1,
            'r2' => $r2
        ]);
    } else {
        throw new Exception("Database insert failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
