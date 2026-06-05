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
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[]  = date('D', strtotime($d));
    $chartMood[]  = isset($checkinMap[$d]) ? (int)$checkinMap[$d]['mood_score']  : null;
    $chartAnx[]   = isset($checkinMap[$d]) ? (int)$checkinMap[$d]['anxiety']     : null;
    $chartSleep[] = isset($checkinMap[$d]) ? (float)$checkinMap[$d]['sleep_hours']: null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Mental Health — Dawakum</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
:root{--mh-primary:#7c3aed;--mh-light:#a78bfa;--mh-soft:#ede9fe;}
.mh-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:24px;}
.mh-stat{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;text-align:center;}
.mh-stat-icon{font-size:32px;margin-bottom:8px;}
.mh-stat-val{font-family:'Space Grotesk',sans-serif;font-size:28px;font-weight:700;color:var(--mh-primary);}
.mh-stat-label{font-size:12px;color:var(--text-muted);margin-top:2px;}
.checkin-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:28px;margin-bottom:24px;}
.checkin-card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px;}
.checkin-card .sub{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.mood-slider-wrap{margin-bottom:20px;}
.mood-slider-wrap label{display:block;font-size:13px;font-weight:600;margin-bottom:10px;color:var(--text);}
.mood-slider{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:linear-gradient(to right,#ef4444,#f97316,#eab308,#22c55e);outline:none;}
.mood-slider::-webkit-slider-thumb{-webkit-appearance:none;width:22px;height:22px;border-radius:50%;background:var(--mh-primary);cursor:pointer;box-shadow:0 2px 8px rgba(124,58,237,.4);}
.mood-emoji{font-size:36px;text-align:center;margin:6px 0;transition:.2s;}
.mood-label{text-align:center;font-size:13px;font-weight:600;color:var(--mh-primary);}
.sleep-input{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;outline:none;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);transition:.2s;}
.sleep-input:focus{border-color:var(--mh-primary);box-shadow:0 0 0 3px rgba(124,58,237,.1);}
.notes-input{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;outline:none;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);resize:vertical;min-height:80px;margin-top:14px;transition:.2s;}
.notes-input:focus{border-color:var(--mh-primary);box-shadow:0 0 0 3px rgba(124,58,237,.1);}
.save-btn{padding:12px 28px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--mh-primary),var(--mh-light));color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;margin-top:16px;}
.save-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(124,58,237,.3);}
.save-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.chart-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:24px;margin-bottom:24px;}
.chart-card h3{font-family:'Space Grotesk',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;}
.chart-wrap{height:200px;}
.articles-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;}
.article-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;transition:.3s;cursor:pointer;}
.article-card:hover{box-shadow:var(--shadow-md);transform:translateY(-3px);}
.article-tag{display:inline-block;padding:3px 10px;background:var(--mh-soft);color:var(--mh-primary);border-radius:10px;font-size:11px;font-weight:700;margin-bottom:10px;}
.article-title{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;margin-bottom:8px;color:var(--text);}
.article-summary{font-size:13px;color:var(--text-muted);line-height:1.55;}
.article-meta{display:flex;align-items:center;gap:8px;margin-top:12px;font-size:12px;color:var(--text-muted);}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:#7c3aed;color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;}
.toast.show{opacity:1;transform:translateY(0);}
.today-banner{background:linear-gradient(135deg,var(--mh-soft),rgba(167,139,250,.1));border:1px solid rgba(124,58,237,.15);border-radius:12px;padding:14px 18px;font-size:13px;color:var(--mh-primary);font-weight:600;display:flex;align-items:center;gap:10px;margin-bottom:16px;}
@media(max-width:800px){.mh-grid{grid-template-columns:1fr 1fr;}}

/* Mental Health Layout Grid & AI Chat */
.mh-main-layout{display:grid;grid-template-columns:1.1fr 0.9fr;gap:24px;margin-bottom:24px;align-items:start;}
@media(max-width:1024px){.mh-main-layout{grid-template-columns:1fr;}}
.mh-left-col{display:flex;flex-direction:column;}
.mh-right-col{display:flex;flex-direction:column;}

