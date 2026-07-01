<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - <?= htmlspecialchars(LIBRARY_NAME) ?></title>
    <meta name="description" content="Kenali lebih dalam BACARAYA — portal perpustakaan digital dari FISIP Universitas Airlangga. Visi, misi, dan nilai utama kami.">
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Bitter:ital,wght@0,300..900;1,300..900&family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&family=Outfit:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../includes/js.js?v=<?php echo time(); ?>"></script>

    <style>
        /* ============================================
           ABOUT PAGE — GALAXY THEME & NORMAL LAYOUT
           ============================================ */

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', 'Outfit', sans-serif;
            background-color: #080312; /* deep black-purple */
            background-image: 
                radial-gradient(circle at 10% 100%, rgba(217, 119, 6, 0.28) 0%, rgba(217, 119, 6, 0.08) 35%, transparent 60%), /* orange horizon */
                radial-gradient(circle at 45% 40%, rgba(139, 92, 246, 0.22) 0%, rgba(139, 92, 246, 0.06) 45%, transparent 70%), /* violet nebula */
                radial-gradient(circle at 75% 70%, rgba(236, 72, 153, 0.15) 0%, rgba(236, 72, 153, 0.04) 40%, transparent 65%), /* pink nebula */
                linear-gradient(135deg, #080312 0%, #120625 50%, #200a3e 100%);
            background-attachment: fixed;
            color: #fdf6f7;
            overflow-x: hidden;
            position: relative;
        }

        /* Twinkling stars overlay */
        .stars-background {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            overflow: hidden;
        }
        .star {
            position: absolute;
            background: #ffffff;
            border-radius: 50%;
            animation: twinkle 3s infinite ease-in-out;
            opacity: 0;
        }
        @keyframes twinkle {
            0%, 100% { opacity: 0.15; transform: scale(0.8); }
            50%       { opacity: 1;   transform: scale(1.3); }
        }

        /* ---- HERO SECTION (NORMAL) ---- */
        .hero-section {
            text-align: center;
            padding: 5rem 1.5rem 3.5rem;
            max-width: 800px;
            margin: 0 auto;
        }
        .hero-section h1 {
            font-family: 'Bitter', 'Outfit', serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 900;
            color: #ffffff;
            margin: 0 0 1rem;
            letter-spacing: -0.02em;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
        }
        .hero-section p {
            font-size: clamp(1.05rem, 1.5vw, 1.25rem);
            color: #efc4d4; /* accent-light */
            line-height: 1.7;
            margin: 0;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
        }

        /* ---- PAGE BODY (NORMAL) ---- */
        .about-page-body {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 1.5rem 5rem;
        }

        /* Section Headings */
        .section-label {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #fca5a5; /* Light Bright Rose */
            background: rgba(252, 165, 165, 0.15);
            border: 1px solid rgba(252, 165, 165, 0.2);
            padding: 0.35rem 0.95rem;
            border-radius: 50px;
            margin-bottom: 0.8rem;
        }
        .section-title {
            font-family: 'Bitter', 'Outfit', serif;
            font-size: clamp(1.6rem, 2.5vw, 2.2rem);
            font-weight: 900;
            color: #ffffff;
            margin: 0 0 0.6rem;
            letter-spacing: -0.02em;
            border: none;
            padding: 0;
        }
        .section-sub {
            color: #cbd5e1;
            font-size: 1rem;
            line-height: 1.65;
            max-width: 580px;
            margin: 0 0 3rem;
        }

        /* ---- STANDARD CONTAINER CARD ---- */
        .card-normal {
            background: rgba(44, 15, 30, 0.45); /* Plum Glassmorphism */
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(235, 213, 218, 0.12);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
        }

        /* ---- SIAPA KAMI GRID ---- */
        .intro-grid {
            display: grid;
            grid-template-columns: 1fr 2.2fr;
            gap: 3rem;
            align-items: center;
        }
        .logo-col {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .about-logo-img {
            width: 100%;
            max-width: 240px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 10px 25px rgba(176, 69, 92, 0.35)); /* Pink glow shadow */
            animation: floatLogo 6s ease-in-out infinite;
        }
        @keyframes floatLogo {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        .text-col h2 {
            font-family: 'Bitter', serif;
            font-size: 1.75rem;
            font-weight: 800;
            color: #ffffff;
            margin: 0 0 0.8rem;
            border: none;
            padding: 0;
        }
        .text-col p {
            margin: 0;
            font-size: 1.05rem;
            line-height: 1.8;
            color: #ebd5da;
        }
        @media (max-width: 768px) {
            .intro-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }
            .about-logo-img {
                max-width: 170px;
            }
        }

        /* ---- STATS ROW ---- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 4rem;
        }
        .stat-card {
            background: rgba(44, 15, 30, 0.45);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(235, 213, 218, 0.12);
            border-radius: 16px;
            padding: 2rem 1.5rem;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(176, 69, 92, 0.3);
            box-shadow: 0 12px 35px rgba(176, 69, 92, 0.15);
        }
        .stat-card i {
            font-size: 2rem;
            color: #b0455c;
            margin-bottom: 0.8rem;
            display: block;
        }
        .stat-num {
            font-size: 2.3rem;
            font-weight: 900;
            color: #ffffff;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.85rem;
            color: #efc4d4;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 0.25rem;
        }

        /* ---- VISI MISI GRID ---- */
        .vm-normal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 4rem;
        }
        @media (max-width: 768px) {
            .vm-normal-grid {
                grid-template-columns: 1fr;
            }
        }
        .card-header-simple {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 1.5rem;
        }
        .card-header-simple i {
            font-size: 1.5rem;
            color: #b0455c;
        }
        .card-header-simple h3 {
            font-family: 'Bitter', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            border: none;
            padding: 0;
        }
        .visi-quote-normal {
            font-size: 1.05rem;
            line-height: 1.8;
            color: #ebd5da;
            font-style: italic;
            border-left: 3px solid #b0455c;
            padding-left: 1.25rem;
            margin: 0;
        }
        .misi-list-normal {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .misi-list-normal li {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            font-size: 0.95rem;
            color: #ebd5da;
            line-height: 1.6;
        }
        .misi-bullet {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #b0455c;
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 2px;
            box-shadow: 0 4px 10px rgba(176, 69, 92, 0.25);
        }

        /* ---- VALUES GRID ---- */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 4rem;
        }
        .value-card {
            background: rgba(44, 15, 30, 0.45);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(235, 213, 218, 0.12);
            border-radius: 16px;
            padding: 2.2rem 1.5rem;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .value-card:hover {
            transform: translateY(-5px);
            border-color: rgba(176, 69, 92, 0.3);
            box-shadow: 0 12px 35px rgba(176, 69, 92, 0.15);
        }
        .value-card i {
            font-size: 1.8rem;
            color: #b0455c;
            margin-bottom: 1rem;
            display: inline-block;
        }
        .value-card h3 {
            font-family: 'Bitter', serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 0.5rem;
        }
        .value-card p {
            font-size: 0.88rem;
            color: #cbd5e1;
            line-height: 1.6;
            margin: 0;
        }

        /* ---- CTA BANNER ---- */
        .cta-banner {
            background: linear-gradient(135deg, #4a1636 0%, #66254b 60%, #b0455c 100%);
            border-radius: 20px;
            padding: 3rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2rem;
            flex-wrap: wrap;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(235, 213, 218, 0.15);
        }
        .cta-content h2 {
            font-family: 'Bitter', serif;
            font-size: 1.7rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 0.5rem;
            border: none;
            padding: 0;
        }
        .cta-content p {
            color: #efc4d4;
            margin: 0;
            font-size: 1rem;
            max-width: 550px;
            line-height: 1.6;
        }
        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #ffffff;
            color: #66254b;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 0.8rem 1.8rem;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        .cta-btn:hover {
            background: #b0455c;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(176, 69, 92, 0.3);
        }

        /* Scroll reveal */
        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1), transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>

