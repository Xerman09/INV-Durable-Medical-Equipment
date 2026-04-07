<?php
// updateInvoiceItem.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

session_start();

require_once '../db_connect.php';
require_once '../function.php';

/**
 * Deep urldecode for any strings in an array payload.
 * This prevents values like "Jolly%20Whole%20Mushroom" from being stored as-is.
 */
function deep_urldecode(mixed $v): mixed {
    if (is_array($v)) {
        foreach ($v as $k => $vv) $v[$k] = deep_urldecode($vv);
        return $v;
    }
    if (is_string($v)) {
        // Decode once; if callers double-encode, this still fixes the common case
        return urldecode($v);
    }
    return $v;
}

/** Normalize a string: trim and collapse control whitespace */
function norm_str(?string $s): string {
    if ($s === null) return '';
    // urldecode already applied in deep_urldecode
    $s = trim($s);
    // Replace control whitespace with spaces and collapse runs
    $s = str_replace(["\r", "\n", "\t"], ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return $s;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    // If client accidentally sent form-encoded instead of JSON, try to parse it gracefully
    if (!is_array($payload)) {
        parse_str($raw, $asQuery);
        if (!empty($asQuery)) {
            $payload = $asQuery; // fallback for x-www-form-urlencoded bodies
        }
    }
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    // Fix URL-encoded values early
    $payload = deep_urldecode($payload);

    $itemId      = (int)($payload['item_id'] ?? 0);
    $invoiceNoIn = (string)($payload['invoice_no'] ?? '');
    $qtyIn       = $payload['qty'] ?? null;         // optional
    $ucIn        = $payload['uc']  ?? null;         // optional (unit cost)
    $descIn      = $payload['description'] ?? null; // optional (now supported)

    $invoiceNo = norm_str($invoiceNoIn);

    if ($itemId <= 0 || $invoiceNo === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields: item_id, invoice_no']);
        exit;
    }

    $updateQty  = ($qtyIn  !== null);
    $updateUc   = ($ucIn   !== null);
    $updateDesc = ($descIn !== null);

    if (!$updateQty && !$updateUc && !$updateDesc) {
        http_response_code(400);
        echo json_encode(['error' => 'Nothing to update (provide qty and/or uc and/or description)']);
        exit;
    }

    // Normalize numerics and text
    if ($updateQty) {
        $qty = (int)$qtyIn;
        if ($qty <= 0) $qty = 1;
    }
    if ($updateUc) {
        $uc = (float)$ucIn;
        if (!is_finite($uc) || $uc < 0) $uc = 0.0;
    }
    if ($updateDesc) {
        $description = norm_str((string)$descIn);
    }

    /** @var mysqli $conn */
    $conn = getDatabaseConnection();

    // Make sure charset is correct (avoids weird encodings)
    if (method_exists($conn, 'set_charset')) {
        $conn->set_charset('utf8mb4');
    }

    $accNo = acc_no('../../signin.php');
    if (!$accNo) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: account not identified']);
        exit;
    }

    $conn->begin_transaction();

    // Lock + verify ownership (id + invoice_no + acc_no)
    $sqlLock = "SELECT `id` FROM `invoice`
                WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ?
                FOR UPDATE";
    $stmt = $conn->prepare($sqlLock);
    if (!$stmt) throw new Exception('Prepare lock failed: ' . $conn->error);
    $stmt->bind_param('iss', $itemId, $invoiceNo, $accNo);
    if (!$stmt->execute()) throw new Exception('Execute lock failed: ' . $stmt->error);
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        $conn->rollback();
        http_response_code(404);
        echo json_encode(['error' => 'Item not found']);
        exit;
    }

    // Build UPDATE SET dynamically
    $set = [];
    $types = '';
    $params = [];

    if ($updateQty) {
        $set[] = '`qty` = ?';
        $types .= 'i';
        $params[] = $qty;
    }
    if ($updateUc) {
        $set[] = '`unit_cost` = ?';
        $types .= 'd';
        $params[] = $uc;
    }
    if ($updateDesc) {
        $set[] = '`description` = ?';
        $types .= 's';
        $params[] = $description;
    }

    if (empty($set)) {
        $conn->commit();
        echo json_encode(['success' => true, 'warning' => 'No updatable fields']);
        exit;
    }

    $sqlUpdate = "UPDATE `invoice` SET " . implode(', ', $set) .
        " WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ? LIMIT 1";
    $types .= 'iss';
    $params[] = $itemId;
    $params[] = $invoiceNo;
    $params[] = $accNo;

    $stmtU = $conn->prepare($sqlUpdate);
    if (!$stmtU) throw new Exception('Prepare update failed: ' . $conn->error);
    $stmtU->bind_param($types, ...$params);
    if (!$stmtU->execute()) throw new Exception('Execute update failed: ' . $stmtU->error);
    $stmtU->close();

    // Fetch updated row
    $sqlGet = "SELECT `id`,`acc_no`,`invoice_no`,`product_barcode`,`description`,
                      `qty`,`unit_cost`,`created_by`,`datetime`
               FROM `invoice`
               WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ?
               LIMIT 1";
    $stmtG = $conn->prepare($sqlGet);
    if (!$stmtG) throw new Exception('Prepare fetch failed: ' . $conn->error);
    $stmtG->bind_param('iss', $itemId, $invoiceNo, $accNo);
    if (!$stmtG->execute()) throw new Exception('Execute fetch failed: ' . $stmtG->error);
    $updated = $stmtG->get_result()->fetch_assoc();
    $stmtG->close();

    $conn->commit();

    if ($updated) {
        // Normalize fields for frontend
        $updated['uc'] = isset($updated['unit_cost']) ? (float)$updated['unit_cost'] : 0.0;
        // Decode any stray encodings from legacy rows
        if (isset($updated['description']) && is_string($updated['description'])) {
            $updated['description'] = urldecode($updated['description']);
        }
        if (isset($updated['invoice_no']) && is_string($updated['invoice_no'])) {
            $updated['invoice_no'] = urldecode($updated['invoice_no']);
        }
    }

    echo json_encode(['success' => true, 'item' => $updated], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        try { $conn->rollback(); } catch (\Throwable $ignored) {}
    }
    http_response_code(500);
    echo json_encode(['error' => 'Internal Server Error', 'message' => $e->getMessage()]);
}
