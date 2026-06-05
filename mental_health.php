<?php
// mental_health.php — Mood tracker with DB integration
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'mental';
$userId     = (int)$user['id'];
$pdo        = getDB();

// Last 7 days of check-ins
$checkinsQ = $pdo->prepare(
    'SELECT checkin_date, mood_score, anxiety, sleep_hours, notes
     FROM mental_checkins WHERE user_id = ?
     AND checkin_date >= CURDATE() - INTERVAL 6 DAY
     ORDER BY checkin_date ASC'
);
$checkinsQ->execute([$userId]);
$checkins = $checkinsQ->fetchAll();

// Today's check-in
$todayQ = $pdo->prepare(
    'SELECT * FROM mental_checkins WHERE user_id = ? AND checkin_date = CURDATE()'
);
$todayQ->execute([$userId]);
$todayCheckin = $todayQ->fetch();

// Averages
$avgQ = $pdo->prepare(
    'SELECT ROUND(AVG(mood_score),1) AS avg_mood,
            ROUND(AVG(anxiety),1) AS avg_anxiety,
            ROUND(AVG(sleep_hours),1) AS avg_sleep
     FROM mental_checkins WHERE user_id = ? AND checkin_date >= CURDATE() - INTERVAL 30 DAY'
);
$avgQ->execute([$userId]);
$avgs = $avgQ->fetch();

// Articles
$articlesQ = $pdo->query(
    "SELECT id, title, summary, read_time FROM health_articles
     WHERE category='mental' AND is_published=1 ORDER BY id ASC LIMIT 4"
);
$articles = $articlesQ->fetchAll();

// Chart data — full 7-day range (fill missing days with null)
$chartDays  = $chartMood = $chartAnx = $chartSleep = [];
$checkinMap = array_column($checkins, null, 'checkin_date');
$dayNamesAr = ['Sun'=>'أحد','Mon'=>'إثن','Tue'=>'ثلث','Wed'=>'أرب','Thu'=>'خميس','Fri'=>'جمعة','Sat'=>'سبت'];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[]  = $dayNamesAr[date('D', strtotime($d))] ?? date('D', strtotime($d));
    $chartMood[]  = isset($checkinMap[$d]) ? (int)$checkinMap[$d]['mood_score']  : null;
    $chartAnx[]   = isset($checkinMap[$d]) ? (int)$checkinMap[$d]['anxiety']     : null;
    $chartSleep[] = isset($checkinMap[$d]) ? (float)$checkinMap[$d]['sleep_hours']: null;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>المستشار النفسي — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
/* ===== COLOR PALETTE — LIGHT THEME ===== */
:root {
    --mh-primary: #6d28d9;
    --mh-secondary: #8b5cf6;
    --mh-accent: #a78bfa;
    --mh-soft: #f5f3ff;
    --mh-glow: rgba(109, 40, 217, 0.18);
    --mh-gradient: linear-gradient(135deg, #6d28d9 0%, #8b5cf6 55%, #a78bfa 100%);
    --mh-gradient2: linear-gradient(135deg, #4c1d95, #6d28d9, #8b5cf6);
    --mh-bg: #f0eeff;
    --mh-bg-mesh: radial-gradient(ellipse at 80% 10%, rgba(167,139,250,0.22) 0%, transparent 55%),
                   radial-gradient(ellipse at 10% 80%, rgba(109,40,217,0.13) 0%, transparent 50%),
                   radial-gradient(ellipse at 50% 50%, rgba(245,243,255,1) 0%, #e8e3ff 100%);
    --mh-surface: rgba(255, 255, 255, 0.75);
    --mh-surface-hover: rgba(255, 255, 255, 0.92);
    --mh-border: rgba(109, 40, 217, 0.1);
    --mh-text: #2d1b69;
    --mh-text-soft: #6b5c9e;
    --mh-text-muted: #9d8ec4;
}

/* ===== FULL CHAT LAYOUT ===== */
.chat-fullscreen {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 0px);
    position: relative;
    overflow: hidden;
    background: var(--mh-bg-mesh);
}

/* ===== ANIMATED BACKGROUND — SOFT FLOATING SHAPES ===== */
.bg-orbs {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    z-index: 0;
}
.bg-orbs .orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
    animation: orbFloat 12s ease-in-out infinite;
}
/* Soft lilac blobs */
.bg-orbs .orb:nth-child(1) {
    width: 420px; height: 420px;
    background: rgba(167, 139, 250, 0.28);
    top: -120px; right: -80px;
    animation-duration: 14s;
}
.bg-orbs .orb:nth-child(2) {
    width: 320px; height: 320px;
    background: rgba(109, 40, 217, 0.14);
    bottom: -80px; left: -60px;
    animation-duration: 18s;
    animation-delay: -4s;
}
.bg-orbs .orb:nth-child(3) {
    width: 220px; height: 220px;
    background: rgba(196, 181, 253, 0.35);
    top: 38%; left: 28%;
    animation-duration: 16s;
    animation-delay: -8s;
}
.bg-orbs .orb:nth-child(4) {
    width: 160px; height: 160px;
    background: rgba(139, 92, 246, 0.2);
    top: 18%; right: 22%;
    animation-duration: 20s;
    animation-delay: -2s;
}

/* Floating decorative dots */
.bg-orbs::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
        radial-gradient(circle, rgba(109,40,217,0.08) 1px, transparent 1px),
        radial-gradient(circle, rgba(167,139,250,0.06) 1px, transparent 1px);
    background-size: 48px 48px, 80px 80px;
    background-position: 0 0, 24px 24px;
    animation: gridDrift 30s linear infinite;
}
@keyframes gridDrift {
    0% { transform: translate(0, 0); }
    100% { transform: translate(48px, 48px); }
}