.ai-chat-card{background:white;border-radius:var(--radius);border:1px solid var(--border);display:flex;flex-direction:column;height:610px;overflow:hidden;box-shadow:var(--shadow-sm);}
.ai-chat-header{padding:16px 20px;border-bottom:1px solid var(--border);background:var(--surface2);display:flex;align-items:center;gap:12px;flex-shrink:0;}
.ai-chat-avatar{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--mh-primary),var(--mh-light));display:flex;align-items:center;justify-content:center;color:white;font-size:18px;box-shadow:0 4px 10px rgba(124,58,237,.15);}
.ai-chat-title h4{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;color:var(--text);margin:0;}
.ai-chat-title p{font-size:11px;color:var(--text-muted);margin:2px 0 0 0;}
.ai-chat-messages{flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;background:var(--surface2);}
.ai-chat-messages::-webkit-scrollbar{width:4px;}
.ai-chat-messages::-webkit-scrollbar-thumb{background:rgba(124,58,237,.2);border-radius:4px;}
.ai-msg{display:flex;gap:10px;max-width:85%;animation:msgIn .3s ease;}
.ai-msg.user{align-self:flex-end;flex-direction:row-reverse;}
.ai-msg-bubble{padding:10px 14px;border-radius:16px;font-size:13px;line-height:1.55;}
.ai-msg.ai .ai-msg-bubble{background:white;border:1px solid var(--border);border-bottom-left-radius:4px;color:var(--text);}
.ai-msg.user .ai-msg-bubble{background:linear-gradient(135deg,var(--mh-primary),var(--mh-light));color:white;border-bottom-right-radius:4px;}
.ai-chat-input-area{padding:14px 16px;background:white;border-top:1px solid var(--border);flex-shrink:0;}
.ai-chat-input-row{display:flex;align-items:center;gap:8px;background:var(--surface2);border:1.5px solid var(--border);border-radius:16px;padding:6px 10px;transition:.25s;}
.ai-chat-input-row:focus-within{border-color:var(--mh-primary);box-shadow:0 0 0 3px rgba(124,58,237,.1);}
#aiChatInput{border:none;outline:none;background:none;font-family:inherit;font-size:13px;color:var(--text);width:100%;resize:none;max-height:80px;line-height:1.4;}
.ai-send-btn{width:32px;height:32px;border-radius:50%;border:none;background:linear-gradient(135deg,var(--mh-primary),var(--mh-light));color:white;font-size:13px;cursor:pointer;transition:.2s;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
.ai-send-btn:hover{transform:scale(1.08);}
.ai-chat-disclaimer{font-size:10px;color:var(--text-muted);margin-top:6px;text-align:center;line-height:1.4;}
.ai-quick-chips{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;}
.ai-chip{padding:5px 10px;border-radius:12px;border:1px solid var(--border);background:white;font-size:11px;font-weight:600;cursor:pointer;color:var(--text-muted);transition:.2s;}
.ai-chip:hover{background:var(--mh-primary);border-color:var(--mh-primary);color:white;}
.ai-msg-time{font-size:9px;color:var(--text-muted);margin-top:3px;text-align:right;}
.ai-msg.user .ai-msg-time{text-align:left;}
.ai-welcome-box{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;text-align:center;padding:20px;gap:12px;color:var(--text);}
.ai-welcome-logo{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,var(--mh-primary),var(--mh-light));display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 6px 18px rgba(124,58,237,.2);color:white;}
.ai-welcome-box h5{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;}
.ai-welcome-box p{font-size:12px;color:var(--text-muted);max-width:260px;line-height:1.5;}

