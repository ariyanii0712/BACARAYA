<?php
require_once '../config/database.php';

$nim = $_GET['nim'] ?? '';
$response = ['status' => 'not_found', 'name' => ''];

if (!empty($nim)) {
    $stmt = $conn->prepare("SELECT nama FROM members WHERE student_id = ? LIMIT 1");
    $stmt->bind_param("s", $nim);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result) {
        $response['status'] = 'success';
        $response['name'] = $result['nama'];
    }
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
