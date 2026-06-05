<?php
// ai_assistant.php — AI Chat powered by Google Gemini
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'ai';
$userId     = (int)$user['id'];

// Load chat sessions for the sidebar history panel
$pdo = getDB();
$sessionsStmt = $pdo->prepare(
    'SELECT id, title, updated_at FROM ai_sessions
     WHERE user_id = ? ORDER BY updated_at DESC LIMIT 20'
);
$sessionsStmt->execute([$userId]);
$chatSessions = $sessionsStmt->fetchAll();

// Load messages for a specific session if requested
$activeSessId = sanitizeInt($_GET['session'] ?? null);
$activeMessages = [];
if ($activeSessId) {
    $msgStmt = $pdo->prepare(
        'SELECT role, content, created_at FROM ai_messages
         WHERE session_id = ? AND user_id = ? ORDER BY id ASC'
    );
    $msgStmt->execute([$activeSessId, $userId]);
    $activeMessages = $msgStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>المساعد الذكي — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
<style>
.chat-layout{display:grid;grid-template-columns:280px 1fr;height:calc(100vh - 67px);overflow:hidden;}
.chat-history{border-right:1px solid var(--border);background:white;display:flex;flex-direction:column;overflow:hidden;}
.chat-history-header{padding:16px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-shrink:0;}
.chat-history-header h3{font-family:'Space Grotesk',sans-serif;font-size:14px;font-weight:700;}
.new-chat-btn{padding:7px 14px;border-radius:10px;border:none;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-size:12px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;}
.new-chat-btn:hover{transform:translateY(-1px);}
.history-list{flex:1;overflow-y:auto;padding:8px;}
.history-item{padding:12px 14px;border-radius:12px;cursor:pointer;transition:.2s;border:1.5px solid transparent;margin-bottom:4px;}
.history-item:hover{background:var(--surface2);border-color:var(--border);}
.history-item.active{background:rgba(0,180,216,.08);border-color:rgba(0,180,216,.2);}
.history-item .hi-title{font-size:13px;font-weight:600;color:var(--text);margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.history-item .hi-time{font-size:11px;color:var(--text-muted);}
.chat-main{display:flex;flex-direction:column;overflow:hidden;background:var(--bg);}
.chat-header{padding:16px 24px;border-bottom:1px solid var(--border);background:white;display:flex;align-items:center;gap:14px;flex-shrink:0;}
.ai-avatar{width:44px;height:44px;border-radius:14px;background:linear-gradient(135deg,#7c3aed,#a855f7);display:flex;align-items:center;justify-content:center;color:white;font-size:20px;}
.chat-header h2{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;}
.chat-header p{font-size:12px;color:var(--text-muted);margin-top:1px;}
.chat-messages{flex:1;overflow-y:auto;padding:24px;display:flex;flex-direction:column;gap:16px;}
.chat-messages::-webkit-scrollbar{width:4px;}
.chat-messages::-webkit-scrollbar-thumb{background:rgba(0,150,199,.2);border-radius:4px;}
.msg{display:flex;gap:12px;max-width:75%;animation:msgIn .3s ease;}
@keyframes msgIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.msg.user{align-self:flex-end;flex-direction:row-reverse;}
.msg-avatar{width:36px;height:36px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;}
.msg.ai .msg-avatar{background:linear-gradient(135deg,#7c3aed,#a855f7);color:white;}
.msg.user .msg-avatar{background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;}
.msg-bubble{padding:14px 16px;border-radius:18px;font-size:14px;line-height:1.65;}
.msg.ai .msg-bubble{background:white;border:1px solid var(--border);border-bottom-left-radius:4px;color:var(--text);}
.msg.user .msg-bubble{background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;border-bottom-right-radius:4px;}
.msg-bubble p{margin:0 0 8px 0;}
.msg-bubble p:last-child{margin:0;}
.msg-bubble ul,.msg-bubble ol{padding-left:20px;margin:6px 0;}
.msg-bubble li{margin-bottom:4px;}
.msg-bubble strong{font-weight:700;}
.msg-bubble h3,.msg-bubble h4{font-family:'Space Grotesk',sans-serif;margin:12px 0 6px;}
.msg-time{font-size:10px;color:var(--text-muted);margin-top:4px;text-align:right;}
.msg.user .msg-time{text-align:left;}
.typing-dots{display:flex;gap:5px;align-items:center;padding:14px 16px;}
.typing-dots span{width:8px;height:8px;border-radius:50%;background:var(--primary);animation:dot 1.2s ease infinite;}
.typing-dots span:nth-child(2){animation-delay:.2s;}
.typing-dots span:nth-child(3){animation-delay:.4s;}
@keyframes dot{0%,80%,100%{opacity:.3;transform:scale(.8)}40%{opacity:1;transform:scale(1)}}
.chat-input-area{padding:16px 24px;background:white;border-top:1px solid var(--border);flex-shrink:0;}
.chat-input-row{display:flex;align-items:flex-end;gap:10px;background:var(--surface2);border:1.5px solid var(--border);border-radius:20px;padding:10px 14px;transition:.25s;}
.chat-input-row:focus-within{border-color:var(--primary-light);box-shadow:0 0 0 4px rgba(0,180,216,.08);}
#chatInput{border:none;outline:none;background:none;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);width:100%;resize:none;max-height:120px;line-height:1.5;}
#chatInput::placeholder{color:var(--text-muted);}
.send-btn{width:40px;height:40px;border-radius:50%;border:none;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-size:16px;cursor:pointer;transition:.2s;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
.send-btn:hover{transform:scale(1.08);}
.send-btn:disabled{opacity:.5;cursor:not-allowed;transform:none;}
.quick-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;}
.chip{padding:7px 14px;border-radius:20px;border:1.5px solid var(--border);background:white;font-size:12px;font-weight:600;cursor:pointer;color:var(--text-muted);transition:.2s;font-family:'DM Sans',sans-serif;}
.chip:hover{background:var(--primary);border-color:var(--primary);color:white;}
.welcome-screen{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;text-align:center;padding:40px;gap:20px;}
.welcome-screen .ai-logo{width:80px;height:80px;border-radius:24px;background:linear-gradient(135deg,#7c3aed,#a855f7);display:flex;align-items:center;justify-content:center;font-size:40px;box-shadow:0 12px 40px rgba(124,58,237,.3);}
.welcome-screen h2{font-family:'Space Grotesk',sans-serif;font-size:24px;font-weight:700;}
.welcome-screen p{color:var(--text-muted);font-size:14px;max-width:380px;line-height:1.6;}
.warning-banner{background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:12px;padding:10px 16px;font-size:12px;color:#92400e;display:flex;align-items:center;gap:8px;margin-bottom:16px;}
.intake-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999;display:flex;align-items:center;justify-content:center;}
.intake-overlay.hidden{display:none;}
.intake-card{background:white;border-radius:20px;padding:32px;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(0,0,0,.18);font-family:'DM Sans',sans-serif;}
.intake-card h2{font-family:'Space Grotesk',sans-serif;font-size:18px;font-weight:700;margin-bottom:4px;}
.intake-card p{font-size:13px;color:var(--text-muted);margin-bottom:20px;}
.intake-field{margin-bottom:16px;}
.intake-field label{display:block;font-size:11px;font-weight:700;color:var(--text-muted);margin-bottom:5px;text-transform:uppercase;letter-spacing:.5px;}
.intake-field input{width:100%;padding:10px 13px;border:1.5px solid var(--border);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;outline:none;box-sizing:border-box;transition:.2s;}
.intake-field input:focus{border-color:var(--primary-light);}
.gender-btns{display:flex;gap:8px;}
.gender-btn{flex:1;padding:10px;border:1.5px solid var(--border);border-radius:10px;background:white;font-family:'DM Sans',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:.2s;color:var(--text-muted);}
.gender-btn.active{border-color:var(--primary-light);background:rgba(0,180,216,.07);color:var(--primary);}
.intake-submit{width:100%;padding:12px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px;}
</style>
</head>
<body>
<div id="pageTransition"></div>

<div class="intake-overlay <?= $activeSessId ? 'hidden' : '' ?>" id="intakeOverlay">
    <div class="intake-card">
        <h2>👋 قبل ما نبدأ</h2>
        <p>حكيم محتاج معلومتين بسيطتين عشان يساعدك بشكل أفضل.</p>
        <div class="intake-field">
            <label>العمر</label>
            <input type="number" id="intakeAge" min="1" max="110" placeholder="مثال: 28">
        </div>
        <div class="intake-field">
            <label>الجنس</label>
            <div class="gender-btns">
                <button class="gender-btn active" id="gBtnMale"   onclick="selectGender('male')">♂ ذكر</button>
                <button class="gender-btn"         id="gBtnFemale" onclick="selectGender('female')">♀ أنثى</button>
            </div>
        </div>
        <button class="intake-submit" onclick="submitIntake()">ابدأ المحادثة ←</button>
    </div>
</div>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-robot" style="color:var(--primary)"></i>
                <input type="text" placeholder="المساعد الصحي الذكي" readonly style="cursor:default;">
            </div>
            <div class="topnav-right">
                <span style="font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;background:linear-gradient(135deg,#7c3aed,#a855f7);color:white">Gemini AI</span>
            </div>
        </header>

        <div class="chat-layout">
            <div class="chat-history">
                <div class="chat-history-header">
                    <h3>المحادثات</h3>
                    <button class="new-chat-btn" onclick="newChat()"><i class="fa-solid fa-plus"></i> جديد</button>
                </div>
                <div class="history-list" id="historyList">
                    <?php if (empty($chatSessions)): ?>
                    <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">لا توجد محادثات بعد</div>
                    <?php else: ?>
                    <?php foreach ($chatSessions as $s): ?>
                    <div class="history-item <?= $activeSessId === (int)$s['id'] ? 'active' : '' ?>"
                         onclick="loadSession(<?= (int)$s['id'] ?>)" data-sid="<?= (int)$s['id'] ?>">
                        <div class="hi-title"><?= e($s['title']) ?></div>
                        <div class="hi-time"><?= timeAgo($s['updated_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chat-main">
                <div class="chat-header">
                    <div class="ai-avatar">🤖</div>
                    <div>
                        <h2>دواكم الذكي</h2>
                        <p>مدعوم من Google Gemini · مساعدك الصحي</p>
                    </div>
                    <button onclick="clearChat()" style="margin-right:auto;background:none;border:1.5px solid var(--border);border-radius:10px;padding:8px 14px;font-size:12px;font-weight:700;cursor:pointer;color:var(--text-muted);font-family:'DM Sans',sans-serif;transition:.2s;" title="مسح المحادثة الحالية">
                        <i class="fa-solid fa-broom"></i> مسح
                    </button>
                </div>

                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($activeMessages)): ?>
                    <div class="welcome-screen" id="welcomeScreen">
                        <div class="ai-logo">🤖</div>
                        <h2>مرحباً <?= e($user['full_name'] ?? 'ضيف') ?>! أنا دواكم الذكي</h2>
                        <p>اسألني عن الأدوية، الأعراض، الصحة النفسية، التغذية، أو الصيدليات القريبة منك.</p>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:8px;">
                            <?php
                            $suggestions = [
                                'ما استخدام الباراسيتامول؟',
                                'نصائح لإدارة القلق اليومي',
                                'كيف أخفض ضغط الدم طبيعياً؟',
                                'آثار الميتفورمين الجانبية',
                                'أفضل أطعمة لصحة الجهاز الهضمي',
                            ];
                            foreach ($suggestions as $s): ?>
                            <button class="chip" onclick="sendQuick('<?= e($s) ?>')"><?= e($s) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <?php foreach ($activeMessages as $msg): ?>
                    <div class="msg <?= $msg['role'] === 'user' ? 'user' : 'ai' ?>">
                        <div class="msg-avatar"><?= $msg['role'] === 'user' ? strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) : '🤖' ?></div>
                        <div>
                            <div class="msg-bubble"><?= $msg['role'] === 'assistant' ? $msg['content'] : e($msg['content']) ?></div>
                            <div class="msg-time"><?= date('g:i A', strtotime($msg['created_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="chat-input-area">
                    <div class="warning-banner">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        ردود الذكاء الاصطناعي للمعلومات فقط. استشر طبيباً دائماً لاتخاذ قرارات طبية.
                    </div>
                    <div class="quick-chips" id="quickChips" style="<?= !empty($activeMessages) ? 'display:none' : '' ?>">
                        <button class="chip" onclick="sendQuick('ما الأدوية المتاحة للصداع؟')">💊 أدوية الصداع</button>
                        <button class="chip" onclick="sendQuick('كيف أحسّن جودة نومي؟')">😴 نوم أفضل</button>
                        <button class="chip" onclick="sendQuick('ما أعراض السكري؟')">🩸 أعراض السكري</button>
                        <button class="chip" onclick="sendQuick('أعطني خطة وجبات يومية صحية')">🥗 خطة وجبات</button>
                    </div>
                    <div class="chat-input-row">
                        <textarea id="chatInput" rows="1" placeholder="اسألني أي شيء عن صحتك…"
                                  onkeydown="handleKey(event)" oninput="autoResize(this)"></textarea>
                        <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentSessionId = <?= $activeSessId ?? 'null' ?>;
const userInitial    = <?= json_encode(strtoupper(substr($user['full_name'] ?? 'U', 0, 1))) ?>;
let isTyping         = false;

// User profile data
let userAge    = <?= $activeSessId ? '25' : 'null' ?>; // Use default if active, or collect if new
let userGender = 'male';
let userLang   = '';
let roundCount = <?= $activeSessId ? count(array_filter($activeMessages ?? [], function($m) {
    return $m['role'] === 'assistant';
})) : 0 ?>;
let chatHistory = '';

<?php if ($activeSessId && !empty($activeMessages)): ?>
<?php foreach ($activeMessages as $msg): ?>
chatHistory += `<?= ($msg['role'] === 'user' ? 'User' : 'Assistant') ?>: <?= addslashes($msg['content']) ?>\n`;
<?php endforeach; ?>
<?php endif; ?>

function selectGender(g) {
    userGender = g;
    document.getElementById('gBtnMale').classList.toggle('active',   g === 'male');
    document.getElementById('gBtnFemale').classList.toggle('active', g === 'female');
}

function submitIntake() {
    const v = parseInt(document.getElementById('intakeAge').value, 10);
    if (!v || v < 1 || v > 110) { document.getElementById('intakeAge').focus(); return; }
    userAge = v;
    document.getElementById('intakeOverlay').classList.add('hidden');
    document.getElementById('chatInput').focus();
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

function handleKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
}

function scrollBottom() {
    const msgs = document.getElementById('chatMessages');
    msgs.scrollTop = msgs.scrollHeight;
}

function addMessage(role, content, time = null) {
    const welcome = document.getElementById('welcomeScreen');
    if (welcome) welcome.remove();
    document.getElementById('quickChips').style.display = 'none';

    const msgs    = document.getElementById('chatMessages');
    const isUser  = role === 'user';
    const t       = time || new Date().toLocaleTimeString('ar-JO', { hour: 'numeric', minute: '2-digit' });

    const rendered = isUser ? escapeHtml(content) : marked.parse(content);

    const el = document.createElement('div');
    el.className = `msg ${isUser ? 'user' : 'ai'}`;
    el.innerHTML = `
        <div class="msg-avatar">${isUser ? userInitial : '🤖'}</div>
        <div>
            <div class="msg-bubble">${rendered}</div>
            <div class="msg-time">${t}</div>
        </div>`;
    msgs.appendChild(el);
    scrollBottom();
}

function showTyping() {
    const msgs = document.getElementById('chatMessages');
    const el   = document.createElement('div');
    el.id = 'typingIndicator';
    el.className = 'msg ai';
    el.innerHTML = `
        <div class="msg-avatar">🤖</div>
        <div class="msg-bubble">
            <div class="typing-dots"><span></span><span></span><span></span></div>
        </div>`;
    msgs.appendChild(el);
    scrollBottom();
}

function hideTyping() {
    document.getElementById('typingIndicator')?.remove();
}

async function sendMessage() {
    if (userAge === null) { document.getElementById('intakeOverlay').classList.remove('hidden'); return; }
    
    const input   = document.getElementById('chatInput');
    const message = input.value.trim();
    if (!message || isTyping) return;

    input.value = '';
    input.style.height = 'auto';
    addMessage('user', message);
    document.getElementById('sendBtn').disabled = true;
    isTyping = true;
    showTyping();

    try {
        const response = await fetch('api/chat.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ 
                message, 
                session_id: currentSessionId, 
                age: userAge, 
                gender: userGender, 
                lang: userLang, 
                history: chatHistory, 
                round: roundCount 
            })
        });

        const text = await response.text();
        console.log("Raw Response:", text); // For debugging in F12

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error("Invalid JSON from server");
        }

        hideTyping();

        if (data.success) {
            currentSessionId = data.session_id;
            userLang = data.lang || userLang;
            chatHistory += `User: ${message}\nAssistant: ${data.reply}\n`;
            roundCount++;
            addMessage('assistant', data.reply);
            updateHistorySidebar(currentSessionId, message);
        } else {
            addMessage('assistant', '⚠️ ' + (data.message || 'خطأ في معالجة الطلب.'));
        }
    } catch (err) {
        hideTyping();
        console.error("Chat Error:", err);
        addMessage('assistant', '⚠️ Network error. Please check your connection and Python server.');
    } finally {
        document.getElementById('sendBtn').disabled = false;
        isTyping = false;
        input.focus();
    }
}

function sendQuick(text) {
    document.getElementById('chatInput').value = text;
    sendMessage();
}

function newChat() {
    currentSessionId = null;
    roundCount = 0; chatHistory = ''; userLang = ''; userAge = null;
    document.getElementById('chatMessages').innerHTML = `
        <div class="welcome-screen" id="welcomeScreen">
            <div class="ai-logo">🤖</div>
            <h2>New Conversation</h2>
            <p>Ask me anything about medicines, symptoms, mental health, or finding pharmacies.</p>
        </div>`;
    document.getElementById('quickChips').style.display = 'flex';
    document.querySelectorAll('.history-item').forEach(i => i.classList.remove('active'));
    document.getElementById('intakeOverlay').classList.remove('hidden');
}

function loadSession(id) {
    window.location.href = 'ai_assistant.php?session=' + id;
}

function clearChat() {
    if (!confirm('مسح هذه المحادثة؟')) return;
    newChat();
}

function updateHistorySidebar(sessionId, firstMsg) {
    const list = document.getElementById('historyList');
    let existing = document.querySelector(`.history-item[data-sid="${sessionId}"]`);
    if (!existing) {
        existing = document.createElement('div');
        existing.className = 'history-item active';
        existing.setAttribute('data-sid', sessionId);
        existing.onclick = () => loadSession(sessionId);
        list.prepend(existing);
    }
    existing.innerHTML = `
        <div class="hi-title">${escapeHtml(firstMsg.substring(0, 55))}</div>
        <div class="hi-time">just now</div>`;
    list.querySelectorAll('.history-item').forEach(i => i.classList.remove('active'));
    existing.classList.add('active');

    const empty = list.querySelector('div[style*="No conversations"]');
    if (empty) empty.remove();
}

function escapeHtml(text) {
    return text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

document.getElementById('chatInput').focus();
scrollBottom();
</script>
</body>
</html>