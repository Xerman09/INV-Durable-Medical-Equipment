<?php
session_start();
require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$acc_no = $_SESSION['business_info']['acc_no'];

// Set default values for optional fields
$referring = isset($_POST['referring']) ? $_POST['referring'] : 'no';
$rendering = isset($_POST['rendering']) ? $_POST['rendering'] : 'no';
$status = isset($_POST['status']) ? 'inactive' : 'active';

// Form values
$last_name  = trim($_POST['last-name']);
$first_name = trim($_POST['first-name']);
$middle_name = trim($_POST['middle-name']);
$npi = trim($_POST['npi']);

// ✅ Step 1: Check for duplicate doctor in the same business
$check = $conn->prepare("
    SELECT COUNT(*) 
    FROM doctors 
    WHERE acc_no = ? 
      AND last_name = ? 
      AND first_name = ? 
      AND npi = ?
");
$check->bind_param("isss", $acc_no, $last_name, $first_name, $npi);
$check->execute();
$check->bind_result($count);
$check->fetch();
$check->close();

if ($count > 0) {
    echo json_encode(['error' => 'Doctor already exists.']);
    exit();
}

// ✅ Step 2: Insert the doctor
$stmt = $conn->prepare("
    INSERT INTO doctors (
        acc_no, last_name, first_name, middle_name, taxonomy,
        street_address, city, state, zip,
        phone, fax, referring, rendering,
        initials, doctor_type, email_add,
        upin, medicaid_no, npi, tax_id,
        other_id, qual, comments, status
    ) VALUES (
        ?, ?, ?, ?, ?, 
        ?, ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?, ?, ?
    )
");

$stmt->bind_param(
    "isssssssssssssssssssssss",
    $acc_no,
    $last_name,
    $first_name,
    $middle_name,
    $_POST['taxonomy'],
    $_POST['street_add'],
    $_POST['city'],
    $_POST['state'],
    $_POST['zip'],
    $_POST['phone'],
    $_POST['fax'],
    $referring,
    $rendering,
    $_POST['initials'],
    $_POST['type'],
    $_POST['email'],
    $_POST['upin'],
    $_POST['medicaid'],
    $npi,
    $_POST['tax_id'],
    $_POST['other_id'],
    $_POST['qual'],
    $_POST['comments'],
    $status
);

if ($stmt->execute()) {
    $username = $_SESSION['username'] ?? 'Unknown';
    $activity = "Added doctor: {$last_name}, {$first_name}";
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (acc_no, username, activity, date, time) VALUES (?, ?, ?, ?, ?)");
    $log->bind_param("issss", $acc_no, $username, $activity, $date, $time);
    $log->execute();
    $log->close();

    echo json_encode([
        'id' => $stmt->insert_id,
        'name' => "{$last_name}, {$first_name} {$middle_name}",
        'acc_no' => $acc_no,
        'npi' => $npi
    ]);

} else {
    echo json_encode(['error' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
