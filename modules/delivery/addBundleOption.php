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
$logger = new Logger($conn, $username);

// ✅ Decode input
$input = json_decode(file_get_contents("php://input"), true);
$id = trim($input['id'] ?? '');
$desc = trim($input['desc'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($id) && !empty($desc)) {
    // ✅ Validate ID format (like 1.1.1)
    if (!preg_match('/^\d+(\.\d+)*$/', $id)) {
        $response['message'] = 'Invalid ID format';
        echo json_encode($response);
        exit;
    }

    // ✅ Prepare insert
    $sql = "INSERT INTO bundle_option (id, `acc_no`, `desc`) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("DB Prepare failed: " . $conn->error);
        $response['message'] = 'Internal server error';
        echo json_encode($response);
        exit;
    }

    $stmt->bind_param("sss", $id, $_SESSION['business_info']['acc_no'], $desc);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Option added successfully';

        // ✅ Log the insert
        $logger->log("Added new bundle option with ID {$id} and description '{$desc}'");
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
