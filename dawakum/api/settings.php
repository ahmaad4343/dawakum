<?php
// api/settings.php
// GET  /api/settings.php      — fetch current user profile + settings
// POST /api/settings.php      — update profile and/or settings
// PUT  /api/settings.php      — change password

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
bootSession();
if (!isLoggedIn()) jsonError('Unauthorised.', 401);

$userId = currentUserId();
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ─── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $u = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.phone_number, u.age, u.gender,
                u.avatar_url, u.created_at,
                s.language,
                s.notifications_email, s.notifications_push,
                s.ai_save_history, s.dark_mode, s.units_system, s.privacy_public
         FROM users u
         LEFT JOIN user_settings s ON s.user_id = u.id
         WHERE u.id = ?'
    );
    $u->execute([$userId]);
    $profile = $u->fetch();
    if (!$profile) jsonError('User not found.', 404);

    // Don't expose hash
    unset($profile['password_hash']);

    jsonSuccess(['profile' => $profile]);
}

// ─── POST — update profile + settings ────────────────────────
if ($method === 'POST') {
    $body = getJsonBody();

    // Profile fields
    $profileUpdates = [];
    $profileParams  = [];
    $allowed = ['full_name', 'phone_number', 'age', 'gender', 'avatar_url'];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $val = is_string($body[$field]) ? sanitize($body[$field]) : $body[$field];
            $profileUpdates[] = "{$field} = ?";
            $profileParams[]  = $val !== '' ? $val : null;
        }
    }

    if ($profileUpdates) {
        $profileParams[] = $userId;
        $pdo->prepare('UPDATE users SET ' . implode(', ', $profileUpdates) . ' WHERE id = ?')
            ->execute($profileParams);
    }

    // Settings fields — partial updates only (never INSERT nulls that wipe other columns)
    $settingsUpdates = [];
    $settingsParams  = [];
    $allowedSettings = [
        'language',
        'ai_save_history', 'dark_mode', 'units_system', 'privacy_public',
    ];

    foreach ($allowedSettings as $field) {
        if (array_key_exists($field, $body)) {
            $settingsUpdates[] = "{$field} = ?";
            $settingsParams[]  = $body[$field];
        }
    }

    if ($settingsUpdates) {
        $exists = $pdo->prepare('SELECT 1 FROM user_settings WHERE user_id = ? LIMIT 1');
        $exists->execute([$userId]);
        if (!$exists->fetch()) {
            $pdo->prepare('INSERT INTO user_settings (user_id) VALUES (?)')->execute([$userId]);
        }
        $settingsParams[] = $userId;
        $pdo->prepare(
            'UPDATE user_settings SET ' . implode(', ', $settingsUpdates) . ' WHERE user_id = ?'
        )->execute($settingsParams);
        if (isset($body['language']) && in_array($body['language'], ['ar', 'en'], true)) {
            $_SESSION['user']['language'] = $body['language'];
        }
    }

    // Refresh session name
    if (isset($body['full_name'])) {
        $_SESSION['user']['name'] = sanitize($body['full_name']);
    }

    jsonSuccess([], 'Settings saved successfully.');
}

// ─── PUT — change password ────────────────────────────────────
if ($method === 'PUT') {
    $body       = getJsonBody();
    $current    = $body['current_password'] ?? '';
    $newPass    = $body['new_password']     ?? '';
    $confirm    = $body['confirm_password'] ?? '';

    if (!$current || !$newPass || !$confirm) {
        jsonError('All password fields are required.');
    }

    if ($newPass !== $confirm) {
        jsonError('New passwords do not match.');
    }

    $err = validatePassword($newPass);
    if ($err) jsonError($err);

    // Verify current password
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!verifyPassword($current, $row['password_hash'])) {
        jsonError('Current password is incorrect.');
    }

    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([hashPassword($newPass), $userId]);

    jsonSuccess([], 'Password changed successfully.');
}
