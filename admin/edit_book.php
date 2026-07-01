<?php

require 'auth.php';
include 'header.php';

$id = (int)$_GET['id'];

$bookStmt = $conn->prepare("
    SELECT *
    FROM books
    WHERE id = ?
");

$bookStmt->bind_param("i", $id);
$bookStmt->execute();

$book = $bookStmt->get_result()->fetch_assoc();

if(!$book)
{
    die("Book not found.");
}

$departments = $conn->query("
    SELECT *
    FROM departments
    ORDER BY name
");

if(!$departments)
{
    die(
        "Failed to load departments: "
        . $conn->error
    );
}

$message = '';

if(isset($_POST['save']))
{
    $media_type = $_POST['media_type'] ?? 'physical';
    $nomor_panggil = trim($_POST['nomor_panggil']);
    $judul = trim($_POST['judul']);
    $tahun = trim($_POST['tahun']);
    $tahun = ($tahun === '') ? null : $tahun;
    $pengarang = trim($_POST['pengarang']);
    $pengarang = ($pengarang === '') ? null : $pengarang;
    $penerbit = trim($_POST['penerbit']);
    $isbn = trim($_POST['isbn']);
    $durasi = isset($_POST['durasi']) ? trim($_POST['durasi']) : '';
    $durasi = ($durasi === '') ? null : $durasi;
    $dimensi_buku = trim($_POST['dimensi_buku']);

    $department_id = (int)$_POST['department_id'];

    $stock_total = (int)$_POST['stock_total'];
    $borrowedCount = $book['stock_total'] - $book['stock_available'];
    $stock_available = max(0, $stock_total - $borrowedCount);
    $synopsis = isset($_POST['synopsis']) ? trim($_POST['synopsis']) : '';
    $bahasa = isset($_POST['bahasa']) ? trim($_POST['bahasa']) : '';
    $subjek = isset($_POST['subjek']) ? trim($_POST['subjek']) : '';
    $external_link = null;

    if ($media_type === 'ebook') {
        $nomor_panggil = '';
        $dimensi_buku = '';
    } elseif ($media_type === 'audiobook') {
        $nomor_panggil = '';
        $dimensi_buku = '';
        $penerbit = '';
        $isbn = '';
        $external_link = null;
    } elseif ($media_type === 'audiovisual') {
        $nomor_panggil = '';
        $dimensi_buku = '';
        $stock_total = 0;
        $stock_available = 0;
        $penerbit = '';
        $isbn = '';
        $bahasa = '';
        $subjek = '';
        $external_link = trim($_POST['external_link']);
    } else {
        // Physical book
    }

    $status = $_POST['status'];

    // Handle Cover Update
    $cover_image_path = $book['cover_image'];
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['cover_image']['tmp_name'];
        $file_name = $_FILES['cover_image']['name'];
        $file_size = $_FILES['cover_image']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png'];
        if (!in_array($file_ext, $allowed_exts)) {
            $message = "Format gambar harus berupa JPG, JPEG, atau PNG.";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $message = "Ukuran gambar tidak boleh melebihi 2MB.";
        } else {
            $new_file_name = uniqid('cover_', true) . '.' . $file_ext;
            $upload_dir = '../uploads/covers/';
            
            // Check if upload dir exists, if not create it
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                // Delete old cover file if exists
                if (!empty($book['cover_image']) && file_exists('../' . $book['cover_image'])) {
                    unlink('../' . $book['cover_image']);
                }
                $cover_image_path = 'uploads/covers/' . $new_file_name;
            } else {
                $message = "Gagal mengunggah cover buku.";
            }
        }
    }

    // Handle EPUB Update
    $epub_file_path = $book['epub_file'];
    if (empty($message) && $media_type === 'ebook') {
        if (isset($_FILES['epub_file']) && $_FILES['epub_file']['error'] == UPLOAD_ERR_OK) {
            $epub_tmp = $_FILES['epub_file']['tmp_name'];
            $epub_name = $_FILES['epub_file']['name'];
            $epub_size = $_FILES['epub_file']['size'];
            $epub_ext = strtolower(pathinfo($epub_name, PATHINFO_EXTENSION));
            
            if ($epub_ext !== 'epub') {
                $message = "Format file ebook harus berupa EPUB.";
            } elseif ($epub_size > 20 * 1024 * 1024) { // 20MB limit
                $message = "Ukuran file ebook tidak boleh melebihi 20MB.";
            } else {
                $new_epub_name = uniqid('ebook_', true) . '.epub';
                $epub_dir = '../uploads/epubs/';
                
                // Check if upload dir exists, if not create it
                if (!is_dir($epub_dir)) {
                    mkdir($epub_dir, 0777, true);
                }
                
                if (move_uploaded_file($epub_tmp, $epub_dir . $new_epub_name)) {
                    // Delete old epub file if exists
                    if (!empty($book['epub_file']) && file_exists('../' . $book['epub_file'])) {
                        unlink('../' . $book['epub_file']);
                    }
                    $epub_file_path = 'uploads/epubs/' . $new_epub_name;
                } else {
                    $message = "Gagal mengunggah file ebook.";
                }
            }
        }
    }

    // Handle Audiobook Update
    $audio_file_path = $book['audio_file'];
    if (empty($message) && $media_type === 'audiobook') {
        if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == UPLOAD_ERR_OK) {
            $audio_tmp = $_FILES['audio_file']['tmp_name'];
            $audio_name = $_FILES['audio_file']['name'];
            $audio_size = $_FILES['audio_file']['size'];
            $audio_ext = strtolower(pathinfo($audio_name, PATHINFO_EXTENSION));
            
            $allowed_audio_exts = ['mp3', 'm4a', 'm4b', 'mp4a', 'mp4b'];
            if (!in_array($audio_ext, $allowed_audio_exts)) {
                $message = "Format file audiobook harus berupa MP3, M4A, M4B, MP4A, atau MP4B.";
            } elseif ($audio_size > 100 * 1024 * 1024) { // 100MB limit
                $message = "Ukuran file audiobook tidak boleh melebihi 100MB.";
            } else {
                $new_audio_name = uniqid('audiobook_', true) . '.' . $audio_ext;
                $audio_dir = '../uploads/audiobooks/';
                
                if (!is_dir($audio_dir)) {
                    mkdir($audio_dir, 0777, true);
                }
                
                if (move_uploaded_file($audio_tmp, $audio_dir . $new_audio_name)) {
                    // Delete old audiobook file if exists
                    if (!empty($book['audio_file']) && file_exists('../' . $book['audio_file'])) {
                        unlink('../' . $book['audio_file']);
                    }
                    $audio_file_path = 'uploads/audiobooks/' . $new_audio_name;
                } else {
                    $message = "Gagal mengunggah file audiobook.";
                }
            }
        }
    }

    if (empty($message)) {
        $stmt = $conn->prepare("
            UPDATE books
            SET
                media_type = ?,
                nomor_panggil = ?,
                judul = ?,
                tahun = ?,
                pengarang = ?,
                penerbit = ?,
                isbn = ?,
                durasi = ?,
                dimensi_buku = ?,
                department_id = ?,
                stock_total = ?,
                stock_available = ?,
                status = ?,
                cover_image = ?,
                epub_file = ?,
                audio_file = ?,
                external_link = ?,
                synopsis = ?,
                bahasa = ?,
                subjek = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "sssssssssiisssssssssi",
            $media_type,
            $nomor_panggil,
            $judul,
            $tahun,
            $pengarang,
            $penerbit,
            $isbn,
            $durasi,
            $dimensi_buku,
            $department_id,
            $stock_total,
            $stock_available,
            $status,
            $cover_image_path,
            $epub_file_path,
            $audio_file_path,
            $external_link,
            $synopsis,
            $bahasa,
            $subjek,
            $id
        );

        if($stmt->execute())
        {
            header("Location: books.php?success=updated");
            exit;
        }
        else
        {
            $message = $stmt->error;
        }
    }
}
?>

