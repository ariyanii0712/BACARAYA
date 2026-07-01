<?php
session_start();
require '../config/database.php';
require_once '../config/library_config.php';

// Self-healing database check
$check_pass_col = $conn->query("SHOW COLUMNS FROM members LIKE 'password'");
if ($check_pass_col->num_rows == 0) {
    $conn->query("ALTER TABLE members ADD COLUMN password VARCHAR(255) NULL");
}

$message = '';
$status = '';

// Check if registration redirect message exists
if (isset($_SESSION['reg_success'])) {
    $message = $_SESSION['reg_success'];
    $status = 'success';
    unset($_SESSION['reg_success']);
}

if (isset($_POST['login'])) {
    $nim = trim($_POST['nim']);
    $password = $_POST['password'];

    if (empty($nim) || empty($password)) {
        $message = "NIM dan password wajib diisi!";
        $status = "error";
    } else {
        // Find member by student_id
        $stmt = $conn->prepare("SELECT id, student_id, nama, password FROM members WHERE student_id = ? LIMIT 1");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $member = $stmt->get_result()->fetch_assoc();

        if (!$member) {
            $message = "NIM tidak ditemukan. Silakan registrasi terlebih dahulu.";
            $status = "error";
        } else {
            // Check if password column is empty in DB (e.g. added by admin)
            if (empty($member['password'])) {
                $message = "Akun Anda terdaftar tetapi belum memiliki password. Silakan registrasi ulang menggunakan NIM Anda untuk mengatur password.";
                $status = "error";
            } else {
                // Verify hashed password
                if (password_verify($password, $member['password'])) {
                    // Start session
                    $_SESSION['member_id'] = $member['id'];
                    $_SESSION['member_nim'] = $member['student_id'];
                    $_SESSION['member_name'] = $member['nama'];
                    
                    $redirect = 'index.php';
                    if (isset($_GET['redirect'])) {
                        $raw_redirect = $_GET['redirect'];
                        // Prevent open redirect vulnerabilities by ensuring it's relative
                        if (strpos($raw_redirect, 'http://') === false && strpos($raw_redirect, 'https://') === false && strpos($raw_redirect, '//') !== 0) {
                            $redirect = $raw_redirect;
                        }
                    }
                    header("Location: " . $redirect);
                    exit;
                } else {
                    $message = "Password yang Anda masukkan salah!";
                    $status = "error";
                }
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
    <title>Login Anggota - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body style="background-color: var(--vu-gray-bg); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem 1rem;">

<div class="login-card-container" style="background-color: white; border: 1px solid var(--color-border); max-width: 420px; width: 100%;">
    <div style="text-align: center; margin-bottom: 2rem;">
        <img alt="logo" src="../includes/logoweb.png" style="width: 70px; height: 70px; object-fit: contain; margin-bottom: 0.5rem;">
        <div style="font-family: var(--font-serif); font-size: 2rem; font-weight: 800; color: var(--vu-navy-dark);"><?= htmlspecialchars(LIBRARY_NAME) ?></div>
        <div style="font-size: 0.85rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; margin-top: 0.25rem;">Login Portal Anggota</div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 1.5rem; border-radius: var(--radius-sm); padding: 0.85rem 1rem; font-size: 0.9rem;">
            <i class="fa-solid <?= $status == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Nomor Induk Mahasiswa (NIM)</label>
            <input type="text" name="nim" required placeholder="Masukkan NIM Anda" autocomplete="off" value="<?= htmlspecialchars($_POST['nim'] ?? '') ?>" style="height: 44px; border-radius: var(--radius-sm);">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark); margin: 0;">Password</label>
                <a href="forgot_password.php" style="font-size: 0.75rem; color: var(--vu-blue); font-weight: 600;">Lupa Sandi?</a>
            </div>
            <input type="password" name="password" required placeholder="Masukkan password Anda" style="height: 44px; border-radius: var(--radius-sm); margin-top: 0.25rem;">
        </div>

        <button type="submit" name="login" class="vu-btn-gold" style="justify-content: center; height: 46px; border-radius: var(--radius-sm); margin-top: 0.5rem; width: 100%; border: none;">
            <i class="fa-solid fa-arrow-right-to-bracket"></i> Masuk
        </button>
    </form>

    <div style="text-align: center; margin-top: 2rem; font-size: 0.85rem; color: var(--color-text-light);">
        Belum jadi anggota? <a href="register.php" style="color: var(--vu-blue); font-weight: 800; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 0.25rem;">Daftar Disini <i class="fa-solid fa-user-plus"></i></a>
    </div>
    
    <div style="text-align: center; margin-top: 1rem;">
        <a href="index.php" style="color: var(--color-text-light); font-size: 0.8rem;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
    </div>
</div>

</body>
</html>
