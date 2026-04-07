<?php
session_start();

require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Validate and sanitize patient ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: ../list/patients.php?error=invalid_id");
    exit;
}

$patientId = intval($_POST['id']);

// Fetch patient name for logging
$patientQuery = $conn->prepare("SELECT first_name, last_name FROM patient_information WHERE id = ?");
if ($patientQuery) {
    $patientQuery->bind_param("i", $patientId);
    $patientQuery->execute();
    $patientResult = $patientQuery->get_result();

    if ($patientResult->num_rows === 0) {
        $patientQuery->close();
        header("Location: ../list/patients.php?error=not_found");
        exit;
    }

    $patient = $patientResult->fetch_assoc();
    $patientQuery->close();
} else {
    header("Location: ../list/patients.php?error=query_fail");
    exit;
}

// Delete the patient
$stmt = $conn->prepare("DELETE FROM patient_information WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $patientId);

    if ($stmt->execute()) {
        // Log the deletion activity
        $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
        $activity = "Deleted patient ID #$patientId - " . $patient['last_name'] . ", " . $patient['first_name'];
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
        header("Location: ../list/patients.php?deleted=1");
        exit;
    } else {
        $stmt->close();
        $conn->close();
        header("Location: ../list/patients.php?error=delete_fail");
        exit;
    }
} else {
    $conn->close();
    header("Location: ../list/patients.php?error=prepare_fail");
    exit;
}
?>
