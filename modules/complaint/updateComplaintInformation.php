<?php
header('Content-Type: application/json');
session_start(); // Required for session access

require_once '../db_connect.php';
include_once '../function.php'; // For getUsername() and acc_no()
require_once '../../classes/Logger.php'; // For Logger class

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (empty($_POST['barcode'])) {
        throw new Exception('Missing barcode');
    }

    $barcode = trim($_POST['barcode']);

    // Get username and acc_no from session
    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php');

    // Allowed fields for update
    $allowedFields = [
        'datetime_response_to_patient',
        'date_written_notif',
        'complaint_desc',
        'status',
        'admin_action'
        // Add employee_receiving_concern, admin_action if needed
    ];

    $updates = [];
    $params = [];
    $types = '';

    foreach ($allowedFields as $field) {
        if (isset($_POST[$field])) {
            $updates[] = "`$field`=?";
            $params[] = $_POST[$field];
            $types .= 's';
        }
    }

    if (empty($updates)) {
        throw new Exception('No fields to update');
    }

    $conn = getDatabaseConnection();

    // Update complaint table
    $sql = "UPDATE `complaint` SET " . implode(', ', $updates) . " WHERE `barcode`=?";
    $params[] = $barcode;
    $types .= 's';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        // Log the activity
        $logger = new Logger($conn, $username);
        $activity = "Updated complaint information for barcode {$barcode} (Account No: {$acc_no})";
        $logger->log($activity);

        echo json_encode(['success' => true, 'message' => 'Complaint info updated successfully']);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
