<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../db_connect.php';

try {
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['status'=>'error','message'=>'Account number not found in session.']); exit;
    }
    $acc_no = $_SESSION['business_info']['acc_no'];

    $conn = getDatabaseConnection();
    $sql = "SELECT invoice_no, acc_no, supplier, `date`, created_by
            FROM invoice_list
            WHERE acc_no = ?
            ORDER BY `date` DESC, invoice_no DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $acc_no);
    $stmt->execute();
    $res = $stmt->get_result();
    $out = [];
    while ($r = $res->fetch_assoc()) $out[] = $r;

    $stmt->close(); $conn->close();
    echo json_encode(['status'=>'success','data'=>$out], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e){
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
