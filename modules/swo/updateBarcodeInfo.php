<?php
header('Content-Type: application/json');
require_once '../db_connect.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Allowed fields for update
    $allowedFields = [
        'acc_no', 'category', 'order_taken_by', 'patient_acc', 'note',
        'tax', 'tax_value', 'updated', 'deliver_date', 'delivered_by',
        'delivery_truck', 'file', 'status', 'last_update_by'
    ];

    // Validate required barcode field
    if (!isset($_POST['barcode']) || empty($_POST['barcode'])) {
        throw new Exception('Missing barcode');
    }

    $barcode = trim($_POST['barcode']);

    // Build dynamic SQL for fields to update
    $updates = [];
    $params = [];
    $types = '';

    foreach ($allowedFields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] !== '') {
            $updates[] = "`$field`=?";
            $params[] = $_POST[$field];
            $types .= 's';
        }
    }

    if (empty($updates)) {
        throw new Exception('No fields to update');
    }

    // Final SQL
    $sql = "UPDATE `barcodes` SET " . implode(', ', $updates) . " WHERE `barcode`=?";
    $params[] = $barcode;
    $types .= 's';

    $conn = getDatabaseConnection();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Barcode info updated successfully']);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
