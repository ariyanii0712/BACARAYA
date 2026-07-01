<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';

$show_splash = false;
if (isset($_SESSION['show_splash']) && $_SESSION['show_splash'] === true) {
    $show_splash = true;
    unset($_SESSION['show_splash']);
}

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. Stats Queries
$totalBooks = $conn->query("SELECT COUNT(*) total FROM books")->fetch_assoc()['total'];
$totalMembers = $conn->query("SELECT COUNT(*) total FROM members")->fetch_assoc()['total'];
$totalVisitsToday = $conn->query("SELECT COUNT(*) total FROM visitor_logs WHERE DATE(timestamp) = CURDATE()")->fetch_assoc()['total'];
$totalActiveLoans = $conn->query("SELECT COUNT(*) total FROM borrowings WHERE status = 'borrowed'")->fetch_assoc()['total'];

// 2. Popular Books (Books with highest borrowing frequency)
$popularBooksQuery = "
    SELECT b.*, COUNT(br.id) as borrow_count 
    FROM books b
    LEFT JOIN borrowings br ON b.id = br.book_id
    GROUP BY b.id
    ORDER BY borrow_count DESC, b.judul ASC
    LIMIT 5
";
$popularBooksResult = $conn->query($popularBooksQuery);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Portal Pengunjung - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>
</head>
<body style="background-color: var(--vu-gray-bg);">

<?php if ($show_splash): ?>
<!-- Splash Screen Overlay -->
<div id="splash-screen" class="vu-splash-screen">
    <div class="vu-splash-content">
        <img class="vu-splash-logo" src="../includes/logosplash.png" alt="BACARAYA">
        <div class="vu-splash-loader">
            <div class="vu-splash-loader-bar"></div>
        </div>
    </div>
</div>
<script>
    sessionStorage.setItem('tamu_session_active', 'true');
    setTimeout(function() {
        var splash = document.getElementById('splash-screen');
        if (splash) {
            splash.classList.add('fade-out');
            setTimeout(function() {
                splash.remove();
            }, 800);
        }
    }, 2200);
</script>
<?php endif; ?>

<!-- Navigation Bar -->
<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<!-- Hero Section with Search bar -->
<div class="vu-hero">
    <h1 class="vu-hero-title">
        <?php if (isset($_SESSION['member_name'])): ?>
            Selamat Datang, <?= htmlspecialchars($_SESSION['member_name']) ?>!
        <?php else: ?>
            The New Way to Discover Knowledge
        <?php endif; ?>
    </h1>
    <p class="vu-hero-subtitle">BACARAYA adalah semesta tempatmu bertamasya lewat membaca berbagai koleksi buku, e-book, audiobook, audiovisual, serta meminjam ruang diskusi.</p>
    
    <div class="vu-hero-search">
        <form action="catalog.php" method="get">
            <input type="text" name="search" placeholder="Cari buku berdasarkan judul atau pengarang..." required autocomplete="off">
            <button type="submit" class="vu-btn-gold"><i class="fa-solid fa-magnifying-glass"></i> Cari Katalog</button>
        </form>
    </div>
</div>

