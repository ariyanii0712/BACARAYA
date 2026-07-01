<?php
session_start();
require '../config/database.php';
require_once '../config/library_config.php';

$message = '';
$status = '';

if (isset($_POST['reset_password'])) {
    $nim = trim($_POST['nim']);
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($nim) || empty($email) || empty($new_password) || empty($confirm_password)) {
        $message = "Semua kolom wajib diisi!";
        $status = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "Konfirmasi password baru tidak cocok!";
        $status = "error";
    } elseif (strlen($new_password) < 6) {
        $message = "Password minimal terdiri dari 6 karakter!";
        $status = "error";
    } else {
        // Find member with matching student_id and email
        $stmt = $conn->prepare("SELECT id FROM members WHERE student_id = ? AND email = ? LIMIT 1");
        $stmt->bind_param("ss", $nim, $email);
        $stmt->execute();
        $member = $stmt->get_result()->fetch_assoc();

        if (!$member) {
            $message = "Kombinasi NIM dan Email tidak ditemukan atau tidak cocok.";
            $status = "error";
        } else {
            // Hash and update password
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $member_id = $member['id'];
            
            $stmt_update = $conn->prepare("UPDATE members SET password = ? WHERE id = ?");
            $stmt_update->bind_param("si", $hashed_password, $member_id);
            
            if ($stmt_update->execute()) {
                $_SESSION['reg_success'] = "Password berhasil diatur ulang! Silakan login menggunakan password baru Anda.";
                header("Location: login.php");
                exit;
            } else {
                $message = "Gagal memperbarui password: " . $conn->error;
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
    <title>Lupa Sandi - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body style="background-color: var(--vu-gray-bg); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem 1rem;">

<div class="login-card-container" style="background-color: white; border: 1px solid var(--color-border); max-width: 450px; width: 100%;">
    <div style="text-align: center; margin-bottom: 2rem;">
        <img alt="logo" src="../includes/logoweb.png" style="width: 70px; height: 70px; object-fit: contain; margin-bottom: 0.5rem;">
        <div style="font-family: var(--font-serif); font-size: 2rem; font-weight: 800; color: var(--vu-navy-dark);"><?= htmlspecialchars(LIBRARY_NAME) ?></div>
        <div style="font-size: 0.85rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; margin-top: 0.25rem;">Atur Ulang Sandi Anggota</div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 1.5rem; border-radius: var(--radius-sm); padding: 0.85rem 1rem; font-size: 0.9rem;">
            <i class="fa-solid <?= $status == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">NIM (Nomor Induk Mahasiswa)</label>
            <input type="text" name="nim" required placeholder="Masukkan NIM Anda" autocomplete="off" value="<?= htmlspecialchars($_POST['nim'] ?? '') ?>" style="height: 44px; border-radius: var(--radius-sm);">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Email Terdaftar</label>
            <input type="email" name="email" required placeholder="Masukkan alamat email Anda" autocomplete="off" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" style="height: 44px; border-radius: var(--radius-sm);">
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Sandi Baru</label>
                <input type="password" name="new_password" required placeholder="Minimal 6 karakter" style="height: 44px; border-radius: var(--radius-sm);">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Konfirmasi Sandi</label>
                <input type="password" name="confirm_password" required placeholder="Ketik ulang sandi" style="height: 44px; border-radius: var(--radius-sm);">
            </div>
        </div>

        <button type="submit" name="reset_password" class="vu-btn-gold" style="justify-content: center; height: 46px; border-radius: var(--radius-sm); margin-top: 0.5rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-key"></i> Atur Ulang Sandi
        </button>
    </form>

    <div style="text-align: center; margin-top: 2rem; font-size: 0.85rem; color: var(--color-text-light);">
        Ingat sandi Anda? <a href="login.php" style="color: var(--vu-blue); font-weight: 800; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 0.25rem;">Masuk Disini <i class="fa-solid fa-right-to-bracket"></i></a>
    </div>
    
    <div style="text-align: center; margin-top: 1rem;">
        <a href="index.php" style="color: var(--color-text-light); font-size: 0.8rem;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
    </div>
</div>

</body>
</html>
