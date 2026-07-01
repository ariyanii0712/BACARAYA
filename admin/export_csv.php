<?php
require 'auth.php';
require_once '../config/database.php';

$type = $_GET['type'] ?? '';

if (empty($type)) {
    die("Parameter type tidak valid.");
}

$filename = "laporan_" . $type . "_" . date('Ymd_His') . ".csv";

// Clean output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers for download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Create file pointer connected to output stream
$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($type === 'loans') {
    // Header
    fputcsv($output, ['Nama Anggota', 'Judul Buku', 'Tanggal Peminjaman', 'Batas Pengembalian', 'Sisa Hari']);
    
    // Fetch data
    $result = $conn->query("
        SELECT
            borrowings.*,
            books.judul,
            members.nama
        FROM borrowings
        INNER JOIN books ON books.id=borrowings.book_id
        INNER JOIN members ON members.id=borrowings.member_id
        WHERE borrowings.status='borrowed'
        ORDER BY due_date ASC
    ");
    
    while ($row = $result->fetch_assoc()) {
        $remaining = floor((strtotime($row['due_date']) - time()) / 86400);
        fputcsv($output, [
            $row['nama'],
            $row['judul'],
            $row['borrow_date'],
            $row['due_date'],
            $remaining . " Hari"
        ]);
    }

} elseif ($type === 'overdue') {
    // Header
    fputcsv($output, ['Nama Anggota', 'Judul Buku', 'Batas Pengembalian', 'Terlambat (Hari)', 'Denda (Rupiah)']);
    
    // Fetch data
    $result = $conn->query("
        SELECT
            members.nama,
            books.judul,
            borrowings.due_date,
            DATEDIFF(CURDATE(), borrowings.due_date) overdue_days
        FROM borrowings
        INNER JOIN members ON members.id=borrowings.member_id
        INNER JOIN books ON books.id=borrowings.book_id
        WHERE borrowings.status='borrowed' AND borrowings.due_date < CURDATE()
        ORDER BY overdue_days DESC
    ");
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['nama'],
            $row['judul'],
            $row['due_date'],
            $row['overdue_days'],
            "Rp. " . ($row['overdue_days'] * 2000)
        ]);
    }

} elseif ($type === 'visitors') {
    // Header
    fputcsv($output, ['NIM Pengunjung', 'Nama Pengunjung', 'Keperluan', 'Waktu Kunjungan']);
    
    $search = $_GET['search'] ?? '';
    $keperluan = $_GET['keperluan'] ?? '';
    
    $where_clauses = [];
    if (!empty($search)) {
        $search_safe = $conn->real_escape_string($search);
        $where_clauses[] = "(nim LIKE '%$search_safe%' OR nama LIKE '%$search_safe%')";
    }
    if (!empty($keperluan)) {
        $keperluan_safe = $conn->real_escape_string($keperluan);
        if ($keperluan_safe === 'meminjam') {
            $where_clauses[] = "(keperluan = 'meminjam' OR keperluan = 'mengembalikan')";
        } else {
            $where_clauses[] = "keperluan = '$keperluan_safe'";
        }
    }
    
    $where_sql = "";
    if (count($where_clauses) > 0) {
        $where_sql = "WHERE " . implode(" AND ", $where_clauses);
    }
    
    // Fetch data
    $result = $conn->query("SELECT * FROM visitor_logs $where_sql ORDER BY timestamp DESC");
    
    while ($row = $result->fetch_assoc()) {
        $keperluan_label = 'Lainnya';
        if ($row['keperluan'] === 'membaca') {
            $keperluan_label = 'Membaca Buku';
        } elseif ($row['keperluan'] === 'meminjam' || $row['keperluan'] === 'mengembalikan') {
            $keperluan_label = 'Meminjam / Mengembalikan Buku';
        } elseif ($row['keperluan'] === 'menonton') {
            $keperluan_label = 'Menonton Film';
        }
        fputcsv($output, [
            $row['nim'],
            $row['nama'],
            $keperluan_label,
            $row['timestamp']
        ]);
    }
}

fclose($output);
exit;
