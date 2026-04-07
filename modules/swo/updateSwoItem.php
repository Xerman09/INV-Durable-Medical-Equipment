<?php
header('Content-Type: application/json');
session_start();

require_once '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);

// Validate required fields
if (!isset($data['id'], $data['column'], $data['value'])) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$id = intval($data['id']);
$column = $data['column'];
$value = $data['value'];

// Validate column whitelist
$allowedColumns = ['code', 'desc', 'option', 'criteria_1', 'criteria_2'];
if (!in_array($column, $allowedColumns)) {
    echo json_encode(['success' => false, 'error' => 'Invalid column name']);
    exit;
}

// Build and execute update
$stmt = $conn->prepare("UPDATE swo_items SET `$column` = ? WHERE id = ?");
$stmt->bind_param('si', $value, $id);

if ($stmt->execute()) {
    // Logging
    $username = getUsername('../../signin.php');
    $logger = new Logger($conn, $username);
    $logger->log("Updated SWO Item ID $id: Set $column = $value");

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}

$stmt->close();
$conn->close();
