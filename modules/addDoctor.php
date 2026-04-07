<?php
declare(strict_types=1);

session_start();
require_once 'db_connect.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    http_response_code(500);
    exit('DB connection error');
}

// ---- Helpers ----
function post(string $key, bool $trim = true): ?string {
    if (!isset($_POST[$key])) return null;
    $v = (string)$_POST[$key];
    return $trim ? trim($v) : $v;
}
function redirect(string $path, array $params = []): void {
    $qs = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    header('Location: ' . $path . ($qs ? '?' . $qs : ''));
    exit();
}
function dupExists(mysqli $conn, int $accNo, string $ln, string $fn, string $npi): bool {
    $sql = "SELECT 1 FROM doctors WHERE acc_no = ? AND last_name = ? AND first_name = ? AND npi = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('isss', $accNo, $ln, $fn, $npi);
    $stmt->execute();
    $found = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $found;
}
function countDoctorsForAcc(mysqli $conn, int $accNo): int {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM doctors WHERE acc_no = ?");
    $stmt->bind_param('i', $accNo);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return (int)$cnt;
}
function logActivity(mysqli $conn, int $accNo, string $username, string $activity): void {
    $date = date('Y-m-d');
    $time = date('H:i:s');
    $stmt = $conn->prepare("INSERT INTO log_activity (acc_no, username, activity, date, time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $accNo, $username, $activity, $date, $time);
    $stmt->execute();
    $stmt->close();
}

// ---- Inputs ----
$acc_no = isset($_SESSION['business_info']['acc_no']) ? (int)$_SESSION['business_info']['acc_no'] : 0;
if ($acc_no <= 0) {
    http_response_code(400);
    exit('Missing/invalid acc_no');
}

$created_time = date('Y-m-d');
$modified_time = date('Y-m-d');
$modified_by = post('modified_by') ?? 'admin';

// checkboxes / toggles
$referring = post('referring') ?? 'no';   // expect 'yes'/'no'
$rendering = post('rendering') ?? 'no';   // expect 'yes'/'no'
$status    = (post('status') === 'inactive') ? 'inactive' : 'active';

// required for dup check
$last_name  = post('last-name') ?? '';
$first_name = post('first-name') ?? '';
$npi        = post('npi') ?? '';

if ($last_name === '' || $first_name === '' || $npi === '') {
    redirect('../list/doctors.php', ['error' => 'Missing required fields']);
}

// Demo limit
if ($acc_no === 1001) {
    $DEMO_MAX = 1;
    if (countDoctorsForAcc($conn, $acc_no) >= $DEMO_MAX) {
        redirect('../list/doctors.php', ['error' => 'Exceed Demo Limit']);
    }
}

// Duplicate guard
if (dupExists($conn, $acc_no, $last_name, $first_name, $npi)) {
    redirect('../list/doctors.php', ['error' => 'Doctor already exists']);
}

// ---- Collect ALL bound values into variables (no expressions in bind_param) ----
$middle_name = post('middle-name');
$taxonomy    = post('taxonomy');
$street_addr = post('street_add');
$city        = post('city');
$state       = post('state');
$zip         = post('zip');
$phone       = post('phone');
$fax         = post('fax');
$initials    = post('initials');
$doctor_type = post('type');
$email_add   = post('email');
$upin        = post('upin');
$medicaid_no = post('medicaid');
$tax_id      = post('tax_id');
$other_id    = post('other_id');
$qual        = post('qual');
$comments    = post('comments');

// ---- Insert ----
$sql = "
INSERT INTO doctors (
    acc_no, last_name, first_name, middle_name, taxonomy,
    street_address, city, state, zip,
    phone, fax, referring, rendering,
    initials, doctor_type, email_add,
    upin, medicaid_no, npi, tax_id,
    other_id, qual, comments, status,
    created_date, modified_date, modified_by
) VALUES (
    ?, ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?
)";
$stmt = $conn->prepare($sql);
$stmt->bind_param(
    'issssssssssssssssssssssssss', // 1 int + 26 strings = 27 params
    $acc_no,
    $last_name,
    $first_name,
    $middle_name,
    $taxonomy,
    $street_addr,
    $city,
    $state,
    $zip,
    $phone,
    $fax,
    $referring,
    $rendering,
    $initials,
    $doctor_type,
    $email_add,
    $upin,
    $medicaid_no,
    $npi,
    $tax_id,
    $other_id,
    $qual,
    $comments,
    $status,
    $created_time,
    $modified_time,
    $modified_by
);

if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    http_response_code(500);
    exit("Insert failed: {$err}");
}
$stmt->close();

// ---- Log & redirect ----
$username = $_SESSION['username'] ?? 'Unknown';
logActivity($conn, $acc_no, $username, "Added doctor: {$last_name}, {$first_name}");

$conn->close();
redirect('../list/doctors.php', ['success' => '1']);
