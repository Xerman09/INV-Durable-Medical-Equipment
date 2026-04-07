<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../db_connect.php'; // Adjust this path if needed

// Decode JSON input
$data = json_decode(file_get_contents('php://input'), true);

// Validate and sanitize
$barcode = isset($data['barcode']) ? trim($data['barcode']) : '';
$tax = isset($data['tax']) ? intval($data['tax']) : 0;

if (empty($barcode)) {
    echo json_encode(['success' => false, 'error' => 'Missing barcode']);
    exit;
}

// Get DB connection
$conn = getDatabaseConnection();

// Prepare query based on tax value
if ($tax === 0) {
    // If tax = 0, set tax_value to 0 as well
    $query = "UPDATE barcodes SET tax = ?, tax_value = 0 WHERE barcode = ?";
} else {
    // If tax > 0, only update tax (keep existing tax_value)
    $query = "UPDATE barcodes SET tax = ? WHERE barcode = ?";
}

$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => $conn->error]);
    exit;
}

$stmt->bind_param("is", $tax, $barcode);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}

// Close resources
$stmt->close();
$conn->close();
?>
