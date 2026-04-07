<?php
// Error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Convert checkbox values to ENUM format
$allow_legacy       = isset($_POST['allow_legacy']) ? 'yes' : 'no';
$insurance_inactive = isset($_POST['insurance_inactive']) ? 'yes' : 'no';
$using_evv          = isset($_POST['using_evv']) ? 'yes' : 'no';
$accept_assignment  = isset($_POST['accept_assignment']) ? 'yes' : 'no';

// Helper
function post($key, $default = '') {
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

// Assign variables
$insurance_name   = post('insurance_name');
$street_address   = post('street_address');
$city             = post('city');
$state            = post('state');
$zip              = post('zip');
$phone            = post('phone');
$payer_id         = post('payer_id');
$claim_type       = post('claim_type'); // varchar in DB
$fee_schedule     = post('fee_schedule'); // varchar in DB
$payment_source   = post('payment_source'); // varchar in DB
$npi              = post('npi');
$tax_id           = post('tax_id');
$legacy_num       = post('legacy_num');
$taxonomy         = post('taxonomy');
$comment          = post('comment');
$federal_tax_id   = strtolower(post('federal_tax_id')); // enum('ssn','ein')
$updated_at       = date("Y-m-d H:i:s");
$id               = (int)post('id');
$modifiedBy       = $_SESSION['username'] ?? 'Unknown';

// Prepare query
$stmt = $conn->prepare("
    UPDATE insurance_companies SET
        insurance_company_name = ?, allow_legacy = ?, insurance_inactive = ?, 
        street_address = ?, city = ?, state = ?, zip = ?, phone = ?, 
        payer_id = ?, claim_type = ?, free_schedule = ?, payment_source = ?, 
        npi = ?, tax_id = ?, legacy_num = ?, taxonomy = ?, using_evv = ?, 
        comment = ?, federal_tax_id = ?, accept_assignment = ?, updated_at = ?
    WHERE id = ?
");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

// All fields are strings (`s`) except id (last param)
$stmt->bind_param(
    "sssssssssssssssssssssi",
    $insurance_name,
    $allow_legacy,
    $insurance_inactive,
    $street_address,
    $city,
    $state,
    $zip,
    $phone,
    $payer_id,
    $claim_type,
    $fee_schedule,
    $payment_source,
    $npi,
    $tax_id,
    $legacy_num,
    $taxonomy,
    $using_evv,
    $comment,
    $federal_tax_id,
    $accept_assignment,
    $updated_at,
    $id
);

// Execute
if ($stmt->execute()) {
    // Log activity
    $activity = "Updated insurance ID #$id - $insurance_name";
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (acc_no, username, activity, date, time) VALUES (?, ?, ?, ?, ?)");
    if ($log) {
        $log->bind_param("issss", $acc_no, $modifiedBy, $activity, $date, $time);
        $log->execute();
        $log->close();
    }

    header("Location: ../file_management/insurance.php?updated=1");
    exit();
} else {
    echo "Error updating insurance: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
