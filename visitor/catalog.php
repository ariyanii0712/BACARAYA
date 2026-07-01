<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';

$search = $_GET['search'] ?? '';
$search_safe = $conn->real_escape_string($search);
$media_filter = $_GET['media_type'] ?? '';
$bahasa_filter = $_GET['bahasa'] ?? '';

$detail_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$detail_book = null;
$message = '';
$message_type = 'success';

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'reserve_physical') {
        $message = "Buku berhasil dipesan! Silakan pantau status pengambilan di menu 'Aktivitas'.";
        $message_type = 'success';
    } elseif ($_GET['success'] === 'borrow_ebook') {
        $message = "Koleksi digital berhasil dipinjam! Anda sekarang dapat mengaksesnya secara online.";
        $message_type = 'success';
    } elseif ($_GET['success'] === 'return_ebook') {
        $message = "Koleksi digital berhasil dikembalikan. Terima kasih!";
        $message_type = 'success';
    } elseif ($_GET['success'] === 'join_queue') {
        $message = "Anda berhasil masuk ke antrean koleksi ini!";
        $message_type = 'success';
    } elseif ($_GET['success'] === 'leave_queue') {
        $message = "Antrean Anda untuk koleksi ini telah dibatalkan.";
        $message_type = 'success';
    }
}

