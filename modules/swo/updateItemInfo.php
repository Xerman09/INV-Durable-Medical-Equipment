<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../db_connect.php';
include_once '../function.php';
require_once '../../classes/Logger.php';

// Validate required fields
if (!isset($_POST['id'], $_POST['lot'], $_POST['serial_number'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$id = intval($_POST['id']);
$lot = trim($_POST['lot']);
$serialNumber = trim($_POST['serial_number']);
$expDate = isset($_POST['exp_date']) && $_POST['exp_date'] !== '' ? $_POST['exp_date'] : NULL;

try {
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    // Get the current item for comparison
    $stmtOld = $conn->prepare("SELECT lot, exp_date, serial_number, barcode, code FROM swo_items WHERE id = ?");
    $stmtOld->bind_param("i", $id);
    $stmtOld->execute();
    $result = $stmtOld->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Item not found");
    }

    $old = $result->fetch_assoc();
    $stmtOld->close();

    // Prepare update statement
    $sql = "UPDATE `swo_items` SET `lot`=?, `exp_date`=?, `serial_number`=? WHERE `id`=?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sssi", $lot, $expDate, $serialNumber, $id);

    if ($stmt->execute()) {
        // Log activity
        $username = getUsername('../../signin.php');
        $logger = new Logger($conn, $username);

        $changes = [];
        if ($old['lot'] !== $lot) {
            $changes[] = "Lot: '{$old['lot']}' → '{$lot}'";
        }
        if ($old['exp_date'] !== $expDate) {
            $changes[] = "Exp Date: '{$old['exp_date']}' → '{$expDate}'";
        }
        if ($old['serial_number'] !== $serialNumber) {
            $changes[] = "Serial Number: '{$old['serial_number']}' → '{$serialNumber}'";
        }

        $changeSummary = implode("; ", $changes);
        $activity = "Updated SWO Item [Barcode: {$old['barcode']}, Code: {$old['code']}]. Changes: {$changeSummary}";
        $logger->log($activity);

        echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
