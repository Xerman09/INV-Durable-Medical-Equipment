<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/Logger.php';

class DoctorManager {
    private $conn;
    private $username;

    public function __construct() {
        session_start();
        $this->conn = getDatabaseConnection();
        $this->username = $_SESSION['username'] ?? 'unknown';
    }

    public function getAllDoctors() {
        $stmt = $this->conn->prepare("SELECT * FROM doctors ORDER BY last_name ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        $doctors = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $doctors;
    }

    public function getDoctorsPaginated($limit, $offset) {
        $count = $this->conn->query("SELECT COUNT(*) as total FROM doctors")->fetch_assoc()['total'];
        $stmt = $this->conn->prepare("SELECT * FROM doctors ORDER BY last_name ASC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $doctors = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return [
            "doctors" => $doctors,
            "total" => $count,
            "totalPages" => ceil($count / $limit),
        ];
    }

    public function addDoctor($data) {
        $stmt = $this->conn->prepare("INSERT INTO doctors (last_name, first_name, middle_name, npi, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $data['last-name'], $data['first-name'], $data['middle-name'], $data['npi'], $status);
        $status = isset($data['status']) ? 'inactive' : 'active';
        $stmt->execute();
        $stmt->close();

        $logger = new Logger($this->conn, $this->username);
        $logger->log("Added doctor: {$data['last-name']}, {$data['first-name']}");
    }

    public function editDoctor($data) {
        $stmt = $this->conn->prepare("UPDATE doctors SET last_name=?, first_name=?, middle_name=?, npi=?, status=? WHERE id=?");
        $status = isset($data['status']) ? 'inactive' : 'active';
        $stmt->bind_param("sssssi", $data['last-name'], $data['first-name'], $data['middle-name'], $data['npi'], $status, $data['id']);
        $stmt->execute();
        $stmt->close();

        $logger = new Logger($this->conn, $this->username);
        $logger->log("Updated doctor ID: {$data['id']}");
    }

    public function deleteDoctor($id) {
        $stmt = $this->conn->prepare("DELETE FROM doctors WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $logger = new Logger($this->conn, $this->username);
        $logger->log("Deleted doctor ID: $id");
    }
}
