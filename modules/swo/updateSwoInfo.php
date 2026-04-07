<?php
header('Content-Type: application/json');
session_start();

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$conn = getDatabaseConnection();
$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Retrieve POST values safely
$barcode      = $_POST['barcode'] ?? '';
$p_insurance  = $_POST['p_insurance'] ?? '';
$s_insurance  = $_POST['s_insurance'] ?? '';
$p_name       = $_POST['p_name'] ?? '';
$s_name       = $_POST['s_name'] ?? '';
$p_phone      = $_POST['p_phone'] ?? '';
$s_phone      = $_POST['s_phone'] ?? '';
$icd_code     = $_POST['icd_code'] ?? '';
$type         = $_POST['type'] ?? '';

// Validate required fields
if (empty($barcode)) {
    echo json_encode(['success' => false, 'message' => 'Missing barcode']);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE swo SET 
            p_insurance = ?, 
            s_insurance = ?, 
            p_name = ?, 
            s_name = ?, 
            p_phone = ?, 
            s_phone = ?, 
            icd_code = ?, 
            type = ?
        WHERE barcode = ?
    ");
    $stmt->bind_param(
        'sssssssss',
        $p_insurance,
        $s_insurance,
        $p_name,
        $s_name,
        $p_phone,
        $s_phone,
        $icd_code,
        $type,
        $barcode
    );

    if ($stmt->execute()) {
        // Log the activity
        $logger = new Logger($conn, $username);
        $activity = "Updated SWO record for barcode: $barcode (acc_no: $acc_no)";
        $logger->log($activity);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
