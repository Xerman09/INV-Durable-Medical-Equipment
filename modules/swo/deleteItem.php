<?php
session_start();
header('Content-Type: application/json');

// DB connection
include '../db_connect.php';
$conn = getDatabaseConnection();

// Get username & acc_no
include_once '../function.php';
$username = getUsername('../../signin.php');
$acc_no   = acc_no('../../signin.php');

// Logger
require_once '../../classes/Logger.php';
$logger = new Logger($conn, $username);

// Validate
if (!isset($_POST['id']) || empty($_POST['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'No ID provided']);
    exit;
}

$id = intval($_POST['id']);

// Delete from SWO table
$stmt = $conn->prepare("DELETE FROM swo_items WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    // Log activity
    $activity = "Deleted SWO item with ID {$id} for account {$acc_no}";
    $logger->log($activity);

    echo json_encode(['status' => 'success', 'message' => 'SWO item deleted successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to delete SWO item']);
}

$stmt->close();
$conn->close();
?>
