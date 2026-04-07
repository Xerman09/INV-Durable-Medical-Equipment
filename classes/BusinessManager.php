<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/Logger.php';

class BusinessManager {
    private $conn;

    public function __construct() {
        $this->conn = getDatabaseConnection();
        if ($this->conn->connect_error) {
            throw new Exception("Database connection failed");
        }
    }

    public function getNumberOfBusinesses() {
        try {
            // SQL query to count the total number of businesses excluding acc_no = 1
            $sql = "SELECT COUNT(*) as total FROM business_information WHERE acc_no != 1";
            $result = $this->conn->query($sql);
    
            if (!$result) {
                throw new Exception("Failed to execute query for counting businesses.");
            }
    
            // Fetch the count from the result
            $row = $result->fetch_assoc();
            return $row['total'];  // Return the total count
    
        } catch (Exception $e) {
            // Handle any exceptions and return a custom error message
            echo "Error: " . $e->getMessage();
            return 0;  // Optionally return 0 in case of an error, or handle the error as needed
        }
    }
    
    // Get all businesses (non-paginated)
    public function getAllBusinesses() {
        $sql = "SELECT * FROM business_information WHERE acc_no != 1";
        $result = $this->conn->query($sql);
    
        if (!$result) {
            throw new Exception("Failed to fetch business information");
        }
    
        $businessList = [];
        while ($row = $result->fetch_assoc()) {
            $creator = $this->getCreatorUsername($row['acc_no'], $row['created_by']);
            $row['created_by_username'] = $creator;
            $businessList[] = $row;
        }
    
        return $businessList;
    }
    
    // Get businesses with pagination
    public function getBusinessesPaginated($limit, $offset) {
        $countResult = $this->conn->query("SELECT COUNT(*) as total FROM business_information");
        if (!$countResult) {
            throw new Exception("Failed to count business records");
        }

        $total = $countResult->fetch_assoc()['total'];

        $stmt = $this->conn->prepare("SELECT * FROM business_information ORDER BY name ASC LIMIT ? OFFSET ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare statement");
        }

        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();

        $businessList = [];
        while ($row = $result->fetch_assoc()) {
            $creator = $this->getCreatorUsername($row['acc_no'], $row['created_by']);
            $row['created_by_username'] = $creator;
            $businessList[] = $row;
        }

        $stmt->close();

        return [
            "businesses" => $businessList,
            "total" => $total,
            "totalPages" => ceil($total / $limit),
        ];
    }

    // Fetch only the username of the creator
    private function getCreatorUsername($account, $creatorId) {
        if (!$account || !$creatorId) return null;

        $stmt = $this->conn->prepare("SELECT username FROM users WHERE account = ? AND id = ?");
        if (!$stmt) return null;

        $stmt->bind_param("si", $account, $creatorId);
        $stmt->execute();
        $result = $stmt->get_result();

        $user = $result->fetch_assoc();
        $stmt->close();

        return $user['username'] ?? null;
    }

    // Update the business status
    public function updateBusinessStatus($accNo, $newStatus) {
        $allowedStatuses = ['active', 'inactive', 'pending'];
        if (!in_array($newStatus, $allowedStatuses)) {
            throw new Exception("Invalid status value.");
        }

        $stmt = $this->conn->prepare("UPDATE business_information SET status = ? WHERE acc_no = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement.");
        }

        $stmt->bind_param("si", $newStatus, $accNo);
        $success = $stmt->execute();
        $stmt->close();

        if (!$success) {
            throw new Exception("Failed to update business status.");
        }

        return true;
    }

    // Update multiple fields of business_information based on acc_no
    public function updateBusinessInfo($accNo, $data, $files) {
        $fieldMap = [
            'bus_name'    => 'name',
            'street_add'  => 'street_add',
            'city'        => 'city',
            'state'       => 'state',
            'zip'         => 'zip',
            'phone'       => 'phone',
            'fax'         => 'fax',
            'email'       => 'email'
        ];
    
        $setParts = [];
        $values = [];
        $types = "";
    
        foreach ($fieldMap as $formField => $dbField) {
            if (isset($data[$formField])) {
                $setParts[] = "$dbField = ?";
                $values[] = trim($data[$formField]);
                $types .= "s";
            }
        }
    
        // ✅ Handle image upload (optional update)
        $imageFileName = null;
        if (isset($files['image']) && $files['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../images/uploaded/business_image/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
    
            if (!is_writable($uploadDir)) {
                throw new Exception("Upload directory is not writable: " . $uploadDir);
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
    
            // Add image column to update
            $setParts[] = "image = ?";
            $values[] = $imageFileName;
            $types .= "s";
            $_SESSION['business_info']['image'] = $imageFileName;
        }
    
        if (empty($setParts)) {
            throw new Exception("No valid fields provided for update.");
        }
    
        $sql = "UPDATE business_information SET " . implode(", ", $setParts) . " WHERE acc_no = ?";
        $types .= "i";
        $values[] = $accNo;
    
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement: " . $this->conn->error);
        }
    
        $stmt->bind_param($types, ...$values);
        $success = $stmt->execute();
        $stmt->close();
    
        if (!$success) {
            throw new Exception("Failed to update business information.");
        }
    
        return true;
    }
    
    

    public function close() {
        $this->conn->close();
    }
}

