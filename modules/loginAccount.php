<?php
session_start();
$parent = '../'; // adjust if you use $parent for includes
require_once $parent . 'modules/function.php';

// Connect to your database
require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    $_SESSION['login_error'] = "Database connection failed.";
    header("Location: signin.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim($_POST['account']);
    $username = trim($_POST['username']);
    $password = $_POST['psword'];

    // Fetch user by account and username
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE account = ? AND username = ?");
    $stmt->bind_param("ss", $account, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Verify password
        if (password_verify($password, $user['password'])) {
            $_SESSION['inv_user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            if (isset($_POST['remember_me'])) {
                // Generate a secure random token
                $token = bin2hex(random_bytes(32));
                setcookie('remember_me', $token, time() + (86400 * 30), "/"); // 30 days

                // Store the token in the database
                $update = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $update->bind_param("si", $token, $user['id']);
                $update->execute();
                $update->close();
            } else {
                // If not checked, clear any previous token and cookie
                setcookie('remember_me', '', time() - 3600, "/");
                $update = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
                $update->bind_param("i", $user['id']);
                $update->execute();
                $update->close();
            }

            $stmt->close();
            $conn->close();
            header("Location: ../dashboard.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Invalid password.";
        }
    } else {
        $_SESSION['login_error'] = "Account or username not found.";
    }
    $stmt->close();
    $conn->close();
    header("Location: signin.php");
    exit();
} else {
    header("Location: signin.php");
    exit();
}