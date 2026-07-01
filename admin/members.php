<?php

require 'auth.php';

include 'header.php';

$search = $_GET['search'] ?? '';
$where = "";
if (!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $where = "WHERE student_id LIKE '%$search_safe%' OR nama LIKE '%$search_safe%' OR phone LIKE '%$search_safe%' OR email LIKE '%$search_safe%'";
}

$result = $conn->query("
SELECT *
FROM members
$where
ORDER BY nama
");
?>
<div class="dashboard-wrapper">
    <?php if (isset($_GET['success']) && $_GET['success'] == 'deleted'): ?>
        <div class="alert alert-success">
            Anggota berhasil dihapus.
        </div>
    <?php endif; ?>

    <h1>Daftar Anggota</h1>

    <div class="actions-panel">
        <a href="add_member.php" class="btn">Tambah Anggota</a>
    </div>

    <!-- Search Bar -->
    <div class="searchbar">
        <form method="get">
            <input type="text" name="search" placeholder="Cari berdasarkan NIM, Nama, HP, atau Email..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Cari</button>
            <?php if (!empty($search)): ?>
                <a href="members.php" class="btn btn-secondary" style="height: 50px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama Anggota</th>
                <th>No HP</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: var(--color-text-light);">Tidak ada data anggota.</td>
                </tr>
            <?php else: ?>
                <?php while($member = $result->fetch_assoc()): ?>
                    <tr class="clickable-row">
                        <td><?= htmlspecialchars($member['student_id']) ?></td>
                        <td>
                            <a href="member_detail.php?id=<?= $member['id'] ?>" class="row-link" style="font-weight: 600;">
                                <?= htmlspecialchars($member['nama']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($member['phone'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($member['email'] ?: '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include 'footer.php'; ?>