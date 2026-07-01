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

$member_id = $_SESSION['member_id'];
$member_nim = $_SESSION['member_nim'];

$message = '';
$status = '';

if (isset($_POST['submit_request'])) {
    $judul = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $format = $_POST['format'];
    $isbn = trim($_POST['isbn']);
    $alasan = trim($_POST['alasan']);

    if (empty($judul) || empty($penulis) || empty($format) || empty($alasan)) {
        $message = "Semua kolom wajib diisi kecuali ISBN!";
        $status = "danger";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO collection_requests (member_nim, judul, penulis, format, isbn, alasan, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->bind_param("ssssss", $member_nim, $judul, $penulis, $format, $isbn, $alasan);
        
        if ($stmt->execute()) {
            $message = "Request koleksi Anda berhasil dikirim";
            $status = "success";
        } else {
            $message = "Gagal mengirim request: " . $conn->error;
            $status = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Koleksi Baru - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <style>
        .autocomplete-suggestions {
            position: absolute;
            z-index: 1000;
            background: white;
            border: 1px solid var(--color-border);
            border-radius: var(--radius-sm);
            width: 100%;
            max-height: 200px;
            overflow-y: auto;
            box-shadow: var(--shadow-md);
            margin-top: 2px;
            display: none;
        }
        .autocomplete-suggestion {
            padding: 0.75rem 1rem;
            cursor: pointer;
            font-size: 0.9rem;
            color: var(--color-text);
            transition: background var(--transition-fast);
        }
        .autocomplete-suggestion:hover {
            background-color: var(--color-primary-bg);
            color: var(--color-accent);
        }
        .form-container {
            position: relative;
        }
    </style>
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
        <a href="my_requests.php" class="vu-btn-blue" style="font-weight: bold; border-radius: var(--radius-md); text-decoration: none; padding: 0.6rem 1.2rem; font-size: 0.9rem;"><i class="fa-solid fa-list-check"></i> Daftar Request Saya</a>
    </div>

    <div class="vu-section-header">
        <h2><i class="fa-solid fa-paper-plane"></i> Form Pengajuan Request Koleksi Baru</h2>
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-<?= $status == 'success' ? 'success' : 'danger' ?>" style="width: 100%; margin-top: 1rem; margin-bottom: 1rem; box-sizing: border-box;">
            <i class="fa-solid <?= $status == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="borrow-wrapper" style="max-width: 650px; width: 100%; margin: 1.5rem auto; padding: 2rem; background-color: white;">
        <p style="font-size: 0.9rem; color: var(--color-text-light); margin-bottom: 1.5rem;">
            Tidak dapat menemukan buku yang Anda cari di katalog? Ajukan request pembelian koleksi baru di bawah ini. Tim perpustakaan akan mengevaluasi usulan Anda.
        </p>

        <form method="post" id="requestForm" onsubmit="return confirmSubmit(event);" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="form-group form-container">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">NIM Pengaju</label>
                <input type="text" value="<?= htmlspecialchars($member_nim) ?>" readonly style="background-color: var(--color-primary-bg); color: var(--color-text-light); cursor: not-allowed; height: 44px; border-radius: var(--radius-sm);">
            </div>

            <div class="form-group form-container" style="position: relative;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Judul Koleksi *</label>
                <input type="text" name="judul" id="judulInput" required placeholder="Ketik judul buku yang diusulkan..." autocomplete="off" style="height: 44px; border-radius: var(--radius-sm);">
                <div id="judulSuggestions" class="autocomplete-suggestions"></div>
            </div>

            <div class="form-group form-container" style="position: relative;">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Penulis / Pengarang *</label>
                <input type="text" name="penulis" id="penulisInput" required placeholder="Masukkan nama penulis..." autocomplete="off" style="height: 44px; border-radius: var(--radius-sm);">
                <div id="penulisSuggestions" class="autocomplete-suggestions"></div>
            </div>

            <div class="form-group">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Format Koleksi *</label>
                <select name="format" required style="height: 44px; border-radius: var(--radius-sm);">
                    <option value="">-- Pilih Format --</option>
                    <option value="hardcopy">Buku Fisik (Hardcopy)</option>
                    <option value="ebook">E-Book (Digital)</option>
                    <option value="audiobook">Audiobook</option>
                </select>
            </div>

            <div class="form-group">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">ISBN (Opsional)</label>
                <input type="text" name="isbn" placeholder="Contoh: 978-602-0822-12-3" autocomplete="off" style="height: 44px; border-radius: var(--radius-sm);">
            </div>

            <div class="form-group">
                <label style="font-size: 0.75rem; font-weight: 800; color: var(--vu-navy-dark);">Alasan Pengajuan Koleksi *</label>
                <textarea name="alasan" required rows="4" placeholder="Jelaskan alasan mengapa buku ini penting untuk disediakan di perpustakaan..." style="border-radius: var(--radius-sm); padding: 0.75rem 1rem; border: 1px solid var(--color-border); font-family: var(--font-sans); font-size: 0.95rem; resize: vertical;"></textarea>
            </div>

            <button type="submit" name="submit_request" class="vu-btn-gold" style="width: 100%; height: 48px; border-radius: var(--radius-sm); border: none; justify-content: center; cursor: pointer;">
                <i class="fa-solid fa-paper-plane"></i> Kirim Permintaan
            </button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>

<script>
function confirmSubmit(event) {
    if (!confirm("Apakah Anda yakin ingin me-request koleksi ini?")) {
        event.preventDefault();
        return false;
    }
    return true;
}

$(document).ready(function() {
    // Autocomplete for Judul
    $('#judulInput').on('input', function() {
        var val = $(this).val();
        var $sugList = $('#judulSuggestions');
        
        if (val.length < 2) {
            $sugList.hide().empty();
            return;
        }
        
        $.getJSON('request_autocomplete.php', { field: 'judul', q: val }, function(data) {
            $sugList.empty();
            if (data.length > 0) {
                $.each(data, function(i, item) {
                    var formatText = item.format === 'ebook' ? 'E-Book' : (item.format === 'audiobook' ? 'Audiobook' : 'Buku Fisik');
                    var display = item.judul + ' (oleh ' + item.penulis + ' - ' + formatText + ')';
                    var $div = $('<div class="autocomplete-suggestion"></div>').text(display);
                    $div.on('click', function() {
                        $('#judulInput').val(item.judul);
                        $('#penulisInput').val(item.penulis);
                        $('select[name="format"]').val(item.format);
                        $('input[name="isbn"]').val(item.isbn || '');
                        $sugList.hide().empty();
                    });
                    $sugList.append($div);
                });
                $sugList.show();
            } else {
                $sugList.hide();
            }
        });
    });

    // Autocomplete for Penulis
    $('#penulisInput').on('input', function() {
        var val = $(this).val();
        var $sugList = $('#penulisSuggestions');
        
        if (val.length < 2) {
            $sugList.hide().empty();
            return;
        }
        
        $.getJSON('request_autocomplete.php', { field: 'penulis', q: val }, function(data) {
            $sugList.empty();
            if (data.length > 0) {
                $.each(data, function(i, item) {
                    var $div = $('<div class="autocomplete-suggestion"></div>').text(item.penulis);
                    $div.on('click', function() {
                        $('#penulisInput').val(item.penulis);
                        $sugList.hide().empty();
                    });
                    $sugList.append($div);
                });
                $sugList.show();
            } else {
                $sugList.hide();
            }
        });
    });

    // Hide suggestion lists on clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#judulInput, #judulSuggestions').length) {
            $('#judulSuggestions').hide();
        }
        if (!$(e.target).closest('#penulisInput, #penulisSuggestions').length) {
            $('#penulisSuggestions').hide();
        }
    });
});
</script>
</body>
</html>
