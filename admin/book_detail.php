<?php

require 'auth.php';

include 'header.php';

$id = (int)$_GET['id'];

$book = $conn->query("
SELECT
    books.*,
    departments.name department_name

FROM books

LEFT JOIN departments
ON departments.id = books.department_id

WHERE books.id = $id
")->fetch_assoc();

if(!$book){
    die("Book not found");
}
?>

<div class="dashboard-wrapper">
    <div class="actions-panel">
        <a href="books.php" class="btn btn-secondary">&larr; Kembali</a>
    </div>

    <h1>Detail Koleksi</h1>

    <div class="detail-grid">
        <!-- Left Column: Cover/Poster Card -->
        <div class="book-detail-cover-card">
            <?php if (!empty($book['cover_image'])): ?>
                <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="book-detail-cover" alt="Cover">
            <?php else: ?>
                <div class="book-card-placeholder" style="width: 100%; aspect-ratio: 3/4; border-radius: var(--radius-sm);">
                    <i class="<?= $book['media_type'] === 'audiovisual' ? 'fa-solid fa-video' : ($book['media_type'] === 'audiobook' ? 'fa-solid fa-headphones' : 'fa-solid fa-book') ?>" style="font-size: 3rem; color: var(--color-accent); margin-bottom: 1rem;"></i>
                    <span style="font-size: 0.9rem; font-weight: bold; color: var(--color-text-light);"><?= $book['media_type'] === 'audiovisual' ? 'Tidak ada poster' : 'Tidak ada cover' ?></span>
                </div>
            <?php endif; ?>
            <div style="text-align: center; width: 100%; padding-top: 0.5rem; border-top: 1px solid var(--color-border);">
                <?php if ($book['media_type'] === 'ebook'): ?>
                    <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Stok Digital Tersedia</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-success);"><?= $book['stock_available'] ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--color-text-light);">/ <?= $book['stock_total'] ?></span></div>
                <?php elseif ($book['media_type'] === 'audiovisual'): ?>
                    <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Format Koleksi</div>
                    <div style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary);"><i class="fa-solid fa-video" style="margin-right: 4px;"></i> Film (Online)</div>
                <?php elseif ($book['media_type'] === 'audiobook'): ?>
                    <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Format Koleksi</div>
                    <div style="font-size: 1.15rem; font-weight: 800; color: #f59e0b;"><i class="fa-solid fa-headphones" style="margin-right: 4px;"></i> Audiobook</div>
                <?php else: ?>
                    <div style="font-size: 0.75rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem;">Stok Tersedia</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-accent);"><?= $book['stock_available'] ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--color-text-light);">/ <?= $book['stock_total'] ?></span></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Detail Metadata -->
        <div class="borrow-wrapper" style="max-width: 100%; padding: 1.5rem; margin-bottom: 0; display: flex; flex-direction: column; justify-content: center;">
            <table class="detail-table" style="margin-bottom: 0; box-shadow: none; border: none;">
                <tr>
                    <td style="font-weight: 600; width: 200px; background-color: var(--color-primary-bg);">Format Koleksi</td>
                    <td style="font-weight: bold; color: <?= $book['media_type'] === 'ebook' ? 'var(--color-success)' : ($book['media_type'] === 'audiovisual' ? 'var(--color-primary)' : ($book['media_type'] === 'audiobook' ? '#f59e0b' : 'var(--color-text-dark)')) ?>;">
                        <?= $book['media_type'] === 'ebook' ? 'E-Book (Digital)' : ($book['media_type'] === 'audiovisual' ? 'Film (Audiovisual)' : ($book['media_type'] === 'audiobook' ? 'Audiobook' : 'Buku Fisik')) ?>
                    </td>
                </tr>
                <?php if ($book['media_type'] === 'ebook' && !empty($book['epub_file'])): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">File E-Book</td>
                    <td>
                        <a href="../<?= htmlspecialchars($book['epub_file']) ?>" target="_blank" class="action-link edit" style="height: auto; padding: 0.4rem 0.8rem; font-size: 0.85rem; font-weight: bold; display: inline-flex; align-items: center; gap: 0.35rem;">
                            <i class="fa-solid fa-file-arrow-down"></i> Unduh File EPUB
                        </a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'audiobook' && !empty($book['audio_file'])): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">File Audiobook</td>
                    <td>
                        <a href="../<?= htmlspecialchars($book['audio_file']) ?>" target="_blank" class="action-link edit" style="height: auto; padding: 0.4rem 0.8rem; font-size: 0.85rem; font-weight: bold; display: inline-flex; align-items: center; gap: 0.35rem; background-color: #f59e0b; color: white; border-color: #f59e0b;">
                            <i class="fa-solid fa-file-arrow-down"></i> Unduh File Audiobook
                        </a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'audiovisual' && !empty($book['external_link'])): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Link Eksternal Film</td>
                    <td>
                        <a href="<?= htmlspecialchars($book['external_link']) ?>" target="_blank" class="action-link edit" style="height: auto; padding: 0.4rem 0.8rem; font-size: 0.85rem; font-weight: bold; display: inline-flex; align-items: center; gap: 0.35rem; background-color: var(--color-primary); color: white; border-color: var(--color-primary);">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Akses Film / Link Eksternal
                        </a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'physical'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Nomor Panggil</td>
                    <td><?= htmlspecialchars($book['nomor_panggil']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);"><?= $book['media_type'] === 'audiovisual' ? 'Judul Film' : 'Judul Buku' ?></td>
                    <td style="font-size: 1.1rem; font-weight: 700; color: var(--color-text-dark);"><?= htmlspecialchars($book['judul']) ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);"><?= $book['media_type'] === 'audiovisual' ? 'Sutradara' : 'Pengarang' ?></td>
                    <td><?= htmlspecialchars($book['pengarang'] ?: '-') ?></td>
                </tr>
                <?php if ($book['media_type'] !== 'audiovisual' && $book['media_type'] !== 'audiobook'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Penerbitan</td>
                    <td><?= htmlspecialchars($book['penerbit'] ?: '-') ?></td>
                </tr>
                <?php else: ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);"><?= $book['media_type'] === 'audiovisual' ? 'Tahun Rilis' : 'Tahun Terbit' ?></td>
                    <td><?= htmlspecialchars($book['tahun'] ?: '-') ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'audiobook' && !empty($book['durasi'])): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Durasi</td>
                    <td><?= htmlspecialchars($book['durasi']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] !== 'audiovisual' && $book['media_type'] !== 'audiobook'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">ISBN</td>
                    <td><?= htmlspecialchars($book['isbn'] ?: '-') ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'physical'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Deskripsi Fisik</td>
                    <td><?= htmlspecialchars($book['dimensi_buku'] ?: '-') ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'ebook' || $book['media_type'] === 'audiobook'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Bahasa</td>
                    <td><?= htmlspecialchars($book['bahasa'] ?: '-') ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($book['media_type'] === 'ebook' || $book['media_type'] === 'audiobook' || $book['media_type'] === 'physical'): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Subjek</td>
                    <td><?= htmlspecialchars($book['subjek'] ?: '-') ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Kepemilikan</td>
                    <td><?= htmlspecialchars($book['department_name'] ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">Status</td>
                    <td>
                        <span class="status-badge <?= $book['status'] ?>">
                            <?= $book['status'] == 'available' ? 'Tersedia' : ($book['status'] == 'maintenance' ? 'Diperbaiki' : ($book['status'] == 'lost' ? 'Hilang' : 'Diarsipkan')) ?>
                        </span>
                    </td>
                </tr>
                <?php if (!empty($book['synopsis'])): ?>
                <tr>
                    <td style="font-weight: 600; background-color: var(--color-primary-bg);">
                        <?php 
                        if ($book['media_type'] === 'audiovisual') {
                            echo 'Sinopsis Film';
                        } elseif ($book['media_type'] === 'ebook') {
                            echo 'Sinopsis E-Book';
                        } elseif ($book['media_type'] === 'audiobook') {
                            echo 'Sinopsis Audiobook';
                        } else {
                            echo 'Sinopsis Buku';
                        }
                        ?>
                    </td>
                    <td style="white-space: pre-line; line-height: 1.6;"><?= htmlspecialchars($book['synopsis']) ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <?php if ($book['media_type'] === 'ebook'): ?>
        <div style="background-color: rgba(16, 185, 129, 0.05); border: 1px dashed var(--color-success); border-radius: var(--radius-md); padding: 1.5rem; text-align: center; font-size: 0.95rem; color: var(--color-success); font-weight: bold; margin-bottom: 2rem;">
            <i class="fa-solid fa-circle-info" style="margin-right: 4px;"></i> Koleksi ini berbentuk E-Book (Digital). Anggota dapat meminjam secara digital untuk membaca secara online di browser (tidak dapat diunduh). Peminjaman digital dilakukan mandiri oleh anggota.
        </div>
    <?php elseif ($book['media_type'] === 'audiovisual'): ?>
        <div style="background-color: rgba(99, 102, 241, 0.05); border: 1px dashed var(--color-primary); border-radius: var(--radius-md); padding: 1.5rem; text-align: center; font-size: 0.95rem; color: var(--color-primary); font-weight: bold; margin-bottom: 2rem;">
            <i class="fa-solid fa-circle-info" style="margin-right: 4px;"></i> Koleksi ini berbentuk Film (Audiovisual). Anggota dapat langsung mengakses tautan film secara online tanpa perlu melakukan peminjaman.
        </div>
    <?php elseif ($book['media_type'] === 'audiobook'): ?>
        <div style="background-color: rgba(245, 158, 11, 0.05); border: 1px dashed #f59e0b; border-radius: var(--radius-md); padding: 1.5rem; text-align: center; font-size: 0.95rem; color: #f59e0b; font-weight: bold; margin-bottom: 2rem;">
            <i class="fa-solid fa-circle-info" style="margin-right: 4px;"></i> Koleksi ini berbentuk Audiobook. Anggota dapat langsung mendengarkan audiobook secara online melalui web player tanpa perlu melakukan peminjaman fisik.
        </div>
    <?php endif; ?>

    <?php if ($book['media_type'] !== 'audiovisual'): ?>
    <h2>Daftar Peminjam Saat Ini</h2>

    <?php
    $borrowers = $conn->query("
    SELECT
        members.*,
        borrowings.borrow_date,
        borrowings.due_date

    FROM borrowings

    INNER JOIN members
    ON members.id = borrowings.member_id

    WHERE
    borrowings.book_id = $id
    AND borrowings.status = 'borrowed'
    ");
    ?>

    <table>
        <thead>
            <tr>
                <th>Nama Anggota</th>
                <th>NIM</th>
                <th>Tanggal Pinjam</th>
                <th>Batas Pengembalian</th>
            </tr>
        </thead>
        <tbody>
            <?php if($borrowers->num_rows == 0): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: var(--color-text-light);">Tidak ada peminjaman saat ini.</td>
                </tr>
            <?php else: ?>
                <?php while($row = $borrowers->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <a href="member_detail.php?id=<?= $row['id'] ?>" style="font-weight: 600;">
                                <?= htmlspecialchars($row['nama']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td><?= htmlspecialchars($row['borrow_date']) ?></td>
                        <td><?= htmlspecialchars($row['due_date']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>