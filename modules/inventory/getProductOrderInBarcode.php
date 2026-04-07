<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // --- Required includes / connection (exactly as requested) ---
    include '../db_connect.php';
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]);
    }
    $conn->set_charset('utf8mb4');

    include_once '../function.php';
    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php');

    require_once '../../classes/Logger.php';
    $logger = new Logger($conn, $username);

    // --- Inputs ---
    $barcode = trim((string)($_GET['barcode'] ?? ''));
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 5))); // default 5/page

    if ($barcode === '') {
        respond(200, [
            'success' => true,
            'data' => [],
            'pagination' => ['page' => 1, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1],
            'message' => 'Please provide a barcode.'
        ]);
    }

    // --- Count matching rows ---
    $countSql = "SELECT COUNT(*) AS cnt FROM `product_ordered` WHERE `barcode` = ?";
    if (!($stmt = $conn->prepare($countSql))) {
        respond(500, ['success' => false, 'error' => 'Failed to prepare count statement: ' . $conn->error]);
    }
    $stmt->bind_param('s', $barcode);
    if (!$stmt->execute()) {
        $stmt->close();
        respond(500, ['success' => false, 'error' => 'Failed to execute count statement: ' . $conn->error]);
    }
    $totalRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total = (int)($totalRow['cnt'] ?? 0);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // --- Page query ---
    $sql = "SELECT `id`, `product_barcode`, `code`, `description`, `qty`, `date_encode`, `date_delivered`
            FROM `product_ordered`
            WHERE `barcode` = ?
            ORDER BY `date_encode` DESC, `id` DESC
            LIMIT ? OFFSET ?";

    if (!($stmt = $conn->prepare($sql))) {
        respond(500, ['success' => false, 'error' => 'Failed to prepare page statement: ' . $conn->error]);
    }
    $stmt->bind_param('sii', $barcode, $perPage, $offset);
    if (!$stmt->execute()) {
        $stmt->close();
        respond(500, ['success' => false, 'error' => 'Failed to execute page statement: ' . $conn->error]);
    }
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // --- Activity Log ---
    $activity = sprintf(
        'Viewed product_ordered by barcode="%s" page=%d per_page=%d (acc_no=%s, total=%d)',
        $barcode, $page, $perPage, (string)$acc_no, $total
    );
    $logger->log($activity);

    // --- Response ---
    respond(200, [
        'success' => true,
        'data' => $rows,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ],
        'barcode' => $barcode
    ]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
