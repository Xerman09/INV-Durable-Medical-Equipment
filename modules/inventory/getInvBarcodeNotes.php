<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

$barcode = trim($_GET['barcode'] ?? '');
if ($barcode === '') {
    respond(422, ['success' => false, 'message' => 'Missing barcode']);
}

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'message' => 'Database connection failed']);
    }
    $conn->set_charset('utf8mb4');

    $limit  = max(1, (int)($_GET['limit']  ?? 200));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    // Join to users table to get the username
    $sql = "
        SELECT 
            n.`id`,
            n.`barcode`,
            n.`note`,
            n.`created_by`,
            n.`created_date`,
            u.`username` AS creator_username
        FROM `inv_notes` AS n
        LEFT JOIN `users` AS u
            ON u.`id` = n.`created_by`      -- ✅ safer to match against users.id
        WHERE n.`barcode` = ?
        ORDER BY n.`created_date` DESC, n.`id` DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(500, ['success' => false, 'message' => 'Prepare failed', 'debug' => $conn->error]);
    }
    $stmt->bind_param('sii', $barcode, $limit, $offset);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = [
            'id'              => (int)$r['id'],
            'barcode'         => $r['barcode'],
            'note'            => $r['note'],
            'created_by'      => (int)$r['created_by'],
            'creator_username'=> $r['creator_username'] ?? null,
            'created_date'    => $r['created_date'],
        ];
    }
    $stmt->close();

    respond(200, [
        'success' => true,
        'data'    => $rows,
        'meta'    => ['count' => count($rows), 'limit' => $limit, 'offset' => $offset]
    ]);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => 'Server error', 'debug' => $e->getMessage()]);
}
