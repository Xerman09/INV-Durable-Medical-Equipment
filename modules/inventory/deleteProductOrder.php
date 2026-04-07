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

    // Accept JSON or form data
    $input = [];
    if (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
    } else {
        $input = $_POST;
    }

    $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        respond(400, ['success' => false, 'error' => 'Missing or invalid id.']);
    }

    $stmt = $conn->prepare("DELETE FROM `product_ordered` WHERE `id` = ?");
    if (!$stmt) {
        respond(500, ['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    }
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        respond(500, ['success' => false, 'error' => 'Execute failed: ' . $err]);
    }
    $affected = $stmt->affected_rows;
    $stmt->close();

    // Log activity
    $logger->log(sprintf('Deleted product_ordered id=%d by %s (acc_no=%s) affected=%d', $id, $username, (string)$acc_no, $affected));

    respond(200, ['success' => true, 'deleted' => $affected]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
