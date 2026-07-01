<?php
require 'auth.php';
include 'header.php';

$id = (int)$_GET['id'];

$member = $conn->query("SELECT * FROM members WHERE id = $id")->fetch_assoc();
if (!$member) {
    die("Anggota tidak ditemukan.");
}

$message = '';
$status = '';

if (isset($_POST['save'])) {
    $student_id = trim($_POST['student_id']);
    $nama = trim($_POST['nama']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    if (empty($student_id) || empty($nama)) {
        $message = "NIM dan Nama wajib diisi!";
        $status = "error";
    } else {
        // Check duplicate NIM except self
        $stmt = $conn->prepare("SELECT id FROM members WHERE student_id = ? AND id != ?");
        $stmt->bind_param("si", $student_id, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $message = "NIM sudah terdaftar pada anggota lain!";
            $status = "error";
        } else {
            $stmt = $conn->prepare("UPDATE members SET student_id = ?, nama = ?, phone = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $student_id, $nama, $phone, $email, $id);
            if ($stmt->execute()) {
                header("Location: member_detail.php?id=" . $id);
                exit;
            } else {
                $message = "Gagal memperbarui anggota: " . $stmt->error;
                $status = "error";
            }
        }
    }
}
?>

<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="member_detail.php?id=<?= $id ?>" class="btn btn-secondary">&larr; Batal</a>
    </div>

    <h1>Edit Anggota</h1>

    <?php if (!empty($message)): ?>
        <div class="alert alert-danger" style="max-width: 650px;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="borrow-wrapper">
        <div class="form-group">
            <label>NIM (Nomor Induk Mahasiswa)</label>
            <input type="text" name="student_id" value="<?= htmlspecialchars($member['student_id']) ?>" required>
        </div>

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" value="<?= htmlspecialchars($member['nama']) ?>" required>
        </div>

        <div class="form-group">
            <label>No HP / Telepon</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($member['phone']) ?>">
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>">
        </div>

        <button class="btn" name="save" style="width: 100%; height: 46px;">
            Simpan Perubahan
        </button>
    </form>
</div>

<?php include 'footer.php'; ?>
