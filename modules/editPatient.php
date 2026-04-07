<?php
session_start();

require_once 'db_connect.php';

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$status = isset($_POST['status']) ? 1 : 0;

$modified_time = date("Y-m-d");
$modified_by = $_SESSION['username'] ?? 'Unknown';

$stmt = $conn->prepare("
    UPDATE patient_information SET
        last_name = ?, 
        first_name = ?, 
        middle_name = ?, 
        birthdate = ?, 
        sex = ?, 
        height = ?, 
        weight = ?, 
        mc = ?, 
        pa = ?, 
        mco = ?, 
        mco_no = ?, 
        phone = ?, 
        alt_phone = ?, 
        emergency_name = ?, 
        emergency_rel = ?, 
        emergency_number = ?, 
        email = ?, 
        address = ?, 
        city = ?, 
        state = ?, 
        zip = ?, 
        ref_by = ?, 
        doctor = ?, 
        route = ?, 
        modified_time = ?, 
        modified_by = ?, 
        status = ?,
        status_2 = ?
    WHERE id = ?
");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

// Correct type string: 20 strings (s), 3 integers (i), 1 string for date, 1 string for modified_by, 1 integer for status, 1 integer for id
$stmt->bind_param(
    "sssssssssssssssssssssiiissisi",
    $_POST['last-name'],         // s
    $_POST['first-name'],        // s
    $_POST['middle-name'],       // s
    $_POST['birthdate'],         // s
    $_POST['gender'],            // s
    $_POST['height'],            // s
    $_POST['weight'],            // s
    $_POST['mc'],                // s
    $_POST['pa'],                // s
    $_POST['mco'],               // s
    $_POST['mco_no'],            // s
    $_POST['phone'],             // s
    $_POST['alt_phone'],         // s
    $_POST['emergency_name'],    // s
    $_POST['emergency_rel'],     // s
    $_POST['emergency_no'],      // s
    $_POST['email'],             // s
    $_POST['street-add'],        // s
    $_POST['city'],              // s
    $_POST['state'],             // s
    $_POST['zip'],               // s
    $_POST['ref_by'],            // i
    $_POST['referring-dr'],      // i (doctor)
    $_POST['route'],             // i
    $modified_time,              // s
    $modified_by,                // s
    $status,                     // i
    $_POST['status_2'],         // i
    $_POST['acc-no']             // i (WHERE id = ?)
);

if ($stmt->execute()) {
    // Optional: Log activity
    $activity = "Updated patient ID: " . $_POST['acc-no'];
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
    if ($log) {
        $log->bind_param("ssss", $modified_by, $activity, $date, $time);
        $log->execute();
        $log->close();
    }

    header("Location: ../list/patients.php?updated=1");
    exit();
} else {
    echo "Error updating patient: " . $stmt->error;
    header("Location: ../list/patients.php?error=1");
}

// Prevent warning if stmt failed
if ($stmt) $stmt->close();
$conn->close();
?>
