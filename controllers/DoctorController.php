<?php
require_once '../classes/DoctorManager.php';
header('Content-Type: application/json');

try {
    $manager = new DoctorManager();
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        echo json_encode(['doctors' => $manager->getAllDoctors()]);
    } else {
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        echo json_encode($manager->getDoctorsPaginated($limit, $offset));
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