<!-- Stats Banner Overlay -->
<div class="vu-stats-banner">
    <div class="vu-stat-block">
        <i class="fa-solid fa-book"></i>
        <div class="vu-stat-number"><?= number_format($totalBooks) ?></div>
        <div class="vu-stat-label">Total Koleksi</div>
    </div>
    <div class="vu-stat-block">
        <i class="fa-solid fa-users"></i>
        <div class="vu-stat-number"><?= number_format($totalMembers) ?></div>
        <div class="vu-stat-label">Anggota Terdaftar</div>
    </div>
    <div class="vu-stat-block">
        <i class="fa-solid fa-hand-holding-hand"></i>
        <div class="vu-stat-number"><?= number_format($totalActiveLoans) ?></div>
        <div class="vu-stat-label">Peminjaman Aktif</div>
    </div>
    <div class="vu-stat-block">
        <i class="fa-solid fa-eye"></i>
        <div class="vu-stat-number"><?= number_format($totalVisitsToday) ?></div>
        <div class="vu-stat-label">Kunjungan Hari Ini</div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="main" style="flex-direction: column; padding-top: 4rem;">
    
    <!-- Virtual Bookshelf (Popular Books) -->
    <div class="vu-section">
        <div class="vu-section-header">
            <h2><i class="fa-solid fa-fire"></i> Buku Terpopuler & Paling Sering Dipinjam</h2>
        </div>
        <div class="vu-bookshelf large-grid">
            <?php if ($popularBooksResult->num_rows == 0): ?>
                <div style="grid-column: 1 / -1; text-align: center; color: var(--color-text-light); padding: 2rem;">
                    Belum ada data peminjaman buku.
                </div>
            <?php else: ?>
                <?php while ($book = $popularBooksResult->fetch_assoc()): ?>
                    <div class="vu-book-shelf-card-large">
                        <div class="vu-book-cover-wrapper">
                            <!-- Badges -->
                            <div class="vu-book-badges">
                                <?php 
                                $media_type = 'FISIK';
                                if ($book['media_type'] === 'ebook') $media_type = 'DIGITAL';
                                elseif ($book['media_type'] === 'audiobook') $media_type = 'AUDIO';
                                elseif ($book['media_type'] === 'audiovisual') $media_type = 'VIDEO';
                                
                                $status = ($book['stock_available'] > 0 || $book['media_type'] !== 'physical') ? 'TERSEDIA' : 'DIPINJAM';
                                $status_class = $status === 'TERSEDIA' ? 'tersedia' : 'dipinjam';
                                ?>
                                <span class="vu-badge-media"><span class="dot">&bull;</span> <?= htmlspecialchars($media_type) ?></span>
                                <span class="vu-badge-status <?= $status_class ?>"><span class="dot">&bull;</span> <?= $status ?></span>
                            </div>

                            <?php if (!empty($book['cover_image'])): ?>
                                <img src="../<?= htmlspecialchars($book['cover_image']) ?>" class="vu-book-shelf-thumb-large" alt="Book Cover">
                            <?php else: ?>
                                <div class="vu-book-shelf-placeholder-large">
                                    <i class="fa-solid fa-book"></i>
                                    <span><?= htmlspecialchars(LIBRARY_NAME) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="vu-book-shelf-info-large">
                            <div class="vu-book-shelf-title-large" title="<?= htmlspecialchars($book['judul']) ?>"><?= htmlspecialchars($book['judul']) ?></div>
                            <div class="vu-book-shelf-count" style="margin-top: 0.5rem;">
                                <i class="fa-solid fa-chart-line"></i> <?= htmlspecialchars($book['borrow_count']) ?>x dipinjam
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>



    <!-- Audience / Services Section -->
    <div class="vu-section">
        <div class="vu-section-header">
            <h2><i class="fa-solid fa-layer-group"></i> Layanan Berdasarkan Kebutuhan Anda</h2>
        </div>
        <div class="vu-block-grid">
            <div class="vu-block-card">
                <div class="vu-block-header">
                    <div class="vu-block-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <h3>Mahasiswa</h3>
                </div>
                <div class="vu-block-body">
                    <p>Temukan buku referensi perkuliahan, cek status denda Anda, serta periksa tenggat waktu pengembalian buku pinjaman Anda.</p>
                </div>
                <div class="vu-block-footer">
                    <a href="loan_status.php" class="vu-block-link">Aktivitas <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="vu-block-card blue">
                <div class="vu-block-header">
                    <div class="vu-block-icon"><i class="fa-solid fa-people-roof"></i></div>
                    <h3>Ruang Diskusi & Pods</h3>
                </div>
                <div class="vu-block-body">
                    <p>Gunakan ruang kolaborasi kami untuk rapat kelompok, presentasi proyek, atau belajar mandiri dengan fasilitas proyektor dan AC.</p>
                </div>
                <div class="vu-block-footer">
                    <a href="book_room.php" class="vu-block-link">Pesan Ruangan <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- News / Berita Section -->
    <div class="vu-section">
        <div class="vu-section-header">
            <h2><i class="fa-solid fa-newspaper"></i> Berita Perpustakaan</h2>
        </div>
        <div class="vu-block-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
            <div class="vu-block-card" style="display: flex; flex-direction: column;">
                <img src="../includes/news_reshelving.jpg" alt="Reshelving Perpustakaan BACARAYA" style="width: calc(100% + 3rem); max-width: none; height: 160px; object-fit: cover; margin: -1.5rem -1.5rem 1.5rem -1.5rem; border-radius: var(--radius-sm) var(--radius-sm) 0 0;">
                <div class="vu-block-body" style="padding: 0; flex: 1;">
                    <div style="font-size: 0.8rem; color: var(--color-text-light); margin-bottom: 0.5rem;"><i class="fa-regular fa-calendar"></i> 25 Juni 2026</div>
                    <h3 style="margin-bottom: 0.75rem; font-size: 1.1rem; color: var(--color-primary); line-height: 1.4;">Kegiatan Reshelving untuk Perluasan Ruang Koleksi</h3>
                    <p style="font-size: 0.9rem; line-height: 1.5; color: var(--color-text);">Tim Perpustakaan BACARAYA sedang melakukan reshelving (penataan ulang rak buku) secara masif dalam rangka perluasan area koleksi fisik untuk menambah kenyamanan pemustaka.</p>
                </div>
                <div class="vu-block-footer" style="padding: 1.5rem 0 0 0; margin-top: auto;">
                    <a href="#" class="vu-block-link">Baca Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="vu-block-card" style="display: flex; flex-direction: column;">
                <img src="../includes/news_sharing.png" alt="Sharing Session Alumni Ilmu Perpustakaan" style="width: calc(100% + 3rem); max-width: none; height: 160px; object-fit: cover; margin: -1.5rem -1.5rem 1.5rem -1.5rem; border-radius: var(--radius-sm) var(--radius-sm) 0 0;">
                <div class="vu-block-body" style="padding: 0; flex: 1;">
                    <div style="font-size: 0.8rem; color: var(--color-text-light); margin-bottom: 0.5rem;"><i class="fa-regular fa-calendar"></i> 9 Juni 2026</div>
                    <h3 style="margin-bottom: 0.75rem; font-size: 1.1rem; color: var(--color-primary); line-height: 1.4;">Sharing Session "Career Path Ilmu Perpustakaan" bersama Alumni</h3>
                    <p style="font-size: 0.9rem; line-height: 1.5; color: var(--color-text);">Ikuti sesi berbagi wawasan menarik seputar karir di bidang Akademik, Komunitas, dan Knowledgepreneurship bersama Prita Hendriana Wijayanti, di Ruang Baca FISIP UNAIR.</p>
                </div>
                <div class="vu-block-footer" style="padding: 1.5rem 0 0 0; margin-top: auto;">
                    <a href="javascript:void(0);" onclick="$('#news-modal').fadeIn();" class="vu-block-link">Baca Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="vu-block-card" style="display: flex; flex-direction: column;">
                <img src="../includes/news_hibah.jpg" alt="Hibah Buku dari Alumni FISIP UNAIR" style="width: calc(100% + 3rem); max-width: none; height: 160px; object-fit: cover; margin: -1.5rem -1.5rem 1.5rem -1.5rem; border-radius: var(--radius-sm) var(--radius-sm) 0 0;">
                <div class="vu-block-body" style="padding: 0; flex: 1;">
                    <div style="font-size: 0.8rem; color: var(--color-text-light); margin-bottom: 0.5rem;"><i class="fa-regular fa-calendar"></i> 25 Juni 2026</div>
                    <h3 style="margin-bottom: 0.75rem; font-size: 1.1rem; color: var(--color-primary); line-height: 1.4;">Hibah Buku dari Alumni FISIP Universitas Airlangga</h3>
                    <p style="font-size: 0.9rem; line-height: 1.5; color: var(--color-text);">Perpustakaan BACARAYA mengucapkan terima kasih sebesar-besarnya atas dukungan alumni FISIP UNAIR yang telah memberikan hibah ratusan buku referensi berharga untuk memperkaya koleksi literatur sosial kami.</p>
                </div>
                <div class="vu-block-footer" style="padding: 1.5rem 0 0 0; margin-top: auto;">
                    <a href="#" class="vu-block-link">Baca Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="vu-section" style="max-width: 800px; margin: 0 auto; width: 100%;">
        <div class="vu-section-header">
            <h2><i class="fa-solid fa-circle-question"></i> Pertanyaan Populer (FAQ)</h2>
        </div>

        <div class="vu-accordion">
            <div class="vu-accordion-item">
                <div class="vu-accordion-header">
                    <span>Bagaimana cara terdaftar menjadi anggota perpustakaan?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="vu-accordion-content">
                    <div class="vu-accordion-content-inner">
                        Mahasiswa Universitas aktif secara otomatis terdaftar. Anda cukup membawa Kartu Tanda Mahasiswa (KTM) fisik ke meja sirkulasi untuk aktivasi pertama kali pada sistem digital.
                    </div>
                </div>
            </div>
            <div class="vu-accordion-item">
                <div class="vu-accordion-header">
                    <span>Berapa jumlah buku maksimal yang dapat dipinjam & berapa lama?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="vu-accordion-content">
                    <div class="vu-accordion-content-inner">
                        Setiap anggota berhak meminjam maksimal <strong>3 judul buku</strong> secara bersamaan dengan masa peminjaman aktif selama <strong>7 hari kalender</strong>.
                    </div>
                </div>
            </div>
            <div class="vu-accordion-item">
                <div class="vu-accordion-header">
                    <span>Bagaimana ketentuan pengenaan denda keterlambatan?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="vu-accordion-content">
                    <div class="vu-accordion-content-inner">
                        Apabila melewati batas tanggal kembali, Anda akan dikenakan denda sebesar <strong>Rp. 2.000,- per hari per buku</strong>. Pembayaran denda dapat dilakukan di meja administrasi staf perpustakaan.
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Chatbot Floating Widget -->
<div class="vu-chat-widget">
    <button class="vu-chat-button" id="chat-toggle-btn" title="Tanya Pustakawan">
        <i class="fa-solid fa-comments"></i>
    </button>
    
    <div class="vu-chat-box" id="chat-box-widget">
        <div class="vu-chat-header">
            <div class="vu-chat-header-title">Tanya Pustakawan</div>
            <button class="vu-chat-close" id="chat-close-btn">&times;</button>
        </div>
        <div class="vu-chat-messages" id="chat-messages-container">
            <div class="vu-message bot">
                Halo! Saya adalah Pustakawan Virtual BACARAYA. Ada yang bisa saya bantu terkait informasi layanan perpustakaan hari ini?
            </div>
        </div>
        <div class="vu-chat-suggestions">
            <button class="vu-chat-suggestion-btn" data-query="Jam Buka">Jam Buka</button>
            <button class="vu-chat-suggestion-btn" data-query="Ketentuan Denda">Ketentuan Denda</button>
            <button class="vu-chat-suggestion-btn" data-query="Cara Pinjam">Cara Pinjam Buku</button>
            <button class="vu-chat-suggestion-btn" data-query="Lokasi Ruang">Lokasi Ruang</button>
        </div>
        <div class="vu-chat-input-area">
            <input type="text" id="chat-input-field" placeholder="Ketik pertanyaan Anda..." autocomplete="off">
            <button id="chat-send-btn"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>

