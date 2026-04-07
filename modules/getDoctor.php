<?php
session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';
    $conn = getDatabaseConnection();

    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Unauthorized: Business account not found');
    }

    $acc_no = intval($_SESSION['business_info']['acc_no']); // Business account number

    // ✅ Build WHERE clause if acc_no != 1
    $whereClause = "";
    $params = [];
    $paramTypes = "";

    if ($acc_no !== 1) {
        $whereClause = "WHERE acc_no = ?";
        $params[] = $acc_no;
        $paramTypes .= "i";
    }

    // ✅ If "all=true" is passed, return all doctors (filtered by acc_no)
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $sql = "SELECT * FROM doctors $whereClause ORDER BY last_name ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare statement for all doctors');
        }

        if (!empty($params)) {
            $stmt->bind_param($paramTypes, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $doctors = [];
        while ($row = $result->fetch_assoc()) {
            $doctors[] = $row;
        }

        echo json_encode(['doctors' => $doctors]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // ✅ Pagination for doctors
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // ✅ Get total count
    $countSql = "SELECT COUNT(*) AS total FROM doctors $whereClause";
    $countStmt = $conn->prepare($countSql);
    if (!$countStmt) {
        throw new Exception('Failed to prepare total count statement');
    }

    if (!empty($params)) {
        $countStmt->bind_param($paramTypes, ...$params);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalRow = $countResult->fetch_assoc();
    $total = $totalRow['total'] ?? 0;
    $totalPages = max(1, ceil($total / $limit));
    $countStmt->close();

    // ✅ Fetch paginated doctors
    $sql = "SELECT * FROM doctors $whereClause ORDER BY last_name ASC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement for doctors');
    }

    $paramsWithPagination = $params;
    $paramTypesWithPagination = $paramTypes . "ii";
    $paramsWithPagination[] = $limit;
    $paramsWithPagination[] = $offset;

    $stmt->bind_param($paramTypesWithPagination, ...$paramsWithPagination);
    $stmt->execute();
    $result = $stmt->get_result();

    $doctors = [];
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }

    echo json_encode([
        'doctors' => $doctors,
        'page' => $page,
        'totalPages' => $totalPages,
        'total' => $total
    ]);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
