<?php
session_start();

// Include necessary modules
include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

// Validate input
if (!isset($_POST['note']) || !isset($_POST['barcode'])) {
    http_response_code(400);
    echo 'Missing required fields';
    exit();
}

$note = trim($_POST['note']);
$barcode = trim($_POST['barcode']);

// Get username and acc_no
$username = getUsername('../signin.php');
$acc_no = acc_no('../../signin.php');

// Database connection
$conn = getDatabaseConnection();

if ($acc_no === '1') {
    // No need to check acc_no in WHERE clause
    $sql = "UPDATE `barcodes` SET `note` = ? WHERE `barcode` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $note, $barcode);
} else {
    // Restrict by acc_no
    $sql = "UPDATE `barcodes` SET `note` = ? WHERE `barcode` = ? AND `acc_no` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $note, $barcode, $acc_no);
}

// Check for prepare errors
if (!$stmt) {
    http_response_code(500);
    echo 'Prepare failed: ' . $conn->error;
    exit();
}

// Execute and respond
if ($stmt->execute()) {
    // Log activity
    $logger = new Logger($conn, $username);
    $activity = "Updated barcode note for {$barcode}" . ($acc_no !== '1' ? " (Account #{$acc_no})" : '');
    $logger->log($activity);

    echo 'success';
} else {
    http_response_code(500);
    echo 'Failed to update';
}
