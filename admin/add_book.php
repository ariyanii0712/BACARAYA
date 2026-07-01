<?php

require 'auth.php';
include 'header.php';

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
    $stock_available = $stock_total;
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

    // Handle Cover Upload
    $cover_image_path = null;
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
                $cover_image_path = 'uploads/covers/' . $new_file_name;
            } else {
                $message = "Gagal mengunggah cover.";
            }
        }
    }

    // Handle EPUB Upload
    $epub_file_path = null;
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
                    $epub_file_path = 'uploads/epubs/' . $new_epub_name;
                } else {
                    $message = "Gagal mengunggah file ebook.";
                }
            }
        } else {
            $message = "File EPUB wajib diunggah untuk kategori E-Book.";
        }
    }

    // Handle Audiobook File Upload
    $audio_file_path = null;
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
                    $audio_file_path = 'uploads/audiobooks/' . $new_audio_name;
                } else {
                    $message = "Gagal mengunggah file audiobook.";
                }
            }
        } else {
            $message = "File Audiobook wajib diunggah untuk kategori Audiobook.";
        }
    }

    if (empty($message)) {
        $stmt = $conn->prepare("
            INSERT INTO books
            (
                media_type,
                nomor_panggil,
                judul,
                tahun,
                pengarang,
                penerbit,
                isbn,
                durasi,
                dimensi_buku,
                department_id,
                stock_total,
                stock_available,
                status,
                cover_image,
                epub_file,
                audio_file,
                external_link,
                synopsis,
                bahasa,
                subjek
            )
            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmt->bind_param(
            "sssssssssiisssssssss",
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
            $subjek
        );

        if($stmt->execute())
        {
            header("Location: books.php");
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

    <h1>Tambah Koleksi Baru</h1>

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
                    <option value="physical">Buku Fisik</option>
                    <option value="ebook">E-Book (Digital)</option>
                    <option value="audiobook">Audiobook</option>
                    <option value="audiovisual">Film (Audiovisual)</option>
                </select>
            </div>

            <div class="form-group" id="nomor_panggil_group" style="margin-bottom: 0;">
                <label id="nomor_panggil_label">Nomor Panggil</label>
                <input type="text" name="nomor_panggil" id="nomor_panggil" placeholder="Contoh: 305 CAL h">
            </div>

            <div class="form-group" id="judul_group" style="margin-bottom: 0; grid-column: span 2;">
                <label id="judul_label">Judul Buku</label>
                <input type="text" name="judul" required placeholder="Masukkan judul buku">
            </div>

            <div class="form-group" id="tahun_group" style="margin-bottom: 0;">
                <label id="tahun_label">Tahun Rilis</label>
                <input type="number" name="tahun" min="1500" max="<?= date('Y') ?>" placeholder="Contoh: 2024">
            </div>

            <div class="form-group" id="pengarang_group" style="margin-bottom: 0;">
                <label id="pengarang_label">Pengarang</label>
                <input type="text" name="pengarang" placeholder="Masukkan nama pengarang">
            </div>



            <div class="form-group" id="penerbit_group" style="margin-bottom: 0;">
                <label id="penerbit_label">Penerbitan</label>
                <input type="text" name="penerbit" placeholder="Contoh: Erlangga (2024)">
            </div>

            <div class="form-group" id="isbn_group" style="margin-bottom: 0;">
                <label id="isbn_label">ISBN</label>
                <input type="text" name="isbn" placeholder="Contoh: 978-602-...">
            </div>

            <div class="form-group" id="durasi_group" style="margin-bottom: 0; display: none;">
                <label id="durasi_label">Jumlah Durasi</label>
                <input type="text" name="durasi" id="durasi" placeholder="Contoh: 2 jam 30 menit">
            </div>

            <div class="form-group" id="halaman_group" style="margin-bottom: 0;">
                <label id="halaman_label">Halaman</label>
                <input type="number" name="halaman" placeholder="Contoh: 300">
            </div>

            <div class="form-group" id="dimensi_buku_group" style="margin-bottom: 0;">
                <label id="dimensi_buku_label">Deskripsi Fisik</label>
                <input type="text" name="dimensi_buku" placeholder="Contoh: 23 cm">
            </div>

            <div class="form-group" id="bahasa_group" style="margin-bottom: 0; display: none;">
                <label id="bahasa_label">Bahasa</label>
                <input type="text" name="bahasa" id="bahasa" placeholder="Contoh: Indonesia, Inggris">
            </div>

            <div class="form-group" id="subjek_group" style="margin-bottom: 0; display: none;">
                <label id="subjek_label">Subjek</label>
                <input type="text" name="subjek" id="subjek" placeholder="Contoh: Pemrograman, Fiksi">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Kepemilikan</label>
                <select name="department_id" required>
                    <option value="">-- Pilih Kepemilikan --</option>
                    <?php 
                    $departments->data_seek(0);
                    while($department = $departments->fetch_assoc()): 
                    ?>
                        <option value="<?= $department['id'] ?>">
                            <?= htmlspecialchars($department['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group" id="stock_group" style="margin-bottom: 0;">
                <label id="stock_label">Total Stok</label>
                <input type="number" name="stock_total" id="stock_total" value="1" min="1" required>
            </div>

            <div class="form-group" id="epub_file_group" style="margin-bottom: 0; display: none;">
                <label id="epub_file_label">File EPUB</label>
                <input type="file" name="epub_file" id="epub_file" accept=".epub" style="padding-top: 8px;">
                <small>Format: EPUB. Maksimal 20MB.</small>
            </div>

            <div class="form-group" id="audio_file_group" style="margin-bottom: 0; display: none;">
                <label id="audio_file_label">File Audiobook</label>
                <input type="file" name="audio_file" id="audio_file" accept=".mp3,.m4a,.m4b,.mp4a,.mp4b" style="padding-top: 8px;">
                <small>Format: MP3, M4A, M4B, MP4A, MP4B. Maksimal 100MB.</small>
            </div>

            <div class="form-group" id="external_link_group" style="margin-bottom: 0; grid-column: span 2; display: none;">
                <label id="external_link_label">Link Eksternal Film</label>
                <input type="url" name="external_link" id="external_link" placeholder="Contoh: https://www.youtube.com/watch?v=...">
            </div>

            <div class="form-group" id="synopsis_group" style="margin-bottom: 0; grid-column: span 2; display: none;">
                <label id="synopsis_label">Sinopsis E-Book</label>
                <textarea name="synopsis" id="synopsis" rows="4" placeholder="Masukkan sinopsis..."></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label id="status_label">Status Koleksi</label>
                <select name="status">
                    <option value="available">Tersedia</option>
                    <option value="maintenance">Diperbaiki</option>
                    <option value="lost">Hilang</option>
                    <option value="archived">Diarsipkan</option>
                </select>
            </div>

            <div class="form-group" id="cover_image_group" style="margin-bottom: 0; grid-column: span 2;">
                <label id="cover_image_label">Cover Buku</label>
                <input type="file" name="cover_image" accept="image/*" style="padding-top: 8px;">
                <small id="cover_helper">Format: JPG, JPEG, PNG. Maksimal 2MB.</small>
            </div>
        </div>

        <button class="btn" id="submit_btn" type="submit" name="save" style="width: 100%; height: 46px; margin-top: 2rem;">
            Tambah Koleksi Baru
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
            $('#halaman_group').hide();
            $('#penerbit_group').show();
            $('#isbn_group').show();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').show();
            $('#epub_file').attr('required', 'required');
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group').show();
            $('#stock_total').attr('required', 'required');
            
            // Labels
            $('#judul_label').text('Judul E-Book');
            $('input[name="judul"]').attr('placeholder', 'Masukkan judul ebook');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Cover E-Book');
            $('#synopsis_label').text('Sinopsis E-Book');
            $('#submit_btn').text('Tambah E-Book Baru');
        } else if (mediaType === 'audiobook') {
            $('#tahun_group').hide();
            $('#nomor_panggil_group').hide();
            $('#nomor_panggil').removeAttr('required');
            $('#dimensi_buku_group').hide();
            $('#halaman_group').hide();
            $('#penerbit_group').hide();
            $('#isbn_group').hide();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            
            $('#durasi_group').show();
            $('#audio_file_group').show();
            $('#audio_file').attr('required', 'required');
            
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group').show();
            $('#stock_total').attr('required', 'required');
            
            // Labels
            $('#judul_label').text('Judul Audiobook');
            $('input[name="judul"]').attr('placeholder', 'Masukkan judul audiobook');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Cover Audiobook');
            $('#synopsis_label').text('Sinopsis Audiobook');
            $('#submit_btn').text('Tambah Audiobook Baru');
        } else if (mediaType === 'audiovisual') {
            $('#tahun_group').show();
            $('#nomor_panggil_group').hide();
            $('#nomor_panggil').removeAttr('required');
            $('#dimensi_buku_group').hide();
            $('#halaman_group').hide();
            $('#penerbit_group').hide();
            $('#isbn_group').hide();
            
            $('#bahasa_group').hide();
            $('#subjek_group').hide();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            $('#external_link_group').show();
            $('#external_link').attr('required', 'required');
            
            $('#synopsis_group').show();
            $('#stock_group').hide();
            $('#stock_total').removeAttr('required');
            
            // Labels
            $('#judul_label').text('Judul Film');
            $('input[name="judul"]').attr('placeholder', 'Masukkan judul film');
            $('#tahun_label').text('Tahun Rilis');
            $('#pengarang_label').text('Sutradara');
            $('#cover_image_label').text('Poster Film');
            $('#cover_helper').text('Format: JPG, JPEG, PNG. Maksimal 2MB.');
            $('#synopsis_label').text('Sinopsis Film');
            $('#submit_btn').text('Tambah Film Baru');
        } else {
            $('#tahun_group').hide();
            $('#nomor_panggil_group').show();
            $('#nomor_panggil').attr('required', 'required');
            $('#dimensi_buku_group').show();
            $('#halaman_group').show();
            $('#penerbit_group').show();
            $('#isbn_group').show();
            
            $('#bahasa_group').show();
            $('#subjek_group').show();
            
            $('#epub_file_group').hide();
            $('#epub_file').removeAttr('required');
            $('#external_link_group').hide();
            $('#external_link').removeAttr('required');
            
            $('#synopsis_group').show();
            $('#stock_group').show();
            $('#stock_total').attr('required', 'required');
            
            // Labels
            $('#judul_label').text('Judul Buku');
            $('input[name="judul"]').attr('placeholder', 'Masukkan judul buku');
            $('#tahun_label').text('Tahun Terbit');
            $('#pengarang_label').text('Pengarang');
            $('#cover_image_label').text('Cover Buku');
            $('#synopsis_label').text('Sinopsis Buku');
            $('#submit_btn').text('Tambah Buku Baru');
        }
    }
    
    $('#media_type').change(toggleFields);
    toggleFields();
});
</script>
<?php include 'footer.php'; ?>