<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();
require_once '../db_connect.php';
include_once '../function.php';
try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Validate inputs
    if (
        !isset($_GET['patient_id']) || !is_numeric($_GET['patient_id'])
    ) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid or missing acc_no or patient_id'
        ]);
        exit;
    }

    $accNo = acc_no('../../signin.php');
    $patientId = intval($_GET['patient_id']);
    $limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? intval($_GET['limit']) : 10;
    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    if ($accNo === 1) {
        $whereClause = "WHERE c.patient_id = ?";
        $countQuery = "SELECT COUNT(*) as total FROM complaint c $whereClause";
        $dataQuery = "
        SELECT c.barcode, 
               c.datetime_received, 
               u1.username AS employee_receiving_concern, 
               c.resolved_by, 
               c.date, 
               c.status
        FROM complaint c
        LEFT JOIN users u1 ON c.employee_receiving_concern = u1.id
        $whereClause
        ORDER BY c.datetime_received DESC
        LIMIT ?, ?";
    } else {
        $whereClause = "WHERE c.acc_no = ? AND c.patient_id = ?";
        $countQuery = "SELECT COUNT(*) as total FROM complaint c $whereClause";
        $dataQuery = "
        SELECT c.barcode, 
               c.datetime_received, 
               u1.username AS employee_receiving_concern, 
               c.resolved_by, 
               c.date, 
               c.status
        FROM complaint c
        LEFT JOIN users u1 ON c.employee_receiving_concern = u1.id
        $whereClause
        ORDER BY c.datetime_received DESC
        LIMIT ?, ?";
    }


    // Count total rows
    if ($accNo === 1) {
        $countStmt = $conn->prepare($countQuery);
        $countStmt->bind_param("i", $patientId);
    } else {
        $countStmt = $conn->prepare($countQuery);
        $countStmt->bind_param("ii", $accNo, $patientId);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result()->fetch_assoc();
    $totalRows = (int) $countResult['total'];
    $totalPages = ceil($totalRows / $limit);

    // Fetch complaint records
    if ($accNo === 1) {
        $stmt = $conn->prepare($dataQuery);
        $stmt->bind_param("iii", $patientId, $offset, $limit);
    } else {
        $stmt = $conn->prepare($dataQuery);
        $stmt->bind_param("iiii", $accNo, $patientId, $offset, $limit);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        if (!empty($row['datetime_received'])) {
            $row['datetime_received'] = date('Y-m-d H:i:s', strtotime($row['datetime_received']));
        }
        if (!empty($row['date'])) {
            $row['date'] = date('Y-m-d', strtotime($row['date']));
        }
        $records[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $records,
        'total' => $totalRows,
        'totalPages' => $totalPages,
        'page' => $page
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
