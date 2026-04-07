<?php
/**
 * getReportInventoryPerCategory.php
 * Uses product_select_info (id, acc_no, category, parent_id, value)
 *
 * Input:
 *   - category_id (int, required)
 *   - include_products (0|1, optional; default 0)
 */

declare(strict_types=1);
session_start();
header('Content-Type: application/json');

try {
    // ---------- Includes / DB ----------
    require_once '../db_connect.php';
    $conn = getDatabaseConnection();
    if (!$conn) throw new RuntimeException('Database connection failed.');

    require_once '../../classes/Logger.php';
    require_once '../function.php';

    // ---------- Session / Context ----------
    $username = getUsername('../../signin.php') ?: 'SYSTEM';
    $acc_no   = acc_no('../../signin.php');
    if (!$acc_no) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Missing acc_no from session']);
        exit;
    }

    // ---------- Inputs ----------
    $categoryId = isset($_POST['category_id']) ? $_POST['category_id'] : ($_GET['category_id'] ?? '');
    $categoryId = is_numeric($categoryId) ? (int)$categoryId : 0;
    if ($categoryId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing or invalid category_id']);
        exit;
    }
    $includeProducts = isset($_POST['include_products']) ? $_POST['include_products'] : ($_GET['include_products'] ?? '0');
    $includeProducts = (string)$includeProducts === '1';

    // ---------- CONFIG: Metadata source ----------
    // product_select_info schema: id, acc_no, category, parent_id, value
    $metaTable        = 'product_info_select';
    $colId            = 'id';
    $colAcc           = 'acc_no';
    $colValue         = 'value';
    $colParentId      = 'parent_id';
    $colGroupOrKey    = 'category';
    $groupNameForType = 'type';

    // Optional: category name (row whose id == category_id and category='category')
    $categoryName = null;
    if ($stmtCat = $conn->prepare("
        SELECT {$colValue} AS name
        FROM {$metaTable}
        WHERE {$colGroupOrKey} = 'category' AND {$colId} = ?
        LIMIT 1
    ")) {
        $stmtCat->bind_param('i', $categoryId);
        $stmtCat->execute();
        if ($resCat = $stmtCat->get_result()) {
            if ($row = $resCat->fetch_assoc()) $categoryName = (string)$row['name'];
        }
    }

    // ---------- Fetch Types for Category ----------
    // Include account-specific rows and global rows (acc_no = 0)
    $sqlTypes = "
        SELECT {$colId} AS id, {$colValue} AS value, {$colParentId} AS parent_id
        FROM {$metaTable}
        WHERE {$colGroupOrKey} = ?
          AND {$colParentId} = ?
          AND ({$colAcc} = ? OR {$colAcc} = 0)
        ORDER BY {$colValue} ASC
    ";
    $stmtTypes = $conn->prepare($sqlTypes);
    if (!$stmtTypes) throw new RuntimeException('Prepare failed for types: ' . $conn->error);
    $stmtTypes->bind_param('sis', $groupNameForType, $categoryId, $acc_no);
    $stmtTypes->execute();
    $typesRes = $stmtTypes->get_result();
    $types = $typesRes ? $typesRes->fetch_all(MYSQLI_ASSOC) : [];

    if (empty($types)) {
        echo json_encode([
            'success'       => true,
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
            'generated_by'  => $username,
            'generated_at'  => date('Y-m-d H:i:s'),
            'totals'        => ['products'=>0,'stock_in'=>0,'delivered'=>0,'remaining'=>0],
            'types'         => []
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // Build list of type names (these match product_list.type)
    $typeNames = array_map(fn($t) => (string)$t['value'], $types);

    // ---------- Fetch products once for all types ----------
    $placeholders = implode(',', array_fill(0, count($typeNames), '?'));
    $sqlProducts = "
        SELECT id, barcode, code, description, brand, type, supplier_id, supplier_name
        FROM product_list
        WHERE acc_no = ?
          AND type IN ($placeholders)
        ORDER BY type ASC, brand ASC, description ASC, code ASC
    ";
    $stmtProducts = $conn->prepare($sqlProducts);
    if (!$stmtProducts) throw new RuntimeException('Prepare failed for products: ' . $conn->error);

    $typesStr   = str_repeat('s', count($typeNames));
    $bindTypes  = 's' . $typesStr;
    $bindValues = array_merge([$acc_no], $typeNames);
    $stmtProducts->bind_param($bindTypes, ...$bindValues);
    $stmtProducts->execute();
    $resProducts = $stmtProducts->get_result();
    $products = $resProducts ? $resProducts->fetch_all(MYSQLI_ASSOC) : [];

    if (empty($products)) {
        echo json_encode([
            'success'       => true,
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
            'generated_by'  => $username,
            'generated_at'  => date('Y-m-d H:i:s'),
            'totals'        => ['products'=>0,'stock_in'=>0,'delivered'=>0,'remaining'=>0],
            'types'         => []
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ---------- Preload stock_in (invoice) grouped by barcode ----------
    $barcodes = array_values(array_unique(array_map(fn($p) => (string)$p['barcode'], $products)));
    $ph = implode(',', array_fill(0, count($barcodes), '?'));
    $sqlStockByBarcode = "
        SELECT product_barcode AS barcode, COALESCE(SUM(qty),0) AS stock_in
        FROM invoice
        WHERE acc_no = ?
          AND product_barcode IN ($ph)
        GROUP BY product_barcode
    ";
    $stmtStock = $conn->prepare($sqlStockByBarcode);
    if (!$stmtStock) throw new RuntimeException('Prepare failed for invoice sums: ' . $conn->error);
    $bindTypes = 's' . str_repeat('s', count($barcodes));
    $stmtStock->bind_param($bindTypes, $acc_no, ...$barcodes);
    $stmtStock->execute();
    $stockRes = $stmtStock->get_result();
    $stockMap = [];
    if ($stockRes) while ($r = $stockRes->fetch_assoc()) $stockMap[(string)$r['barcode']] = (int)$r['stock_in'];

    // ---------- Preload delivered (product_ordered) grouped by barcode ----------
    $sqlDelByBarcode = "
        SELECT product_barcode AS barcode, COALESCE(SUM(qty),0) AS delivered
        FROM product_ordered
        WHERE product_barcode IN ($ph)
        GROUP BY product_barcode
    ";
    $stmtDel = $conn->prepare($sqlDelByBarcode);
    if (!$stmtDel) throw new RuntimeException('Prepare failed for delivered sums: ' . $conn->error);
    $stmtDel->bind_param(str_repeat('s', count($barcodes)), ...$barcodes);
    $stmtDel->execute();
    $delRes = $stmtDel->get_result();
    $delMap = [];
    if ($delRes) while ($r = $delRes->fetch_assoc()) $delMap[(string)$r['barcode']] = (int)$r['delivered'];

    // ---------- Build aggregation ----------
    $typesIndex = [];
    foreach ($types as $t) {
        $typesIndex[$t['value']] = [
            'type_id'   => (int)$t['id'],
            'type_name' => (string)$t['value'],
            'totals'    => ['products'=>0,'stock_in'=>0,'delivered'=>0,'remaining'=>0],
            'brands'    => [],           // tmp map brand => remaining
            'products'  => []            // optional
        ];
    }

    $grand = ['products'=>0,'stock_in'=>0,'delivered'=>0,'remaining'=>0];

    foreach ($products as $p) {
        $barcode  = (string)($p['barcode'] ?? '');
        $typeName = (string)($p['type'] ?? '');
        if (!isset($typesIndex[$typeName])) continue;

        $stockIn   = (int)($stockMap[$barcode] ?? 0);
        $delivered = (int)($delMap[$barcode] ?? 0);
        $remaining = $stockIn - $delivered;

        // Type totals
        $typesIndex[$typeName]['totals']['products']  += 1;
        $typesIndex[$typeName]['totals']['stock_in']  += $stockIn;
        $typesIndex[$typeName]['totals']['delivered'] += $delivered;
        $typesIndex[$typeName]['totals']['remaining'] += $remaining;

        // Brand bucket
        $brand = trim((string)($p['brand'] ?? ''));
        if ($brand === '') $brand = '(No Brand)';
        if (!isset($typesIndex[$typeName]['brands'][$brand])) $typesIndex[$typeName]['brands'][$brand] = 0;
        $typesIndex[$typeName]['brands'][$brand] += $remaining;

        // Optional products
        if ($includeProducts) {
            $typesIndex[$typeName]['products'][] = [
                'id'            => (int)$p['id'],
                'barcode'       => $barcode,
                'code'          => $p['code'],
                'description'   => $p['description'],
                'brand'         => $p['brand'],
                'supplier_id'   => $p['supplier_id'],
                'supplier_name' => $p['supplier_name'],
                'stock_in'      => $stockIn,
                'delivered'     => $delivered,
                'remaining'     => $remaining,
            ];
        }

        // Grand totals
        $grand['products']  += 1;
        $grand['stock_in']  += $stockIn;
        $grand['delivered'] += $delivered;
        $grand['remaining'] += $remaining;
    }

    // Finalize brands array + sort by remaining DESC
    $typesOut = [];
    foreach ($typesIndex as $t) {
        $brandsArr = [];
        foreach ($t['brands'] as $bn => $cnt) $brandsArr[] = ['brand' => $bn, 'remaining' => (int)$cnt];
        usort($brandsArr, fn($a,$b) => $b['remaining'] <=> $a['remaining']);

        $out = [
            'type_id'   => $t['type_id'],
            'type_name' => $t['type_name'],
            'totals'    => $t['totals'],
            'brands'    => $brandsArr
        ];
        if ($includeProducts) $out['products'] = $t['products'];
        $typesOut[] = $out;
    }
    usort($typesOut, fn($a,$b) => ($b['totals']['remaining'] <=> $a['totals']['remaining']));

    // ---------- Activity Log ----------
    try {
        $logger = new Logger($conn, $username);
        $logger->log(sprintf(
            'Generated per-category inventory report for acc_no=%s, category_id=%d (products=%d, remaining=%d)',
            $acc_no, $categoryId, $grand['products'], $grand['remaining']
        ));
    } catch (Throwable $e) { /* non-fatal */ }

    echo json_encode([
        'success'       => true,
        'category_id'   => $categoryId,
        'category_name' => $categoryName,
        'generated_by'  => $username,
        'generated_at'  => date('Y-m-d H:i:s'),
        'totals'        => $grand,
        'types'         => $typesOut
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
