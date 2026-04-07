<?php
header('Content-Type: application/json');
session_start();
require_once '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_POST['barcode']) || empty($_POST['barcode'])) {
        throw new Exception('Missing barcode');
    }

    $barcode = trim($_POST['barcode']);

    // Check if user is logged in
    if (!isset($_SESSION['inv_user_id'])) {
        throw new Exception('User not authenticated');
    }

    $update_by = $_SESSION['inv_user_id'];
    $last_update = date('Y-m-d H:i:s');

    $allowedFields = [
        'deliver_date', 'status'
    ];

    $updates = [];
    $params = [];
    $types = '';

    foreach ($allowedFields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] !== '') {
            $updates[] = "`$field`=?";
            $params[] = $_POST[$field];
            $types .= 's';
        }
    }

    if (empty($updates)) {
        throw new Exception('No valid fields provided to update');
    }

    // Add required update_by and last_update
    $updates[] = "`update_by`=?";
    $params[] = $update_by;
    $types .= 's';

    $updates[] = "`last_update`=?";
    $params[] = $last_update;
    $types .= 's';

    $sql = "UPDATE `swo` SET " . implode(', ', $updates) . " WHERE `barcode`=?";
    $params[] = $barcode;
    $types .= 's';

    $conn = getDatabaseConnection();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        // ✅ Log activity
        $username = getUsername('../../signin.php');
        $logger = new Logger($conn, $username);
        $activity = "Updated SWO for barcode $barcode";
        $logger->log($activity);

        echo json_encode(['success' => true, 'message' => 'SWO updated successfully']);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
