<?php
session_start();
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../classes/BusinessManager.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method.");
    }

    if (!isset($_POST['acc_no'])) {
        throw new Exception("Missing account number.");
    }

    $accNo = intval($_POST['acc_no']);

    // Valid form fields and mapping to DB
    $fields = [
        'bus_name', 'street_add', 'city', 'state', 'zip',
        'phone', 'fax', 'email'
    ];

    $updateData = [];
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            $updateData[$field] = trim($_POST[$field]);
        }
    }

    $manager = new BusinessManager();
    $manager->updateBusinessInfo($accNo, $_POST, $_FILES);
    $manager->close();

    // ✅ Update session data for text fields
    foreach ($updateData as $key => $value) {
        if ($key === 'bus_name') {
            $_SESSION['business_info']['name'] = $value;
        } else {
            $_SESSION['business_info'][$key] = $value;
        }
    }



    $_SESSION['update_success'] = "Business information updated successfully.";
    header("Location: ../file_management/business.php");
    exit;

} catch (Exception $e) {
    $_SESSION['update_error'] = $e->getMessage();
    header("Location: ../file_management/business.php");
    exit;
}
