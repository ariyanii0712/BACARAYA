<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require_once '../config/database.php';
require_once '../config/library_config.php';

// Handle loan extension
if (isset($_POST['extend_loan'])) {
    $loan_id = (int)$_POST['loan_id'];
    if (isset($_SESSION['member_id'])) {
        $session_member_id = (int)$_SESSION['member_id'];
        
        // Fetch the loan record to verify
        $loan_rec = $conn->query("
            SELECT * FROM borrowings
            WHERE id = $loan_id AND member_id = $session_member_id AND status = 'borrowed'
            LIMIT 1
        ")->fetch_assoc();
        
        if ($loan_rec) {
            $book_id = (int)$loan_rec['book_id'];
            
            // Check if there are any queue/antrean for this book
            $queue_check = $conn->query("
                SELECT COUNT(*) as queue_count FROM borrowings 
                WHERE book_id = $book_id AND status = 'queued'
            ")->fetch_assoc();
            
            if ($queue_check['queue_count'] > 0) {
                header("Location: loan_status.php?tab=pinjam&error=extend_queued");
                exit;
            } else {
                // Extend the due date by DEFAULT_BORROW_DAYS
                $days_to_add = defined('DEFAULT_BORROW_DAYS') ? DEFAULT_BORROW_DAYS : 5;
                $conn->query("
                    UPDATE borrowings
                    SET due_date = DATE_ADD(due_date, INTERVAL $days_to_add DAY)
                    WHERE id = $loan_id
                ");
                header("Location: loan_status.php?tab=pinjam&success=extended");
                exit;
            }
        }
    }
}

// Handle queue cancellation
if (isset($_POST['cancel_queue'])) {
    $queue_rec_id = (int)$_POST['queue_record_id'];
    if (isset($_SESSION['member_id'])) {
        $session_member_id = (int)$_SESSION['member_id'];
        $conn->query("
            DELETE FROM borrowings 
            WHERE id = $queue_rec_id AND member_id = $session_member_id AND status = 'queued'
        ");
        header("Location: loan_status.php?tab=antrean&success=cancelled");
        exit;
    }
}

// Handle queue claiming / manual borrow
if (isset($_POST['claim_queue'])) {
    $queue_rec_id = (int)$_POST['queue_record_id'];
    if (isset($_SESSION['member_id'])) {
        $session_member_id = (int)$_SESSION['member_id'];
        
        // Fetch the queue record to verify
        $q_rec = $conn->query("
            SELECT borrowings.*, books.stock_available, books.media_type
            FROM borrowings
            INNER JOIN books ON books.id = borrowings.book_id
            WHERE borrowings.id = $queue_rec_id AND borrowings.member_id = $session_member_id AND borrowings.status = 'queued'
            LIMIT 1
        ")->fetch_assoc();
        
        if ($q_rec) {
            $book_id = (int)$q_rec['book_id'];
            
            // Double check member active borrow limit
            $borrowCount = $conn->query("SELECT COUNT(*) total FROM borrowings WHERE member_id = $session_member_id AND status = 'borrowed'")->fetch_assoc();
            
            if ($borrowCount['total'] >= MAX_BORROW_LIMIT) {
                header("Location: loan_status.php?tab=antrean&error=limit_exceeded");
                exit;
            }
            
            // Calculate queue position to verify eligibility
            $pos_query = $conn->query("
                SELECT COUNT(*) + 1 AS pos 
                FROM borrowings 
                WHERE book_id = $book_id 
                  AND status = 'queued' 
                  AND id < $queue_rec_id
            ")->fetch_assoc();
            $queue_pos = (int)$pos_query['pos'];
            
            if ($q_rec['stock_available'] > 0 && $queue_pos <= $q_rec['stock_available']) {
                // Update borrowing record to borrowed
                $conn->query("
                    UPDATE borrowings
                    SET status = 'borrowed', borrow_date = NOW(), due_date = DATE_ADD(NOW(), INTERVAL 5 DAY)
                    WHERE id = $queue_rec_id
                ");
                
                // Decrement stock
                $conn->query("
                    UPDATE books 
                    SET stock_available = stock_available - 1 
                    WHERE id = $book_id
                ");
                
                header("Location: loan_status.php?tab=pinjam&success=claimed");
                exit;
            } else {
                header("Location: loan_status.php?tab=antrean&error=not_available");
                exit;
            }
        }
    }
}

if (isset($_SESSION['member_nim'])) {
    $nim = $_SESSION['member_nim'];
} else {
    $nim = trim($_GET['nim'] ?? '');
}
$member = null;
$loans = [];
$queued_loans = [];
$returned_loans = [];
$book_orders = [];
$error_message = '';
$has_overdue = false;
$total_fines = 0;

$active_tab = $_GET['tab'] ?? 'pesanan';
if (!in_array($active_tab, ['pesanan', 'pinjam', 'kembali', 'antrean'])) {
    $active_tab = 'pesanan';
}

if (!empty($nim)) {
    $stmt = $conn->prepare("SELECT * FROM members WHERE student_id = ? LIMIT 1");
    $stmt->bind_param("s", $nim);
    $stmt->execute();
    $member = $stmt->get_result()->fetch_assoc();
    
    if ($member) {
        $member_id = $member['id'];
        $loans_result = $conn->query("
            SELECT 
                borrowings.*, 
                books.judul, 
                books.cover_image, 
                books.nomor_panggil,
                books.media_type,
                DATEDIFF(CURDATE(), borrowings.due_date) as overdue_days
            FROM borrowings
            INNER JOIN books ON books.id = borrowings.book_id
            WHERE borrowings.member_id = $member_id AND borrowings.status = 'borrowed'
            ORDER BY borrowings.due_date ASC
        ");
        
        while ($row = $loans_result->fetch_assoc()) {
            if ($row['overdue_days'] > 0) {
                $row['fine_amount'] = $row['overdue_days'] * FINE_PER_DAY;
                $has_overdue = true;
                $total_fines += $row['fine_amount'];
            } else {
                $row['fine_amount'] = 0;
            }
            $loans[] = $row;
        }
        
        // Query queued loans
        $queued_result = $conn->query("
            SELECT 
                borrowings.id AS queue_record_id,
                borrowings.book_id,
                books.judul,
                books.cover_image,
                books.nomor_panggil,
                books.media_type,
                books.stock_available,
                books.stock_total
            FROM borrowings
            INNER JOIN books ON books.id = borrowings.book_id
            WHERE borrowings.member_id = $member_id AND borrowings.status = 'queued'
            ORDER BY borrowings.id ASC
        ");
        
        if ($queued_result) {
            while ($row = $queued_result->fetch_assoc()) {
                $book_id = $row['book_id'];
                $queue_record_id = $row['queue_record_id'];
                
                // Calculate position in queue
                $pos_query = $conn->query("
                    SELECT COUNT(*) + 1 AS pos 
                    FROM borrowings 
                    WHERE book_id = $book_id 
                      AND status = 'queued' 
                      AND id < $queue_record_id
                ")->fetch_assoc();
                $row['queue_pos'] = (int)$pos_query['pos'];
                
                $queued_loans[] = $row;
            }
        }

        // Query physical book orders
        $orders_result = $conn->query("
            SELECT 
                book_orders.*,
                books.judul,
                books.cover_image,
                books.nomor_panggil
            FROM book_orders
            INNER JOIN books ON books.id = book_orders.book_id
            WHERE book_orders.member_id = $member_id
            ORDER BY book_orders.created_at DESC
        ");
        if ($orders_result) {
            while ($row = $orders_result->fetch_assoc()) {
                $book_orders[] = $row;
            }
        }

        // Query returned borrowings (both ebook and physical)
        $returned_result = $conn->query("
            SELECT 
                borrowings.*, 
                books.judul, 
                books.cover_image, 
                books.nomor_panggil,
                books.media_type
            FROM borrowings
            INNER JOIN books ON books.id = borrowings.book_id
            WHERE borrowings.member_id = $member_id AND borrowings.status = 'returned'
            ORDER BY borrowings.return_date DESC
        ");
        if ($returned_result) {
            while ($row = $returned_result->fetch_assoc()) {
                $returned_loans[] = $row;
            }
        }
    } else {
        $error_message = "NIM tidak ditemukan. Silakan cek kembali atau hubungi petugas perpustakaan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivitas Anggota - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body>

<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<div class="main" style="flex-direction: column; align-items: center; width: 100%; max-width: 1200px; margin: 0 auto; padding: 2rem 1rem;">
    
    <?php if (!$member): ?>
        <!-- Card Pencarian jika Profil/Member Belum Terverifikasi -->
        <div class="visitor-card" style="max-width: 600px; width: 100%; margin-bottom: 2rem; padding: 2.5rem 2rem; border-radius: var(--radius-lg);">
            <h1 style="text-align: center; margin-bottom: 0.5rem;"><i class="fa-solid fa-clock-rotate-left" style="color: var(--vu-blue); margin-right: 10px;"></i>Aktivitas Pengunjung</h1>
            <p style="text-align: center; color: var(--color-text-light); margin-bottom: 2rem;">Masukkan NIM Anda untuk melihat riwayat aktivitas, daftar pesanan, peminjaman aktif, dan informasi denda.</p>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <form method="get" style="display: flex; gap: 0.75rem; margin-bottom: 1rem;">
                <input type="text" name="nim" placeholder="Masukkan NIM Anda (contoh: 220101001)" value="<?= htmlspecialchars($nim) ?>" required autocomplete="off" style="flex: 1; height: 48px; border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 0 1.25rem;">
                <button type="submit" class="btn" style="height: 48px;"><i class="fa-solid fa-search"></i> Periksa</button>
            </form>
            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem;">
                Atau <a href="login.php" style="color: var(--vu-blue); font-weight: bold; text-decoration: underline;">Login Anggota</a> untuk langsung memeriksa otomatis.
            </div>
        </div>
    <?php else: ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] === 'cancelled'): ?>
            <div class="alert alert-success" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-circle-check"></i> Antrean koleksi berhasil dibatalkan.
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] === 'claimed'): ?>
            <div class="alert alert-success" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-circle-check"></i> Koleksi berhasil dipinjam! Anda sekarang dapat membacanya di tab 'Sedang Dipinjam'.
            </div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] === 'extended'): ?>
            <div class="alert alert-success" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-circle-check"></i> Masa peminjaman berhasil diperpanjang!
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'extend_queued'): ?>
            <div class="alert alert-danger" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> Gagal memperpanjang. Koleksi ini sedang diantre oleh pengunjung lain dan harus segera dikembalikan.
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'limit_exceeded'): ?>
            <div class="alert alert-danger" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> Gagal meminjam. Anda telah mencapai batas maksimal peminjaman (<?= MAX_BORROW_LIMIT ?> buku).
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'not_available'): ?>
            <div class="alert alert-danger" style="width: 100%; margin-bottom: 1.5rem;">
                <i class="fa-solid fa-triangle-exclamation"></i> Gagal meminjam. Salinan koleksi belum tersedia atau posisi antrean Anda belum giliran.
            </div>
        <?php endif; ?>

        <!-- Layout Seperti Admin: Sidebar di kiri, Konten di kanan -->
        <div style="display: flex; gap: 2rem; width: 100%; align-items: flex-start; flex-wrap: wrap;">
            
            <!-- Sidebar (Opsi / Fitur di Sebelah Kiri) -->
            <div class="menu-wrapper" style="width: 260px; flex-shrink: 0; background-color: var(--color-card-bg); border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 1.5rem 1rem; display: flex; flex-direction: column; gap: 0.35rem; box-shadow: var(--shadow-sm); height: fit-content;">
                <div style="padding: 0.5rem 0.75rem 1.25rem 0.75rem; font-size: 0.85rem; font-weight: 700; color: var(--vu-navy-dark); text-transform: uppercase; border-bottom: 1px solid var(--color-border); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; font-family: var(--font-sans);">
                    <i class="fa-solid fa-clock-rotate-left" style="color: var(--color-accent); font-size: 1.1rem;"></i> Aktivitas Anda
                </div>
                <a class="navmenu <?= $active_tab === 'pesanan' ? 'active' : '' ?>" href="<?= "?tab=pesanan" . (!empty($nim) ? "&nim=" . urlencode($nim) : "") ?>" style="text-decoration: none;">
                    <i class="fa-solid fa-receipt"></i> Pesanan Koleksi
                </a>
                <a class="navmenu <?= $active_tab === 'pinjam' ? 'active' : '' ?>" href="<?= "?tab=pinjam" . (!empty($nim) ? "&nim=" . urlencode($nim) : "") ?>" style="text-decoration: none;">
                    <i class="fa-solid fa-book-reader"></i> Sedang Dipinjam
                </a>
                <a class="navmenu <?= $active_tab === 'antrean' ? 'active' : '' ?>" href="<?= "?tab=antrean" . (!empty($nim) ? "&nim=" . urlencode($nim) : "") ?>" style="text-decoration: none;">
                    <i class="fa-solid fa-users"></i> Antrean Koleksi
                </a>
                <a class="navmenu <?= $active_tab === 'kembali' ? 'active' : '' ?>" href="<?= "?tab=kembali" . (!empty($nim) ? "&nim=" . urlencode($nim) : "") ?>" style="text-decoration: none;">
                    <i class="fa-solid fa-rotate-left"></i> Telah Dikembalikan
                </a>
            </div>

            <!-- Tampilan Konten di Sebelah Kanan -->
            <div style="flex: 1; min-width: 320px; display: flex; flex-direction: column; gap: 1.5rem;">
                
                <!-- Profil Singkat Anggota (Shown only if not logged in; for logged-in members, it is in the subnav dropdown) -->
                <?php if (!isset($_SESSION['member_id'])): ?>
                    <div class="visitor-card" style="margin-bottom: 0; padding: 1.5rem; width: 100%; max-width: none; border-radius: var(--radius-lg);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h2 style="border: none; padding: 0; margin: 0; font-size: 1.1rem; color: var(--vu-navy-dark); font-weight: 700;"><i class="fa-solid fa-user-tie" style="color: var(--color-accent); margin-right: 8px;"></i> Profil Anggota</h2>
                            <a href="loan_status.php" style="color: var(--vu-blue); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;"><i class="fa-solid fa-arrow-left"></i> Ganti NIM</a>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; background-color: var(--color-primary-bg); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                            <div>
                                <span style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; font-weight: bold;">Nama Lengkap</span>
                                <div style="font-weight: 700; color: var(--color-text-dark); margin-top: 0.15rem; font-size: 0.95rem;"><?= htmlspecialchars($member['nama']) ?></div>
                            </div>
                            <div>
                                <span style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; font-weight: bold;">NIM</span>
                                <div style="font-weight: 700; color: var(--color-text-dark); margin-top: 0.15rem; font-size: 0.95rem;"><?= htmlspecialchars($member['student_id']) ?></div>
                            </div>
                            <div>
                                <span style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; font-weight: bold;">Email</span>
                                <div style="font-weight: 600; margin-top: 0.15rem; font-size: 0.9rem;"><?= htmlspecialchars($member['email'] ?: '-') ?></div>
                            </div>
                            <div>
                                <span style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; font-weight: bold;">Nomor HP</span>
                                <div style="font-weight: 600; margin-top: 0.15rem; font-size: 0.9rem;"><?= htmlspecialchars($member['phone'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Peringatan Keterlambatan -->
                <?php if ($has_overdue && $active_tab === 'pinjam'): ?>
                    <div class="alert alert-danger" style="margin-bottom: 0; width: 100%;">
                        <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.25rem;"></i>
                        <div>
                            <strong>Peringatan Terlambat!</strong> Anda memiliki keterlambatan pengembalian buku fisik. Denda akumulasi saat ini: <strong>Rp. <?= number_format($total_fines, 0, ',', '.') ?></strong>. Mohon segera mengembalikan buku ke perpustakaan.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Konten Menu Aktivitas Terpilih -->
                <div class="visitor-card" style="margin-bottom: 0; padding: 2rem; width: 100%; max-width: none; border-radius: var(--radius-lg);">
                    
                    <?php if ($active_tab === 'pesanan'): ?>
                        <!-- ================= TAB: PESANAN KOLEKSI ================= -->
                        <h2 style="border: none; padding: 0; margin-top: 0; font-size: 1.25rem; font-weight: bold; color: var(--vu-navy-dark); margin-bottom: 1.5rem;">
                            <i class="fa-solid fa-receipt" style="color: var(--color-accent); margin-right: 8px;"></i> Daftar Pesanan Koleksi Fisik
                        </h2>
                        
                        <?php if (count($book_orders) === 0): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-text-light); background-color: var(--color-primary-bg); border-radius: var(--radius-md); border: 1px dashed var(--color-border);">
                                <i class="fa-solid fa-receipt" style="font-size: 3rem; color: var(--color-border); margin-bottom: 1rem; display: block;"></i>
                                Anda tidak memiliki pesanan buku fisik saat ini.
                            </div>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Buku</th>
                                        <th>Tanggal Pesan</th>
                                        <th>Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($book_orders as $order): ?>
                                        <tr>
                                            <td>
                                                <div class="book-title-cell">
                                                    <?php if (!empty($order['cover_image'])): ?>
                                                        <img src="../<?= htmlspecialchars($order['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                                    <?php else: ?>
                                                        <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                                            <i class="fa-solid fa-book"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span style="font-weight: 600;"><?= htmlspecialchars($order['judul']) ?></span>
                                                        <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($order['nomor_panggil']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($order['created_at']))) ?></td>
                                            <td>
                                                <?php
                                                $badge_class = 'archived';
                                                $status_text = htmlspecialchars($order['status']);
                                                if ($order['status'] === 'belum diproses') {
                                                    $badge_class = 'archived';
                                                    $status_text = 'Belum Diproses';
                                                } elseif ($order['status'] === 'sedang diproses') {
                                                    $badge_class = 'maintenance';
                                                    $status_text = 'Sedang Diproses';
                                                } elseif ($order['status'] === 'sudah siap') {
                                                    $badge_class = 'available';
                                                    $status_text = 'Sudah Siap';
                                                } elseif ($order['status'] === 'sudah diambil') {
                                                    $badge_class = 'borrowed';
                                                    $status_text = 'Sudah Diambil';
                                                } elseif ($order['status'] === 'sudah dikembalikan') {
                                                    $badge_class = 'returned';
                                                    $status_text = 'Sudah Dikembalikan';
                                                }
                                                ?>
                                                <span class="status-badge <?= $badge_class ?>"><?= $status_text ?></span>
                                            </td>
                                            <td style="font-size: 0.85rem; color: var(--color-text-light);">
                                                <?php if ($order['status'] === 'belum diproses'): ?>
                                                    Menunggu persetujuan dan proses dari pustakawan.
                                                <?php elseif ($order['status'] === 'sedang diproses'): ?>
                                                    Pustakawan sedang mencari buku di rak.
                                                <?php elseif ($order['status'] === 'sudah siap'): ?>
                                                    <strong style="color: var(--color-success);"><i class="fa-solid fa-circle-check"></i> Buku siap diambil!</strong> Silakan datang ke meja sirkulasi perpustakaan.
                                                <?php elseif ($order['status'] === 'sudah diambil'): ?>
                                                    Buku telah diambil dan sedang Anda pinjam secara fisik.
                                                <?php elseif ($order['status'] === 'sudah dikembalikan'): ?>
                                                    Buku telah berhasil dikembalikan ke perpustakaan. Terima kasih!
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php elseif ($active_tab === 'pinjam'): ?>
                        <!-- ================= TAB: KOLEKSI SEDANG DIPINJAM ================= -->
                        <h2 style="border: none; padding: 0; margin-top: 0; font-size: 1.25rem; font-weight: bold; color: var(--vu-navy-dark); margin-bottom: 1.5rem;">
                            <i class="fa-solid fa-book-reader" style="color: var(--color-accent); margin-right: 8px;"></i> Buku Yang Sedang Anda Pinjam
                        </h2>
                        
                        <?php if (count($loans) === 0): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-text-light); background-color: var(--color-primary-bg); border-radius: var(--radius-md); border: 1px dashed var(--color-border); margin-bottom: 2rem;">
                                <i class="fa-solid fa-circle-check" style="font-size: 3rem; color: var(--color-success); margin-bottom: 1rem; display: block;"></i>
                                Anda tidak memiliki peminjaman buku aktif saat ini.
                            </div>
                        <?php else: ?>
                            <table style="margin-bottom: 2rem;">
                                <thead>
                                    <tr>
                                        <th>Buku</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Batas Kembali</th>
                                        <th>Status / Denda</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($loans as $loan): ?>
                                        <tr>
                                            <td>
                                                <div class="book-title-cell">
                                                    <?php if (!empty($loan['cover_image'])): ?>
                                                        <img src="../<?= htmlspecialchars($loan['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                                    <?php else: ?>
                                                        <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                                            <i class="fa-solid fa-book"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span style="font-weight: 600;"><?= htmlspecialchars($loan['judul']) ?></span>
                                                        <?php if ($loan['media_type'] === 'ebook'): ?>
                                                            <div style="margin-top: 0.35rem;">
                                                                <a href="read.php?id=<?= $loan['book_id'] ?>" class="vu-btn-blue" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                                                    <i class="fa-solid fa-book-open"></i> Baca E-Book
                                                                </a>
                                                            </div>
                                                        <?php elseif ($loan['media_type'] === 'audiobook'): ?>
                                                            <div style="margin-top: 0.35rem;">
                                                                <a href="listen.php?id=<?= $loan['book_id'] ?>" class="vu-btn-blue" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none; background-color: #f59e0b; border-color: #f59e0b; color: white;">
                                                                    <i class="fa-solid fa-headphones"></i> Dengar Audiobook
                                                                </a>
                                                            </div>
                                                        <?php else: ?>
                                                            <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($loan['nomor_panggil']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars(date('d-m-Y', strtotime($loan['borrow_date']))) ?></td>
                                            <td><?= htmlspecialchars(date('d-m-Y', strtotime($loan['due_date']))) ?></td>
                                            <td>
                                                <?php if ($loan['overdue_days'] > 0): ?>
                                                    <span class="status-badge lost" style="margin-bottom: 0.25rem;">
                                                        Terlambat <?= $loan['overdue_days'] ?> Hari
                                                    </span>
                                                    <div style="font-weight: bold; color: var(--color-danger); font-size: 0.85rem; padding-left: 0.5rem;">
                                                        Denda: Rp. <?= number_format($loan['fine_amount'], 0, ',', '.') ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="status-badge available" style="margin-bottom: 0.25rem;">
                                                        <?= abs($loan['overdue_days']) ?> Hari Lagi
                                                    </span>
                                                    <div style="font-weight: bold; color: var(--color-success); font-size: 0.85rem; padding-left: 0.5rem;">
                                                        Denda: Rp0
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form method="post" onsubmit="return confirm('Apakah Anda yakin ingin memperpanjang masa pinjam koleksi ini?');" style="margin:0;">
                                                    <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                                                    <button type="submit" name="extend_loan" class="btn btn-secondary" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; background-color: var(--color-primary-bg); color: var(--color-primary); border: 1px solid var(--color-border); cursor: pointer;">
                                                        <i class="fa-solid fa-clock-rotate-left"></i> Perpanjang
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php elseif ($active_tab === 'antrean'): ?>
                        <!-- ================= TAB: ANTREAN KOLEKSI ================= -->
                        <h2 style="border: none; padding: 0; margin-top: 0; font-size: 1.25rem; font-weight: bold; color: var(--vu-navy-dark); margin-bottom: 1.5rem;">
                            <i class="fa-solid fa-users" style="color: var(--color-accent); margin-right: 8px;"></i> Daftar Antrean Koleksi Anda
                        </h2>
                        
                        <?php if (count($queued_loans) === 0): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-text-light); background-color: var(--color-primary-bg); border-radius: var(--radius-md); border: 1px dashed var(--color-border);">
                                <i class="fa-solid fa-info-circle" style="font-size: 3rem; color: var(--vu-blue); margin-bottom: 1rem; display: block;"></i>
                                Anda tidak sedang mengantre untuk koleksi mana pun saat ini.
                            </div>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Koleksi</th>
                                        <th>Format</th>
                                        <th>Posisi Antrean</th>
                                        <th>Notifikasi / Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($queued_loans as $q_loan): ?>
                                        <?php 
                                        $is_eligible = $q_loan['stock_available'] > 0 && $q_loan['queue_pos'] <= $q_loan['stock_available'];
                                        $media_name = $q_loan['media_type'] === 'ebook' ? 'E-Book' : 'Audiobook';
                                        $badge_bg = $q_loan['media_type'] === 'ebook' ? 'var(--vu-blue)' : '#f59e0b';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="book-title-cell">
                                                    <?php if (!empty($q_loan['cover_image'])): ?>
                                                        <img src="../<?= htmlspecialchars($q_loan['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                                    <?php else: ?>
                                                        <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                                            <i class="fa-solid <?= $q_loan['media_type'] === 'ebook' ? 'fa-book' : 'fa-headphones' ?>"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span style="font-weight: 600;"><?= htmlspecialchars($q_loan['judul']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-badge available" style="font-size: 0.8rem; font-weight: bold; background-color: <?= $badge_bg ?>; color: white; border-radius: 4px; padding: 0.25rem 0.5rem;">
                                                    <?= $media_name ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong style="color: var(--color-accent); font-size: 1rem;">Posisi <?= $q_loan['queue_pos'] ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($is_eligible): ?>
                                                    <span style="color: var(--color-success); font-weight: 800; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                        <i class="fa-solid fa-circle-check"></i> Koleksi Tersedia untuk Dipinjam!
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--color-text-light); font-size: 0.85rem;">
                                                        Menunggu giliran (Stok tersedia: <?= $q_loan['stock_available'] ?>)
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                                    <a href="catalog.php?id=<?= $q_loan['book_id'] ?>" class="btn btn-secondary" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                                        <i class="fa-solid fa-info-circle"></i> Detail
                                                    </a>
                                                    <?php if ($q_loan['media_type'] === 'ebook'): ?>
                                                        <a href="read.php?id=<?= $q_loan['book_id'] ?>&preview=1" class="btn btn-secondary" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                                            <i class="fa-solid fa-eye"></i> Preview
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($is_eligible && isset($_SESSION['member_id'])): ?>
                                                        <form method="post" style="margin: 0; display: inline-block;">
                                                            <input type="hidden" name="queue_record_id" value="<?= $q_loan['queue_record_id'] ?>">
                                                            <button type="submit" name="claim_queue" class="vu-btn-blue" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; border: none; cursor: pointer; color: white;">
                                                                <i class="fa-solid fa-check-circle"></i> Pinjam Sekarang
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if (isset($_SESSION['member_id'])): ?>
                                                        <form method="post" style="margin: 0; display: inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan antrean untuk koleksi ini?');">
                                                            <input type="hidden" name="queue_record_id" value="<?= $q_loan['queue_record_id'] ?>">
                                                            <button type="submit" name="cancel_queue" class="btn btn-secondary" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; background-color: transparent; border: 1px solid var(--color-danger); color: var(--color-danger); cursor: pointer;">
                                                                <i class="fa-solid fa-ban"></i> Batal Antre
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php elseif ($active_tab === 'kembali'): ?>
                        <!-- ================= TAB: KOLEKSI TELAH DIKEMBALIKAN ================= -->
                        <h2 style="border: none; padding: 0; margin-top: 0; font-size: 1.25rem; font-weight: bold; color: var(--vu-navy-dark); margin-bottom: 1.5rem;">
                            <i class="fa-solid fa-rotate-left" style="color: var(--color-accent); margin-right: 8px;"></i> Koleksi Telah Dikembalikan
                        </h2>
                        
                        <?php if (count($returned_loans) === 0): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-text-light); background-color: var(--color-primary-bg); border-radius: var(--radius-md); border: 1px dashed var(--color-border);">
                                <i class="fa-solid fa-rotate-left" style="font-size: 3rem; color: var(--color-border); margin-bottom: 1rem; display: block;"></i>
                                Anda belum memiliki riwayat pengembalian buku.
                            </div>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Buku</th>
                                        <th>Format</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Tanggal Kembali</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($returned_loans as $ret): ?>
                                        <tr>
                                            <td>
                                                <div class="book-title-cell">
                                                    <?php if (!empty($ret['cover_image'])): ?>
                                                        <img src="../<?= htmlspecialchars($ret['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                                    <?php else: ?>
                                                        <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                                            <i class="fa-solid fa-book"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span style="font-weight: 600;"><?= htmlspecialchars($ret['judul']) ?></span>
                                                        <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($ret['nomor_panggil']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-badge available" style="font-size: 0.8rem; font-weight: bold; background-color: <?= $ret['media_type'] === 'ebook' ? 'var(--vu-blue)' : 'var(--vu-navy-dark)' ?>; color: white; border-radius: 4px; padding: 0.25rem 0.5rem; text-transform: uppercase;">
                                                    <?= $ret['media_type'] === 'ebook' ? 'E-Book' : 'Fisik' ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars(date('d-m-Y', strtotime($ret['borrow_date']))) ?></td>
                                            <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($ret['return_date']))) ?></td>
                                            <td>
                                                <span class="status-badge returned">Sudah Kembali</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
