<?php
header('Content-Type: application/json');
session_start();

// Database connection
require_once '../db_connect.php';
include_once '../function.php';

$conn = getDatabaseConnection();
$acc_no = acc_no('../../signin.php');

// Check for DB connection error
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// Check if `id` is provided via GET
if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["error" => "Missing patient ID"]);
    exit;
}

$patient_id = intval($_GET['id']);

// ✅ Prepare query based on acc_no
if ($acc_no == 1) {
    // Admin can access any patient
    $sql_patient = "SELECT `id`, `acc_no`, `last_name`, `first_name`, `middle_name`, `birthdate`, `sex`, `height`, `weight`, `mc`, `pa`, `mco`, `mco_no`, `phone`, `alt_phone`, `emergency_name`, `emergency_rel`, `emergency_number`, `email`, `address`, `city`, `state`, `zip`, `ref_by`, `doctor`, `route`, `created_time`, `modified_time`, `modified_by`, `status`, `status_2` 
            FROM `patient_information` 
            WHERE id = ?";
    $stmt_patient = $conn->prepare($sql_patient);
    $stmt_patient->bind_param("i", $patient_id);
} else {
    // Non-admin: limit to own acc_no
    $sql_patient = "SELECT `id`, `acc_no`, `last_name`, `first_name`, `middle_name`, `birthdate`, `sex`, `height`, `weight`, `mc`, `pa`, `mco`, `mco_no`, `phone`, `alt_phone`, `emergency_name`, `emergency_rel`, `emergency_number`, `email`, `address`, `city`, `state`, `zip`, `ref_by`, `doctor`, `route`, `created_time`, `modified_time`, `modified_by`, `status`, `status_2` 
            FROM `patient_information` 
            WHERE id = ? AND acc_no = ?";
    $stmt_patient = $conn->prepare($sql_patient);
    $stmt_patient->bind_param("ii", $patient_id, $acc_no);
}

$stmt_patient->execute();
$result_patient = $stmt_patient->get_result();
$patient_data = $result_patient->fetch_assoc();


// ✅ Get business information
$sql_bus = "SELECT `image`, `name`, `street_add`, `city`, `state`, `zip`, `phone`, `email`, `fax`, `markup`, `created_by`, `created_at`, `status`, `theme` 
            FROM `business_information` 
            WHERE `acc_no` = ?";
$stmt_bus = $conn->prepare($sql_bus);
$stmt_bus->bind_param("s", $patient_data['acc_no']);
$stmt_bus->execute();
$result_bus = $stmt_bus->get_result();
$business_data = $result_bus->fetch_assoc();

// ✅ Output response
if ($patient_data) {
    echo json_encode([
        'patient' => $patient_data,
        'business' => $business_data
    ]);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Patient not found"]);
}

$conn->close();
