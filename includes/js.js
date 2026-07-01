// Guest Book Tab Session Control
(function() {
    var path = window.location.pathname;
    // Only apply to visitor pages
    if (path.indexOf('/visitor/') !== -1) {
        var isTamuPage = path.indexOf('/tamu.php') !== -1;
        var isGetMember = path.indexOf('/get_member.php') !== -1;
        var isLogout = path.indexOf('/logout.php') !== -1;
        
        if (!isTamuPage && !isGetMember && !isLogout) {
            if (!sessionStorage.getItem('tamu_session_active')) {
                window.location.href = 'logout.php';
            }
        } else if (isTamuPage) {
            if (sessionStorage.getItem('tamu_session_active') === 'true') {
                window.location.href = 'index.php';
            }
        }
    }
})();

$(document).ready(function () {
    // Highlighting active nav and sidebar menu items
    var currentUrl = window.location.href;
    $(".navmenu, .nav-links a").each(function () {
        var href = $(this).attr("href");
        if (href && currentUrl.indexOf(href) !== -1 && href !== "#" && href !== "../visitor/index.php") {
            $(this).addClass("active");
        }
    });

    // Make table rows clickable safely
    $(document).on('click', '.clickable-row', function (e) {
        // Only trigger if click is not on a link or button inside the row
        if (!$(e.target).closest("a, button, select, input, .action-link").length) {
            var targetUrl = $(this).find(".row-link").attr("href");
            if (targetUrl) {
                window.location = targetUrl;
            }
        }
    });

    // Handle view toggle for catalog (Grid vs Table)
    if ($('#view-grid-btn').length && $('#view-table-btn').length) {
        // Set default view or read from localStorage
        var activeView = localStorage.getItem('catalogView') || 'grid';
        setView(activeView);

        $('#view-grid-btn').click(function () {
            setView('grid');
        });

        $('#view-table-btn').click(function () {
            setView('table');
        });
    }

    function setView(view) {
        localStorage.setItem('catalogView', view);
        $('.view-toggle-btn').removeClass('active');

        if (view === 'grid') {
            $('#view-grid-btn').addClass('active');
            $('#catalog-table-wrapper').hide();
            $('#catalog-grid-wrapper').show();
        } else {
            $('#view-table-btn').addClass('active');
            $('#catalog-grid-wrapper').hide();
            $('#catalog-table-wrapper').show();
        }
    }

    // Clear guest book session storage on logout click
    $(document).on('click', 'a[href="logout.php"]', function() {
        sessionStorage.removeItem('tamu_session_active');
    });

    // Initialize Dark Mode state on page load
    if (localStorage.getItem('darkMode') === 'true') {
        $('body').addClass('dark-mode');
        if ($('#mode-toggle').length) {
            $('#mode-toggle').prop('checked', true);
        }
    }

    // Toggle Dark Mode
    $(document).on('change', '#mode-toggle', function() {
        if ($(this).is(':checked')) {
            $('body').addClass('dark-mode');
            localStorage.setItem('darkMode', 'true');
        } else {
            $('body').removeClass('dark-mode');
            localStorage.setItem('darkMode', 'false');
        }
    });
});
