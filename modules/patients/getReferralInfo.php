<?php
header('Content-Type: application/json');
session_start();

require_once '../db_connect.php';
include_once '../function.php';

$conn = getDatabaseConnection();
$acc_no = acc_no('../../signin.php');

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["error" => "Missing patient ID"]);
    exit;
}

$patient_id = intval($_GET['id']);

// ✅ Get patient info
if ($acc_no == 1) {
    $sql_patient = "SELECT * FROM `patient_information` WHERE id = ?";
    $stmt_patient = $conn->prepare($sql_patient);
    $stmt_patient->bind_param("i", $patient_id);
} else {
    $sql_patient = "SELECT * FROM `patient_information` WHERE id = ? AND acc_no = ?";
    $stmt_patient = $conn->prepare($sql_patient);
    $stmt_patient->bind_param("ii", $patient_id, $acc_no);
}

$stmt_patient->execute();
$result_patient = $stmt_patient->get_result();
$patient_data = $result_patient->fetch_assoc();

if (!$patient_data) {
    http_response_code(404);
    echo json_encode(["error" => "Patient not found"]);
    exit;
}

// ✅ Get business information
$sql_bus = "SELECT `image`, `name`, `street_add`, `city`, `state`, `zip`, `phone`, `email`, `fax`, `markup`, `created_by`, `created_at`, `status`, `theme` 
            FROM `business_information` 
            WHERE `acc_no` = ?";
$stmt_bus = $conn->prepare($sql_bus);
$stmt_bus->bind_param("s", $patient_data['acc_no']);
$stmt_bus->execute();
$result_bus = $stmt_bus->get_result();
$business_data = $result_bus->fetch_assoc();

// ✅ Get doctor information
$doctor_data = null;
if (!empty($patient_data['doctor'])) {
    $sql_doc = "SELECT `id`, `last_name`, `first_name`, `middle_name`, `street_address`, `city`, `state`, `zip`, `phone`, `fax`, `email_add`, `medicaid_no`, `npi` 
                FROM `doctors` 
                WHERE `id` = ?";
    $stmt_doc = $conn->prepare($sql_doc);
    $stmt_doc->bind_param("i", $patient_data['doctor']);
    $stmt_doc->execute();
    $result_doc = $stmt_doc->get_result();
    $doctor_data = $result_doc->fetch_assoc();
}

// ✅ Output response
echo json_encode([
    'patient' => $patient_data,
    'business' => $business_data,
    'doctor' => $doctor_data
]);

$conn->close();