@keyframes orbFloat {
    0%, 100% { transform: translate(0, 0) scale(1); }
    25% { transform: translate(28px, -38px) scale(1.07); }
    50% { transform: translate(-18px, 28px) scale(0.96); }
    75% { transform: translate(36px, 18px) scale(1.04); }
}

/* ===== CHAT HEADER ===== */
.chat-header {
    position: relative;
    z-index: 2;
    padding: 18px 28px;
    display: flex;
    align-items: center;
    gap: 14px;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border-bottom: 1px solid rgba(109, 40, 217, 0.1);
    flex-shrink: 0;
    box-shadow: 0 2px 20px rgba(109, 40, 217, 0.07);
}
.chat-header-avatar {
    width: 48px;
    height: 48px;
    border-radius: 16px;
    background: var(--mh-gradient);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 0 4px 20px var(--mh-glow), 0 0 0 3px rgba(167,139,250,0.2);
    animation: avatarPulse 3s ease-in-out infinite;
    cursor: pointer;
    position: relative;
    overflow: visible;
}
.chat-header-avatar::after {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 20px;
    border: 2px solid rgba(139, 92, 246, 0.35);
    animation: avatarRing 3s ease-in-out infinite;
}
@keyframes avatarPulse {
    0%, 100% { transform: scale(1); box-shadow: 0 4px 20px var(--mh-glow), 0 0 0 3px rgba(167,139,250,0.2); }
    50% { transform: scale(1.05); box-shadow: 0 6px 28px rgba(109,40,217,0.26), 0 0 0 5px rgba(167,139,250,0.12); }
}
@keyframes avatarRing {
    0%, 100% { opacity: 0.4; transform: scale(1); }
    50% { opacity: 0.9; transform: scale(1.1); }
}
.chat-header-info h4 {
    font-family: 'DM Sans', sans-serif;
    font-size: 17px;
    font-weight: 700;
    color: var(--mh-text);
    margin: 0;
    letter-spacing: -0.3px;
}
.chat-header-info p {
    font-size: 12px;
    color: var(--mh-text-soft);
    margin: 3px 0 0 0;
    display: flex;
    align-items: center;
    gap: 6px;
}
.chat-header-info .status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #16a34a;
    box-shadow: 0 0 8px rgba(22, 163, 74, 0.5);
    animation: statusBlink 2s ease-in-out infinite;
}
@keyframes statusBlink {
    0%, 100% { opacity: 1; box-shadow: 0 0 8px rgba(22,163,74,0.5); }
    50% { opacity: 0.5; box-shadow: 0 0 4px rgba(22,163,74,0.2); }
}

