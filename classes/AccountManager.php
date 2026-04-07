<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/Logger.php';

class AccountManager
{
    private $conn;
    private $username;

    public function __construct()
    {
        session_start();
        $this->conn = getDatabaseConnection();
        $this->username = $_SESSION['username'] ?? 'guest';
    }

    public function submitAccountRequest($post, $files)
    {
        $username = trim($post['username']);
        $password = trim($post['psword']);
        $confirmPassword = trim($post['confirm_psword']);
        $last_name = trim($post['last-name']);
        $first_name = trim($post['first-name']);
        $middle_name = trim($post['middle-name']);
        $email = trim($post['user-email']);
        $email_bus = trim($post['email'] ?? '');

        if ($password !== $confirmPassword) {
            throw new Exception("Passwords do not match.");
        }

        $created_at = date("Y-m-d H:i:s");
        $role = "admin";
        $restriction = null;
        $last_login = null;
        $remember_token = null;
        $business_status = "inactive";
        $status = 1;

        // Handle Image Upload
        $imageFileName = null;
        // Handle Image Upload (Required)
        if (isset($files['image']) && $files['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../images/uploaded/business_image/';

            if (!is_dir($uploadDir)) {
                throw new Exception("Upload directory does not exist: " . $uploadDir);
            }
            if (!is_writable($uploadDir)) {
                throw new Exception("Upload directory is not writable: " . $uploadDir);
            }


            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            $fileType = mime_content_type($files['image']['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception("Invalid image type. Only JPG and PNG are allowed.");
            }

            $ext = pathinfo($files['image']['name'], PATHINFO_EXTENSION);
            $imageFileName = uniqid('biz_', true) . '.' . strtolower($ext);

            if (!move_uploaded_file($files['image']['tmp_name'], $uploadDir . $imageFileName)) {
                throw new Exception("Failed to upload image.");
            }
        } else {
            throw new Exception("Please upload a business image.");
        }

        // Step 1: Insert business_information with image filename
        $stmtBusiness = $this->conn->prepare("
            INSERT INTO business_information (name, street_add, city, state, zip, phone, fax, email, status, created_at, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmtBusiness) {
            throw new Exception("Business statement error: " . $this->conn->error);
        }

        $stmtBusiness->bind_param(
            "sssssssssss",
            $post['bus_name'],
            $post['street_add'],
            $post['city'],
            $post['state'],
            $post['zip'],
            $post['phone'],
            $post['fax'],
            $email_bus,
            $business_status,
            $created_at,
            $imageFileName
        );

        if (!$stmtBusiness->execute()) {
            throw new Exception("Business insert failed: " . $stmtBusiness->error);
        }

        $account = $this->conn->insert_id;
        $stmtBusiness->close();

        // Step 2: Check for duplicate account+username
        $checkStmt = $this->conn->prepare("SELECT id FROM users WHERE account = ? AND username = ?");
        $checkStmt->bind_param("is", $account, $username);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            $checkStmt->close();
            throw new Exception("An account with the same username already exists.");
        }

        $checkStmt->close();

        // Step 3: Insert user
        $stmtUser = $this->conn->prepare("
            INSERT INTO users (account, username, password, email, last_name, first_name, middle_name, created_at, role, restriction, last_login, remember_token, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmtUser) {
            throw new Exception("User statement error: " . $this->conn->error);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmtUser->bind_param(
            "isssssssssssi",
            $account,
            $username,
            $hashedPassword,
            $email,
            $last_name,
            $first_name,
            $middle_name,
            $created_at,
            $role,
            $restriction,
            $last_login,
            $remember_token,
            $status
        );

        if (!$stmtUser->execute()) {
            throw new Exception("User insert failed: " . $stmtUser->error);
        }

        $user_id = $this->conn->insert_id;
        $stmtUser->close();

        // Step 4: Update created_by in business_information
        $updateBusiness = $this->conn->prepare("
            UPDATE business_information SET created_by = ? WHERE acc_no = ?
        ");
        $updateBusiness->bind_param("ii", $user_id, $account);
        $updateBusiness->execute();
        $updateBusiness->close();

        // Step 5: Save success info in session
        $_SESSION['account_request_success'] = true;
        $_SESSION['account_info'] = [
            'account' => $account,
            'username' => $username,
            'bus_name' => $post['bus_name'],
            'image' => $imageFileName
        ];

        // Step 6: Log request
        $logger = new Logger($this->conn, $this->username);
        $logger->log("New account requested: $username");

        // Step 7: Redirect back to signup page
        header("Location: ../signup.php");
        exit;
    }
}
