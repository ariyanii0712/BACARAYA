<?php

require 'auth.php';

include 'header.php';
require_once '../config/library_config.php';

$message = "";
$messageColor = "green";

$member = null;
if(isset($_POST['borrow_book']))
{
    $member_id = (int)$_POST['member_id'];
    $book_id = (int)$_POST['book_id'];
    $due_date = $_POST['due_date'];
    $overdue = $conn->query("
        SELECT COUNT(*) total
        FROM borrowings
        WHERE
            member_id = $member_id
        AND
            status = 'borrowed'
        AND
            due_date < CURDATE()
    ")->fetch_assoc();

    if($overdue['total'] > 0)
    {
        $message = "Member has overdue books and cannot borrow another book.";
        $messageColor = "red";
    }
    else
    {
        $borrowCount = $conn->query("
            SELECT COUNT(*) total
            FROM borrowings
            WHERE
                member_id = $member_id
            AND
                status = 'borrowed'
        ")->fetch_assoc();

        if($borrowCount['total'] >= MAX_BORROW_LIMIT)
        {
            $message = "Member already reached the maximum borrowing limit (" . MAX_BORROW_LIMIT . ").";
            $messageColor = "red";
        }
        else
        {
            $duplicate = $conn->query("
                SELECT COUNT(*) total
                FROM borrowings
                WHERE
                    member_id = $member_id
                AND
                    book_id = $book_id
                AND
                    status = 'borrowed'
            ")->fetch_assoc();

            if($duplicate['total'] > 0)
            {
                $message = "Member is already borrowing this book.";
                $messageColor = "red";
            }
            else
            {
                $book = $conn->query("
                    SELECT *
                    FROM books
                    WHERE id = $book_id
                ")->fetch_assoc();

                if(!$book)
                {
                    $message = "Book not found.";
                    $messageColor = "red";
                }
                elseif(
                    $book['stock_available'] <= 0
                    ||
                    $book['status'] != 'available'
                )
                {
                    $message = "Book is unavailable.";
                    $messageColor = "red";
                }
                else
                {
                    $borrow_date = date('Y-m-d');

                    $conn->query("
                        INSERT INTO borrowings
                        (
                            member_id,
                            book_id,
                            borrow_date,
                            due_date
                        )
                        VALUES
                        (
                            $member_id,
                            $book_id,
                            '$borrow_date',
                            '$due_date'
                        )
                    ");

                    $conn->query("
                        UPDATE books
                        SET stock_available =
                            stock_available - 1
                        WHERE id = $book_id
                    ");

                    // Update active order to 'sudah diambil'
                    $conn->query("
                        UPDATE book_orders
                        SET status = 'sudah diambil'
                        WHERE member_id = $member_id
                        AND book_id = $book_id
                        AND status IN ('belum diproses', 'sedang diproses', 'sudah siap')
                    ");

                    $message = "Book borrowed successfully.";
                    $messageColor = "green";
                }
            }
        }
    }
}

if(isset($_POST['search_member']))
{
    $nama = trim($_POST['nama']);
    $student_id = trim($_POST['student_id']);

    $stmt = $conn->prepare("
        SELECT *
        FROM members
        WHERE
            nama = ?
        AND
            student_id = ?
    ");

    $stmt->bind_param(
        "ss",
        $nama,
        $student_id
    );

    $stmt->execute();

    $member = $stmt->get_result()->fetch_assoc();

    if(!$member)
    {
        $message = "Member not found.";
        $messageColor = "red";
    }
}
?>
<div class="dashboard-wrapper">
    <h1>Transaksi Peminjaman Baru</h1>

    <?php if(!empty($message)): ?>
        <div class="alert <?= $messageColor == 'green' ? 'alert-success' : 'alert-danger' ?>" style="max-width: 650px;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if(!$member): ?>
        <style>
            .form-container {
                position: relative;
            }
            .autocomplete-suggestions {
                position: absolute;
                z-index: 1000;
                background: white;
                border: 1px solid var(--color-border);
                border-radius: var(--radius-sm);
                width: 100%;
                max-height: 200px;
                overflow-y: auto;
                box-shadow: var(--shadow-md);
                margin-top: 2px;
                display: none;
            }
            .autocomplete-suggestion {
                padding: 0.75rem 1rem;
                cursor: pointer;
                font-size: 0.9rem;
                color: var(--color-text);
                transition: background var(--transition-fast);
            }
            .autocomplete-suggestion:hover {
                background-color: var(--color-primary-bg);
                color: var(--color-accent);
            }
        </style>
        <form method="post" class="borrow-wrapper" style="max-width: 500px;">
            <h3>Cari Data Anggota</h3>
            <br>
            <div class="form-group form-container">
                <label>Nama Mahasiswa</label>
                <input type="text" name="nama" id="namaInput" required placeholder="Masukkan nama mahasiswa" autocomplete="off">
                <div id="namaSuggestions" class="autocomplete-suggestions"></div>
            </div>

            <div class="form-group form-container">
                <label>NIM (Nomor Induk Mahasiswa)</label>
                <input type="text" name="student_id" id="studentIdInput" required placeholder="Masukkan NIM" autocomplete="off">
                <div id="studentIdSuggestions" class="autocomplete-suggestions"></div>
            </div>

            <button class="btn" type="submit" name="search_member" style="width: 100%; height: 46px; margin-top: 1rem;">
                Cari Anggota
            </button>
        </form>
    <?php endif; ?>

    <?php
    if($member)
    {
        $memberId = $member['id'];
        $overdue = $conn->query("
            SELECT COUNT(*) total
            FROM borrowings
            WHERE
                member_id = $memberId
            AND
                status='borrowed'
            AND
                due_date < CURDATE()
        ")->fetch_assoc();

        if($overdue['total'] > 0)
        {
            echo "
            <div class='alert alert-danger' style='max-width: 650px;'>
                <strong>Peminjaman Ditolak!</strong> Anggota ini memiliki " . $overdue['total'] . " buku yang belum dikembalikan melewati batas waktu.
            </div>
            <a href='borrow.php' class='btn btn-secondary'>&larr; Cari Anggota Lain</a>
            ";
        }
        else
        {
            $borrowCount = $conn->query("
                SELECT COUNT(*) total
                FROM borrowings
                WHERE
                    member_id = $memberId
                AND
                    status='borrowed'
            ")->fetch_assoc();
            ?>

            <div style="display: flex; gap: 2rem; flex-wrap: wrap; align-items: flex-start; margin-top: 1.5rem;">
                
                <!-- Member info card -->
                <div class="borrow-wrapper" style="flex: 1; min-width: 300px; max-width: 450px; padding: 1.5rem;">
                    <h3>Informasi Anggota</h3>
                    <br>
                    <table class="detail-table" style="box-shadow: none; border: none; margin-bottom: 1.5rem;">
                        <tr>
                            <td style="font-weight: 600; width: 140px; background-color: var(--color-primary-bg);">Nama</td>
                            <td><?= htmlspecialchars($member['nama']) ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600; background-color: var(--color-primary-bg);">NIM</td>
                            <td><?= htmlspecialchars($member['student_id']) ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600; background-color: var(--color-primary-bg);">Aktif Pinjam</td>
                            <td>
                                <strong style="color: var(--color-accent);"><?= $borrowCount['total'] ?></strong> / <?= MAX_BORROW_LIMIT ?> Buku
                            </td>
                        </tr>
                    </table>

                    <a href="borrow.php" class="btn btn-secondary" style="width: 100%;">Cari Anggota Lain</a>
                </div>

                <!-- Active loans list -->
                <div style="flex: 2; min-width: 400px;">
                    <?php
                    $currentBooks = $conn->query("
                        SELECT
                            books.judul,
                            borrowings.due_date
                        FROM borrowings
                        INNER JOIN books ON books.id = borrowings.book_id
                        WHERE
                            borrowings.member_id = $memberId
                        AND
                            borrowings.status = 'borrowed'
                    ");
                    
                    if($currentBooks->num_rows > 0)
                    {
                        echo "<h3>Buku yang Sedang Dipinjam</h3><br>";
                        echo "<table>";
                        echo "<thead><tr><th>Judul Buku</th><th>Batas Pengembalian</th></tr></thead>";
                        echo "<tbody>";
                        while($row = $currentBooks->fetch_assoc())
                        {
                            echo "<tr>";
                            echo "<td style='font-weight: 600;'>".htmlspecialchars($row['judul'])."</td>";
                            echo "<td>".htmlspecialchars($row['due_date'])."</td>";
                            echo "</tr>";
                        }
                        echo "</tbody>";
                        echo "</table><br>";
                    }

                    if($borrowCount['total'] >= MAX_BORROW_LIMIT)
                    {
                        echo "
                        <div class='alert alert-danger'>
                            <strong>Batas Tercapai!</strong> Anggota telah mencapai batas maksimal peminjaman (" . MAX_BORROW_LIMIT . " buku).
                        </div>
                        ";
                    }
                    else
                    {
                        $books = $conn->query("
                            SELECT *
                            FROM books
                            WHERE
                                media_type = 'physical'
                            AND
                                stock_available > 0
                            AND
                                status='available'
                            ORDER BY judul
                        ");
                        ?>
                        
                        <form method="post" class="borrow-wrapper" style="max-width: 100%;">
                            <h3>Form Peminjaman Buku</h3>
                            <br>
                            <input type="hidden" name="member_id" value="<?= $member['id'] ?>">

                            <div class="form-group">
                                <label>Pilih Buku</label>
                                <select name="book_id" required>
                                    <option value="">-- Pilih Buku --</option>
                                    <?php while($book = $books->fetch_assoc()): ?>
                                        <option value="<?= $book['id'] ?>">
                                            <?= htmlspecialchars($book['judul']) ?> (<?= $book['stock_available'] ?> tersedia)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Tanggal Pengembalian (Batas Waktu)</label>
                                <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+'.DEFAULT_BORROW_DAYS.' days')) ?>" required>
                            </div>

                            <button class="btn" type="submit" name="borrow_book" style="width: 100%; height: 46px; margin-top: 1rem;">
                                Proses Pinjam Buku
                            </button>
                        </form>
                    <?php
                    }
                    ?>
                </div>
            </div>
        <?php
        }
    }
    ?>
</div>

<script>
$(document).ready(function() {
    function handleAutocomplete(inputEl, suggestionsEl) {
        $(inputEl).on('input', function() {
            var val = $(this).val();
            var $sugList = $(suggestionsEl);
            
            if (val.length < 2) {
                $sugList.hide().empty();
                return;
            }
            
            $.getJSON('member_autocomplete.php', { q: val }, function(data) {
                $sugList.empty();
                if (data.length > 0) {
                    $.each(data, function(i, item) {
                        var display = item.nama + ' (NIM: ' + item.student_id + ')';
                        var $div = $('<div class="autocomplete-suggestion"></div>').text(display);
                        $div.on('click', function() {
                            $('#namaInput').val(item.nama);
                            $('#studentIdInput').val(item.student_id);
                            $('.autocomplete-suggestions').hide().empty();
                        });
                        $sugList.append($div);
                    });
                    $sugList.show();
                } else {
                    $sugList.hide();
                }
            });
        });
    }

    if ($('#namaInput').length && $('#studentIdInput').length) {
        handleAutocomplete('#namaInput', '#namaSuggestions');
        handleAutocomplete('#studentIdInput', '#studentIdSuggestions');

        // Hide suggestions on clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#namaInput, #namaSuggestions').length) {
                $('#namaSuggestions').hide();
            }
            if (!$(e.target).closest('#studentIdInput, #studentIdSuggestions').length) {
                $('#studentIdSuggestions').hide();
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>