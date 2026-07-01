<?php
session_start();
require '../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    die("Invalid Book ID");
}

// Fetch the book's EPUB file path
$book = $conn->query("SELECT epub_file FROM books WHERE id = $id AND media_type = 'ebook' LIMIT 1")->fetch_assoc();

if (!$book || empty($book['epub_file'])) {
    http_response_code(404);
    die("E-Book not found or has no file associated.");
}

// Check authorization: admin, member with active borrow status, or preview mode
$authorized = false;

if (isset($_GET['preview']) && (int)$_GET['preview'] === 1) {
    $authorized = true;
} elseif (isset($_SESSION['admin_id'])) {
    $authorized = true;
} elseif (isset($_SESSION['member_id'])) {
    $member_id = (int)$_SESSION['member_id'];
    $stmt = $conn->prepare("SELECT id FROM borrowings WHERE member_id = ? AND book_id = ? AND status = 'borrowed' LIMIT 1");
    $stmt->bind_param("ii", $member_id, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $authorized = true;
    }
}

if (!$authorized) {
    http_response_code(403);
    die("Akses ditolak. Anda harus meminjam buku ini terlebih dahulu untuk membacanya.");
}

$filePath = "../" . $book['epub_file'];

if (!file_exists($filePath)) {
    http_response_code(404);
    die("File e-book tidak ditemukan di server.");
}

// Disable caching for security
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Stream the EPUB file
header("Content-Type: application/epub+zip");
header("Content-Length: " . filesize($filePath));
header("Content-Disposition: inline; filename=\"" . basename($filePath) . "\"");

readfile($filePath);
exit;
