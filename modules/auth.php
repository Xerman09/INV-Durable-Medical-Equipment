<?php
require_once 'db_connect.php';  // adjust path if needed

function require_login()
{
    // Start session only if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    global $parent;
    $link = $parent . "signin.php";

    // --- 1. Session Timeout Check ---
    $timeout_duration = 28800; // 8hrs

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        // Auto-logout if idle time exceeds timeout
        session_unset();
        session_destroy();
        header("Location: $link?timeout=true");
        exit();
    }

    // Update last activity timestamp
    $_SESSION['last_activity'] = time();

    // --- 2. Regular login or "Remember Me" check ---
    if (!isset($_SESSION['inv_user_id'])) {
        // Check for remember me cookie
        if (isset($_COOKIE['remember_me'])) {
            $token = $_COOKIE['remember_me'];
            $conn = getDatabaseConnection();
            if (!$conn->connect_error) {
                $stmt = $conn->prepare("SELECT id, username, role, status, account FROM users WHERE remember_token = ?");
                $stmt->bind_param("s", $token);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($user = $result->fetch_assoc()) {
                    // Log the user in via cookie
                    $_SESSION['inv_user_id']  = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role']     = $user['role'];
                    $_SESSION['status']   = $user['status'];
                    $_SESSION['account']  = $user['account'];
                    $_SESSION['last_activity'] = time(); // Start activity timer
                } else {
                    header("Location: $link");
                    exit();
                }
                $stmt->close();
                $conn->close();
            } else {
                header("Location: $link");
                exit();
            }
        } else {
            header("Location: $link");
            exit();
        }
    }
}
