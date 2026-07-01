<?php

require 'auth.php';

require '../config/database.php';

$loan_id = (int)$_GET['id'];

$loan = $conn->query("
SELECT *
FROM borrowings
WHERE id = $loan_id
")->fetch_assoc();

if(!$loan)
{
    header("Location: loans.php?error=notfound");
    exit;
}

if($loan['status'] == 'returned')
{
    header("Location: loans.php?error=alreadyreturned");
    exit;
}

$conn->begin_transaction();

try
{
    $book = $conn->query("SELECT media_type FROM books WHERE id = {$loan['book_id']}")->fetch_assoc();
    $is_digital = ($book && ($book['media_type'] === 'ebook' || $book['media_type'] === 'audiobook'));

    $conn->query("
        UPDATE borrowings
        SET
            return_date = NOW(),
            status = 'returned'
        WHERE id = $loan_id
    ");

    if ($is_digital) {
        // No queue handover, simply increment stock available
        $conn->query("
            UPDATE books
            SET stock_available = LEAST(stock_total, stock_available + 1)
            WHERE id = {$loan['book_id']}
        ");
    } else {
        // Physical book, standard increment
        $conn->query("
            UPDATE books
            SET stock_available = stock_available + 1
            WHERE id = {$loan['book_id']}
        ");

        // Sync order status to 'sudah dikembalikan'
        $conn->query("
            UPDATE book_orders
            SET status = 'sudah dikembalikan'
            WHERE member_id = {$loan['member_id']}
            AND book_id = {$loan['book_id']}
            AND status != 'sudah dikembalikan'
        ");
    }

    $conn->commit();

    header("Location: loans.php?success=returned");
    exit;
}
catch(Exception $e)
{
    $conn->rollback();

    header("Location: loans.php?error=failed");
    exit;
}