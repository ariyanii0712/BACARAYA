<?php
require 'auth.php';
include 'header.php';

// Handle Action
if (isset($_POST['action']) && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $conn->query("UPDATE room_bookings SET status = 'approved' WHERE id = $id");
    } elseif ($action === 'reject') {
        $conn->query("UPDATE room_bookings SET status = 'rejected' WHERE id = $id");
    } elseif ($action === 'complete') {
        $conn->query("UPDATE room_bookings SET status = 'completed' WHERE id = $id");
    } elseif ($action === 'delete') {
        $conn->query("DELETE FROM room_bookings WHERE id = $id");
    }
    
    // Redirect to avoid form resubmission
    header("Location: room_bookings.php");
    exit;
}

// Fetch bookings
$query = "
    SELECT * FROM room_bookings 
    ORDER BY created_at DESC
";
$result = $conn->query($query);
?>

<div class="dashboard-wrapper">
    <h1>Manajemen Pemesanan Ruang</h1>

    <!-- Data Table -->
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tgl Dibuat</th>
                <th>Pemesan</th>
                <th>Ruangan</th>
                <th>Jadwal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--color-text-light);">Tidak ada data pemesanan.</td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                while ($row = $result->fetch_assoc()): 
                    $badge_class = 'badge-primary'; // pending
                    if ($row['status'] == 'approved') $badge_class = 'badge-success';
                    if ($row['status'] == 'rejected') $badge_class = 'badge-danger';
                    if ($row['status'] == 'completed') $badge_class = 'badge-secondary';
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['nama']) ?></strong><br>
                            <span style="font-size: 0.85rem; color: var(--color-text-light);"><?= htmlspecialchars($row['member_nim']) ?></span><br>
                            <span style="font-size: 0.85rem; color: var(--color-text-light);"><i class="fa-solid fa-phone" style="font-size: 0.75rem;"></i> <?= htmlspecialchars($row['phone'] ?? '-') ?></span>
                        </td>
                        <td><?= htmlspecialchars($row['room']) ?></td>
                        <td>
                            <strong><?= date('d/m/Y', strtotime($row['book_date'])) ?></strong><br>
                            <span style="font-size: 0.85rem; color: var(--color-text-light);">
                                <?= substr($row['time_start'], 0, 5) ?> - <?= substr($row['time_end'], 0, 5) ?> WIB
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $badge_class ?>" style="text-transform: uppercase;">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem; justify-content: flex-start;">
                                <?php if ($row['status'] == 'pending'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-sm btn-success" title="Approve" onclick="return confirm('Setujui pesanan ini?');"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Reject" onclick="return confirm('Tolak pesanan ini?');"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                <?php elseif ($row['status'] == 'approved'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <input type="hidden" name="action" value="complete">
                                        <button type="submit" class="btn btn-sm btn-primary" title="Mark as Completed" onclick="return confirm('Tandai selesai?');"><i class="fa-solid fa-flag-checkered"></i></button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Hapus permanen?');"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include 'footer.php'; ?>
