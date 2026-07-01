<?php
session_start();
if (!isset($_SESSION['has_filled_tamu']) || $_SESSION['has_filled_tamu'] !== true) {
    header("Location: tamu.php");
    exit;
}
require '../config/database.php';
require_once '../config/library_config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: catalog.php");
    exit;
}

// Fetch book details
$book = $conn->query("SELECT * FROM books WHERE id = $id AND media_type = 'ebook' LIMIT 1")->fetch_assoc();
if (!$book) {
    header("Location: catalog.php");
    exit;
}

$preview = isset($_GET['preview']) && (int)$_GET['preview'] === 1;

// Check authorization
$authorized = false;
if ($preview) {
    $authorized = true;
} elseif (isset($_SESSION['admin_id'])) {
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
    <title>Membaca: <?= htmlspecialchars($book['judul']) ?></title>
    
    <!-- CSS Style reset and layout -->
    <link rel="stylesheet" href="../includes/styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- EPUB.js CDN dependencies -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/epubjs@0.3.93/dist/epub.min.js"></script>

    <style>
        :root {
            --reader-bg: #fdf6f7;
            --reader-text: #4e3a43;
            --control-bg: rgba(255, 255, 255, 0.95);
            --control-border: #ebd5da;
            --color-accent: #b0455c;
            --color-primary: #66254b;
            --color-text-dark: #2c0f1e;
        }

        body.theme-dark {
            --reader-bg: #1a0f16;
            --reader-text: #cbd5e1;
            --control-bg: rgba(44, 15, 30, 0.95);
            --control-border: #4a1d33;
            --color-accent: #ef7a92;
            --color-primary: #b0455c;
            --color-text-dark: #f8fafc;
        }

        body.theme-sepia {
            --reader-bg: #f4edd8;
            --reader-text: #5c4738;
            --control-bg: rgba(244, 237, 216, 0.95);
            --control-border: #e4d8ba;
            --color-accent: #b0455c;
            --color-primary: #66254b;
            --color-text-dark: #3d2f25;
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

        /* Interactive controls styling */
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

        /* Reading Area Layout */
        .reader-viewport {
            flex: 1;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 3.5rem;
            min-height: 0;
        }

        #viewer {
            flex: 1;
            width: 100%;
            max-width: 100%;
            background-color: transparent;
            border: none;
            box-shadow: none;
            border-radius: 0;
            overflow: hidden;
            padding: 0 1rem;
            box-sizing: border-box;
        }

        /* Floating Nav Buttons */
        .nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background-color: var(--control-bg);
            border: 1px solid var(--control-border);
            color: var(--reader-text);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-md);
            transition: var(--transition-fast);
            z-index: 10;
            font-size: 1.1rem;
        }

        .nav-arrow:hover {
            background-color: var(--color-accent);
            border-color: var(--color-accent);
            color: #ffffff;
            transform: translateY(-50%) scale(1.08);
        }

        .nav-prev { left: 1rem; }
        .nav-next { right: 1rem; }

        /* Bottom Labeled Nav Buttons */
        .reader-nav-bar {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            align-items: center;
            margin-top: 1.25rem;
            width: 100%;
            max-width: 800px;
            box-sizing: border-box;
            z-index: 10;
        }

        .vu-btn-nav {
            background-color: var(--color-primary);
            color: #ffffff;
            border: 1px solid transparent;
            border-radius: var(--radius-sm);
            padding: 0.65rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-fast);
        }

        .vu-btn-nav:hover {
            background-color: var(--color-accent);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .vu-btn-nav:active {
            transform: translateY(0);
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

        /* Bottom Status bar */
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
            .reader-viewport {
                padding: 0.5rem 0.5rem;
            }
            .nav-arrow {
                width: 38px;
                height: 38px;
                font-size: 0.95rem;
            }
            .nav-prev { left: 0.25rem; }
            .nav-next { right: 0.25rem; }
            .toc-select {
                max-width: 110px;
            }
            .reader-controls {
                padding: 0.5rem 0.75rem;
            }
        }

        /* Timeline and Ruler Ticks styling */
        .timeline-container {
            position: relative;
            width: 100%;
            height: 48px;
            background-color: var(--reader-bg);
            border: 1px solid var(--control-border);
            border-radius: var(--radius-sm);
            overflow: hidden;
            display: flex;
            align-items: center;
            margin-top: 1.25rem;
            box-sizing: border-box;
            max-width: 800px;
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
            margin-top: 0.4rem;
            font-weight: 700;
            color: var(--color-text-light);
            max-width: 800px;
        }
    </style>
</head>
<body class="theme-light">
    <script>
        var savedTheme = localStorage.getItem('epub_theme') || 'light';
        document.body.className = 'theme-' + savedTheme;
    </script>

    <!-- Loader -->
    <div id="loader" class="reader-loader">
        <div class="loader-spinner"></div>
        <div style="font-weight: bold; font-size: 1.1rem; color: var(--color-accent);">Memuat Halaman Buku...</div>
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
            <select id="tocSelect" class="toc-select">
                <option value="">-- Daftar Isi --</option>
            </select>

            <button id="fontSizeDown" class="tool-btn" style="padding: 0 0.5rem; width: 34px;"><i class="fa-solid fa-font"></i>-</button>
            <button id="fontSizeUp" class="tool-btn" style="padding: 0 0.5rem; width: 34px;"><i class="fa-solid fa-font"></i>+</button>

            <!-- Bookmark Button -->
            <button id="bookmarkBtn" class="tool-btn" title="Simpan Bookmark">
                <i class="fa-regular fa-bookmark"></i>
            </button>

            <div class="theme-swatches">
                <button class="theme-swatch swatch-light active" onclick="setTheme('light')"><i class="fa-solid fa-sun"></i></button>
                <button class="theme-swatch swatch-sepia" onclick="setTheme('sepia')"><i class="fa-solid fa-leaf"></i></button>
                <button class="theme-swatch swatch-dark" onclick="setTheme('dark')"><i class="fa-solid fa-moon"></i></button>
            </div>
        </div>
    </div>

    <!-- Main Viewport -->
    <div class="reader-viewport">
        <button id="prev" class="nav-arrow nav-prev"><i class="fa-solid fa-chevron-left"></i></button>
        <div id="viewer"></div>
        <button id="next" class="nav-arrow nav-next"><i class="fa-solid fa-chevron-right"></i></button>
        
        <!-- Ruler Timeline Slider -->
        <div class="timeline-container">
            <div class="ruler-ticks" id="rulerTicks"></div>
            <input type="range" id="ebookProgress" min="0" max="100" value="0" step="0.1" class="ruler-slider">
        </div>

        <div class="time-labels">
            <span id="currentTimeText">Halaman -</span>
            <span id="durationText">Progress: 0%</span>
        </div>

        
        <!-- Preview Block Overlay -->
        <div id="previewBlock" style="display: none; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(44, 15, 30, 0.97); z-index: 150; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 2rem; color: #fdf6f7; border-radius: var(--radius-md); box-sizing: border-box;">
            <i class="fa-solid fa-lock" style="font-size: 3.5rem; color: #cfa860; margin-bottom: 1.5rem; filter: drop-shadow(0 0 8px rgba(207, 168, 96, 0.4));"></i>
            <h2 style="color: #ffffff; border: none; margin: 0 0 1rem 0; font-family: var(--font-serif); font-size: 1.85rem; font-weight: 800;">Batas Pratinjau Tercapai</h2>
            <p style="font-size: 0.95rem; color: #e2cbd5; max-width: 480px; margin-bottom: 2rem; line-height: 1.6;">
                Anda telah mencapai batas pratinjau gratis (5 halaman) untuk eBook ini. Silakan masuk dan pinjam eBook ini untuk membaca selengkapnya.
            </p>
            <a href="catalog.php?id=<?= $id ?>" class="vu-btn-gold" style="text-decoration: none; padding: 0.85rem 2rem; font-size: 1rem; font-weight: bold; border-radius: var(--radius-sm); border: none; display: inline-flex; align-items: center; gap: 0.5rem; background-color: #cfa860; color: #2c0f1e; transition: all var(--transition-fast);">
                <i class="fa-solid fa-plus-circle"></i> Pinjam E-Book Lengkap
            </a>
        </div>
    </div>

    <!-- Bottom Status -->
    <div class="reader-status">
        <div>Membaca Digital: <strong><?= htmlspecialchars(LIBRARY_NAME) ?> Reader</strong></div>
        <div id="progress-info"><i class="fa-solid fa-location-crosshairs"></i> Posisi: <span id="progress-text">Memuat lokasi...</span></div>
    </div>

    <script>
        var bookId = <?= $id ?>;
        var currentTheme = localStorage.getItem('epub_theme') || 'light';
        var currentFontSize = 100; // in percent
        var isPreview = <?= $preview ? 'true' : 'false' ?>;

        // Initialize EPUB book
        var book = ePub("load_epub.php/book.epub?id=" + bookId + (isPreview ? "&preview=1" : ""));
        
        var rendition = book.renderTo("viewer", {
            flow: "paginated",
            width: "100%",
            height: "100%",
            spread: "auto",
            allowScriptedContent: false
        });

        // Set default styles inside iframe
        rendition.themes.register("light", {
            "body": { "background": "#fdf6f7", "color": "#4e3a43", "font-family": "'Plus Jakarta Sans', system-ui, sans-serif", "font-size": "16px", "line-height": "1.75", "padding": "2rem" },
            "p": { "font-size": "1em", "line-height": "1.75", "margin-bottom": "1.25em" }
        });
        rendition.themes.register("sepia", {
            "body": { "background": "#f4edd8", "color": "#5c4738", "font-family": "'Plus Jakarta Sans', system-ui, sans-serif", "font-size": "16px", "line-height": "1.75", "padding": "2rem" },
            "p": { "font-size": "1em", "line-height": "1.75", "margin-bottom": "1.25em" }
        });
        rendition.themes.register("dark", {
            "body": { "background": "#1a0f16", "color": "#cbd5e1", "font-family": "'Plus Jakarta Sans', system-ui, sans-serif", "font-size": "16px", "line-height": "1.75", "padding": "2rem" },
            "p": { "font-size": "1em", "line-height": "1.75", "margin-bottom": "1.25em" }
        });

        var visitedCfis = [];
        var allowTracking = false;
        var isUserDragging = false;

        function forceAllowTracking() {
            allowTracking = true;
        }

        function registerPageView(cfi) {
            if (!cfi) return;
            if (!visitedCfis.includes(cfi)) {
                visitedCfis.push(cfi);
                console.log("Visited unique pages:", visitedCfis.length, cfi);
            }
            if (visitedCfis.length > 5) {
                // Block viewport
                document.getElementById("previewBlock").style.display = "flex";
                // Disable next/prev
                document.getElementById("prev").style.display = "none";
                document.getElementById("next").style.display = "none";

            }
        }

        function applyThemeToIframe() {
            var iframe = document.querySelector('#viewer iframe');
            if (iframe) {
                try {
                    var iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                    if (iframeDoc && iframeDoc.body) {
                        var computedStyle = window.getComputedStyle(document.body);
                        var bg = computedStyle.getPropertyValue('--reader-bg').trim();
                        var text = computedStyle.getPropertyValue('--reader-text').trim();
                        
                        iframeDoc.body.style.setProperty('background-color', bg, 'important');
                        iframeDoc.body.style.setProperty('color', text, 'important');
                        iframeDoc.body.style.setProperty('font-family', "'Plus Jakarta Sans', system-ui, sans-serif", 'important');
                        iframeDoc.body.style.setProperty('line-height', '1.75', 'important');
                        
                        iframeDoc.documentElement.style.setProperty('background-color', bg, 'important');
                    }
                } catch (e) {
                    console.error("Failed to apply theme to iframe:", e);
                }
            }
        }

        // Check if bookmark exists to prompt resume
        var savedCfi = localStorage.getItem('epub_bookmark_' + bookId);
        var initialLocation = undefined;
        if (savedCfi) {
            if (confirm("Ingin melanjutkan membaca dari bookmark terakhir Anda?")) {
                initialLocation = savedCfi;
            }
        }

        // Display the book
        rendition.display(initialLocation).then(function() {
            // Hide loader once the first section is rendered
            document.getElementById("loader").style.opacity = 0;
            setTimeout(function() {
                document.getElementById("loader").style.display = "none";
            }, 300);
            
            // Set initial theme
            setTheme(currentTheme);
            try {
                rendition.spread("none");
            } catch (e) {
                console.error("Spread config error:", e);
            }

            // Allow tracking after the book has finished initial load
            setTimeout(function() {
                allowTracking = true;
                if (rendition.location && rendition.location.start) {
                    registerPageView(rendition.location.start.cfi);
                }
            }, 1000);
            
            setTimeout(applyThemeToIframe, 100);
            setTimeout(applyThemeToIframe, 500);
        });

        // Theme setter function
        function setTheme(theme) {
            document.body.className = '';
            document.body.classList.add('theme-' + theme);
            currentTheme = theme;
            localStorage.setItem('epub_theme', theme);
            
            // Apply theme in iframe
            rendition.themes.select(theme);
            applyThemeToIframe();
            
            // Set active swatch class
            document.querySelectorAll('.theme-swatch').forEach(btn => btn.classList.remove('active'));
            if (theme === 'light') document.querySelector('.swatch-light').classList.add('active');
            if (theme === 'sepia') document.querySelector('.swatch-sepia').classList.add('active');
            if (theme === 'dark') document.querySelector('.swatch-dark').classList.add('active');
        }

        // Font size handlers
        document.getElementById("fontSizeUp").addEventListener("click", function() {
            if (currentFontSize < 200) {
                currentFontSize += 10;
                rendition.themes.fontSize(currentFontSize + "%");
            }
        });

        document.getElementById("fontSizeDown").addEventListener("click", function() {
            if (currentFontSize > 60) {
                currentFontSize -= 10;
                rendition.themes.fontSize(currentFontSize + "%");
            }
        });

        // Navigation actions
        document.getElementById("prev").addEventListener("click", function(e) {
            forceAllowTracking();
            rendition.prev();
            e.preventDefault();
        }, false);

        document.getElementById("next").addEventListener("click", function(e) {
            forceAllowTracking();
            rendition.next();
            e.preventDefault();
        }, false);

        // Keyboard arrows mapping
        document.addEventListener("keyup", function(e) {
            if (e.key === "ArrowLeft") {
                forceAllowTracking();
                rendition.prev();
            }
            if (e.key === "ArrowRight") {
                forceAllowTracking();
                rendition.next();
            }
        }, false);

        // Helper to resolve relative TOC paths against navigation path
        function resolveBookPath(href) {
            if (!href) return '';
            if (href.indexOf('://') !== -1 || href.startsWith('/')) {
                return href;
            }
            var navPath = (book.packaging && (book.packaging.navPath || book.packaging.ncxPath)) || '';
            var lastSlash = navPath.lastIndexOf('/');
            var folder = lastSlash !== -1 ? navPath.substring(0, lastSlash + 1) : '';
            return folder + href;
        }

        // Handle Table of Contents (TOC)
        book.loaded.navigation.then(function(toc) {
            var $select = document.getElementById("tocSelect");
            toc.forEach(function(chapter) {
                var option = document.createElement("option");
                option.textContent = chapter.label;
                option.value = chapter.href;
                $select.appendChild(option);
            });
            
            $select.onchange = function() {
                var url = $select.value;
                if (url) {
                    forceAllowTracking();
                    rendition.display(resolveBookPath(url));
                }
            };
        });

        // Generate Ruler Ticks dynamically
        var ticksContainer = document.getElementById('rulerTicks');
        if (ticksContainer) {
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
        }

        // Location progress tracking
        book.ready.then(function() {
            // Generate simple structural locations
            return book.locations.generate(1024);
        }).then(function(locations) {
            // Locations loaded
            updateProgress();
        });

        rendition.on("relocated", function(location) {
            updateProgress(location);
            applyThemeToIframe();
            
            if (isPreview && allowTracking) {
                if (location && location.start) {
                    registerPageView(location.start.cfi);
                }
            }
        });

        rendition.on("rendered", function(section, iframe) {
            applyThemeToIframe();
        });

        // Scrubbing timeline slider events
        var progressSlider = document.getElementById("ebookProgress");
        if (progressSlider) {
            progressSlider.addEventListener("input", function() {
                isUserDragging = true;
            });
            progressSlider.addEventListener("change", function() {
                var percentage = parseFloat(this.value) / 100;
                if (book.locations && book.locations.length() > 0) {
                    var cfi = book.locations.cfiFromPercentage(percentage);
                    if (cfi) {
                        forceAllowTracking();
                        rendition.display(cfi);
                    }
                }
                isUserDragging = false;
            });
        }

        // Bookmark action handler
        var bookmarkBtn = document.getElementById('bookmarkBtn');
        if (bookmarkBtn) {
            bookmarkBtn.addEventListener('click', function() {
                var currentLoc = rendition.location;
                if (!currentLoc || !currentLoc.start) return;
                var currentCfi = currentLoc.start.cfi;
                var savedCfi = localStorage.getItem('epub_bookmark_' + bookId);
                
                var pageVal = "";
                if (currentLoc.start.displayed && currentLoc.start.displayed.page) {
                    pageVal = "Halaman " + currentLoc.start.displayed.page;
                } else {
                    pageVal = "Halaman " + (currentLoc.start.index + 1);
                }
                
                if (book.locations && book.locations.length() > 0) {
                    var progress = book.locations.percentageFromCfi(currentCfi);
                    var percentage = Math.round(progress * 100);
                    pageVal += " (" + percentage + "%)";
                }

                var icon = bookmarkBtn.querySelector('i');
                if (icon.classList.contains('fa-regular')) {
                    // Save bookmark
                    localStorage.setItem('epub_bookmark_' + bookId, currentCfi);
                    icon.className = 'fa-solid fa-bookmark';
                    alert("Bookmark disimpan pada posisi " + pageVal + "!");
                } else {
                    // Delete bookmark
                    localStorage.removeItem('epub_bookmark_' + bookId);
                    icon.className = 'fa-regular fa-bookmark';
                    alert("Bookmark dihapus.");
                }
            });
        }

        function updateProgress(location) {
            if (!location) {
                location = rendition.location;
            }
            
            if (location && location.start) {
                var percentage = 0;
                var hasLocations = false;
                
                if (book.locations && book.locations.length() > 0) {
                    var progress = book.locations.percentageFromCfi(location.start.cfi);
                    percentage = Math.round(progress * 100);
                    var percentageFloat = progress * 100;
                    hasLocations = true;
                    
                    if (!isUserDragging) {
                        var progressSlider = document.getElementById("ebookProgress");
                        if (progressSlider) {
                            progressSlider.value = percentageFloat.toFixed(1);
                        }
                    }
                }
                
                var pageStr = "";
                if (location.start.displayed && location.start.displayed.page) {
                    pageStr = "Halaman " + location.start.displayed.page;
                } else {
                    pageStr = "Halaman " + (location.start.index + 1);
                }
                
                document.getElementById("progress-text").textContent = hasLocations ? percentage + "%" : pageStr;
                
                var currentTimeText = document.getElementById("currentTimeText");
                if (currentTimeText) {
                    currentTimeText.textContent = pageStr;
                }
                
                var durationText = document.getElementById("durationText");
                if (durationText) {
                    durationText.textContent = "Progress: " + (hasLocations ? percentage + "%" : "-");
                }

                // Check bookmark status
                var savedCfi = localStorage.getItem('epub_bookmark_' + bookId);
                var bookmarkBtn = document.getElementById('bookmarkBtn');
                if (bookmarkBtn) {
                    var icon = bookmarkBtn.querySelector('i');
                    if (savedCfi && location.start.cfi === savedCfi) {
                        icon.className = 'fa-solid fa-bookmark';
                    } else {
                        icon.className = 'fa-regular fa-bookmark';
                    }
                }
            }
        }
    </script>
</body>
</html>
