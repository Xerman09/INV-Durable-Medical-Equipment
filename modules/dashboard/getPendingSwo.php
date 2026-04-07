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
    error_log("getPendingSwo.php acc_no: " . $acc_no);

    // Query: get all pending SWOs for this acc_no (case-insensitive on status), including patient name
    $sql = "
        SELECT 
            s.*,
            p.first_name, p.middle_name, p.last_name
        FROM swo s
        LEFT JOIN patient_information p ON s.patient = p.id
        WHERE s.acc_no = ?
          AND LOWER(s.status) = ''
        ORDER BY s.created_date DESC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $pendingSwos = [];

    if ($result->num_rows === 0) {
        error_log("No pending SWOs found for acc_no: $acc_no");
    } else {
        while ($row = $result->fetch_assoc()) {
            // Format patient full name with middle initial if available
            $row['patient_full_name'] = trim(
                $row['first_name'] . ' ' .
                ($row['middle_name'] ? strtoupper($row['middle_name'][0]) . '. ' : '') .
                $row['last_name']
            );

            error_log("Pending SWO row: " . print_r($row, true));
            $pendingSwos[] = $row;
        }
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'status' => 'success',
        'pendingSwos' => $pendingSwos
    ]);

} catch (Exception $e) {
    error_log("Error in getPendingSwo.php: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
