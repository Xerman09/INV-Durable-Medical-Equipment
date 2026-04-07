<?php
declare(strict_types=1);

/**
 * modules/inventory/productMinMaxReport.php
 *
 * Min-Max report per product using "remaining" computed like getReportInventory.php:
 *   remaining = SUM(invoice.qty) - SUM(product_ordered.qty)
 *
 * Query params:
 *   - q:       optional search across code/description/brand
 *   - status:  optional (REORDER|MIN|MAX|OVER|OK)
 *   - page:    default 1
 *   - limit:   default 20 (max 100)
 */

session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');

try {
    include '../db_connect.php';   // must expose getDatabaseConnection(): mysqli
    include_once '../function.php';// must expose acc_no(), getUsername()
    $conn = getDatabaseConnection();
    if (!$conn) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }
    if (method_exists($conn, 'set_charset')) { @$conn->set_charset('utf8mb4'); }

    $username = function_exists('getUsername') ? (getUsername('../../signin.php') ?: 'SYSTEM') : 'SYSTEM';
    $accNo    = acc_no('../../signin.php');
    if (!$accNo) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Missing acc_no from session']);
        exit;
    }

    // Inputs
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $reqLimit = (int)($_GET['limit'] ?? 20);
    $limit    = max(1, min(100, $reqLimit));
    $offset   = ($page - 1) * $limit;
    $q        = trim((string)($_GET['q'] ?? ''));
    $statusIn = strtoupper(trim((string)($_GET['status'] ?? '')));
    $allowStatuses = ['REORDER','MIN','MAX','OVER','OK'];
    $statusFilter = in_array($statusIn, $allowStatuses, true) ? $statusIn : null;

    // Build dynamic WHERE for product_list
    $where = ["pl.acc_no = ?"];
    $types = "s";
    $binds = [$accNo];

    if ($q !== '') {
        // Search across code/description/brand
        $like = "%{$q}%";
        $where[] = "(pl.code LIKE ? OR pl.description LIKE ? OR pl.brand LIKE ?)";
        $types  .= "sss";
        array_push($binds, $like, $like, $like);
    }
    $whereSql = "WHERE " . implode(" AND ", $where);

    // Pre-aggregated stock-in (invoice) and delivered (product_ordered)
    // - invoice sums are keyed by (product_barcode, acc_no)
    // - product_ordered sums are keyed by (product_barcode)
    // remaining = COALESCE(stock_in,0) - COALESCE(delivered,0)
    $exprRemaining = "COALESCE(si.stock_in,0) - COALESCE(so.delivered,0)";

    // Compute status in SQL (repeat the remaining expression inside CASE)
    $exprStatus = "
        CASE
            WHEN ($exprRemaining) <  COALESCE(pl.min_stock,0) THEN 'REORDER'
            WHEN ($exprRemaining) =  COALESCE(pl.min_stock,0) THEN 'MIN'
            WHEN ($exprRemaining) =  COALESCE(pl.max_stock,0) THEN 'MAX'
            WHEN ($exprRemaining) >  COALESCE(pl.max_stock,0) THEN 'OVER'
            ELSE 'OK'
        END
    ";

    // Base SELECT (no limit) so we can filter by status and count correctly
    $sqlBase = "
        SELECT
            pl.id,
            pl.barcode,
            pl.code,
            pl.description,
            pl.brand,
            pl.unit_measure,
            pl.supplier_name,
            COALESCE(pl.min_stock,0) AS min_stock,
            COALESCE(pl.max_stock,0) AS max_stock,
            COALESCE(pl.no_of_days,0) AS no_of_days,
            COALESCE(si.stock_in,0)   AS stock_in,
            COALESCE(so.delivered,0)  AS delivered,
            ($exprRemaining)          AS remaining,
            $exprStatus               AS status
        FROM product_list pl
        LEFT JOIN (
            SELECT product_barcode, acc_no, COALESCE(SUM(qty),0) AS stock_in
            FROM invoice
            GROUP BY product_barcode, acc_no
        ) si
            ON si.product_barcode = pl.barcode
           AND si.acc_no          = pl.acc_no
        LEFT JOIN (
            SELECT product_barcode, COALESCE(SUM(qty),0) AS delivered
            FROM product_ordered
            GROUP BY product_barcode
        ) so
            ON so.product_barcode = pl.barcode
        $whereSql
    ";

    // If filtering by status, wrap and apply HAVING on computed column
    $sqlFiltered = "SELECT * FROM ( $sqlBase ) t";
    $filteredTypes = $types;
    $filteredBinds = $binds;

    if ($statusFilter !== null) {
        $sqlFiltered .= " WHERE t.status = ?";
        $filteredTypes .= "s";
        $filteredBinds[] = $statusFilter;
    }

    // Count total after filters
    $sqlCount = "SELECT COUNT(*) AS cnt FROM ( $sqlFiltered ) c";
    $stmt = $conn->prepare($sqlCount);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Prepare failed (count): ' . $conn->error]);
        exit;
    }
    if ($filteredTypes !== '') $stmt->bind_param($filteredTypes, ...$filteredBinds);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Execute failed (count): ' . $stmt->error]);
        $stmt->close();
        exit;
    }
    $res = $stmt->get_result();
    $rowCnt = $res->fetch_assoc();
    $total = (int)($rowCnt['cnt'] ?? 0);
    $stmt->close();

    // Fetch paged rows
    $sqlPaged = $sqlFiltered . " ORDER BY t.description ASC, t.code ASC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sqlPaged);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Prepare failed (data): ' . $conn->error]);
        exit;
    }
    $typesPage = $filteredTypes . "ii";
    $bindsPage = array_merge($filteredBinds, [$limit, $offset]);
    $stmt->bind_param($typesPage, ...$bindsPage);

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Execute failed (data): ' . $stmt->error]);
        $stmt->close();
        exit;
    }

    $result = $stmt->get_result();
    $products = [];
    $breakdown = ['REORDER'=>0,'MIN'=>0,'MAX'=>0,'OVER'=>0,'OK'=>0];

    while ($r = $result->fetch_assoc()) {
        // normalize numeric fields
        $r['id']            = isset($r['id']) ? (int)$r['id'] : null;
        $r['min_stock']     = (int)($r['min_stock'] ?? 0);
        $r['max_stock']     = (int)($r['max_stock'] ?? 0);
        $r['no_of_days']    = (int)($r['no_of_days'] ?? 0);
        $r['stock_in']      = (int)($r['stock_in'] ?? 0);
        $r['delivered']     = (int)($r['delivered'] ?? 0);
        $r['remaining']     = (int)($r['remaining'] ?? 0);
        $r['status']        = strtoupper((string)($r['status'] ?? 'OK'));
        $r['supplier_name'] = (string)($r['supplier_name'] ?? '');

        if (isset($breakdown[$r['status']])) $breakdown[$r['status']]++;

        $products[] = $r;
    }
    $stmt->close();

    // If we want breakdown for the WHOLE filtered set (not just the page),
    // we can re-run lightweight group-count in one query:
    $sqlBreak = "
        SELECT status, COUNT(*) AS c FROM ( $sqlFiltered ) b GROUP BY status
    ";
    $stmtB = $conn->prepare($sqlBreak);
    if ($stmtB) {
        if ($filteredTypes !== '') $stmtB->bind_param($filteredTypes, ...$filteredBinds);
        if ($stmtB->execute()) {
            $resB = $stmtB->get_result();
            $breakdown = ['REORDER'=>0,'MIN'=>0,'MAX'=>0,'OVER'=>0,'OK'=>0];
            while ($br = $resB->fetch_assoc()) {
                $s = strtoupper((string)$br['status']);
                $c = (int)$br['c'];
                if (isset($breakdown[$s])) $breakdown[$s] = $c;
            }
        }
        $stmtB->close();
    }

    echo json_encode([
        'success'      => true,
        'account'      => $accNo,
        'generated_by' => $username,
        'generated_at' => date('Y-m-d H:i:s'),
        'products'     => $products,
        'total'        => $total,
        'page'         => $page,
        'limit'        => $limit,
        'pages'        => ($limit > 0 ? (int)ceil($total / $limit) : 1),
        'breakdown'    => $breakdown,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
