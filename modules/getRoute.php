<?php
try {
    require_once 'db_connect.php';

    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // If "all=true" is passed, return the entire list
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $sql = "SELECT id, r1, r2 FROM route ORDER BY r1 ASC";
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception('Failed to fetch all route records');
        }

        $routes = [];
        while ($row = $result->fetch_assoc()) {
            $routes[] = $row;
        }

        echo json_encode(['routes' => $routes]);
        $conn->close();
        exit;
    }

    // Paginated retrieval
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $page = max(1, $page);
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Get total count
    $totalResult = $conn->query("SELECT COUNT(*) AS total FROM route");
    if (!$totalResult) {
        throw new Exception('Failed to get total route count');
    }

    $totalRow = $totalResult->fetch_assoc();
    $total = $totalRow['total'];
    $totalPages = ceil($total / $limit);

    // Get paginated routes
    $sql = "SELECT id, r1, r2 FROM route ORDER BY r1 ASC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare paginated route query');
    }

    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $routes = [];
    while ($row = $result->fetch_assoc()) {
        $routes[] = $row;
    }

    echo json_encode([
        'routes' => $routes,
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
