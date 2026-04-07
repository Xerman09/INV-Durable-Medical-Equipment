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

try {
    $conn = getDatabaseConnection(); // mysqli object
    if (!$conn) respond(500, ['success' => false, 'error' => 'Database connection failed']);
    if (method_exists($conn, 'set_charset')) { @$conn->set_charset('utf8mb4'); }

    $accNo = acc_no('../../signin.php');
    if (!$accNo) {
        respond(401, [
            'success' => false,
            'error'   => 'Unauthorized or missing account',
            'debug'   => $debug ? ['accNo' => $accNo, 'get' => $_GET] : null
        ]);
    }

    // Pagination (force max 10 per page; default 10)
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $reqLimit = (int)($_GET['limit'] ?? 10);
    $limit = min(10, max(1, $reqLimit)); // cap at 10
    $offset = ($page - 1) * $limit;

    // Optional filter q (code/description/brand)
    $q = trim((string)($_GET['q'] ?? ''));

    // Remaining stock expression
    $remainingExpr = "0"; // replace with your source if available

    // ----- WHERE -----
    $where = ["pl.acc_no = ?"];
    $types = "s";
    $binds = [$accNo];

    if ($q !== '') {
        $like = "%{$q}%";
        $where[] = "(pl.code LIKE ? OR pl.description LIKE ? OR pl.brand LIKE ?)";
        $types  .= "sss";
        array_push($binds, $like, $like, $like);
    }

    $whereSql = "WHERE " . implode(" AND ", $where);

    // ----- Count -----
    $sqlCount = "SELECT COUNT(*) AS cnt
                 FROM product_list pl
                 $whereSql";
    $stmt = $conn->prepare($sqlCount);
    if ($stmt === false) {
        respond(500, [
            'success' => false,
            'error'   => 'DB prepare failed (count)',
            'details' => $conn->error,
            'debug'   => $debug ? ['sql' => $sqlCount] : null
        ]);
    }
    $stmt->bind_param($types, ...$binds);
    if (!$stmt->execute()) {
        respond(500, [
            'success' => false,
            'error'   => 'DB execute failed (count)',
            'details' => $stmt->error,
            'debug'   => $debug ? ['sql' => $sqlCount, 'accNo' => $accNo] : null
        ]);
    }
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    $total = (int)($total ?? 0);

    // ----- Data -----
    $sqlData = "SELECT
                    pl.barcode,
                    pl.code,
                    pl.description,
                    pl.brand,
                    pl.unit_measure,
                    pl.supplier_name,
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
            'debug'   => $debug ? ['sql' => $sqlData, 'page' => $page, 'limit' => $limit] : null
        ]);
    }

    // Bind params with paging
    $typesPage = $types . 'ii';
    $bindsPage = array_merge($binds, [$limit, $offset]);
    $stmt->bind_param($typesPage, ...$bindsPage);

    if (!$stmt->execute()) {
        respond(500, [
            'success' => false,
            'error'   => 'DB execute failed (data)',
            'details' => $stmt->error,
            'debug'   => $debug ? ['sql' => $sqlData, 'accNo' => $accNo, 'limit' => $limit, 'offset' => $offset] : null
        ]);
    }

    $res = $stmt->get_result();
    $products = [];
    while ($row = $res->fetch_assoc()) {
        $row['remaining']  = (int)($row['remaining'] ?? 0);
        $row['min_stock']  = (int)($row['min_stock'] ?? 0);
        $row['max_stock']  = (int)($row['max_stock'] ?? 0);
        $row['no_of_days'] = (int)($row['no_of_days'] ?? 0);
        $products[] = $row;
    }
    $stmt->close();

    respond(200, [
        'success'  => true,
        'products' => $products,
        'total'    => $total,
        'debug'    => $debug ? [
            'sqlCount' => $sqlCount,
            'sqlData'  => $sqlData,
            'page'     => $page,
            'limit'    => $limit,
            'offset'   => $offset,
            'q'        => $q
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
