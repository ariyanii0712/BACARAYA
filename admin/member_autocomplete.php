<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json');

// Ensure only authenticated admin can query
if (!isset($_SESSION['admin_id'])) {
    echo json_encode([]);
    exit;
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($q)) {
    echo json_encode([]);
    exit;
}

$like_q = "%" . $q . "%";

$stmt = $conn->prepare("
    SELECT id, student_id, nama 
    FROM members 
    WHERE student_id LIKE ? OR nama LIKE ? 
    ORDER BY nama ASC 
    LIMIT 10
");
$stmt->bind_param("ss", $like_q, $like_q);
$stmt->execute();
$result = $stmt->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = [
        'id' => $row['id'],
        'student_id' => $row['student_id'],
        'nama' => $row['nama']
    ];
}

echo json_encode($suggestions);
exit;
?>
