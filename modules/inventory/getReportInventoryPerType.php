<?php
/**
 * getReportInventoryPerType.php
 * Returns inventory report for a specific product "type" (one category).
 * Input:  type  (via GET or POST)
 * Output: JSON
 */

declare(strict_types=1);
session_start();
header('Content-Type: application/json');

try {
    // --- Includes / DB ---
    include '../db_connect.php';
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new RuntimeException('Database connection failed.');
    }

    require_once '../../classes/Logger.php';
    include_once '../function.php';

    // --- Session / Context ---
    $username = getUsername('../../signin.php') ?: 'SYSTEM';
    $acc_no   = acc_no('../../signin.php');
    if (!$acc_no) {
        throw new RuntimeException('Missing acc_no from session.');
    }

    // --- Input (type) ---
    $type = isset($_POST['type']) ? $_POST['type'] : (isset($_GET['type']) ? $_GET['type'] : '');
    $type = is_string($type) ? trim($type) : '';
    if ($type === '') {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Missing required parameter: type']);
        exit;
    }

    // --- Prepare reusable statements ---
    // Products under this type
    $sqlProducts = "
        SELECT id, barcode, acc_no, code, description, brand, type, supplier_id, supplier_name
        FROM product_list
        WHERE type = ? AND acc_no = ?
        ORDER BY description ASC, code ASC
    ";
    $stmtProducts = $conn->prepare($sqlProducts);
    if (!$stmtProducts) {
        throw new RuntimeException('Prepare failed for products: ' . $conn->error);
    }

    // Sum of stock-in from invoice
    $sqlSumStock = "
        SELECT COALESCE(SUM(qty), 0) AS total_stock
        FROM invoice
        WHERE product_barcode = ? AND acc_no = ?
    ";
    $stmtSumStock = $conn->prepare($sqlSumStock);
    if (!$stmtSumStock) {
        throw new RuntimeException('Prepare failed for stock: ' . $conn->error);
    }

    // Sum of delivered from product_ordered
    // (If your product_ordered table has acc_no, add it to the WHERE and bind too)
    $sqlSumDelivered = "
        SELECT COALESCE(SUM(qty), 0) AS total_delivered
        FROM product_ordered
        WHERE product_barcode = ?
    ";
    $stmtSumDelivered = $conn->prepare($sqlSumDelivered);
    if (!$stmtSumDelivered) {
        throw new RuntimeException('Prepare failed for delivered: ' . $conn->error);
    }

    // --- Fetch products for this type ---
    $stmtProducts->bind_param('ss', $type, $acc_no);
    $stmtProducts->execute();
    $resProducts = $stmtProducts->get_result();
    $products = $resProducts ? $resProducts->fetch_all(MYSQLI_ASSOC) : [];

    $report = [
        'account'      => $acc_no,
        'generated_by' => $username,
        'generated_at' => date('Y-m-d H:i:s'),
        'type'         => $type,
        'products'     => [],
        'totals'       => [
            'products'  => 0,
            'stock_in'  => 0,
            'delivered' => 0,
            'remaining' => 0,
        ],
    ];

    // --- Compute totals per product ---
    foreach ($products as $p) {
        $barcode = $p['barcode'];

        // Stock-in
        $stmtSumStock->bind_param('ss', $barcode, $acc_no);
        $stmtSumStock->execute();
        $stockRes = $stmtSumStock->get_result();
        $stockRow = $stockRes ? $stockRes->fetch_assoc() : ['total_stock' => 0];
        $totalStock = (int)($stockRow['total_stock'] ?? 0);

        // Delivered
        $stmtSumDelivered->bind_param('s', $barcode);
        $stmtSumDelivered->execute();
        $delRes = $stmtSumDelivered->get_result();
        $delRow = $delRes ? $delRes->fetch_assoc() : ['total_delivered' => 0];
        $totalDelivered = (int)($delRow['total_delivered'] ?? 0);

        $remaining = $totalStock - $totalDelivered;

        $report['products'][] = [
            'id'            => (int)$p['id'],
            'barcode'       => $barcode,
            'code'          => $p['code'],
            'description'   => $p['description'],
            'brand'         => $p['brand'],
            'supplier_id'   => $p['supplier_id'],
            'supplier_name' => $p['supplier_name'],
            'stock_in'      => $totalStock,
            'delivered'     => $totalDelivered,
            'remaining'     => $remaining,
        ];

        $report['totals']['products']++;
        $report['totals']['stock_in']  += $totalStock;
        $report['totals']['delivered'] += $totalDelivered;
        $report['totals']['remaining'] += $remaining;
    }

    // --- Activity Log (best-effort) ---
    try {
        $logger = new Logger($conn, $username);
        $activity = sprintf(
            'Generated per-type inventory report for acc_no=%s, type=%s (products=%d, remaining=%d)',
            $acc_no,
            $type,
            $report['totals']['products'],
            $report['totals']['remaining']
        );
        $logger->log($activity);
    } catch (Throwable $e) {
        $report['log_warning'] = 'Activity log failed: ' . $e->getMessage();
    }

    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => true,
        'message' => $e->getMessage(),
    ]);
}
