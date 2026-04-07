<?php
// addInvoiceItem.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

session_start();

require_once '../db_connect.php';
require_once '../function.php';

/**
 * Safe column-existence check using INFORMATION_SCHEMA (no string interpolation for identifiers).
 */
function tableHasColumn(mysqli $conn, string $tableName, string $columnName): bool {
    $sql = "
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ";
    if (!$stmt = $conn->prepare($sql)) {
        return false;
    }
    $stmt->bind_param('ss', $tableName, $columnName);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = (bool) $res->fetch_row();
    $stmt->close();
    return $exists;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        exit;
    }

    // Read JSON body
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    // Required fields
    $invoice_no  = trim((string)($payload['invoice_no'] ?? ''));
    $supplier    = trim((string)($payload['supplier'] ?? ''));
    $date        = trim((string)($payload['date'] ?? '')); // YYYY-MM-DD
    $barcode     = trim((string)($payload['barcode'] ?? ''));
    $description = trim((string)($payload['description'] ?? ''));
    $qty         = (int)($payload['qty'] ?? 0);

    // Optional UC
    $ucProvided  = array_key_exists('uc', $payload);
    $uc          = $ucProvided ? (float)$payload['uc'] : null;

    if ($invoice_no === '' || $supplier === '' || $date === '' || $barcode === '' ) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    if ($qty <= 0) $qty = 1; // default to 1 when not provided
    if ($ucProvided) {
        if (!is_finite($uc) || $uc < 0) $uc = 0.0;
    }

    // Context
    $conn = getDatabaseConnection(); // mysqli
    $accNo = acc_no('../../signin.php');
    $username = getUsername('../../signin.php');

    if ($accNo === null || $accNo === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: account not identified']);
        exit;
    }
    if ($username === null || $username === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: user not identified']);
        exit;
    }

    $conn->begin_transaction();

    // 1) Ensure invoice header exists (invoice_list PK = invoice_no)
    $sqlInsertHeader = "
        INSERT INTO `invoice_list` (`invoice_no`, `acc_no`, `supplier`, `date`, `created_by`)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `invoice_no` = `invoice_no`
    ";
    if (!$stmtHdr = $conn->prepare($sqlInsertHeader)) {
        throw new Exception('Prepare insert header failed: ' . $conn->error);
    }
    $stmtHdr->bind_param('sisss', $invoice_no, $accNo, $supplier, $date, $username);
    if (!$stmtHdr->execute()) {
        throw new Exception('Execute insert header failed: ' . $stmtHdr->error);
    }
    $stmtHdr->close();

    // 2) Insert invoice item
    $now = date('Y-m-d H:i:s');
    $hasUnitCost = tableHasColumn($conn, 'invoice', 'unit_cost');

    if ($hasUnitCost && $ucProvided) {
        // Insert with unit_cost column
        $sqlInsertItem = "
            INSERT INTO `invoice`
                (`acc_no`, `invoice_no`, `product_barcode`, `description`, `qty`, `unit_cost`, `created_by`, `datetime`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";
        if (!$stmtItem = $conn->prepare($sqlInsertItem)) {
            throw new Exception('Prepare insert item (with unit_cost) failed: ' . $conn->error);
        }
        // i s s s i d s s
        $stmtItem->bind_param('isssidss', $accNo, $invoice_no, $barcode, $description, $qty, $uc, $username, $now);
    } else {
        // Insert without unit_cost (column missing or UC not supplied)
        $sqlInsertItem = "
            INSERT INTO `invoice`
                (`acc_no`, `invoice_no`, `product_barcode`, `description`, `qty`, `created_by`, `datetime`)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";
        if (!$stmtItem = $conn->prepare($sqlInsertItem)) {
            throw new Exception('Prepare insert item failed: ' . $conn->error);
        }
        // i s s s i s s
        $stmtItem->bind_param('isssiss', $accNo, $invoice_no, $barcode, $description, $qty, $username, $now);
    }

    if (!$stmtItem->execute()) {
        throw new Exception('Execute insert item failed: ' . $stmtItem->error);
    }
    $newId = $stmtItem->insert_id;
    $stmtItem->close();

    // 3) Read back the inserted row (so we can return uc normalized)
    $cols = "`id`,`acc_no`,`invoice_no`,`product_barcode`,`description`,`qty`,`created_by`,`datetime`";
    if ($hasUnitCost) $cols .= ",`unit_cost`";
    $sqlFetch = "SELECT $cols FROM `invoice` WHERE `id` = ? AND `invoice_no` = ? AND `acc_no` = ? LIMIT 1";
    if (!$stmtF = $conn->prepare($sqlFetch)) {
        throw new Exception('Prepare fetch inserted item failed: ' . $conn->error);
    }
    $stmtF->bind_param('isi', $newId, $invoice_no, $accNo);
    if (!$stmtF->execute()) {
        throw new Exception('Execute fetch inserted item failed: ' . $stmtF->error);
    }
    $inserted = $stmtF->get_result()->fetch_assoc();
    $stmtF->close();

    $conn->commit();

    // Normalize alias: expose "uc" to the front end
    if ($inserted && array_key_exists('unit_cost', $inserted)) {
        $inserted['uc'] = (float)$inserted['unit_cost'];
    } elseif ($ucProvided) {
        // Column missing but a UC was provided — still surface as uc (not persisted)
        $inserted['uc'] = (float)$uc;
    }

    echo json_encode([
        'success' => true,
        'item' => $inserted ?? [
            // Fallback (very unlikely, only if fetch failed but insert succeeded)
            'id' => $newId,
            'acc_no' => (int)$accNo,
            'invoice_no' => $invoice_no,
            'product_barcode' => $barcode,
            'description' => $description,
            'qty' => $qty,
            'created_by' => $username,
            'datetime' => $now,
            // Return uc best-effort even if table lacks column
            'uc' => $ucProvided ? (float)$uc : null
        ]
    ]);

} catch (Throwable $e) {
    if (isset($conn)) {
        try { $conn->rollback(); } catch (\Throwable $ignored) {}
    }
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $e->getMessage()
    ]);
}
