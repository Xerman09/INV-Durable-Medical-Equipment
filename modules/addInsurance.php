<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);
require_once 'db_connect.php';

$response = [];

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Business account number not found in session');
    }

    // Business account number
    $acc_no = $_SESSION['business_info']['acc_no'];
    $insurance_name = trim($_POST['insurance_name']);

    // ✅ Duplicate check
    $check = $conn->prepare("
        SELECT COUNT(*) 
        FROM insurance_companies 
        WHERE acc_no = ? AND LOWER(insurance_company_name) = LOWER(?)
    ");
    $check->bind_param("is", $acc_no, $insurance_name);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count > 0) {
        $response = ['status' => 'error', 'message' => 'Insurance company already exists'];
        header("Location: ../file_management/insurance.php?error=Insurance company already exist");
        exit();
    }

    // Dates
    $created_at = date('Y-m-d');
    $updated_at = date('Y-m-d');
    $modified_by = $_SESSION['username'] ?? 'admin';

    // Checkbox and radio values
    $allow_legacy = isset($_POST['allow_legacy']) ? 1 : 0;
    $insurance_inactive = isset($_POST['insurance_inactive']) ? 1 : 0;
    $using_evv = isset($_POST['using_evv']) ? 1 : 0;
    $accept_assignment = isset($_POST['accept_assignment']) ? 1 : 0;
    $federal_tax_id = isset($_POST['federal_tax_id']) ? strtolower($_POST['federal_tax_id']) : null;

    // Prepare SQL
    $stmt = $conn->prepare("
        INSERT INTO insurance_companies (
            acc_no,
            insurance_company_name, allow_legacy, insurance_inactive,
            street_address, city, state, zip, phone,
            payer_id, claim_type, free_schedule, payment_source,
            npi, tax_id, legacy_num, taxonomy,
            using_evv, comment, federal_tax_id, accept_assignment,
            created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "issssssssssssssssssssss",
        $acc_no,
        $insurance_name,
        $allow_legacy,
        $insurance_inactive,
        $_POST['street_address'],
        $_POST['city'],
        $_POST['state'],
        $_POST['zip'],
        $_POST['phone'],
        $_POST['payer_id'],
        $_POST['claim_type'],
        $_POST['fee_schedule'],
        $_POST['payment_source'],
        $_POST['npi'],
        $_POST['tax_id'],
        $_POST['legacy_num'],
        $_POST['taxonomy'],
        $using_evv,
        $_POST['comment'],
        $federal_tax_id,
        $accept_assignment,
        $created_at,
        $updated_at
    );

    if ($stmt->execute()) {
        // Log activity
        $username = $_SESSION['username'] ?? 'Unknown';
        $activity = "Added insurance: " . $insurance_name;
        $date = date("Y-m-d");
        $time = date("H:i:s");

        $log = $conn->prepare("INSERT INTO log_activity (acc_no, username, activity, date, time) VALUES (?, ?, ?, ?, ?)");
        $log->bind_param("issss", $acc_no, $username, $activity, $date, $time);
        $log->execute();
        $log->close();

        $response = ['status' => 'success', 'message' => 'Insurance added successfully'];
        header("Location: ../file_management/insurance.php?success=1");
    } else {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);
