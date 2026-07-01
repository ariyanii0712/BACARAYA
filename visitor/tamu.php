<?php
session_start();
require_once '../config/database.php';
require_once '../config/library_config.php';

$message = '';
$status = '';

if (isset($_POST['save_visit'])) {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $keperluan = $_POST['keperluan'];

    if (empty($nim) || empty($nama) || empty($keperluan)) {
        $message = "Semua field wajib diisi!";
        $status = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO visitor_logs (nim, nama, keperluan) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nim, $nama, $keperluan);
        
        if ($stmt->execute()) {
            $_SESSION['has_filled_tamu'] = true;
            $_SESSION['visitor_name'] = $nama;
            $_SESSION['visitor_nim'] = $nim;
            $_SESSION['show_splash'] = true;
            $message = "Kunjungan Anda berhasil dicatat. Selamat membaca!";
            $status = "success";
            header("Location: index.php");
            exit;
        } else {
            $message = "Gagal mencatat kunjungan: " . $stmt->error;
            $status = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Tamu - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        var phpSessionActive = <?= (isset($_SESSION['has_filled_tamu']) && $_SESSION['has_filled_tamu'] === true) ? 'true' : 'false' ?>;
        if (!phpSessionActive) {
            sessionStorage.removeItem('tamu_session_active');
        }
    </script>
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

<div class="main">
    <div class="visitor-landing">
        <div class="visitor-card">
            <h1 style="text-align: center; margin-bottom: 0.5rem;">Buku Tamu Perpustakaan</h1>
            <p style="text-align: center; color: var(--color-text-light); margin-bottom: 2rem;">Silakan isi buku tamu kunjungan harian Anda di bawah ini</p>

            <?php if (!empty($message)): ?>
                <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="post" style="display: flex; flex-direction: column; gap: 1.5rem;">
                <?php if (isset($_SESSION['member_id'])): ?>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Nomor Induk Mahasiswa (NIM)</label>
                        <input type="text" name="nim" id="visitor-nim" value="<?= htmlspecialchars($_SESSION['member_nim']) ?>" readonly style="background-color: #f1f5f9; color: var(--color-text-light); cursor: not-allowed; border-color: var(--color-border);">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="visitor-nama" value="<?= htmlspecialchars($_SESSION['member_name']) ?>" readonly style="background-color: #f1f5f9; color: var(--color-text-light); cursor: not-allowed; border-color: var(--color-border);">
                    </div>
                <?php else: ?>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Nomor Induk Mahasiswa (NIM)</label>
                        <input type="text" name="nim" id="visitor-nim" placeholder="Masukkan NIM Anda" required autocomplete="off">
                        <small id="nim-helper">Ketik NIM Anda, nama terdaftar akan otomatis dicari. Atau <a href="login.php" style="color: var(--vu-blue); font-weight: bold; text-decoration: underline;">Login</a> untuk mengisi otomatis.</small>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="visitor-nama" placeholder="Masukkan Nama Lengkap Anda" required autocomplete="off">
                    </div>
                <?php endif; ?>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Keperluan Kunjungan</label>
                    <select name="keperluan" required>
                        <option value="">-- Pilih Keperluan --</option>
                        <option value="membaca">Membaca Buku / Referensi</option>
                        <option value="meminjam">Meminjam / Mengembalikan Buku</option>
                        <option value="menonton">Menonton Film</option>
                        <option value="lainnya">Keperluan Lainnya</option>
                    </select>
                </div>

                <button type="submit" name="save_visit" class="btn" style="width: 100%; height: 48px; margin-top: 1rem;">
                    Simpan Kunjungan
                </button>
            </form>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    $('form').on('submit', function() {
        sessionStorage.setItem('tamu_session_active', 'true');
    });

    $('#visitor-nim').on('input', function() {
        var nim = $(this).val().trim();
        if (nim.length >= 3) {
            $.ajax({
                url: 'get_member.php',
                type: 'GET',
                data: { nim: nim },
                success: function(response) {
                    if (response.status === 'success') {
                        $('#visitor-nama').val(response.name);
                        $('#nim-helper').text('NIM ditemukan atas nama ' + response.name).css('color', 'var(--color-success)');
                    } else {
                        $('#nim-helper').text('Ketik NIM Anda, nama terdaftar akan otomatis dicari.').css('color', 'var(--color-text-light)');
                    }
                }
            });
        } else {
            $('#nim-helper').text('Ketik NIM Anda, nama terdaftar akan otomatis dicari.').css('color', 'var(--color-text-light)');
        }
    });
});
</script>

</body>
</html>