/* ===== MESSAGES AREA ===== */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 28px 28px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    position: relative;
    z-index: 1;
    scroll-behavior: smooth;
}
.chat-messages::-webkit-scrollbar { width: 4px; }
.chat-messages::-webkit-scrollbar-track { background: transparent; }
.chat-messages::-webkit-scrollbar-thumb {
    background: rgba(109, 40, 217, 0.18);
    border-radius: 10px;
}

/* Message animation — springy bounce-in */
@keyframes msgSlideIn {
    0%   { opacity: 0; transform: translateY(18px) scale(0.93); }
    60%  { opacity: 1; transform: translateY(-4px) scale(1.01); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes msgSlideInUser {
    0%   { opacity: 0; transform: translateY(18px) scale(0.93) translateX(10px); }
    60%  { opacity: 1; transform: translateY(-4px) scale(1.01) translateX(-2px); }
    100% { opacity: 1; transform: translateY(0) scale(1) translateX(0); }
}

.ai-msg {
    display: flex;
    gap: 10px;
    max-width: 80%;
    animation: msgSlideIn 0.45s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.ai-msg.user {
    align-self: flex-end;
    flex-direction: row-reverse;
    animation-name: msgSlideInUser;
}
.ai-msg-bubble {
    padding: 13px 18px;
    border-radius: 20px;
    font-size: 14px;
    line-height: 1.7;
    position: relative;
    cursor: pointer;
    overflow: hidden;
    transition: transform 0.22s cubic-bezier(0.34,1.56,0.64,1), box-shadow 0.22s ease;
}
.ai-msg-bubble:hover {
    transform: translateY(-2px) scale(1.01);
}
.ai-msg-bubble:active {
    transform: scale(0.97);
}

/* AI bubble — white card on light bg */
.ai-msg.ai .ai-msg-bubble {
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(109, 40, 217, 0.08);
    border-bottom-right-radius: 6px;
    color: var(--mh-text);
    box-shadow: 0 3px 16px rgba(109,40,217,0.07), 0 1px 3px rgba(0,0,0,0.05);
}
html[dir="rtl"] .ai-msg.ai .ai-msg-bubble {
    border-bottom-right-radius: 20px;
    border-bottom-left-radius: 6px;
}

/* User bubble — gradient */
.ai-msg.user .ai-msg-bubble {
    background: var(--mh-gradient);
    color: white;
    border-bottom-left-radius: 6px;
    box-shadow: 0 4px 20px rgba(109,40,217,0.28), 0 1px 4px rgba(0,0,0,0.1);
}
html[dir="rtl"] .ai-msg.user .ai-msg-bubble {
    border-bottom-left-radius: 20px;
    border-bottom-right-radius: 6px;
}

/* Sheen shimmer on user bubble hover */
.ai-msg.user .ai-msg-bubble::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 40%, rgba(255,255,255,0.18) 50%, transparent 60%);
    background-size: 200% 100%;
    background-position: 200% 0;
    transition: background-position 0.5s ease;
    pointer-events: none;
}
.ai-msg.user .ai-msg-bubble:hover::after {
    background-position: -200% 0;
}

/* Ripple effect on click */
.ripple-effect {
    position: absolute;
    border-radius: 50%;
    background: rgba(109, 40, 217, 0.15);
    transform: scale(0);
    animation: ripple 0.65s ease-out;
    pointer-events: none;
}
.ai-msg.user .ripple-effect {
    background: rgba(255, 255, 255, 0.28);
}
@keyframes ripple {
    to { transform: scale(4); opacity: 0; }
}

.ai-msg-time {
    font-size: 10px;
    color: var(--mh-text-muted);
    margin-top: 4px;
    text-align: right;
}
.ai-msg.user .ai-msg-time {
    text-align: left;
    color: var(--mh-text-muted);
}

/* ===== WELCOME BOX ===== */
.ai-welcome-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    text-align: center;
    padding: 30px;
    gap: 16px;
    color: var(--mh-text);
    animation: welcomeFadeIn 0.9s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes welcomeFadeIn {
    0% { opacity: 0; transform: translateY(36px) scale(0.95); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
.ai-welcome-logo {
    width: 76px;
    height: 76px;
    border-radius: 24px;
    background: var(--mh-gradient);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    box-shadow: 0 10px 36px rgba(109,40,217,0.28), 0 0 0 6px rgba(167,139,250,0.15);
    animation: logoFloat 4s ease-in-out infinite;
    position: relative;
}
.ai-welcome-logo::before {
    content: '';
    position: absolute;
    inset: -8px;
    border-radius: 30px;
    border: 2px dashed rgba(139, 92, 246, 0.25);
    animation: logoRing 4s linear infinite;
}
@keyframes logoFloat {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-10px) rotate(4deg); }
}
@keyframes logoRing {
    0% { transform: rotate(0deg); opacity: 0.4; }
    50% { opacity: 0.9; }
    100% { transform: rotate(360deg); opacity: 0.4; }
}
.ai-welcome-box h5 {
    font-family: 'DM Sans', sans-serif;
    font-size: 21px;
    font-weight: 700;
    color: var(--mh-text);
    margin-top: 4px;
    letter-spacing: -0.4px;
}
.ai-welcome-box p {
    font-size: 14px;
    color: var(--mh-text-soft);
    max-width: 340px;
    line-height: 1.75;
}

/* ===== QUICK CHIPS ===== */
.ai-quick-chips {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: center;
    margin-top: 8px;
}
.ai-chip {
    padding: 9px 17px;
    border-radius: 30px;
    border: 1.5px solid rgba(109, 40, 217, 0.18);
    background: rgba(255, 255, 255, 0.82);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    color: var(--mh-secondary);
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    backdrop-filter: blur(8px);
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(109,40,217,0.06);
}
.ai-chip::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--mh-gradient);
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: -1;
}
.ai-chip:hover {
    border-color: var(--mh-primary);
    color: #fff;
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 22px rgba(109,40,217,0.22);
}
.ai-chip:hover::before { opacity: 1; }
.ai-chip:active { transform: translateY(0) scale(0.97); }

