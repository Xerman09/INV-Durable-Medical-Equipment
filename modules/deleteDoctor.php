<?php
session_start();

require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Validate and sanitize doctor ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: ../list/doctors.php?error=invalid_id");
    exit;
}

$doctorId = intval($_POST['id']);

// Try to fetch doctor's info for audit logging
$doctorQuery = $conn->prepare("SELECT first_name, last_name FROM doctors WHERE id = ?");
if ($doctorQuery) {
    $doctorQuery->bind_param("i", $doctorId);
    $doctorQuery->execute();
    $doctorResult = $doctorQuery->get_result();

    if ($doctorResult->num_rows === 0) {
        $doctorQuery->close();
        header("Location: ../list/doctors.php?error=not_found");
        exit;
    }

    $doctor = $doctorResult->fetch_assoc();
    $doctorQuery->close();
} else {
    header("Location: ../list/doctors.php?error=query_fail");
    exit;
}

// Attempt to delete doctor
$stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $doctorId);

    if ($stmt->execute()) {
        // Log the deletion activity
        $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
        $activity = "Deleted doctor ID #$doctorId - " . $doctor['last_name'] . ", " . $doctor['first_name'];
        $date = date("Y-m-d");
        $time = date("H:i:s");

        $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
        if ($log) {
            $log->bind_param("ssss", $username, $activity, $date, $time);
            $log->execute();
            $log->close();
        }

        $stmt->close();
        $conn->close();
        header("Location: ../list/doctors.php?deleted=1");
        exit;
    } else {
        $stmt->close();
        $conn->close();
        header("Location: ../list/doctors.php?error=delete_fail");
        exit;
    }
} else {
    $conn->close();
    header("Location: ../list/doctors.php?error=prepare_fail");
    exit;
}
?>
