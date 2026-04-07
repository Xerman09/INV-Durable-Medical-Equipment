<?php
declare(strict_types=1);

session_start();
require_once 'db_connect.php';

// --- Errors (turn off in production) ---
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// --- DB ---
$conn = getDatabaseConnection();
if ($conn->connect_error) {
    http_response_code(500);
    exit('DB connection error');
}

// --- Helpers ---
function post(string $key, bool $trim = true): ?string {
    if (!isset($_POST[$key])) return null;
    $v = (string)$_POST[$key];
    return $trim ? trim($v) : $v;
}

function toIntOrNull(?string $v): ?int {
    if ($v === null || $v === '') return null;
    return (int)$v;
}

function normalizeDate(?string $v): ?string {
    if (!$v) return null;
    // Accepts YYYY-MM-DD or anything strtotime can parse; outputs YYYY-MM-DD
    $ts = strtotime($v);
    return $ts ? date('Y-m-d', $ts) : null;
}

function redirect(string $path, array $params = []): void {
    // Prevent header injection
    $qs = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    header("Location: {$path}" . ($qs ? "?{$qs}" : ''));
    exit();
}

function dupExists(mysqli $conn, string $ln, string $fn, string $birth, int $accNo): bool {
    $sql = "SELECT 1 FROM patient_information
            WHERE last_name = ? AND first_name = ? AND birthdate = ? AND acc_no = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $ln, $fn, $birth, $accNo);
    $stmt->execute();
    $found = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $found;
}

function countPatientsForAcc(mysqli $conn, int $accNo): int {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM patient_information WHERE acc_no = ?");
    $stmt->bind_param("i", $accNo);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return (int)$cnt;
}

function logActivity(mysqli $conn, int $accNo, string $username, string $activity): void {
    $date = date('Y-m-d');
    $time = date('H:i:s');
    $stmt = $conn->prepare("
        INSERT INTO log_activity (acc_no, username, activity, date, time)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issss", $accNo, $username, $activity, $date, $time);
    $stmt->execute();
    $stmt->close();
}

// --- Gather & validate inputs ---
$acc_no = isset($_SESSION['business_info']['acc_no']) ? (int)$_SESSION['business_info']['acc_no'] : 0;
if ($acc_no <= 0) {
    http_response_code(400);
    exit('Missing/invalid acc_no');
}

$last_name   = (string)post('last-name');
$first_name  = (string)post('first-name');
$birthdate   = normalizeDate(post('birthdate'));
$middle_name = (string)post('middle-name');
$gender      = (string)post('gender');

if ($last_name === '' || $first_name === '' || !$birthdate) {
    redirect('../list/patients.php', ['error' => 'Missing required fields']);
}

// Integers (nullable)
$ref_by  = toIntOrNull(post('ref_by'));
$doctor  = toIntOrNull(post('referring-dr'));
$route   = toIntOrNull(post('route'));

// Other fields (nullable ok)
$height          = post('height', true);
$weight          = post('weight', true);
$mc              = post('mc', true);
$pa              = post('pa', true);
$mco             = post('mco', true);
$mco_no          = post('mco_no', true);
$phone           = post('phone', true);
$alt_phone       = post('alt_phone', true);
$emergency_name  = post('emergency_name', true);
$emergency_rel   = post('emergency_rel', true);
$emergency_no    = post('emergency_no', true);
$email           = post('email', true);
$address         = post('street-add', true);
$city            = post('city', true);
$state           = post('state', true);
$zip             = post('zip', true);

$created_time = date('Y-m-d');
$modified_time = date('Y-m-d');
$modified_by = post('modified_by') ?? 'admin';
$status = 0;

// --- Demo account rule ---
if ($acc_no === 1001) {
    // Limit to 5 demo patients total (blocks when 5 already exist)
    $DEMO_MAX = 5;
    if (countPatientsForAcc($conn, $acc_no) >= $DEMO_MAX) {
        redirect('../list/patients.php', ['error' => 'Exceed Demo Limit']);
    }
}

// --- Dup check ---
if (dupExists($conn, $last_name, $first_name, $birthdate, $acc_no)) {
    redirect('../list/patients.php', ['error' => 'Patient already exists']);
}

// --- Insert patient ---
$sql = "
INSERT INTO patient_information (
    acc_no, last_name, first_name, middle_name, birthdate, sex, height, weight,
    mc, pa, mco, mco_no,
    phone, alt_phone, emergency_name, emergency_rel, emergency_number, email,
    address, city, state, zip,
    ref_by, doctor, route,
    created_time, modified_time, modified_by, status
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, ?, ?,
    ?, ?, ?, ?
)";
$stmt = $conn->prepare($sql);

// Types: i (acc_no), then a run of s, then i for ref_by/doctor/route, then s s s i for created/modified/by/status
// Matches exactly 28 params.
$stmt->bind_param(
    "issssssssssssssssssssssiisssi",
    $acc_no,
    $last_name,
    $first_name,
    $middle_name,
    $birthdate,
    $gender,
    $height,
    $weight,
    $mc,
    $pa,
    $mco,
    $mco_no,
    $phone,
    $alt_phone,
    $emergency_name,
    $emergency_rel,
    $emergency_no,
    $email,
    $address,
    $city,
    $state,
    $zip,
    $ref_by,
    $doctor,
    $route,
    $created_time,
    $modified_time,
    $modified_by,
    $status
);

if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    http_response_code(500);
    exit("Insert failed: {$err}");
}
$stmt->close();

// --- Log & redirect ---
$username = isset($_SESSION['username']) ? (string)$_SESSION['username'] : 'Unknown';
logActivity($conn, $acc_no, $username, "Added patient: {$last_name}, {$first_name}");

$conn->close();
redirect('../list/patients.php', ['success' => '1']);
