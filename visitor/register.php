<?php
session_start();
require '../config/database.php';
require_once '../config/library_config.php';

// Self-healing database check: ensure 'password' column exists in members table
$check_pass_col = $conn->query("SHOW COLUMNS FROM members LIKE 'password'");
if ($check_pass_col->num_rows == 0) {
    $conn->query("ALTER TABLE members ADD COLUMN password VARCHAR(255) NULL");
}

$message = '';
$status = '';

if (isset($_POST['register'])) {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($nim) || empty($nama) || empty($email) || empty($password)) {
        $message = "Field dengan tanda bintang (*) wajib diisi!";
        $status = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Konfirmasi password tidak cocok!";
        $status = "error";
    } elseif (strlen($password) < 6) {
        $message = "Password minimal terdiri dari 6 karakter!";
        $status = "error";
    } else {
        // Check if student_id is already registered
        $stmt_check = $conn->prepare("SELECT id FROM members WHERE student_id = ? LIMIT 1");
        $stmt_check->bind_param("s", $nim);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result()->fetch_assoc();

        if ($res_check) {
            $message = "NIM sudah terdaftar! Silakan login atau hubungi petugas.";
            $status = "error";
        } else {
            // Hash password and insert member
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt_insert = $conn->prepare("INSERT INTO members (student_id, nama, phone, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("sssss", $nim, $nama, $phone, $email, $hashed_password);

            if ($stmt_insert->execute()) {
                $_SESSION['reg_success'] = "Registrasi sukses! Silakan login menggunakan NIM dan password Anda.";
                header("Location: login.php");
                exit;
            } else {
                $message = "Terjadi kesalahan saat menyimpan data: " . $conn->error;
                $status = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Anggota - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js?v=<?php echo time(); ?>"></script>
</head>
<body style="background-color: var(--vu-gray-bg); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem 1rem;">

<div class="login-card-container" style="background-color: white; border: 1px solid var(--color-border); max-width: 500px; width: 100%;">
    <div style="text-align: center; margin-bottom: 1.5rem;">
        <img alt="logo" src="../includes/logoweb.png" style="width: 60px; height: 60px; object-fit: contain; margin-bottom: 0.5rem;">
        <div style="font-family: var(--font-serif); font-size: 1.75rem; font-weight: 800; color: var(--vu-navy-dark);"><?= htmlspecialchars(LIBRARY_NAME) ?></div>
        <div style="font-size: 0.85rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; margin-top: 0.25rem;">Registrasi Anggota Baru</div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 1.5rem; border-radius: var(--radius-sm); padding: 0.85rem 1rem; font-size: 0.9rem;">
            <i class="fa-solid <?= $status == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">NIM (Nomor Induk Mahasiswa) *</label>
            <input type="text" name="nim" required placeholder="Masukkan NIM Anda" autocomplete="off" value="<?= htmlspecialchars($_POST['nim'] ?? '') ?>" style="height: 42px; border-radius: var(--radius-sm);">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Nama Lengkap *</label>
            <input type="text" name="nama" required placeholder="Masukkan nama sesuai KTM" autocomplete="off" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" style="height: 42px; border-radius: var(--radius-sm);">
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Email *</label>
                <input type="email" name="email" required placeholder="nama@email.com" autocomplete="off" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" style="height: 42px; border-radius: var(--radius-sm);">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">No HP / Telepon</label>
                <input type="text" name="phone" placeholder="081234..." autocomplete="off" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" style="height: 42px; border-radius: var(--radius-sm);">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Password *</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter" style="height: 42px; border-radius: var(--radius-sm);">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Konfirmasi Password *</label>
                <input type="password" name="confirm_password" required placeholder="Ketik ulang password" style="height: 42px; border-radius: var(--radius-sm);">
            </div>
        </div>

        <button type="submit" name="register" class="vu-btn-gold" style="justify-content: center; height: 46px; border-radius: var(--radius-sm); margin-top: 1rem; width: 100%; border: none;">
            <i class="fa-solid fa-user-plus"></i> Daftar Sekarang
        </button>
    </form>

    <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--color-text-light);">
        Sudah terdaftar? <a href="login.php" style="color: var(--vu-blue); font-weight: 800; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 0.25rem;">Masuk Sini <i class="fa-solid fa-arrow-right-to-bracket"></i></a>
    </div>
    
    <div style="text-align: center; margin-top: 1rem;">
        <a href="index.php" style="color: var(--color-text-light); font-size: 0.8rem;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
    </div>
</div>

</body>
</html>