<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="books.php" class="btn btn-secondary">&larr; Kembali</a>
    </div>

    <h1>Edit Koleksi</h1>

    <?php if(!empty($message)): ?>
        <div class="alert alert-danger" style="max-width: 650px;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="borrow-wrapper" style="max-width: 750px;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            
            <div class="form-group" style="margin-bottom: 0;">
                <label>Tipe Media</label>
                <select name="media_type" id="media_type" required>
                    <option value="physical" <?= $book['media_type'] === 'physical' ? 'selected' : '' ?>>Buku Fisik</option>
                    <option value="ebook" <?= $book['media_type'] === 'ebook' ? 'selected' : '' ?>>E-Book (Digital)</option>
                    <option value="audiobook" <?= $book['media_type'] === 'audiobook' ? 'selected' : '' ?>>Audiobook</option>
                    <option value="audiovisual" <?= $book['media_type'] === 'audiovisual' ? 'selected' : '' ?>>Film (Audiovisual)</option>
                </select>
            </div>

            <div class="form-group" id="nomor_panggil_group" style="margin-bottom: 0;">
                <label id="nomor_panggil_label">Nomor Panggil</label>
                <input type="text" name="nomor_panggil" id="nomor_panggil" value="<?= htmlspecialchars($book['nomor_panggil']) ?>">
            </div>

            <div class="form-group" id="judul_group" style="margin-bottom: 0; grid-column: span 2;">
                <label id="judul_label">Judul Buku</label>
                <input type="text" name="judul" value="<?= htmlspecialchars($book['judul']) ?>" required>
            </div>

            <div class="form-group" id="tahun_group" style="margin-bottom: 0;">
                <label id="tahun_label">Tahun Rilis</label>
                <input type="number" name="tahun" min="1500" max="<?= date('Y') ?>" value="<?= htmlspecialchars($book['tahun']) ?>">
            </div>

            <div class="form-group" id="pengarang_group" style="margin-bottom: 0;">
                <label id="pengarang_label">Pengarang</label>
                <input type="text" name="pengarang" value="<?= htmlspecialchars($book['pengarang']) ?>">
            </div>



            <div class="form-group" id="penerbit_group" style="margin-bottom: 0;">
                <label id="penerbit_label">Penerbitan</label>
                <input type="text" name="penerbit" value="<?= htmlspecialchars($book['penerbit']) ?>" placeholder="Contoh: Erlangga (2024)">
            </div>

            <div class="form-group" id="isbn_group" style="margin-bottom: 0;">
                <label id="isbn_label">ISBN</label>
                <input type="text" name="isbn" value="<?= htmlspecialchars($book['isbn']) ?>">
            </div>

            <div class="form-group" id="durasi_group" style="margin-bottom: 0; display: none;">
                <label id="durasi_label">Jumlah Durasi</label>
                <input type="text" name="durasi" id="durasi" value="<?= htmlspecialchars($book['durasi']) ?>" placeholder="Contoh: 2 jam 30 menit">
            </div>

            <div class="form-group" id="dimensi_buku_group" style="margin-bottom: 0;">
                <label id="dimensi_buku_label">Deskripsi Fisik</label>
                <input type="text" name="dimensi_buku" value="<?= htmlspecialchars($book['dimensi_buku']) ?>" placeholder="Contoh: XIV,134 p. ; 22 cm">
            </div>

            <div class="form-group" id="bahasa_group" style="margin-bottom: 0; display: none;">
                <label id="bahasa_label">Bahasa</label>
                <input type="text" name="bahasa" id="bahasa" value="<?= htmlspecialchars($book['bahasa'] ?? '') ?>" placeholder="Contoh: Indonesia, Inggris">
            </div>

            <div class="form-group" id="subjek_group" style="margin-bottom: 0; display: none;">
                <label id="subjek_label">Subjek</label>
                <input type="text" name="subjek" id="subjek" value="<?= htmlspecialchars($book['subjek'] ?? '') ?>" placeholder="Contoh: Pemrograman, Fiksi">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Kepemilikan</label>
                <select name="department_id" required>
                    <?php 
                    $departments->data_seek(0);
                    while($department = $departments->fetch_assoc()): 
                    ?>
                        <option value="<?= $department['id'] ?>" <?= $department['id'] == $book['department_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($department['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group" id="stock_group_total" style="margin-bottom: 0;">
                <label id="stock_label">Total Stok</label>
                <input type="number" name="stock_total" id="stock_total" value="<?= $book['stock_total'] ?>" min="1" required>
            </div>

            <div class="form-group" id="stock_group_available" style="margin-bottom: 0;">
                <label>Stok Tersedia (Dihitung Otomatis)</label>
                <input type="number" value="<?= $book['stock_available'] ?>" disabled>
            </div>

            <div class="form-group" id="epub_file_group" style="margin-bottom: 0; display: none;">
                <label id="epub_file_label">File EPUB</label>
                <input type="file" name="epub_file" id="epub_file" accept=".epub" style="padding-top: 8px;">
                <small>Format: EPUB. Maksimal 20MB. Biarkan kosong jika tidak ingin mengubah.</small>
                <?php if (!empty($book['epub_file'])): ?>
                    <p style="margin-top: 0.35rem; font-size: 0.85rem;">
                        <a href="../<?= htmlspecialchars($book['epub_file']) ?>" target="_blank" style="color: var(--vu-blue); font-weight: bold;">
                            <i class="fa-solid fa-file-arrow-down"></i> Unduh EPUB Saat Ini
                        </a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group" id="audio_file_group" style="margin-bottom: 0; display: none;">
                <label id="audio_file_label">File Audiobook</label>
                <input type="file" name="audio_file" id="audio_file" accept=".mp3,.m4a,.m4b,.mp4a,.mp4b" style="padding-top: 8px;">
                <small>Format: MP3, M4A, M4B, MP4A, MP4B. Maksimal 100MB. Biarkan kosong jika tidak ingin mengubah.</small>
                <?php if (!empty($book['audio_file'])): ?>
                    <p style="margin-top: 0.35rem; font-size: 0.85rem;">
                        <a href="../<?= htmlspecialchars($book['audio_file']) ?>" target="_blank" style="color: var(--vu-blue); font-weight: bold;">
                            <i class="fa-solid fa-file-arrow-down"></i> Unduh Audiobook Saat Ini
                        </a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group" id="external_link_group" style="margin-bottom: 0; grid-column: span 2; display: none;">
                <label id="external_link_label">Link Eksternal Film</label>
                <input type="url" name="external_link" id="external_link" value="<?= htmlspecialchars($book['external_link'] ?? '') ?>" placeholder="Contoh: https://www.youtube.com/watch?v=...">
            </div>

            <div class="form-group" id="synopsis_group" style="margin-bottom: 0; grid-column: span 2; display: none;">
                <label id="synopsis_label">Sinopsis E-Book</label>
                <textarea name="synopsis" id="synopsis" rows="4" placeholder="Masukkan sinopsis..."><?= htmlspecialchars($book['synopsis'] ?? '') ?></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label id="status_label">Status Koleksi</label>
                <select name="status">
                    <option value="available" <?= $book['status'] == 'available' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="maintenance" <?= $book['status'] == 'maintenance' ? 'selected' : '' ?>>Diperbaiki</option>
                    <option value="lost" <?= $book['status'] == 'lost' ? 'selected' : '' ?>>Hilang</option>
                    <option value="archived" <?= $book['status'] == 'archived' ? 'selected' : '' ?>>Diarsipkan</option>
                </select>
            </div>

            <div class="form-group" id="cover_image_group" style="margin-bottom: 0; display: flex; gap: 1rem; align-items: center; grid-column: span 2;">
                <?php if (!empty($book['cover_image'])): ?>
                    <img src="../<?= htmlspecialchars($book['cover_image']) ?>" alt="Cover" style="width: 70px; height: 100px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--color-border);">
                <?php else: ?>
                    <div style="width: 70px; height: 100px; display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); border-radius: var(--radius-sm); border: 1px dashed var(--color-text-light); color: var(--color-text-light); font-size: 0.75rem; text-align: center;">No Cover</div>
                <?php endif; ?>
                <div style="flex: 1;">
                    <label id="cover_image_label">Ganti Cover Buku</label>
                    <input type="file" name="cover_image" accept="image/*" style="padding-top: 8px;">
                    <small id="cover_helper">Format: JPG, JPEG, PNG. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.</small>
                </div>
            </div>
        </div>

        <button class="btn" id="submit_btn" type="submit" name="save" style="width: 100%; height: 46px; margin-top: 2rem;">
            Simpan Perubahan
        </button>
    </form>
</div>

<script>
$(document).ready(function() {
    function toggleFields() {
        var mediaType = $('#media_type').val();
        
        // Hide audiobook specific fields by default
        $('#durasi_group').hide();
        $('#audio_file_group').hide();
        $('#audio_file').removeAttr('required');

        if (mediaType === 'ebook') {
            $('#tahun_group').hide();
            $('#nomor_panggil_group').hide();
            $('#nomor_panggil').removeAttr('required');
            $('#dimensi_buku_group').hide();
            $('#penerbit_group').show();
            $('#isbn_group').show();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').show();
            // In edit mode, epub file is not strictly required if already uploaded
            <?php if (empty($book['epub_file'])): ?>
                $('#epub_file').attr('required', 'required');
            <?php else: ?>
                $('#epub_file').removeAttr('required');
            <?php endif; ?>
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group_total').show();
            $('#stock_total').attr('required', 'required');
            $('#stock_group_available').show();
            
            // Labels
            $('#judul_label').text('Judul E-Book');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Ganti Cover E-Book');
            $('#cover_helper').text('Format: JPG, JPEG, PNG. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.');
            $('#synopsis_label').text('Sinopsis E-Book');
            $('#submit_btn').text('Simpan Perubahan E-Book');
        } else if (mediaType === 'audiobook') {
            $('#tahun_group').hide();
            $('#nomor_panggil_group').hide();
            $('#nomor_panggil').removeAttr('required');
            $('#dimensi_buku_group').hide();
            $('#penerbit_group').hide();
            $('#isbn_group').hide();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            
            $('#durasi_group').show();
            $('#audio_file_group').show();
            // In edit mode, audiobook file is not strictly required if already uploaded
            <?php if (empty($book['audio_file'])): ?>
                $('#audio_file').attr('required', 'required');
            <?php else: ?>
                $('#audio_file').removeAttr('required');
            <?php endif; ?>
            
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group_total').show();
            $('#stock_total').attr('required', 'required');
            $('#stock_group_available').show();
            
            // Labels
            $('#judul_label').text('Judul Audiobook');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Ganti Cover Audiobook');
            $('#cover_helper').text('Format: JPG, JPEG, PNG. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.');
            $('#synopsis_label').text('Sinopsis Audiobook');
            $('#submit_btn').text('Simpan Perubahan Audiobook');
        } else if (mediaType === 'audiovisual') {
            $('#tahun_group').show();
            $('#nomor_panggil_group').hide();
            $('#nomor_panggil').removeAttr('required');
            $('#dimensi_buku_group').hide();
            $('#penerbit_group').hide();
            $('#isbn_group').hide();
            
            $('#bahasa_group').hide();
            $('#subjek_group').hide();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            $('#external_link_group').show();
            $('#external_link').attr('required', 'required');
            
            $('#synopsis_group').show();
            $('#stock_group_total').hide();
            $('#stock_total').removeAttr('required');
            $('#stock_group_available').hide();
            
            // Labels
            $('#judul_label').text('Judul Film');
            $('#tahun_label').text('Tahun Rilis');
            $('#pengarang_label').text('Sutradara');
            $('#cover_image_label').text('Ganti Poster Film');
            $('#cover_helper').text('Format: JPG, JPEG, PNG. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.');
            $('#synopsis_label').text('Sinopsis Film');
            $('#submit_btn').text('Simpan Perubahan Film');
        } else {
            $('#tahun_group').hide();
            $('#nomor_panggil_group').show();
            $('#nomor_panggil').attr('required', 'required');
            $('#dimensi_buku_group').show();
            $('#penerbit_group').show();
            $('#isbn_group').show();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group_total').show();
            $('#stock_total').attr('required', 'required');
            $('#stock_group_available').show();
            
            // Labels
            $('#judul_label').text('Judul Buku');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Ganti Cover Buku');
            $('#cover_helper').text('Format: JPG, JPEG, PNG. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.');
            $('#synopsis_label').text('Sinopsis Buku');
            $('#submit_btn').text('Simpan Perubahan');
        }
    }
    
    $('#media_type').change(toggleFields);
    toggleFields();
});
</script>
<?php include 'footer.php'; ?>