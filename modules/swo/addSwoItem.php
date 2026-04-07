<?php
session_start();
header('Content-Type: application/json');
require_once '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

$conn = getDatabaseConnection();
$username = getUsername('../../signin.php'); // Get logged-in username
$logger = new Logger($conn, $username);

try {
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Validate required POST data
    if (!isset($_POST['barcode'], $_POST['code'], $_POST['desc'], $_POST['option'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
        exit;
    }

    $barcode = $_POST['barcode'];
    $code = $_POST['code'];
    $desc = $_POST['desc'];
    $option = $_POST['option'];
    $criteria_1 = isset($_POST['criteria_1']) ? $_POST['criteria_1'] : '';
    $criteria_2 = isset($_POST['criteria_2']) ? $_POST['criteria_2'] : '';

    $stmt = $conn->prepare("INSERT INTO swo_items (barcode, code, `desc`, `option`, criteria_1, criteria_2) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $barcode, $code, $desc, $option, $criteria_1, $criteria_2);

    if ($stmt->execute()) {
        // Log activity
        $activity = "Added SWO item (Code: $code) to barcode: $barcode";
        $logger->log($activity);

        echo json_encode(['success' => true, 'message' => 'SWO item added successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Insert failed.']);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
