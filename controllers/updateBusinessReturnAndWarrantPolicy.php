<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
include '../modules/db_connect.php';
$conn = getDatabaseConnection();

// Functions
include_once '../modules/function.php';
$username = getUsername('../signin.php');
$acc_no = acc_no('../signin.php');

// Logger
require_once '../classes/Logger.php';
$logger = new Logger($conn, $username);

// Get POST data
$returned_policy = $_POST['return'] ?? '';
$warranty_info_1 = $_POST['warranty_1'] ?? '';
$warranty_info_2 = $_POST['warranty_2'] ?? '';

// Check if record exists
$check_sql = "SELECT COUNT(*) AS cnt FROM `business_rw_policy` WHERE `acc_no` = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $acc_no);
$check_stmt->execute();
$result = $check_stmt->get_result();
$row = $result->fetch_assoc();
$exists = ($row['cnt'] > 0);
$check_stmt->close();

if ($exists) {
    // Update
    $sql = "UPDATE `business_rw_policy` 
            SET `returned_policy` = ?, 
                `warranty_info_1` = ?, 
                `warranty_info_2` = ?
            WHERE `acc_no` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $returned_policy, $warranty_info_1, $warranty_info_2, $acc_no);
    $stmt->execute();
    $stmt->close();

    $activity = "Updated return/warranty policy for account #{$acc_no}";
    $logger->log($activity);

    echo json_encode(['status' => 'success', 'message' => 'Policy updated successfully']);
} else {
    // Insert
    $sql = "INSERT INTO `business_rw_policy` 
            (`acc_no`, `returned_policy`, `warranty_info_1`, `warranty_info_2`)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die(json_encode(['status' => 'error', 'message' => $conn->error, 'sql' => $sql]));
    }
    $stmt->bind_param("isss", $acc_no, $returned_policy, $warranty_info_1, $warranty_info_2);
    $stmt->execute();
    $stmt->close();

    $activity = "Added new return/warranty policy for account #{$acc_no}";
    $logger->log($activity);

}

$conn->close();
header('location: ../file_management/returned_warrant.php');
