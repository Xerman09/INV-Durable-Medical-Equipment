<?php
session_start();
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    require_once '../db_connect.php';
    require_once '../../classes/Logger.php';
    include_once '../function.php';

    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    if (empty($_POST['barcode'])) {
        throw new Exception('Barcode is required.');
    }

    // Get username and acc_no
    $username = getUsername('../../signin.php');
    $acc_no   = acc_no('../../signin.php');
    $barcode  = $conn->real_escape_string($_POST['barcode']);

    // Prepare logger
    $logger = new Logger($conn, $username);

    // Begin transaction
    $conn->begin_transaction();

    // Delete from barcodes
    if ($acc_no == 1) {
        // No acc_no restriction
        $stmt1 = $conn->prepare("DELETE FROM barcodes WHERE barcode = ?");
        $stmt1->bind_param("s", $barcode);
    } else {
        // Restrict by acc_no
        $stmt1 = $conn->prepare("DELETE FROM barcodes WHERE barcode = ? AND acc_no = ?");
        $stmt1->bind_param("si", $barcode, $acc_no);
    }
    $stmt1->execute();
    $deletedBarcodes = $stmt1->affected_rows;

    // Delete related items
    $stmt2 = $conn->prepare("DELETE FROM items WHERE barcode = ?");
    $stmt2->bind_param("s", $barcode);
    $stmt2->execute();
    $deletedItems = $stmt2->affected_rows;

    // Commit
    $conn->commit();

    // Log activity
    $activity = "Deleted delivery with barcode {$barcode} (barcodes: {$deletedBarcodes}, items: {$deletedItems}).";
    $logger->log($activity);

    $response['success'] = true;
    $response['message'] = $activity;

} catch (Exception $e) {
    if (isset($conn) && $conn->connect_error === null) {
        $conn->rollback();
    }
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
