<?php
/**
 * getReportInventoryPerTypeId.php
 * Resolve type_id -> type_name, then run the same logic as per-type-by-name.
 */
declare(strict_types=1);
session_start();
header('Content-Type: application/json');

try {
    require_once '../db_connect.php';
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new RuntimeException('Database connection failed.');
    }

    require_once '../../classes/Logger.php';
    require_once '../function.php';

    $username = getUsername('../../signin.php') ?: 'SYSTEM';
    $acc_no   = acc_no('../../signin.php');
    if (!$acc_no) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Missing acc_no from session']);
        exit;
    }

    $typeId = isset($_POST['type_id']) ? $_POST['type_id'] : ($_GET['type_id'] ?? '');
    $typeId = is_numeric($typeId) ? (int)$typeId : 0;
    if ($typeId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing or invalid type_id']);
        exit;
    }

    // Adjust metadata table/columns if needed
    $metaTable        = 'product_info_categories';
    $colId            = 'id';
    $colValue         = 'value';
    $colGroupOrKey    = 'group_name';
    $groupNameForType = 'type';

    $sqlType = "
        SELECT {$colValue} AS value
        FROM {$metaTable}
        WHERE {$colGroupOrKey} = ? AND {$colId} = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sqlType);
    if (!$stmt) {
        throw new RuntimeException('Prepare failed for type lookup: ' . $conn->error);
    }
    $stmt->bind_param('si', $groupNameForType, $typeId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;

    if (!$row || !isset($row['value'])) {
        http_response_code(404);
        echo json_encode(['success'=>false, 'message'=>'Type not found']);
        exit;
    }

    // Now reuse your existing logic by including the file or copying code
    // Option A: include the existing per-type file and short-circuit $_GET['type']
    $_GET['type'] = (string)$row['value'];
    include __DIR__ . '/getReportInventoryPerType.php';

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
