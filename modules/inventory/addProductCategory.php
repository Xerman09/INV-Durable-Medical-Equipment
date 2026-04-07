<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

session_start();
include '../db_connect.php';
include_once '../function.php';

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $conn = getDatabaseConnection();
    $accNoRaw = acc_no('../../signin.php');
    if (!$accNoRaw) respond(401, ['success' => false, 'error' => 'Unauthorized']);
    $accNo = (int)$accNoRaw;

    $raw = file_get_contents('php://input') ?: '{}';
    $data = json_decode($raw, true) ?? [];

    $category = trim((string)($data['category'] ?? ''));
    $value = trim((string)($data['value'] ?? ''));
    $parent_id = isset($data['parent_id']) ? (int)$data['parent_id'] : 0;

    if (!$category || !$value) respond(400, ['success' => false, 'error' => 'Missing category or value']);

    $stmt = $conn->prepare("INSERT INTO `product_info_select` (`acc_no`,`category`,`value`,`parent_id`) VALUES (?, ?, ?, ?)");
    if (!$stmt) respond(500, ['success' => false, 'error' => 'DB prepare failed', 'details' => $conn->error]);

    if (!$stmt->bind_param('issi', $accNo, $category, $value, $parent_id))
        respond(500, ['success' => false, 'error' => 'DB bind_param failed', 'details' => $stmt->error]);

    if (!$stmt->execute()) respond(500, ['success' => false, 'error' => 'DB execute failed', 'details' => $stmt->error]);

    $insertedId = $stmt->insert_id;
    $stmt->close();

    respond(200, ['success' => true, 'id' => $insertedId, 'category' => $category, 'value' => $value, 'parent_id' => $parent_id]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Server error', 'details' => $e->getMessage()]);
}
