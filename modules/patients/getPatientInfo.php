<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';
include '../../classes/Logger.php';
include_once '../function.php';

try {
    $conn = getDatabaseConnection(); // mysqli

    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php'); // int
    if (!$username || !$acc_no) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    // Log access
    $logger = new Logger($conn, $username);

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }

    // Validate ID from URL
    $patientId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($patientId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid patient ID']);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT id, acc_no, last_name, first_name, middle_name, birthdate, sex
        FROM patient_information
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();

    if (!$patient) {
        echo json_encode(['success' => false, 'message' => 'Patient not found']);
        exit;
    }

    // Format dates in PHP (not in SQL)
    if (!empty($patient['birthdate'])) {
        $patient['birthdate'] = date('Y-m-d', strtotime($patient['birthdate']));
        $patient['age'] = date_diff(
            date_create($patient['birthdate']),
            date_create('today')
        )->y;
    } else {
        $patient['birthdate'] = null;
        $patient['age'] = null;
    }

    // Log activity
    $logger->log("Fetched patient info (ID: {$patientId})");

    echo json_encode([
        'success' => true,
        'data' => $patient
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
