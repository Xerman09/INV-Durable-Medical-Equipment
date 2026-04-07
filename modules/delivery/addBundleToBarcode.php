<?php
header('Content-Type: application/json');
include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);
$bundle_id = $data['bundle_id'] ?? '';
$barcode = intval($data['barcode'] ?? 0);
//$bundle_id = '3';
//$barcode = '24000060';
if (empty($bundle_id) || $barcode <= 0) {
    $response['message'] = 'Missing bundle ID or barcode.';
    echo json_encode($response);
    exit;
}

try {
    // Fetch items from the selected bundle
    $stmt = $conn->prepare("SELECT qty, hcpc, description, item_option, billed FROM bundle_item WHERE bundle_id = ?");
    $stmt->bind_param("s", $bundle_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$items) {
        $response['message'] = 'No items found for this bundle.';
        echo json_encode($response);
        exit;
    }

    // Insert items into `items` table (barcode-related items)
    $insertStmt = $conn->prepare("INSERT INTO items (barcode, qty, hcpc, description, item_option, billed, tax, amount, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, 0.00, 0.00, NOW(), NOW())");

    foreach ($items as $item) {
        $insertStmt->bind_param("iisssd", $barcode, $item['qty'], $item['hcpc'], $item['description'], $item['item_option'], $item['billed']);
        $insertStmt->execute();
    }
    $insertStmt->close();

    // Fetch updated items for this barcode
    $stmt = $conn->prepare("SELECT * FROM items WHERE barcode = ?");
    $stmt->bind_param("i", $barcode);
    $stmt->execute();
    $updatedItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $response['success'] = true;
    $response['message'] = 'Bundle items added to barcode successfully.';
    $response['items'] = $updatedItems;

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
