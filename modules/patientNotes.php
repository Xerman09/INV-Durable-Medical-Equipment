<?php
session_start();
require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['add-notes'])) {
    http_response_code(400);
    die("Invalid request.");
}

$patient_id = isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0;
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
$created_by = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';

if ($patient_id <= 0 || empty($notes)) {
    http_response_code(400);
    die("Missing patient ID or notes.");
}

// Insert patient note
$stmt = $conn->prepare("INSERT INTO patients_note (patient_id, notes, created_by) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $patient_id, $notes, $created_by);

if ($stmt->execute()) {
    // Log to audit trail
    $activity = "Added note to patient ID #$patient_id";
    $date = date("Y-m-d");
    $time = date("H:i:s");
    $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
    $log->bind_param("ssss", $created_by, $activity, $date, $time);
    $log->execute();
    $log->close();

    echo "success";
} else {
    http_response_code(500);
    echo "Failed to add note.";
}

$stmt->close();
$conn->close();
?>