/* ===== INPUT AREA ===== */
.chat-input-area {
    position: relative;
    z-index: 2;
    padding: 16px 28px 20px;
    background: rgba(255, 255, 255, 0.78);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border-top: 1px solid rgba(109, 40, 217, 0.09);
    flex-shrink: 0;
    box-shadow: 0 -2px 20px rgba(109,40,217,0.05);
}
.chat-input-row {
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(245, 243, 255, 0.9);
    border: 1.5px solid rgba(109, 40, 217, 0.15);
    border-radius: 24px;
    padding: 8px 14px;
    transition: all 0.3s ease;
}
.chat-input-row:focus-within {
    border-color: var(--mh-primary);
    box-shadow: 0 0 0 4px rgba(109, 40, 217, 0.1), 0 4px 20px rgba(109,40,217,0.1);
    background: #fff;
}
#aiChatInput {
    border: none;
    outline: none;
    background: none;
    font-family: inherit;
    font-size: 14px;
    color: var(--mh-text);
    width: 100%;
    resize: none;
    max-height: 100px;
    line-height: 1.5;
}
#aiChatInput::placeholder {
    color: var(--mh-text-muted);
}
.ai-send-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    border: none;
    background: var(--mh-gradient);
    color: white;
    font-size: 15px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 16px rgba(109,40,217,0.3);
    position: relative;
    overflow: hidden;
}
.ai-send-btn:hover {
    transform: scale(1.13) rotate(-8deg);
    box-shadow: 0 8px 28px rgba(109,40,217,0.42);
}
.ai-send-btn:active { transform: scale(0.92); }

/* Send button pulse when typing */
.ai-send-btn.has-text {
    animation: sendPulse 1.5s ease-in-out infinite;
}
@keyframes sendPulse {
    0%, 100% { box-shadow: 0 4px 16px rgba(109,40,217,0.3); }
    50% { box-shadow: 0 4px 28px rgba(109,40,217,0.52); }
}

.chat-disclaimer {
    font-size: 11px;
    color: var(--mh-text-muted);
    margin-top: 8px;
    text-align: center;
    line-height: 1.5;
    opacity: 0.7;
}

