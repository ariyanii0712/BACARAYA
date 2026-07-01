<?php

require 'auth.php';

include 'header.php';

$id = (int)$_GET['id'];

$member = $conn->query("
SELECT *
FROM members
WHERE id = $id
")->fetch_assoc();

if(!$member){
    die("Member not found");
}
?>

<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="members.php" class="btn btn-secondary">&larr; Kembali</a>
        <a href="edit_member.php?id=<?= $member['id'] ?>" class="btn">Edit Anggota</a>
        <a href="delete_member.php?id=<?= $member['id'] ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus anggota ini?')">Hapus Anggota</a>
    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] == 'has_active_loans'): ?>
        <div class="alert alert-danger">
            Gagal menghapus! Anggota ini masih memiliki peminjaman buku aktif yang belum dikembalikan.
        </div>
    <?php elseif (isset($_GET['error']) && $_GET['error'] == 'delete_failed'): ?>
        <div class="alert alert-danger">
            Gagal menghapus anggota karena kesalahan database.
        </div>
    <?php endif; ?>

    <h1>Detail Anggota</h1>

    <div class="borrow-wrapper" style="max-width: 100%; margin-bottom: 2rem; padding: 1.5rem;">
        <table class="detail-table" style="margin-bottom: 0; box-shadow: none; border: none;">
            <tr>
                <td style="font-weight: 600; width: 250px; background-color: var(--color-primary-bg);">NIM / Nomor Anggota</td>
                <td><?= htmlspecialchars($member['student_id']) ?></td>
            </tr>
            <tr>
                <td style="font-weight: 600; background-color: var(--color-primary-bg);">Nama Lengkap</td>
                <td><?= htmlspecialchars($member['nama']) ?></td>
            </tr>
            <tr>
                <td style="font-weight: 600; background-color: var(--color-primary-bg);">No. HP / Telepon</td>
                <td><?= htmlspecialchars($member['phone'] ?: '-') ?></td>
            </tr>
            <tr>
                <td style="font-weight: 600; background-color: var(--color-primary-bg);">Alamat Email</td>
                <td><?= htmlspecialchars($member['email'] ?: '-') ?></td>
            </tr>
            <tr>
                <td style="font-weight: 600; background-color: var(--color-primary-bg);">Terdaftar Pada</td>
                <td><?= htmlspecialchars($member['created_at']) ?></td>
            </tr>
        </table>
    </div>

    <h2>Buku Sedang Dipinjam</h2>

    <?php
    $books = $conn->query("
    SELECT
        books.*,
        borrowings.borrow_date,
        borrowings.due_date

    FROM borrowings

    INNER JOIN books
    ON books.id = borrowings.book_id

    WHERE
    borrowings.member_id = $id
    AND borrowings.status = 'borrowed'
    ");
    ?>

    <table>
        <thead>
            <tr>
                <th>Judul Buku</th>
                <th>Tanggal Pinjam</th>
                <th>Batas Pengembalian</th>
                <th>Sisa Waktu</th>
            </tr>
        </thead>
        <tbody>
            <?php if($books->num_rows == 0): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: var(--color-text-light);">Anggota tidak sedang meminjam buku.</td>
                </tr>
            <?php else: ?>
                <?php while($book = $books->fetch_assoc()): ?>
                    <?php
                    $remaining = floor(
                        (strtotime($book['due_date']) - time()) / 86400
                    );
                    ?>
                    <tr>
                        <td>
                            <div class="book-title-cell">
                                <?php if (!empty($book['cover_image'])): ?>
                                    <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                <?php else: ?>
                                    <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="book-title-container">
                                    <a href="book_detail.php?id=<?= $book['id'] ?>" class="book-title-link" title="<?= htmlspecialchars($book['judul']) ?>">
                                        <?= htmlspecialchars($book['judul']) ?>
                                    </a>
                                    <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($book['nomor_panggil']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($book['borrow_date']) ?></td>
                        <td><?= htmlspecialchars($book['due_date']) ?></td>
                        <td>
                            <?php if($remaining >= 0): ?>
                                <span class="status-badge available" style="padding: 0.15rem 0.5rem; font-size: 0.75rem;">
                                    <?= $remaining ?> Hari Lagi
                                </span>
                            <?php else: ?>
                                <span class="status-badge lost" style="padding: 0.15rem 0.5rem; font-size: 0.75rem;">
                                    Terlambat <?= abs($remaining) ?> Hari
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <br>
    <h2>Riwayat Pengembalian Buku (Selesai)</h2>

    <?php
    $history = $conn->query("
    SELECT
        books.*,
        borrowings.borrow_date,
        borrowings.due_date,
        borrowings.return_date

    FROM borrowings

    INNER JOIN books
    ON books.id = borrowings.book_id

    WHERE
    borrowings.member_id = $id
    AND borrowings.status = 'returned'
    
    ORDER BY borrowings.return_date DESC
    ");
    ?>

    <table>
        <thead>
            <tr>
                <th>Judul Buku</th>
                <th>Tanggal Pinjam</th>
                <th>Batas Kembali</th>
                <th>Tanggal Dikembalikan</th>
                <th>Denda</th>
            </tr>
        </thead>
        <tbody>
            <?php if($history->num_rows == 0): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: var(--color-text-light);">Belum ada riwayat pengembalian buku.</td>
                </tr>
            <?php else: ?>
                <?php while($row = $history->fetch_assoc()): ?>
                    <?php
                    $overdue_days = floor((strtotime($row['return_date']) - strtotime($row['due_date'])) / 86400);
                    $fine = 0;
                    if ($overdue_days > 0) {
                        $fine = $overdue_days * FINE_PER_DAY;
                    }
                    ?>
                    <tr>
                        <td>
                            <div class="book-title-cell">
                                <?php if (!empty($row['cover_image'])): ?>
                                    <img src="../<?= htmlspecialchars($row['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                <?php else: ?>
                                    <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="book-title-container">
                                    <a href="book_detail.php?id=<?= $row['id'] ?>" class="book-title-link" title="<?= htmlspecialchars($row['judul']) ?>">
                                        <?= htmlspecialchars($row['judul']) ?>
                                    </a>
                                    <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($row['nomor_panggil']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($row['borrow_date']) ?></td>
                        <td><?= htmlspecialchars($row['due_date']) ?></td>
                        <td><?= htmlspecialchars($row['return_date']) ?></td>
                        <td>
                            <?php if ($fine > 0): ?>
                                <span class="status-badge lost" style="margin-bottom: 0.25rem;">Rp. <?= number_format($fine, 0, ',', '.') ?></span>
                                <div style="font-size: 0.7rem; color: var(--color-text-light); padding-left: 0.35rem;">Terlambat <?= $overdue_days ?> hari</div>
                            <?php else: ?>
                                <span class="status-badge available">Tepat Waktu / Lunas</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>