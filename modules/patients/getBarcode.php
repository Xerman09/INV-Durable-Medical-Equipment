<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../db_connect.php';

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Validate input
    if (!isset($_GET['patient_acc']) || !is_numeric($_GET['patient_acc'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid or missing patient_acc'
        ]);
        exit;
    }

    $patientAcc = intval($_GET['patient_acc']);
    $limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? intval($_GET['limit']) : 10;
    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
    $offset = ($page - 1) * $limit;

    // Count total rows
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM barcodes WHERE patient_acc = ?");
    $countStmt->bind_param("i", $patientAcc);
    $countStmt->execute();
    $countResult = $countStmt->get_result()->fetch_assoc();
    $totalRows = $countResult['total'];
    $totalPages = ceil($totalRows / $limit);

    // Fetch paginated records
    $stmt = $conn->prepare("
        SELECT *
        FROM barcodes
        WHERE patient_acc = ?
        ORDER BY updated DESC
        LIMIT ?, ?
    ");
    $stmt->bind_param("iii", $patientAcc, $offset, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $barcodes = [];
    while ($row = $result->fetch_assoc()) {
        // Format updated date
        if (!empty($row['updated'])) {
            $row['updated'] = date('Y-m-d', strtotime($row['updated']));
        }
    
        // Format deliver_date
        if (!empty($row['deliver_date'])) {
            $row['deliver_date'] = date('Y-m-d', strtotime($row['deliver_date']));
        }
    
        // Get usernames
        $orderTakenByName = 'N/A';
        if (!empty($row['order_taken_by'])) {
            $stmtUser = $conn->prepare("SELECT username FROM users WHERE id = ?");
            $stmtUser->bind_param("i", $row['order_taken_by']);
            $stmtUser->execute();
            $resUser = $stmtUser->get_result();
            if ($userRow = $resUser->fetch_assoc()) {
                $orderTakenByName = $userRow['username'];
            }
            $stmtUser->close();
        }
    
        $lastUpdateByName = 'N/A';
        if (!empty($row['last_update_by'])) {
            $stmtUser2 = $conn->prepare("SELECT username FROM users WHERE id = ?");
            $stmtUser2->bind_param("i", $row['last_update_by']);
            $stmtUser2->execute();
            $resUser2 = $stmtUser2->get_result();
            if ($userRow2 = $resUser2->fetch_assoc()) {
                $lastUpdateByName = $userRow2['username'];
            }
            $stmtUser2->close();
        }
    
        $row['order_taken_by_name'] = $orderTakenByName;
        $row['last_update_by_name'] = $lastUpdateByName;
    
    
        $barcodes[] = $row;
    }

    echo json_encode([
        'success' => true,
        'barcodes' => $barcodes,
        'total' => $totalRows,
        'totalPages' => $totalPages,
        'page' => $page
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
