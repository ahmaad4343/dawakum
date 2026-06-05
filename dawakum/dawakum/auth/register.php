<?php
// auth/register.php — POST /auth/register.php
// Accepts JSON: { full_name, email, phone_number, age, gender, password }

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed.', 405);
}

$body = getJsonBody();

// ── Validate inputs ───────────────────────────────────────────
$fullName = sanitize($body['full_name'] ?? '');
$email    = sanitizeEmail($body['email'] ?? '');
$phone    = sanitize($body['phone_number'] ?? '');
$age      = sanitizeInt($body['age'] ?? null);
$rawGender = strtolower(trim((string) ($body['gender'] ?? '')));
$gender    = in_array($rawGender, ['male', 'female', 'other'], true) ? $rawGender : null;
$password = $body['password'] ?? '';

$errors = [];
if (strlen($fullName) < 2)   $errors[] = 'Full name must be at least 2 characters.';
if (!$email)                  $errors[] = 'A valid email address is required.';
if ($age !== null && ($age < 1 || $age > 120)) $errors[] = 'Age must be between 1 and 120.';

$pwErr = validatePassword($password);
if ($pwErr) $errors[] = $pwErr;

if (!empty($errors)) {
    jsonError(implode(' ', $errors));
}

try {
    $pdo = getDB();

    // ── Check if email already exists ────────────────────────────
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonError('This email is already registered. Please sign in or use a different email.');
    }

    // ── Insert user ───────────────────────────────────────────────
    $hash = hashPassword($password);
    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone_number, age, gender, password_hash, role)
         VALUES (?, ?, ?, ?, ?, ?, "user")'
    );
    $stmt->execute([$fullName, $email, $phone ?: null, $age, $gender, $hash]);
    $newUserId = (int) $pdo->lastInsertId();

    // ── Create default settings row ───────────────────────────────
    $pdo->prepare('INSERT INTO user_settings (user_id) VALUES (?)')
        ->execute([$newUserId]);

    jsonSuccess(['user_id' => $newUserId], 'Account created successfully! Please sign in.', 201);
} catch (PDOException $e) {
    error_log('[register] ' . $e->getMessage());
    jsonError('Could not create account. Please check the database is running and try again.', 500);
}
