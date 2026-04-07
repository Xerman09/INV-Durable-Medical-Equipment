<?php
session_start();

require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Validate and sanitize insurance ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: ../file_management/insurance.php?error=invalid_id");
    exit;
}

$insuranceId = intval($_POST['id']);

// Fetch insurance name for logging
$insuranceQuery = $conn->prepare("SELECT insurance_company_name FROM insurance_companies WHERE id = ?");
if ($insuranceQuery) {
    $insuranceQuery->bind_param("i", $insuranceId);
    $insuranceQuery->execute();
    $insuranceResult = $insuranceQuery->get_result();

    if ($insuranceResult->num_rows === 0) {
        $insuranceQuery->close();
        header("Location: ../file_management/insurance.php?error=not_found");
        exit;
    }

    $insurance = $insuranceResult->fetch_assoc();
    $insuranceQuery->close();
} else {
    header("Location: ../file_management/insurance.php?error=query_fail");
    exit;
}

// Delete insurance record
$stmt = $conn->prepare("DELETE FROM insurance_companies WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $insuranceId);

    if ($stmt->execute()) {
        // Log the deletion
        $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
        $activity = "Deleted insurance ID #$insuranceId - " . $insurance['insurance_company_name'];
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
        header("Location: ../file_management/insurance.php?deleted=1");
        exit;
    } else {
        $stmt->close();
        $conn->close();
        header("Location: ../lifile_managementst/insurance.php?error=delete_fail");
        exit;
    }
} else {
    $conn->close();
    header("Location: ../lisfile_managementt/insurance.php?error=prepare_fail");
    exit;
}
?>
