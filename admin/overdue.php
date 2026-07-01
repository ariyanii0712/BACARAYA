<?php

require 'auth.php';

include 'header.php';

$result = $conn->query("
SELECT
    members.nama,
    books.judul,
    borrowings.due_date,

    DATEDIFF(
        CURDATE(),
        borrowings.due_date
    ) overdue_days

FROM borrowings

INNER JOIN members
ON members.id=borrowings.member_id

INNER JOIN books
ON books.id=borrowings.book_id

WHERE
borrowings.status='borrowed'
AND borrowings.due_date < CURDATE()

ORDER BY overdue_days DESC
");
?>
<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="export_csv.php?type=overdue" class="btn">Export CSV</a>
    </div>

    <h1>Pengembalian Terlambat</h1>

    <table>

<tr>
    <th>Anggota</th>
    <th>Buku</th>
    <th>Tanggal Pengembalian</th>
    <th>Keterlambatan</th>
    <th>Denda</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>

<tr>

<td><?= $row['nama'] ?></td>

<td><?= $row['judul'] ?></td>

<td><?= $row['due_date'] ?></td>

<td>
<?= $row['overdue_days'] ?>
 hari
</td>

<td>
Rp. <?= $row['overdue_days'] * 2000 ?>
</td>

</tr>

<?php endwhile; ?>

</table>
</div>
<?php include 'footer.php'; ?>