/* ===== TYPING INDICATOR ===== */
.typing-dots {
    display: flex;
    gap: 5px;
    align-items: center;
    padding: 14px 18px;
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(109, 40, 217, 0.08);
    border-radius: 20px;
    border-bottom-right-radius: 6px;
    box-shadow: 0 3px 14px rgba(109,40,217,0.07);
}
html[dir="rtl"] .typing-dots {
    border-bottom-right-radius: 20px;
    border-bottom-left-radius: 6px;
}
.typing-dots span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--mh-secondary);
    animation: dot 1.4s ease infinite;
}
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }
@keyframes dot {
    0%, 80%, 100% { opacity: 0.25; transform: scale(0.7); }
    40% { opacity: 1; transform: scale(1.15); }
}

/* ===== PARTICLES ON SEND ===== */
.send-particle {
    position: absolute;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    pointer-events: none;
    z-index: 10;
}
@keyframes particleBurst {
    0% { opacity: 1; transform: translate(0, 0) scale(1); }
    100% { opacity: 0; transform: translate(var(--px), var(--py)) scale(0); }
}

/* ===== TOAST ===== */
.toast {
    position: fixed;
    bottom: 28px;
    right: 28px;
    padding: 14px 22px;
    background: rgba(109, 40, 217, 0.92);
    backdrop-filter: blur(16px);
    color: white;
    border-radius: 16px;
    font-size: 13px;
    font-weight: 600;
    z-index: 9999;
    opacity: 0;
    transform: translateY(10px);
    transition: 0.3s;
    pointer-events: none;
    border: 1px solid rgba(167,139,250,0.35);
    box-shadow: 0 8px 24px rgba(109,40,217,0.25);
}
.toast.show {
    opacity: 1;
    transform: translateY(0);
}

/* ===== CLICK ANIMATION ON CHAT CARD ===== */
@keyframes chatClickPulse {
    0% { box-shadow: 0 0 0 0 rgba(109, 40, 217, 0.3); }
    70% { box-shadow: 0 0 0 15px rgba(109, 40, 217, 0); }
    100% { box-shadow: 0 0 0 0 rgba(109, 40, 217, 0); }
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .chat-header { padding: 14px 16px; }
    .chat-messages { padding: 16px; }
    .chat-input-area { padding: 12px 16px 16px; }
    .ai-msg { max-width: 90%; }
    .chat-header-avatar { width: 40px; height: 40px; font-size: 20px; border-radius: 12px; }
    .chat-header-info h4 { font-size: 15px; }
    .ai-welcome-logo { width: 60px; height: 60px; font-size: 30px; }
    .ai-welcome-box h5 { font-size: 18px; }
}
</style>
</head>
<body>
<div id="pageTransition"></div>
<div class="toast" id="toast"></div>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <div class="chat-fullscreen">
            <!-- Animated Background Orbs -->
            <div class="bg-orbs">
                <div class="orb"></div>
                <div class="orb"></div>
                <div class="orb"></div>
                <div class="orb"></div>
            </div>

            <!-- Chat Header -->
            <div class="chat-header">
                <div class="chat-header-avatar" id="chatAvatar" onclick="avatarClickAnim(this)">🧠</div>
                <div class="chat-header-info">
                    <h4>المستشار النفسي الذكي</h4>
                    <p><span class="status-dot"></span> متصل · دعم نفسي ذكي على مدار الساعة</p>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="aiChatMessages">
                <div class="ai-welcome-box" id="aiWelcomeBox">
                    <div class="ai-welcome-logo">🧠</div>
                    <h5>أهلاً بك في فضاء الدعم النفسي</h5>
                    <p>أنا هنا للاستماع إليك ومساعدتك في تخفيف التوتر والقلق، ومشاركتك تمارين التنفس والتأمل المفيدة.</p>
                    <div style="font-size: 12px; color: rgba(167,139,250,.5); margin-bottom: 4px;">اقتراحات لبدء المحادثة:</div>
                    <div class="ai-quick-chips">
                        <button type="button" class="ai-chip" onclick="sendQuickMh('أشعر بالتوتر والقلق اليوم')">😰 أشعر بالتوتر</button>
                        <button type="button" class="ai-chip" onclick="sendQuickMh('كيف يمكنني تحسين جودة نومي؟')">😴 تحسين نومي</button>
                        <button type="button" class="ai-chip" onclick="sendQuickMh('تمرين تنفس سريع للاسترخاء')">💨 تمرين تنفس</button>
                        <button type="button" class="ai-chip" onclick="sendQuickMh('أفكار للتغلب على الأفكار السلبية')">💡 أفكار إيجابية</button>
                    </div>
                </div>
            </div>

            <!-- Input Area -->
            <div class="chat-input-area">
                <div class="chat-input-row">
                    <textarea id="aiChatInput" rows="1" placeholder="اكتب ما تشعر به هنا..." onkeydown="handleMhChatKey(event)" oninput="toggleSendPulse()"></textarea>
                    <button type="button" class="ai-send-btn" id="aiSendBtn" onclick="sendMhChatMessage()"><i class="fa-solid fa-paper-plane"></i></button>
                </div>
                <div class="chat-disclaimer">
                    ردود الذكاء الاصطناعي هي للدعم الإرشادي فقط ولا تغني عن استشارة الطبيب المختص.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// --- متغيرات الحالة لمحادثة الذكاء الاصطناعي (سَكينة) ---
