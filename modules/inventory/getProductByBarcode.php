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

// GET only: ?barcode=...
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    respond(405, ['success' => false, 'error' => 'Method Not Allowed']);
}

$debug = isset($_GET['debug']) && $_GET['debug'] === '1';

try {
    $conn = getDatabaseConnection(); // mysqli object

    $accNo = acc_no('../../signin.php');
    if (!$accNo) {
        respond(401, [
            'success' => false,
            'error'   => 'Unauthorized or missing account',
            'debug'   => $debug ? ['accNo' => $accNo, 'get' => $_GET] : null
        ]);
    }

    $barcode = trim((string)($_GET['barcode'] ?? ''));
    if ($barcode === '') {
        respond(400, [
            'success' => false,
            'error'   => 'barcode is required',
            'debug'   => $debug ? ['accNo' => $accNo, 'get' => $_GET] : null
        ]);
    }

    $sql = "SELECT *
            FROM `product_list`
            WHERE `acc_no` = ? AND `barcode` = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        respond(500, [
            'success' => false,
            'error'   => 'DB prepare failed',
            'details' => $conn->error,
            'debug'   => $debug ? ['sql' => $sql, 'accNo' => $accNo, 'get' => $_GET] : null
        ]);
    }

    $stmt->bind_param('ss', $accNo, $barcode);
    if (!$stmt->execute()) {
        respond(500, [
            'success' => false,
            'error'   => 'DB execute failed',
            'details' => $stmt->error,
            'debug'   => $debug ? ['sql' => $sql, 'accNo' => $accNo, 'barcode' => $barcode] : null
        ]);
    }

    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        respond(404, [
            'success' => false,
            'error'   => 'Not found',
            'debug'   => $debug ? ['sql' => $sql, 'accNo' => $accNo, 'barcode' => $barcode] : null
        ]);
    }

    respond(200, [
        'success' => true,
        'data'    => $row,
        'debug'   => $debug ? ['sql' => $sql, 'accNo' => $accNo, 'barcode' => $barcode, 'get' => $_GET] : null
    ]);

} catch (Throwable $e) {
    respond(500, [
        'success' => false,
        'error'   => 'Server error',
        'details' => $e->getMessage(),
        'debug'   => $debug ? ['get' => $_GET] : null
    ]);
}