.typing-dots{display:flex;gap:4px;align-items:center;padding:10px 14px;background:white;border:1px solid var(--border);border-radius:16px;border-bottom-left-radius:4px;}
.typing-dots span{width:6px;height:6px;border-radius:50%;background:var(--mh-primary);animation:dot 1.2s ease infinite;}
.typing-dots span:nth-child(2){animation-delay:.2s;}
.typing-dots span:nth-child(3){animation-delay:.4s;}
@keyframes dot{0%,80%,100%{opacity:.3;transform:scale(.8)}40%{opacity:1;transform:scale(1)}}
</style>
</head>
<body>
<div id="pageTransition"></div>
<div class="toast" id="toast"></div>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-brain" style="color:#7c3aed"></i>
                <input type="text" placeholder="Mental Health Centre" readonly style="cursor:default">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="Ask AI"><i class="fa-solid fa-robot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_mental">🧠 Mental Health</div>
            <div class="page-subtitle">Track your mood, anxiety levels, and sleep · 30-day averages shown</div>

            <!-- 30-day averages -->
            <div class="mh-grid">
                <div class="mh-stat">
                    <div class="mh-stat-icon">😊</div>
                    <div class="mh-stat-val"><?= $avgs['avg_mood'] ?? '—' ?></div>
                    <div class="mh-stat-label">Avg Mood Score (30d)</div>
                </div>
                <div class="mh-stat">
                    <div class="mh-stat-icon">😰</div>
                    <div class="mh-stat-val"><?= $avgs['avg_anxiety'] ?? '—' ?></div>
                    <div class="mh-stat-label">Avg Anxiety Level (30d)</div>
                </div>
                <div class="mh-stat">
                    <div class="mh-stat-icon">😴</div>
                    <div class="mh-stat-val"><?= $avgs['avg_sleep'] ?? '—' ?></div>
                    <div class="mh-stat-label">Avg Sleep Hours (30d)</div>
                </div>
            </div>

            <div class="mh-main-layout">
                <!-- Left Column: Check-in & Trends -->
                <div class="mh-left-col">
                    <!-- Daily check-in -->
                    <div class="checkin-card">
                        <h3>📝 Daily Check-in</h3>
                        <div class="sub"><?= $todayCheckin ? 'You\'ve already checked in today — update below' : 'How are you feeling today? Log your mood and wellbeing.' ?></div>

                        <?php if ($todayCheckin): ?>
                        <div class="today-banner">
                            <i class="fa-solid fa-circle-check"></i>
                            Today's check-in: Mood <?= $todayCheckin['mood_score'] ?>/10 · Anxiety <?= $todayCheckin['anxiety'] ?? '—' ?>/10 · Sleep <?= $todayCheckin['sleep_hours'] ?? '—' ?>h
                        </div>
                        <?php endif; ?>

                        <div class="mood-slider-wrap">
                            <label>Mood Score: <strong id="moodVal"><?= $todayCheckin['mood_score'] ?? 7 ?>/10</strong></label>
                            <input type="range" class="mood-slider" id="moodSlider" min="1" max="10" value="<?= $todayCheckin['mood_score'] ?? 7 ?>" oninput="updateMood(this.value)">
                            <div class="mood-emoji" id="moodEmoji"><?= ['','😢','😞','😟','😕','😐','🙂','😊','😁','🤩','🥳'][($todayCheckin['mood_score'] ?? 7)] ?></div>
                            <div class="mood-label" id="moodLabelText"><?= ['','Terrible','Bad','Poor','Low','Neutral','Okay','Good','Great','Excellent','Perfect!'][($todayCheckin['mood_score'] ?? 7)] ?></div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px;">
                            <div>
                                <label style="font-size:13px;font-weight:600;display:block;margin-bottom:8px">Anxiety Level (1–10)</label>
                                <input class="sleep-input" type="number" id="anxietyScore" min="1" max="10" placeholder="e.g. 3" value="<?= $todayCheckin['anxiety'] ?? '' ?>">
                            </div>
                            <div>
                                <label style="font-size:13px;font-weight:600;display:block;margin-bottom:8px">Sleep Last Night (hours)</label>
                                <input class="sleep-input" type="number" id="sleepHours" min="0" max="24" step="0.5" placeholder="e.g. 7.5" value="<?= $todayCheckin['sleep_hours'] ?? '' ?>">
                            </div>
                        </div>
                        <textarea class="notes-input" id="checkinNotes" placeholder="Any notes about how you're feeling today? (optional)"><?= e($todayCheckin['notes'] ?? '') ?></textarea>
                        <br>
                        <button class="save-btn" id="checkinBtn" onclick="saveCheckin()">
                            <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px"></i>
                            <?= $todayCheckin ? 'Update Today\'s Check-in' : 'Save Today\'s Check-in' ?>
                        </button>
                    </div>

                    <!-- Mood trend chart -->
                    <div class="chart-card">
                        <h3>📈 7-Day Mood & Sleep Trends</h3>
                        <div class="chart-wrap"><canvas id="moodChart"></canvas></div>
                    </div>
                </div>

                <!-- Right Column: AI Mind Support Chat -->
                <div class="mh-right-col">
                    <div class="ai-chat-card">
                        <div class="ai-chat-header">
                            <div class="ai-chat-avatar">🧠</div>
                            <div class="ai-chat-title">
                                <h4>المستشار النفسي الذكي</h4>
                                <p>AI Mind Support · 24/7 Companion</p>
                            </div>
                        </div>
                        <div class="ai-chat-messages" id="aiChatMessages">
                            <div class="ai-welcome-box" id="aiWelcomeBox">
                                <div class="ai-welcome-logo">🧠</div>
                                <h5>أهلاً بك في فضاء الدعم النفسي</h5>
                                <p>أنا هنا للاستماع إليك ومساعدتك في تخفيف التوتر والقلق، ومشاركتك تمارين التنفس والتأمل المفيدة.</p>
                                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 6px;">اقتراحات لبدء المحادثة:</div>
                                <div class="ai-quick-chips">
                                    <button type="button" class="ai-chip" onclick="sendQuickMh('أشعر بالتوتر والقلق اليوم')">😰 أشعر بالتوتر</button>
                                    <button type="button" class="ai-chip" onclick="sendQuickMh('كيف يمكنني تحسين جودة نومي؟')">😴 تحسين نومي</button>
                                    <button type="button" class="ai-chip" onclick="sendQuickMh('تمرين تنفس سريع للاسترخاء')">💨 تمرين تنفس</button>
                                    <button type="button" class="ai-chip" onclick="sendQuickMh('أفكار للتغلب على الأفكار السلبية')">💡 أفكار إيجابية</button>
                                </div>
                            </div>
                        </div>
                        <div class="ai-chat-input-area">
                            <div class="ai-chat-input-row">
                                <textarea id="aiChatInput" rows="1" placeholder="اكتب ما تشعر به هنا..." onkeydown="handleMhChatKey(event)"></textarea>
                                <button type="button" class="ai-send-btn" id="aiSendBtn" onclick="sendMhChatMessage()"><i class="fa-solid fa-paper-plane"></i></button>
                            </div>
                            <div class="ai-chat-disclaimer">
                                ردود الذكاء الاصطناعي هي للدعم الإرشادي فقط ولا تغني عن استشارة الطبيب المختص.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mental health articles -->
            <?php if (!empty($articles)): ?>
            <div style="margin-bottom:16px">
                <div class="page-title" style="font-size:18px">📚 Mental Health Resources</div>
            </div>
            <div class="articles-grid">
                <?php foreach ($articles as $art): ?>
                <div class="article-card" onclick="openArticle(<?= $art['id'] ?>)">
                    <span class="article-tag">Mental Health</span>
                    <div class="article-title"><?= e($art['title']) ?></div>
                    <div class="article-summary"><?= e($art['summary']) ?></div>
                    <div class="article-meta">
                        <i class="fa-solid fa-clock"></i><?= (int)$art['read_time'] ?> min read
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Default articles when DB is empty -->
            <div class="articles-grid">
                <?php
                $defaultArts = [
                    ['Managing Daily Anxiety', '5 min read', 'Evidence-based techniques including box breathing, grounding, and cognitive reframing to reduce daily anxiety.'],
                    ['Better Sleep Hygiene',   '4 min read', 'Practical habits to improve sleep quality — consistent schedules, blue light limits, and relaxation techniques.'],
                    ['Mindfulness Basics',     '3 min read', 'Getting started with mindfulness meditation and why just 5 minutes a day can transform your mental health.'],
                    ['Stress & the Body',      '6 min read', 'How chronic stress affects your immune system, heart, and hormones — and what to do about it.'],
                ];
                foreach ($defaultArts as $a): ?>
                <div class="article-card">
                    <span class="article-tag">Mental Health</span>
                    <div class="article-title"><?= e($a[0]) ?></div>
                    <div class="article-summary"><?= e($a[2]) ?></div>
                    <div class="article-meta"><i class="fa-solid fa-clock"></i><?= e($a[1]) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
