<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';

$conn = getDatabaseConnection();

try {
    // Check session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['status' => 'error', 'message' => 'Account number not found in session.']);
        exit;
    }

    $acc_no = $_SESSION['business_info']['acc_no'];

    // Query barcodes
    $stmt = $conn->prepare("SELECT * 
                            FROM `barcodes` 
                            WHERE `acc_no` = ? 
                            AND `status` = 'PENDING'
                            ORDER BY `barcode` DESC");
    $stmt->bind_param('s', $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $deliveries = [];

    while ($row = $result->fetch_assoc()) {
        $patientName = '';

        // Get patient info
        if (!empty($row['patient_acc'])) {
            $pstmt = $conn->prepare("SELECT `last_name`, `first_name`, `middle_name`, `route`, `address`, `city`, `state`, `zip` FROM `patient_information` WHERE `id` = ?");
            $pstmt->bind_param('s', $row['patient_acc']);
            $pstmt->execute();
            $presult = $pstmt->get_result();
            if ($pinfo = $presult->fetch_assoc()) {
                $patientName = trim($pinfo['last_name'] . ', ' . $pinfo['first_name'] . ' ' . $pinfo['middle_name']);
                if ($pinfo['route']) {
                    $rstmt = $conn->prepare("SELECT * FROM `route` WHERE `id` = ?");
                    $rstmt->bind_param('i', $pinfo['route']);
                    $rstmt->execute();
                    $rresult = $rstmt->get_result();
                    if ($rinfo = $rresult->fetch_assoc()) {
                        $row['r1'] = $rinfo['r1'];
                        $row['r2'] = $rinfo['r2'];
                    }
                }
                $row['address'] = $pinfo['address'];
                $row['city'] = $pinfo['city'];
                $row['state'] = $pinfo['state'];
                $row['zip'] = $pinfo['zip'];
            }
            $pstmt->close();
        }


        $row['patient_name'] = $patientName;
        $deliveries[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode(['status' => 'success', 'data' => $deliveries]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>