<?php

require 'auth.php';

include 'header.php';

if(isset($_POST['save'])){

    $student_id = $_POST['student_id'];
    $nama = $_POST['nama'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];

    $stmt = $conn->prepare("
    INSERT INTO members
    (
        student_id,
        nama,
        phone,
        email
    )
    VALUES
    (?,?,?,?)
    ");

    $stmt->bind_param(
        "ssss",
        $student_id,
        $nama,
        $phone,
        $email
    );

    $stmt->execute();

    header("Location: members.php");
    exit;
}
?>
<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="members.php" class="btn btn-secondary">&larr; Kembali</a>
    </div>

    <h1>Tambah Anggota</h1>

    <form method="post" class="borrow-wrapper">
        <div class="form-group">
            <label>NIM (Nomor Induk Mahasiswa)</label>
            <input type="text" name="student_id" required placeholder="Masukkan NIM">
        </div>

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" required placeholder="Masukkan nama lengkap">
        </div>

        <div class="form-group">
            <label>No HP / Telepon</label>
            <input type="text" name="phone" placeholder="Contoh: 08123456789">
        </div>

        <div class="form-group">
            <label>Alamat Email</label>
            <input type="email" name="email" placeholder="Contoh: nama@domain.com">
        </div>

        <button class="btn" name="save" style="width: 100%; height: 46px; margin-top: 0.5rem;">
            Tambah Anggota Baru
        </button>
    </form>
</div>
<?php include 'footer.php'; ?>