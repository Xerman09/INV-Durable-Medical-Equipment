<?php
// update_barcode.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$parent = '../'; // adjust if needed
require_once $parent . 'auth.php';
require_login(); // enforce login
require_once $parent . 'db_connect.php';

// If your auth doesn't start the session, uncomment the next line:
// session_start();

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_POST['barcode']) || trim($_POST['barcode']) === '') {
        throw new Exception('Missing barcode');
    }

    $barcode = trim($_POST['barcode']);

    // Optional fields client can send (note + esignature path, etc.)
    // We still do NOT trust client for delivered_by/deliver_date/status.
    $allowedFields = [
        'acc_no','category','order_taken_by','patient_acc','note',
        'tax','tax_value','updated','delivery_truck','file','last_update_by',
        'esignature' // relative PNG path from save_signature.php
    ];

    $conn = getDatabaseConnection(); // mysqli

    // 1) Get DB server time for consistency with stored value
    $nowRes = $conn->query("SELECT NOW() AS now");
    if (!$nowRes) {
        throw new Exception('Failed to fetch server time: ' . $conn->error);
    }
    $rowNow = $nowRes->fetch_assoc();
    $deliveredAt = $rowNow['now'] ?? date('Y-m-d H:i:s'); // fallback to PHP time
    $nowRes->free();

    // 2) Build dynamic update list
    $updates = [];
    $params  = [];
    $types   = '';

    foreach ($allowedFields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] !== '') {
            $updates[] = "`$field`=?";
            $params[]  = $_POST[$field];
            $types    .= 's';
        }
    }

    // Server-side enforced fields
    $deliveredBy = isset($_SESSION['username']) ? (string)$_SESSION['username'] : 'SYSTEM';
    $updates[]   = "`delivered_by`=?";
    $params[]    = $deliveredBy;
    $types      .= 's';

    // Use the exact timestamp we fetched
    $updates[]   = "`deliver_date`=?";
    $params[]    = $deliveredAt;
    $types      .= 's';

    // Constant status
    $updates[] = "`status`='DELIVERED'";

    if (empty($updates)) {
        throw new Exception('No fields to update');
    }

    $sql = "UPDATE `barcodes` SET " . implode(', ', $updates) . " WHERE `barcode`=?";
    $params[] = $barcode;
    $types   .= 's';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);

    if (!$stmt->execute()) {
        throw new Exception("Update failed: " . $stmt->error);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Barcode info updated successfully',
        'data' => [
            'status'          => 'DELIVERED',
            'delivered_by'    => $deliveredBy,
            'deliver_date'    => $deliveredAt, // ← exact value saved
            'barcode'         => $barcode
        ]
    ]);

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
