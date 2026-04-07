<?php
require_once '../modules/db_connect.php'; // Adjust path if needed

class PatientManager
{
    private $conn;

    public function __construct()
    {
        $this->conn = getDatabaseConnection();
        if ($this->conn->connect_error) {
            throw new Exception('Database connection failed: ' . $this->conn->connect_error);
        }
    }

    /**
     * Get patient information by ID.
     *
     * @param int $id Patient ID
     * @return array|null Patient information or null if not found
     */
    public function getPatientInformation(int $id): ?array
    {
        $sql = "SELECT * FROM `patient_information` WHERE id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $this->conn->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $patient = $result->fetch_assoc();

        $stmt->close();

        return $patient ?: null;
    }

    /**
     * Get patient full name in the format:
     * LastName, FirstName MiddleName
     *
     * @param array $patientInfo Patient info array from getPatientInformation()
     * @return string Full name
     */
    public function getPatientName(array $patientInfo): string
    {
        $last = $patientInfo['last_name'] ?? '';
        $first = $patientInfo['first_name'] ?? '';
        $middle = $patientInfo['middle_name'] ?? '';

        // Handle missing middle name gracefully
        $fullName = trim("$last, $first $middle");

        return $fullName;
    }
}
