<?php
require 'auth.php';
include 'header.php';

$message = '';
$status = '';

// Add department
if (isset($_POST['add_dept'])) {
    $name = trim($_POST['name']);
    if (empty($name)) {
        $message = "Nama kepemilikan tidak boleh kosong!";
        $status = "error";
    } else {
        // Check duplicate
        $stmt = $conn->prepare("SELECT id FROM departments WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $message = "Kepemilikan dengan nama tersebut sudah ada!";
            $status = "error";
        } else {
            $stmt = $conn->prepare("INSERT INTO departments (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $message = "Kepemilikan berhasil ditambahkan.";
                $status = "success";
            } else {
                $message = "Gagal menambahkan: " . $stmt->error;
                $status = "error";
            }
        }
    }
}

// Delete department
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    // Check if books belong to department
    $check = $conn->query("SELECT COUNT(*) total FROM books WHERE department_id = $delete_id")->fetch_assoc();
    if ($check['total'] > 0) {
        $message = "Gagal menghapus! Kepemilikan ini masih memiliki " . $check['total'] . " buku. Pindahkan buku terlebih dahulu.";
        $status = "error";
    } else {
        $conn->query("DELETE FROM departments WHERE id = $delete_id");
        $message = "Kepemilikan berhasil dihapus.";
        $status = "success";
    }
}

// Fetch departments with book count
$result = $conn->query("
    SELECT 
        departments.*, 
        COUNT(books.id) total_books 
    FROM departments 
    LEFT JOIN books ON books.department_id = departments.id 
    GROUP BY departments.id 
    ORDER BY departments.name
");
?>

<div class="dashboard-wrapper">
    <h1>Manajemen Kepemilikan</h1>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; gap: 2.5rem; flex-wrap: wrap; align-items: flex-start; margin-top: 1.5rem;">
        
        <!-- Form to Add Department -->
        <div class="borrow-wrapper" style="flex: 1; min-width: 300px; max-width: 400px; padding: 1.5rem;">
            <h3>Tambah Kepemilikan Baru</h3>
            <br>
            <form method="post">
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label>Nama Kepemilikan</label>
                    <input type="text" name="name" required placeholder="Contoh: Ilmu Informasi dan Perpustakaan">
                </div>
                <button type="submit" name="add_dept" class="btn" style="width: 100%;">
                    Tambah Kepemilikan
                </button>
            </form>
        </div>

        <!-- Table displaying departments -->
        <div style="flex: 2; min-width: 450px;">
            <h3>Daftar Kepemilikan</h3>
            <br>
            <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kepemilikan</th>
                        <th>Jumlah Buku</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows == 0): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--color-text-light);">Belum ada data kepemilikan.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1;
                        while ($row = $result->fetch_assoc()): 
                        ?>
                            <tr>
                                <td style="width: 50px;"><?= $no++ ?></td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= $row['total_books'] ?> Buku</td>
                                <td><?= htmlspecialchars($row['created_at']) ?></td>
                                <td style="width: 100px;">
                                    <a href="departments.php?delete=<?= $row['id'] ?>" class="action-link delete" onclick="return confirm('Hapus kepemilikan ini?')" style="padding: 0.25rem 0.5rem;">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
