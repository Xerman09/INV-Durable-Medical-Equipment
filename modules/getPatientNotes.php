<?php
require_once 'db_connect.php';  

$conn = getDatabaseConnection();
if ($conn->connect_error) {
    http_response_code(500);
    die("Connection failed.");
}

// Get parameters
$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 10;

if ($patient_id <= 0) {
    http_response_code(400);
    die("Invalid patient ID.");
}

// Get total number of notes
$totalStmt = $conn->prepare("SELECT COUNT(*) as total FROM patients_note WHERE patient_id = ?");
$totalStmt->bind_param("i", $patient_id);
$totalStmt->execute();
$totalResult = $totalStmt->get_result();
$totalRow = $totalResult->fetch_assoc();
$totalNotes = $totalRow['total'];
$totalStmt->close();

// Pagination math
$offset = ($page - 1) * $limit;

// Fetch paginated notes
$stmt = $conn->prepare("SELECT id, patient_id, created, created_by, notes 
                        FROM patients_note 
                        WHERE patient_id = ? 
                        ORDER BY created DESC 
                        LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $patient_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$notes = [];
while ($row = $result->fetch_assoc()) {
    $notes[] = $row;
}

header('Content-Type: application/json');
echo json_encode([
    'notes' => $notes,
    'page' => $page,
    'limit' => $limit,
    'total' => $totalNotes,
    'totalPages' => ceil($totalNotes / $limit)
]);

$stmt->close();
$conn->close();
?>
