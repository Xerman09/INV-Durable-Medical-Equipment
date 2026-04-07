<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    // --- Includes (as requested) ---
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

    // --- Read input (JSON or form) ---
    $input = [];
    if (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
    } else {
        $input = $_POST;
    }

    $id = (int)($input['id'] ?? 0);
    if ($id <= 0) {
        respond(400, ['success' => false, 'error' => 'Missing or invalid id.']);
    }

    // Build SET clause dynamically
    $fields = [];
    $params = [];
    $types  = '';

    // Allowed fields map (key => mysqli bind type)
    $map = [
        'product_barcode' => 's',
        'code'            => 's',
        'description'     => 's',
        'qty'             => 'i',
        'date_delivered'  => 's', // empty string -> NULL
    ];

    foreach ($map as $key => $t) {
        if (array_key_exists($key, $input)) {
            // Special NULL handling for date_delivered
            if ($key === 'date_delivered') {
                $val = trim((string)$input[$key]);
                if ($val === '') {
                    $fields[] = "`$key` = NULL";
                    continue;
                }
            }
            $fields[] = "`$key` = ?";
            $params[] = ($t === 'i') ? (int)$input[$key] : (string)$input[$key];
            $types   .= $t;
        }
    }

    if (!$fields) {
        respond(400, ['success' => false, 'error' => 'No updatable fields provided.']);
    }

    $sql = "UPDATE `product_ordered`
            SET " . implode(', ', $fields) . "
            WHERE `id` = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(500, ['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    }

    $types .= 'i';
    $params[] = $id;

    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        respond(500, ['success' => false, 'error' => 'Execute failed: ' . $err]);
    }
    $stmt->close();

    // Fetch updated row to return
    $fetch = $conn->prepare("SELECT `id`, `barcode`, `product_barcode`, `code`, `description`, `qty`, `date_encode`, `date_delivered`, `added_by`
                             FROM `product_ordered`
                             WHERE `id` = ?");
    if (!$fetch) {
        respond(500, ['success' => false, 'error' => 'Prepare fetch failed: ' . $conn->error]);
    }
    $fetch->bind_param('i', $id);
    $fetch->execute();
    $res = $fetch->get_result();
    $row = $res->fetch_assoc();
    $fetch->close();

    // Activity log
    $logger->log(sprintf('Updated product_ordered id=%d by %s (acc_no=%s)', $id, $username, (string)$acc_no));

    respond(200, ['success' => true, 'data' => $row]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
