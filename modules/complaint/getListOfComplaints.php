<?php
session_start();
header('Content-Type: application/json');
require_once '../db_connect.php';

$conn = getDatabaseConnection();

try {
    // Check session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['status' => 'error', 'message' => 'Account number not found in session.']);
        exit;
    }

    $acc_no = $_SESSION['business_info']['acc_no'];

    // Query swo records
    $stmt = $conn->prepare("SELECT * 
                            FROM `complaint` 
                            WHERE `acc_no` = ? 
                            ORDER BY `barcode` DESC");
    $stmt->bind_param('s', $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $swoList = [];

    while ($row = $result->fetch_assoc()) {
        $patientName = '';

        // Get patient info if available
        if (!empty($row['patient_id'])) {
            $pstmt = $conn->prepare("SELECT `last_name`, `first_name`, `middle_name`, `route` 
                                     FROM `patient_information` 
                                     WHERE `id` = ?");
            $pstmt->bind_param('s', $row['patient_id']);
            $pstmt->execute();
            $presult = $pstmt->get_result();

            if ($pinfo = $presult->fetch_assoc()) {
                $patientName = trim($pinfo['last_name'] . ', ' . $pinfo['first_name'] . ' ' . $pinfo['middle_name']);

                // Get route info
                if (!empty($pinfo['route'])) {
                    $rstmt = $conn->prepare("SELECT * FROM `route` WHERE `id` = ?");
                    $rstmt->bind_param('i', $pinfo['route']);
                    $rstmt->execute();
                    $rresult = $rstmt->get_result();

                    if ($rinfo = $rresult->fetch_assoc()) {
                        $row['r1'] = $rinfo['r1'];
                        $row['r2'] = $rinfo['r2'];
                    }

                    $rstmt->close();
                }
            }

            $pstmt->close();
        }

        if($row['status'] == ''){
            $row['status'] = 'PENDING';
        }
        $row['patient_name'] = $patientName;
    
        $swoList[] = $row;
    }

    $stmt->close();
    $conn->close();

    echo json_encode(['status' => 'success', 'data' => $swoList]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
