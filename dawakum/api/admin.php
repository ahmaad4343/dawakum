<?php
// api/admin.php — Admin-only REST API
// GET  /api/admin.php?resource=stats|users|pharmacies|ai_logs|site_settings
// POST /api/admin.php?resource=users                  — create user
// PUT  /api/admin.php?resource=users&id=N             — update user
// DELETE /api/admin.php?resource=users&id=N           — delete user
// PUT  /api/admin.php?resource=site_settings          — update site settings

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
bootSession();

// Admin guard
$admin = currentUser();
if (($admin['role'] ?? '') !== 'admin') jsonError('Forbidden. Admin access required.', 403);

$pdo      = getDB();
$method   = $_SERVER['REQUEST_METHOD'];
$resource = sanitize($_GET['resource'] ?? 'stats');
$id       = sanitizeInt($_GET['id']    ?? null);
$page     = max(1, (int)($_GET['page'] ?? 1));

// ═══════════════════════════════════════════════════════════════
// GET handlers
// ═══════════════════════════════════════════════════════════════
if ($method === 'GET') {

    // ─── Dashboard stats ─────────────────────────────────────
    if ($resource === 'stats') {
        $stats = [];

        $stats['total_users']     = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role="user"')->fetchColumn();
        $stats['total_pharmacies']= (int)$pdo->query('SELECT COUNT(*) FROM pharmacies WHERE is_active=1')->fetchColumn();
        $stats['total_ai_chats']  = (int)$pdo->query('SELECT COUNT(*) FROM ai_messages WHERE role="user"')->fetchColumn();
        $stats['total_articles']  = (int)$pdo->query('SELECT COUNT(*) FROM health_articles WHERE is_published=1')->fetchColumn();

        // New users in last 30 days
        $stats['new_users_30d']   = (int)$pdo->query(
            'SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 30 DAY AND role="user"'
        )->fetchColumn();

        // AI usage per day (last 7 days)
        $aiDaily = $pdo->query(
            'SELECT DATE(created_at) AS day, COUNT(*) AS messages
             FROM ai_messages WHERE created_at >= NOW() - INTERVAL 7 DAY AND role="user"
             GROUP BY day ORDER BY day ASC'
        )->fetchAll();
        $stats['ai_daily'] = $aiDaily;

        // Recent admin actions
        $stats['recent_logs'] = $pdo->query(
            'SELECT al.*, u.full_name AS admin_name
             FROM admin_logs al
             JOIN users u ON u.id = al.admin_id
             ORDER BY al.created_at DESC LIMIT 10'
        )->fetchAll();

        jsonSuccess(['stats' => $stats]);
    }

    // ─── Users list ──────────────────────────────────────────
    if ($resource === 'users') {
        $search = sanitize($_GET['search'] ?? '');
        $pInfo  = paginate(
            (int)$pdo->prepare(
                'SELECT COUNT(*) FROM users WHERE (? = "" OR full_name LIKE ? OR email LIKE ?)'
            )->execute(['', "%{$search}%", "%{$search}%"]) ? $pdo->query(
                "SELECT COUNT(*) FROM users WHERE full_name LIKE '%{$search}%' OR email LIKE '%{$search}%'"
            )->fetchColumn() : 0,
            $page
        );

        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, phone_number, age, gender, role,
                    is_active, last_login, created_at
             FROM users
             WHERE full_name LIKE ? OR email LIKE ?
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->execute(["%{$search}%", "%{$search}%", $pInfo['per_page'], $pInfo['offset']]);

        jsonSuccess(['users' => $stmt->fetchAll(), 'pagination' => $pInfo]);
    }

    // ─── Pharmacies list ─────────────────────────────────────
    if ($resource === 'pharmacies') {
        $stmt = $pdo->query(
            'SELECT p.*, COUNT(pm.medicine_id) AS medicine_count
             FROM pharmacies p
             LEFT JOIN pharmacy_medicines pm ON pm.pharmacy_id = p.id AND pm.in_stock = 1
             GROUP BY p.id ORDER BY p.created_at DESC'
        );
        jsonSuccess(['pharmacies' => $stmt->fetchAll()]);
    }

    // ─── AI logs ─────────────────────────────────────────────
    if ($resource === 'ai_logs') {
        $pInfo = paginate(
            (int)$pdo->query('SELECT COUNT(*) FROM ai_messages WHERE role="user"')->fetchColumn(),
            $page
        );
        $stmt = $pdo->prepare(
            'SELECT m.id, m.content AS user_message, m.created_at,
                    m.tokens_used, m.model_used,
                    u.full_name AS user_name, u.email,
                    s.title AS session_title
             FROM ai_messages m
             JOIN users u ON u.id = m.user_id
             JOIN ai_sessions s ON s.id = m.session_id
             WHERE m.role = "user"
             ORDER BY m.created_at DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->execute([$pInfo['per_page'], $pInfo['offset']]);
        jsonSuccess(['logs' => $stmt->fetchAll(), 'pagination' => $pInfo]);
    }

    // ─── Articles ────────────────────────────────────────────
    if ($resource === 'articles') {
        $stmt = $pdo->query(
            'SELECT id, title, category, is_published, read_time, views, created_at
             FROM health_articles ORDER BY created_at DESC'
        );
        jsonSuccess(['articles' => $stmt->fetchAll()]);
    }

    // ─── Site settings ───────────────────────────────────────
    if ($resource === 'site_settings') {
        $stmt = $pdo->query(
            'SELECT setting_key, setting_value, setting_group, label
             FROM site_settings ORDER BY setting_group, setting_key'
        );
        jsonSuccess(['settings' => $stmt->fetchAll()]);
    }

    jsonError('Unknown resource.', 404);
}

// ═══════════════════════════════════════════════════════════════
// POST — create
// ═══════════════════════════════════════════════════════════════
if ($method === 'POST') {
    $body = getJsonBody();

    if ($resource === 'users') {
        $email = sanitizeEmail($body['email'] ?? '');
        $name  = sanitize($body['full_name'] ?? '');
        $pass  = $body['password'] ?? '';
        $role  = in_array($body['role'] ?? '', ['user', 'admin']) ? $body['role'] : 'user';

        if (!$email || !$name || !$pass) jsonError('full_name, email, and password required.');
        $err = validatePassword($pass);
        if ($err) jsonError($err);

        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) jsonError('Email already registered.');

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (?,?,?,?)'
        );
        $stmt->execute([$name, $email, hashPassword($pass), $role]);
        $newId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO user_settings (user_id) VALUES (?)')->execute([$newId]);
        logAdminAction((int)$admin['id'], 'create_user', 'user', $newId, "Created {$role}: {$email}");
        jsonSuccess(['id' => $newId], 'User created.', 201);
    }

    if ($resource === 'articles') {
        $title    = sanitize($body['title']    ?? '');
        $category = in_array($body['category'] ?? '', ['mental','physical','nutrition','general'])
                    ? $body['category'] : 'general';
        $summary  = sanitize($body['summary']  ?? '');
        $content  = $body['content'] ?? '';
        $readTime = sanitizeInt($body['read_time'] ?? 5) ?? 5;

        if (!$title || !$content) jsonError('title and content required.');
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));

        $stmt = $pdo->prepare(
            'INSERT INTO health_articles (title, slug, category, summary, content, read_time)
             VALUES (?,?,?,?,?,?)'
        );
        $stmt->execute([$title, $slug, $category, $summary, $content, $readTime]);
        logAdminAction((int)$admin['id'], 'create_article', 'article', (int)$pdo->lastInsertId());
        jsonSuccess(['id' => (int)$pdo->lastInsertId()], 'Article created.', 201);
    }
}

