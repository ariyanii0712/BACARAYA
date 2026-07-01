<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: login.php");
    exit;
}

$member_nim = $_SESSION['member_nim'];

// Fetch my requests
$result = $conn->query("
    SELECT * 
    FROM collection_requests 
    WHERE member_nim = '$member_nim' 
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Request Saya - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body style="background-color: var(--vu-gray-bg);">

<!-- Navigation Bar -->
<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<div class="main" style="flex-direction: column; gap: 1.5rem; padding-top: 2rem;">
    <div class="actions-panel" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
        <a href="index.php" class="btn btn-secondary" style="font-weight: bold; border-radius: var(--radius-md);"><i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard</a>
        <a href="request_collection.php" class="vu-btn-blue" style="font-weight: bold; border-radius: var(--radius-md); text-decoration: none; padding: 0.6rem 1.2rem; font-size: 0.9rem;"><i class="fa-solid fa-plus-circle"></i> Ajukan Request Baru</a>
    </div>

    <div class="vu-section-header">
        <h2><i class="fa-solid fa-list-check"></i> Daftar Request Koleksi Saya</h2>
    </div>

    <div class="visitor-landing" style="width: 100%;">
        <div class="visitor-card" style="max-width: 1000px; width: 100%; margin: 0 auto; box-sizing: border-box; background-color: white; border: 1px solid var(--color-border); padding: 2rem;">
            <?php if ($result->num_rows == 0): ?>
                <div style="text-align: center; padding: 3rem; color: var(--color-text-light);">
                    <i class="fa-solid fa-folder-open" style="font-size: 3rem; color: var(--vu-blue); margin-bottom: 1rem; display: block;"></i>
                    Anda belum pernah mengajukan request koleksi baru.
                </div>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Detail Koleksi</th>
                            <th>Format</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Status Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while ($row = $result->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div style="font-weight: 700; color: var(--vu-navy-dark); font-size: 1.05rem;"><?= htmlspecialchars($row['judul']) ?></div>
                                    <div style="font-size: 0.85rem; color: var(--color-text-light); margin-top: 0.25rem;">
                                        Penulis: <strong><?= htmlspecialchars($row['penulis']) ?></strong> 
                                        <?php if (!empty($row['isbn'])): ?>
                                            | ISBN: <strong><?= htmlspecialchars($row['isbn']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 0.85rem; background-color: #f8fafc; border-left: 3px solid var(--vu-blue); padding: 0.5rem; border-radius: 4px; margin-top: 0.5rem; font-style: italic; color: var(--color-text);">
                                        "<?= htmlspecialchars($row['alasan']) ?>"
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['format'] === 'ebook'): ?>
                                        <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--vu-blue); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">E-Book</span>
                                    <?php elseif ($row['format'] === 'audiobook'): ?>
                                        <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--color-warning); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">Audiobook</span>
                                    <?php else: ?>
                                        <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--vu-navy-dark); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">Hardcopy</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 0.85rem; color: var(--color-text-light);"><?= htmlspecialchars($row['created_at']) ?></td>
                                <td>
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <span class="status-badge archived" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-hourglass-half"></i> Pending</span>
                                    <?php elseif ($row['status'] === 'approved'): ?>
                                        <span class="status-badge available" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                    <?php else: ?>
                                        <span class="status-badge lost" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>

</body>
</html>
