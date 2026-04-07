<?php
header('Content-Type: application/json');
include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data['id'] ?? 0);

if ($id <= 0) {
    $response['message'] = 'Invalid item ID';
    echo json_encode($response);
    exit;
}

try {
    $sql = "DELETE FROM bundle_item WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Item deleted successfully';
    } else {
        $response['message'] = 'Delete failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
