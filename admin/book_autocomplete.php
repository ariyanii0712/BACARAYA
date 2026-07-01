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
$media_type = isset($_GET['media_type']) ? trim($_GET['media_type']) : '';

if (empty($q)) {
    echo json_encode([]);
    exit;
}

$like_q = "%" . $q . "%";

$query = "
    SELECT id, judul, pengarang, nomor_panggil, media_type 
    FROM books 
    WHERE (judul LIKE ? OR pengarang LIKE ? OR nomor_panggil LIKE ?)
";

if (!empty($media_type)) {
    $query .= " AND media_type = ? ";
}

$query .= " ORDER BY judul ASC LIMIT 10 ";

$stmt = $conn->prepare($query);

if (!empty($media_type)) {
    $stmt->bind_param("ssss", $like_q, $like_q, $like_q, $media_type);
} else {
    $stmt->bind_param("sss", $like_q, $like_q, $like_q);
}

$stmt->execute();
$result = $stmt->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $format_label = 'Fisik';
    if ($row['media_type'] === 'ebook') {
        $format_label = 'E-Book';
    } elseif ($row['media_type'] === 'audiovisual') {
        $format_label = 'Audiovisual';
    } elseif ($row['media_type'] === 'audiobook') {
        $format_label = 'Audiobook';
    }

    $suggestions[] = [
        'id' => $row['id'],
        'judul' => $row['judul'],
        'pengarang' => $row['pengarang'],
        'nomor_panggil' => $row['nomor_panggil'],
        'media_type' => $row['media_type'],
        'format_label' => $format_label
    ];
}

echo json_encode($suggestions);
exit;
?>
