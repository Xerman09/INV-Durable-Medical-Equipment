<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db_connect.php';

try {
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['status'=>'error','message'=>'Account number not found in session.']); exit;
    }
    $acc_no = $_SESSION['business_info']['acc_no'];
    $invNo = isset($_GET['no']) ? trim($_GET['no']) : '';
    if ($invNo === '') { echo json_encode(['status'=>'error','message'=>'Missing invoice number']); exit; }

    $conn = getDatabaseConnection();

    // Header
    $hSql = "SELECT invoice_no, acc_no, supplier, `date`, created_by
             FROM invoice_list
             WHERE acc_no = ? AND invoice_no = ?
             LIMIT 1";
    $hStmt = $conn->prepare($hSql);
    $hStmt->bind_param('is', $acc_no, $invNo);
    $hStmt->execute();
    $hRes = $hStmt->get_result();
    $header = $hRes->fetch_assoc();
    $hStmt->close();

    if (!$header) {
        $conn->close();
        echo json_encode(['status'=>'error','message'=>'Invoice not found for this account.']); exit;
    }

    // Lines
    $lSql = "SELECT id, acc_no, invoice_no, product_barcode, description, qty, unit_cost, created_by, `datetime`
             FROM invoice
             WHERE acc_no = ? AND invoice_no = ?
             ORDER BY id ASC";
    $lStmt = $conn->prepare($lSql);
    $lStmt->bind_param('is', $acc_no, $invNo);
    $lStmt->execute();
    $lRes = $lStmt->get_result();
    $lines = [];
    while ($row = $lRes->fetch_assoc()) $lines[] = $row;
    $lStmt->close();

    $conn->close();
    echo json_encode(['status'=>'success','header'=>$header,'lines'=>$lines], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e){
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
