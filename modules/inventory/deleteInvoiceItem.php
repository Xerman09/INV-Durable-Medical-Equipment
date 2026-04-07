<?php
// deleteInvoiceItem.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

session_start();

require_once '../db_connect.php';
require_once '../function.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    $itemId    = (int)($payload['item_id'] ?? 0);
    $invoiceNo = trim((string)($payload['invoice_no'] ?? ''));

    if ($itemId <= 0 || $invoiceNo === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields: item_id, invoice_no']);
        exit;
    }

    $conn = getDatabaseConnection(); // mysqli
    $accNo = acc_no('../../signin.php');
    if ($accNo === null || $accNo === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: account not identified']);
        exit;
    }

    $conn->begin_transaction();

    // Verify item belongs to this account+invoice
    $sqlChk = "SELECT `id` FROM `invoice` WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ? LIMIT 1";
    if (!$stmtC = $conn->prepare($sqlChk)) {
        throw new Exception('Prepare check failed: ' . $conn->error);
    }
    $stmtC->bind_param('isi', $itemId, $invoiceNo, $accNo);
    if (!$stmtC->execute()) {
        throw new Exception('Execute check failed: ' . $stmtC->error);
    }
    $exists = $stmtC->get_result()->fetch_assoc();
    $stmtC->close();

    if (!$exists) {
        $conn->rollback();
        http_response_code(404);
        echo json_encode(['error' => 'Item not found']);
        exit;
    }

    // Hard delete (switch to soft delete if you have a status column)
    $sqlDel = "DELETE FROM `invoice` WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ? LIMIT 1";
    if (!$stmtD = $conn->prepare($sqlDel)) {
        throw new Exception('Prepare delete failed: ' . $conn->error);
    }
    $stmtD->bind_param('isi', $itemId, $invoiceNo, $accNo);
    if (!$stmtD->execute()) {
        throw new Exception('Execute delete failed: ' . $stmtD->error);
    }
    $affected = $stmtD->affected_rows;
    $stmtD->close();

    $conn->commit();

    echo json_encode(['success' => $affected > 0]);

} catch (Throwable $e) {
    if (isset($conn) && $conn->errno === 0) {
        try { $conn->rollback(); } catch (\Throwable $ignored) {}
    }
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error', 'message' => $e->getMessage()]);
}
