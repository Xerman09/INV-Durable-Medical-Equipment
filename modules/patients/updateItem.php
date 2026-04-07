<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../db_connect.php'; // Adjust path if needed

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Read input
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data || !isset($data['id'], $data['column'], $data['value'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input data']);
        exit;
    }

    $id = intval($data['id']);
    $column = $conn->real_escape_string($data['column']);
    $value = $conn->real_escape_string($data['value']);

    // Allowed columns to prevent SQL injection
    $allowedColumns = ['qty', 'hcpc', 'description', 'item_option', 'billed', 'tax', 'amount'];
    if (!in_array($column, $allowedColumns)) {
        echo json_encode(['success' => false, 'error' => 'Invalid column']);
        exit;
    }

    // Update query
    $sql = "UPDATE items SET `$column` = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("si", $value, $id);
    $success = $stmt->execute();

    echo json_encode(['success' => $success]);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
