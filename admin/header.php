<?php
require_once '../config/database.php';
require_once '../config/library_config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(LIBRARY_NAME) ?> Admin Panel</title>
    
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body>

<nav>
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext">
            <?= htmlspecialchars(LIBRARY_NAME) ?>
        </div>
    </div>
    <div class="nav-links">
        <a href="../visitor/index.php" target="_blank"><i class="fa-solid fa-globe"></i> Lihat Website</a>
    </div>
</nav>

<div class="main">

<div class="menu-wrapper">
    <div class="admin-name">
        <i class="fa-solid fa-user-shield" style="margin-right: 5px; color: var(--color-accent);"></i>
        <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?>
    </div>
    <a class="navmenu" href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
    <a class="navmenu" href="books.php"><i class="fa-solid fa-book"></i> Daftar Koleksi</a>
    <a class="navmenu" href="departments.php"><i class="fa-solid fa-tags"></i> Kepemilikan</a>
    <a class="navmenu" href="members.php"><i class="fa-solid fa-users"></i> Daftar Anggota</a>
    <a class="navmenu" href="borrow.php"><i class="fa-solid fa-plus-circle"></i> Peminjaman Baru</a>
    <a class="navmenu" href="loans.php"><i class="fa-solid fa-exchange-alt"></i> Transaksi Pinjam</a>
    <a class="navmenu" href="orders.php">
        <i class="fa-solid fa-receipt"></i> Pesanan Koleksi
        <?php
        $pending_orders_query = $conn->query("SELECT COUNT(*) AS total FROM book_orders WHERE status = 'belum diproses'");
        $pending_orders_count = 0;
        if ($pending_orders_query) {
            $row = $pending_orders_query->fetch_assoc();
            $pending_orders_count = (int)$row['total'];
        }
        if ($pending_orders_count > 0):
        ?>
            <span style="margin-left: auto; background-color: var(--color-danger); color: white; border-radius: 999px; padding: 0.15rem 0.5rem; font-size: 0.75rem; font-weight: bold; min-width: 1.25rem; text-align: center; line-height: 1;"><?= $pending_orders_count ?></span>
        <?php endif; ?>
    </a>
    <a class="navmenu" href="requests.php"><i class="fa-solid fa-paper-plane"></i> Request Koleksi</a>
    <a class="navmenu" href="overdue.php"><i class="fa-solid fa-clock"></i> Buku Terlambat</a>
    <a class="navmenu" href="visitors.php"><i class="fa-solid fa-user-clock"></i> Log Pengunjung</a>
    <a class="navmenu" href="room_bookings.php"><i class="fa-solid fa-people-roof"></i> Pemesanan Ruang</a>
    <a class="navmenu" href="feedbacks.php"><i class="fa-solid fa-comments"></i> Laporan Feedback</a>
    <a class="navmenu" href="settings.php"><i class="fa-solid fa-sliders"></i> Pengaturan</a>
    <a class="navmenu logout" href="logout.php"><i class="fa-solid fa-sign-out-alt"></i> Keluar</a>
</div>
