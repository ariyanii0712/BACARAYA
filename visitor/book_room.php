<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Study Room Booking Simulation (in-session storage)
$booking_msg = '';
$booking_status = '';
if (isset($_POST['book_room'])) {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $room = $_POST['room_choice'];
    $date = $_POST['book_date'];
    $time_start = $_POST['time_start'];
    $time_end = $_POST['time_end'];
    $phone = trim($_POST['phone']);

    // Verify if NIM exists in members table
    $check_member = $conn->prepare("SELECT nama FROM members WHERE student_id = ? LIMIT 1");
    $check_member->bind_param("s", $nim);
    $check_member->execute();
    $member_res = $check_member->get_result()->fetch_assoc();

    if (!$member_res) {
        $booking_msg = "Pemesanan gagal! NIM Anda belum terdaftar sebagai anggota perpustakaan.";
        $booking_status = "error";
    } else {
        // Cek konflik jadwal (Dinamis)
        $check_conflict = $conn->prepare("SELECT id FROM room_bookings WHERE room = ? AND book_date = ? AND status IN ('pending', 'approved') AND time_start < ? AND time_end > ? LIMIT 1");
        $check_conflict->bind_param("ssss", $room, $date, $time_end, $time_start);
        $check_conflict->execute();
        $conflict_res = $check_conflict->get_result()->fetch_assoc();

        if ($conflict_res) {
            $booking_msg = "Pemesanan gagal! Ruang " . htmlspecialchars($room) . " sudah dipesan pada rentang waktu tersebut.";
            $booking_status = "error";
        } else {
            // INSERT INTO room_bookings
            $insert_booking = $conn->prepare("INSERT INTO room_bookings (member_nim, nama, phone, room, book_date, time_start, time_end, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $insert_booking->bind_param("sssssss", $nim, $member_res['nama'], $phone, $room, $date, $time_start, $time_end);
            if ($insert_booking->execute()) {
                $booking_msg = "Sukses! Ruang " . htmlspecialchars($room) . " berhasil dipesan. Status: Pending.";
                $booking_status = "success";
            } else {
                $booking_msg = "Terjadi kesalahan sistem saat memproses pemesanan.";
                $booking_status = "error";
            }
        }
    }
}

// Cek ketersediaan saat ini untuk card
$current_date = date('Y-m-d');
$current_time = date('H:i:s');
$booked_rooms_now = [];
$check_now = $conn->prepare("SELECT room FROM room_bookings WHERE book_date = ? AND status = 'approved' AND time_start <= ? AND time_end > ?");
$check_now->bind_param("sss", $current_date, $current_time, $current_time);
$check_now->execute();
$res_now = $check_now->get_result();
while ($row = $res_now->fetch_assoc()) {
    $booked_rooms_now[] = $row['room'];
}

$status_rd1 = in_array('Ruang Diskusi 1 (Lantai 2)', $booked_rooms_now) ? 'Dipesan' : 'Tersedia';
$status_rd2 = in_array('Ruang Diskusi 2 (Lantai 2)', $booked_rooms_now) ? 'Dipesan' : 'Tersedia';
$status_pod = in_array('Multimedia Pod (Lantai 1)', $booked_rooms_now) ? 'Dipesan' : 'Tersedia';

// Get active bookings from DB
$my_bookings = [];
if (isset($_SESSION['member_id'])) {
    $nim_ses = $_SESSION['member_nim'];
    $stmt_my = $conn->prepare("SELECT * FROM room_bookings WHERE member_nim = ? ORDER BY book_date DESC, time_start DESC LIMIT 10");
    $stmt_my->bind_param("s", $nim_ses);
    $stmt_my->execute();
    $res_my = $stmt_my->get_result();
    while ($row = $res_my->fetch_assoc()) {
        $my_bookings[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Ruang Diskusi - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body style="background-color: var(--vu-gray-bg);">

<!-- Navigation Bar -->
<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <a href="index.php" style="display: flex; align-items: center; text-decoration: none; color: inherit;">
            <img alt="logo" src="../includes/logoweb.png">
            <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
        </a>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<!-- Main Content Grid -->
<div class="main" style="flex-direction: column; padding-top: 4rem; padding-bottom: 4rem;">
    
    <!-- Study Room Booking Section -->
    <div class="vu-section" id="room-booking-section" style="max-width: 1000px; margin: 0 auto; width: 100%;">
        <div class="vu-section-header" style="text-align: center; margin-bottom: 2rem;">
            <h2><i class="fa-solid fa-people-roof"></i> Pemesanan Ruang Diskusi Kelompok</h2>
            <p style="color: var(--color-text-light); margin-top: 0.5rem;">Fasilitas ruang kolaborasi untuk rapat, presentasi, atau belajar kelompok.</p>
        </div>
        
        <?php if (!empty($booking_msg)): ?>
            <div class="alert <?= $booking_status == 'success' ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 2rem;">
                <i class="fa-solid <?= $booking_status == 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
                <div><?= htmlspecialchars($booking_msg) ?></div>
            </div>
        <?php endif; ?>

        <div style="display: flex; flex-direction: column; gap: 2rem;">
            <div>
                <h3 style="margin-bottom: 1rem; color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: 800;">Daftar Ruangan Tersedia</h3>
                <div class="room-grid">
                    <div class="room-card">
                        <span class="status-badge <?= $status_rd1 == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= $status_rd1 ?></span>
                        <div class="room-title">Ruang Diskusi 1</div>
                        <div class="room-capacity"><i class="fa-solid fa-users"></i> Kapasitas: Maks 6 Orang</div>
                        <div class="room-features">
                            <span class="room-feature-badge">AC</span>
                            <span class="room-feature-badge">Projector</span>
                            <span class="room-feature-badge">Whiteboard</span>
                        </div>
                    </div>
                    <div class="room-card">
                        <span class="status-badge <?= $status_rd2 == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= $status_rd2 ?></span>
                        <div class="room-title">Ruang Diskusi 2</div>
                        <div class="room-capacity"><i class="fa-solid fa-users"></i> Kapasitas: Maks 8 Orang</div>
                        <div class="room-features">
                            <span class="room-feature-badge">AC</span>
                            <span class="room-feature-badge">Smart TV</span>
                            <span class="room-feature-badge">Whiteboard</span>
                        </div>
                    </div>
                    <div class="room-card">
                        <span class="status-badge <?= $status_pod == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= $status_pod ?></span>
                        <div class="room-title">Multimedia Pod</div>
                        <div class="room-capacity"><i class="fa-solid fa-users"></i> Kapasitas: Maks 4 Orang</div>
                        <div class="room-features">
                            <span class="room-feature-badge">AC</span>
                            <span class="room-feature-badge">iMac Desktop</span>
                            <span class="room-feature-badge">Headset</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="vu-inline-form-card" style="margin: 1rem auto 0; max-width: 700px; width: 100%;">
                <h3 style="text-align: center;">Form Pemesanan Ruang</h3>
                <p style="text-align: center;">Silakan isi detail pemesanan ruang belajar di bawah ini. Harap pastikan NIM Anda sudah terdaftar.</p>
                
                <form method="post" style="display: flex; flex-direction: column; gap: 1.25rem; margin-top: 1.5rem;">
                    <?php if (isset($_SESSION['member_id'])): ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>NIM Anda</label>
                                <input type="text" name="nim" required value="<?= htmlspecialchars($_SESSION['member_nim']) ?>" readonly style="background-color: #f1f5f9; color: var(--color-text-light); cursor: not-allowed; border-color: var(--color-border);">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" required value="<?= htmlspecialchars($_SESSION['member_name']) ?>" readonly style="background-color: #f1f5f9; color: var(--color-text-light); cursor: not-allowed; border-color: var(--color-border);">
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="background-color: rgba(102, 37, 75, 0.05); border: 1px dashed var(--vu-blue); border-radius: var(--radius-sm); padding: 1rem; margin-bottom: 0.5rem; text-align: center; font-size: 0.85rem; color: var(--vu-blue); font-weight: 700;">
                            <i class="fa-solid fa-lock" style="margin-right: 4px;"></i> Harap <a href="login.php" style="color: var(--vu-blue); font-weight: 800; text-decoration: underline;">Login</a> terlebih dahulu untuk memesan ruangan.
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group" style="margin-bottom: 0; opacity: 0.5; pointer-events: none;">
                                <label>NIM Anda</label>
                                <input type="text" name="nim" disabled placeholder="Masukkan NIM">
                            </div>
                            <div class="form-group" style="margin-bottom: 0; opacity: 0.5; pointer-events: none;">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" disabled placeholder="Masukkan Nama Lengkap">
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Pilihan Ruangan</label>
                            <select name="room_choice" required <?= isset($_SESSION['member_id']) ? '' : 'disabled' ?>>
                                <option value="">-- Pilih Ruang --</option>
                                <option value="Ruang Diskusi 1 (Lantai 2)">Ruang Diskusi 1 (Kapasitas: 6 Orang)</option>
                                <option value="Ruang Diskusi 2 (Lantai 2)">Ruang Diskusi 2 (Kapasitas: 8 Orang)</option>
                                <option value="Multimedia Pod (Lantai 1)">Multimedia Pod (Kapasitas: 4 Orang)</option>
                                <option value="Study Room A (Lantai 3)">Study Room A (Kapasitas: 12 Orang)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>No. HP Penanggung Jawab</label>
                            <input type="text" name="phone" required placeholder="08xxxxxxxxxx" <?= isset($_SESSION['member_id']) ? '' : 'disabled' ?>>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Tanggal</label>
                            <input type="date" name="book_date" required min="<?= date('Y-m-d') ?>" <?= isset($_SESSION['member_id']) ? '' : 'disabled' ?>>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Jam Mulai</label>
                            <select name="time_start" required <?= isset($_SESSION['member_id']) ? '' : 'disabled' ?>>
                                <option value="08:00">08:00 WIB</option>
                                <option value="10:00">10:00 WIB</option>
                                <option value="12:00">12:00 WIB</option>
                                <option value="14:00">14:00 WIB</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Jam Selesai</label>
                            <select name="time_end" required <?= isset($_SESSION['member_id']) ? '' : 'disabled' ?>>
                                <option value="10:00">10:00 WIB</option>
                                <option value="12:00">12:00 WIB</option>
                                <option value="14:00">14:00 WIB</option>
                                <option value="16:00">16:00 WIB</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="book_room" class="vu-btn-gold" style="width: 100%; justify-content: center; height: 48px; margin-top: 0.5rem;" <?= isset($_SESSION['member_id']) ? '' : 'disabled style="opacity: 0.6; cursor: not-allowed;"' ?>>
                        <i class="fa-solid fa-calendar-check"></i> Kirim Permohonan Pemesanan
                    </button>
                </form>
            </div>

            <!-- DB Bookings List -->
            <?php if (!empty($my_bookings)): ?>
                <div style="margin-top: 1rem; background: #fff; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);">
                    <h4 style="color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: bold; margin-bottom: 1rem;"><i class="fa-solid fa-receipt" style="color: var(--vu-blue);"></i> Riwayat Pemesanan Anda</h4>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($my_bookings as $b): 
                            $border_color = 'var(--vu-gold)';
                            if ($b['status'] == 'approved') $border_color = 'green';
                            if ($b['status'] == 'rejected') $border_color = 'red';
                            if ($b['status'] == 'completed') $border_color = 'gray';
                        ?>
                            <div style="border-left: 4px solid <?= $border_color ?>; padding-left: 1rem; background-color: var(--vu-gray-bg); padding: 0.75rem 1rem; border-radius: 4px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--vu-navy-dark);"><?= htmlspecialchars($b['room']) ?></div>
                                    <span style="font-size: 0.75rem; padding: 2px 8px; border-radius: 12px; font-weight: bold; background: #fff; border: 1px solid <?= $border_color ?>; color: <?= $border_color ?>; text-transform: uppercase;">
                                        <?= htmlspecialchars($b['status']) ?>
                                    </span>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light); margin-top: 0.25rem;">
                                    Atas Nama: <strong><?= htmlspecialchars($b['nama']) ?></strong> (NIM: <?= htmlspecialchars($b['member_nim']) ?>)
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Waktu: <?= htmlspecialchars($b['book_date']) ?> pukul <?= substr($b['time_start'], 0, 5) ?> - <?= substr($b['time_end'], 0, 5) ?> WIB
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
