<?php
session_start();
$parent = '../';
require_once $parent . 'modules/function.php';
require_once 'db_connect.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $account = trim($_POST['account']);
    $username = trim($_POST['username']);
    $password = $_POST['psword'];
    $confirm_password = $_POST['confirm_psword'];

    // 1. Check if passwords match
    if ($password !== $confirm_password) {
        $_SESSION['signup_error'] = "Passwords do not match";
        header("Location: ../signup.php");
        exit();
    }

    // 2. (Optional) Validate username/account here

    // 3. Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 4. Store user in the database


    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        $_SESSION['signup_error'] = "Database connection failed";
        header("Location: ../signup.php");
        exit();
    }

    // Check if username or account already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR account = ?");
    $stmt->bind_param("ss", $username, $account);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        $conn->close();
        $_SESSION['signup_error'] = "Account or Username already exists";
        header("Location: ../signup.php");
        exit();
    }
    $stmt->close();

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (account, username, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $account, $username, $hashed_password);
    if ($stmt->execute()) {
        // Set session and redirect to dashboard
        $_SESSION['inv_user_id'] = $stmt->insert_id;
        $_SESSION['username'] = $username;
        $stmt->close();
        $conn->close();
        header("Location: ../dashboard.php");
        exit();
    } else {
        $stmt->close();
        $conn->close();
        $_SESSION['signup_error'] = "Failed to create account";
        header("Location: ../signup.php");
        exit();
    }
} else {
    header("Location: ../signup.php");
    exit();
}