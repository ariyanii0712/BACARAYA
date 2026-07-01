<?php

require 'auth.php';

include 'header.php';

$totalBooks = $conn->query(
    "SELECT COUNT(*) total FROM books"
)->fetch_assoc()['total'];

$totalMembers = $conn->query(
    "SELECT COUNT(*) total FROM members"
)->fetch_assoc()['total'];

$totalLoans = $conn->query(
    "SELECT COUNT(*) total
    FROM borrowings
    WHERE status='borrowed'"
)->fetch_assoc()['total'];

$totalOverdue = $conn->query(
    "SELECT COUNT(*) total
    FROM borrowings
    WHERE status='borrowed'
    AND due_date < CURDATE()"
)->fetch_assoc()['total'];

$totalVisitors = $conn->query(
    "SELECT COUNT(*) total FROM visitor_logs"
)->fetch_assoc()['total'];

// Query book stock per media type
$mediaBookData = $conn->query("
    SELECT media_type, COUNT(*) as total 
    FROM books 
    GROUP BY media_type
");
$mediaLabels = [];
$mediaCounts = [];
$mediaTranslation = [
    'physical' => 'Buku Fisik',
    'ebook' => 'E-Book',
    'audiobook' => 'Audiobook',
    'audiovisual' => 'Audiovisual'
];
while ($row = $mediaBookData->fetch_assoc()) {
    $type = $row['media_type'];
    $mediaLabels[] = isset($mediaTranslation[$type]) ? $mediaTranslation[$type] : $type;
    $mediaCounts[] = (int)$row['total'];
}

// Query 5 popular book subjects based on borrowings
$subjectData = $conn->query("
    SELECT books.subjek, COUNT(borrowings.id) AS total 
    FROM borrowings 
    INNER JOIN books ON books.id = borrowings.book_id 
    WHERE books.subjek IS NOT NULL AND books.subjek != ''
    GROUP BY books.subjek 
    ORDER BY total DESC 
    LIMIT 5
");
$subjectLabels = [];
$subjectCounts = [];
while ($row = $subjectData->fetch_assoc()) {
    $subjectLabels[] = $row['subjek'];
    $subjectCounts[] = (int)$row['total'];
}

// Query visits for the last 7 days
$visitorData = $conn->query("
    SELECT DATE(timestamp) as visit_date, COUNT(id) as total
    FROM visitor_logs
    WHERE timestamp >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(timestamp)
    ORDER BY visit_date ASC
");

$visitorLabels = [];
$visitorCounts = [];
$visitorMap = [];
while ($row = $visitorData->fetch_assoc()) {
    $visitorMap[$row['visit_date']] = (int)$row['total'];
}

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $visitorLabels[] = date('d M', strtotime($date));
    $visitorCounts[] = isset($visitorMap[$date]) ? $visitorMap[$date] : 0;
}
?>

<!-- Import Chart.js via CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-wrapper">
    <h1>Dashboard</h1>
    
    <div class="dashboard-element-wrapper">
        <div class="dashboard-element">
            <div class="dashboard-element-title"><i class="fa-solid fa-book"></i> Total Buku</div>
            <div class="dashboard-element-value"><?= $totalBooks ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title"><i class="fa-solid fa-users"></i> Total Anggota</div>
            <div class="dashboard-element-value"><?= $totalMembers ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title"><i class="fa-solid fa-exchange-alt"></i> Buku Dipinjam</div>
            <div class="dashboard-element-value"><?= $totalLoans ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title"><i class="fa-solid fa-clock-rotate-left"></i> Buku Terlambat</div>
            <div class="dashboard-element-value" style="color: var(--color-danger);"><?= $totalOverdue ?></div>
        </div>
        <div class="dashboard-element">
            <div class="dashboard-element-title"><i class="fa-solid fa-user-clock"></i> Total Pengunjung</div>
            <div class="dashboard-element-value" style="color: var(--color-success);"><?= $totalVisitors ?></div>
        </div>
    </div>

    <!-- Quick Access Section -->
    <h2>Akses Cepat</h2>
    <div class="quick-actions-card">
        <div class="quick-actions-grid">
            <a href="borrow.php" class="quick-action-btn">
                <i class="fa-solid fa-plus-circle"></i>
                <span>Peminjaman Baru</span>
            </a>
            <a href="add_book.php" class="quick-action-btn">
                <i class="fa-solid fa-book-medical"></i>
                <span>Tambah Koleksi Buku</span>
            </a>
            <a href="add_member.php" class="quick-action-btn">
                <i class="fa-solid fa-user-plus"></i>
                <span>Registrasi Anggota</span>
            </a>
            <a href="settings.php" class="quick-action-btn">
                <i class="fa-solid fa-sliders"></i>
                <span>Pengaturan Sistem</span>
            </a>
        </div>
    </div>

    <!-- Charts Section -->
    <h2>Statistik Perpustakaan</h2>
    
    <div class="charts-grid">
        <div class="chart-container">
            <canvas id="booksChart"></canvas>
        </div>
        <div class="chart-container">
            <canvas id="loansChart"></canvas>
        </div>
    </div>
    
    <div class="charts-grid" style="margin-top: 1.5rem;">
        <div class="chart-container" style="grid-column: 1 / -1;">
            <canvas id="visitorChart"></canvas>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Books by Media Type Chart (Pie/Doughnut)
    const ctxBooks = document.getElementById('booksChart').getContext('2d');
    new Chart(ctxBooks, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($mediaLabels) ?>,
            datasets: [{
                label: 'Jumlah Koleksi',
                data: <?= json_encode($mediaCounts) ?>,
                backgroundColor: [
                    '#66254b', // Ungu
                    '#cca43b', // Gold
                    '#4a1636', // Navy/Deep Purple
                    '#b0455c'  // Red/Accent
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 12,
                        font: { family: 'Plus Jakarta Sans', size: 11 }
                    }
                },
                title: {
                    display: true,
                    text: 'Perbandingan Jenis Koleksi',
                    font: { family: 'Plus Jakarta Sans', size: 14, weight: 'bold' }
                }
            }
        },
        plugins: [{
            id: 'centerText',
            beforeDraw: function(chart) {
                var width = chart.width,
                    height = chart.height,
                    ctx = chart.ctx;

                ctx.restore();
                
                var meta = chart.getDatasetMeta(0);
                var centerX, centerY;
                if (meta.data.length > 0) {
                    centerX = meta.data[0].x;
                    centerY = meta.data[0].y;
                } else {
                    centerX = (chart.chartArea.left + chart.chartArea.right) / 2;
                    centerY = (chart.chartArea.top + chart.chartArea.bottom) / 2;
                }
                
                var total = <?= array_sum($mediaCounts) ?>;

                ctx.font = "bold 28px 'Plus Jakarta Sans', sans-serif";
                ctx.textBaseline = "middle";
                ctx.fillStyle = "#4a1636";
                
                var text = total.toString(),
                    textX = centerX - (ctx.measureText(text).width / 2),
                    textY = centerY + 10;
                    
                ctx.fillText(text, textX, textY);
                
                ctx.font = "normal 14px 'Plus Jakarta Sans', sans-serif";
                ctx.fillStyle = "#666";
                var label = "Total",
                    labelX = centerX - (ctx.measureText(label).width / 2),
                    labelY = centerY - 15;
                    
                ctx.fillText(label, labelX, labelY);

                ctx.save();
            }
        }]
    });

    // Top 5 Book Subjects Chart (Bar)
    const ctxLoans = document.getElementById('loansChart').getContext('2d');
    new Chart(ctxLoans, {
        type: 'bar',
        data: {
            labels: <?= json_encode($subjectLabels) ?>,
            datasets: [{
                label: 'Frekuensi Peminjaman',
                data: <?= json_encode($subjectCounts) ?>,
                backgroundColor: [
                    '#66254b', // Ungu
                    '#cca43b', // Gold
                    '#4a1636', // Navy/Deep Purple
                    '#b0455c', // Red/Accent
                    '#8b6e7a'  // Muted Warm Slate
                ],
                borderColor: '#ebd5da',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Top 5 Subjek Buku Terpopuler (Paling Sering Dipinjam)',
                    font: { family: 'Plus Jakarta Sans', size: 14, weight: 'bold' }
                }
            }
        }
    });

    // Visitor Trend Chart (Line)
    const ctxVisitor = document.getElementById('visitorChart').getContext('2d');
    new Chart(ctxVisitor, {
        type: 'line',
        data: {
            labels: <?= json_encode($visitorLabels) ?>,
            datasets: [{
                label: 'Jumlah Pengunjung',
                data: <?= json_encode($visitorCounts) ?>,
                backgroundColor: 'rgba(102, 37, 75, 0.2)', // Ungu transparent
                borderColor: '#66254b', // Ungu
                borderWidth: 2,
                pointBackgroundColor: '#cca43b', // Gold
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Statistik Kunjungan (7 Hari Terakhir)',
                    font: { family: 'Plus Jakarta Sans', size: 14, weight: 'bold' }
                }
            }
        }
    });
});
</script>

<?php include 'footer.php'; ?>