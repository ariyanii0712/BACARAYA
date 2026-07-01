import sys

with open('visitor/book_room.php', 'r', encoding='utf-8') as f:
    lines = f.readlines()

new_lines = []
for i in range(100):
    new_lines.append(lines[i])

new_html = """        <div style="display: flex; flex-direction: column; gap: 2rem;">
            <div>
                <h3 style="margin-bottom: 1rem; color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: 800;">Daftar Ruangan Tersedia</h3>
                <div class="room-grid">
                    <div class="room-card">
                        <span class="status-badge available room-card-status">Tersedia</span>
                        <div class="room-title">Ruang Diskusi 1</div>
                        <div class="room-capacity"><i class="fa-solid fa-users"></i> Kapasitas: Maks 6 Orang</div>
                        <div class="room-features">
                            <span class="room-feature-badge">AC</span>
                            <span class="room-feature-badge">Projector</span>
                            <span class="room-feature-badge">Whiteboard</span>
                        </div>
                    </div>
                    <div class="room-card">
                        <span class="status-badge maintenance room-card-status">Dipesan</span>
                        <div class="room-title">Ruang Diskusi 2</div>
                        <div class="room-capacity"><i class="fa-solid fa-users"></i> Kapasitas: Maks 8 Orang</div>
                        <div class="room-features">
                            <span class="room-feature-badge">AC</span>
                            <span class="room-feature-badge">Smart TV</span>
                            <span class="room-feature-badge">Whiteboard</span>
                        </div>
                    </div>
                    <div class="room-card">
                        <span class="status-badge available room-card-status">Tersedia</span>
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

            <!-- Session Bookings List (Simulation View) -->
            <?php if (isset($_SESSION['room_bookings']) && count($_SESSION['room_bookings']) > 0): ?>
                <div style="margin-top: 1rem; background: #fff; padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);">
                    <h4 style="color: var(--vu-navy-dark); font-family: var(--font-sans); font-weight: bold; margin-bottom: 1rem;"><i class="fa-solid fa-receipt" style="color: var(--vu-blue);"></i> Tiket Pemesanan Aktif Anda (Sesi Ini)</h4>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach (array_reverse($_SESSION['room_bookings']) as $b): ?>
                            <div style="border-left: 4px solid var(--vu-gold); padding-left: 1rem; background-color: var(--vu-gray-bg); padding: 0.75rem 1rem; border-radius: 4px;">
                                <div style="font-weight: 800; font-size: 0.95rem; color: var(--vu-navy-dark);"><?= htmlspecialchars($b['room']) ?></div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Atas Nama: <strong><?= htmlspecialchars($b['nama']) ?></strong> (NIM: <?= htmlspecialchars($b['nim']) ?>)
                                </div>
                                <div style="font-size: 0.85rem; color: var(--color-text-light);">
                                    Waktu: <?= htmlspecialchars($b['date']) ?> pukul <?= htmlspecialchars($b['time_start']) ?> - <?= htmlspecialchars($b['time_end']) ?> WIB
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
"""

new_lines.append(new_html)

for i in range(226, len(lines)):
    new_lines.append(lines[i])

with open('visitor/book_room.php', 'w', encoding='utf-8') as f:
    f.writelines(new_lines)