const moodEmojis  = ['','😢','😞','😟','😕','😐','🙂','😊','😁','🤩','🥳'];
const moodLabels  = ['','Terrible','Bad','Poor','Low','Neutral','Okay','Good','Great','Excellent','Perfect!'];

function updateMood(v) {
    document.getElementById('moodVal').textContent      = v + '/10';
    document.getElementById('moodEmoji').textContent    = moodEmojis[v];
    document.getElementById('moodLabelText').textContent = moodLabels[v];
}

async function saveCheckin() {
    const mood    = parseInt(document.getElementById('moodSlider').value);
    const anxiety = parseInt(document.getElementById('anxietyScore').value) || null;
    const sleep   = parseFloat(document.getElementById('sleepHours').value) || null;
    const notes   = document.getElementById('checkinNotes').value;
    const btn     = document.getElementById('checkinBtn');

    btn.disabled    = true;
    btn.textContent = 'Saving…';

    try {
        const res  = await fetch('api/health.php?type=mental', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ mood_score: mood, anxiety, sleep_hours: sleep, notes })
        });
        const data = await res.json();
        showToast(data.success ? '✅ Check-in saved!' : '❌ ' + (data.message || 'Error'));
        if (data.success) setTimeout(() => location.reload(), 1200);
    } catch { showToast('❌ Network error.'); }
    finally { btn.disabled = false; btn.textContent = 'Save Check-in'; }
}

