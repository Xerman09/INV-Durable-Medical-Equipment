<?php
require_once '../modules/db_connect.php'; // Ensure this defines getDatabaseConnection()

class SQLManager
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
     * Fetch a specific value from a table based on a condition
     *
     * @param string $table   Table name
     * @param string $coln    Column name for the WHERE condition
     * @param mixed  $val     Value to match
     * @param string $specVal Specific column to return
     * @return mixed|null
     */
    public function fetchSpecificValue(string $table, string $coln, mixed $val, string $specVal): mixed
    {
        // Sanitize table and column names
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower($table));
        $coln = preg_replace('/[^a-zA-Z0-9_]/', '', $coln);
        $specVal = preg_replace('/[^a-zA-Z0-9_]/', '', $specVal);

        $sql = "SELECT `$specVal` FROM `$table` WHERE `$coln` = ? LIMIT 1";

        if ($stmt = $this->conn->prepare($sql)) {
            $type = is_int($val) ? 'i' : (is_float($val) ? 'd' : 's');
            $stmt->bind_param($type, $val);

            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();

            $stmt->close();

            return $data[$specVal] ?? null;
        } else {
            $this->handleError("SQL Preparation failed: " . $this->conn->error);
            return null;
        }
    }

    /**
     * Fetch rows from a table with one or more WHERE conditions
     *
     * @param string $table     Table name
     * @param array  $conditions Associative array of column => value
     * @return array            Array of rows (empty array if none found)
     */
    public function fetchRows(string $table, array $conditions): array
    {
        // Sanitize table name
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower($table));

        // Build WHERE clause dynamically
        $whereClauses = [];
        $types = '';
        $values = [];

        foreach ($conditions as $column => $value) {
            // Sanitize column name
            $col = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
            $whereClauses[] = "`$col` = ?";
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            $values[] = $value;
        }

        $whereSQL = implode(' AND ', $whereClauses);
        $sql = "SELECT * FROM `$table` WHERE $whereSQL";

        if ($stmt = $this->conn->prepare($sql)) {
            // Bind params dynamically
            $stmt->bind_param($types, ...$values);

            $stmt->execute();
            $result = $stmt->get_result();
            $rows = $result->fetch_all(MYSQLI_ASSOC);

            $stmt->close();
            return $rows;
        } else {
            $this->handleError("SQL Preparation failed: " . $this->conn->error);
            return [];
        }
    }

    /**
     * Error handler
     *
     * @param string $message
     */
    private function handleError(string $message)
    {
        error_log($message);
    }
}
