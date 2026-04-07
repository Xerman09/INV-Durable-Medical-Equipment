<?php
require_once '../classes/AccountManager.php';

$manager = new AccountManager();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Pass both $_POST and $_FILES to the method
        $manager->submitAccountRequest($_POST, $_FILES);
        
        // Redirect on success
        header("Location: https://dm3system.com");
        exit;
    }
} catch (Exception $e) {
    // Display error message
    $_SESSION['signup_error'] = $e->getMessage();
        header("Location: ../signup.php?");

}
