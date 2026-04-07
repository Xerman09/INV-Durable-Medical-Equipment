<?php
/**
 * getReportInventory.php
 * Inventory report grouped by product "type" with remaining stock per product.
 * Uses mysqli (not PDO).
 * Output: JSON
 */

declare(strict_types=1);
session_start();
header('Content-Type: application/json');

try {
    include '../db_connect.php';
    $conn = getDatabaseConnection();

    if (!$conn) {
        throw new RuntimeException('Database connection failed.');
    }

    require_once '../../classes/Logger.php';
    include_once '../function.php';

    $username = getUsername('../../signin.php') ?: 'SYSTEM';
    $acc_no   = acc_no('../../signin.php');
    if (!$acc_no) {
        throw new RuntimeException('Missing acc_no from session.');
    }

    // ---- CONFIG: adjust to your product_info_select type column
    $typeColumn = 'value'; // change to 'description' or 'name' if needed

    // --- Fetch product types ---
    $sqlTypes = "
        SELECT DISTINCT $typeColumn AS type_name
        FROM product_info_select
        WHERE category = 'type' AND acc_no = ?
        ORDER BY $typeColumn ASC
    ";
    $stmtTypes = $conn->prepare($sqlTypes);
    if (!$stmtTypes) {
        throw new RuntimeException('Prepare failed for types: ' . $conn->error);
    }
    $stmtTypes->bind_param('s', $acc_no);
    $stmtTypes->execute();
    $resultTypes = $stmtTypes->get_result();
    $types = $resultTypes->fetch_all(MYSQLI_ASSOC);

    $report = [
        'account'      => $acc_no,
        'generated_by' => $username,
        'generated_at' => date('Y-m-d H:i:s'),
        'types'        => [],
        'totals'       => [
            'products'         => 0,
            'stock_in'         => 0,
            'delivered'        => 0,
            'remaining'        => 0,
            'types_with_items' => 0,
        ],
    ];

    // --- Prepare reusable statements ---
    $sqlProducts = "
        SELECT id, barcode, acc_no, code, description, brand, type, supplier_id, supplier_name
        FROM product_list
        WHERE type = ? AND acc_no = ?
        ORDER BY description ASC, code ASC
    ";
    $stmtProducts = $conn->prepare($sqlProducts);
    if (!$stmtProducts) throw new RuntimeException('Prepare failed for products: ' . $conn->error);

    $sqlSumStock = "
        SELECT COALESCE(SUM(qty), 0) AS total_stock
        FROM invoice
        WHERE product_barcode = ? AND acc_no = ?
    ";
    $stmtSumStock = $conn->prepare($sqlSumStock);
    if (!$stmtSumStock) throw new RuntimeException('Prepare failed for stock: ' . $conn->error);

    $sqlSumDelivered = "
        SELECT COALESCE(SUM(qty), 0) AS total_delivered
        FROM product_ordered
        WHERE product_barcode = ?
    ";
    $stmtSumDelivered = $conn->prepare($sqlSumDelivered);
    if (!$stmtSumDelivered) throw new RuntimeException('Prepare failed for delivered: ' . $conn->error);

    // --- Process each type ---
    foreach ($types as $tRow) {
        $typeName = $tRow['type_name'] ?? null;
        if (!$typeName) continue;

        // Fetch products for this type
        $stmtProducts->bind_param('ss', $typeName, $acc_no);
        $stmtProducts->execute();
        $resProducts = $stmtProducts->get_result();
        $products = $resProducts->fetch_all(MYSQLI_ASSOC);

        $typeBucket = [
            'type'     => $typeName,
            'products' => [],
            'totals'   => ['products' => 0, 'stock_in' => 0, 'delivered' => 0, 'remaining' => 0],
        ];

        foreach ($products as $p) {
            $barcode = $p['barcode'];

            // Sum stock-in
            $stmtSumStock->bind_param('ss', $barcode, $acc_no);
            $stmtSumStock->execute();
            $stockRow = $stmtSumStock->get_result()->fetch_assoc();
            $totalStock = (int)($stockRow['total_stock'] ?? 0);

            // Sum delivered
            $stmtSumDelivered->bind_param('s', $barcode);
            $stmtSumDelivered->execute();
            $delRow = $stmtSumDelivered->get_result()->fetch_assoc();
            $totalDelivered = (int)($delRow['total_delivered'] ?? 0);

            $remaining = $totalStock - $totalDelivered;

            $typeBucket['products'][] = [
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

            // Totals per type
            $typeBucket['totals']['products']++;
            $typeBucket['totals']['stock_in']  += $totalStock;
            $typeBucket['totals']['delivered'] += $totalDelivered;
            $typeBucket['totals']['remaining'] += $remaining;

            // Grand totals
            $report['totals']['products']++;
            $report['totals']['stock_in']  += $totalStock;
            $report['totals']['delivered'] += $totalDelivered;
            $report['totals']['remaining'] += $remaining;
        }

        if (!empty($typeBucket['products'])) {
            $report['types'][] = $typeBucket;
            $report['totals']['types_with_items']++;
        }
    }

    // --- Activity Log ---
    try {
        $logger = new Logger($conn, $username);
        $activity = sprintf(
            'Generated inventory report for acc_no=%s (types=%d, products=%d, remaining=%d)',
            $acc_no,
            $report['totals']['types_with_items'],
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
