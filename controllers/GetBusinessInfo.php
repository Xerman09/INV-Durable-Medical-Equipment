<?php
header('Content-Type: application/json');
require_once '../classes/BusinessManager.php';

try {
    $fetcher = new BusinessManager();

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $data = [
            "businesses" => $fetcher->getAllBusinesses(),
            "total" => null,
            "totalPages" => null
        ];
    } else {
        $data = $fetcher->getBusinessesPaginated($limit, $offset);
        $data['page'] = $page;
    }

    $fetcher->close();
    echo json_encode($data);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
