<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try {
    // ---- Includes ----
    include '../db_connect.php';
    include_once '../function.php';
    require_once '../../classes/Logger.php';

    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed.']);
        exit;
    }
    $conn->set_charset('utf8mb4');

    // ---- Auth / Context ----
    $username = getUsername('../../signin.php');   // may redirect if not signed in
    $acc_no   = acc_no('../../signin.php');        // may redirect if not signed in

    // ---- Input Params ----
    $all       = isset($_GET['all']) && ($_GET['all'] === '1' || strtolower($_GET['all']) === 'true');
    $page      = max(1, (int)($_GET['page'] ?? 1));
    $perPage   = max(1, min(200, (int)($_GET['per_page'] ?? 10))); // cap for safety

    $brand     = trim((string)($_GET['brand'] ?? ''));
    $type      = trim((string)($_GET['type'] ?? ''));
    $q         = trim((string)($_GET['q'] ?? ''));

    // ---- Base SQL (table name) ----
    // If your table is named differently, change `product_list` here.
    $table = 'product_list';

    // ---- WHERE & Params ----
    $where   = ['acc_no = ?'];
    $params  = [$acc_no];
    $types   = 'i';

    if ($brand !== '') {
        $where[] = 'brand = ?';
        $params[] = $brand;
        $types   .= 's';
    }
    if ($type !== '') {
        $where[] = '`type` = ?';
        $params[] = $type;
        $types   .= 's';
    }
    if ($q !== '') {
        // Search across multiple columns
        $where[] = '(barcode LIKE ? OR code LIKE ? OR description LIKE ? OR brand LIKE ? OR `type` LIKE ?)';
        for ($i = 0; $i < 5; $i++) {
            $params[] = '%' . $q . '%';
            $types   .= 's';
        }
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    // ---- SELECT LIST ----
    $selectCols = '`id`, `barcode`, `code`, `description`, `brand`, `type`';

    // ---- all=true: return all rows (for client-side pagination/filter if desired) ----
    if ($all) {
        $sql = "SELECT $selectCols FROM `$table` $whereSql ORDER BY `description` ASC, `code` ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Failed to prepare statement.');
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Activity Log
        $logger   = new Logger($conn, $username);
        $activity = sprintf(
            'Viewed all products (count=%d) filters: brand="%s" type="%s" q="%s"',
            count($rows),
            $brand,
            $type,
            $q
        );
        $logger->log($activity);

        echo json_encode([
            'success' => true,
            'data'    => $rows,
            'pagination' => [
                'mode' => 'all',
                'total' => count($rows),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ---- Count for pagination ----
    $countSql = "SELECT COUNT(*) AS cnt FROM `$table` $whereSql";
    $stmt = $conn->prepare($countSql);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare count statement.');
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $countRes = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total = (int)($countRes['cnt'] ?? 0);
    $totalPages = (int)max(1, ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // ---- Page query ----
    $sql = "SELECT $selectCols
            FROM `$table`
            $whereSql
            ORDER BY `description` ASC, `code` ASC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare page statement.');
    }

    // bind dynamic + limit/offset
    $typesPage = $types . 'ii';
    $paramsPage = array_merge($params, [$perPage, $offset]);

    $stmt->bind_param($typesPage, ...$paramsPage);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Activity Log
    $logger   = new Logger($conn, $username);
    $activity = sprintf(
        'Viewed products page=%d per_page=%d total=%d filters: brand="%s" type="%s" q="%s"',
        $page,
        $perPage,
        $total,
        $brand,
        $type,
        $q
    );
    $logger->log($activity);

    echo json_encode([
        'success' => true,
        'data'    => $rows,
        'pagination' => [
            'mode'        => 'paged',
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => $totalPages,
            'has_prev'    => $page > 1,
            'has_next'    => $page < $totalPages,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
