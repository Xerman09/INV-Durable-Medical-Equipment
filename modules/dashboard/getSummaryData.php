<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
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
        throw new Exception('User not authenticated');
    }

    // Get total patients
    $sqlPatients = "SELECT COUNT(*) AS total_patients 
                    FROM patient_information 
                    WHERE acc_no = ?";
    $stmtPatients = $conn->prepare($sqlPatients);
    $stmtPatients->bind_param("i", $acc_no);
    $stmtPatients->execute();
    $resultPatients = $stmtPatients->get_result()->fetch_assoc();
    $stmtPatients->close();

    // Get total doctors
    $sqlDoctors = "SELECT COUNT(*) AS total_doctors 
                   FROM doctors 
                   WHERE acc_no = ?";
    $stmtDoctors = $conn->prepare($sqlDoctors);
    $stmtDoctors->bind_param("i", $acc_no);
    $stmtDoctors->execute();
    $resultDoctors = $stmtDoctors->get_result()->fetch_assoc();
    $stmtDoctors->close();

    // Get SWO counts
    $sqlSWO = "
        SELECT 
            SUM(CASE WHEN status = '' THEN 1 ELSE 0 END) AS swo_pending,
            SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) AS swo_signed,
            SUM(CASE WHEN status = 'unsigned' THEN 1 ELSE 0 END) AS swo_unsigned,
            SUM(CASE WHEN status NOT IN ('', 'signed', 'unsigned') THEN 1 ELSE 0 END) AS swo_others
        FROM swo
        WHERE acc_no = ?
    ";
    $stmtSWO = $conn->prepare($sqlSWO);
    $stmtSWO->bind_param("i", $acc_no);
    $stmtSWO->execute();
    $resultSWO = $stmtSWO->get_result()->fetch_assoc();
    $stmtSWO->close();

    // Get Delivery counts
    $sqlDelivery = "
        SELECT 
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS delivery_pending,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS delivery_delivered,
            SUM(CASE WHEN status NOT IN ('Pending', 'delivery') THEN 1 ELSE 0 END) AS delivery_others
        FROM barcodes
        WHERE acc_no = ?
    ";
    $stmtDelivery = $conn->prepare($sqlDelivery);
    $stmtDelivery->bind_param("i", $acc_no);
    $stmtDelivery->execute();
    $resultDelivery = $stmtDelivery->get_result()->fetch_assoc();
    $stmtDelivery->close();

    $conn->close();

    echo json_encode([
        'status' => 'success',
        'total_patients' => $resultPatients['total_patients'],
        'total_doctors' => $resultDoctors['total_doctors'],
        'swo' => $resultSWO,
        'delivery' => $resultDelivery
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
