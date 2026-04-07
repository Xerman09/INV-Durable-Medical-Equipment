<?php
// getInvoiceInfo.php
declare(strict_types=1);

// JSON response
header('Content-Type: application/json; charset=utf-8');

session_start();

require_once '../db_connect.php';
require_once '../function.php';

/**
 * Check if a column exists in a given table of the current database.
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
    // --- Validate request method & input ---
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        exit;
    }

    $invoiceNo = isset($_GET['invoice_no']) ? trim($_GET['invoice_no']) : '';
    if ($invoiceNo === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required parameter: invoice_no']);
        exit;
    }

    // --- DB connection ---
    $conn = getDatabaseConnection(); // expected to return a mysqli instance

    // --- Current user/account context ---
    $username = getUsername('../../signin.php'); // optional (kept for future use)
    $accNo = acc_no('../../signin.php');

    // Basic guard: ensure acc_no is present/valid
    if ($accNo === null || $accNo === '' ) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: account not identified']);
        exit;
    }

    // --- Fetch invoice header (verify existence & scope to acc_no) ---
    $sqlHeader = "
        SELECT `invoice_no`, `acc_no`, `supplier`, `date`, `created_by`
        FROM `invoice_list`
        WHERE `invoice_no` = ? AND `acc_no` = ?
        LIMIT 1
    ";
    if (!$stmtHeader = $conn->prepare($sqlHeader)) {
        throw new Exception('Failed to prepare header statement: ' . $conn->error);
    }
    $stmtHeader->bind_param('si', $invoiceNo, $accNo);
    if (!$stmtHeader->execute()) {
        throw new Exception('Failed to execute header statement: ' . $stmtHeader->error);
    }
    $resultHeader = $stmtHeader->get_result();
    $header = $resultHeader->fetch_assoc();
    $stmtHeader->close();

    if (!$header) {
        http_response_code(404);
        echo json_encode(['error' => 'Invoice not found']);
        exit;
    }

    // --- Detect UC column ---
    $hasUnitCost = tableHasColumn($conn, 'invoice', 'unit_cost');

    // --- Fetch invoice items (include unit_cost if present) ---
    $baseCols = "`id`, `acc_no`, `invoice_no`, `product_barcode`, `description`, `qty`, `created_by`, `datetime`";
    $cols = $hasUnitCost ? $baseCols . ", `unit_cost`" : $baseCols;

    $sqlItems = "
        SELECT $cols
        FROM `invoice`
        WHERE `invoice_no` = ? AND `acc_no` = ?
        ORDER BY `id` ASC
    ";
    if (!$stmtItems = $conn->prepare($sqlItems)) {
        throw new Exception('Failed to prepare items statement: ' . $conn->error);
    }
    $stmtItems->bind_param('si', $invoiceNo, $accNo);
    if (!$stmtItems->execute()) {
        throw new Exception('Failed to execute items statement: ' . $stmtItems->error);
    }
    $resultItems = $stmtItems->get_result();

    $items = [];
    $grandTotal = null; // only computed when UC exists
    while ($row = $resultItems->fetch_assoc()) {
        // Normalize UC
        if ($hasUnitCost && array_key_exists('unit_cost', $row)) {
            $row['uc'] = (float)$row['unit_cost'];
            // Optional: compute line total if uc exists
            $qty = (int)($row['qty'] ?? 0);
            $uc  = (float)$row['uc'];
            $row['line_total'] = round($qty * $uc, 2);
            $grandTotal = ($grandTotal ?? 0.0) + $row['line_total'];
        } else {
            // Keep API stable for older tables (no unit_cost)
            $row['uc'] = null;
        }

        $items[] = $row;
    }
    $stmtItems->close();

    // --- Success response ---
    $response = [
        'invoice' => $header,
        'items'   => $items
    ];

    // Include grand_total only when UC available
    if ($hasUnitCost) {
        $response['grand_total'] = $grandTotal !== null ? (float)round($grandTotal, 2) : 0.0;
    }

    echo json_encode($response);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $e->getMessage()
    ]);
}
