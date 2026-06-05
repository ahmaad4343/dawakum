<?php
// auth/login.php — POST /auth/login.php
// Accepts JSON body: { email, password }
// Returns JSON: { success, message, redirect }

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

// ── Method guard ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed.', 405);
}

// ── If already logged in, just redirect ──────────────────────
bootSession();
if (isLoggedIn()) {
    jsonSuccess(['redirect' => APP_URL . '/home.php'], 'Already authenticated.');
}

// ── Parse and validate input ─────────────────────────────────
$body = getJsonBody();

$email    = sanitizeEmail($body['email']    ?? '');
$password = trim($body['password'] ?? '');

if (!$email)              jsonError('A valid email address is required.');
if (strlen($password) < 1) jsonError('Password is required.');

// ── Rate limiting (simple in-session counter) ─────────────────
// For production, use Redis/Memcached or a DB-based token bucket.
bootSession();
$attempts = $_SESSION['login_attempts'] ?? 0;
$lockout  = $_SESSION['login_lockout']  ?? 0;

if ($lockout > time()) {
    $wait = ceil(($lockout - time()) / 60);
    jsonError("Too many failed attempts. Please wait {$wait} minute(s).", 429);
}

// ── Fetch user from DB ────────────────────────────────────────
try {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, password_hash, role, avatar_url, is_active
         FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[login] ' . $e->getMessage());
    jsonError('Could not connect. Please check the database is running and try again.', 503);
}

// ── Verify credentials ────────────────────────────────────────
if (!$user || !verifyPassword($password, $user['password_hash'])) {
    $_SESSION['login_attempts'] = $attempts + 1;
    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['login_lockout']  = time() + 600; // 10-minute lockout
        $_SESSION['login_attempts'] = 0;
        jsonError('Too many failed attempts. Your account is locked for 10 minutes.', 429);
    }
    jsonError('Invalid email or password. Please try again.');
}

if (!$user['is_active']) {
    jsonError('Your account has been deactivated. Please contact support.', 403);
}

// ── Success — set session ─────────────────────────────────────
unset($_SESSION['login_attempts'], $_SESSION['login_lockout']);
loginUser($user);

try {
    $langStmt = $pdo->prepare('SELECT language FROM user_settings WHERE user_id = ? LIMIT 1');
    $langStmt->execute([$user['id']]);
    $lg = $langStmt->fetchColumn();
    $_SESSION['user']['language'] = in_array($lg, ['ar', 'en'], true) ? $lg : 'en';
} catch (PDOException $e) {
    $_SESSION['user']['language'] = 'en';
}

try {
    // Update last_login timestamp
    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')
        ->execute([$user['id']]);
} catch (PDOException $e) {
    error_log('[login last_login] ' . $e->getMessage());
}

$redirect = ($user['role'] === 'admin')
    ? APP_URL . '/admin.php'
    : APP_URL . '/home.php';

jsonSuccess(['redirect' => $redirect], 'Login successful. Welcome back!');
