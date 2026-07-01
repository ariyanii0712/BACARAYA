<?php
require 'auth.php';

include 'header.php';

$result = $conn->query("
SELECT
    borrowings.*,
    books.judul,
    members.nama

FROM borrowings

INNER JOIN books
ON books.id=borrowings.book_id

INNER JOIN members
ON members.id=borrowings.member_id

WHERE borrowings.status='borrowed'

ORDER BY due_date ASC
");
?>
<div class="dashboard-wrapper">
    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Buku berhasil dikembalikan!
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            Terjadi kesalahan proses: <?= htmlspecialchars($_GET['error']) ?>.
        </div>
    <?php endif; ?>

    <div class="actions-panel">
        <a href="export_csv.php?type=loans" class="btn">Export CSV</a>
    </div>

    <h1>Daftar Pinjaman</h1>

    <div class="table-responsive">
    <table>

<tr>
    <th>Anggota</th>
    <th>Buku</th>
    <th>Tanggal Pinjam</th>
    <th>Tanggal Pengembalian</th>
    <th>Sisa Hari</th>
    <th></th>
</tr>

        <?php while($loan = $result->fetch_assoc()): ?>
            <?php
            $remaining = floor(
                (strtotime($loan['due_date']) - time()) / 86400
            );
            ?>
            <tr>
                <td style="font-weight: 600;"><?= htmlspecialchars($loan['nama']) ?></td>
                <td><?= htmlspecialchars($loan['judul']) ?></td>
                <td><?= htmlspecialchars($loan['borrow_date']) ?></td>
                <td><?= htmlspecialchars($loan['due_date']) ?></td>
                <td>
                    <?php if ($remaining >= 0): ?>
                        <span class="status-badge available" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                            <?= $remaining ?> Hari Lagi
                        </span>
                    <?php else: ?>
                        <span class="status-badge lost" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                            Terlambat <?= abs($remaining) ?> Hari
                        </span>
                    <?php endif; ?>
                </td>
                <td style="width: 120px;">
                    <div class="table-actions">
                        <a class="action-link edit" href="return.php?id=<?= $loan['id'] ?>" style="background-color: rgba(16, 185, 129, 0.05); color: var(--color-success); border-color: rgba(16, 185, 129, 0.2);" onmouseover="this.style.backgroundColor='var(--color-success)'; this.style.color='#fff';" onmouseout="this.style.backgroundColor='rgba(16, 185, 129, 0.05)'; this.style.color='var(--color-success)';">
                            Kembalikan
                        </a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include 'footer.php'; ?>