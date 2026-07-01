<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "library";

$conn = new mysqli(
    $host,
    $user,
    $pass,
    $db
);

if($conn->connect_error){
    die("Connection failed");
}

// Automatic Return for Expired digital books (eBooks & Audiobooks)
$expired_ebooks = $conn->query("
    SELECT borrowings.id, borrowings.book_id 
    FROM borrowings 
    INNER JOIN books ON books.id = borrowings.book_id 
    WHERE (books.media_type = 'ebook' OR books.media_type = 'audiobook') 
      AND borrowings.status = 'borrowed' 
      AND borrowings.due_date <= NOW()
");

if ($expired_ebooks && $expired_ebooks->num_rows > 0) {
    while ($loan = $expired_ebooks->fetch_assoc()) {
        $loan_id = (int)$loan['id'];
        $book_id = (int)$loan['book_id'];
        
        // 1. Mark as returned
        $conn->query("UPDATE borrowings SET status = 'returned', return_date = NOW() WHERE id = $loan_id");
        
        // 2. Increment stock available
        $conn->query("UPDATE books SET stock_available = LEAST(stock_total, stock_available + 1) WHERE id = $book_id");
    }
}