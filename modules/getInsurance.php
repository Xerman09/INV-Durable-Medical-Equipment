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

    // Base SELECT columns
    $columns = "id, acc_no, insurance_company_name, allow_legacy, insurance_inactive, 
                street_address, city, state, zip, phone, payer_id, 
                claim_type, free_schedule, payment_source, npi, tax_id, 
                legacy_num, taxonomy, using_evv, comment, federal_tax_id, 
                accept_assignment, created_at, updated_at";

    // If "all=true" is passed, return the entire list without pagination
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $sql = "SELECT $columns FROM insurance_companies";
        
        // Add filter for acc_no if not admin
        $params = [];
        $paramTypes = "";
        if ($acc_no !== 1) {
            $sql .= " WHERE acc_no = ?";
            $params[] = $acc_no;
            $paramTypes = "i";
        }

        $sql .= " ORDER BY insurance_company_name ASC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare fetch all query');
        }

        if (!empty($params)) {
            $stmt->bind_param($paramTypes, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $insurance = [];
        while ($row = $result->fetch_assoc()) {
            $insurance[] = $row;
        }

        echo json_encode(['insurance' => $insurance]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Paginated retrieval
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $page = max(1, $page);
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Get total count with filter
    if ($acc_no === 1) {
        $totalQuery = "SELECT COUNT(*) AS total FROM insurance_companies";
        $totalStmt = $conn->prepare($totalQuery);
    } else {
        $totalQuery = "SELECT COUNT(*) AS total FROM insurance_companies WHERE acc_no = ?";
        $totalStmt = $conn->prepare($totalQuery);
        $totalStmt->bind_param("i", $acc_no);
    }

    if (!$totalStmt) {
        throw new Exception('Failed to prepare total count query');
    }

    $totalStmt->execute();
    $totalResult = $totalStmt->get_result();
    $totalRow = $totalResult->fetch_assoc();
    $total = $totalRow['total'];
    $totalPages = ceil($total / $limit);
    $totalStmt->close();

    // Get paginated insurance records
    $sql = "SELECT $columns FROM insurance_companies";
    if ($acc_no !== 1) {
        $sql .= " WHERE acc_no = ?";
    }
    $sql .= " ORDER BY insurance_company_name ASC LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare paginated insurance query');
    }

    if ($acc_no === 1) {
        $stmt->bind_param("ii", $limit, $offset);
    } else {
        $stmt->bind_param("iii", $acc_no, $limit, $offset);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $insurance = [];
    while ($row = $result->fetch_assoc()) {
        $insurance[] = $row;
    }

    echo json_encode([
        'insurance' => $insurance,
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