<!-- Twinkling Stars Background -->
<div class="stars-background" id="starsBg"></div>

<!-- Navigation Bar -->
<nav class="vu-navbar" style="justify-content: center;">
    <div class="logo-container">
        <img alt="logo" src="../includes/logoweb.png">
        <div class="logotext"><?= htmlspecialchars(LIBRARY_NAME) ?> &bull; membaca untuk semua</div>
    </div>
</nav>

<?php include 'subnav.php'; ?>

<!-- ========================
     HERO SECTION (NORMAL)
     ======================== -->
<div class="hero-section">
    <div class="hero-content">
        <span class="section-label">Tentang Kami</span>
        <h1>BACARAYA</h1>
        <p>Portal perpustakaan digital FISIP Universitas Airlangga, penyedia ekosistem literasi dan pengetahuan modern untuk seluruh civitas akademika.</p>
    </div>
</div>

<!-- ========================
     PAGE BODY
     ======================== -->
<div class="about-page-body">

    <!-- Siapa Kami Section (Normal layout with logo image) -->
    <div class="card-normal reveal">
        <div class="intro-grid">
            <div class="logo-col">
                <img src="../includes/logosplash.png" alt="BACARAYA Logo" class="about-logo-img">
            </div>
            <div class="text-col">
                <h2>Siapa Kami?</h2>
                <p>BACARAYA adalah portal perpustakaan digital FISIP Universitas Airlangga. Kami hadir sebagai ekosistem literasi dan pengetahuan modern untuk menginspirasi inovasi akademik, riset unggul, dan kolaborasi bagi seluruh sivitas akademika.</p>
            </div>
        </div>
    </div>

    <!-- Stats Row (Normal Grid Layout) -->
    <?php
    $totalBooks       = $conn->query("SELECT COUNT(*) total FROM books")->fetch_assoc()['total'];
    $totalMembers     = $conn->query("SELECT COUNT(*) total FROM members")->fetch_assoc()['total'];
    $totalActiveLoans = $conn->query("SELECT COUNT(*) total FROM borrowings WHERE status = 'borrowed'")->fetch_assoc()['total'];
    $totalVisits      = $conn->query("SELECT COUNT(*) total FROM visitor_logs")->fetch_assoc()['total'];
    ?>
    <div class="stats-grid reveal">
        <div class="stat-card">
            <i class="fa-solid fa-book"></i>
            <div class="stat-num"><?= number_format($totalBooks) ?></div>
            <div class="stat-label">Koleksi Buku</div>
        </div>
        <div class="stat-card">
            <i class="fa-solid fa-users"></i>
            <div class="stat-num"><?= number_format($totalMembers) ?></div>
            <div class="stat-label">Anggota Terdaftar</div>
        </div>
        <div class="stat-card">
            <i class="fa-solid fa-hand-holding-hand"></i>
            <div class="stat-num"><?= number_format($totalActiveLoans) ?></div>
            <div class="stat-label">Peminjaman Aktif</div>
        </div>
        <div class="stat-card">
            <i class="fa-solid fa-eye"></i>
            <div class="stat-num"><?= number_format($totalVisits) ?></div>
            <div class="stat-label">Total Kunjungan</div>
        </div>
    </div>

    <!-- Visi & Misi Header -->
    <div class="reveal">
        <span class="section-label">Panduan Kami</span>
        <h2 class="section-title">Visi &amp; Misi</h2>
        <p class="section-sub">Landasan filosofis dan arah strategis yang memandu setiap layanan dan inovasi BACARAYA.</p>
    </div>

    <!-- Visi & Misi Grid Layout -->
    <div class="vm-normal-grid reveal">
        <!-- Visi Card -->
        <div class="card-normal">
            <div class="card-header-simple">
                <i class="fa-solid fa-eye"></i>
                <h3>Visi</h3>
            </div>
            <blockquote class="visi-quote-normal">
                "Menjadi pusat layanan informasi digital terdepan di bidang ilmu sosial dan ilmu politik yang mendukung riset unggul, inklusivitas literasi, serta kolaborasi akademik."
            </blockquote>
        </div>

        <!-- Misi Card -->
        <div class="card-normal">
            <div class="card-header-simple">
                <i class="fa-solid fa-bullseye"></i>
                <h3>Misi</h3>
            </div>
            <ul class="misi-list-normal">
                <li>
                    <span class="misi-bullet">1</span>
                    <span>Menyediakan aksesibilitas tanpa batas terhadap koleksi referensi sosial dan politik berkualitas tinggi baik berbentuk fisik maupun digital.</span>
                </li>
                <li>
                    <span class="misi-bullet">2</span>
                    <span>Meningkatkan kapasitas literasi informasi civitas akademika melalui layanan bimbingan belajar dan pemanfaatan multimedia interaktif.</span>
                </li>
                <li>
                    <span class="misi-bullet">3</span>
                    <span>Memfasilitasi ruang kolaboratif yang kondusif bagi pertukaran ide, diskusi ilmiah, dan inovasi mahasiswa maupun dosen.</span>
                </li>
                <li>
                    <span class="misi-bullet">4</span>
                    <span>Mengintegrasikan teknologi informasi mutakhir untuk menyederhanakan dan meningkatkan efisiensi sirkulasi serta administrasi perpustakaan.</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Core Values Section -->
    <div class="values-section reveal">
        <div class="reveal">
            <span class="section-label">Nilai Utama</span>
            <h2 class="section-title">Apa yang Kami Pegang Teguh</h2>
            <p class="section-sub">Empat pilar nilai yang menjadi fondasi setiap keputusan dan layanan BACARAYA.</p>
        </div>

        <div class="values-grid reveal">
            <div class="value-card">
                <i class="fa-solid fa-bolt"></i>
                <h3>Aksesibilitas</h3>
                <p>Kemudahan mengakses informasi kapan saja dan di mana saja demi kesetaraan pengetahuan.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-users-gear"></i>
                <h3>Kolaborasi</h3>
                <p>Mendorong sinergi dan ruang bertukar gagasan kreatif bagi seluruh pemustaka.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-lightbulb"></i>
                <h3>Inovasi</h3>
                <p>Terus bertransformasi memanfaatkan teknologi digital terbaik untuk layanan sirkulasi.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-graduation-cap"></i>
                <h3>Integritas</h3>
                <p>Menjamin akurasi, orisinalitas, dan kredibilitas seluruh koleksi literatur yang disajikan.</p>
            </div>
        </div>
    </div>

    <!-- CTA Banner -->
    <div class="cta-banner reveal">
        <div class="cta-content">
            <h2>Mulai Jelajahi Koleksi Kami</h2>
            <p>Temukan koleksi buku, e-book, audiobook, dan audiovisual dalam satu portal.</p>
        </div>
        <a href="catalog.php" class="cta-btn">
            <i class="fa-solid fa-magnifying-glass"></i> Cari Koleksi
        </a>
    </div>

</div>

<!-- Footer -->
<?php include 'footer.php'; ?>

<script>
// Generate random twinkling stars across the entire background
(function() {
    var bg = document.getElementById('starsBg');
    if (!bg) return;
    var count = 120; // More stars to fill the whole page background
    for (var i = 0; i < count; i++) {
        var s = document.createElement('div');
        s.className = 'star';
        var size = Math.random() * 2.2 + 0.8;
        s.style.cssText = [
            'width:'  + size + 'px',
            'height:' + size + 'px',
            'top:'    + (Math.random() * 100) + 'vh',
            'left:'   + (Math.random() * 100) + '%',
            'animation-delay:' + (Math.random() * 3) + 's',
            'animation-duration:' + (2 + Math.random() * 3) + 's'
        ].join(';');
        bg.appendChild(s);
    }
})();

// Scroll reveal
(function() {
    var reveals = document.querySelectorAll('.reveal');
    var io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                e.target.classList.add('visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.1 });
    reveals.forEach(function(el) { io.observe(el); });
})();
</script>

</body>
</html>
