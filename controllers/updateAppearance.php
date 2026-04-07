<?php
session_start();

// Include necessary modules
include '../modules/db_connect.php';
include_once '../modules/function.php';
require_once '../classes/Logger.php';

// Get theme from POST
if (!isset($_POST['theme'])) {
    // If no theme selected, redirect back or show error
    header('Location: ../appearance.php?error=missing_theme');
    exit();
}

$theme = $_POST['theme'];

// Get username and acc_no
$username = getUsername('../signin.php');
$acc_no = acc_no('../../signin.php');

// Database connection
$conn = getDatabaseConnection();

// Update the theme
$sql = "UPDATE `business_information` SET `theme` = ? WHERE `acc_no` = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("ss", $theme, $acc_no);

if ($stmt->execute()) {
    // Log activity
    $logger = new Logger($conn, $username);
    $activity = "Updated theme to '{$theme}' for account #{$acc_no}";
    $logger->log($activity);

    // Update session theme to reflect immediately
    $_SESSION['business_info']['theme'] = $theme;

    // Redirect with success
    header('Location: ../setting/change_appearance.php?status=success');
    exit();
} else {
    // Handle failure
    header('Location: ../setting/change_appearance.php?status=failed');
    exit();
}
