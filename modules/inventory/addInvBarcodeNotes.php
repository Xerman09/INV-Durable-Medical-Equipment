<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

// --- Small helper for consistent JSON responses ---
function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// --- Require POST ---
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

try {
    // Get identity/context
    $username = getUsername('../../signin.php');   // for Logger
    $acc_no   = acc_no('../../signin.php');       // creator id (INT) for inv_notes.created_by

    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'message' => 'Database connection failed']);
    }
    $conn->set_charset('utf8mb4');

    // --- Collect & validate input ---
    // Expecting frontend to POST these fields. (barcode comes from input#barcode on the page)
    $barcode = trim($_POST['barcode'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');

    if ($barcode === '' || $notes === '') {
        respond(422, [
            'success' => false,
            'message' => 'Missing required fields.',
            'errors'  => [
                'barcode' => $barcode === '' ? 'Barcode is required' : null,
                'notes'   => $notes === ''   ? 'Notes is required'   : null,
            ]
        ]);
    }

    $user_id = $_SESSION['inv_user_id'];
    // --- Insert into inv_notes ---
    $createdAt = date('Y-m-d H:i:s');
    $sql = "INSERT INTO `inv_notes` (`barcode`, `note`, `created_by`, `created_date`)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(500, ['success' => false, 'message' => 'Prepare failed', 'debug' => $conn->error]);
    }
    $stmt->bind_param('ssis', $barcode, $notes, $user_id, $createdAt);

    if (!$stmt->execute()) {
        respond(500, ['success' => false, 'message' => 'Insert failed', 'debug' => $stmt->error]);
    }

    $insertId = $stmt->insert_id;
    $stmt->close();

    // --- Activity Log ---
    $logger   = new Logger($conn, $username);
    $activity = sprintf('Added inventory note (id=%d) for barcode "%s".', $insertId, $barcode);
    $logger->log($activity);

    // --- Done ---
    respond(200, [
        'success'      => true,
        'message'      => 'Note added successfully.',
        'data'         => [
            'id'           => $insertId,
            'barcode'      => $barcode,
            'created_by'   => $acc_no,
            'created_date' => $createdAt,
        ]
    ]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => 'Server error', 'debug' => $e->getMessage()]);
}
