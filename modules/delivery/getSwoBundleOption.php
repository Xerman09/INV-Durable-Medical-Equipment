<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php'; // DB connection
include '../../classes/Logger.php'; // Logger class

$response = ['success' => false, 'data' => [], 'message' => 'Something went wrong'];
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

try {
    // ✅ Build SQL
    if ($acc_no == '1') {
        $sql = "SELECT id, `description` FROM swo_bundle_option ORDER BY id";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT id, `description` FROM swo_bundle_option WHERE acc_no = ? ORDER BY id";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $acc_no);
    }

    // ✅ Execute query
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $response['data'][] = $row;
        }
        $response['success'] = true;
        $response['message'] = 'Options fetched successfully';

        // ✅ Log the read action
    } else {
        $response['message'] = 'Query execution failed';
    }
} catch (Exception $e) {
    error_log("Error fetching SWO bundle options: " . $e->getMessage());
    $response['message'] = 'Internal server error';
}

// ✅ Always return a valid JSON response
echo json_encode($response);
?>
