<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db_connect.php'; // adjust if needed

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        respond(405, ['status' => 'error', 'message' => 'Method Not Allowed']);
    }

    // Optional: ensure the business account exists in session if you scope by account
    // if (!isset($_SESSION['business_info']['acc_no'])) {
    //     respond(401, ['status' => 'error', 'message' => 'Account number not found in session.']);
    // }
    // $acc_no = (string) $_SESSION['business_info']['acc_no'];

    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '[]', true);

    $riderId  = isset($body['rider_id']) ? (int)$body['rider_id'] : 0;
    $barcodes = isset($body['barcodes']) && is_array($body['barcodes'])
        ? array_values(array_filter($body['barcodes'], fn($v) => $v !== '' && $v !== null))
        : [];

    if ($riderId <= 0) respond(400, ['status' => 'error', 'message' => 'Invalid rider_id']);
    if (!$barcodes)   respond(400, ['status' => 'error', 'message' => 'No barcodes provided']);

    $conn = getDatabaseConnection();
    if (!$conn) respond(500, ['status' => 'error', 'message' => 'DB connection failed']);

    // ---------- Validate rider exists and is role=rider ----------
    $sqlCheckRider = "SELECT id FROM users WHERE id = ? AND role = 'rider' LIMIT 1";

    // ---------- Core update ----------
    // We update each barcode row:
    // UPDATE `barcodes` SET `delivered_by` = :rider_id, `updated_at` = NOW() WHERE `barcode` = :barcode;
    // (added updated_at if present; harmless if column is absent—remove if you don't have it)

    if ($conn instanceof PDO) {
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Validate rider
        $stmtRider = $conn->prepare($sqlCheckRider);
        $stmtRider->execute([$riderId]);
        if (!$stmtRider->fetchColumn()) {
            respond(400, ['status' => 'error', 'message' => 'Rider not found or invalid role.']);
        }

        $conn->beginTransaction();

        // Use a prepared statement for repeated updates
        // If you don't have `updated_at`, change the SQL to only set delivered_by.
        $sqlUpdate = "UPDATE `barcodes` SET `delivered_by` = ?, `updated_at` = NOW() WHERE `barcode` = ?";
        $stmtUpd   = $conn->prepare($sqlUpdate);

        $updated = 0;
        foreach ($barcodes as $bc) {
            $stmtUpd->execute([$riderId, $bc]);
            $updated += $stmtUpd->rowCount(); // counts rows actually changed
        }

        $conn->commit();

    } elseif ($conn instanceof mysqli) {

        // Validate rider
        $stmtRider = $conn->prepare($sqlCheckRider);
        if (!$stmtRider) respond(500, ['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        $stmtRider->bind_param('i', $riderId);
        $stmtRider->execute();
        $res = $stmtRider->get_result();
        if (!$res || $res->num_rows === 0) {
            respond(400, ['status' => 'error', 'message' => 'Rider not found or invalid role.']);
        }
        $stmtRider->close();

        $conn->begin_transaction();

        // If you don't have `updated_at`, remove it from the SQL.
        $stmtUpd = $conn->prepare("UPDATE `barcodes` SET `delivered_by` = ?, `updated` = NOW(), `status` = 'FOR DELIVERY' WHERE `barcode` = ?");
        if (!$stmtUpd) {
            $conn->rollback();
            respond(500, ['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        }
        $stmtUpd->bind_param('is', $riderId, $bc);

        $updated = 0;
        foreach ($barcodes as $bc) {
            if (!$stmtUpd->execute()) {
                $stmtUpd->close();
                $conn->rollback();
                respond(500, ['status' => 'error', 'message' => 'Execute failed: '.$conn->error]);
            }
            $updated += $stmtUpd->affected_rows;
        }
        $stmtUpd->close();

        $conn->commit();

    } else {
        respond(500, ['status' => 'error', 'message' => 'Unsupported DB driver']);
    }

    respond(200, [
        'status'  => 'success',
        'message' => 'Barcodes assigned to rider.',
        'updated' => $updated
    ]);

} catch (Throwable $e) {
    // Optional: log $e->getMessage()
    respond(500, ['status' => 'error', 'message' => 'Server error while confirming delivery.']);
}
