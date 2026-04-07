<?php
require_once __DIR__ . '/../modules/db_connect.php';

class UserManager
{
    private $conn;

    public function __construct()
    {
        $this->conn = getDatabaseConnection();
        if ($this->conn->connect_error) {
            throw new Exception("Database connection failed");
        }
    }

    /**
     * Fetch all users for the logged-in business (based on acc_no in session)
     */
    public function getUsersByBusiness($accNo)
    {
        if($accNo === '1'){
            $stmt = $this->conn->prepare("SELECT id, account, username, email, last_name, first_name, middle_name, status, created_at, last_login, role FROM users");
            if (!$stmt) {
                throw new Exception("Failed to prepare statement");
            }
            $stmt->execute();
            $result = $stmt->get_result();
    
            $userList = [];
            while ($row = $result->fetch_assoc()) {
                $userList[] = $row;
            }
        }else{
            $stmt = $this->conn->prepare("SELECT id, account, username, email, last_name, first_name, middle_name, status, created_at, last_login, role FROM users WHERE account = ?");
            if (!$stmt) {
                throw new Exception("Failed to prepare statement");
            }
    
            $stmt->bind_param("i", $accNo);
            $stmt->execute();
            $result = $stmt->get_result();
    
            $userList = [];
            while ($row = $result->fetch_assoc()) {
                $userList[] = $row;
            }
        }


        $stmt->close();
        return $userList;
    }

    /**
     * Fetch paginated users for the business
     */
    public function getUsersPaginated($accNo, $limit, $offset)
    {
        // Count total users
        $countStmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users WHERE account = ?");
        $countStmt->bind_param("i", $accNo);
        $countStmt->execute();
        $countResult = $countStmt->get_result();
        $total = $countResult->fetch_assoc()['total'];
        $countStmt->close();

        // Fetch paginated users
        $stmt = $this->conn->prepare("SELECT id, username, email, status, created_at, last_login, role, last_name, first_name, middle_name FROM users WHERE account = ? ORDER BY username DESC LIMIT ? OFFSET ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare statement");
        }

        $stmt->bind_param("iii", $accNo, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        $stmt->close();

        return [
            "users" => $users,
            "total" => $total,
            "totalPages" => ceil($total / $limit),
        ];
    }

    public function createUser($data)
    {
        $roleMap = [
            0 => 'Admin',
            1 => 'Manager',
            2 => 'User'
        ];
        // Prepare SQL for inserting a new user
        $stmt = $this->conn->prepare("INSERT INTO users (account, username, email, last_name, first_name, middle_name, password, created_at, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$stmt) {
            throw new Exception("Failed to prepare insert statement: " . $this->conn->error);
        }

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $account = $data['account'];
        $username = $data['username'];
        $last_name = $data['last_name'];
        $first_name = $data['first_name'];
        $middle_name = $data['middle_name'];
        $email = $data['email'];
        $role = isset($roleMap[$data['role']]) ? $roleMap[$data['role']] : 'User'; // Default to User if invalid
        $status = 'active'; // Default status
        $created_at = date('Y-m-d H:i:s'); // Generate in PHP

        $stmt->bind_param("isssssssss", $account, $username, $email, $last_name, $first_name, $middle_name, $hashedPassword, $created_at, $role, $status);
        $success = $stmt->execute();
        $stmt->close();

        if (!$success) {
            throw new Exception("Failed to create user: " . $this->conn->error);
        }

        return true;
    }

    public function updateUserStatus($userId, $newStatus)
    {
        // Allowed status values
        $allowedStatuses = ['active', 'inactive'];
        if (!in_array($newStatus, $allowedStatuses)) {
            throw new Exception("Invalid status value.");
        }

        $stmt = $this->conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement: " . $this->conn->error);
        }

        $stmt->bind_param("si", $newStatus, $userId);
        $success = $stmt->execute();
        $stmt->close();

        if (!$success) {
            throw new Exception("Failed to update user status.");
        }

        return true;
    }

    public function updateUser($data)
    {
        // Role mapping
        $roleMap = [
            0 => 'Admin',
            1 => 'Manager',
            2 => 'User'
        ];
        $role = isset($roleMap[$data['role']]) ? $roleMap[$data['role']] : 'User';

        // If password is provided, update it
        if (!empty($data['password'])) {
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("
                UPDATE users 
                SET username = ?, email = ?, password = ?, last_name = ?, first_name = ?, middle_name = ?, role = ? 
                WHERE id = ?
            ");
            if (!$stmt) {
                throw new Exception("Failed to prepare update statement: " . $this->conn->error);
            }
            $stmt->bind_param(
                "sssssssi",
                $data['username'],
                $data['email'],
                $hashedPassword,
                $data['last_name'],
                $data['first_name'],
                $data['middle_name'],
                $role,
                $data['user_id']
            );
        } else {
            // Without password update
            $stmt = $this->conn->prepare("
                UPDATE users 
                SET username = ?, email = ?, last_name = ?, first_name = ?, middle_name = ?, role = ? 
                WHERE id = ?
            ");
            if (!$stmt) {
                throw new Exception("Failed to prepare update statement: " . $this->conn->error);
            }
            $stmt->bind_param(
                "ssssssi",
                $data['username'],
                $data['email'],
                $data['last_name'],
                $data['first_name'],
                $data['middle_name'],
                $role,
                $data['user_id']
            );
        }

        $success = $stmt->execute();
        $stmt->close();

        if (!$success) {
            throw new Exception("Failed to update user: " . $this->conn->error);
        }

        return true;
    }

    public function close()
    {
        $this->conn->close();
    }
}
