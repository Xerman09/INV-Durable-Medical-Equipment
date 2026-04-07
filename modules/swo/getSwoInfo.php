<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../db_connect.php';

$response = [
    'success' => false,
    'data' => null,
    'error' => ''
];

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Validate GET parameters
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception("Missing or invalid 'id' (barcode).");
    }
    if (!isset($_GET['patient_acc']) || !is_numeric($_GET['patient_acc'])) {
        throw new Exception("Missing or invalid 'patient_acc'.");
    }

    $barcode = intval($_GET['id']);
    $patientAcc = intval($_GET['patient_acc']);

    // Query the swo table
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.username AS created_by_name,
               u2.username AS update_by_name
        FROM swo s
        LEFT JOIN users u1 ON s.created_by = u1.id
        LEFT JOIN users u2 ON s.update_by = u2.id
        WHERE s.barcode = ? AND s.patient = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $barcode, $patientAcc);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Format optional dates
        if (!empty($row['created_date'])) {
            $row['created_date'] = date('Y-m-d', strtotime($row['created_date']));
        }
        if (!empty($row['updated'])) {
            $row['updated'] = date('Y-m-d', strtotime($row['updated']));
        }

        $response['success'] = true;
        $response['data'] = $row;
    } else {
        $response['error'] = "No record found.";
    }

    $stmt->close();
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
