<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
session_start();

require_once '../db_connect.php';
require_once '../function.php';

try {
    if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing or invalid barcode parameter'
        ]);
        exit;
    }

    $barcode = intval($_GET['barcode']);
    $conn = getDatabaseConnection();

    $acc_no = $_SESSION['business_info']['acc_no'];

    // ✅ Step 1: Fetch SWO record
    $sql = ($acc_no == 1)
        ? "SELECT * FROM swo WHERE barcode = ?"
        : "SELECT * FROM swo WHERE barcode = ? ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    ($acc_no == 1)
        ? $stmt->bind_param("i", $barcode)
        : $stmt->bind_param("i", $barcode);

    $stmt->execute();
    $result = $stmt->get_result();
    $swo = $result->fetch_assoc();
    $stmt->close();

    if (!$swo) {
        echo json_encode([
            'success' => false,
            'message' => 'No SWO record found for the provided barcode'
        ]);
        exit;
    }

    // ✅ Step 2: Get patient details
    $sql = "SELECT * FROM patient_information WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $swo['patient']);
    $stmt->execute();
    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();
    $stmt->close();

    // ✅ Step 3: Get doctor details (if available)
    $doctor = null;
    if (!empty($patient['doctor'])) {
        $sql = "SELECT * FROM doctors WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $patient['doctor']);
        $stmt->execute();
        $result = $stmt->get_result();
        $doctor = $result->fetch_assoc();
        $stmt->close();
    }

    // ✅ Step 4: Get business info (if available)
    $business = null;
    if (!empty($patient['acc_no'])) {
        $sql = "SELECT * FROM business_information WHERE acc_no = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $patient['acc_no']);
        $stmt->execute();
        $result = $stmt->get_result();
        $business = $result->fetch_assoc();
        $stmt->close();
    }

    // ✅ Step 5: Get SWO items
    $items = [];
    $sql = "SELECT * FROM swo_items WHERE barcode = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $barcode);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => [
            'swo' => $swo,
            'patient' => $patient,
            'doctor' => $doctor,
            'business' => $business,
            'items' => $items
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
