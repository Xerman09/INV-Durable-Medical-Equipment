<?php
require_once __DIR__ . '/../modules/db_connect.php';

class AuthManager {
    private $conn;

    public function __construct() {
        session_start();
        $this->conn = getDatabaseConnection();
        if ($this->conn->connect_error) {
            throw new Exception("Database connection failed.");
        }
    }

    public function login($account, $username, $password, $rememberMe = false) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE account = ? AND username = ? LIMIT 1");
        $stmt->bind_param("ss", $account, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (!password_verify($password, $user['password'])) {
                throw new Exception("Invalid password.");
            }

            // ✅ Store info in session
            $_SESSION['inv_user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['status']   = $user['status'];
            $_SESSION['account']  = $user['account'];

            // ✅ Remember Me Token
            if ($rememberMe) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_me', $token, time() + (86400 * 30), "/");

                $update = $this->conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $update->bind_param("si", $token, $user['id']);
                $update->execute();
                $update->close();
            } else {
                setcookie('remember_me', '', time() - 3600, "/");

                $clear = $this->conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
                $clear->bind_param("i", $user['id']);
                $clear->execute();
                $clear->close();
            }

            // ✅ Update last login
            $updateLogin = $this->conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateLogin->bind_param("i", $user['id']);
            $updateLogin->execute();
            $updateLogin->close();

            $stmt->close();
            return true;
        } else {
            throw new Exception("Account or username not found.");
        }
    }
}
