<?php
$file_path = 'visitor/book_room.php';
$content = file_get_contents($file_path);

// Replace PHP logic block
$old_php_logic = <<<EOD
    if (!\$member_res) {
        \$booking_msg = "Pemesanan gagal! NIM Anda belum terdaftar sebagai anggota perpustakaan.";
        \$booking_status = "error";
    } else {
        // Successful booking simulation stored in session
        if (!isset(\$_SESSION['room_bookings'])) {
            \$_SESSION['room_bookings'] = [];
        }
        
        \$new_booking = [
            'id' => uniqid(),
            'nim' => \$nim,
            'nama' => \$member_res['nama'],
            'room' => \$room,
            'date' => \$date,
            'time_start' => \$time_start,
            'time_end' => \$time_end,
            'timestamp' => time()
        ];
        
        \$_SESSION['room_bookings'][] = \$new_booking;
        \$booking_msg = "Sukses! Ruang " . htmlspecialchars(\$room) . " berhasil dipesan atas nama " . htmlspecialchars(\$member_res['nama']) . ".";
        \$booking_status = "success";
    }
}
EOD;

$new_php_logic = <<<EOD
    if (!\$member_res) {
        \$booking_msg = "Pemesanan gagal! NIM Anda belum terdaftar sebagai anggota perpustakaan.";
        \$booking_status = "error";
    } else {
        // Cek konflik jadwal (Dinamis)
        \$check_conflict = \$conn->prepare("SELECT id FROM room_bookings WHERE room = ? AND book_date = ? AND status IN ('pending', 'approved') AND time_start < ? AND time_end > ? LIMIT 1");
        \$check_conflict->bind_param("ssss", \$room, \$date, \$time_end, \$time_start);
        \$check_conflict->execute();
        \$conflict_res = \$check_conflict->get_result()->fetch_assoc();

        if (\$conflict_res) {
            \$booking_msg = "Pemesanan gagal! Ruang " . htmlspecialchars(\$room) . " sudah dipesan pada rentang waktu tersebut.";
            \$booking_status = "error";
        } else {
            // INSERT INTO room_bookings
            \$insert_booking = \$conn->prepare("INSERT INTO room_bookings (member_nim, nama, room, book_date, time_start, time_end, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            \$insert_booking->bind_param("ssssss", \$nim, \$member_res['nama'], \$room, \$date, \$time_start, \$time_end);
            if (\$insert_booking->execute()) {
                \$booking_msg = "Sukses! Ruang " . htmlspecialchars(\$room) . " berhasil dipesan. Status: Pending.";
                \$booking_status = "success";
            } else {
                \$booking_msg = "Terjadi kesalahan sistem saat memproses pemesanan.";
                \$booking_status = "error";
            }
        }
    }
}

// Cek ketersediaan saat ini untuk card
\$current_date = date('Y-m-d');
\$current_time = date('H:i:s');
\$booked_rooms_now = [];
\$check_now = \$conn->prepare("SELECT room FROM room_bookings WHERE book_date = ? AND status = 'approved' AND time_start <= ? AND time_end > ?");
\$check_now->bind_param("sss", \$current_date, \$current_time, \$current_time);
\$check_now->execute();
\$res_now = \$check_now->get_result();
while (\$row = \$res_now->fetch_assoc()) {
    \$booked_rooms_now[] = \$row['room'];
}

\$status_rd1 = in_array('Ruang Diskusi 1 (Lantai 2)', \$booked_rooms_now) ? 'Dipesan' : 'Tersedia';
\$status_rd2 = in_array('Ruang Diskusi 2 (Lantai 2)', \$booked_rooms_now) ? 'Dipesan' : 'Tersedia';
\$status_pod = in_array('Multimedia Pod (Lantai 1)', \$booked_rooms_now) ? 'Dipesan' : 'Tersedia';

// Get active bookings from DB
\$my_bookings = [];
if (isset(\$_SESSION['member_id'])) {
    \$nim_ses = \$_SESSION['member_nim'];
    \$stmt_my = \$conn->prepare("SELECT * FROM room_bookings WHERE member_nim = ? ORDER BY book_date DESC, time_start DESC LIMIT 10");
    \$stmt_my->bind_param("s", \$nim_ses);
    \$stmt_my->execute();
    \$res_my = \$stmt_my->get_result();
    while (\$row = \$res_my->fetch_assoc()) {
        \$my_bookings[] = \$row;
    }
}
EOD;

$content = str_replace($old_php_logic, $new_php_logic, $content);

// Replace Room 1 Status HTML
$old_rd1 = <<<EOD
                        <span class="status-badge available room-card-status">Tersedia</span>
                        <div class="room-title">Ruang Diskusi 1</div>
