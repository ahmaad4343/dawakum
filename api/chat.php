<?php
/**
 * api/chat.php
 * Proxy between ai_assistant.php and the Python Flask AI (localhost:3000).
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// تأكد أن الاستجابة دائماً JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$user   = requireLogin();
$userId = (int)$user['id'];

$body = json_decode(file_get_contents('php://input'), true);
if (!$body || empty($body['message'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing message']);
    exit;
}

$message   = trim($body['message']);
$sessionId = isset($body['session_id']) ? (int)$body['session_id'] : null;

// ── Session: create or validate ───────────────────────────────
$pdo = getDB();

if (!$sessionId) {
    $ins = $pdo->prepare(
        'INSERT INTO ai_sessions (user_id, title, created_at, updated_at) VALUES (?, ?, NOW(), NOW())'
    );
    $ins->execute([$userId, mb_substr($message, 0, 60)]);
    $sessionId = (int)$pdo->lastInsertId();
} else {
    $chk = $pdo->prepare('SELECT id FROM ai_sessions WHERE id = ? AND user_id = ?');
    $chk->execute([$sessionId, $userId]);
    if (!$chk->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Session not found']);
        exit;
    }
}

// ── Forward everything to Flask on localhost:3000 ─────────────
$payload = json_encode([
    'message'    => $message,
    'session_id' => $sessionId,
    'age'        => $body['age']     ?? 25,
    'gender'     => $body['gender']  ?? 'male',
    'lang'       => $body['lang']    ?? '',
    'history'    => $body['history'] ?? '',
    'round'      => $body['round']   ?? 0,
]);

$ch = curl_init('http://127.0.0.1:3000/chat');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 30,
]);

$raw  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch); // نغلقه مرة واحدة فقط في النهاية

// التحقق من وجود أخطاء في الاتصال مع Flask
if ($err) {
    error_log("CURL Error: " . $err);
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'AI service connection failed.']);
    exit;
}

if ($code !== 200) {
    error_log("Python Server Error Code: " . $code . " Response: " . $raw);
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'AI service returned an error.']);
    exit;
}

$ai = json_decode($raw, true);
if (!$ai || !isset($ai['reply'])) {
    error_log("Invalid JSON from Python: " . $raw);
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'Invalid response from AI engine']);
    exit;
}

// ── Save messages to DB ───────────────────────────────────────
try {
    $ins = $pdo->prepare(
        'INSERT INTO ai_messages (session_id, user_id, role, content, created_at) VALUES (?, ?, ?, ?, NOW())'
    );
    // حفظ رسالة المستخدم
    $ins->execute([$sessionId, $userId, 'user', $message]);
    // حفظ رد الذكاء الاصطناعي
    $ins->execute([$sessionId, $userId, 'assistant', $ai['reply']]);
    
    // تحديث وقت النشاط في الجلسة
    $pdo->prepare('UPDATE ai_sessions SET updated_at = NOW() WHERE id = ?')->execute([$sessionId]);
} catch (Exception $e) {
    error_log("Database Error: " . $e->getMessage());
}

// الرد النهائي لـ Javascript
echo json_encode([
    'success'    => true,
    'reply'      => $ai['reply'],
    'session_id' => $sessionId,
    'lang'       => $ai['lang'] ?? '',
]);