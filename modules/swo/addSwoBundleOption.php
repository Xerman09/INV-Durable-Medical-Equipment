<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php'; // DB connection
include '../../classes/Logger.php'; // Logger class

$response = ['success' => false, 'message' => 'Something went wrong'];
$conn = getDatabaseConnection();

// ✅ Check authentication
if (!isset($_SESSION['business_info']['acc_no']) || !isset($_SESSION['username'])) {
    $response['message'] = 'Unauthorized access';
    echo json_encode($response);
    exit;
}

$username = $_SESSION['username'];
$acc_no = $_SESSION['business_info']['acc_no'];
$logger = new Logger($conn, $username);

// ✅ Decode input
$input = json_decode(file_get_contents("php://input"), true);
$id = trim($input['id'] ?? '');
$description = trim($input['desc'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($id) && !empty($description)) {
    // ✅ Validate ID format (like 1.1.1)
    if (!preg_match('/^\d+(\.\d+)*$/', $id)) {
        $response['message'] = 'Invalid ID format';
        echo json_encode($response);
        exit;
    }

    // ✅ Prepare insert
    $sql = "INSERT INTO `swo_bundle_option` (`id`, `acc_no`, `description`) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("DB Prepare failed: " . $conn->error);
        $response['message'] = 'Internal server error';
        echo json_encode($response);
        exit;
    }

    $stmt->bind_param("sss", $id, $acc_no, $description);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Bundle option added successfully';

        // ✅ Log the insert
        $logger->log("Added swo_bundle_option with ID {$id}, acc_no {$acc_no}, and description '{$description}'");
    } else {
        error_log("DB Execute failed: " . $stmt->error);
        $response['message'] = 'Failed to add option';
    }

    $stmt->close();
} else {
    $response['message'] = 'Invalid input data';
}

echo json_encode($response);
?>