if ($detail_id > 0) {
    $detail_book = $conn->query("
        SELECT
            books.*,
            departments.name department_name
        FROM books
        LEFT JOIN departments ON departments.id = books.department_id
        WHERE books.id = $detail_id
    ")->fetch_assoc();

    if ($detail_book) {
        if (isset($_GET['error']) && $_GET['error'] === 'not_borrowed') {
            $message = "Anda harus meminjam koleksi digital ini terlebih dahulu sebelum dapat mengaksesnya.";
            $message_type = 'danger';
        }

        $is_borrowed = false;
        $borrowing_id = 0;
        $is_queued = false;
        $queue_id = 0;
        $queue_pos = 0;

        if (!function_exists('refreshState')) {
            function refreshState($conn, $member_id, $id, &$is_borrowed, &$borrowing_id, &$is_queued, &$queue_id, &$queue_pos) {
                $is_borrowed = false;
                $borrowing_id = 0;
                $is_queued = false;
                $queue_id = 0;
                $queue_pos = 0;
                
                $check_borrow = $conn->query("
                    SELECT * FROM borrowings 
                    WHERE member_id = $member_id 
                    AND book_id = $id 
                    AND status = 'borrowed' 
                    LIMIT 1
                ");
                if ($check_borrow && $check_borrow->num_rows > 0) {
                    $loan = $check_borrow->fetch_assoc();
                    $is_borrowed = true;
                    $borrowing_id = (int)$loan['id'];
                } else {
                    $check_queue = $conn->query("
                        SELECT * FROM borrowings 
                        WHERE member_id = $member_id 
                        AND book_id = $id 
                        AND status = 'queued' 
                        LIMIT 1
                    ");
                    if ($check_queue && $check_queue->num_rows > 0) {
                        $queue = $check_queue->fetch_assoc();
                        $is_queued = true;
                        $queue_id = (int)$queue['id'];
                        
                        $pos_query = $conn->query("
                            SELECT COUNT(*) + 1 AS pos 
                            FROM borrowings 
                            WHERE book_id = $id 
                              AND status = 'queued' 
                              AND id < $queue_id
                        ")->fetch_assoc();
                        $queue_pos = (int)$pos_query['pos'];
                    }
                }
            }
        }

        $total_queue_count = 0;
        $total_q_res = $conn->query("SELECT COUNT(*) as cnt FROM borrowings WHERE book_id = $detail_id AND status = 'queued'");
        if ($total_q_res) {
            $total_queue_count = (int)$total_q_res->fetch_assoc()['cnt'];
        }
        $effective_stock = max(0, $detail_book['stock_available'] - $total_queue_count);

        $active_order = null;
        if (isset($_SESSION['member_id'])) {
            $member_id = (int)$_SESSION['member_id'];
            refreshState($conn, $member_id, $detail_id, $is_borrowed, $borrowing_id, $is_queued, $queue_id, $queue_pos);
            
            $order_query = $conn->query("
                SELECT * FROM book_orders 
                WHERE member_id = $member_id 
                AND book_id = $detail_id 
                AND status IN ('belum diproses', 'sedang diproses', 'sudah siap') 
                ORDER BY id DESC
                LIMIT 1
            ");
            if ($order_query && $order_query->num_rows > 0) {
                $active_order = $order_query->fetch_assoc();
            }
        }

        if (isset($_POST['claim_physical_queue']) && $detail_book['media_type'] === 'physical') {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            if ($is_queued && $detail_book['stock_available'] > 0 && $queue_pos <= $detail_book['stock_available']) {
                $conn->query("
                    INSERT INTO book_orders (book_id, member_id, status)
                    VALUES ($detail_id, $member_id, 'belum diproses')
                ");
                $conn->query("
                    DELETE FROM borrowings 
                    WHERE id = $queue_id
                ");
                header("Location: catalog.php?id=$detail_id&success=reserve_physical");
                exit;
            } else {
                $message = "Buku fisik belum tersedia atau posisi antrean Anda belum giliran.";
                $message_type = 'danger';
            }
        }

        if (isset($_POST['reserve_physical']) && $detail_book['media_type'] === 'physical') {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            $check_ordered = $conn->query("
                SELECT * FROM book_orders 
                WHERE member_id = $member_id 
                AND book_id = $detail_id 
                AND status IN ('belum diproses', 'sedang diproses', 'sudah siap') 
                ORDER BY id DESC
                LIMIT 1
            ");
            $check_borrow = $conn->query("
                SELECT * FROM borrowings 
                WHERE member_id = $member_id 
                AND book_id = $detail_id 
                AND status = 'borrowed' 
                LIMIT 1
            ");
            if ($check_ordered && $check_ordered->num_rows > 0) {
                $message = "Anda sudah memesan buku ini dan pesanan Anda sedang aktif.";
                $message_type = 'danger';
            } elseif ($check_borrow && $check_borrow->num_rows > 0) {
                $message = "Anda sedang meminjam buku ini secara aktif.";
                $message_type = 'danger';
            } elseif ($effective_stock <= 0) {
                $message = "Stok buku fisik ini sedang habis atau sudah diantre pengguna lain.";
                $message_type = 'danger';
            } else {
                $conn->query("
                    INSERT INTO book_orders (book_id, member_id, status)
                    VALUES ($detail_id, $member_id, 'belum diproses')
                ");
                header("Location: catalog.php?id=$detail_id&success=reserve_physical");
                exit;
            }
        }

        if (isset($_POST['borrow_ebook']) && ($detail_book['media_type'] === 'ebook' || $detail_book['media_type'] === 'audiobook')) {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            $media_name = $detail_book['media_type'] === 'ebook' ? 'eBook' : 'Audiobook';
            if ($is_borrowed) {
                $message = "Anda sudah meminjam $media_name ini.";
                $message_type = 'danger';
            } else {
                $borrowCount = $conn->query("SELECT COUNT(*) total FROM borrowings WHERE member_id = $member_id AND status = 'borrowed'")->fetch_assoc();
                if ($borrowCount['total'] >= MAX_BORROW_LIMIT) {
                    $message = "Gagal meminjam. Anda telah mencapai batas maksimal peminjaman (" . MAX_BORROW_LIMIT . " buku).";
                    $message_type = 'danger';
                } elseif ($effective_stock <= 0) {
                    $message = "Gagal meminjam. Semua salinan digital $media_name ini sedang dipinjam atau diantre.";
                    $message_type = 'danger';
                } else {
                    $conn->query("
                        INSERT INTO borrowings (member_id, book_id, borrow_date, due_date, status)
                        VALUES ($member_id, $detail_id, NOW(), DATE_ADD(NOW(), INTERVAL 5 DAY), 'borrowed')
                    ");
                    $conn->query("
                        UPDATE books 
                        SET stock_available = stock_available - 1 
                        WHERE id = $detail_id
                    ");
                    header("Location: catalog.php?id=$detail_id&success=borrow_ebook");
                    exit;
                }
            }
        }

        if (isset($_POST['return_ebook']) && ($detail_book['media_type'] === 'ebook' || $detail_book['media_type'] === 'audiobook')) {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            $media_name = $detail_book['media_type'] === 'ebook' ? 'eBook' : 'Audiobook';
            if (!$is_borrowed) {
                $message = "Anda tidak sedang meminjam $media_name ini.";
                $message_type = 'danger';
            } else {
                $conn->query("
                    UPDATE borrowings 
                    SET status = 'returned', return_date = NOW() 
                    WHERE id = $borrowing_id
                ");
                $conn->query("
                    UPDATE books 
                    SET stock_available = LEAST(stock_total, stock_available + 1) 
                    WHERE id = $detail_id
                ");
                header("Location: catalog.php?id=$detail_id&success=return_ebook");
                exit;
            }
        }

        if (isset($_POST['join_queue']) && $detail_book['media_type'] !== 'audiovisual') {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            $media_name = 'Buku Fisik';
            if ($detail_book['media_type'] === 'ebook') $media_name = 'eBook';
            elseif ($detail_book['media_type'] === 'audiobook') $media_name = 'Audiobook';
            if ($is_borrowed || $is_queued || $active_order) {
                $message = "Anda sudah meminjam, memesan, atau sedang mengantre untuk koleksi ini.";
                $message_type = 'danger';
            } else {
                if ($effective_stock > 0) {
                    $message = "Stok $media_name ini tersedia. Silakan langsung pinjam atau pesan.";
                    $message_type = 'danger';
                } else {
                    $conn->query("
                        INSERT INTO borrowings (member_id, book_id, borrow_date, due_date, status)
                        VALUES ($member_id, $detail_id, NULL, NULL, 'queued')
                    ");
                    header("Location: catalog.php?id=$detail_id&success=join_queue");
                    exit;
                }
            }
        }

        if (isset($_POST['leave_queue']) && $detail_book['media_type'] !== 'audiovisual') {
            if (!isset($_SESSION['member_id'])) {
                header("Location: login.php");
                exit;
            }
            $member_id = (int)$_SESSION['member_id'];
            $conn->query("
                DELETE FROM borrowings 
                WHERE member_id = $member_id AND book_id = $detail_id AND status = 'queued'
            ");
            header("Location: catalog.php?id=$detail_id&success=leave_queue");
            exit;
        }
    }
}

// Fetch distinct languages
$languages_res = $conn->query("SELECT DISTINCT bahasa FROM books WHERE bahasa IS NOT NULL AND bahasa != '' ORDER BY bahasa");
$languages = [];
if ($languages_res) {
    while ($l_row = $languages_res->fetch_assoc()) {
        $languages[] = $l_row['bahasa'];
    }
}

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

if(!$result){
    die("SQL Error: " . $conn->error);
}

// Group books by type
$books_by_type = [
    'physical' => [],
    'ebook' => [],
    'audiovisual' => [],
    'audiobook' => []
];

$total_count = 0;
if ($result && $result->num_rows > 0) {
    while ($book = $result->fetch_assoc()) {
        $books_by_type[$book['media_type']][] = $book;
        $total_count++;
    }
}

$type_config = [
    'physical' => ['label' => 'Buku Fisik', 'icon' => 'fa-solid fa-book', 'color' => 'var(--color-accent)'],
    'ebook' => ['label' => 'E-Book (Digital)', 'icon' => 'fa-solid fa-book-open', 'color' => 'var(--color-success)'],
    'audiovisual' => ['label' => 'Film (Audiovisual)', 'icon' => 'fa-solid fa-video', 'color' => 'var(--color-primary)'],
    'audiobook' => ['label' => 'Audiobook', 'icon' => 'fa-solid fa-headphones', 'color' => '#f59e0b']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Koleksi - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body>

<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<div class="main" style="flex-direction: column; gap: 1rem;">
    <div class="vu-section-header" style="margin-top: 1rem;">
        <h2><i class="fa-solid fa-book"></i> Katalog Koleksi </h2>
    </div>
    <p style="color: var(--color-text-light); margin-bottom: 1.5rem;">Cari dan temukan koleksi perpustakaan digital kami secara real-time.</p>

    <!-- Unified Search and Filters Panel -->
    <form method="get" id="search-form" onsubmit="return false;" style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.5rem; background-color: #f3cdc4; padding: 1.25rem; border: 1px solid var(--color-border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); width: 100%; box-sizing: border-box; align-items: flex-end;">
        
        <!-- Jenis Koleksi Filter -->
        <div style="display: flex; flex-direction: column; gap: 0.35rem; width: 220px; min-width: 180px;">
            <label for="filter-media-type" style="font-size: 0.85rem; font-weight: 600; color: var(--color-text-light);">Jenis Koleksi</label>
            <select id="filter-media-type" style="padding: 0 1rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); font-size: 0.9rem; height: 48px; background-color: white; width: 100%; box-sizing: border-box; font-family: var(--font-sans); cursor: pointer;">
                <option value="all" <?= $media_filter === 'all' || empty($media_filter) ? 'selected' : '' ?>>Semua Jenis Koleksi</option>
                <option value="physical" <?= $media_filter === 'physical' ? 'selected' : '' ?>>Buku Fisik</option>
                <option value="ebook" <?= $media_filter === 'ebook' ? 'selected' : '' ?>>E-Book</option>
                <option value="audiovisual" <?= $media_filter === 'audiovisual' ? 'selected' : '' ?>>Film (Audiovisual)</option>
                <option value="audiobook" <?= $media_filter === 'audiobook' ? 'selected' : '' ?>>Audiobook</option>
            </select>
        </div>

        <!-- Bahasa Filter -->
        <div style="display: flex; flex-direction: column; gap: 0.35rem; width: 180px; min-width: 140px;">
            <label for="filter-bahasa" style="font-size: 0.85rem; font-weight: 600; color: var(--color-text-light);">Bahasa</label>
            <select id="filter-bahasa" style="padding: 0 1rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); font-size: 0.9rem; height: 48px; background-color: white; width: 100%; box-sizing: border-box; font-family: var(--font-sans); cursor: pointer;">
                <option value="all" <?= $bahasa_filter === 'all' || empty($bahasa_filter) ? 'selected' : '' ?>>Semua Bahasa</option>
                <?php foreach ($languages as $lang): ?>
                    <option value="<?= htmlspecialchars($lang) ?>" <?= $bahasa_filter === $lang ? 'selected' : '' ?>><?= htmlspecialchars($lang) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Search Input (Expanded) -->
        <div style="display: flex; flex-direction: column; gap: 0.35rem; flex: 1; min-width: 280px;">
            <label for="search-input" style="font-size: 0.85rem; font-weight: 600; color: var(--color-text-light);">Kata Kunci Pencarian</label>
            <div style="position: relative; width: 100%;">
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: var(--color-text-light);"></i>
                <input type="text" name="search" id="search-input" placeholder="Masukkan judul, pengarang, sutradara, atau subjek..." value="<?= htmlspecialchars($search) ?>" autocomplete="off" style="padding-left: 3rem; height: 48px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); width: 100%; font-size: 0.95rem; box-sizing: border-box; font-family: var(--font-sans);">
            </div>
        </div>

        <!-- Cari Button -->
        <button type="submit" class="vu-bg-blue" style="height: 48px; padding: 0 2rem; border-radius: var(--radius-sm); font-weight: bold; border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; font-family: var(--font-sans); transition: var(--transition-fast);">
             Cari
        </button>
    </form>

    <!-- Detail View Wrapper (Visible if ID is set) -->
    <?php if ($detail_book): ?>
    <div id="book-detail-wrapper" style="width: 100%;">
        <div class="actions-panel">
            <a href="catalog.php" id="back-to-catalog-btn" class="btn btn-secondary" style="font-weight: bold; border-radius: var(--radius-md);"><i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog</a>
        </div>

        <div class="vu-section-header" style="margin-top: 1rem;">
            <h2><i class="fa-solid fa-book-open"></i> Detail Informasi Koleksi</h2>
        </div>

        <?php if(!empty($message)): ?>
            <div class="alert alert-<?= $message_type === 'success' ? 'success' : 'danger' ?>" style="width: 100%; margin-top: 1rem; margin-bottom: 1rem; box-sizing: border-box;">
                <i class="fa-solid <?= $message_type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="detail-grid" style="margin-top: 1rem;">
            <!-- Left Column: Cover & Badge -->
            <div class="book-detail-cover-card" style="padding: 1.5rem; background-color: white;">
                <?php if (!empty($detail_book['cover_image'])): ?>
                    <img src="../<?= htmlspecialchars($detail_book['cover_image']) ?>" class="book-detail-cover" alt="Cover">
                <?php else: ?>
                    <div class="book-card-placeholder" style="width: 100%; aspect-ratio: 3/4; border-radius: var(--radius-sm); min-height: 250px;">
                        <i class="<?= $detail_book['media_type'] === 'audiovisual' ? 'fa-solid fa-video' : ($detail_book['media_type'] === 'audiobook' ? 'fa-solid fa-headphones' : 'fa-solid fa-book') ?>" style="font-size: 4rem; color: var(--color-accent); margin-bottom: 1rem;"></i>
                        <span style="font-size: 1rem; font-weight: bold; color: var(--color-text-light);"><?= $detail_book['media_type'] === 'audiovisual' ? 'Tidak ada poster' : 'Tidak ada cover' ?></span>
                    </div>
                <?php endif; ?>
                
                <div style="text-align: center; width: 100%; padding-top: 1rem; border-top: 1px solid var(--color-border); margin-top: 0.5rem;">
                    <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Format Media</div>
                    <?php 
                    $media_badge_class = 'archived';
                    $media_badge_style = '';
                    $media_badge_label = 'Buku Fisik (Hardcopy)';
                    if ($detail_book['media_type'] === 'ebook') {
                        $media_badge_class = 'available';
                        $media_badge_label = 'E-Book (Digital)';
                    } elseif ($detail_book['media_type'] === 'audiovisual') {
                        $media_badge_style = 'background-color: var(--color-primary); color: white; border-color: var(--color-primary);';
                        $media_badge_label = 'Film (Audiovisual)';
                    } elseif ($detail_book['media_type'] === 'audiobook') {
                        $media_badge_style = 'background-color: #f59e0b; color: white; border-color: #f59e0b;';
                        $media_badge_label = 'Audiobook (Suara)';
                    }
                    ?>
                    <span class="status-badge <?= $media_badge_class ?>" style="font-size: 0.85rem; font-weight: bold; padding: 0.4rem 1rem; border-radius: 4px; display: inline-block; <?= $media_badge_style ?>">
                        <?= $media_badge_label ?>
                    </span>
                </div>

                <?php if ($detail_book['media_type'] === 'physical'): ?>
                    <div style="text-align: center; width: 100%; padding-top: 1rem; margin-top: 0.5rem; border-top: 1px solid #f1f5f9;">
                        <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Ketersediaan Stok</div>
                        <div style="font-size: 1.75rem; font-weight: 800; color: var(--vu-navy-dark);"><?= $detail_book['stock_available'] ?> <span style="font-size: 1rem; font-weight: 500; color: var(--color-text-light);">/ <?= $detail_book['stock_total'] ?> buku</span></div>
                    </div>
                <?php elseif ($detail_book['media_type'] === 'audiovisual'): ?>
                    <div style="text-align: center; width: 100%; padding-top: 1rem; margin-top: 0.5rem; border-top: 1px solid #f1f5f9;">
                        <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Ketersediaan</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-primary);"><i class="fa-solid fa-circle-check"></i> Tersedia Online</div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; width: 100%; padding-top: 1rem; margin-top: 0.5rem; border-top: 1px solid #f1f5f9;">
                        <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Stok Digital Tersedia</div>
                        <div style="font-size: 1.75rem; font-weight: 800; color: var(--color-success);"><?= $detail_book['stock_available'] ?> <span style="font-size: 1rem; font-weight: 500; color: var(--color-text-light);">/ <?= $detail_book['stock_total'] ?> salinan</span></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Book Metadata Table -->
            <div class="borrow-wrapper" style="max-width: 100%; padding: 2rem; margin-bottom: 0; background-color: white; display: flex; flex-direction: column; justify-content: space-between; gap: 2rem;">
                <div>
                    <h3 style="font-family: var(--font-serif); font-size: 1.75rem; font-weight: 800; color: var(--vu-navy-dark); margin-bottom: 0.25rem; line-height: 1.3;">
                        <?= htmlspecialchars($detail_book['judul']) ?>
                    </h3>
                    <p style="font-size: 1rem; color: var(--color-text-light); margin-bottom: 1.5rem;">
                        <?php 
                        $pengarang = htmlspecialchars($detail_book['pengarang'] ?: 'Anonim');
                        $link = 'catalog.php?search=' . urlencode($detail_book['pengarang'] ?: 'Anonim');
                        $clickable_pengarang = '<a href="' . $link . '" style="color: var(--vu-blue); text-decoration: underline;"><strong>' . $pengarang . '</strong></a>';
                        echo $detail_book['media_type'] === 'audiovisual' ? 'Sutradara: ' . $clickable_pengarang : 'oleh ' . $clickable_pengarang;
                        ?>
                    </p>

                    <table class="detail-table" style="margin-bottom: 0; box-shadow: none; border: none; border-collapse: collapse;">
                        <?php if ($detail_book['media_type'] === 'physical'): ?>
                        <tr>
                            <td style="font-weight: bold; width: 180px; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Nomor Panggil</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border); font-family: monospace; font-size: 1rem; font-weight: bold;"><?= htmlspecialchars($detail_book['nomor_panggil']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($detail_book['media_type'] !== 'audiovisual' && $detail_book['media_type'] !== 'audiobook'): ?>
                        <tr>
                            <td style="font-weight: bold; width: 180px; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Penerbitan</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['penerbit'] ?: '-') ?></td>
                        </tr>
                        <?php else: ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Tahun Rilis</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['tahun'] ?: '-') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($detail_book['media_type'] !== 'audiovisual' && $detail_book['media_type'] !== 'audiobook'): ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">ISBN</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['isbn'] ?: '-') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($detail_book['media_type'] === 'audiobook' && !empty($detail_book['durasi'])): ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Durasi</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['durasi']) ?></td>
                        </tr>
                        <?php endif; ?>

                        <?php if ($detail_book['media_type'] === 'ebook' || $detail_book['media_type'] === 'audiobook'): ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Bahasa</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['bahasa'] ?: '-') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($detail_book['media_type'] === 'ebook' || $detail_book['media_type'] === 'audiobook' || $detail_book['media_type'] === 'physical'): ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Subjek</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);">
                                <?php if (!empty($detail_book['subjek'])): ?>
                                    <?php 
                                    $subjek_list = explode(',', $detail_book['subjek']);
                                    $subjek_links = [];
                                    foreach ($subjek_list as $s) {
                                        $s = trim($s);
                                        if (!empty($s)) {
                                            $subjek_links[] = '<a href="catalog.php?search=' . urlencode($s) . '" style="color: var(--vu-blue); text-decoration: underline;">' . htmlspecialchars($s) . '</a>';
                                        }
                                    }
                                    echo implode(', ', $subjek_links);
                                    ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Kepemilikan</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['department_name'] ?: '-') ?></td>
                        </tr>
                        <?php if ($detail_book['media_type'] === 'physical'): ?>
                        <tr>
                            <td style="font-weight: bold; background-color: var(--color-primary-bg); padding: 0.75rem 1rem; border: 1px solid var(--color-border);">Deskripsi Fisik</td>
                            <td style="padding: 0.75rem 1rem; border: 1px solid var(--color-border);"><?= htmlspecialchars($detail_book['dimensi_buku'] ?: '-') ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    <?php if (!empty($detail_book['synopsis'])): ?>
                        <div style="margin-top: 1.5rem; border-top: 1px solid var(--color-border); padding-top: 1.5rem;">
                            <h4 style="font-family: var(--font-serif); font-size: 1.25rem; font-weight: 700; color: var(--vu-navy-dark); margin-bottom: 0.5rem;"><?= $detail_book['media_type'] === 'audiovisual' ? 'Sinopsis Film' : 'Sinopsis' ?></h4>
                            <p style="font-size: 0.95rem; line-height: 1.7; color: var(--color-text); text-align: justify; white-space: pre-line; margin-bottom: 0;"><?= htmlspecialchars($detail_book['synopsis']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Format-Specific Member Action Container -->
                <div style="border-top: 1px solid var(--color-border); padding-top: 1.5rem; display: flex; align-items: center; width: 100%;">
                    <?php if ($detail_book['media_type'] === 'ebook' || $detail_book['media_type'] === 'audiobook'): ?>
                        <?php 
                        $media_name = $detail_book['media_type'] === 'ebook' ? 'eBook' : 'Audiobook';
                        $read_link = $detail_book['media_type'] === 'ebook' ? "read.php?id=$detail_id" : "listen.php?id=$detail_id";
                        $read_label = $detail_book['media_type'] === 'ebook' ? "Baca Online" : "Dengar Online";
                        $read_icon = $detail_book['media_type'] === 'ebook' ? "fa-book-open" : "fa-headphones";
                        $btn_color_style = $detail_book['media_type'] === 'ebook' ? '' : 'background-color: #f59e0b; border-color: #f59e0b; color: white;';
                        ?>
                        <?php if (isset($_SESSION['member_id'])): ?>
                            <?php if ($is_borrowed): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                    <p style="font-size: 0.9rem; color: var(--color-text-light);"><i class="fa-solid fa-circle-check" style="color: var(--color-success);"></i> Anda sedang meminjam <?= $media_name ?> ini secara aktif. Silakan pilih aksi di bawah.</p>
                                    <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                        <?php if ($detail_book['media_type'] === 'audiobook' && empty($detail_book['audio_file'])): ?>
                                            <p style="color: var(--color-danger); font-weight: bold; width: 100%;"><i class="fa-solid fa-circle-exclamation"></i> Berkas audio belum diunggah oleh pustakawan.</p>
                                        <?php else: ?>
                                            <a href="<?= $read_link ?>" class="vu-btn-blue" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; <?= $btn_color_style ?>">
                                                <i class="fa-solid <?= $read_icon ?>" style="font-size: 1.1rem;"></i> <?= $read_label ?>
                                            </a>
                                        <?php endif; ?>
                                        <form method="post" style="flex: 1; min-width: 200px; margin: 0;">
                                            <button type="submit" name="return_ebook" class="btn btn-secondary" style="width: 100%; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; font-weight: 700; border: 1px solid var(--color-danger); color: var(--color-danger); background: white; cursor: pointer; transition: all var(--transition-fast);">
                                                <i class="fa-solid fa-undo"></i> Kembalikan <?= $media_name ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php elseif ($is_queued): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                    <div style="background-color: rgba(79, 70, 229, 0.05); border: 1px dashed var(--color-accent); border-radius: var(--radius-md); padding: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                        <i class="fa-solid fa-user-clock" style="color: var(--color-accent); font-size: 1.25rem; margin-top: 2px;"></i>
                                        <div style="font-size: 0.95rem; color: var(--color-text); line-height: 1.5;">
                                            Anda sedang mengantre untuk <?= $media_name ?> ini.<br>
                                            <strong>Posisi Antrean Anda: <span style="color: var(--color-accent); font-size: 1.1rem; font-weight: 800;"><?= $queue_pos ?></span></strong>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                        <?php if ($detail_book['media_type'] === 'ebook'): ?>
                                            <a href="read.php?id=<?= $detail_id ?>&preview=1" class="btn btn-secondary" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                                <i class="fa-solid fa-eye"></i> Baca Preview
                                            </a>
                                        <?php endif; ?>
                                        <form method="post" style="flex: 1; min-width: 200px; margin: 0;">
                                            <button type="submit" name="leave_queue" class="btn btn-secondary" style="width: 100%; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; font-weight: 700; border: 1px solid var(--color-danger); color: var(--color-danger); background: white; cursor: pointer; transition: all var(--transition-fast);">
                                                <i class="fa-solid fa-ban"></i> Batalkan Antrean
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php if ($effective_stock > 0): ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <p style="font-size: 0.9rem; color: var(--color-text-light);"><i class="fa-solid fa-info-circle" style="color: var(--vu-blue);"></i> <?= $media_name ?> tersedia untuk dipinjam digital. <?= $detail_book['media_type'] === 'ebook' ? 'Baca' : 'Dengar' ?> online langsung di browser.</p>
                                        <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                            <form method="post" style="flex: 1; margin: 0;">
                                                <button type="submit" name="borrow_ebook" class="vu-btn-blue" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; <?= $btn_color_style ?>">
                                                    <i class="fa-solid fa-plus-circle" style="font-size: 1.1rem;"></i> Pinjam <?= $media_name ?> (Digital)
                                                </button>
                                            </form>
                                            <?php if ($detail_book['media_type'] === 'ebook'): ?>
                                                <a href="read.php?id=<?= $detail_id ?>&preview=1" class="btn btn-secondary" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                                    <i class="fa-solid fa-eye"></i> Baca Preview
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <div style="background-color: rgba(244, 63, 94, 0.05); border: 1px dashed var(--color-danger); border-radius: var(--radius-md); padding: 1.25rem; width: 100%; display: flex; align-items: flex-start; gap: 0.75rem;">
                                            <i class="fa-solid fa-circle-exclamation" style="color: var(--color-danger); font-size: 1.25rem; margin-top: 2px;"></i>
                                            <div style="font-size: 0.9rem; color: var(--color-text); line-height: 1.5;">
                                                <?php if ($detail_book['stock_available'] > 0): ?>
                                                    Koleksi sedang diantre oleh pengguna lain, silakan antre terlebih dahulu. (Antrean saat ini: <?= $total_queue_count ?> orang).
                                                <?php else: ?>
                                                    Semua salinan digital <?= $media_name ?> ini sedang dipinjam oleh anggota lain. Anda dapat mengantre untuk mendapatkannya saat tersedia.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                            <form method="post" style="flex: 1; margin: 0;">
                                                <button type="submit" name="join_queue" class="vu-btn-blue" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; <?= $btn_color_style ?>">
                                                    <i class="fa-solid fa-users" style="font-size: 1.1rem;"></i> Antre <?= $media_name ?> (Digital)
                                                </button>
                                            </form>
                                            <?php if ($detail_book['media_type'] === 'ebook'): ?>
                                                <a href="read.php?id=<?= $detail_id ?>&preview=1" class="btn btn-secondary" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                                    <i class="fa-solid fa-eye"></i> Baca Preview
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                <p style="font-size: 0.9rem; color: var(--color-text-light);"><i class="fa-solid fa-triangle-exclamation" style="color: var(--color-warning);"></i> Anda harus login sebagai anggota untuk meminjam dan <?= $detail_book['media_type'] === 'ebook' ? 'membaca' : 'mendengarkan' ?> <?= $media_name ?> ini.</p>
                                <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                    <a href="login.php?redirect=<?= urlencode('catalog.php?id=' . $detail_id) ?>" class="vu-btn-gold" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                        <i class="fa-solid fa-arrow-right-to-bracket" style="font-size: 1.1rem;"></i> Login untuk Meminjam
                                    </a>
                                    <?php if ($detail_book['media_type'] === 'ebook'): ?>
                                        <a href="read.php?id=<?= $detail_id ?>&preview=1" class="btn btn-secondary" style="flex: 1; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                            <i class="fa-solid fa-eye"></i> Baca Preview
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($detail_book['media_type'] === 'audiovisual'): ?>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                            <div style="background-color: rgba(99, 102, 241, 0.05); border: 1px dashed var(--color-primary); border-radius: var(--radius-md); padding: 1.25rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                <i class="fa-solid fa-video" style="color: var(--color-primary); font-size: 1.25rem; margin-top: 2px;"></i>
                                <div style="font-size: 0.9rem; color: var(--color-text); line-height: 1.5;">
                                    Koleksi ini berbentuk <strong>Film (Audiovisual)</strong> dan tersedia secara online. Anda tidak perlu meminjam atau mengantre untuk menonton film ini. Klik tombol di bawah untuk langsung memutar film.
                                </div>
                            </div>
                            <a href="<?= htmlspecialchars($detail_book['external_link']) ?>" target="_blank" class="vu-btn-blue" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; background-color: var(--color-primary); border-color: var(--color-primary); color: white; text-decoration: none; font-weight: bold;">
                                <i class="fa-solid fa-circle-play" style="font-size: 1.25rem;"></i> Putar Film / Akses Link Eksternal
                            </a>
                        </div>
                    <?php else: ?>
                        <?php if (isset($_SESSION['member_id'])): ?>
                            <?php if ($active_order): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                    <div style="background-color: rgba(79, 70, 229, 0.05); border: 1px dashed var(--color-accent); border-radius: var(--radius-md); padding: 1.25rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                        <i class="fa-solid fa-circle-info" style="color: var(--color-accent); font-size: 1.25rem; margin-top: 2px;"></i>
                                        <div style="font-size: 0.95rem; color: var(--color-text); line-height: 1.5;">
                                            Anda telah memesan buku fisik ini.<br>
                                            <strong>Status Pesanan: <span class="status-badge <?= $active_order['status'] == 'belum diproses' ? 'archived' : ($active_order['status'] == 'sedang diproses' ? 'maintenance' : ($active_order['status'] == 'sudah siap' ? 'available' : 'returned')) ?>" style="font-weight: 800; font-size: 0.8rem; padding: 0.25rem 0.6rem;"><?= htmlspecialchars($active_order['status']) ?></span></strong><br>
                                            Silakan datang ke meja sirkulasi perpustakaan untuk mengambil buku Anda jika status sudah "sudah siap".
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($is_borrowed): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                    <div style="background-color: rgba(16, 185, 129, 0.05); border: 1px dashed var(--color-success); border-radius: var(--radius-md); padding: 1.25rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                        <i class="fa-solid fa-circle-check" style="color: var(--color-success); font-size: 1.25rem; margin-top: 2px;"></i>
                                        <div style="font-size: 0.95rem; color: var(--color-text); line-height: 1.5;">
                                            Anda sedang meminjam buku fisik ini secara aktif. Silakan kembalikan buku ke perpustakaan terlebih dahulu jika ingin memesannya kembali.
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($is_queued): ?>
                                <?php if ($detail_book['stock_available'] > 0 && $queue_pos <= $detail_book['stock_available']): ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <div style="background-color: rgba(16, 185, 129, 0.05); border: 1px dashed var(--color-success); border-radius: var(--radius-md); padding: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                            <i class="fa-solid fa-clipboard-check" style="color: var(--color-success); font-size: 1.25rem; margin-top: 2px;"></i>
                                            <div style="font-size: 0.95rem; color: var(--color-text); line-height: 1.5;">
                                                Buku fisik yang Anda antrekan sudah tersedia. Silakan pesan buku ini sekarang.<br>
                                                <strong>Posisi Antrean Anda: <span style="color: var(--color-success); font-size: 1.1rem; font-weight: 800;"><?= $queue_pos ?></span></strong>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                                            <form method="post" style="flex: 1; min-width: 200px; margin: 0;">
                                                <button type="submit" name="claim_physical_queue" class="vu-btn-blue" style="width: 100%; justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; background-color: var(--color-success); color: white; font-weight: bold;">
                                                    <i class="fa-solid fa-receipt"></i> Pesan Buku Ini
                                                </button>
                                            </form>
                                            <form method="post" style="flex: 1; min-width: 150px; margin: 0;">
                                                <button type="submit" name="leave_queue" class="btn btn-secondary" style="width: 100%; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; font-weight: 700; border: 1px solid var(--color-danger); color: var(--color-danger); background: white; cursor: pointer; transition: all var(--transition-fast);">
                                                    <i class="fa-solid fa-ban"></i> Batal Antre
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <div style="background-color: rgba(79, 70, 229, 0.05); border: 1px dashed var(--color-accent); border-radius: var(--radius-md); padding: 1rem; display: flex; align-items: flex-start; gap: 0.75rem; width: 100%;">
                                            <i class="fa-solid fa-user-clock" style="color: var(--color-accent); font-size: 1.25rem; margin-top: 2px;"></i>
                                            <div style="font-size: 0.95rem; color: var(--color-text); line-height: 1.5;">
                                                Anda sedang mengantre untuk Buku Fisik ini.<br>
                                                <strong>Posisi Antrean Anda: <span style="color: var(--color-accent); font-size: 1.1rem; font-weight: 800;"><?= $queue_pos ?></span></strong>
                                            </div>
                                        </div>
                                        <form method="post" style="width: 100%; margin: 0;">
                                            <button type="submit" name="leave_queue" class="btn btn-secondary" style="width: 100%; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; font-weight: 700; border: 1px solid var(--color-danger); color: var(--color-danger); background: white; cursor: pointer; transition: all var(--transition-fast);">
                                                <i class="fa-solid fa-ban"></i> Batalkan Antrean
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($effective_stock > 0): ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <p style="font-size: 0.9rem; color: var(--color-text-light);"><i class="fa-solid fa-info-circle" style="color: var(--vu-blue);"></i> Koleksi ini tersedia secara fisik di rak perpustakaan. Pesan sekarang untuk mengambilnya di sirkulasi.</p>
                                        <form method="post" style="width: 100%; margin: 0;">
                                            <button type="submit" name="reserve_physical" class="vu-btn-blue" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; background-color: var(--color-primary); color: white; border-color: var(--color-primary); font-weight: bold;">
                                                <i class="fa-solid fa-receipt"></i> Pesan Buku Fisik
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                        <div style="background-color: rgba(244, 63, 94, 0.05); border: 1px dashed var(--color-danger); border-radius: var(--radius-md); padding: 1.25rem; width: 100%; display: flex; align-items: flex-start; gap: 0.75rem;">
                                            <i class="fa-solid fa-circle-exclamation" style="color: var(--color-danger); font-size: 1.25rem; margin-top: 2px;"></i>
                                            <div style="font-size: 0.9rem; color: var(--color-text); line-height: 1.5;">
                                                <?php if ($detail_book['stock_available'] > 0): ?>
                                                    Koleksi sedang diantre oleh pengguna lain, silakan antre terlebih dahulu. (Antrean saat ini: <?= $total_queue_count ?> orang).
                                                <?php else: ?>
                                                    Semua salinan fisik buku ini sedang dipinjam atau tidak tersedia di perpustakaan. Anda dapat mengantre untuk mendapatkannya saat tersedia.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <form method="post" style="width: 100%; margin: 0;">
                                            <button type="submit" name="join_queue" class="vu-btn-blue" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; width: 100%; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; background-color: var(--color-accent); color: white; font-weight: bold;">
                                                <i class="fa-solid fa-users"></i> Antre Buku Fisik
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem; width: 100%;">
                                <p style="font-size: 0.9rem; color: var(--color-text-light);"><i class="fa-solid fa-triangle-exclamation" style="color: var(--color-warning);"></i> Anda harus login sebagai anggota untuk memesan koleksi fisik ini.</p>
                                <a href="login.php?redirect=<?= urlencode('catalog.php?id=' . $detail_id) ?>" class="vu-btn-gold" style="justify-content: center; height: 48px; border-radius: var(--radius-sm); font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <i class="fa-solid fa-arrow-right-to-bracket" style="font-size: 1.1rem;"></i> Login untuk Memesan
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Catalog List Wrapper (Hidden if ID is set, otherwise visible) -->
    <div id="catalog-list-wrapper" style="<?= $detail_book ? 'display: none;' : '' ?>; width: 100%;">
        <!-- Layout Toggle Buttons -->
        <div class="view-toggle-panel">
            <button id="view-grid-btn" class="view-toggle-btn">
                <i class="fa-solid fa-grip"></i> Grid Card
            </button>
            <button id="view-table-btn" class="view-toggle-btn">
                <i class="fa-solid fa-table-list"></i> Tabel List
            </button>
        </div>

        <!-- Grid View Wrapper -->
        <div id="catalog-grid-wrapper">
            <div class="books-grid" id="books-grid-body">
                <?php if ($total_count == 0): ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--color-text-light); background-color: var(--color-card-bg); border: 1px solid var(--color-border); border-radius: var(--radius-md);">
                        <i class="fa-solid fa-book-open" style="font-size: 3rem; color: var(--vu-blue); margin-bottom: 1rem; display: block;"></i>
                        Koleksi tidak ditemukan.
                    </div>
                <?php else: ?>
                    <?php foreach ($books_by_type as $m_type => $type_books): ?>
                        <?php if (count($type_books) == 0) continue; ?>
                        
                        <div style="grid-column: 1 / -1; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid <?= $type_config[$m_type]['color'] ?>; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="<?= $type_config[$m_type]['icon'] ?>" style="font-size: 1.25rem; color: <?= $type_config[$m_type]['color'] ?>;"></i>
                            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--vu-navy-dark);"><?= $type_config[$m_type]['label'] ?> (<?= count($type_books) ?>)</h3>
                        </div>
                        
                        <?php foreach ($type_books as $book): 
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
                                            <i class="<?= $book['media_type'] === 'audiovisual' ? 'fa-solid fa-video' : ($book['media_type'] === 'audiobook' ? 'fa-solid fa-headphones' : 'fa-solid fa-book') ?>" style="color: var(--vu-blue);"></i>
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
                                        <?= $book['media_type'] === 'audiovisual' ? 'Sutradara: ' . htmlspecialchars($book['pengarang'] ?: 'Anonim') : 'oleh ' . htmlspecialchars($book['pengarang'] ?: 'Anonim') ?>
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
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Table View Wrapper -->
        <div id="catalog-table-wrapper" style="display: none;">
            <table>
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th>Format</th>
                        <th>Pengarang</th>
                        <th>Stok Tersedia</th>
                        <th>Aksi / Status</th>
                    </tr>
                </thead>
                <tbody id="books-table-body">
                    <?php if ($total_count == 0): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--color-text-light);">Koleksi tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books_by_type as $m_type => $type_books): ?>
                            <?php if (count($type_books) == 0) continue; ?>
                            
                            <tr>
                                <td colspan="5" style="background-color: #f8fafc; font-weight: bold; border-left: 4px solid <?= $type_config[$m_type]['color'] ?>; color: var(--vu-navy-dark); padding: 0.75rem 1rem;">
                                    <i class="<?= $type_config[$m_type]['icon'] ?>" style="color: <?= $type_config[$m_type]['color'] ?>; margin-right: 0.5rem;"></i>
                                    <?= $type_config[$m_type]['label'] ?> (<?= count($type_books) ?>)
                                </td>
                            </tr>
                            
                            <?php foreach ($type_books as $book): 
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
                                    <td><?= htmlspecialchars($book['pengarang'] ?: '-') ?></td>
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
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    var searchTimer;
    
    function performSearch() {
        var searchVal = $('#search-input').val();
        var mediaTypeVal = $('#filter-media-type').val();
        var bahasaVal = $('#filter-bahasa').val();
        var currentView = localStorage.getItem('catalogView') || 'grid';
        
        if ($('#book-detail-wrapper').length && $('#book-detail-wrapper').is(':visible')) {
            if (searchVal !== '' || mediaTypeVal !== 'all' || bahasaVal !== 'all') {
                $('#book-detail-wrapper').hide();
                $('#catalog-list-wrapper').show();
                
                var url = new URL(window.location.href);
                url.searchParams.delete('id');
                if (searchVal !== '') {
                    url.searchParams.set('search', searchVal);
                } else {
                    url.searchParams.delete('search');
                }
                if (mediaTypeVal !== 'all') {
                    url.searchParams.set('media_type', mediaTypeVal);
                } else {
                    url.searchParams.delete('media_type');
                }
                if (bahasaVal !== 'all') {
                    url.searchParams.set('bahasa', bahasaVal);
                } else {
                    url.searchParams.delete('bahasa');
                }
                window.history.replaceState({}, '', url.toString());
            }
        }
        
        $.ajax({
            url: 'search_ajax.php',
            type: 'GET',
            data: { 
                search: searchVal, 
                media_type: mediaTypeVal,
                bahasa: bahasaVal,
                view: currentView 
            },
            success: function(response) {
                if (currentView === 'grid') {
                    $('#books-grid-body').html(response);
                } else {
                    $('#books-table-body').html(response);
                }
            }
        });
    }
    
    // Bind search input keyup event
    $('#search-input').on('keyup input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(performSearch, 250);
    });
    
    // Bind filter changes
    $('#filter-media-type, #filter-bahasa').on('change', function() {
        performSearch();
    });
 
    // Sync search when layout is changed
    $('#view-grid-btn, #view-table-btn').on('click', function() {
        setTimeout(performSearch, 50);
    });

    // Dynamic back button
    $(document).on('click', '#back-to-catalog-btn', function(e) {
        e.preventDefault();
        $('#book-detail-wrapper').hide();
        $('#catalog-list-wrapper').show();
        $('#search-input').val('');
        $('#filter-media-type').val('all');
        $('#filter-bahasa').val('all');
        window.history.pushState({}, '', 'catalog.php');
        performSearch();
    });
});
</script>

</body>
</html>
