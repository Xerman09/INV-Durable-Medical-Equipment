<?php
session_start();
require_once '../db_connect.php'; // Ensure it has getDatabaseConnection()

header('Content-Type: application/json');

try {
    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Account number not found in session.');
    }

    if (!isset($_POST['markup'])) {
        throw new Exception('Markup value is missing.');
    }

    $accNo = $_SESSION['business_info']['acc_no'];
    $markup = trim($_POST['markup']);

    // Get database connection
    $conn = getDatabaseConnection();

    $sql = "UPDATE `business_information` SET `markup` = ? WHERE `acc_no` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $markup, $accNo);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Markup updated successfully.']);
    } else {
        throw new Exception('Failed to update markup.');
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
