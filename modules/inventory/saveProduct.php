<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db_connect.php';
include_once '../function.php'; // acc_no()

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'message' => 'Database connection failed']);
    }
    if (method_exists($conn, 'set_charset')) {
        @$conn->set_charset('utf8mb4');
    }

    $acc_no = acc_no('../../signin.php');
    if (!$acc_no) {
        respond(401, ['success' => false, 'message' => 'Unauthorized or missing account']);
    }

    // Helpers
    $get = static fn(string $k): ?string => isset($_POST[$k]) ? trim((string)$_POST[$k]) : null;
    $nullIfEmpty = static fn(?string $v): ?string => ($v === null || $v === '') ? null : $v;

    // Collect (strings)
    $barcode       = $get('barcode') ?? '';
    $code          = $nullIfEmpty($get('code'));
    $description   = $nullIfEmpty($get('description'));
    $unit_measure  = $nullIfEmpty($get('unit_measure'));
    $brand         = $nullIfEmpty($get('brand'));
    $type          = $nullIfEmpty($get('type'));
    $category      = $nullIfEmpty($get('category'));
    $supplier_id   = $nullIfEmpty($get('supplier_id'));   // optional (UI may send only supplier_name)
    $supplier_name = $nullIfEmpty($get('supplier_name'));

    if ($barcode === '') {
        respond(422, ['success' => false, 'message' => 'BARCODE is required']);
    }

    // Normalize description to uppercase (enforce server-side)
    if ($description !== null) {
        $description = mb_strtoupper($description, 'UTF-8');
    }

    // NEW: numeric fields (>= 0) + validation
    $toInt = static function (?string $v): int {
        $n = (int)($v ?? '0');
        return $n < 0 ? 0 : $n;
    };
    $min_stock  = $toInt($get('min_stock'));
    $max_stock  = $toInt($get('max_stock'));
    $no_of_days = $toInt($get('no_of_days'));

    if ($max_stock > 0 && $min_stock > $max_stock) {
        respond(422, [
            'success' => false,
            'message' => 'Validation failed: MIN STOCK cannot be greater than MAX STOCK.'
        ]);
    }

    // Check if barcode exists for this acc_no
    $check = $conn->prepare("SELECT id FROM product_list WHERE barcode=? AND acc_no=? LIMIT 1");
    if (!$check) {
        respond(500, ['success' => false, 'message' => $conn->error]);
    }
    $check->bind_param("ss", $barcode, $acc_no);
    $check->execute();
    $check->bind_result($existingId);
    $found = $check->fetch();
    $check->close();

    if ($found) {
        // UPDATE (now includes min_stock, max_stock, no_of_days)
        $sql = "UPDATE product_list
                   SET code=?,
                       description=?,
                       unit_measure=?,
                       brand=?,
                       type=?,
                       category=?,
                       supplier_id=?,
                       supplier_name=?,
                       min_stock=?,
                       max_stock=?,
                       no_of_days=?
                 WHERE barcode=? AND acc_no=?
                 LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['success' => false, 'message' => $conn->error]);
        }
        $stmt->bind_param(
            "ssssssssiiiss",
            $code,
            $description,
            $unit_measure,
            $brand,
            $type,
            $category,
            $supplier_id,
            $supplier_name,
            $min_stock,
            $max_stock,
            $no_of_days,
            $barcode,
            $acc_no
        );
        if (!$stmt->execute()) {
            respond(500, ['success' => false, 'message' => $stmt->error]);
        }
        $stmt->close();

        respond(200, [
            'success' => true,
            'mode'    => 'update',
            'id'      => $existingId,
            'barcode' => $barcode,
            'message' => 'Product updated'
        ]);

    } else {
        // INSERT (now includes min_stock, max_stock, no_of_days)
        $sql = "INSERT INTO product_list
                    (barcode, acc_no, code, description, unit_measure, brand, type, category, supplier_id, supplier_name, min_stock, max_stock, no_of_days)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['success' => false, 'message' => $conn->error]);
        }
        $stmt->bind_param(
            "ssssssssssiii",
            $barcode,
            $acc_no,
            $code,
            $description,
            $unit_measure,
            $brand,
            $type,
            $category,
            $supplier_id,
            $supplier_name,
            $min_stock,
            $max_stock,
            $no_of_days
        );
        if (!$stmt->execute()) {
            respond(500, ['success' => false, 'message' => $stmt->error]);
        }
        $newId = $conn->insert_id;
        $stmt->close();

        respond(201, [
            'success' => true,
            'mode'    => 'insert',
            'id'      => $newId,
            'barcode' => $barcode,
            'message' => 'Product inserted'
        ]);
    }

} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => $e->getMessage()]);
}
