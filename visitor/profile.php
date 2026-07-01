<?php
session_start();
// Check guest book session control
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
// Check if member is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login.php?redirect=profile.php");
    exit;
}

require '../config/database.php';
require_once '../config/library_config.php';

$member_id = (int)$_SESSION['member_id'];
$upload_error = '';
$upload_success = '';

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if ($file_error !== 0) {
        $upload_error = "Gagal mengunggah gambar. Kode error: " . $file_error;
    } elseif (!in_array($file_ext, $allowed_exts)) {
        $upload_error = "Format file tidak valid! Gunakan format JPG, JPEG, PNG, GIF, atau WEBP.";
    } elseif ($file_size > 2 * 1024 * 1024) { // 2MB limit
        $upload_error = "Ukuran file terlalu besar! Maksimal adalah 2MB.";
    } else {
        $upload_dir = '../uploads/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate a unique filename using member ID and timestamp
        $new_file_name = 'avatar_' . $member_id . '_' . time() . '.' . $file_ext;
        $dest_path = $upload_dir . $new_file_name;
        
        // Retrieve old avatar info to delete it later
        $stmt_old = $conn->prepare("SELECT avatar FROM members WHERE id = ? LIMIT 1");
        $stmt_old->bind_param("i", $member_id);
        $stmt_old->execute();
        $old_avatar_data = $stmt_old->get_result()->fetch_assoc();
        
        if (move_uploaded_file($file_tmp, $dest_path)) {
            // Delete old avatar if exists and not default
            if (!empty($old_avatar_data['avatar']) && file_exists('../' . $old_avatar_data['avatar'])) {
                @unlink('../' . $old_avatar_data['avatar']);
            }
            
            $db_avatar_path = 'uploads/avatars/' . $new_file_name;
            $update_stmt = $conn->prepare("UPDATE members SET avatar = ? WHERE id = ?");
            $update_stmt->bind_param("si", $db_avatar_path, $member_id);
            
            if ($update_stmt->execute()) {
                $upload_success = "Foto profil berhasil diperbarui!";
            } else {
                $upload_error = "Gagal menyimpan info avatar baru ke database.";
            }
        } else {
            $upload_error = "Gagal menyimpan berkas di server.";
        }
    }
}

