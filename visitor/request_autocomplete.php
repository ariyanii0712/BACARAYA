<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['member_id'])) {
    echo json_encode([]);
    exit;
}

$field = isset($_GET['field']) ? $_GET['field'] : '';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($q) || !in_array($field, ['judul', 'penulis'])) {
    echo json_encode([]);
    exit;
}

$like_q = "%" . $q . "%";

if ($field === 'judul') {
    // Group by title to avoid listing exact duplicates, but select details to assist autofill
    $stmt = $conn->prepare("
        SELECT judul, penulis, format, isbn 
        FROM collection_requests 
        WHERE judul LIKE ? 
        GROUP BY judul 
        ORDER BY judul ASC 
        LIMIT 10
    ");
    $stmt->bind_param("s", $like_q);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $suggestions = [];
    while ($row = $result->fetch_assoc()) {
        $suggestions[] = [
            'judul' => $row['judul'],
            'penulis' => $row['penulis'],
            'format' => $row['format'],
            'isbn' => $row['isbn']
        ];
    }
    echo json_encode($suggestions);
    exit;
} elseif ($field === 'penulis') {
    $stmt = $conn->prepare("
        SELECT DISTINCT penulis 
        FROM collection_requests 
        WHERE penulis LIKE ? 
        ORDER BY penulis ASC 
        LIMIT 10
    ");
    $stmt->bind_param("s", $like_q);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $suggestions = [];
    while ($row = $result->fetch_assoc()) {
        $suggestions[] = [
            'penulis' => $row['penulis']
        ];
    }
    echo json_encode($suggestions);
    exit;
}
?>
