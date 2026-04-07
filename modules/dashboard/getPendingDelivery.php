<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../db_connect.php';
include_once '../function.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    $acc_no = acc_no('../../signin.php');
    if (!$acc_no) {
        throw new Exception('User not authenticated or acc_no missing');
    }
    error_log("getPendingDelivery.php acc_no: " . $acc_no);

    // Query: get all pending barcodes for this acc_no with patient info, case-insensitive on status
    $sql = "
SELECT b.*, p.first_name, p.last_name, p.middle_name
FROM barcodes b
LEFT JOIN patient_information p ON b.patient_acc = p.id
WHERE b.acc_no = ?
  AND LOWER(b.status) = 'pending'
ORDER BY b.created_date DESC

    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $pendingDeliveries = [];

    if ($result->num_rows === 0) {
        error_log("No pending deliveries found for acc_no: $acc_no");
    } else {
        while ($row = $result->fetch_assoc()) {
            // Format patient full name with middle initial if available
            $row['patient_full_name'] = trim(
                $row['first_name'] . ' ' .
                ($row['middle_name'] ? strtoupper($row['middle_name'][0]) . '. ' : '') .
                $row['last_name']
            );

            error_log("Pending delivery row: " . print_r($row, true));
            $pendingDeliveries[] = $row;
        }
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'status' => 'success',
        'pendingDeliveries' => $pendingDeliveries
    ]);

} catch (Exception $e) {
    error_log("Error in getPendingDelivery.php: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