// Chart
new Chart(document.getElementById('moodChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartDays) ?>,
        datasets: [
            {
                label: 'Mood',
                data: <?= json_encode($chartMood) ?>,
                borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,.08)',
                tension: .4, fill: true, spanGaps: true, pointRadius: 4,
            },
            {
                label: 'Sleep (h)',
                data: <?= json_encode($chartSleep) ?>,
                borderColor: '#2ec4b6', backgroundColor: 'rgba(46,196,182,.06)',
                tension: .4, fill: true, spanGaps: true, pointRadius: 4, borderDash: [4,3],
            },
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top', labels: { font: { family: 'DM Sans' } } } },
        scales: {
            y: { min: 0, max: 12, grid: { color: 'rgba(0,0,0,.04)' }, ticks: { font: { family: 'DM Sans' } } },
            x: { grid: { display: false }, ticks: { font: { family: 'DM Sans', size: 12 } } }
        }
    }
});

// AI Chat support simulation & message handling
function handleMhChatKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMhChatMessage();
    }
}

function sendQuickMh(text) {
    const welcomeBox = document.getElementById('aiWelcomeBox');
    if (welcomeBox) welcomeBox.style.display = 'none';
    
    appendMhMessage('user', text);
    simulateAiResponse(text);
}

function sendMhChatMessage() {
    const input = document.getElementById('aiChatInput');
    const text = input.value.trim();
    if (!text) return;
    
    input.value = '';
    
    const welcomeBox = document.getElementById('aiWelcomeBox');
    if (welcomeBox) welcomeBox.style.display = 'none';
    
    appendMhMessage('user', text);
    simulateAiResponse(text);
}

function appendMhMessage(role, text) {
    const container = document.getElementById('aiChatMessages');
    const msgDiv = document.createElement('div');
    msgDiv.className = `ai-msg ${role}`;
    
    const now = new Date();
    const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    
    // We create a wrapper block for bubble & time
    const wrapper = document.createElement('div');
    wrapper.style.display = 'flex';
    wrapper.style.flexDirection = 'column';
    
    const bubble = document.createElement('div');
    bubble.className = 'ai-msg-bubble';
    bubble.innerHTML = text; // use innerHTML to support list rendering & linebreaks
    wrapper.appendChild(bubble);
    
    const timeDiv = document.createElement('div');
    timeDiv.className = 'ai-msg-time';
    timeDiv.textContent = timeStr;
    wrapper.appendChild(timeDiv);
    
    msgDiv.appendChild(wrapper);
    
    container.appendChild(msgDiv);
    container.scrollTop = container.scrollHeight;
}

