<?php
session_start();
require '../config/database.php';
require_once '../config/library_config.php';

$search = $_GET['search'] ?? '';
$search_safe = $conn->real_escape_string($search);
$media_filter = $_GET['media_type'] ?? '';
$bahasa_filter = $_GET['bahasa'] ?? '';
$view = $_GET['view'] ?? 'grid';

$where_clauses = [];
if (!empty($search_safe)) {
    $where_clauses[] = "(judul LIKE '%$search_safe%' OR pengarang LIKE '%$search_safe%' OR subjek LIKE '%$search_safe%')";
}
if (!empty($media_filter) && $media_filter !== 'all') {
    $media_filter_safe = $conn->real_escape_string($media_filter);
    $where_clauses[] = "media_type = '$media_filter_safe'";
}
if (!empty($bahasa_filter) && $bahasa_filter !== 'all') {
    $bahasa_filter_safe = $conn->real_escape_string($bahasa_filter);
    $where_clauses[] = "bahasa = '$bahasa_filter_safe'";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

$sql = "
SELECT *
FROM books
$where_sql
ORDER BY judul
";

$result = $conn->query($sql);

if (!$result) {
    if ($view === 'grid') {
        echo "<div style='grid-column: 1 / -1; text-align: center; color: var(--color-danger);'>SQL Error: " . htmlspecialchars($conn->error) . "</div>";
    } else {
        echo "<tr><td colspan='5' style='text-align: center; color: var(--color-danger);'>SQL Error: " . htmlspecialchars($conn->error) . "</td></tr>";
    }
    exit;
}

// Group books by type
$books_by_type = [
    'physical' => [],
    'ebook' => [],
    'audiovisual' => [],
    'audiobook' => []
];

$total_count = 0;
while ($book = $result->fetch_assoc()) {
    $books_by_type[$book['media_type']][] = $book;
    $total_count++;
}

$type_config = [
    'physical' => ['label' => 'Buku Fisik', 'icon' => 'fa-solid fa-book', 'color' => 'var(--color-accent)'],
    'ebook' => ['label' => 'E-Book (Digital)', 'icon' => 'fa-solid fa-book-open', 'color' => 'var(--color-success)'],
    'audiovisual' => ['label' => 'Film (Audiovisual)', 'icon' => 'fa-solid fa-video', 'color' => 'var(--color-primary)'],
    'audiobook' => ['label' => 'Audiobook', 'icon' => 'fa-solid fa-headphones', 'color' => '#f59e0b']
];

if ($total_count == 0) {
    if ($view === 'grid') {
        echo "<div style='grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--color-text-light); background-color: var(--color-card-bg); border: 1px solid var(--color-border); border-radius: var(--radius-md);'>";
        echo "<i class='fa-solid fa-folder-open' style='font-size: 3rem; color: var(--color-accent); margin-bottom: 1rem; display: block;'></i>";
        echo "Koleksi tidak ditemukan.";
        echo "</div>";
    } else {
        echo "<tr><td colspan='5' style='text-align: center; color: var(--color-text-light);'>Koleksi tidak ditemukan.</td></tr>";
    }
    exit;
}

if ($view === 'grid') {
    foreach ($books_by_type as $m_type => $type_books) {
        if (count($type_books) == 0) continue;
        ?>
        <div style="grid-column: 1 / -1; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid <?= $type_config[$m_type]['color'] ?>; display: flex; align-items: center; gap: 0.5rem;">
            <i class="<?= $type_config[$m_type]['icon'] ?>" style="font-size: 1.25rem; color: <?= $type_config[$m_type]['color'] ?>;"></i>
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--vu-navy-dark);"><?= $type_config[$m_type]['label'] ?> (<?= count($type_books) ?>)</h3>
        </div>
        <?php
        foreach ($type_books as $book) {
            $status_label = '';
            $badge_class = '';
            
            switch ($book['status']) {
                case 'available':
                    $status_label = 'Tersedia';
                    $badge_class = 'available';
                    break;
                case 'maintenance':
                    $status_label = 'Sedang Diperbaiki';
                    $badge_class = 'maintenance';
                    break;
                case 'lost':
                    $status_label = 'Hilang';
                    $badge_class = 'lost';
                    break;
                case 'archived':
                    $status_label = 'Diarsipkan';
                    $badge_class = 'archived';
                    break;
                default:
                    $status_label = htmlspecialchars($book['status']);
                    $badge_class = 'archived';
            }
            ?>
            <div class="book-card" onclick="window.location='catalog.php?id=<?= $book['id'] ?>'" style="cursor: pointer;">
                <div class="book-card-cover-wrapper">
                    <?php if (!empty($book['cover_image'])): ?>
                        <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="book-card-cover" alt="Cover">
                    <?php else: ?>
                        <div class="book-card-placeholder">
                            <i class="<?= $book['media_type'] === 'audiovisual' ? 'fa-solid fa-video' : ($book['media_type'] === 'audiobook' ? 'fa-solid fa-headphones' : 'fa-solid fa-book') ?>"></i>
                            <span><?= htmlspecialchars(LIBRARY_NAME) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php 
                    $media_badge_class = 'archived';
                    $media_badge_style = '';
                    $media_badge_label = 'Fisik';
                    if ($book['media_type'] === 'ebook') {
                        $media_badge_class = 'available';
                        $media_badge_label = 'E-Book';
                    } elseif ($book['media_type'] === 'audiovisual') {
                        $media_badge_style = 'background-color: var(--color-primary); color: white; border-color: var(--color-primary);';
                        $media_badge_label = 'Film';
                    } elseif ($book['media_type'] === 'audiobook') {
                        $media_badge_style = 'background-color: #f59e0b; color: white; border-color: #f59e0b;';
                        $media_badge_label = 'Audiobook';
                    }
                    ?>
                    <span class="status-badge <?= $media_badge_class ?>" style="position: absolute; top: 0.75rem; left: 0.75rem; font-size: 0.7rem; font-weight: bold; border-radius: 4px; box-shadow: var(--shadow-sm); text-transform: uppercase; <?= $media_badge_style ?>">
                        <?= $media_badge_label ?>
                    </span>
                    <span class="status-badge <?= $badge_class ?> book-card-badge"><?= $status_label ?></span>
                </div>
                <div class="book-card-body">
                    <div class="book-card-title"><?= htmlspecialchars($book['judul']) ?></div>
                    <div class="book-card-author">
                        <?php 
                        $pengarang = htmlspecialchars($book['pengarang'] ?: 'Anonim');
                        $link = 'catalog.php?search=' . urlencode($book['pengarang'] ?: 'Anonim');
                        $clickable_pengarang = '<a href="' . $link . '" onclick="event.stopPropagation();" style="color: inherit; text-decoration: underline;">' . $pengarang . '</a>';
                        echo $book['media_type'] === 'audiovisual' ? 'Sutradara: ' . $clickable_pengarang : 'oleh ' . $clickable_pengarang;
                        ?>
                    </div>
                    <div class="book-card-footer" style="flex-wrap: wrap; gap: 0.5rem; justify-content: space-between; align-items: center; margin-top: auto;">
                        <?php if ($book['media_type'] === 'ebook'): ?>
                            <div class="book-card-stock">Tersedia: <strong style="color: var(--color-success);"><?= htmlspecialchars($book['stock_available']) ?></strong>/<?= htmlspecialchars($book['stock_total']) ?></div>
                            <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                Pinjam / Baca
                            </a>
                            <div style="font-size: 0.75rem;"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($book['nomor_panggil']) ?></div>
                        <?php elseif ($book['media_type'] === 'audiovisual'): ?>
                            <div class="book-card-stock"><span style="color: var(--color-primary); font-weight: 700;"><i class="fa-solid fa-video"></i> Online</span></div>
                            <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="background-color: var(--color-primary); border-color: var(--color-primary); font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                Tonton Film
                            </a>
                        <?php elseif ($book['media_type'] === 'audiobook'): ?>
                            <div class="book-card-stock"><span style="color: #f59e0b; font-weight: 700;"><i class="fa-solid fa-headphones"></i> Online</span></div>
                            <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="background-color: #f59e0b; border-color: #f59e0b; font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
                                Dengar Audio
                            </a>
                        <?php else: ?>
                            <div class="book-card-stock">Stok: <strong><?= htmlspecialchars($book['stock_available']) ?></strong>/<?= htmlspecialchars($book['stock_total']) ?></div>
                            <div style="font-size: 0.75rem;"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($book['nomor_panggil']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
        }
    }
} else {
    foreach ($books_by_type as $m_type => $type_books) {
        if (count($type_books) == 0) continue;
        ?>
        <tr>
            <td colspan="5" style="background-color: #f8fafc; font-weight: bold; border-left: 4px solid <?= $type_config[$m_type]['color'] ?>; color: var(--vu-navy-dark); padding: 0.75rem 1rem;">
                <i class="<?= $type_config[$m_type]['icon'] ?>" style="color: <?= $type_config[$m_type]['color'] ?>; margin-right: 0.5rem;"></i>
                <?= $type_config[$m_type]['label'] ?> (<?= count($type_books) ?>)
            </td>
        </tr>
        <?php
        foreach ($type_books as $book) {
            $status_label = '';
            $badge_class = '';
            switch ($book['status']) {
                case 'available':
                    $status_label = 'Tersedia';
                    $badge_class = 'available';
                    break;
                case 'maintenance':
                    $status_label = 'Sedang Diperbaiki';
                    $badge_class = 'maintenance';
                    break;
                case 'lost':
                    $status_label = 'Hilang';
                    $badge_class = 'lost';
                    break;
                case 'archived':
                    $status_label = 'Diarsipkan';
                    $badge_class = 'archived';
                    break;
                default:
                    $status_label = htmlspecialchars($book['status']);
                    $badge_class = 'archived';
            }
            ?>
            <tr class="clickable-row" onclick="window.location='catalog.php?id=<?= $book['id'] ?>'">
                <td>
                    <div class="book-title-cell">
                        <?php if (!empty($book['cover_image'])): ?>
                            <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                        <?php else: ?>
                            <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--vu-blue); font-size: 1.25rem;">
                                <i class="<?= $book['media_type'] === 'audiovisual' ? 'fa-solid fa-video' : ($book['media_type'] === 'audiobook' ? 'fa-solid fa-headphones' : 'fa-solid fa-book') ?>"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <span style="font-weight: 600;"><?= htmlspecialchars($book['judul']) ?></span>
                            <?php if ($book['media_type'] !== 'audiovisual'): ?>
                                <div style="font-size: 0.75rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($book['nomor_panggil']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td>
                    <?php 
                    $media_badge_class = 'archived';
                    $media_badge_style = '';
                    $media_badge_label = 'Fisik';
                    if ($book['media_type'] === 'ebook') {
                        $media_badge_class = 'available';
                        $media_badge_label = 'E-Book';
                    } elseif ($book['media_type'] === 'audiovisual') {
                        $media_badge_style = 'background-color: var(--color-primary); color: white; border-color: var(--color-primary);';
                        $media_badge_label = 'Film';
                    } elseif ($book['media_type'] === 'audiobook') {
                        $media_badge_style = 'background-color: #f59e0b; color: white; border-color: #f59e0b;';
                        $media_badge_label = 'Audiobook';
                    }
                    ?>
                    <span class="status-badge <?= $media_badge_class ?>" style="font-size: 0.7rem; font-weight: bold; border-radius: 4px; text-transform: uppercase; <?= $media_badge_style ?>">
                        <?= $media_badge_label ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($book['pengarang'])): ?>
                        <a href="catalog.php?search=<?= urlencode($book['pengarang']) ?>" onclick="event.stopPropagation();" style="color: var(--vu-blue); text-decoration: underline;"><?= htmlspecialchars($book['pengarang']) ?></a>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td>
                    <?= $book['media_type'] === 'audiovisual' ? '<span style="color: var(--color-primary); font-weight: bold;">Online</span>' : ($book['media_type'] === 'audiobook' ? '<span style="color: #f59e0b; font-weight: bold;">Online</span>' : htmlspecialchars($book['stock_available']) . ' / ' . htmlspecialchars($book['stock_total'])) ?>
                </td>
                <td>
                    <?php if ($book['media_type'] === 'ebook'): ?>
                        <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none; white-space: nowrap;">
                            Pinjam / Baca
                        </a>
                    <?php elseif ($book['media_type'] === 'audiovisual'): ?>
                        <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="background-color: var(--color-primary); border-color: var(--color-primary); font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none; white-space: nowrap;">
                            Tonton Film
                        </a>
                    <?php elseif ($book['media_type'] === 'audiobook'): ?>
                        <a href="catalog.php?id=<?= $book['id'] ?>" class="vu-btn-blue" onclick="event.stopPropagation();" style="background-color: #f59e0b; border-color: #f59e0b; font-size: 0.75rem; font-weight: 800; padding: 0.35rem 0.75rem; height: auto; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none; white-space: nowrap;">
                            Dengar Audio
                        </a>
                    <?php else: ?>
                        <span class="status-badge <?= $badge_class ?>">
                            <?= $status_label ?>
                        </span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
        }
    }
}
exit;
?>
