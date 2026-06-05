<?php
// api/chat.php — POST /api/chat.php
// Body: { message, session_id? }
// Returns: { success, reply, session_id, tokens_used }

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . APP_URL);
header('Access-Control-Allow-Credentials: true');

// ── Auth guard ────────────────────────────────────────────────
bootSession();
if (!isLoggedIn()) jsonError('Unauthorised. Please log in.', 401);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed.', 405);

$userId = currentUserId();
$pdo    = getDB();
$body   = getJsonBody();

$userMessage = trim($body['message'] ?? '');
$sessionId   = sanitizeInt($body['session_id'] ?? null);

if (strlen($userMessage) < 1)    jsonError('Message cannot be empty.');
if (strlen($userMessage) > 4000) jsonError('Message too long (max 4000 characters).');

// ── Resolve or create AI chat session ────────────────────────
if ($sessionId) {
    // Verify the session belongs to this user
    $s = $pdo->prepare('SELECT id FROM ai_sessions WHERE id = ? AND user_id = ?');
    $s->execute([$sessionId, $userId]);
    if (!$s->fetch()) $sessionId = null;
}

if (!$sessionId) {
    // Create a new session with auto-title from first message words
    $title = mb_substr($userMessage, 0, 60);
    $ins   = $pdo->prepare('INSERT INTO ai_sessions (user_id, title) VALUES (?, ?)');
    $ins->execute([$userId, $title]);
    $sessionId = (int)$pdo->lastInsertId();
}

// ── Load conversation history (last 10 turns) ─────────────────
$hist = $pdo->prepare(
    'SELECT role, content FROM ai_messages
     WHERE session_id = ? ORDER BY id DESC LIMIT 20'
);
$hist->execute([$sessionId]);
$history = array_reverse($hist->fetchAll());

// ── Build Gemini API request ───────────────────────────────────
// Gemini uses "contents" with "parts" array
$contents = [];

// System instruction (prepended as first user turn for Gemini 1.5+)
$contents[] = [
    'role'  => 'user',
    'parts' => [['text' => AI_SYSTEM_PROMPT]]
];
$contents[] = [
    'role'  => 'model',
    'parts' => [['text' => 'Understood. I am Dawakum, your AI healthcare assistant. How can I help you today?']]
];

// Previous turns
foreach ($history as $msg) {
    $contents[] = [
        'role'  => $msg['role'] === 'user' ? 'user' : 'model',
        'parts' => [['text' => $msg['content']]]
    ];
}

// Current user message
$contents[] = [
    'role'  => 'user',
    'parts' => [['text' => $userMessage]]
];

$requestBody = json_encode([
    'contents'         => $contents,
    'generationConfig' => [
        'temperature'     => 0.7,
        'topK'            => 40,
        'topP'            => 0.95,
        'maxOutputTokens' => 2048,
    ],
    'safetySettings' => [
        ['category' => 'HARM_CATEGORY_HARASSMENT',        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_HATE_SPEECH',       'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
        ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
    ],
], JSON_UNESCAPED_UNICODE);

// ── Call Gemini API ───────────────────────────────────────────
$url = GEMINI_ENDPOINT . '?key=' . GEMINI_API_KEY;

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $requestBody,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$raw      = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    error_log('[Gemini cURL error] ' . $curlErr);
    jsonError('Could not reach the AI service. Please try again.', 503);
}

$geminiData = json_decode($raw, true);

// ── Parse response ────────────────────────────────────────────
if ($httpCode !== 200 || empty($geminiData['candidates'][0]['content']['parts'][0]['text'])) {
    error_log('[Gemini API error] HTTP ' . $httpCode . ' — ' . substr($raw, 0, 500));
    $errMsg = $geminiData['error']['message'] ?? 'Unknown AI error.';
    jsonError('AI error: ' . $errMsg, 502);
}

$aiReply    = trim($geminiData['candidates'][0]['content']['parts'][0]['text']);
$tokensUsed = $geminiData['usageMetadata']['totalTokenCount'] ?? 0;

// ── Save both messages to DB ──────────────────────────────────
$insertMsg = $pdo->prepare(
    'INSERT INTO ai_messages (session_id, user_id, role, content, tokens_used, model_used)
     VALUES (?, ?, ?, ?, ?, ?)'
);

// User message
$insertMsg->execute([$sessionId, $userId, 'user', $userMessage, 0, GEMINI_MODEL]);

// Assistant reply
$insertMsg->execute([$sessionId, $userId, 'assistant', $aiReply, $tokensUsed, GEMINI_MODEL]);

// Update session timestamp
$pdo->prepare('UPDATE ai_sessions SET updated_at = NOW() WHERE id = ?')
    ->execute([$sessionId]);

jsonSuccess([
    'reply'       => $aiReply,
    'session_id'  => $sessionId,
    'tokens_used' => $tokensUsed,
]);
