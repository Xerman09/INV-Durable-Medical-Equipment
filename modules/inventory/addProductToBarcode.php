<?php

declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    // Required includes (exactly as you specified)
    include '../db_connect.php';
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]);
    }
    $conn->set_charset('utf8mb4');

    include_once '../function.php';
    $username = getUsername('../../signin.php'); // also guards auth
    $acc_no   = acc_no('../../signin.php');

    require_once '../../classes/Logger.php';
    $logger = new Logger($conn, $username);

    // Read JSON or form data
    // Read JSON or form data (robust)
    $input = $_POST;

    // Some servers set different keys for content type
    $ct = strtolower($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    if (strpos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }

    // Fallback: if POST is empty but body has JSON, parse it anyway
    if (empty($input) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = $json;
        }
    }

    // Accept common aliases from the client
    $barcode         = trim((string)($input['barcode'] ?? $input['parentBarcode'] ?? '')); // parent
    $product_barcode = trim((string)($input['product_barcode'] ?? $input['productBarcode'] ?? $input['pbarcode'] ?? '')); // product
    $code            = trim((string)($input['code'] ?? $input['product_code'] ?? ''));
    $description     = trim((string)($input['description'] ?? ''));
    $qty             = (int)($input['qty'] ?? 1);
    $date_encode     = date('Y-m-d H:i:s');
    $date_delivered  = null;
    $added_by        = $username;

    if ($barcode === '' || ($product_barcode === '' && $code === '')) {
        respond(400, ['success' => false, 'error' => 'Missing required fields (barcode and product barcode/code).']);
    }
    if ($qty < 1) $qty = 1;


    // Insert
    $sql = "INSERT INTO `product_ordered` 
            (`barcode`, `product_barcode`, `code`, `description`, `qty`, `date_encode`, `date_delivered`, `added_by`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(500, ['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    }

    // date_delivered is NULL for now
    $null = null;
    $stmt->bind_param(
        'ssssisss',
        $barcode,
        $product_barcode,
        $code,
        $description,
        $qty,
        $date_encode,
        $null,            // passing NULL as string param is okay if column allows NULL (MySQL will coerce). If strict, use ->send_long_data or run two versions.
        $added_by
    );

    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        respond(500, ['success' => false, 'error' => 'Execute failed: ' . $err]);
    }

    $insertId = $stmt->insert_id;
    $stmt->close();

    // Activity log
    $activity = sprintf(
        'Added product order: id=%d barcode=%s product_barcode=%s code=%s qty=%d (acc_no=%s)',
        $insertId,
        $barcode,
        $product_barcode,
        $code,
        $qty,
        (string)$acc_no
    );
    $logger->log($activity);

    respond(200, [
        'success' => true,
        'data' => [
            'id' => $insertId,
            'barcode' => $barcode,
            'product_barcode' => $product_barcode,
            'code' => $code,
            'description' => $description,
            'qty' => $qty,
            'date_encode' => $date_encode,
            'date_delivered' => $date_delivered,
            'added_by' => $added_by
        ]
    ]);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
