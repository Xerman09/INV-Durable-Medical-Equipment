<?php
session_start();
require_once 'db_connect.php';  

$conn = getDatabaseConnection();

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check required fields
if (!isset($_POST['note_id'], $_POST['notes']) || empty(trim($_POST['notes']))) {
    http_response_code(400);
    echo "Missing note_id or notes content.";
    exit;
}

$note_id = intval($_POST['note_id']);
$notes = trim($_POST['notes']);

// Update only the note content
$stmt = $conn->prepare("UPDATE patients_note SET notes = ? WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo "Database error.";
    exit;
}

$stmt->bind_param("si", $notes, $note_id);

if ($stmt->execute()) {
    // Audit logging
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
    $activity = "Edited patient note ID #$note_id";
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
    if ($log) {
        $log->bind_param("ssss", $username, $activity, $date, $time);
        $log->execute();
        $log->close();
    }

    echo "Note updated successfully.";
} else {
    http_response_code(500);
    echo "Failed to update note.";
}

$stmt->close();
$conn->close();
?>
