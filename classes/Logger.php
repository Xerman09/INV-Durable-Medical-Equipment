<?php
class Logger {
    private $conn;
    private $username;

    public function __construct($conn, $username) {
        $this->conn = $conn;
        $this->username = $username;
    }

    public function log($activity) {
        $date = date("Y-m-d");
        $time = date("H:i:s");
        $stmt = $this->conn->prepare("INSERT INTO log_activity (username, activity, date, time) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $this->username, $activity, $date, $time);
        $stmt->execute();
        $stmt->close();
    }
}
