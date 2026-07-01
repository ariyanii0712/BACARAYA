<?php
require 'auth.php';
include 'header.php';

$search = $_GET['search'] ?? '';
$keperluan_filter = $_GET['keperluan'] ?? '';

// Search condition
$where_clauses = [];
if (!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $where_clauses[] = "(nim LIKE '%$search_safe%' OR nama LIKE '%$search_safe%')";
}
if (!empty($keperluan_filter)) {
    $keperluan_safe = $conn->real_escape_string($keperluan_filter);
    if ($keperluan_safe === 'meminjam') {
        $where_clauses[] = "(keperluan = 'meminjam' OR keperluan = 'mengembalikan')";
    } else {
        $where_clauses[] = "keperluan = '$keperluan_safe'";
    }
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Fetch logs
$query = "SELECT * FROM visitor_logs $where_sql ORDER BY timestamp DESC";
$result = $conn->query($query);

// Summary Metrics
$today_count = $conn->query("SELECT COUNT(*) total FROM visitor_logs WHERE DATE(timestamp) = CURDATE()")->fetch_assoc()['total'];
$month_count = $conn->query("SELECT COUNT(*) total FROM visitor_logs WHERE MONTH(timestamp) = MONTH(CURDATE()) AND YEAR(timestamp) = YEAR(CURDATE())")->fetch_assoc()['total'];
$total_count = $conn->query("SELECT COUNT(*) total FROM visitor_logs")->fetch_assoc()['total'];
?>

<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="export_csv.php?type=visitors&search=<?= urlencode($search) ?>&keperluan=<?= urlencode($keperluan_filter) ?>" class="btn">Export CSV</a>
    </div>

    <h1>Log Kunjungan Perpustakaan</h1>

    <!-- Summary elements -->
    <div class="dashboard-element-wrapper" style="margin-bottom: 2rem;">
        <div class="dashboard-element">
            <div class="dashboard-element-title">Kunjungan Hari Ini:</div>
            <div class="dashboard-element-value"><?= $today_count ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title">Kunjungan Bulan Ini:</div>
            <div class="dashboard-element-value"><?= $month_count ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title">Total Seluruh Kunjungan:</div>
            <div class="dashboard-element-value"><?= $total_count ?></div>
        </div>
    </div>

    <!-- Search/Filter Form -->
    <div class="searchbar">
        <form method="get">
            <input type="text" name="search" placeholder="Cari berdasarkan Nama / NIM..." value="<?= htmlspecialchars($search) ?>">
            
            <select name="keperluan" style="width: 240px; height: 50px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 1rem; font-family: var(--font-sans);">
                <option value="">Semua Keperluan</option>
                <option value="membaca" <?= $keperluan_filter == 'membaca' ? 'selected' : '' ?>>Membaca Buku</option>
                <option value="meminjam" <?= $keperluan_filter == 'meminjam' ? 'selected' : '' ?>>Meminjam / Mengembalikan Buku</option>
                <option value="menonton" <?= $keperluan_filter == 'menonton' ? 'selected' : '' ?>>Menonton Film</option>
                <option value="lainnya" <?= $keperluan_filter == 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
            </select>

            <button type="submit">Filter</button>
            <?php if (!empty($search) || !empty($keperluan_filter)): ?>
                <a href="visitors.php" class="btn btn-secondary" style="height: 50px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIM</th>
                <th>Nama Pengunjung</th>
                <th>Keperluan</th>
                <th>Waktu Kunjungan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: var(--color-text-light);">Tidak ada catatan kunjungan.</td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                while ($row = $result->fetch_assoc()): 
                ?>
                    <tr>
                        <td style="width: 60px;"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nim']) ?></td>
                        <td style="font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></td>
                        <td>
                            <?php
                            $badge_class = 'archived';
                            $label = 'Lainnya';
                            $custom_style = '';
                            if ($row['keperluan'] == 'membaca') {
                                $badge_class = 'available';
                                $label = 'Membaca';
                            } elseif ($row['keperluan'] == 'meminjam' || $row['keperluan'] == 'mengembalikan') {
                                $badge_class = 'maintenance';
                                $label = 'Pinjam / Kembali';
                            } elseif ($row['keperluan'] == 'menonton') {
                                $badge_class = 'available';
                                $custom_style = 'background-color: var(--color-primary-bg); color: var(--color-primary);';
                                $label = 'Menonton Film';
                            }
                            ?>
                            <span class="status-badge <?= $badge_class ?>" style="<?= $custom_style ?>">
                                <?= $label ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['timestamp']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include 'footer.php'; ?>
