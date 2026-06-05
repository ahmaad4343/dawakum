<?php
// includes/auth.php — Session bootstrap, guards, and CSRF helpers

require_once __DIR__ . '/../config/constants.php';

// ── Configure session before starting ──────────────────────────
function bootSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => (APP_ENV === 'production'),   // HTTPS only in prod
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Rotate session ID every 30 minutes to prevent fixation
    if (!isset($_SESSION['_last_regen']) ||
        time() - $_SESSION['_last_regen'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['_last_regen'] = time();
    }
}

// ── Require authenticated user (redirect to login if not) ──────
function requireLogin(): array {
    bootSession();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/index.php?msg=login_required');
        exit;
    }
    // Return the session user array for convenience
    return $_SESSION['user'] ?? [];
}

// ── Require admin role ─────────────────────────────────────────
function requireAdmin(): array {
    $user = requireLogin();
    if (($user['role'] ?? '') !== 'admin') {
        header('Location: ' . APP_URL . '/home.php?msg=access_denied');
        exit;
    }
    return $user;
}

// ── Check if logged in (non-redirecting) ──────────────────────
function isLoggedIn(): bool {
    bootSession();
    return !empty($_SESSION['user_id']);
}

// ── Set session after successful login ────────────────────────
function loginUser(array $userData): void {
    bootSession();
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int)$userData['id'];
    $_SESSION['user']       = [
        'id'        => (int)$userData['id'],
        'name'      => $userData['full_name'],
        'email'     => $userData['email'],
        'role'      => $userData['role'],
        'avatar'    => $userData['avatar_url'] ?? null,
        'language'  => $userData['language'] ?? ($_SESSION['user']['language'] ?? 'en'),
    ];
    $_SESSION['_last_regen'] = time();
}

// ── Destroy session (logout) ──────────────────────────────────
function logoutUser(): void {
    bootSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ── CSRF token generation & validation ───────────────────────
function csrfToken(): string {
    bootSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LEN));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    bootSession();
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ── Helper: current logged-in user array ─────────────────────
function currentUser(): array {
    bootSession();
    return $_SESSION['user'] ?? [];
}

function currentUserId(): ?int {
    bootSession();
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}
