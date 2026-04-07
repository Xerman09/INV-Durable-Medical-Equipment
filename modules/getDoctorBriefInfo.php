<?php
session_start();
header('Content-Type: application/json');

require_once 'db_connect.php';

try {
    $conn = getDatabaseConnection();

    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // Ensure business account exists in session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        throw new Exception('Unauthorized: Business account not found');
    }

    $acc_no = intval($_SESSION['business_info']['acc_no']);

    // Base query
    $sql = "SELECT 
                id, 
                last_name, 
                first_name, 
                middle_name, 
                street_address, 
                npi 
            FROM doctors";

    // Add filter if acc_no != 1
    $params = [];
    $paramTypes = "";
    if ($acc_no !== 1) {
        $sql .= " WHERE acc_no = ?";
        $params[] = $acc_no;
        $paramTypes = "i";
    }

    $sql .= " ORDER BY last_name ASC";

    // Prepare and execute
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement');
    }

    if (!empty($params)) {
        $stmt->bind_param($paramTypes, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $doctors = [];
    while ($row = $result->fetch_assoc()) {
        $doctors[] = [
            'id' => $row['id'],
            'last_name' => $row['last_name'],
            'first_name' => $row['first_name'],
            'middle_name' => $row['middle_name'],
            'street_address' => $row['street_address'],
            'npi' => $row['npi']
        ];
    }

    echo json_encode($doctors);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