// Retrieve active member profile
$stmt = $conn->prepare("SELECT * FROM members WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Function to generate realistic pure CSS barcode html from student NIM
function generate_barcode_html($code) {
    $hash = md5($code);
    $html = '<div class="barcode-stripes">';
    // Draw 32 vertical bars based on hexadecimal values of md5 hash
    for ($i = 0; $i < 30; $i++) {
        $char = hexdec(substr($hash, $i, 1));
        // Bar thickness: 1px, 2px, 3px, or 4px
        $width = ($char % 4) + 1;
        // Space separation: 1px, 2px, or 3px
        $space = (($char >> 2) % 3) + 1;
        $html .= '<div class="barcode-bar" style="width: ' . $width . 'px; margin-right: ' . $space . 'px;"></div>';
    }
    $html .= '</div>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Anggota - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
    
    <style>
        /* Profile specific internal styles */

        /* Membership Card Design */
        .membership-card {
            background: linear-gradient(135deg, #66254b, #923348, #b0455c);
            color: white;
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin: 0;
            box-shadow: 0 10px 20px rgba(102, 37, 75, 0.3);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: transform var(--transition-normal);
            width: 100%;
        }
        
        .membership-card:hover {
            transform: translateY(-2px);
        }
        
        /* Card Gloss overlay effect */
        .membership-card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
            pointer-events: none;
            transform: rotate(30deg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
        }
        
        .card-header-logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .card-header-logo img {
            width: 24px;
            height: 24px;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.2);
            padding: 3px;
            border-radius: 4px;
        }
        
        .card-header-logo span {
            font-family: var(--font-serif);
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.05em;
        }
        
        .card-header-title {
            font-size: 0.75rem;
            font-weight: 800;
            color: var(--vu-gold, #f3cdc4);
            letter-spacing: 0.05em;
        }
        
        .card-body {
            display: flex;
            gap: 1.25rem;
            align-items: center;
        }
        
        .card-avatar-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.35rem;
        }
        
        .avatar-wrapper {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            border: 3px solid white;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            box-shadow: var(--shadow-md);
            background-color: var(--color-primary-bg);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .card-avatar {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .card-avatar-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #8b6e7a;
            color: white;
            font-size: 2.25rem;
            font-weight: 800;
            font-family: var(--font-serif);
        }
        
        .avatar-edit-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            opacity: 0;
            transition: opacity var(--transition-fast);
        }
        
        .avatar-wrapper:hover .avatar-edit-overlay {
            opacity: 1;
        }
        
        .avatar-upload-hint {
            font-size: 0.65rem;
            opacity: 0.85;
            font-weight: 700;
            margin-top: 0.1rem;
        }
        
        .card-info-section {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            min-width: 0;
            flex: 1;
        }
        
        .card-member-name {
            font-size: 1.15rem;
            font-weight: 800;
            font-family: var(--font-serif);
            line-height: 1.25;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .card-member-nim {
            font-size: 0.85rem;
            opacity: 0.9;
            font-weight: 600;
            letter-spacing: 0.05em;
        }
        
        .card-member-email {
            font-size: 0.75rem;
            opacity: 0.8;
            word-break: break-all;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .card-footer {
            display: flex;
            justify-content: center;
            margin-top: 1.25rem;
        }

        /* Dynamic CSS Barcode */
        .barcode-container {
            background-color: white;
            padding: 0.6rem 0.8rem;
            border-radius: var(--radius-sm);
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .barcode-stripes {
            display: flex;
            height: 36px;
            background-color: white;
            align-items: stretch;
        }
        
        .barcode-bar {
            background-color: black;
            height: 100%;
        }
        
        .barcode-text {
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.75rem;
            color: black;
            margin-top: 0.3rem;
            letter-spacing: 0.12em;
            font-weight: 800;
        }
        
        /* Switch label cursor override */
        .vu-switch {
            cursor: pointer;
        }

        /* Dark mode details */
        body.dark-mode .membership-card {
            background: linear-gradient(135deg, #421631, #622131, #7c2d3f);
            box-shadow: 0 10px 20px rgba(0,0,0,0.4);
            border-color: #5d4551;
        }
        
        body.dark-mode .barcode-container {
            background-color: #e2d8db;
        }
        
        body.dark-mode .barcode-stripes {
            background-color: #e2d8db;
        }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<!-- Desktop Main Container -->
<div class="main" style="flex-direction: column; gap: 1.5rem; width: 100%; max-width: 1200px; margin: 0 auto; padding: 2rem 1rem;">
    
    <!-- Desktop Header -->
    <div class="vu-section-header" style="margin-top: 1rem;">
        <h2><i class="fa-solid fa-user"></i> Profil Anggota</h2>
    </div>
    <p style="color: var(--color-text-light); margin-bottom: 1.5rem;">Kelola informasi profil keanggotaan dan pengaturan akun Anda.</p>
    
    <!-- Alerts for file upload inside the container -->
    <?php if (!empty($upload_error)): ?>
        <div class="alert alert-danger" style="border-radius: var(--radius-sm); padding: 0.75rem 1rem; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem; width: 100%; box-sizing: border-box;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <div><?= htmlspecialchars($upload_error) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($upload_success)): ?>
        <div class="alert alert-success" style="border-radius: var(--radius-sm); padding: 0.75rem 1rem; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem; width: 100%; box-sizing: border-box;">
            <i class="fa-solid fa-circle-check"></i>
            <div><?= htmlspecialchars($upload_success) ?></div>
        </div>
    <?php endif; ?>

    <div style="display: flex; gap: 2rem; width: 100%; align-items: flex-start; flex-wrap: wrap;">
        
        <!-- Left Column: Digital Membership Card -->
        <div style="width: 400px; flex-shrink: 0; display: flex; flex-direction: column; gap: 1rem;">
            <div class="membership-card">
                <div class="card-header">
                    <div class="card-header-logo">
                        <img src="../includes/logoweb.png" alt="Logo">
                        <span>BACARAYA</span>
                    </div>
                    <span class="card-header-title">KARTU ANGGOTA</span>
                </div>
                
                <div class="card-body">
                    <div class="card-avatar-section">
                        <div class="avatar-wrapper" onclick="document.getElementById('avatar-input').click();">
                            <?php if (!empty($member['avatar']) && file_exists('../' . $member['avatar'])): ?>
                                <img src="../<?= htmlspecialchars($member['avatar']) ?>" alt="Avatar" class="card-avatar">
                            <?php else: ?>
                                <div class="card-avatar-placeholder">
                                    <?= strtoupper(substr($member['nama'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="avatar-edit-overlay">
                                <i class="fa-solid fa-camera"></i>
                            </div>
                        </div>
                        <div class="avatar-upload-hint">Ubah Foto</div>
                    </div>
                    
                    <div class="card-info-section">
                        <div class="card-member-name"><?= htmlspecialchars($member['nama']) ?></div>
                        <div class="card-member-nim">NIM: <?= htmlspecialchars($member['student_id']) ?></div>
                        <div class="card-member-email" title="<?= htmlspecialchars($member['email'] ?: '-') ?>"><?= htmlspecialchars($member['email'] ?: '-') ?></div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <div class="barcode-container">
                        <?= generate_barcode_html($member['student_id']) ?>
                        <div class="barcode-text"><?= htmlspecialchars($member['student_id']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Hidden form for profile picture upload -->
            <form id="avatar-form" method="post" enctype="multipart/form-data" style="display: none;">
                <input type="file" name="avatar" id="avatar-input" accept="image/*">
            </form>
        </div>

        <!-- Right Column: Settings & Menus -->
        <div style="flex: 1; min-width: 320px; display: flex; flex-direction: column; gap: 1.5rem;">
            <div style="background-color: var(--color-card-bg); border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow-sm); width: 100%; box-sizing: border-box;">
                
                <div class="profile-section-title" style="margin-left: 0; margin-top: 0;">Masukan Pemustaka</div>
                <div class="profile-menu-list" style="border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--color-border); margin-bottom: 1.5rem;">
                    <a href="request_collection.php" class="profile-menu-item">
                        <div class="profile-menu-item-left">
                            <div class="profile-menu-icon"><i class="fa-solid fa-book-medical"></i></div>
                            <span>Request Koleksi</span>
                        </div>
                        <div class="profile-menu-item-right"><i class="fa-solid fa-chevron-right"></i></div>
                    </a>
                    <a href="feedback.php" class="profile-menu-item">
                        <div class="profile-menu-item-left">
                            <div class="profile-menu-icon"><i class="fa-solid fa-comment-dots"></i></div>
                            <span>Feedback</span>
                        </div>
                        <div class="profile-menu-item-right"><i class="fa-solid fa-chevron-right"></i></div>
                    </a>
                </div>

                <div class="profile-section-title" style="margin-left: 0;">Aktivitas</div>
                <div class="profile-menu-list" style="border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--color-border); margin-bottom: 1.5rem;">
                    <a href="loan_status.php" class="profile-menu-item">
                        <div class="profile-menu-item-left">
                            <div class="profile-menu-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                            <span>Riwayat Aktivitas</span>
                        </div>
                        <div class="profile-menu-item-right"><i class="fa-solid fa-chevron-right"></i></div>
                    </a>
                </div>

                <div class="profile-section-title" style="margin-left: 0;">Pengaturan</div>
                <div class="profile-menu-list" style="border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--color-border);">
                    <div class="profile-menu-item">
                        <div class="profile-menu-item-left">
                            <div class="profile-menu-icon"><i class="fa-solid fa-circle-half-stroke"></i></div>
                            <span>Mode Gelap</span>
                        </div>
                        <div class="profile-menu-item-right">
                            <label class="vu-switch">
                                <input type="checkbox" id="mode-toggle">
                                <span class="vu-slider"></span>
                            </label>
                        </div>
                    </div>
                    <a href="#" class="profile-menu-item" onclick="alert('Kebijakan Privasi:\nData keanggotaan dan aktivitas peminjaman Anda dienkripsi dengan aman dan tidak dibagikan kepada pihak ketiga.'); return false;">
                        <div class="profile-menu-item-left">
                            <div class="profile-menu-icon"><i class="fa-solid fa-shield-halved"></i></div>
                            <span>Kebijakan Privasi</span>
                        </div>
                        <div class="profile-menu-item-right"><i class="fa-solid fa-chevron-right"></i></div>
                    </a>
                </div>
                
            </div>
        </div>
        
    </div>

</div>

<!-- Desktop Footer --><?php include 'footer.php'; ?>

<script>
    $(document).ready(function() {
        // Trigger auto submit when file is selected
        $('#avatar-input').change(function() {
            if ($(this).val()) {
                $('#avatar-form').submit();
            }
        });
    });
</script>

</body>
</html>
