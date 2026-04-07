<?php
session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';

    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // Ensure business account exists in session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Unauthorized: Business account not found');
    }

    $acc_no = intval($_SESSION['business_info']['acc_no']);

    // If "all=true" is passed, return the entire list without pagination
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $sql = "SELECT id, name FROM ref_by";
        $params = [];
        $paramTypes = "";

        if ($acc_no !== 1) {
            $sql .= " WHERE acc_no = ?";
            $params[] = $acc_no;
            $paramTypes = "i";
        }

        $sql .= " ORDER BY name ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare all-records query');
        }

        if (!empty($params)) {
            $stmt->bind_param($paramTypes, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $refBy = [];
        while ($row = $result->fetch_assoc()) {
            $refBy[] = $row;
        }

        echo json_encode(['ref_by' => $refBy]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Paginated retrieval
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $page = max(1, $page);
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Get total count
    $countSql = "SELECT COUNT(*) AS total FROM ref_by";
    $countParams = [];
    $countTypes = "";

    if ($acc_no !== 1) {
        $countSql .= " WHERE acc_no = ?";
        $countParams[] = $acc_no;
        $countTypes = "i";
    }

    $countStmt = $conn->prepare($countSql);
    if (!$countStmt) {
        throw new Exception('Failed to prepare count query');
    }

    if (!empty($countParams)) {
        $countStmt->bind_param($countTypes, ...$countParams);
    }
    $countStmt->execute();
    $totalResult = $countStmt->get_result();
    $totalRow = $totalResult->fetch_assoc();
    $total = $totalRow['total'];
    $totalPages = ceil($total / $limit);
    $countStmt->close();

    // Get paginated ref_by records
    $sql = "SELECT id, name FROM ref_by";
    $params = [];
    $paramTypes = "";

    if ($acc_no !== 1) {
        $sql .= " WHERE acc_no = ?";
        $params[] = $acc_no;
        $paramTypes = "i";
    }

    $sql .= " ORDER BY name ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= "ii";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare paginated ref_by query');
    }

    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $refBy = [];
    while ($row = $result->fetch_assoc()) {
        $refBy[] = $row;
    }

    echo json_encode([
        'ref_by' => $refBy,
        'page' => $page,
        'totalPages' => $totalPages,
        'total' => $total
    ]);

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