EOD;
$new_rd1 = <<<EOD
                        <span class="status-badge <?= \$status_rd1 == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= \$status_rd1 ?></span>
                        <div class="room-title">Ruang Diskusi 1</div>
EOD;
$content = str_replace($old_rd1, $new_rd1, $content);

// Replace Room 2 Status HTML
$old_rd2 = <<<EOD
                        <span class="status-badge maintenance room-card-status">Dipesan</span>
                        <div class="room-title">Ruang Diskusi 2</div>
EOD;
$new_rd2 = <<<EOD
                        <span class="status-badge <?= \$status_rd2 == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= \$status_rd2 ?></span>
                        <div class="room-title">Ruang Diskusi 2</div>
EOD;
$content = str_replace($old_rd2, $new_rd2, $content);

// Replace Multimedia Pod Status HTML
$old_pod = <<<EOD
                        <span class="status-badge available room-card-status">Tersedia</span>
                        <div class="room-title">Multimedia Pod</div>
EOD;
$new_pod = <<<EOD
                        <span class="status-badge <?= \$status_pod == 'Tersedia' ? 'available' : 'maintenance' ?> room-card-status"><?= \$status_pod ?></span>
                        <div class="room-title">Multimedia Pod</div>
EOD;
$content = str_replace($old_pod, $new_pod, $content);

// Replace Tickets HTML
$old_tickets = <<<EOD
            <!-- Session Bookings List (Simulation View) -->
            <?php if (isset(\$_SESSION['room_bookings']) && count(\$_SESSION['room_bookings']) > 0): ?>
                <div style="margin-top: 1rem; background: #fff; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);">
                    <h4 style="color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: bold; margin-bottom: 1rem;"><i class="fa-solid fa-receipt" style="color: var(--vu-blue);"></i> Tiket Pemesanan Aktif Anda (Sesi Ini)</h4>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach (array_reverse(\$_SESSION['room_bookings']) as \$b): ?>
                            <div style="border-left: 4px solid var(--vu-gold); padding-left: 1rem; background-color: var(--vu-gray-bg); padding: 0.75rem 1rem; border-radius: 4px;">
                                <div style="font-weight: 800; font-size: 0.95rem; color: var(--vu-navy-dark);"><?= htmlspecialchars(\$b['room']) ?></div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Atas Nama: <strong><?= htmlspecialchars(\$b['nama']) ?></strong> (NIM: <?= htmlspecialchars(\$b['nim']) ?>)
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Waktu: <?= htmlspecialchars(\$b['date']) ?> pukul <?= htmlspecialchars(\$b['time_start']) ?> - <?= htmlspecialchars(\$b['time_end']) ?> WIB
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
EOD;
$new_tickets = <<<EOD
            <!-- DB Bookings List -->
            <?php if (!empty(\$my_bookings)): ?>
                <div style="margin-top: 1rem; background: #fff; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);">
                    <h4 style="color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: bold; margin-bottom: 1rem;"><i class="fa-solid fa-receipt" style="color: var(--vu-blue);"></i> Riwayat Pemesanan Anda</h4>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach (\$my_bookings as \$b): 
                            \$border_color = 'var(--vu-gold)';
                            if (\$b['status'] == 'approved') \$border_color = 'green';
                            if (\$b['status'] == 'rejected') \$border_color = 'red';
                            if (\$b['status'] == 'completed') \$border_color = 'gray';
                        ?>
                            <div style="border-left: 4px solid <?= \$border_color ?>; padding-left: 1rem; background-color: var(--vu-gray-bg); padding: 0.75rem 1rem; border-radius: 4px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--vu-navy-dark);"><?= htmlspecialchars(\$b['room']) ?></div>
                                    <span style="font-size: 0.75rem; padding: 2px 8px; border-radius: 12px; font-weight: bold; background: #fff; border: 1px solid <?= \$border_color ?>; color: <?= \$border_color ?>; text-transform: uppercase;">
                                        <?= htmlspecialchars(\$b['status']) ?>
                                    </span>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light); margin-top: 0.25rem;">
                                    Atas Nama: <strong><?= htmlspecialchars(\$b['nama']) ?></strong> (NIM: <?= htmlspecialchars(\$b['member_nim']) ?>)
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Waktu: <?= htmlspecialchars(\$b['book_date']) ?> pukul <?= substr(\$b['time_start'], 0, 5) ?> - <?= substr(\$b['time_end'], 0, 5) ?> WIB
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
EOD;
$content = str_replace($old_tickets, $new_tickets, $content);

file_put_contents($file_path, $content);
