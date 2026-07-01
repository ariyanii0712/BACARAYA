<?php
session_start();
require '../config/database.php';

$error = '';

if(isset($_POST['login']))
{
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
        SELECT *
        FROM admins
        WHERE username = ?
    ");

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $admin = $stmt->get_result()->fetch_assoc();

    if(
        $admin &&
        password_verify(
            $password,
            $admin['password']
        )
    )
    {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];

        header("Location: dashboard.php");
        exit;
    }

    $error = "Username atau password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BACARAYA Admin Login</title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body class="login-body">

<div class="login-card-container">
    <nav style="margin-bottom: 1rem;">
        <div class="logo-container">
            <img alt="logo" src="../includes/logoweb.png" style="width: 45px; height: 45px;">
            <div class="logotext" style="font-size: 1.5rem; color: var(--color-primary);">BACARAYA</div>
        </div>
    </nav>

    <h1 style="font-size: 1.25rem; font-family: var(--font-sans); color: var(--color-text-light); margin-bottom: 1.5rem;">Admin Dashboard Login</h1>

    <?php if($error): ?>
        <div class="alert alert-danger" style="width: 100%; text-align: center; margin-bottom: 1.5rem; padding: 0.75rem;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" style="width: 100%; display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; display: block; color: var(--color-primary);">Username</label>
            <input type="text" name="username" style="width: 100%; height: 44px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); padding: 0 0.75rem;" required>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; display: block; color: var(--color-primary);">Password</label>
            <input type="password" name="password" style="width: 100%; height: 44px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); padding: 0 0.75rem;" required>
        </div>

        <button class="btn" style="width: 100%; height: 44px; font-size: 0.95rem; margin-top: 0.5rem;" name="login">
            Masuk
        </button>
    </form>
</div>

</body>
</html>