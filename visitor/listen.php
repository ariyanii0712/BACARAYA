<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
// Check if member or admin is logged in
if (!isset($_SESSION['member_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php?redirect=listen.php?id=" . (int)$_GET['id']);
    exit;
}

require '../config/database.php';
require_once '../config/library_config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: catalog.php");
    exit;
}

// Fetch audiobook details
$book = $conn->query("SELECT * FROM books WHERE id = $id AND media_type = 'audiobook' LIMIT 1")->fetch_assoc();
if (!$book) {
    header("Location: catalog.php");
    exit;
}

if (empty($book['audio_file'])) {
    die("Error: Berkas audio untuk audiobook ini belum tersedia.");
}

// Check authorization
$authorized = false;
if (isset($_SESSION['admin_id'])) {
    $authorized = true;
} elseif (isset($_SESSION['member_id'])) {
    $member_id = (int)$_SESSION['member_id'];
    $stmt = $conn->prepare("SELECT id FROM borrowings WHERE member_id = ? AND book_id = ? AND status = 'borrowed' LIMIT 1");
    $stmt->bind_param("ii", $member_id, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $authorized = true;
    }
}

if (!$authorized) {
    header("Location: catalog.php?id=" . $id . "&error=not_borrowed");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mendengarkan: <?= htmlspecialchars($book['judul']) ?></title>
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

    <style>
        :root {
            --reader-bg: #fdf6f7;
            --reader-text: #4e3a43;
            --control-bg: rgba(255, 255, 255, 0.95);
            --control-border: #ebd5da;
            --color-accent: #b0455c;
            --color-primary: #66254b;
            --color-text-dark: #2c0f1e;
            --color-text-light: #8b6e7a;
            --color-card-bg: #ffffff;
        }

        body.theme-dark {
            --reader-bg: #1a0f16;
            --reader-text: #cbd5e1;
            --control-bg: rgba(44, 15, 30, 0.95);
            --control-border: #4a1d33;
            --color-accent: #ef7a92;
            --color-primary: #b0455c;
            --color-text-dark: #f8fafc;
            --color-text-light: #b5a4ab;
            --color-card-bg: #2c0f20;
        }

        body.theme-sepia {
            --reader-bg: #f4edd8;
            --reader-text: #5c4738;
            --control-bg: rgba(244, 237, 216, 0.95);
            --control-border: #e4d8ba;
            --color-accent: #b0455c;
            --color-primary: #66254b;
            --color-text-dark: #3d2f25;
            --color-text-light: #8b796e;
            --color-card-bg: #fbf7eb;
        }

        body {
            background-color: var(--reader-bg) !important;
            color: var(--reader-text) !important;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
            transition: background-color var(--transition-normal), color var(--transition-normal);
        }

        /* Top control bar */
        .reader-controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 1.5rem;
            background-color: var(--control-bg);
            border-bottom: 1px solid var(--control-border);
            backdrop-filter: blur(12px);
            z-index: 100;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .reader-title-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 0;
        }

        .reader-title-section h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-family: var(--font-sans);
            color: var(--color-primary);
        }

        .reader-tools {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .tool-btn {
            background: none;
            border: 1px solid var(--control-border);
            color: var(--reader-text);
            height: 38px;
            padding: 0 0.85rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            font-weight: 600;
            gap: 0.4rem;
            transition: var(--transition-fast);
        }

        .tool-btn:hover {
            background-color: rgba(176, 69, 92, 0.08);
            border-color: var(--color-accent);
            color: var(--color-accent);
        }

        .tool-btn.active {
            color: var(--color-accent);
            border-color: var(--color-accent);
        }

        .toc-select {
            height: 38px;
            padding: 0 2rem 0 0.85rem;
            border: 1px solid var(--control-border);
            background-color: transparent;
            color: var(--reader-text);
            font-weight: 600;
            font-size: 0.85rem;
            border-radius: var(--radius-sm);
            max-width: 200px;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
            cursor: pointer;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23b0455c' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1em;
            appearance: none;
        }

        .theme-swatches {
            display: flex;
            border: 1px solid var(--control-border);
            border-radius: var(--radius-sm);
            overflow: hidden;
        }

        .theme-swatch {
            width: 32px;
            height: 32px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }

        .swatch-light { background-color: #fdf6f7; color: #4e3a43; }
        .swatch-sepia { background-color: #f4edd8; color: #5c4738; }
        .swatch-dark { background-color: #1a0f16; color: #cbd5e1; }

        .theme-swatch.active {
            box-shadow: inset 0 0 0 2px var(--color-accent);
            z-index: 2;
        }

        /* Playback Speed Menu */
        .speed-control-container {
            position: relative;
            display: inline-block;
        }

        .speed-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background-color: var(--control-bg);
            border: 1px solid var(--control-border);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-md);
            z-index: 150;
            margin-top: 0.5rem;
            min-width: 100px;
            overflow: hidden;
        }

        .speed-menu.show {
            display: flex;
            flex-direction: column;
        }

        .speed-item {
            background: none;
            border: none;
            padding: 0.6rem 1rem;
            color: var(--reader-text);
            font-weight: 600;
            font-size: 0.85rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition-fast);
        }

        .speed-item:hover {
            background-color: rgba(176, 69, 92, 0.08);
            color: var(--color-accent);
        }

        .speed-item.active {
            background-color: var(--color-accent);
            color: white;
        }

        /* Player Main Area */
        .player-viewport {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            min-height: 0;
        }

        .audio-player-container {
            width: 100%;
            max-width: 560px;
            background-color: var(--color-card-bg);
            border: 1px solid var(--control-border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 2.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: background-color var(--transition-normal), border-color var(--transition-normal);
            box-sizing: border-box;
        }

        .audio-cover-wrapper {
            width: 200px;
            height: 200px;
            border-radius: var(--radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin-bottom: 1.5rem;
            background-color: var(--color-primary-bg);
            border: 1px solid var(--control-border);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .audio-cover-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .audio-title {
            font-family: var(--font-serif);
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--color-text-dark);
            text-align: center;
            margin-bottom: 0.25rem;
            line-height: 1.3;
        }

        .audio-author {
            font-size: 0.9rem;
            color: var(--color-text-light);
            text-align: center;
            margin-bottom: 2rem;
            font-weight: 600;
        }

        /* Controls styling */
        .audio-controls-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        .control-circle-btn {
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-fast);
            border: none;
        }

        .control-circle-btn.primary-btn {
            width: 72px;
            height: 72px;
            background-color: var(--color-accent);
            color: white;
            font-size: 1.75rem;
            box-shadow: 0 4px 10px rgba(176, 69, 92, 0.3);
        }

        .control-circle-btn.primary-btn:hover {
            transform: scale(1.06);
            background-color: var(--color-primary);
        }

        .control-circle-btn.secondary-btn {
            width: 52px;
            height: 52px;
            background-color: var(--color-card-bg);
            border: 1px solid var(--control-border);
            color: var(--reader-text);
            font-size: 1.25rem;
            box-shadow: var(--shadow-sm);
        }

        .control-circle-btn.secondary-btn:hover {
            border-color: var(--color-accent);
            color: var(--color-accent);
            transform: scale(1.05);
        }

        .active-chapter-text {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--color-accent);
            margin-bottom: 1rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        /* Timeline and Ruler Ticks styling */
        .timeline-container {
            position: relative;
            width: 100%;
            height: 50px;
            background-color: var(--reader-bg);
            border: 1px solid var(--control-border);
            border-radius: var(--radius-sm);
            overflow: hidden;
            display: flex;
            align-items: center;
        }

        .ruler-ticks {
            position: absolute;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-bottom: 3px;
            pointer-events: none;
            box-sizing: border-box;
        }

        .ruler-tick {
            width: 2px;
            height: 12px;
            background-color: var(--reader-text);
            opacity: 0.25;
        }

        .ruler-tick.medium {
            height: 20px;
            opacity: 0.45;
        }

        .ruler-tick.major {
            height: 30px;
            opacity: 0.7;
        }

        .ruler-slider {
            position: absolute;
            width: 100%;
            height: 100%;
            background: transparent;
            -webkit-appearance: none;
            appearance: none;
            margin: 0;
            z-index: 5;
            cursor: pointer;
        }

        .ruler-slider:focus {
            outline: none;
        }

        .ruler-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 4px;
            height: 48px;
            background-color: var(--color-accent);
            border-radius: 2px;
            box-shadow: 0 0 6px rgba(176, 69, 92, 0.5);
        }

        .ruler-slider::-moz-range-thumb {
            width: 4px;
            height: 48px;
            background-color: var(--color-accent);
            border-radius: 2px;
            box-shadow: 0 0 6px rgba(176, 69, 92, 0.5);
            border: none;
        }

        .time-labels {
            width: 100%;
            display: flex;
            justify-content: space-between;
            font-family: monospace;
            font-size: 0.85rem;
            margin-top: 0.5rem;
            font-weight: 700;
            color: var(--color-text-light);
        }

        /* Bottom status bar */
        .reader-status {
            padding: 0.5rem 1.5rem;
            background-color: var(--control-bg);
            border-top: 1px solid var(--control-border);
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--color-text-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        @media (max-width: 768px) {
            .audio-player-container {
                padding: 1.5rem;
            }
            .audio-cover-wrapper {
                width: 150px;
                height: 150px;
            }
            .reader-controls {
                padding: 0.5rem 0.75rem;
            }
            .toc-select {
                max-width: 120px;
            }
        /* Loader Overlay */
        .reader-loader {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: var(--reader-bg);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 200;
            transition: opacity 0.3s ease;
        }

        .loader-spinner {
            width: 48px;
            height: 48px;
            border: 4px solid var(--control-border);
            border-top-color: var(--color-accent);
            border-radius: 50%;
            animation: spin 1s infinite linear;
            margin-bottom: 1rem;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="theme-light">

    <!-- Loader -->
    <div id="loader" class="reader-loader">
        <div class="loader-spinner"></div>
        <div style="font-weight: bold; font-size: 1.1rem; color: var(--color-accent);">Memuat Audiobook...</div>
        <div style="font-size: 0.85rem; margin-top: 0.25rem; color: var(--color-text-light);">Mohon tunggu sebentar</div>
    </div>

    <!-- Header Controls -->
    <div class="reader-controls">
        <div class="reader-title-section">
            <a href="catalog.php?id=<?= $id ?>" class="tool-btn" style="border-radius: 50%; width: 38px; padding: 0;">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1><?= htmlspecialchars($book['judul']) ?></h1>
            </div>
        </div>

        <div class="reader-tools">
            <!-- Table of Contents (Virtual Chapters) -->
            <select id="tocSelect" class="toc-select">
                <option value="">-- Daftar Isi --</option>
            </select>

            <!-- Playback Speed Control -->
            <div class="speed-control-container">
                <button id="speedBtn" class="tool-btn" title="Atur Kecepatan Playback">
                    <i class="fa-solid fa-gauge-high"></i> <span id="speedValueText">1.00x</span>
                </button>
                <div id="speedMenu" class="speed-menu">
                    <button data-speed="1.00" class="speed-item active">1.00x</button>
                    <button data-speed="1.25" class="speed-item">1.25x</button>
                    <button data-speed="1.50" class="speed-item">1.50x</button>
                    <button data-speed="1.75" class="speed-item">1.75x</button>
                    <button data-speed="2.00" class="speed-item">2.00x</button>
                </div>
            </div>

            <!-- Bookmark Button -->
            <button id="bookmarkBtn" class="tool-btn" title="Simpan Bookmark">
                <i class="fa-regular fa-bookmark"></i>
            </button>

            <!-- Theme Switches -->
            <div class="theme-swatches">
                <button class="theme-swatch swatch-light active" onclick="setTheme('light')"><i class="fa-solid fa-sun"></i></button>
                <button class="theme-swatch swatch-sepia" onclick="setTheme('sepia')"><i class="fa-solid fa-leaf"></i></button>
                <button class="theme-swatch swatch-dark" onclick="setTheme('dark')"><i class="fa-solid fa-moon"></i></button>
            </div>
        </div>
    </div>

    <!-- Hidden HTML5 Audio Element -->
    <audio id="audioElement" preload="metadata" style="display: none;">
        <source src="../<?= htmlspecialchars($book['audio_file']) ?>" type="audio/mpeg">
        Browser Anda tidak mendukung pemutar audio HTML5.
    </audio>

    <!-- Main Player Area -->
    <div class="player-viewport">
        <div class="audio-player-container">
            <div class="audio-cover-wrapper">
                <?php if (!empty($book['cover_image'])): ?>
                    <img src="../<?= htmlspecialchars($book['cover_image']) ?>" alt="Cover">
                <?php else: ?>
                    <i class="fa-solid fa-headphones" style="font-size: 4.5rem; color: var(--color-accent);"></i>
                <?php endif; ?>
            </div>

            <div class="audio-title"><?= htmlspecialchars($book['judul']) ?></div>
            <div class="audio-author">oleh <?= htmlspecialchars($book['pengarang'] ?: 'Anonim') ?></div>

            <div class="audio-controls-row">
                <!-- Skip Back 15s -->
                <button id="skipBackBtn" class="control-circle-btn secondary-btn" title="Mundur 15 Detik">
                    <span class="fa-layers fa-fw">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span class="fa-layers-text" style="font-size: 0.35em; font-weight: 900; transform: translate(0, 10%); font-family: var(--font-sans);">15</span>
                    </span>
                </button>

                <!-- Play / Pause -->
                <button id="playPauseBtn" class="control-circle-btn primary-btn" title="Putar">
                    <i class="fa-solid fa-play"></i>
                </button>

                <!-- Skip Forward 15s -->
                <button id="skipForwardBtn" class="control-circle-btn secondary-btn" title="Maju 15 Detik">
                    <span class="fa-layers fa-fw">
                        <i class="fa-solid fa-rotate-right"></i>
                        <span class="fa-layers-text" style="font-size: 0.35em; font-weight: 900; transform: translate(0, 10%); font-family: var(--font-sans);">15</span>
                    </span>
                </button>
            </div>

            <!-- Active Track Title -->
            <div id="activeChapterText" class="active-chapter-text">Bagian Pertama</div>

            <!-- Ruler Timeline Slider -->
            <div class="timeline-container">
                <div class="ruler-ticks" id="rulerTicks"></div>
                <input type="range" id="audioProgress" min="0" max="100" value="0" step="0.1" class="ruler-slider">
            </div>

            <div class="time-labels">
                <span id="currentTimeText">00:00:00</span>
                <span id="durationText">00:00:00</span>
            </div>
        </div>
    </div>

    <!-- Bottom Status -->
    <div class="reader-status">
        <div>Mendengarkan Digital: <strong><?= htmlspecialchars(LIBRARY_NAME) ?> AudioPlayer</strong></div>
        <div>Kecepatan: <strong id="statusSpeedText">1.00x</strong></div>
    </div>

    <script>
        $(document).ready(function() {
            var audio = document.getElementById('audioElement');
            var playPauseBtn = $('#playPauseBtn');
            var speedBtn = $('#speedBtn');
            var speedMenu = $('#speedMenu');
            var audioProgress = $('#audioProgress');
            var bookmarkBtn = $('#bookmarkBtn');
            var activeChapterText = $('#activeChapterText');

            // Generate Ruler Ticks dynamically
            var ticksContainer = document.getElementById('rulerTicks');
            var totalTicks = 45; // number of tick marks on desktop ruler
            for (var i = 0; i < totalTicks; i++) {
                var tick = document.createElement('div');
                tick.className = 'ruler-tick';
                if (i % 10 === 0) {
                    tick.classList.add('major');
                } else if (i % 5 === 0) {
                    tick.classList.add('medium');
                }
                ticksContainer.appendChild(tick);
            }

            // Formatting time to HH:MM:SS
            function formatTime(seconds) {
                if (isNaN(seconds) || seconds === Infinity) return "00:00:00";
                var h = Math.floor(seconds / 3600);
                var m = Math.floor((seconds % 3600) / 60);
                var s = Math.floor(seconds % 60);
                
                h = h < 10 ? "0" + h : h;
                m = m < 10 ? "0" + m : m;
                s = s < 10 ? "0" + s : s;
                return h + ":" + m + ":" + s;
            }

            function hideLoader() {
                var loader = document.getElementById("loader");
                if (loader && loader.style.display !== "none") {
                    loader.style.opacity = 0;
                    setTimeout(function() {
                        loader.style.display = "none";
                    }, 300);
                }
            }

            // Set total duration when metadata is loaded
            audio.addEventListener('loadedmetadata', function() {
                $('#durationText').text(formatTime(audio.duration));
                generateVirtualChapters(audio.duration);
                hideLoader();
            });

            // If metadata is already loaded (from cache)
            if (audio.readyState >= 1) {
                $('#durationText').text(formatTime(audio.duration));
                generateVirtualChapters(audio.duration);
                hideLoader();
            }

            // Additional event listeners for loader safety
            audio.addEventListener('canplaythrough', function() {
                hideLoader();
            });
            audio.addEventListener('error', function() {
                hideLoader();
            });

            // Play / Pause Logic
            playPauseBtn.click(function() {
                togglePlay();
            });

            function togglePlay() {
                if (audio.paused) {
                    audio.play();
                    playPauseBtn.html('<i class="fa-solid fa-pause"></i>').attr('title', 'Jeda');
                } else {
                    audio.pause();
                    playPauseBtn.html('<i class="fa-solid fa-play"></i>').attr('title', 'Putar');
                }
            }

            // Skip Back 15 seconds
            $('#skipBackBtn').click(function() {
                audio.currentTime = Math.max(0, audio.currentTime - 15);
            });

            // Skip Forward 15 seconds
            $('#skipForwardBtn').click(function() {
                audio.currentTime = Math.min(audio.duration || 0, audio.currentTime + 15);
            });

            // Speed Selector Toggle
            speedBtn.click(function(e) {
                e.stopPropagation();
                speedMenu.toggleClass('show');
            });

            $(document).click(function() {
                speedMenu.removeClass('show');
            });

            // Set playback speed
            $('.speed-item').click(function() {
                var speedVal = parseFloat($(this).attr('data-speed'));
                audio.playbackRate = speedVal;
                
                $('.speed-item').removeClass('active');
                $(this).addClass('active');
                
                $('#speedValueText').text(speedVal.toFixed(2) + 'x');
                $('#statusSpeedText').text(speedVal.toFixed(2) + 'x');
            });

            // Bookmark Toggle Interaction
            bookmarkBtn.click(function() {
                var icon = $(this).find('i');
                if (icon.hasClass('fa-regular')) {
                    icon.removeClass('fa-regular').addClass('fa-solid');
                    alert("Bookmark disimpan pada posisi " + formatTime(audio.currentTime) + "!");
                } else {
                    icon.removeClass('fa-solid').addClass('fa-regular');
                    alert("Bookmark dihapus.");
                }
            });

            // Update Progress Bar & Current Time Text
            var isUserDragging = false;
            audioProgress.on('input', function() {
                isUserDragging = true;
            });

            audioProgress.on('change', function() {
                if (audio.duration) {
                    audio.currentTime = (audioProgress.val() / 100) * audio.duration;
                }
                isUserDragging = false;
            });

            audio.addEventListener('timeupdate', function() {
                $('#currentTimeText').text(formatTime(audio.currentTime));
                if (!isUserDragging && audio.duration) {
                    var percentage = (audio.currentTime / audio.duration) * 100;
                    audioProgress.val(percentage);
                }
                updateActiveChapter(audio.currentTime, audio.duration);
            });

            // Virtual Chapters Generation
            var virtualChapters = [];
            function generateVirtualChapters(duration) {
                if (!duration) return;
                var $select = $('#tocSelect');
                $select.empty().append('<option value="">-- Daftar Isi (Bab) --</option>');
                
                var segment = duration / 4;
                virtualChapters = [
                    { name: "Bagian Pertama (Awal)", start: 0, end: segment },
                    { name: "Bagian Kedua", start: segment, end: segment * 2 },
                    { name: "Bagian Ketiga", start: segment * 2, end: segment * 3 },
                    { name: "Bagian Keempat", start: segment * 3, end: duration }
                ];

                virtualChapters.forEach(function(ch, idx) {
                    var option = $('<option></option>');
                    option.text(ch.name + ' (' + formatTime(ch.start) + ')');
                    option.val(ch.start);
                    $select.append(option);
                });

                $select.off('change').on('change', function() {
                    var val = $(this).val();
                    if (val !== "") {
                        audio.currentTime = parseFloat(val);
                        if (audio.paused) {
                            audio.play();
                            playPauseBtn.html('<i class="fa-solid fa-pause"></i>');
                        }
                    }
                });
            }

            // Sync Table of Contents and active chapter text with audio position
            function updateActiveChapter(currentTime, duration) {
                if (!duration || virtualChapters.length === 0) return;
                
                var activeCh = virtualChapters[0];
                for (var i = 0; i < virtualChapters.length; i++) {
                    if (currentTime >= virtualChapters[i].start && currentTime < virtualChapters[i].end) {
                        activeCh = virtualChapters[i];
                        break;
                    }
                }
                
                if (activeChapterText.text() !== activeCh.name) {
                    activeChapterText.text(activeCh.name);
                    
                    // Sync select option
                    var options = $('#tocSelect option');
                    options.each(function() {
                        if (parseFloat($(this).val()) === activeCh.start) {
                            $(this).prop('selected', true);
                        }
                    });
                }
            }
        });

        // Theme switching handler
        function setTheme(theme) {
            document.body.className = '';
            document.body.classList.add('theme-' + theme);
            
            // Set active swatch class
            document.querySelectorAll('.theme-swatch').forEach(btn => btn.classList.remove('active'));
            if (theme === 'light') document.querySelector('.swatch-light').classList.add('active');
            if (theme === 'sepia') document.querySelector('.swatch-sepia').classList.add('active');
            if (theme === 'dark') document.querySelector('.swatch-dark').classList.add('active');
        }
    </script>
</body>
</html>
