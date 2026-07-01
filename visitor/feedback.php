<?php
session_start();
// Check guest book session control
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
// Check if member is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login.php?redirect=feedback.php");
    exit;
}

require '../config/database.php';
require_once '../config/library_config.php';

$error = '';
$success = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Terima kasih! Feedback Anda telah terkirim dan akan segera ditindak lanjuti.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_feedback = $_POST['jenis_feedback'] ?? '';
    $pesan = trim($_POST['pesan'] ?? '');
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    
    if (empty($jenis_feedback) || empty($pesan)) {
        $error = "Deskripsi feedback tidak boleh kosong.";
    } elseif ($rating < 1 || $rating > 5) {
        $error = "Silakan berikan rating kepuasan (1-5 bintang).";
    } else {
        $word_count = str_word_count($pesan);
        if ($word_count > 500) {
            $error = "Jumlah kata melebihi batas.";
        } else {
            // Handle file upload
            $file_bukti_path = null;
            if (isset($_FILES['file_bukti']) && $_FILES['file_bukti']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['file_bukti'];
                $upload_dir = '../uploads/feedbacks/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $new_file_name = 'feedback_' . $_SESSION['member_id'] . '_' . time() . '.' . $file_ext;
                $dest_path = $upload_dir . $new_file_name;
                
                if (move_uploaded_file($file['tmp_name'], $dest_path)) {
                    $file_bukti_path = 'uploads/feedbacks/' . $new_file_name;
                }
            }

            $stmt = $conn->prepare("INSERT INTO feedbacks (member_nim, jenis_feedback, pesan, file_bukti, rating) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $_SESSION['member_nim'], $jenis_feedback, $pesan, $file_bukti_path, $rating);
            
            if ($stmt->execute()) {
                header("Location: feedback.php?success=1");
                exit;
            } else {
                $error = "Gagal mengirim feedback. Silakan coba lagi.";
            }
        }
    }
}

$show_rating_popup = empty($success) && empty($_POST['rating']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kirim Feedback - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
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

<!-- Main Content -->
<div class="main" style="flex-direction: column; max-width: 800px; margin: 0 auto; padding: 3rem 1rem;">
    
    <div class="vu-section-header" style="margin-top: 0;">
        <h2><i class="fa-solid fa-comment-dots"></i> Formulir Feedback Pemustaka</h2>
    </div>
    <p style="color: var(--color-text-light); margin-bottom: 2rem;">Bantu kami menjadi lebih baik dengan mengirimkan masukan, keluhan, atau laporan masalah teknis terkait layanan perpustakaan digital ini.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; display: flex; gap: 0.5rem; align-items: center; border-radius: var(--radius-sm);">
            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; display: flex; gap: 0.5rem; align-items: center; border-radius: var(--radius-sm);">
            <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="borrow-wrapper" style="max-width: 100%;">
        <form action="" method="post" enctype="multipart/form-data">
            <input type="hidden" name="rating" id="rating_input" value="<?= htmlspecialchars($_POST['rating'] ?? '') ?>">
            
            <div class="form-group">
                <label for="jenis_feedback">Jenis Feedback <span style="color: red;">*</span></label>
                <select name="jenis_feedback" id="jenis_feedback" required>
                    <option value="">-- Pilih Jenis Feedback --</option>
                    <option value="saran" <?= (isset($_POST['jenis_feedback']) && $_POST['jenis_feedback'] === 'saran') ? 'selected' : '' ?>>Saran</option>
                    <option value="kritik" <?= (isset($_POST['jenis_feedback']) && $_POST['jenis_feedback'] === 'kritik') ? 'selected' : '' ?>>Kritik</option>
                    <option value="bug_report" <?= (isset($_POST['jenis_feedback']) && $_POST['jenis_feedback'] === 'bug_report') ? 'selected' : '' ?>>Bug Report</option>
                </select>
            </div>

            <div class="form-group">
                <label for="pesan">Deskripsi Pesan <span style="color: red;">*</span></label>
                <textarea name="pesan" id="pesan" rows="6" placeholder="Tuliskan masukan atau masalah yang Anda temui secara detail..." required><?= htmlspecialchars($_POST['pesan'] ?? '') ?></textarea>
                <small style="text-align: right; margin-top: 0.5rem; display: block; color: var(--color-text-light);">
                    Maksimal 500 kata. <span id="word-count">0</span> kata terisi.
                </small>
            </div>

            <div class="form-group">
                <label for="file_bukti">Unggah Bukti Pendukung (Opsional)</label>
                <input type="file" name="file_bukti" id="file_bukti" style="padding-top: 0.5rem; height: auto;">
                <small>Format yang didukung: Gambar (JPG, PNG) atau Dokumen PDF.</small>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <a href="profile.php" class="btn btn-secondary" style="text-decoration: none;"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                <button type="submit" class="vu-btn-gold" style="border: none; flex: 1; font-family: var(--font-sans); font-size: 0.95rem;"><i class="fa-solid fa-paper-plane"></i> Kirim Feedback</button>
            </div>

        </form>
    </div>

</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('pesan');
    const wordCountSpan = document.getElementById('word-count');

    function updateWordCount() {
        const text = textarea.value.trim();
        const words = text ? text.split(/\s+/) : [];
        wordCountSpan.textContent = words.length;
        
        if (words.length > 500) {
            wordCountSpan.style.color = 'red';
            wordCountSpan.style.fontWeight = 'bold';
        } else {
            wordCountSpan.style.color = 'inherit';
            wordCountSpan.style.fontWeight = 'normal';
        }
    }

    textarea.addEventListener('input', updateWordCount);
    updateWordCount(); // Initial count
});
</script>

