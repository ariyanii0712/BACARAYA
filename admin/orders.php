<?php
require 'auth.php';
include 'header.php';

$message = '';
$message_type = '';

if (isset($_GET['success'])) {
    $message = "Status pesanan berhasil diperbarui.";
    $message_type = "success";
}

if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    
    // Validate status
    $valid_statuses = ['belum diproses', 'sedang diproses', 'sudah siap', 'sudah diambil', 'sudah dikembalikan'];
    if (in_array($new_status, $valid_statuses)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE book_orders SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $order_id);
            $stmt->execute();
            
            if ($new_status === 'sudah diambil') {
                $ord_res = $conn->query("SELECT book_id, member_id FROM book_orders WHERE id = $order_id");
                if ($ord_res && $ord_res->num_rows > 0) {
                    $ord = $ord_res->fetch_assoc();
                    $book_id = (int)$ord['book_id'];
                    $member_id = (int)$ord['member_id'];
                    
                    $borrow_query = $conn->query("
                        SELECT id FROM borrowings 
                        WHERE book_id = $book_id AND member_id = $member_id AND status = 'borrowed' 
                        LIMIT 1
                    ");
                    if ($borrow_query && $borrow_query->num_rows == 0) {
                        $borrow_date = date('Y-m-d');
                        $due_date = date('Y-m-d', strtotime('+' . DEFAULT_BORROW_DAYS . ' days'));
                        $conn->query("
                            INSERT INTO borrowings (member_id, book_id, borrow_date, due_date, status)
                            VALUES ($member_id, $book_id, '$borrow_date', '$due_date', 'borrowed')
                        ");
                        $conn->query("UPDATE books SET stock_available = LEAST(stock_total, GREATEST(0, stock_available - 1)) WHERE id = $book_id");
                    }
                }
            } elseif ($new_status === 'sudah dikembalikan') {
                $ord_res = $conn->query("SELECT book_id, member_id FROM book_orders WHERE id = $order_id");
                if ($ord_res && $ord_res->num_rows > 0) {
                    $ord = $ord_res->fetch_assoc();
                    $book_id = (int)$ord['book_id'];
                    $member_id = (int)$ord['member_id'];
                    
                    $borrow_query = $conn->query("
                        SELECT id FROM borrowings 
                        WHERE book_id = $book_id AND member_id = $member_id AND status = 'borrowed' 
                        LIMIT 1
                    ");
                    if ($borrow_query && $borrow_query->num_rows > 0) {
                        $borrow = $borrow_query->fetch_assoc();
                        $borrow_id = (int)$borrow['id'];
                        $conn->query("UPDATE borrowings SET return_date = NOW(), status = 'returned' WHERE id = $borrow_id");
                        $conn->query("UPDATE books SET stock_available = LEAST(stock_total, stock_available + 1) WHERE id = $book_id");
                    }
                }
            }
            
            $conn->commit();
            header("Location: orders.php?success=1");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Gagal memperbarui status: " . $e->getMessage();
            $message_type = "danger";
        }
    } else {
        $message = "Status tidak valid.";
        $message_type = "danger";
    }
}

// Fetch all book orders
$orders_result = $conn->query("
    SELECT 
        book_orders.*, 
        books.judul, 
        books.nomor_panggil,
        members.nama AS member_name, 
        members.student_id AS member_nim
    FROM book_orders
    INNER JOIN books ON books.id = book_orders.book_id
    INNER JOIN members ON members.id = book_orders.member_id
    ORDER BY book_orders.created_at DESC
");
?>

<div class="dashboard-wrapper">
    <h1>Pesanan Koleksi Fisik</h1>
    <p style="color: var(--color-text-light); margin-bottom: 2rem;">Kelola pemesanan buku fisik oleh anggota yang dipesan dari rumah.</p>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?>">
            <i class="fa-solid <?= $message_type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i> <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div style="margin-top: 1.5rem;">
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Anggota</th>
                    <th>Detail Buku Fisik</th>
                    <th>Tanggal Pesan</th>
                    <th>Status</th>
                    <th>Tindakan Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders_result->num_rows == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--color-text-light); padding: 3rem 1rem;">
                            <i class="fa-solid fa-receipt" style="font-size: 3rem; color: var(--color-border); display: block; margin-bottom: 1rem;"></i>
                            Belum ada pesanan koleksi fisik dari pengunjung.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $no = 1;
                    while ($row = $orders_result->fetch_assoc()): 
                        $status = $row['status'];
                        $badge_class = 'archived';
                        if ($status === 'belum diproses') {
                            $badge_class = 'archived';
                        } elseif ($status === 'sedang diproses') {
                            $badge_class = 'maintenance';
                        } elseif ($status === 'sudah siap') {
                            $badge_class = 'available';
                        } elseif ($status === 'sudah diambil') {
                            $badge_class = 'borrowed';
                        } elseif ($status === 'sudah dikembalikan') {
                            $badge_class = 'returned';
                        }
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div style="font-weight: bold; color: var(--color-text-dark);"><?= htmlspecialchars($row['member_name']) ?></div>
                                <div style="font-size: 0.8rem; color: var(--color-text-light);">NIM: <?= htmlspecialchars($row['member_nim']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight: bold; color: var(--vu-navy-dark);"><?= htmlspecialchars($row['judul']) ?></div>
                                <div style="font-size: 0.8rem; color: var(--color-text-light);"><i class="fa-solid fa-barcode"></i> <?= htmlspecialchars($row['nomor_panggil']) ?></div>
                            </td>
                            <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['created_at']))) ?></td>
                            <td>
                                <span class="status-badge <?= $badge_class ?>"><?= htmlspecialchars($status) ?></span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem; align-items: center;">
                                    <?php if ($status === 'belum diproses'): ?>
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="sedang diproses">
                                            <button type="submit" name="update_status" class="btn" style="font-size: 0.8rem; padding: 0.4rem 0.75rem; height: auto; border-radius: 4px; background-color: var(--color-warning); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-spinner fa-spin"></i> Proses
                                            </button>
                                        </form>
                                    <?php elseif ($status === 'sedang diproses'): ?>
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="sudah siap">
                                            <button type="submit" name="update_status" class="btn" style="font-size: 0.8rem; padding: 0.4rem 0.75rem; height: auto; border-radius: 4px; background-color: var(--color-success); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-check"></i> Siapkan
                                            </button>
                                        </form>
                                    <?php elseif ($status === 'sudah siap'): ?>
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="sudah diambil">
                                            <button type="submit" name="update_status" class="btn" style="font-size: 0.8rem; padding: 0.4rem 0.75rem; height: auto; border-radius: 4px; background-color: var(--vu-blue); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-hand-holding"></i> Ambil
                                            </button>
                                        </form>
                                    <?php elseif ($status === 'sudah diambil'): ?>
                                        <form method="post" style="margin: 0; display: inline-block;">
                                            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="sudah dikembalikan">
                                            <button type="submit" name="update_status" class="btn" style="font-size: 0.8rem; padding: 0.4rem 0.75rem; height: auto; border-radius: 4px; background-color: var(--color-primary); border: none; color: white; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <i class="fa-solid fa-rotate-left"></i> Kembalikan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 0.85rem; color: var(--color-text-light); font-style: italic;"><i class="fa-solid fa-circle-check" style="color: var(--color-success);"></i> Selesai</span>
                                    <?php endif; ?>
                                </div>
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
