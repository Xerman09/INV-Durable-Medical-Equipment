<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

// ✅ Ensure acc_no exists in session
if (!isset($_SESSION['business_info']['acc_no'])) {
    $response['message'] = 'Unauthorized: acc_no missing from session';
    echo json_encode($response);
    exit;
}

$acc_no = $_SESSION['business_info']['acc_no'];

// ✅ Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

$bundle_id = trim($data['bundle_id'] ?? '');
$qty = intval($data['qty'] ?? 0);
$hcpc = trim($data['hcpc'] ?? '');
$description = trim($data['description'] ?? '');
$item_option = trim($data['item_option'] ?? 'PURCHASE');
$billed = trim($data['billed'] ?? 0.00);

if (empty($description)) {
    $response['message'] = 'Description are required';
    echo json_encode($response);
    exit;
}

try {
    // ✅ Updated SQL with acc_no
    $sql = "INSERT INTO bundle_item (bundle_id, acc_no, qty, hcpc, description, item_option, billed, tax, amount, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, NOW())";
    
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $response['message'] = 'Prepare failed: ' . $conn->error;
        echo json_encode($response);
        exit;
    }

    // ✅ Bind parameters (bundle_id, acc_no, qty, hcpc, description, item_option)
    $stmt->bind_param("ssisssd", $bundle_id, $acc_no, $qty, $hcpc, $description, $item_option, $billed);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Item added successfully';
        $response['data'] = [
            'id' => $stmt->insert_id,
            'bundle_id' => $bundle_id,
            'acc_no' => $acc_no,
            'qty' => $qty,
            'hcpc' => $hcpc,
            'description' => $description,
            'item_option' => $item_option,
            'billed' => 0.00,
            'tax' => 0.00,
            'amount' => 0.00
        ];
    } else {
        $response['message'] = 'Insert failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
