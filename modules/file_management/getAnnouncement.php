<?php
// getAnnouncementList.php
header('Content-Type: application/json');

session_start();

include_once '../db_connect.php';
include_once '../function.php'; // For acc_no()

$conn = getDatabaseConnection();

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// ✅ Get acc_no from session helper
$acc_no = acc_no('../../signin.php');

// ✅ Filter announcements by account number
$sql = "SELECT id, acc_no, title, content, type, posting_date, hidden_date, created_by 
        FROM announcement 
        WHERE acc_no = ? 
        ORDER BY posting_date DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $acc_no);
$stmt->execute();
$result = $stmt->get_result();

$announcements = [];
while ($row = $result->fetch_assoc()) {
    $announcements[] = $row;
}

echo json_encode(['announcements' => $announcements]);

$stmt->close();
$conn->close();
