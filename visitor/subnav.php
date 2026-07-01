<?php
// Retrieve active member profile if logged in
$subnav_member = null;
$marquee_messages = [];
$total_fine = 0;

if (isset($_SESSION['member_id']) && isset($conn)) {
    $subnav_member_id = (int)$_SESSION['member_id'];
    $stmt = $conn->prepare("SELECT * FROM members WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $subnav_member_id);
    $stmt->execute();
    $subnav_member = $stmt->get_result()->fetch_assoc();

    // Retrieve active borrowings for the member
    $borrowings_query = $conn->query("
        SELECT b.judul, b.media_type, br.due_date, DATEDIFF(CURDATE(), br.due_date) as overdue_days
        FROM borrowings br
        INNER JOIN books b ON b.id = br.book_id
        WHERE br.member_id = $subnav_member_id AND br.status = 'borrowed'
    ");
    
    $fine_per_day = defined('FINE_PER_DAY') ? FINE_PER_DAY : 2000;
    
    if ($borrowings_query) {
        while ($row = $borrowings_query->fetch_assoc()) {
            if ($row['overdue_days'] > 0) {
                if ($row['media_type'] === 'physical') {
                    $fine = $row['overdue_days'] * $fine_per_day;
                    $total_fine += $fine;
                    $marquee_messages[] = "Buku fisik '{$row['judul']}' terlambat {$row['overdue_days']} hari.";
                } else {
                    $marquee_messages[] = "Koleksi '{$row['judul']}' terlambat {$row['overdue_days']} hari.";
                }
            } else {
                $days_left = abs($row['overdue_days']);
                $marquee_messages[] = "Sisa waktu peminjaman '{$row['judul']}': {$days_left} hari lagi.";
            }
        }
    }
    
    if ($total_fine > 0) {
        array_unshift($marquee_messages, "⚠️ PERHATIAN: Anda memiliki total denda sebesar Rp. " . number_format($total_fine, 0, ',', '.') . "!");
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_dashboard_active = ($current_page === 'index.php') ? 'active' : '';
$is_catalog_active = ($current_page === 'catalog.php' || $current_page === 'book_detail.php') ? 'active' : '';
$is_profile_active = ($current_page === 'profile.php') ? 'active' : '';
$is_about_active = ($current_page === 'about.php') ? 'active' : '';
?>
<div class="vu-subnav">
    <div class="nav-links">
        <?php if (isset($_SESSION['has_filled_tamu']) && $_SESSION['has_filled_tamu'] === true): ?>
            <a href="about.php" class="<?= $is_about_active ?>"><i class="fa-solid fa-circle-info"></i> Tentang Kami</a>
            <a href="index.php" class="<?= $is_dashboard_active ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="catalog.php" class="<?= $is_catalog_active ?>"><i class="fa-solid fa-book"></i> Cari Koleksi</a>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['member_id'])): ?>
            <a href="profile.php" class="<?= $is_profile_active ?>" style="margin-left: 0.5rem;">
                <i class="fa-solid fa-circle-user" style="color: var(--vu-gold); font-size: 1.1rem;"></i>
                <?= htmlspecialchars($_SESSION['member_name']) ?>
            </a>
            <a href="logout.php" style="background-color: var(--vu-blue); color: white; padding: 0.4rem 0.8rem; border-radius: var(--radius-sm); font-size: 0.8rem; font-weight: bold; display: inline-flex; align-items: center; gap: 0.25rem; margin-left: 0.25rem;"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
        <?php else: ?>
            <a href="login.php?redirect=<?= urlencode(basename($_SERVER['REQUEST_URI'])) ?>" class="vu-btn-gold" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; font-weight: bold; border-radius: var(--radius-sm); height: auto; display: inline-flex; align-items: center; gap: 0.25rem;"><i class="fa-solid fa-arrow-right-to-bracket"></i> Masuk / Daftar</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($marquee_messages)): ?>
<?php 
$marquee_bg = ($total_fine > 0) ? 'var(--color-danger-bg)' : 'var(--color-primary-bg)';
$marquee_color = ($total_fine > 0) ? 'var(--color-danger)' : 'var(--color-primary)';
$marquee_label_bg = ($total_fine > 0) ? 'var(--color-danger)' : 'var(--color-primary)';
?>
<div style="background-color: <?= $marquee_bg ?>; color: <?= $marquee_color ?>; border-bottom: 1px solid var(--color-border); font-size: 0.85rem; font-weight: 700; display: flex; align-items: center;">
    <div style="background-color: <?= $marquee_label_bg ?>; color: white; padding: 0.4rem 1rem; display: flex; align-items: center; gap: 0.5rem; white-space: nowrap; z-index: 2; box-shadow: 2px 0 5px rgba(0,0,0,0.1);">
        <i class="fa-solid fa-bell fa-shake"></i> Reminder
    </div>
    <marquee behavior="scroll" direction="left" scrollamount="5" style="flex: 1; padding: 0.4rem 0;" onmouseover="this.stop();" onmouseout="this.start();">
        <?= implode(" &nbsp;&nbsp;&bull;&nbsp;&nbsp; ", $marquee_messages) ?>
    </marquee>
</div>
<?php endif; ?>
