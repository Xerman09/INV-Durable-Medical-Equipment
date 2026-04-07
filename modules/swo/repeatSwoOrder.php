<?php
header('Content-Type: application/json');
session_start();

include '../db_connect.php';
$conn = getDatabaseConnection();

include_once '../function.php';
require_once '../../classes/Logger.php';

$username = getUsername('../../signin.php');
$userId = $_SESSION['inv_user_id'] ?? null; // Ensure user ID is available
$acc_no = acc_no('../../signin.php');

try {
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['barcode']) || !isset($data['patientAcc'])) {
        throw new Exception("Missing required fields");
    }

    $barcode = intval($data['barcode']);
    $patientAcc = intval($data['patientAcc']);

    // Step 1: Get the original swo record
    $stmt = $conn->prepare("SELECT * FROM swo WHERE barcode = ?");
    $stmt->bind_param("i", $barcode);
    $stmt->execute();
    $result = $stmt->get_result();
    $originalSwo = $result->fetch_assoc();
    $stmt->close();

    if (!$originalSwo) {
        echo json_encode(['success' => false, 'error' => 'SWO barcode not found']);
        exit;
    }
    // Step 2: Insert a new swo row with same data and custom PHP timestamp
    $createdDate = date('Y-m-d H:i:s');

    $insert = $conn->prepare("
        INSERT INTO swo (
            acc_no, patient, created_by, created_date,
            p_insurance, p_name, p_phone, p_mbi,
            s_insurance, s_name, s_phone, s_mei,
            icd_code, type
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            ?, ?)
    ");

    $insert->bind_param(
        "iissssssssssss",
        $acc_no,
        $originalSwo['patient'],
        $userId,
        $createdDate,
        $originalSwo['p_insurance'],
        $originalSwo['p_name'],
        $originalSwo['p_phone'],
        $originalSwo['p_mbi'],
        $originalSwo['s_insurance'],
        $originalSwo['s_name'],
        $originalSwo['s_phone'],
        $originalSwo['s_mei'],
        $originalSwo['icd_code'],
        $originalSwo['type']
    );


    if (!$insert->execute()) {
        throw new Exception("Failed to insert new SWO: " . $conn->error);
    }

    $newBarcode = $insert->insert_id;
    $insert->close();

    // Step 3: Copy swo_item rows
    $itemStmt = $conn->prepare("SELECT * FROM swo_items WHERE barcode = ?");
    $itemStmt->bind_param("i", $barcode);
    $itemStmt->execute();
    $itemsResult = $itemStmt->get_result();
    $itemStmt->close();

    $insertItem = $conn->prepare("
        INSERT INTO swo_items (barcode, code, `desc`, `option`, criteria_1, criteria_2)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    while ($item = $itemsResult->fetch_assoc()) {
        $insertItem->bind_param(
            "isssss",
            $newBarcode,
            $item['code'],
            $item['desc'],
            $item['option'],
            $item['criteria_1'],
            $item['criteria_2']
        );
        $insertItem->execute();
    }

    $insertItem->close();

    // Step 4: Activity Log
    $logger = new Logger($conn, $username);
    $logger->log("Repeated SWO Order from barcode $barcode to $newBarcode");

    // Final response
    echo json_encode(['success' => true, 'newBarcode' => $newBarcode]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
