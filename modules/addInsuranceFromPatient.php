<?php
header('Content-Type: application/json');
session_start();

require_once 'db_connect.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Set defaults
    $created_date = date('Y-m-d');
    $modified_date = date('Y-m-d');
    $modified_by = $_SESSION['username'] ?? 'admin';

    $allow_legacy       = isset($_POST['allow_legacy']) ? 1 : 0;
    $insurance_inactive = isset($_POST['insurance_inactive']) ? 1 : 0;
    $using_evv          = isset($_POST['using_evv']) ? 1 : 0;
    $accept_assignment  = isset($_POST['accept_assignment']) ? 1 : 0;
    $federal_tax_id     = isset($_POST['federal_tax_id']) ? strtolower($_POST['federal_tax_id']) : null;

    $acc_no = $_SESSION['business_info']['acc_no'];
    $insurance_name = trim($_POST['insurance_name']);

    // ✅ Step 1: Duplicate check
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
        echo json_encode(['error' => 'Insurance company already exists']);
        http_response_code(409); // Conflict
        exit();
    }

    // ✅ Step 2: Insert into DB
    $stmt = $conn->prepare("
        INSERT INTO insurance_companies (
            acc_no, insurance_company_name, allow_legacy, insurance_inactive,
            street_address, city, state, zip, phone,
            payer_id, claim_type, free_schedule, payment_source,
            npi, tax_id, legacy_num, taxonomy,
            using_evv, comment, federal_tax_id, accept_assignment,
            created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ");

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
        $created_date,
        $modified_date
    );

    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        $newName = $insurance_name;

        // Log activity
        $username = $_SESSION['username'] ?? 'Unknown';
        $activity = "Added insurance: " . $newName;
        $date = date("Y-m-d");
        $time = date("H:i:s");

        $log = $conn->prepare("INSERT INTO log_activity (acc_no, username, activity, date, time) VALUES (?, ?, ?, ?, ?)");
        $log->bind_param("issss", $acc_no, $username, $activity, $date, $time);
        $log->execute();
        $log->close();

        echo json_encode(['id' => $newId, 'name' => $newName]);
    } else {
        throw new Exception("Database insert failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    http_response_code(500);
}
