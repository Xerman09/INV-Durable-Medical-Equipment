<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/UserManager.php';

try {
    // Ensure user is logged in and business info is available
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['error' => 'Unauthorized: Business account not found']);
        exit;
    }

    $accNo = $_SESSION['business_info']['acc_no'];
    $userManager = new UserManager();

    // Handle POST actions (Add User, Update Status, etc.)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['action'])) {
            echo json_encode(['error' => 'Action not specified']);
            exit;
        }

        switch ($input['action']) {
            case 'create':
                // Validate required fields
                if (
                    empty($input['username']) ||
                    empty($input['email']) ||
                    empty($input['password']) ||
                    empty($input['confirm_password']) ||
                    empty($input['last_name']) ||
                    empty($input['first_name']) ||
                    !isset($input['role'])
                ) {
                    echo json_encode(['error' => 'Missing required fields']);
                    exit;
                }

                // Check password match
                if ($input['password'] !== $input['confirm_password']) {
                    echo json_encode(['error' => 'Password and Confirm Password do not match']);
                    exit;
                }

                // Prepare data
                $data = [
                    'account' => $accNo,
                    'username' => trim($input['username']),
                    'email' => trim($input['email']),
                    'password' => $input['password'],
                    'last_name' => $input['last_name'],
                    'first_name' => $input['first_name'],
                    'middle_name' => $input['middle_name'],
                    'role' => intval($input['role'])
                ];

                // Attempt to create user
                try {
                    $userManager->createUser($data);
                    echo json_encode(['success' => true, 'message' => 'User added successfully']);
                } catch (Exception $e) {
                    echo json_encode(['error' => 'Failed to add user: ' . $e->getMessage()]);
                }
                exit;

            case 'status':
                // Validate fields
                if (!isset($input['user_id'], $input['status'])) {
                    echo json_encode(['error' => 'Missing user_id or status']);
                    exit;
                }

                try {
                    $userManager->updateUserStatus($input['user_id'], $input['status']);
                    echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
                } catch (Exception $e) {
                    echo json_encode(['error' => $e->getMessage()]);
                }
                exit;

            case 'update':
                // Validate required fields
                if (empty($input['user_id']) || empty($input['username']) || empty($input['email'])) {
                    echo json_encode(['error' => 'Missing required fields']);
                    exit;
                }

                $data = [
                    'user_id' => intval($input['user_id']),
                    'username' => trim($input['username']),
                    'email' => trim($input['email']),
                    'password' => $input['password'] ?? '',
                    'last_name' => trim($input['last_name'] ?? ''),
                    'first_name' => trim($input['first_name'] ?? ''),
                    'middle_name' => trim($input['middle_name'] ?? ''),
                    'role' => intval($input['role'])
                ];

                try {
                    $userManager->updateUser($data);
                    echo json_encode(['success' => true, 'message' => 'User updated successfully']);
                } catch (Exception $e) {
                    echo json_encode(['error' => 'Failed to update user: ' . $e->getMessage()]);
                }
                exit;


            default:
                echo json_encode(['error' => 'Invalid action']);
                exit;
        }
    }

    // Handle GET requests
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        $users = $userManager->getUsersByBusiness($accNo);

        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
        exit;
    }

    // Pagination support
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;

    $result = $userManager->getUsersPaginated($accNo, $limit, $offset);

    echo json_encode([
        'success' => true,
        'users' => $result['users'],
        'total' => $result['total'],
        'totalPages' => $result['totalPages']
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
