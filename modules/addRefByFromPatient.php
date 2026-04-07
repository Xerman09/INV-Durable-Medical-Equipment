<?php
header('Content-Type: application/json');
session_start();

require_once 'db_connect.php';
require_once 'function.php';
require_once '../classes/Logger.php';

try {
    // Database connection
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Get logged-in username & account number
    $username = getUsername('../signin.php');
    $acc_no = acc_no('../signin.php');

    if (empty($_POST['ref_by'])) {
        throw new Exception("Ref By name is required.");
    }

    $refByName = trim($_POST['ref_by']);

    // ✅ Duplicate check (case-insensitive, within same account)
    $check = $conn->prepare("
        SELECT COUNT(*) 
        FROM ref_by 
        WHERE acc_no = ? AND LOWER(name) = LOWER(?)
    ");
    if (!$check) {
        throw new Exception("Failed to prepare duplicate check: " . $conn->error);
    }
    $check->bind_param("is", $acc_no, $refByName);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count > 0) {
        http_response_code(409); // Conflict
        echo json_encode(['error' => 'Ref By name already exists.']);
        exit;
    }

    // Prepare insert statement with new column acc_no
    $stmt = $conn->prepare("INSERT INTO ref_by (name, acc_no) VALUES (?, ?)");
    if (!$stmt) {
        throw new Exception("Failed to prepare insert statement: " . $conn->error);
    }

    $stmt->bind_param("si", $refByName, $acc_no);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;

        // Log activity
        $logger = new Logger($conn, $username);
        $activity = "Added new Ref By: {$refByName} (ID: {$newId}) for account #{$acc_no}";
        $logger->log($activity);

        echo json_encode([
            'id' => $newId,
            'name' => $refByName
        ]);
    } else {
        throw new Exception("Insert failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