// ═══════════════════════════════════════════════════════════════
// PUT — update
// ═══════════════════════════════════════════════════════════════
if ($method === 'PUT') {
    $body = getJsonBody();

    if ($resource === 'users' && $id) {
        $allowed = ['full_name', 'email', 'role', 'is_active', 'phone_number'];
        $sets = []; $params = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $body)) {
                $sets[]   = "{$f} = ?";
                $params[] = is_string($body[$f]) ? sanitize($body[$f]) : $body[$f];
            }
        }
        if (!$sets) jsonError('No fields to update.');
        $params[] = $id;
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute($params);
        logAdminAction((int)$admin['id'], 'update_user', 'user', $id);
        jsonSuccess([], 'User updated.');
    }

    if ($resource === 'site_settings') {
        $updates = $body['settings'] ?? [];
        if (!is_array($updates)) jsonError('settings must be an object.');
        $stmt = $pdo->prepare(
            'UPDATE site_settings SET setting_value = ? WHERE setting_key = ?'
        );
        foreach ($updates as $key => $val) {
            $stmt->execute([$val, sanitize($key)]);
        }
        logAdminAction((int)$admin['id'], 'update_site_settings', 'settings');
        jsonSuccess([], 'Settings saved.');
    }
}

// ═══════════════════════════════════════════════════════════════
// DELETE
// ═══════════════════════════════════════════════════════════════
if ($method === 'DELETE') {
    if ($resource === 'users' && $id) {
        // Prevent self-deletion
        if ($id === (int)$admin['id']) jsonError('Cannot delete your own account.');
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        logAdminAction((int)$admin['id'], 'delete_user', 'user', $id);
        jsonSuccess([], 'User deleted.');
    }

    if ($resource === 'articles' && $id) {
        $pdo->prepare('DELETE FROM health_articles WHERE id = ?')->execute([$id]);
        logAdminAction((int)$admin['id'], 'delete_article', 'article', $id);
        jsonSuccess([], 'Article deleted.');
    }
}

jsonError('Unknown resource or method.', 405);
