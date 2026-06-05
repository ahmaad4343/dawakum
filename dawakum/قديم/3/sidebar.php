<?php
// sidebar.php — Shared sidebar for all inner pages
// Requires: session started, $user array set, $activePage string set
// The requireLogin() call in each page sets $_SESSION['user'] automatically.

if (!isset($activePage)) {
    $activePage = '';
}

if (!isset($user) || empty($user)) {
    $user = [
        'id'    => 0,
        'name'  => 'Guest',
        'email' => '',
        'role'  => 'user',
    ];
}

$uiLang = isset($user['language']) && in_array($user['language'], ['ar', 'en'], true)
    ? $user['language']
    : 'en';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><i class="fa-solid fa-pills"></i></div>
        <div class="brand">Dawa<span>kum</span></div>
        <button id="sidebarClose" class="sidebar-close-btn" type="button"
                onclick="document.getElementById('sidebar').classList.remove('open')">✕</button>
    </div>

    <div class="lang-toggle" role="group" aria-label="Language">
        <button type="button" class="lang-toggle-btn<?= $uiLang === 'en' ? ' active' : '' ?>" data-lang="en">EN</button>
        <button type="button" class="lang-toggle-btn<?= $uiLang === 'ar' ? ' active' : '' ?>" data-lang="ar">عربي</button>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label" data-i18n="nav_main">Main Menu</div>
        <a href="home.php" class="nav-item <?= $activePage === 'home' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-house"></i> <span data-i18n="nav_home">Home</span>
        </a>
        <a href="dashboard.php" class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-chart-pie"></i> <span data-i18n="nav_dashboard">Dashboard</span>
        </a>

        <div class="nav-label" data-i18n="nav_health">Health</div>
        <a href="physical_health.php" class="nav-item <?= $activePage === 'physical' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-heart-pulse"></i> <span data-i18n="nav_physical">Physical Health</span>
        </a>
        <a href="mental_health.php" class="nav-item <?= $activePage === 'mental' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-brain"></i> <span data-i18n="nav_mental">Mental Health</span>
        </a>

        <div class="nav-label" data-i18n="nav_tools">Tools</div>
        <a href="encyclopedia.php" class="nav-item <?= $activePage === 'encyclopedia' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-book-medical"></i> <span data-i18n="nav_encyclopedia">Drug Encyclopedia</span>
        </a>
        <a href="ai_assistant.php" class="nav-item <?= $activePage === 'ai' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-robot"></i> <span data-i18n="nav_ai">AI Assistant</span>
            <span class="nav-badge ai-badge" data-i18n="ai_badge">AI</span>
        </a>
        <a href="pharmacies_map.php" class="nav-item <?= $activePage === 'map' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-map-location-dot"></i> <span data-i18n="nav_map">Pharmacies Map</span>
        </a>

        <div class="nav-label" data-i18n="nav_account">Account</div>
        <a href="favorite_pharmacies.php" class="nav-item <?= $activePage === 'favorites' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-star"></i> <span data-i18n="nav_favorites">Favourite Pharmacies</span>
        </a>
        <a href="settings.php" class="nav-item <?= $activePage === 'settings' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-gear"></i> <span data-i18n="nav_settings">Settings</span>
        </a>

        <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
        <a href="admin.php" class="nav-item <?= $activePage === 'admin' ? 'active' : '' ?>" data-link>
            <i class="fa-solid fa-shield-halved"></i> <span data-i18n="nav_admin">Admin Panel</span>
            <span class="nav-badge admin-nav-badge" data-i18n="admin_badge">Admin</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-user">
        <div class="sidebar-user-top">
            <div class="user-avatar"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
            <div class="user-info">
                <div class="name"><?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                <div class="email"><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>
        <a href="logout.php" class="logout-btn" data-i18n-title="logout_title" data-i18n-aria="logout_label" title="Log out" aria-label="Log out">
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
            <span data-i18n="logout_label">Log out</span>
        </a>
    </div>
</aside>

<div id="sidebarOverlay" class="sidebar-overlay"
     onclick="document.getElementById('sidebar').classList.remove('open');this.classList.remove('show')"></div>

<button id="mobileMenuBtn" type="button" class="mobile-menu-btn" onclick="
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.add('show');
">
    <i class="fa-solid fa-bars"></i>
</button>

<script src="assets/i18n.js"></script>
<script src="assets/ui.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.DawakumI18n) {
        DawakumI18n.init(<?= json_encode($uiLang) ?>, 'api/settings.php');
    }
});
</script>
