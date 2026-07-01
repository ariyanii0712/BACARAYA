<?php
require 'auth.php';
require '../config/database.php';

$id = (int)$_GET['id'];

// Check active borrowings
$check = $conn->query("SELECT COUNT(*) total FROM borrowings WHERE member_id = $id AND status = 'borrowed'")->fetch_assoc();

if ($check['total'] > 0) {
    // Cannot delete, redirect with warning
    header("Location: member_detail.php?id=" . $id . "&error=has_active_loans");
    exit;
} else {
    // Delete borrowing history first to avoid constraint issues, then delete member
    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM borrowings WHERE member_id = $id");
        $conn->query("DELETE FROM members WHERE id = $id");
        $conn->commit();
        header("Location: members.php?success=deleted");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: member_detail.php?id=" . $id . "&error=delete_failed");
        exit;
    }
}
