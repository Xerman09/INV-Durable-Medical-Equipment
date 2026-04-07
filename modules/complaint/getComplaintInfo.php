<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

session_start();

require_once '../db_connect.php';
include_once '../function.php';

// Get acc_no from session/function
$acc_no = acc_no('../../signin.php');

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Validate GET params
    if (!isset($_GET['patient_id']) || !is_numeric($_GET['patient_id'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid or missing patient_id'
        ]);
        exit;
    }
    if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid or missing barcode'
        ]);
        exit;
    }

    $patientId = intval($_GET['patient_id']);
    $barcode = $_GET['barcode'];

    // Build query depending on acc_no
    if ($acc_no == 1) {
        $query = "
    SELECT 
        c.barcode,
        c.acc_no,
        c.patient_id,
        c.datetime_received,
        c.datetime_response_to_patient,
        c.date_written_notif,
        u1.username AS employee_receiving_concern,
        c.complaint_desc,
        c.admin_action,
        u2.username AS resolved_by,
        c.date,
        c.status
    FROM complaint c
    LEFT JOIN users u1 ON c.employee_receiving_concern = u1.id
    LEFT JOIN users u2 ON c.resolved_by = u2.id
    WHERE c.patient_id = ? 
      AND c.barcode = ?
    LIMIT 1
";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $patientId, $barcode);
    } else {
        $query = "
    SELECT 
        c.barcode,
        c.acc_no,
        c.patient_id,
        c.datetime_received,
        c.datetime_response_to_patient,
        c.date_written_notif,
        u1.username AS employee_receiving_concern,
        c.complaint_desc,
        c.admin_action,
        u2.username AS resolved_by,
        c.date,
        c.status
    FROM complaint c
    LEFT JOIN users u1 ON c.employee_receiving_concern = u1.id
    LEFT JOIN users u2 ON c.resolved_by = u2.id
    WHERE c.patient_id = ? 
      AND c.barcode = ?
    LIMIT 1
";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iis", $acc_no, $patientId, $barcode);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $complaint = $result->fetch_assoc();

    if ($complaint) {
        // Format dates
        if (!empty($complaint['datetime_received'])) {
            $complaint['datetime_received'] = date('Y-m-d H:i:s', strtotime($complaint['datetime_received']));
        }
        if (!empty($complaint['date'])) {
            $complaint['date'] = date('Y-m-d', strtotime($complaint['date']));
        }

        echo json_encode([
            'success' => true,
            'data' => $complaint
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'No complaint found.'
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
