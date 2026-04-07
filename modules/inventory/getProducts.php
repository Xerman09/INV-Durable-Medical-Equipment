<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');

session_start();

include '../db_connect.php';        // mysqli connection
include_once '../function.php';     // acc_no()

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// GET only
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    respond(405, ['success' => false, 'error' => 'Method Not Allowed']);
}

$debug = isset($_GET['debug']) && $_GET['debug'] === '1';

// --- helpers: resolve IDs from product_category (id -> value)
function resolveValue(mysqli $conn, int $id): ?string {
    $sql = "SELECT value FROM product_category WHERE id=? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null;
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) { $stmt->close(); return null; }
    $stmt->bind_result($val);
    $ok = $stmt->fetch();
    $stmt->close();
    return $ok ? $val : null;
}

try {
    $conn = getDatabaseConnection(); // mysqli object
    if (method_exists($conn, 'set_charset')) { @$conn->set_charset('utf8mb4'); }

    $accNo = acc_no('../../signin.php');
    if (!$accNo) {
        respond(401, [
            'success' => false,
            'error'   => 'Unauthorized or missing account',
            'debug'   => $debug ? ['accNo' => $accNo, 'get' => $_GET] : null
        ]);
    }

    // Inputs
    $categoryId = trim((string)($_GET['category_id'] ?? ''));
    $typeId     = trim((string)($_GET['type_id'] ?? ''));
    $q          = trim((string)($_GET['q'] ?? ''));
    $page       = max(1, (int)($_GET['page'] ?? 1));
    $limit      = min(200, max(1, (int)($_GET['limit'] ?? 50)));
    $offset     = ($page - 1) * $limit;

    // Resolve ID -> value used in product_list.category / .type
    $categoryValue = ($categoryId !== '') ? resolveValue($conn, (int)$categoryId) : null;
    $typeValue     = ($typeId !== '')     ? resolveValue($conn, (int)$typeId)     : null;

    // Remaining stock expression (adjust to your system; see examples below)
    $remainingExpr = "0";
    // e.g. $remainingExpr = "COALESCE((SELECT v.remaining FROM v_product_remaining v WHERE v.acc_no=pl.acc_no AND v.barcode=pl.barcode LIMIT 1), 0)";
    // e.g. $remainingExpr = "COALESCE((SELECT SUM(COALESCE(m.qty_in,0)-COALESCE(m.qty_out,0)) FROM product_movements m WHERE m.acc_no=pl.acc_no AND m.barcode=pl.barcode), 0)";

    // WHERE builder
    $where = ["pl.acc_no = ?"];
    $types = "s";
    $binds = [$accNo];

    if ($categoryValue !== null && $categoryValue !== '') {
        $where[] = "pl.category = ?";
        $types  .= "s";
        $binds[] = $categoryValue;
    }
    if ($typeValue !== null && $typeValue !== '') {
        $where[] = "pl.type = ?";
        $types  .= "s";
        $binds[] = $typeValue;
    }
    if ($q !== '') {
        $like = "%{$q}%";
        $where[] = "(pl.code LIKE ? OR pl.description LIKE ? OR pl.brand LIKE ?)";
        $types  .= "sss";
        array_push($binds, $like, $like, $like);
    }

    $whereSql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

    // Count
    $sqlCount = "SELECT COUNT(*) AS cnt FROM product_list pl $whereSql";
    $stmt = $conn->prepare($sqlCount);
    if ($stmt === false) {
        respond(500, [
            'success' => false,
            'error'   => 'DB prepare failed (count)',
            'details' => $conn->error,
            'debug'   => $debug ? ['sql' => $sqlCount, 'binds' => $binds] : null
        ]);
    }
    if ($types) $stmt->bind_param($types, ...$binds);
    if (!$stmt->execute()) {
        respond(500, [
            'success' => false,
            'error'   => 'DB execute failed (count)',
            'details' => $stmt->error,
            'debug'   => $debug ? ['sql' => $sqlCount, 'binds' => $binds] : null
        ]);
    }
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    $total = (int)($total ?? 0);

    // Data
    $sqlData = "SELECT
                    pl.barcode,
                    pl.code,
                    pl.description,
                    pl.brand,
                    pl.unit_measure,
                    COALESCE(pl.min_stock, 0) AS min_stock,
                    COALESCE(pl.max_stock, 0) AS max_stock,
                    COALESCE(pl.no_of_days, 0) AS no_of_days,
                    ($remainingExpr) AS remaining
                FROM product_list pl
                $whereSql
                ORDER BY pl.description ASC, pl.code ASC
                LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sqlData);
    if ($stmt === false) {
        respond(500, [
            'success' => false,
            'error'   => 'DB prepare failed (data)',
            'details' => $conn->error,
            'debug'   => $debug ? ['sql' => $sqlData, 'binds' => $binds, 'page' => $page, 'limit' => $limit] : null
        ]);
    }

    // add paging binds
    $typesPage = $types . 'ii';
    $bindsPage = array_merge($binds, [$limit, $offset]);
    $stmt->bind_param($typesPage, ...$bindsPage);

    if (!$stmt->execute()) {
        respond(500, [
            'success' => false,
            'error'   => 'DB execute failed (data)',
            'details' => $stmt->error,
            'debug'   => $debug ? ['sql' => $sqlData, 'binds' => $bindsPage] : null
        ]);
    }

    $res = $stmt->get_result();
    $products = [];
    $totalsRemaining = 0;
    while ($row = $res->fetch_assoc()) {
        $row['remaining']  = (int)($row['remaining'] ?? 0);
        $row['min_stock']  = (int)($row['min_stock'] ?? 0);
        $row['max_stock']  = (int)($row['max_stock'] ?? 0);
        $row['no_of_days'] = (int)($row['no_of_days'] ?? 0);
        $totalsRemaining  += $row['remaining'];
        $products[] = $row;
    }
    $stmt->close();

    respond(200, [
        'success' => true,
        'products'=> $products,
        'total'   => $total,
        'totals'  => ['remaining' => (int)$totalsRemaining],
        'debug'   => $debug ? [
            'sqlCount' => $sqlCount,
            'sqlData'  => $sqlData,
            'binds'    => $binds,
            'page'     => $page,
            'limit'    => $limit,
            'whereSql' => $whereSql
        ] : null
    ]);

} catch (Throwable $e) {
    respond(500, [
        'success' => false,
        'error'   => 'Server error',
        'details' => $e->getMessage(),
        'debug'   => $debug ? ['get' => $_GET] : null
    ]);
}
