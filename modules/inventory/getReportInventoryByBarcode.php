<?php
/**
 * getReportInventoryByBarcode.php
 *
 * Input:
 *   - barcode (string, required)
 *
 * Output JSON (example):
 * {
 *   "success": true,
 *   "barcode": "ABC123",
 *   "generated_by": "USERNAME",
 *   "generated_at": "YYYY-mm-dd HH:ii:ss",
 *   "product": {
 *      "id": 1,
 *      "barcode": "ABC123",
 *      "code": "P-001",
 *      "description": "Milk 1L",
 *      "brand": "Brand A",
 *      "type": "Beverages",
 *      "supplier_id": 12,
 *      "supplier_name": "Acme Supply"
 *   },
 *   "products": [ ...same as product... ],  // kept for table rendering compatibility
 *   "totals": { "stock_in": 42, "delivered": 0, "remaining": 42 }
 * }
 */

declare(strict_types=1);
session_start();
header('Content-Type: application/json');

try {
    // ---- Includes / DB ----
    require_once '../db_connect.php';
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new RuntimeException('Database connection failed.');
    }

    require_once '../../classes/Logger.php';
    require_once '../function.php';

    // ---- Session / Context ----
    $username = getUsername('../../signin.php') ?: 'SYSTEM';
    $acc_no   = acc_no('../../signin.php');
    if (!$acc_no) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Missing acc_no from session']);
        exit;
    }

    // ---- Input ----
    $barcode = isset($_POST['barcode']) ? $_POST['barcode'] : ($_GET['barcode'] ?? '');
    $barcode = is_string($barcode) ? trim($barcode) : '';
    if ($barcode === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required parameter: barcode']);
        exit;
    }

    // ---- Lookup product by barcode + acc_no ----
    $sqlProduct = "
        SELECT id, barcode, acc_no, code, description, brand, type, supplier_id, supplier_name
        FROM product_list
        WHERE barcode = ? AND acc_no = ?
        LIMIT 1
    ";
    $stmtProd = $conn->prepare($sqlProduct);
    if (!$stmtProd) {
        throw new RuntimeException('Prepare failed for product: ' . $conn->error);
    }
    $stmtProd->bind_param('ss', $barcode, $acc_no);
    $stmtProd->execute();
    $resProd = $stmtProd->get_result();
    $product = $resProd ? $resProd->fetch_assoc() : null;

    if (!$product) {
        // Not found but return success=true with empty set so UI can show "not found" gracefully
        echo json_encode([
            'success'       => true,
            'barcode'       => $barcode,
            'generated_by'  => $username,
            'generated_at'  => date('Y-m-d H:i:s'),
            'product'       => null,
            'products'      => [],
            'totals'        => ['stock_in' => 0, 'delivered' => 0, 'remaining' => 0],
            'message'       => 'No product found for this barcode.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ---- Sum stock-in from invoice (per acc_no + barcode) ----
    $sqlStock = "
        SELECT COALESCE(SUM(qty), 0) AS stock_in
        FROM invoice
        WHERE product_barcode = ? AND acc_no = ?
    ";
    $stmtStock = $conn->prepare($sqlStock);
    if (!$stmtStock) {
        throw new RuntimeException('Prepare failed for stock sums: ' . $conn->error);
    }
    $stmtStock->bind_param('ss', $barcode, $acc_no);
    $stmtStock->execute();
    $resStock = $stmtStock->get_result();
    $rowStock = $resStock ? $resStock->fetch_assoc() : ['stock_in' => 0];
    $stockIn  = (int)($rowStock['stock_in'] ?? 0);

    // ---- Sum delivered from product_ordered (by barcode)
    // If your product_ordered has acc_no, add it to WHERE and bind similarly.
    $sqlDelivered = "
        SELECT COALESCE(SUM(qty), 0) AS delivered
        FROM product_ordered
        WHERE product_barcode = ?
    ";
    $stmtDel = $conn->prepare($sqlDelivered);
    if (!$stmtDel) {
        throw new RuntimeException('Prepare failed for delivered sums: ' . $conn->error);
    }
    $stmtDel->bind_param('s', $barcode);
    $stmtDel->execute();
    $resDel = $stmtDel->get_result();
    $rowDel = $resDel ? $resDel->fetch_assoc() : ['delivered' => 0];
    $delivered = (int)($rowDel['delivered'] ?? 0);

    $remaining = $stockIn - $delivered;

    $productOut = [
        'id'            => (int)$product['id'],
        'barcode'       => (string)$product['barcode'],
        'code'          => (string)$product['code'],
        'description'   => (string)$product['description'],
        'brand'         => (string)$product['brand'],
        'type'          => (string)$product['type'],
        'supplier_id'   => isset($product['supplier_id']) ? (int)$product['supplier_id'] : null,
        'supplier_name' => (string)$product['supplier_name'],
        'stock_in'      => $stockIn,
        'delivered'     => $delivered,
        'remaining'     => $remaining,
    ];

    // ---- Activity Log (best-effort) ----
    try {
        $logger = new Logger($conn, $username);
        $logger->log(sprintf(
            'Generated barcode inventory report for acc_no=%s, barcode=%s (remaining=%d)',
            $acc_no, $barcode, $remaining
        ));
    } catch (Throwable $e) {
        // Non-fatal
    }

    echo json_encode([
        'success'       => true,
        'barcode'       => $barcode,
        'generated_by'  => $username,
        'generated_at'  => date('Y-m-d H:i:s'),
        'product'       => $productOut,
        // Keep "products" array for your existing table renderer
        'products'      => [ $productOut ],
        'totals'        => [
            'stock_in'  => $stockIn,
            'delivered' => $delivered,
            'remaining' => $remaining
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
