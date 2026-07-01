<?php
require 'auth.php';
include 'header.php';

$message = '';
$status = '';

if (isset($_POST['save_settings'])) {
    $library_name = trim($_POST['library_name']);
    $max_borrow_limit = (int)$_POST['max_borrow_limit'];
    $default_borrow_days = (int)$_POST['default_borrow_days'];
    $fine_per_day = (int)$_POST['fine_per_day'];

    if (empty($library_name) || $max_borrow_limit <= 0 || $default_borrow_days <= 0 || $fine_per_day < 0) {
        $message = "Semua inputan harus diisi dengan nilai yang valid!";
        $status = "error";
    } else {
        $config_file_path = '../config/library_config.php';
        
        $config_content = "<?php\n\n";
        $config_content .= "define('MAX_BORROW_LIMIT', " . $max_borrow_limit . ");\n";
        $config_content .= "define('DEFAULT_BORROW_DAYS', " . $default_borrow_days . ");\n";
        $config_content .= "define('FINE_PER_DAY', " . $fine_per_day . ");\n";
        $config_content .= "define('LIBRARY_NAME', '" . addslashes($library_name) . "');\n";
        
        if (file_put_contents($config_file_path, $config_content) !== false) {
            $message = "Pengaturan perpustakaan berhasil diperbarui!";
            $status = "success";
            
            // Refresh variables for the current execution
            // (Wait, headers are already loaded so the current request's navbar will show the old name, 
            // but we can redirect or show the success message so the next click refreshes it!)
            header("Location: settings.php?success=1");
            exit;
        } else {
            $message = "Gagal memperbarui file konfigurasi. Pastikan file config/library_config.php dapat ditulis.";
            $status = "error";
        }
    }
}

if (isset($_GET['success'])) {
    $message = "Pengaturan perpustakaan berhasil diperbarui!";
    $status = "success";
}
?>

<div class="dashboard-wrapper">
    <h1>Pengaturan Perpustakaan</h1>
    <p style="color: var(--color-text-light); margin-bottom: 2rem;">Konfigurasikan batas peminjaman, durasi pengembalian, nominal denda harian, dan nama instansi perpustakaan.</p>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>" style="max-width: 650px;">
            <i class="<?= $status == 'success' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="borrow-wrapper" style="max-width: 650px;">
        <h3 style="margin-bottom: 1.5rem;"><i class="fa-solid fa-sliders" style="color: var(--color-accent); margin-right: 8px;"></i> Konfigurasi Sistem</h3>
        
        <div class="form-group">
            <label>Nama Perpustakaan (Library Name)</label>
            <input type="text" name="library_name" value="<?= htmlspecialchars(LIBRARY_NAME) ?>" required placeholder="Masukkan nama perpustakaan">
            <small>Nama ini akan muncul di logo navbar atas halaman pengunjung maupun admin.</small>
        </div>

        <div class="form-group">
            <label>Batas Maksimal Pinjam Buku (Max Borrow Limit)</label>
            <input type="number" name="max_borrow_limit" value="<?= MAX_BORROW_LIMIT ?>" min="1" required placeholder="Contoh: 3">
            <small>Jumlah buku maksimal yang boleh dipinjam oleh satu anggota secara bersamaan.</small>
        </div>

        <div class="form-group">
            <label>Durasi Default Peminjaman (Hari)</label>
            <input type="number" name="default_borrow_days" value="<?= DEFAULT_BORROW_DAYS ?>" min="1" required placeholder="Contoh: 7">
            <small>Batas waktu peminjaman default dalam satuan hari ketika transaksi dibuat.</small>
        </div>

        <div class="form-group">
            <label>Nominal Denda Harian (Rupiah per Hari)</label>
            <input type="number" name="fine_per_day" value="<?= FINE_PER_DAY ?>" min="0" required placeholder="Contoh: 2000">
            <small>Tarif denda keterlambatan per buku untuk setiap hari keterlambatan.</small>
        </div>

        <button type="submit" name="save_settings" class="btn" style="width: 100%; height: 46px; margin-top: 1.5rem;">
            <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan
        </button>
    </form>
</div>

<?php include 'footer.php'; ?>
