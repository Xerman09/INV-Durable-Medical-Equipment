<?php
session_start();
header('Content-Type: application/json');

// Database connection
include '../db_connect.php';
$conn = getDatabaseConnection();

// Functions for acc_no
include_once '../function.php';
$acc_no = acc_no('../../signin.php');

if (!$acc_no) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

// Fetch records
$sql = "SELECT id_content, acc_no, id, title, content 
        FROM delivery_report_content 
        WHERE acc_no = ? 
        ORDER BY id_content ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $acc_no);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    "success" => true,
    "data" => $rows
]);
?>
