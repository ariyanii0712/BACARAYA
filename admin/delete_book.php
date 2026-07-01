<?php

require 'auth.php';

require '../config/database.php';

$id = (int)$_GET['id'];

// Get file paths to delete from disk
$book = $conn->query("SELECT cover_image, epub_file FROM books WHERE id=$id")->fetch_assoc();
if ($book) {
    if (!empty($book['cover_image']) && file_exists('../' . $book['cover_image'])) {
        unlink('../' . $book['cover_image']);
    }
    if (!empty($book['epub_file']) && file_exists('../' . $book['epub_file'])) {
        unlink('../' . $book['epub_file']);
    }
}

$conn->query("
DELETE FROM books
WHERE id=$id
");

header("Location: books.php");
exit;