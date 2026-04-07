<?php

function getDatabaseConnection() {
    //$conn = new mysqli("localhost", "u815148223_Dm3System", "123@Dm3system", "u815148223_Dm3System");
    $conn = new mysqli("localhost", "root", "", "dm3");
    
    //$conn = new mysqli("localhost", "u815148223_dm3_test", "123@Testdm3", "u815148223_dm3_test");
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

?>




