<?php
session_start();
require_once 'db_connect.php';  

$conn = getDatabaseConnection();

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_POST['note_id']) || !is_numeric($_POST['note_id'])) {
    http_response_code(400);
    echo "Invalid or missing note_id.";
    exit;
}

$note_id = intval($_POST['note_id']);

// Optional: Fetch for logging
$noteStmt = $conn->prepare("SELECT patient_id FROM patients_note WHERE id = ?");
$noteStmt->bind_param("i", $note_id);
$noteStmt->execute();
$noteResult = $noteStmt->get_result();
$noteData = $noteResult->fetch_assoc();
$noteStmt->close();

$stmt = $conn->prepare("DELETE FROM patients_note WHERE id = ?");
$stmt->bind_param("i", $note_id);

if ($stmt->execute()) {
    // Audit log
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
    $activity = "Deleted patient note ID #$note_id";
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
    if ($log) {
        $log->bind_param("ssss", $username, $activity, $date, $time);
        $log->execute();
        $log->close();
    }

    echo "Note deleted successfully.";
} else {
    http_response_code(500);
    echo "Failed to delete note.";
}

$stmt->close();
$conn->close();
?>
