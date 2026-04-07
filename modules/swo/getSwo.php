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
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM swo WHERE patient = ?");
    $countStmt->bind_param("i", $patientAcc);
    $countStmt->execute();
    $countResult = $countStmt->get_result()->fetch_assoc();
    $totalRows = (int)$countResult['total'];
    $totalPages = ceil($totalRows / $limit);

    // Fetch paginated swo records
    $stmt = $conn->prepare("
        SELECT s.*, 
               u1.username AS created_by_name,
               u2.username AS update_by_name
        FROM swo s
        LEFT JOIN users u1 ON s.created_by = u1.id
        LEFT JOIN users u2 ON s.update_by = u2.id
        WHERE s.patient = ?
        ORDER BY s.created_date DESC
        LIMIT ?, ?
    ");
    $stmt->bind_param("iii", $patientAcc, $offset, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        // Optional: format created_date/updated
        if (!empty($row['created_date'])) {
            $row['created_date'] = date('Y-m-d', strtotime($row['created_date']));
        }
        if (!empty($row['updated'])) {
            $row['updated'] = date('Y-m-d', strtotime($row['updated']));
        }

        $records[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $records,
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
