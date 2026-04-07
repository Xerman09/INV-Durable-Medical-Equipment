<?php
/**
 * getAllRider.php
 * Returns riders for the current business account in session.
 */

declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php'; // must expose getDatabaseConnection()

/** ---------- Helpers ---------- */
function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    // Method guard (GET/POST both fine if you prefer; here we accept GET only)
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        respond(405, ['status' => 'error', 'message' => 'Method Not Allowed']);
    }

    // Session guard
    if (!isset($_SESSION['business_info']['acc_no'])) {
        respond(401, ['status' => 'error', 'message' => 'Account number not found in session.']);
    }
    $acc_no = (string) $_SESSION['business_info']['acc_no'];

    // DB connection
    $conn = getDatabaseConnection();
    if (!$conn) {
        respond(500, ['status' => 'error', 'message' => 'Database connection failed.']);
    }

    // NOTE: original SQL had a typo: extra comma before `restriction`.
    // Also: we intentionally do NOT SELECT password/remember_token for security.
    $sql = "
        SELECT
            `id`,
            `account`,
            `username`,
            `email`,
            `last_name`,
            `first_name`,
            `middle_name`,
            `created_at`,
            `last_login`,
            `restriction`,
            `status`
        FROM `users`
        WHERE `role` = 'Rider' AND `account` = ?
        ORDER BY `last_name`, `first_name`, `middle_name`
    ";

    $rows = [];

    // Dual-mode: PDO or MySQLi
    if ($conn instanceof PDO) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['status' => 'error', 'message' => 'Prepare failed (PDO).']);
        }
        $stmt->execute([$acc_no]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } elseif ($conn instanceof mysqli) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['status' => 'error', 'message' => 'Prepare failed (MySQLi): ' . $conn->error]);
        }
        $stmt->bind_param('s', $acc_no);
        if (!$stmt->execute()) {
            respond(500, ['status' => 'error', 'message' => 'Execute failed (MySQLi): ' . $stmt->error]);
        }
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
        }
        $stmt->close();
    } else {
        // Unknown driver type
        respond(500, ['status' => 'error', 'message' => 'Unsupported DB driver.']);
    }

    // Final response
    respond(200, [
        'status' => 'success',
        'count'  => count($rows),
        'data'   => $rows,
    ]);

} catch (Throwable $e) {
    // Don’t leak internals to clients; log server-side as needed
    respond(500, ['status' => 'error', 'message' => 'Unexpected server error.']);
}
