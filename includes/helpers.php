<?php
// includes/helpers.php — Shared utility functions

// ── Output helpers ────────────────────────────────────────────

function jsonSuccess(array $data = [], string $message = 'OK', int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'message' => $message] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(string $message, int $code = 400, array $extra = []): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Input sanitisation ───────────────────────────────────────

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * @return string|null Valid lowercased email, or null if invalid.
 */
function sanitizeEmail(string $email): ?string {
    $clean = strtolower(trim($email));
    return filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : null;
}

function sanitizeInt($value): ?int {
    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    return $filtered !== false ? (int) $filtered : null;
}

function sanitizeFloat($value): ?float {
    $filtered = filter_var($value, FILTER_VALIDATE_FLOAT);
    return $filtered !== false ? (float) $filtered : null;
}

// ── Validation ───────────────────────────────────────────────

function validatePassword(string $password): ?string {
    if (strlen($password) < 8)         return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password)) return 'Password must contain at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $password)) return 'Password must contain at least one number.';
    return null; // valid
}

// ── Password helpers ─────────────────────────────────────────

function hashPassword(string $plain): string {
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

function verifyPassword(string $plain, string $hash): bool {
    return password_verify($plain, $hash);
}

// ── JSON body parser ─────────────────────────────────────────

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

// ── Pagination ───────────────────────────────────────────────

function paginate(int $total, int $page, int $perPage = ITEMS_PER_PAGE): array {
    $page      = max(1, $page);
    $lastPage  = (int)ceil($total / $perPage);
    $offset    = ($page - 1) * $perPage;
    return [
        'total'     => $total,
        'per_page'  => $perPage,
        'page'      => $page,
        'last_page' => $lastPage,
        'offset'    => $offset,
        'has_next'  => $page < $lastPage,
        'has_prev'  => $page > 1,
    ];
}

// ── Token generator ──────────────────────────────────────────

function generateToken(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

// ── IP address ───────────────────────────────────────────────

function clientIp(): string {
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

// ── Date formatting ──────────────────────────────────────────

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'الآن';
    if ($diff < 3600)    return 'منذ ' . floor($diff / 60) . ' دقيقة';
    if ($diff < 86400)   return 'منذ ' . floor($diff / 3600) . ' ساعة';
    if ($diff < 604800)  return 'منذ ' . floor($diff / 86400) . ' يوم';
    if ($diff < 2592000) return 'منذ ' . floor($diff / 604800) . ' أسبوع';
    return date('Y/m/d', strtotime($datetime));
}

// ── XSS-safe output ──────────────────────────────────────────

function e($val): string {
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Web path prefix for static assets (works under /dawakum subfolders). */
function web_base_path(): string {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '';
    }
    return rtrim($dir, '/');
}

function asset_url(string $file): string {
    $base = web_base_path();
    $file = ltrim(str_replace('\\', '/', $file), '/');
    return ($base === '' ? '' : $base) . '/' . $file;
}

// ── Admin log writer ─────────────────────────────────────────

function logAdminAction(int $adminId, string $action, string $targetType = '', ?int $targetId = null, string $details = ''): void {
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare(
            'INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$adminId, $action, $targetType, $targetId, $details, clientIp()]);
    } catch (PDOException $e) { /* Non-fatal */ }
}

// ── Require JSON request ─────────────────────────────────────

function requireJsonPost(): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonError('Method not allowed.', 405);
    }
    $body = getJsonBody();
    if (empty($body)) jsonError('Invalid JSON body.', 400);
    return $body;
}
