<?php
session_start();
header('Content-Type: application/json');

try {
    require_once 'db_connect.php';
    $conn = getDatabaseConnection();

    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // Get acc_no from session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Unauthorized: Business account not found');
    }
    $acc_no = intval($_SESSION['business_info']['acc_no']);

    // If "all=true" is passed, return the entire list
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        if ($acc_no === 1) {
            // Admin account: fetch all rows and columns
            $sql = "SELECT * FROM `procedure_list` ORDER BY `code` ASC";
            $stmt = $conn->prepare($sql);
        } else {
            // Fetch only rows for the specific acc_no
            $sql = "SELECT * FROM `procedure_list` ORDER BY `code` ASC";
            $stmt = $conn->prepare($sql);
            /*
            $sql = "SELECT * FROM `procedure_list` WHERE `acc_no` = ? ORDER BY `code` ASC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $acc_no);
            */
        }

        if (!$stmt) {
            throw new Exception('Failed to prepare fetch all query');
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $procedures = [];
        while ($row = $result->fetch_assoc()) {
            $procedures[] = $row;
        }

        echo json_encode(['procedures' => $procedures]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Paginated retrieval
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $page = max(1, $page);
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Count query
    if ($acc_no === 1) {
        $countSql = "SELECT COUNT(*) AS total FROM `procedure_list`";
        $countStmt = $conn->prepare($countSql);
    } else {
        $countSql = "SELECT COUNT(*) AS total FROM `procedure_list` WHERE `acc_no` = ?";
        $countStmt = $conn->prepare($countSql);
        $countStmt->bind_param("i", $acc_no);
    }

    if (!$countStmt) {
        throw new Exception('Failed to prepare count query');
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalRow = $countResult->fetch_assoc();
    $total = $totalRow['total'];
    $totalPages = ceil($total / $limit);
    $countStmt->close();

    // Fetch paginated data
    if ($acc_no === 1) {
        $sql = "SELECT * FROM `procedure_list` ORDER BY `code` ASC LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
    } else {
        $sql = "SELECT * FROM `procedure_list` WHERE `acc_no` = ? ORDER BY `code` ASC LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $acc_no, $limit, $offset);
    }

    if (!$stmt) {
        throw new Exception('Failed to prepare paginated query');
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $procedures = [];
    while ($row = $result->fetch_assoc()) {
        $procedures[] = $row;
    }

    echo json_encode([
        'procedures' => $procedures,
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
