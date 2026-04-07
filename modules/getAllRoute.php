<?php
header('Content-Type: application/json');
session_start();
// Database connection
require_once 'db_connect.php';
include_once 'function.php';


$conn = getDatabaseConnection();
$acc_no = acc_no('../signin.php');

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// ✅ Prepare based on acc_no condition
if ($acc_no == 1) {
    $sql = "SELECT id, r1, r2 FROM route ORDER BY r1 ASC";
    $stmt = $conn->prepare($sql);
} else {
    $sql = "SELECT id, r1, r2 FROM route WHERE acc_no = ? ORDER BY r1 ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $acc_no);
}

$stmt->execute();
$result = $stmt->get_result();
if (!$result) {
    http_response_code(500);
    echo json_encode(["error" => "Query failed"]);
    exit;
}

$routes = [];

while ($row = $result->fetch_assoc()) {
    $routes[] = [
        'id' => $row['id'],
        'r1' => $row['r1'],
        'r2' => $row['r2']
    ];
}

echo json_encode($routes);

$conn->close();
?>