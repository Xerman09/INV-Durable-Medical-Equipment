<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../db_connect.php';
$conn = getDatabaseConnection();

include_once '../function.php';
require_once '../../classes/Logger.php';

// Get username and account number
$username = getUsername('../../signin.php');
$acc_no   = acc_no('../../signin.php');

if (isset($_POST['delete']) && !empty($_POST['id'])) {
    $id = intval($_POST['id']);

    // Delete from database
    $stmt = $conn->prepare("DELETE FROM announcement WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // Activity Log
        $logger = new Logger($conn, $username);
        $activity = "Deleted announcement with ID {$id} by account number {$acc_no}";
        $logger->log($activity);

        $_SESSION['message'] = "Announcement deleted successfully.";
    } else {
        $_SESSION['message'] = "Failed to delete announcement.";
    }

    $stmt->close();
    header("Location: ../../file_management/announcement.php");
    exit;
} else {
    $_SESSION['message'] = "Invalid delete request.";
    header("Location: ../../file_management/announcement.php");
    exit;
}