<?php if ($show_rating_popup): ?>
<div id="ratingModalOverlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
    <div style="background: white; padding: 2.5rem; border-radius: var(--radius-lg); text-align: center; max-width: 450px; width: 90%; box-shadow: var(--shadow-lg);">
        <h2 style="margin-top: 0; margin-bottom: 0.5rem; color: var(--color-text-dark);">Seberapa Puas Anda?</h2>
        <p style="color: var(--color-text-light); margin-bottom: 2rem;">Beri rating untuk layanan Perpustakaan sebelum mengisi formulir feedback.</p>
        <div class="star-rating" style="display: flex; justify-content: center; gap: 0.75rem; font-size: 3rem; color: #e5e7eb; cursor: pointer;">
            <i class="fa-solid fa-star" data-rating="1"></i>
            <i class="fa-solid fa-star" data-rating="2"></i>
            <i class="fa-solid fa-star" data-rating="3"></i>
            <i class="fa-solid fa-star" data-rating="4"></i>
            <i class="fa-solid fa-star" data-rating="5"></i>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('.star-rating i');
    const ratingInput = document.getElementById('rating_input');
    const overlay = document.getElementById('ratingModalOverlay');

    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            const val = parseInt(this.getAttribute('data-rating'));
            stars.forEach(s => {
                if (parseInt(s.getAttribute('data-rating')) <= val) {
                    s.style.color = '#f59e0b';
                } else {
                    s.style.color = '#e5e7eb';
                }
            });
        });

        star.addEventListener('mouseout', function() {
            // We do not revert if they mouseout before clicking, just let them be gray or maintain state
            // It's cleaner to let the hover state persist until clicked, or revert all to gray
            stars.forEach(s => {
                s.style.color = '#e5e7eb';
            });
        });

        star.addEventListener('click', function() {
            const val = parseInt(this.getAttribute('data-rating'));
            ratingInput.value = val;
            stars.forEach(s => {
                if (parseInt(s.getAttribute('data-rating')) <= val) {
                    s.style.color = '#f59e0b';
                } else {
                    s.style.color = '#e5e7eb';
                }
            });
            // fade out modal
            overlay.style.opacity = '0';
            setTimeout(() => { overlay.style.display = 'none'; }, 300);
        });
    });
});
</script>
<style>
#ratingModalOverlay {
    transition: opacity 0.3s ease;
}
.star-rating i {
    transition: color 0.2s ease, transform 0.2s ease;
}
.star-rating i:hover {
    transform: scale(1.15);
}
</style>
<?php endif; ?>

</body>
</html>
