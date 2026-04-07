<?php
require_once '../classes/BusinessManager.php';
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $accNo = intval($data['acc_no'] ?? 0);
    $status = $data['status'] ?? '';

    if ($accNo <= 0 || empty($status)) {
        throw new Exception("Missing or invalid input.");
    }

    $manager = new BusinessManager();
    $manager->updateBusinessStatus($accNo, $status);
    $manager->close();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
