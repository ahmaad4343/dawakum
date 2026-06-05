/**
 * Dawakum shared UI — page transitions, nav links, sidebar (fixed; no drift).
 */
(function () {
    'use strict';

    function goTo(url) {
        var el = document.getElementById('pageTransition');
        if (el) {
            el.classList.add('active');
            setTimeout(function () {
                location.href = url;
            }, 320);
        } else {
            location.href = url;
        }
    }

    function bindDataLinks() {
        document.querySelectorAll('[data-link]').forEach(function (link) {
            if (link.dataset.dwBound) return;
            link.dataset.dwBound = '1';
            link.addEventListener('click', function (e) {
                var href = this.getAttribute('href');
                if (href && href !== '#' && !href.startsWith('javascript')) {
                    e.preventDefault();
                    goTo(href);
                }
            });
        });
    }

    function initSidebar() {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (!sidebar) return;

        document.querySelectorAll('.sidebar-nav a').forEach(function (a) {
            a.addEventListener('click', function () {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('open');
                    if (overlay) overlay.classList.remove('show');
                }
            });
        });
    }

    window.DawakumUI = { goTo: goTo, bindDataLinks: bindDataLinks };

    document.addEventListener('DOMContentLoaded', function () {
        bindDataLinks();
        initSidebar();
    });
})();
