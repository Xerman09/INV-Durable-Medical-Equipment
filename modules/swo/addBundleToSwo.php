<?php
header('Content-Type: application/json');
session_start();

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

// Get username and acc_no
$username = getUsername('../../signin.php');
$acc_no = acc_no('../../signin.php');

// Parse JSON input
$data = json_decode(file_get_contents("php://input"), true);
$bundle_id = $data['bundle_id'] ?? '';
$barcode = intval($data['barcode'] ?? 0);

if (empty($bundle_id) || $barcode <= 0) {
    $response['message'] = 'Missing bundle ID or barcode.';
    echo json_encode($response);
    exit;
}

try {
    // Fetch items from swo_bundle_item
    $stmt = $conn->prepare("SELECT code, `desc`, `option`, criteria_1, criteria_2 FROM swo_bundle_item WHERE bundle_id = ?");
    $stmt->bind_param("s", $bundle_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$items) {
        $response['message'] = 'No items found for this bundle.';
        echo json_encode($response);
        exit;
    }

    // Insert items into swo_items
    $insertStmt = $conn->prepare("INSERT INTO swo_items (barcode, code, `desc`, `option`, criteria_1, criteria_2) 
                                  VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $insertStmt->bind_param(
            "isssss",
            $barcode,
            $item['code'],
            $item['desc'],
            $item['option'],
            $item['criteria_1'],
            $item['criteria_2']
        );
        $insertStmt->execute();
    }
    $insertStmt->close();

    // Fetch updated swo_items for this barcode
    $stmt = $conn->prepare("SELECT * FROM swo_items WHERE barcode = ?");
    $stmt->bind_param("i", $barcode);
    $stmt->execute();
    $updatedItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Log the activity
    $logger = new Logger($conn, $username);
    $logger->log("Added bundle ID $bundle_id to SWO barcode $barcode (acc_no: $acc_no)");

    $response['success'] = true;
    $response['message'] = 'Bundle items added to SWO successfully.';
    $response['items'] = $updatedItems;

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
