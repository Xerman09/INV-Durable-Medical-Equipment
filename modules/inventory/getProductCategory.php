<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');

session_start();

include '../db_connect.php';
include_once '../function.php';


function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'error' => 'Method Not Allowed']);
}

try {
    $conn = getDatabaseConnection();
    $accNoRaw = acc_no('../../signin.php');
    if (!$accNoRaw) {
        respond(401, ['success' => false, 'error' => 'Unauthorized or missing account']);
    }
    $accNo = (int)$accNoRaw;

    $categories = [];
    if ($method === 'GET') {
        if (isset($_GET['category'])) $categories = [trim((string)$_GET['category'])];
        elseif (isset($_GET['categories'])) {
            $csv = trim((string)$_GET['categories']);
            if ($csv !== '') $categories = array_values(array_filter(array_map('trim', explode(',', $csv))));
        }
    } else {
        $raw  = file_get_contents('php://input') ?: '{}';
        $data = json_decode($raw, true) ?? [];
        if (!empty($data['category'])) $categories = [trim((string)$data['category'])];
        elseif (!empty($data['categories']) && is_array($data['categories'])) $categories = array_values(array_filter(array_map('trim', $data['categories'])));
    }

    if (empty($categories)) respond(400, ['success' => false, 'error' => 'Missing category or categories']);

    $result = [];

    foreach ($categories as $cat) {

        if ($cat === 'type') {
            $sql = "SELECT DISTINCT `id`, `value`, `parent_id`
                    FROM `product_info_select`
                    WHERE `acc_no` IN (?, 0) AND `category` = ?
                    ORDER BY `value` ASC";
        } else {
            $sql = "SELECT DISTINCT `id`, `value`
                    FROM `product_info_select`
                    WHERE `acc_no` IN (?, 0) AND `category` = ?
                    ORDER BY `value` ASC";
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) respond(500, ['success' => false, 'error' => 'DB prepare failed', 'details' => $conn->error]);

        if (!$stmt->bind_param('is', $accNo, $cat)) respond(500, ['success' => false, 'error' => 'DB bind_param failed', 'details' => $stmt->error]);
        if (!$stmt->execute()) respond(500, ['success' => false, 'error' => 'DB execute failed', 'details' => $stmt->error]);

        $res = $stmt->get_result();
        $v = [];

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                if ($cat === 'type') {
                    $v[] = [
                        'id' => (int)$row['id'],
                        'value' => $row['value'],
                        'parent_id' => $row['parent_id'] !== null ? (int)$row['parent_id'] : null
                    ];
                } else {
                    $v[] = [
                        'id' => (int)$row['id'],
                        'value' => $row['value']
                    ];
                }
            }
            $res->free();
        }

        $stmt->close();
        $result[$cat] = $v;
    }

    respond(200, ['success' => true, 'data' => $result]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Server error', 'details' => $e->getMessage()]);
}