<!-- News Modal -->
<div id="news-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: white; border-radius: var(--radius-md); max-width: 600px; width: 100%; max-height: 90vh; overflow-y: auto; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); box-shadow: var(--shadow-lg);">
        <div style="position: sticky; top: 0; background: white; padding: 1rem 1.5rem; border-bottom: 1px solid var(--vu-border); display: flex; justify-content: space-between; align-items: center; z-index: 10;">
            <h3 style="margin: 0; font-size: 1.25rem; color: var(--color-primary);">Informasi Acara</h3>
            <button onclick="$('#news-modal').fadeOut();" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--color-text-light);">&times;</button>
        </div>
        <div style="padding: 1.5rem;">
            <img src="../includes/news_sharing.png" alt="Sharing Session Poster" style="width: 100%; border-radius: var(--radius-sm); margin-bottom: 1.5rem; box-shadow: var(--shadow-md);">
            <div style="font-size: 1rem; color: var(--color-text); line-height: 1.6; white-space: pre-wrap; font-family: var(--font-primary);"><strong>[INFORMASI SHARING SESSION BERSAMA ALUMNI]</strong>

Akan diadakan Sharing Session bersama Alumni yang akan dilaksanakan pada:

🗓️ <strong>Hari/Tanggal:</strong> Selasa, 9 Juni 2026
🕜 <strong>Waktu:</strong> 13.30 WIB
📍 <strong>Tempat:</strong> Perpustakaan BACARAYA

