<?php
require 'auth.php';
include 'header.php';

$message = '';
$status = '';

if (isset($_POST['evaluate'])) {
    $request_id = (int)$_POST['request_id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    
    if (in_array($action, ['approve', 'reject'])) {
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("UPDATE collection_requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $request_id);
        
        if ($stmt->execute()) {
            $message = "Status request berhasil diperbarui menjadi " . ($action === 'approve' ? 'Disetujui' : 'Ditolak') . ".";
            $status = "success";
        } else {
            $message = "Gagal memperbarui status: " . $conn->error;
            $status = "error";
        }
    }
}

// Fetch all requests
$result = $conn->query("
    SELECT collection_requests.*, members.nama AS member_name 
    FROM collection_requests 
    LEFT JOIN members ON members.student_id = collection_requests.member_nim 
    ORDER BY collection_requests.created_at DESC
");
?>

<div class="dashboard-wrapper">
    <h1>Manajemen Request Koleksi</h1>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $status == 'success' ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div style="margin-top: 1.5rem;">
        <h3>Daftar Usulan Koleksi Anggota</h3>
        <br>
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th style="width: 150px;">Pengaju</th>
                    <th>Detail Koleksi</th>
                    <th style="width: 100px;">Format</th>
                    <th style="width: 150px;">Tanggal Pengajuan</th>
                    <th style="width: 130px;">Status</th>
                    <th style="width: 180px;">Aksi Evaluasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows == 0): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--color-text-light);">Belum ada pengajuan request koleksi.</td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $no = 1;
                    while ($row = $result->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div style="font-weight: bold; color: var(--color-text-dark);"><?= htmlspecialchars($row['member_name'] ?: 'Tidak Dikenal') ?></div>
                                <div style="font-size: 0.8rem; color: var(--color-text-light);">NIM: <?= htmlspecialchars($row['member_nim']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--vu-navy-dark); font-size: 1rem;"><?= htmlspecialchars($row['judul']) ?></div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light); margin-top: 0.25rem;">
                                    Penulis: <strong><?= htmlspecialchars($row['penulis']) ?></strong> 
                                    <?php if (!empty($row['isbn'])): ?>
                                        | ISBN: <strong><?= htmlspecialchars($row['isbn']) ?></strong>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 0.85rem; background-color: var(--color-primary-bg); border-left: 3px solid var(--vu-blue); padding: 0.5rem; border-radius: 4px; margin-top: 0.5rem; font-style: italic; color: var(--color-text);">
                                    "<?= htmlspecialchars($row['alasan']) ?>"
                                </div>
                            </td>
                            <td>
                                <?php if ($row['format'] === 'ebook'): ?>
                                    <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--vu-blue); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">E-Book</span>
                                <?php elseif ($row['format'] === 'audiobook'): ?>
                                    <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--color-warning); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">Audiobook</span>
                                <?php else: ?>
                                    <span class="status-badge available" style="font-size: 0.75rem; background-color: var(--vu-navy-dark); color: white; border-radius: 4px; padding: 0.25rem 0.5rem; font-weight: bold; text-transform: uppercase;">Hardcopy</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.85rem; color: var(--color-text-light);"><?= htmlspecialchars($row['created_at']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'pending'): ?>
                                    <span class="status-badge archived" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-hourglass-half"></i> Pending</span>
                                <?php elseif ($row['status'] === 'approved'): ?>
                                    <span class="status-badge available" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                <?php else: ?>
                                    <span class="status-badge lost" style="font-size: 0.8rem; font-weight: bold; padding: 0.35rem 0.75rem; border-radius: 4px;"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'pending'): ?>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" name="evaluate" class="btn btn-success" style="font-size: 0.8rem; padding: 0.5rem 0.85rem; height: auto; border-radius: 4px; background-color: var(--color-success); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-check"></i> Setujui
                                            </button>
                                        </form>
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="request_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" name="evaluate" class="btn btn-danger" style="font-size: 0.8rem; padding: 0.5rem 0.85rem; height: auto; border-radius: 4px; background-color: var(--color-danger); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-xmark"></i> Tolak
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 0.85rem; color: var(--color-text-light); font-style: italic;">Selesai Dievaluasi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