function simulateAiResponse(userText) {
    // Show typing indicator
    const container = document.getElementById('aiChatMessages');
    const indicatorDiv = document.createElement('div');
    indicatorDiv.className = 'ai-msg ai typing-indicator-container';
    indicatorDiv.innerHTML = `
        <div class="typing-dots">
            <span></span>
            <span></span>
            <span></span>
        </div>
    `;
    container.appendChild(indicatorDiv);
    container.scrollTop = container.scrollHeight;
    
    // Disable input during "thinking"
    const input = document.getElementById('aiChatInput');
    const sendBtn = document.getElementById('aiSendBtn');
    input.disabled = true;
    sendBtn.disabled = true;
    
    // Prepare responses
    let reply = "";
    const txt = userText.toLowerCase();
    
    if (txt.includes('توتر') || txt.includes('قلق') || txt.includes('stress') || txt.includes('anxiety')) {
        reply = "أنا متفهم تماماً لما تشعر به. التوتر أمر طبيعي ويمكن إدارته. دعنا نجرب تمرين التنفس الصندوقي: خذ شهيقاً لـ 4 ثوانٍ، احبس أنفاسك لـ 4 ثوانٍ، ثم اطلق زفيراً لـ 4 ثوانٍ. كرر هذا عدة مرات وستلاحظ تباطؤ نبضات قلبك تدريجياً وبداية الاسترخاء.";
    } else if (txt.includes('نوم') || txt.includes('sleep') || txt.includes('أرق')) {
        reply = "لتحسين جودة نومك والتغلب على الأرق، أنصحك بالتالي:<br>1. حدد موعد نوم واستيقاظ ثابت يومياً حتى في عطلة نهاية الأسبوع.<br>2. تجنب الشاشات الإلكترونية والضوء الأزرق قبل النوم بـ 60 دقيقة على الأقل.<br>3. احرص على أن تكون الغرفة مظلمة، هادئة، وبدرجة حرارة معتدلة ومائلة للبرودة.";
    } else if (txt.includes('تنفس') || txt.includes('breath') || txt.includes('استرخاء')) {
        reply = "إليك تمرين التنفس 4-7-8 الفعال جداً لتهدئة الجهاز العصبي:<br>1. استنشق الهواء بهدوء عبر الأنف لمدة 4 ثوانٍ.<br>2. احبس أنفاسك تماماً لمدة 7 ثوانٍ.<br>3. أخرج الزفير ببطء وعمق عبر الفم لمدة 8 ثوانٍ.<br>كرر هذه الدورة 4 مرات متتالية وستشعر بهدوء كبير.";
    } else if (txt.includes('سلب') || txt.includes('تفكي') || txt.includes('negative') || txt.includes('think')) {
        reply = "التفكير السلبي يمكن مواجهته بتقنية إعادة التأطير المعرفي. عندما تداهمك فكرة سلبية، اسأل نفسك: 'هل هذا الفكر مبني على حقائق ملموسة أم مجرد مشاعر عابرة؟' ثم اكتب 3 أشياء بسيطة تشعر بالامتنان لوجودها في حياتك اليوم لإعادة توجيه وعيك.";
    } else {
        reply = "أنا هنا للاستماع إليك ومساعدتك. صحتك النفسية هي أولويتنا. هل تود أن نشارك معاً تمريناً للاسترخاء أم تفضل الحديث عما يقلقك بحرية؟ (ملاحظة: يمكنك توصيل هذه الواجهة بأي نموذج لغة AI مخصص عن طريق استبدال هذا المحاكاة بطلب API حقيقي).";
    }
    
    // Simulate delay
    setTimeout(() => {
        // Remove typing indicator
        const indicators = container.getElementsByClassName('typing-indicator-container');
        while (indicators.length > 0) {
            indicators[0].parentNode.removeChild(indicators[0]);
        }
        
        appendMhMessage('ai', reply);
        
        input.disabled = false;
        sendBtn.disabled = false;
        input.focus();
    }, 1200);
}

function openArticle(id) { /* TODO: article detail modal */ }
function showToast(msg) { const t=document.getElementById('toast'); t.textContent=msg; t.classList.add('show'); setTimeout(()=>t.classList.remove('show'),3000); }
function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