Acara ini menjadi kesempatan yang baik untuk berdiskusi, berbagi pengalaman, dan mendapatkan wawasan dari para alumni.

Diharapkan seluruh teman-teman yang tidak berhalangan untuk hadir dan datang tepat waktu.

Terima kasih, sampai bertemu di BACARAYA!</div>
        </div>
        <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--vu-border); text-align: right;">
            <button onclick="$('#news-modal').fadeOut();" class="vu-btn-blue" style="cursor: pointer; background: var(--color-primary); color: white; border: none; padding: 0.6rem 1.25rem; border-radius: var(--radius-sm); font-weight: bold;">Tutup</button>
        </div>
    </div>
</div>

<!-- Interactive UI Bindings Javascript -->
<script>
$(document).ready(function() {
    
    // 1. FAQ Accordion Toggle
    $('.vu-accordion-header').click(function() {
        var item = $(this).closest('.vu-accordion-item');
        var content = item.find('.vu-accordion-content');
        
        if (item.hasClass('active')) {
            content.css('max-height', '0');
            item.removeClass('active');
        } else {
            // Close other items
            $('.vu-accordion-item').removeClass('active').find('.vu-accordion-content').css('max-height', '0');
            
            // Open current item
            item.addClass('active');
            content.css('max-height', content.get(0).scrollHeight + 'px');
        }
    });

    // 2. Chatbot Open/Close
    $('#chat-toggle-btn').click(function() {
        $('#chat-box-widget').toggleClass('show');
    });
    
    $('#chat-close-btn').click(function() {
        $('#chat-box-widget').removeClass('show');
    });

    // 3. Chatbot Logic
    function handleBotResponse(query) {
        var userText = query.trim().toLowerCase();
        var reply = "";
        
        // Push user message
        appendChatMessage(query, 'user');
        
        // Typing animation simulation
        var typingId = 'typing-' + Date.now();
        var typingHtml = '<div class="vu-message bot" id="' + typingId + '"><i class="fa-solid fa-ellipsis fa-bounce"></i> Mengetik...</div>';
        $('#chat-messages-container').append(typingHtml);
        scrollChatToBottom();
        
        setTimeout(function() {
            $('#' + typingId).remove();
            
            if (userText.includes('jam') || userText.includes('buka') || userText.includes('operasional')) {
                reply = "Perpustakaan BACARAYA beroperasi pada <strong>Senin - Jumat pukul 08:00 s.d 16:00 WIB</strong>. Untuk hari Sabtu, Minggu, dan Hari Libur Nasional layanan tutup.";
            } else if (userText.includes('denda') || userText.includes('terlambat') || userText.includes('telat')) {
                reply = "Ketentuan denda keterlambatan pengembalian buku adalah sebesar <strong>Rp. 2.000,- per hari per buku</strong>. Harap kembalikan buku tepat waktu ya demi kenyamanan bersama!";
            } else if (userText.includes('pinjam') || userText.includes('cara') || userText.includes('pinjem')) {
                reply = "Untuk meminjam buku, cari judul buku di menu <strong>Cari Koleksi</strong>, salin Nomor Panggil buku tersebut, lalu laporkan kepada staf sirkulasi di meja pelayanan dengan menunjukkan KTM Anda.";
            } else if (userText.includes('ruang') || userText.includes('booking') || userText.includes('diskusi') || userText.includes('lokasi')) {
                reply = "Ruang Diskusi kelompok terletak di <strong>Lantai 2 Gedung Utama</strong>. Anda dapat memesannya langsung melalui formulir 'Pemesanan Ruang Diskusi' yang ada di halaman depan portal ini.";
            } else if (userText.includes('halo') || userText.includes('hai') || userText.includes('pagi') || userText.includes('siang') || userText.includes('sore')) {
                reply = "Halo! Senang menyapa Anda. Ada yang bisa saya bantu mengenai informasi perpustakaan? Ketik pertanyaan seperti denda, jam buka, atau lokasi ruang.";
            } else {
                reply = "Maaf, saya belum memahami pertanyaan tersebut. Anda bisa menggunakan tombol saran di atas atau bertanya tentang: 'jam buka', 'ketentuan denda', 'cara pinjam', atau 'lokasi ruang'.";
            }
            
            appendChatMessage(reply, 'bot');
            scrollChatToBottom();
        }, 800);
    }
    
    function appendChatMessage(text, sender) {
        var msgHtml = '<div class="vu-message ' + sender + '">' + text + '</div>';
        $('#chat-messages-container').append(msgHtml);
    }
    
    function scrollChatToBottom() {
        var container = $('#chat-messages-container');
        container.scrollTop(container.get(0).scrollHeight);
    }

    // Trigger on suggestion button click
    $('.vu-chat-suggestion-btn').click(function() {
        var query = $(this).attr('data-query');
        handleBotResponse(query);
    });

    // Trigger on send click or enter key
    $('#chat-send-btn').click(function() {
        var query = $('#chat-input-field').val();
        if (query.trim() !== '') {
            handleBotResponse(query);
            $('#chat-input-field').val('');
        }
    });

    $('#chat-input-field').keypress(function(e) {
        if (e.which === 13) { // Enter key
            var query = $(this).val();
            if (query.trim() !== '') {
                handleBotResponse(query);
                $(this).val('');
            }
        }
    });
});
</script>

</body>
</html>
<?php
// Utility function for layout rendering responsive checker
function windowWidthGe768() {
    return true;
}
?>