let chatHistory = [];
let userAge = null;
let firstTopic = null;
let turnCount = 1;

// --- الوظيفة الرئيسية لإرسال الرسائل إلى سيرفر البايثون ---
async function sendMessageToAi(text) {
    if (!text.trim()) return;

    const chatContainer = document.getElementById('aiChatMessages');
    const inputField = document.getElementById('aiChatInput');
    const sendBtn = document.getElementById('aiSendBtn');
    const welcomeBox = document.getElementById('aiWelcomeBox');

    // إخفاء صندوق الترحيب عند بدء المحادثة
    if (welcomeBox) welcomeBox.style.display = 'none';

    // 1. إضافة رسالة المستخدم للواجهة
    appendMhMessage('user', text);
    inputField.value = '';
    toggleSendPulse();

    // ---- Particle burst animation on send ----
    spawnParticles(sendBtn);

    // 2. إظهار مؤشر الكتابة (النقاط المتحركة)
    const typingDiv = document.createElement('div');
    typingDiv.className = 'ai-msg ai typing-indicator-container';
    typingDiv.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';
    chatContainer.appendChild(typingDiv);
    chatContainer.scrollTop = chatContainer.scrollHeight;

    // 3. تعطيل الإدخال مؤقتاً
    inputField.disabled = true;
    sendBtn.disabled = true;

    try {
        // 4. طلب الرد من خادم البايثون (Port 3000)
        const response = await fetch('http://localhost:3000/api/mental-chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: text,
                history: chatHistory,
                age: userAge,
                turn_number: turnCount,
                first_topic: firstTopic
            })
        });

        const data = await response.json();

        if (response.ok) {
            // تحديث بيانات المحادثة من الرد
            userAge = data.age;
            firstTopic = data.first_topic;
            turnCount++;

            // تحديث السجل المحلي
            chatHistory.push({ role: "user", content: text });
            chatHistory.push({ role: "model", content: data.response });

            // إزالة مؤشر الكتابة وعرض رد سَكينة
            typingDiv.remove();
            appendMhMessage('ai', data.response);
        } else {
            throw new Error('Server Error');
        }
    } catch (error) {
        typingDiv.remove();
        appendMhMessage('ai', '⚠️ عذراً، سَكينة غير متصلة حالياً. تأكد من تشغيل سيرفر البايثون (app.py).');
    } finally {
        inputField.disabled = false;
        sendBtn.disabled = false;
        inputField.focus();
    }
}

// --- وظائف مساعدة للواجهة ---

// إرسال الرسالة عند الضغط على زر الإرسال
function sendMhChatMessage() {
    const val = document.getElementById('aiChatInput').value.trim();
    if (val) sendMessageToAi(val);
}

// إرسال الرسالة عند الضغط على الاختصارات السريعة
function sendQuickMh(text) {
    sendMessageToAi(text);
}

// التعامل مع زر Enter
function handleMhChatKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMhChatMessage();
    }
}

