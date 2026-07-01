<?php
require 'auth.php';
include 'header.php';

// Fetch feedback statistics for Chart
$stats_query = $conn->query("
    SELECT jenis_feedback, COUNT(*) as total 
    FROM feedbacks 
    GROUP BY jenis_feedback
");

$chart_labels = [];
$chart_data = [];
$colors = [
    'saran' => '#10b981', // green
    'kritik' => '#f59e0b', // orange
    'bug_report' => '#ef4444' // red
];
$bg_colors = [];

while ($row = $stats_query->fetch_assoc()) {
    $jenis = $row['jenis_feedback'];
    $label = ucwords(str_replace('_', ' ', $jenis));
    $chart_labels[] = $label;
    $chart_data[] = $row['total'];
    $bg_colors[] = $colors[$jenis] ?? '#6b7280';
}

// Fetch average rating
$avg_query = $conn->query("SELECT AVG(rating) as avg_rating FROM feedbacks WHERE rating IS NOT NULL AND rating > 0");
$avg_rating = 0;
if ($avg_query && $row = $avg_query->fetch_assoc()) {
    $avg_rating = number_format((float)$row['avg_rating'], 1);
}

// Fetch all feedbacks for table
$query = "
    SELECT f.*, m.nama 
    FROM feedbacks f
    LEFT JOIN members m ON f.member_nim = m.student_id
    ORDER BY f.created_at DESC
";
$result = $conn->query($query);
?>

<div class="dashboard-wrapper">
    <h1>Laporan Feedback Pemustaka</h1>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; margin-bottom: 2rem;">
        
        <!-- Summary Cards -->
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div class="dashboard-element" style="flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                <div class="dashboard-element-title">Rata-rata Kepuasan</div>
                <div class="dashboard-element-value" style="font-size: 3rem; color: #f59e0b;">
                    <?= $avg_rating ?> <i class="fa-solid fa-star" style="font-size: 2.5rem;"></i>
                </div>
                <div style="color: var(--color-text-light); font-size: 0.9rem; margin-top: 0.5rem;">Dari Skala 1 - 5</div>
            </div>
            <div class="dashboard-element" style="flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                <div class="dashboard-element-title">Total Masukan</div>
                <div class="dashboard-element-value"><?= $result->num_rows ?></div>
            </div>
        </div>

        <!-- Chart -->
        <div class="dashboard-element" style="display: flex; justify-content: center; align-items: center; min-height: 300px;">
            <?php if (count($chart_data) > 0): ?>
                <div style="width: 100%; max-width: 400px;">
                    <canvas id="feedbackChart"></canvas>
                </div>
            <?php else: ?>
                <div style="color: var(--color-text-light);">Belum ada data feedback.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Pengirim</th>
                <th>Jenis</th>
                <th>Rating</th>
                <th>Pesan</th>
                <th>Bukti</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--color-text-light);">Tidak ada catatan feedback.</td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                while ($row = $result->fetch_assoc()): 
                    $jenis_label = ucwords(str_replace('_', ' ', $row['jenis_feedback']));
                    $badge_class = 'archived';
                    if ($row['jenis_feedback'] == 'saran') $badge_class = 'available';
                    elseif ($row['jenis_feedback'] == 'kritik') $badge_class = 'maintenance';
                    elseif ($row['jenis_feedback'] == 'bug_report') $badge_class = 'lost';
                ?>
                    <tr>
                        <td style="width: 50px; text-align: center;"><?= $no++ ?></td>
                        <td style="width: 120px;"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($row['nama'] ?? 'Pengguna Tidak Diketahui') ?></div>
                            <div style="font-size: 0.85rem; color: var(--color-text-light);"><?= htmlspecialchars($row['member_nim']) ?></div>
                        </td>
                        <td style="width: 120px;">
                            <span class="status-badge <?= $badge_class ?>"><?= $jenis_label ?></span>
                        </td>
                        <td style="width: 100px; text-align: center; color: #f59e0b; font-weight: bold;">
                            <?= $row['rating'] ? $row['rating'] . ' <i class="fa-solid fa-star"></i>' : '-' ?>
                        </td>
                        <td style="max-width: 300px; line-height: 1.5;"><?= nl2br(htmlspecialchars($row['pesan'])) ?></td>
                        <td style="width: 100px; text-align: center;">
                            <?php if (!empty($row['file_bukti'])): ?>
                                <a href="../<?= htmlspecialchars($row['file_bukti']) ?>" target="_blank" class="action-link edit" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                    <i class="fa-solid fa-paperclip"></i> Lihat
                                </a>
                            <?php else: ?>
                                <span style="color: var(--color-text-light); font-size: 0.85rem;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (count($chart_data) > 0): ?>
    const ctx = document.getElementById('feedbackChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                data: <?= json_encode($chart_data) ?>,
                backgroundColor: <?= json_encode($bg_colors) ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                },
                title: {
                    display: true,
                    text: 'Komposisi Jenis Feedback'
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<?php include 'footer.php'; ?>
