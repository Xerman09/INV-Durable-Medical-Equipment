<?php
session_start();
$parent = '../';
require_once $parent . 'modules/function.php';
require_once $parent . 'modules/db_connect.php';

class LoginManager
{
    private $conn;

    public function __construct()
    {
        $this->conn = getDatabaseConnection();
        if ($this->conn->connect_error) {
            $_SESSION['login_error'] = "Database connection failed.";
            $this->redirectToLogin();
        }
    }

    private function updateLastLogin($userId)
    {
        $lastLogin = date('Y-m-d H:i:s'); // Current timestamp
        $stmt = $this->conn->prepare("UPDATE users SET last_login = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement: " . $this->conn->error);
        }
        $stmt->bind_param("si", $lastLogin, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function handleLoginRequest()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToLogin();
        }

        $account  = trim($_POST['account'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['psword'] ?? '';

        // Fetch user and business info
        $stmt = $this->conn->prepare("
            SELECT 
                u.id, u.username, u.password, u.account, u.role,
                b.acc_no, b.name AS business_name, b.street_add, b.city, b.state, b.zip,
                b.phone, b.email, b.fax, b.created_by, b.status AS business_status, u.status, b.image, b.markup, b.theme
            FROM users u
            INNER JOIN business_information b ON u.account = b.acc_no
            WHERE u.account = ? AND u.username = ?
        ");

        $stmt->bind_param("ss", $account, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Password check
            if (!password_verify($password, $user['password'])) {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }

            // Check business status
            if ($user['business_status'] === 'inactive') {
                $_SESSION['status'] = 'pending';
                $this->redirectToLogin();
            }

            // Checking user status
            if ($user['status'] === 'inactive') {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }

            if ($user['role'] === 'Manager') {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }
            if ($user['role'] === 'Rider') {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }
            if ($user['role'] === 'User') {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }

            if ($user['role'] === 'user') {
                $_SESSION['login_error'] = "Invalid User.";
                $this->redirectToLogin();
            }
            // Successful login
            $_SESSION['inv_user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            unset($_SESSION['status']);

            // Save business information in session
            $_SESSION['business_info'] = [
                'acc_no'     => $user['acc_no'],
                'name'       => $user['business_name'],
                'image'      => $user['image'],
                'street_add' => $user['street_add'],
                'city'       => $user['city'],
                'state'      => $user['state'],
                'zip'        => $user['zip'],
                'phone'      => $user['phone'],
                'email'      => $user['email'],
                'fax'        => $user['fax'],
                'created_by' => $user['created_by'],
                'status'     => $user['business_status'],
                'markup'     => $user['markup'] ?? 0, // Default to 0 if not set
                'theme'      => $user['theme'] ?? null ?: 'blue',
            ];

            // ✅ Update last login timestamp
            $this->updateLastLogin($user['id']);

            $this->handleRememberMe($user['id']);
            $this->conn->close();

            header("Location: ../dashboard.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Account or username not found.";
            $this->redirectToLogin();
        }
    }

    private function handleRememberMe($userId)
    {
        if (isset($_POST['remember_me'])) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_me', $token, time() + (86400 * 30), "/");

            $update = $this->conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $update->bind_param("si", $token, $userId);
            $update->execute();
            $update->close();
        } else {
            setcookie('remember_me', '', time() - 3600, "/");
            $update = $this->conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $update->bind_param("i", $userId);
            $update->execute();
            $update->close();
        }
    }

    private function redirectToLogin()
    {
        $this->conn->close();
        header("Location: ../signin.php");
        exit();
    }
}
