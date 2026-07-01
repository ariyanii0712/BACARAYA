<?php

require 'auth.php';

include 'header.php';

$search = $_GET['search'] ?? '';
$media_type = $_GET['media_type'] ?? '';

$where_clauses = [];
if (!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $where_clauses[] = "(books.judul LIKE '%$search_safe%' OR books.pengarang LIKE '%$search_safe%' OR books.nomor_panggil LIKE '%$search_safe%')";
}
if (!empty($media_type)) {
    $media_type_safe = $conn->real_escape_string($media_type);
    $where_clauses[] = "books.media_type = '$media_type_safe'";
}

$where = "";
if (count($where_clauses) > 0) {
    $where = "WHERE " . implode(" AND ", $where_clauses);
}

$placeholder = "Cari berdasarkan judul, pengarang/sutradara, atau nomor panggil...";
if ($media_type === 'physical') {
    $placeholder = "Cari buku fisik... (Contoh: Laskar Pelangi, Tere Liye, 800/FIS)";
} elseif ($media_type === 'ebook') {
    $placeholder = "Cari e-book... (Contoh: Filosofi Teras, Clean Code, 005/EBK)";
} elseif ($media_type === 'audiobook') {
    $placeholder = "Cari audiobook... (Contoh: Atomic Habits, James Clear, 150/ADB)";
} elseif ($media_type === 'audiovisual') {
    $placeholder = "Cari audiovisual... (Contoh: Tenggelamnya Kapal Van der Wijck, Hanung Bramantyo, 791/AV)";
}