// إضافة فقاعة رسالة إلى شاشة المحادثة
function appendMhMessage(role, text) {
    const container = document.getElementById('aiChatMessages');
    const msgDiv = document.createElement('div');
    msgDiv.className = `ai-msg ${role}`;
    
    const now = new Date();
    const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    
    const wrapper = document.createElement('div');
    wrapper.style.display = 'flex';
    wrapper.style.flexDirection = 'column';
    
    const bubble = document.createElement('div');
    bubble.className = 'ai-msg-bubble';
    // تحويل السطور الجديدة إلى وسم <br> لعرضها بشكل صحيح
    bubble.innerHTML = text.includes('<br>') ? text : text.replace(/\n/g, '<br>'); 

    // --- Click ripple effect on each bubble ---
    bubble.addEventListener('click', function(e) {
        const rect = this.getBoundingClientRect();
        const ripple = document.createElement('span');
        ripple.className = 'ripple-effect';
        const size = Math.max(rect.width, rect.height);
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
        ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
        this.appendChild(ripple);
        ripple.addEventListener('animationend', () => ripple.remove());
    });
    
    const timeDiv = document.createElement('div');
    timeDiv.className = 'ai-msg-time';
    timeDiv.textContent = timeStr;
    
    wrapper.appendChild(bubble);
    wrapper.appendChild(timeDiv);
    msgDiv.appendChild(wrapper);
    
    container.appendChild(msgDiv);
    container.scrollTop = container.scrollHeight;
}

// ===== ANIMATIONS =====

// Avatar click animation — burst + rotate
function avatarClickAnim(el) {
    el.style.animation = 'none';
    el.offsetHeight; // trigger reflow
    el.style.animation = '';
    
    // Quick spin + scale
    el.style.transition = 'transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1)';
    el.style.transform = 'scale(1.25) rotate(15deg)';
    setTimeout(() => {
        el.style.transform = 'scale(1) rotate(0deg)';
        setTimeout(() => {
            el.style.transition = '';
        }, 400);
    }, 300);

    // Spawn particles around avatar
    spawnParticles(el);
}

// Spawn particle burst from an element
function spawnParticles(el) {
    const rect = el.getBoundingClientRect();
    const cx = rect.left + rect.width / 2;
    const cy = rect.top + rect.height / 2;
    const colors = ['#7c3aed', '#a78bfa', '#c084fc', '#818cf8', '#f0abfc', '#e9d5ff'];

    for (let i = 0; i < 10; i++) {
        const p = document.createElement('div');
        p.className = 'send-particle';
        p.style.position = 'fixed';
        p.style.left = cx + 'px';
        p.style.top = cy + 'px';
        p.style.background = colors[Math.floor(Math.random() * colors.length)];
        const angle = (Math.PI * 2 / 10) * i + (Math.random() * 0.5);
        const dist = 40 + Math.random() * 50;
        const px = Math.cos(angle) * dist;
        const py = Math.sin(angle) * dist;
        p.style.setProperty('--px', px + 'px');
        p.style.setProperty('--py', py + 'px');
        p.style.animation = `particleBurst 0.6s ease-out forwards`;
        p.style.width = (4 + Math.random() * 5) + 'px';
        p.style.height = p.style.width;
        document.body.appendChild(p);
        p.addEventListener('animationend', () => p.remove());
    }
}

// Toggle send button pulse when input has text
function toggleSendPulse() {
    const input = document.getElementById('aiChatInput');
    const btn = document.getElementById('aiSendBtn');
    if (input.value.trim().length > 0) {
        btn.classList.add('has-text');
    } else {
        btn.classList.remove('has-text');
    }
}

function showToast(msg) { 
    const t = document.getElementById('toast'); 
    t.textContent = msg; 
    t.classList.add('show'); 
    setTimeout(() => t.classList.remove('show'), 3000); 
}

function goTo(url) {
    if (window.DawakumUI) {
        DawakumUI.goTo(url);
    } else {
        document.getElementById('pageTransition').classList.add('active');
        setTimeout(() => location.href = url, 350);
    }
}

// ربط الحدث عند تحميل الصفحة لزر الإرسال (احتياطاً)
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('aiSendBtn');
    if (btn) {
        btn.onclick = sendMhChatMessage;
    }
});
</script>
</body>
</html>