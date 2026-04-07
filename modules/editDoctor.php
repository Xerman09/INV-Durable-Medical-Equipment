<?php
session_start(); // Make sure session is started to access $_SESSION['username']

require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Parse status
$status = isset($_POST['status']) && $_POST['status'] === 'on' ? 'inactive' : 'active';
$referring = isset($_POST['referring']) && $_POST['referring'] === 'on' ? 'yes' : 'no';
$rendering = isset($_POST['rendering']) && $_POST['rendering'] === 'on' ? 'yes' : 'no';
$modifiedBy = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';

$stmt = $conn->prepare("
    UPDATE doctors SET 
        last_name = ?, first_name = ?, middle_name = ?, taxonomy = ?,
        street_address = ?, city = ?, state = ?, zip = ?,
        phone = ?, fax = ?, referring = ?, rendering = ?,
        initials = ?, doctor_type = ?, email_add = ?,
        upin = ?, medicaid_no = ?, npi = ?, tax_id = ?, 
        other_id = ?, qual = ?, comments = ?, status = ?, modified_by = ?
    WHERE id = ?
");

$stmt->bind_param(
    "ssssssssssssssssssssssssi",
    $_POST['last-name'],
    $_POST['first-name'],
    $_POST['middle-name'],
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
    $_POST['npi'],
    $_POST['tax_id'],
    $_POST['other_id'],
    $_POST['qual'],
    $_POST['comments'],
    $status,
    $modifiedBy,
    $_POST['id']
);

if ($stmt->execute()) {
    // ✅ Insert into audit trail after successful update
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown';
    $activity = "Updated doctor ID #" . $_POST['id'] . " - " . $_POST['last-name'] . ", " . $_POST['first-name'];
    $date = date("Y-m-d");
    $time = date("H:i:s");

    $log = $conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
    $log->bind_param("ssss", $username, $activity, $date, $time);
    $log->execute();
    $log->close();

    header("Location: ../list/doctors.php?updated=1");
    exit();
} else {
    echo "Error updating doctor: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
