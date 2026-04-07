<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

require_once '../db_connect.php';
require_once '../function.php';

try {
    // ✅ Validate barcode parameter
    if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing or invalid barcode parameter'
        ]);
        exit;
    }

    $barcode = intval($_GET['barcode']);
    $conn = getDatabaseConnection();

    $acc_no = $_SESSION['business_info']['acc_no'];

    // ✅ Step 1: Fetch Complaint record
    $sql = ($acc_no == 1)
        ? "SELECT * FROM complaint WHERE barcode = ?"
        : "SELECT * FROM complaint WHERE barcode = ? AND acc_no = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    if ($acc_no == 1) {
        $stmt->bind_param("i", $barcode);
    } else {
        $stmt->bind_param("ii", $barcode, $acc_no);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $complaint = $result->fetch_assoc();
    $stmt->close();

    if (!$complaint) {
        echo json_encode([
            'success' => false,
            'message' => 'No complaint record found for the provided barcode'
        ]);
        exit;
    }

    if (!empty($complaint['employee_receiving_concern'])) {
        $sql = "SELECT username FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $complaint['employee_receiving_concern']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $complaint['employee_receiving_concern'] = $user['username'];
        $stmt->close();
    }


    // ✅ Step 2: Get patient details
    $patient = null;
    if (!empty($complaint['patient_id'])) {
        $sql = "SELECT * FROM patient_information WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $complaint['patient_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $patient = $result->fetch_assoc();
        $stmt->close();
    }

    // ✅ Step 3: Get doctor details (if available in patient)
    $doctor = null;
    if (!empty($patient['doctor'])) {
        $sql = "SELECT * FROM doctors WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $patient['doctor']);
        $stmt->execute();
        $result = $stmt->get_result();
        $doctor = $result->fetch_assoc();
        $stmt->close();
    }

    // ✅ Step 4: Get business info (if available in complaint or patient)
    $business = null;
    $businessAccNo = !empty($complaint['acc_no']) ? $complaint['acc_no'] : (!empty($patient['acc_no']) ? $patient['acc_no'] : null);
    if (!empty($businessAccNo)) {
        $sql = "SELECT * FROM business_information WHERE acc_no = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $businessAccNo);
        $stmt->execute();
        $result = $stmt->get_result();
        $business = $result->fetch_assoc();
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'complaint' => $complaint,
            'patient' => $patient,
            'doctor' => $doctor,
            'business' => $business
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