$result = $conn->query("
SELECT
    books.*,
    departments.name department_name

FROM books

LEFT JOIN departments
ON departments.id = books.department_id

$where

ORDER BY books.judul
");
?>
<div class="dashboard-wrapper">
    <h1>Daftar Koleksi</h1>

    <div class="actions-panel">
        <a href="add_book.php" class="btn">
            Tambah Koleksi
        </a>
    </div>

    <!-- Search Bar -->
    <div class="searchbar">
        <form method="get">
            <select name="media_type" id="mediaTypeSelect" style="height: 48px; border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 0 2.5rem 0 1.25rem; font-family: var(--font-sans); font-size: 0.95rem; background-color: var(--color-card-bg); box-shadow: var(--shadow-sm); cursor: pointer; min-width: 180px; appearance: none; background-image: url(&quot;data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E&quot;); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1.1em;" onchange="this.form.submit()">
                <option value="">-- Semua Jenis --</option>
                <option value="physical" <?= $media_type === 'physical' ? 'selected' : '' ?>>Buku Fisik</option>
                <option value="ebook" <?= $media_type === 'ebook' ? 'selected' : '' ?>>E-Book</option>
                <option value="audiobook" <?= $media_type === 'audiobook' ? 'selected' : '' ?>>Audiobook</option>
                <option value="audiovisual" <?= $media_type === 'audiovisual' ? 'selected' : '' ?>>Audiovisual</option>
            </select>
            <div style="position: relative; flex: 1; min-width: 250px;">
                <input type="text" name="search" id="searchInput" placeholder="<?= htmlspecialchars($placeholder) ?>" value="<?= htmlspecialchars($search) ?>" autocomplete="off" style="width: 100%;">
                <div id="searchSuggestions" class="autocomplete-suggestions"></div>
            </div>
            <button type="submit">Cari</button>
            <?php if (!empty($search) || !empty($media_type)): ?>
                <a href="books.php" class="btn btn-secondary" style="height: 48px; display: inline-flex; align-items: center;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Panggil</th>
                <th>Format</th>
                <th>Judul Koleksi</th>
                <th>Pengarang / Sutradara</th>
                <th>Stok / Akses</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows == 0): ?>
                <tr>
                    <td colspan="8" style="text-align: center; color: var(--color-text-light);">Tidak ada koleksi.</td>
                </tr>
            <?php else: ?>
                <?php 
                $no = 1;
                while($book = $result->fetch_assoc()): 
                ?>
                    <tr class="clickable-row">
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($book['nomor_panggil'] ?: '-') ?></td>
                        <td>
                            <?php if ($book['media_type'] === 'ebook'): ?>
                                <span class="status-badge available" style="font-size: 0.7rem; font-weight: bold; border-radius: 4px; text-transform: uppercase;">E-Book</span>
                            <?php elseif ($book['media_type'] === 'audiovisual'): ?>
                                <span class="status-badge available" style="font-size: 0.7rem; font-weight: bold; border-radius: 4px; text-transform: uppercase; background-color: var(--color-warning); color: white;">Film</span>
                            <?php elseif ($book['media_type'] === 'audiobook'): ?>
                                <span class="status-badge available" style="font-size: 0.7rem; font-weight: bold; border-radius: 4px; text-transform: uppercase; background-color: #f59e0b; color: white;">Audiobook</span>
                            <?php else: ?>
                                <span class="status-badge archived" style="font-size: 0.7rem; font-weight: bold; border-radius: 4px; text-transform: uppercase;">Fisik</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="book-title-cell">
                                <?php if (!empty($book['cover_image'])): ?>
                                    <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="book-thumbnail" alt="Cover">
                                <?php else: ?>
                                    <div class="book-thumbnail" style="display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-bg); color: var(--color-accent); font-size: 1.25rem;">
                                        <?php if ($book['media_type'] === 'audiovisual'): ?>
                                            <i class="fa-solid fa-video"></i>
                                        <?php elseif ($book['media_type'] === 'audiobook'): ?>
                                            <i class="fa-solid fa-headphones"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-book"></i>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="book-title-container">
                                    <a href="book_detail.php?id=<?= $book['id'] ?>" class="row-link book-title-link" title="<?= htmlspecialchars($book['judul']) ?>">
                                        <?= htmlspecialchars($book['judul']) ?>
                                    </a>
                                    <?php if (!empty($book['department_name'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--color-text-light); margin-top: 0.15rem;">
                                            <i class="fa-solid fa-folder-open" style="font-size: 0.7rem;"></i> <?= htmlspecialchars($book['department_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($book['pengarang'] ?: '-') ?></td>
                        <td>
                            <?php if ($book['media_type'] === 'ebook'): ?>
                                <span style="color: var(--color-text-light); font-style: italic; font-weight: bold;">Digital (EPUB)</span>
                            <?php elseif ($book['media_type'] === 'audiovisual'): ?>
                                <span style="color: var(--color-text-light); font-style: italic; font-weight: bold;">Audiovisual (Online)</span>
                            <?php elseif ($book['media_type'] === 'audiobook'): ?>
                                <span style="color: var(--color-text-light); font-style: italic; font-weight: bold;">Audiobook (Online)</span>
                            <?php else: ?>
                                <strong style="color: var(--color-accent);"><?= $book['stock_available'] ?></strong> / <?= $book['stock_total'] ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?= $book['status'] ?>">
                                <?= $book['status'] == 'available' ? 'Tersedia' : ($book['status'] == 'maintenance' ? 'Diperbaiki' : ($book['status'] == 'lost' ? 'Hilang' : 'Diarsipkan')) ?>
                            </span>
                        </td>
                        <td style="width: 110px;">
                            <div class="table-actions">
                                <a class="action-link edit" href="edit_book.php?id=<?= $book['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <a class="action-link delete" href="delete_book.php?id=<?= $book['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus koleksi ini?')">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
$(document).ready(function() {
    var $searchField = $('#searchInput');
    var $suggestionsBox = $('#searchSuggestions');
    var $mediaTypeSelect = $('#mediaTypeSelect');

    $searchField.on('input', function() {
        var val = $(this).val();
        var mediaType = $mediaTypeSelect.val();

        if (val.length < 2) {
            $suggestionsBox.hide().empty();
            return;
        }

        $.getJSON('book_autocomplete.php', { q: val, media_type: mediaType }, function(data) {
            $suggestionsBox.empty();
            if (data.length > 0) {
                $.each(data, function(i, item) {
                    var displayText = item.judul;
                    if (item.pengarang) {
                        displayText += ' oleh ' + item.pengarang;
                    }
                    displayText += ' (' + item.format_label + ')';

                    var $div = $('<div class="autocomplete-suggestion"></div>').text(displayText);
                    $div.on('click', function() {
                        $searchField.val(item.judul);
                        $suggestionsBox.hide().empty();
                        $searchField.closest('form').submit();
                    });
                    $suggestionsBox.append($div);
                });
                $suggestionsBox.show();
            } else {
                $suggestionsBox.hide();
            }
        });
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#searchInput, #searchSuggestions').length) {
            $suggestionsBox.hide();
        }
    });
});
</script>

<?php include 'footer.php'; ?>