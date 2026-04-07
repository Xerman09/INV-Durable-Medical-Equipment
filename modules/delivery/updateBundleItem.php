<?php
header('Content-Type: application/json');
include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data['id'] ?? 0);
$qty = intval($data['qty'] ?? 1);
$hcpc = $data['hcpc'] ?? '';
$description = $data['description'] ?? '';
$item_option = $data['item_option'] ?? '';
$billed = floatval($data['billed'] ?? 0.00);

try {
    $sql = "UPDATE bundle_item 
            SET qty = ?, hcpc = ?, description = ?, item_option = ?, billed = ?, updated_at = NOW()
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssdi", $qty, $hcpc, $description, $item_option, $billed, $id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Item updated successfully';
    } else {
        $response['message'] = 'Update failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
