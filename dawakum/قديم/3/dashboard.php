<?php
// dashboard.php — Personal health dashboard
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'dashboard';
$userId     = (int)$user['id'];
$pdo        = getDB();

$unitsQ = $pdo->prepare('SELECT units_system FROM user_settings WHERE user_id = ?');
$unitsQ->execute([$userId]);
$dashImperial = ($unitsQ->fetchColumn() === 'imperial');

function dash_fmt_weight($kg, $imperial) {
    if ($kg === null || $kg === '') {
        return '—';
    }
    $v = (float) $kg;
    return $imperial ? number_format($v * 2.20462, 1) . ' lbs' : $v . ' kg';
}

// ── Stats ─────────────────────────────────────────────────────
$aiChats = (int)$pdo->prepare(
    'SELECT COUNT(*) FROM ai_messages WHERE user_id = ? AND role = "user"'
)->execute([$userId]) ? $pdo->query(
    "SELECT COUNT(*) FROM ai_messages WHERE user_id = {$userId} AND role = 'user'"
)->fetchColumn() : 0;

// Use a single query approach for all stats
$statsQ = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM ai_messages   WHERE user_id = ? AND role = "user") AS ai_chats,
    (SELECT COUNT(*) FROM favorites     WHERE user_id = ?)                   AS fav_count,
    (SELECT COUNT(*) FROM health_records WHERE user_id = ?)                  AS health_logs,
    (SELECT COUNT(*) FROM mental_checkins WHERE user_id = ?)                 AS mood_logs'
);
$statsQ->execute([$userId, $userId, $userId, $userId]);
$stats = $statsQ->fetch();

// ── Latest health record ──────────────────────────────────────
$latestHealthQ = $pdo->prepare(
    'SELECT * FROM health_records WHERE user_id = ? ORDER BY record_date DESC LIMIT 1'
);
$latestHealthQ->execute([$userId]);
$latestHealth = $latestHealthQ->fetch();

// ── Last 7 days health records for chart ─────────────────────
$healthChartQ = $pdo->prepare(
    'SELECT record_date, weight_kg, systolic_bp, heart_rate
     FROM health_records WHERE user_id = ? AND record_date >= CURDATE() - INTERVAL 7 DAY
     ORDER BY record_date ASC'
);
$healthChartQ->execute([$userId]);
$healthChart = $healthChartQ->fetchAll();

// ── Last 7 mood check-ins for chart ──────────────────────────
$moodChartQ = $pdo->prepare(
    'SELECT checkin_date, mood_score, anxiety, sleep_hours
     FROM mental_checkins WHERE user_id = ? AND checkin_date >= CURDATE() - INTERVAL 7 DAY
     ORDER BY checkin_date ASC'
);
$moodChartQ->execute([$userId]);
$moodChart = $moodChartQ->fetchAll();

// ── Recent AI sessions ────────────────────────────────────────
$recentAiQ = $pdo->prepare(
    'SELECT title, updated_at FROM ai_sessions WHERE user_id = ? ORDER BY updated_at DESC LIMIT 4'
);
$recentAiQ->execute([$userId]);
$recentAi = $recentAiQ->fetchAll();

// ── Favourite pharmacies (quick access) ──────────────────────
$favQ = $pdo->prepare(
    'SELECT p.id, p.name, p.address, p.open_time, p.close_time, p.rating
     FROM favorites f JOIN pharmacies p ON p.id = f.pharmacy_id
     WHERE f.user_id = ? AND p.is_active = 1 ORDER BY f.created_at DESC LIMIT 3'
);
$favQ->execute([$userId]);
$favPharms = $favQ->fetchAll();

// ── Health score (simple formula) ────────────────────────────
$healthScore = 70; // base
if ($latestHealth) {
    if ($latestHealth['bmi'] && $latestHealth['bmi'] >= 18.5 && $latestHealth['bmi'] <= 24.9) $healthScore += 10;
    if ($latestHealth['systolic_bp'] && $latestHealth['systolic_bp'] <= 120) $healthScore += 10;
    if ($latestHealth['heart_rate']  && $latestHealth['heart_rate']  <= 80)  $healthScore += 5;
    $healthScore = min($healthScore, 99);
}
$latestMood = end($moodChart);
if ($latestMood && $latestMood['mood_score'] >= 7) $healthScore = min($healthScore + 5, 99);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dashboard — Dawakum</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:16px;margin-bottom:28px;}
.stat-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;display:flex;align-items:center;gap:14px;transition:all .3s;}
.stat-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px);}
.stat-icon{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
.stat-val{font-family:'Space Grotesk',sans-serif;font-size:28px;font-weight:700;color:var(--text);line-height:1;}
.stat-label{font-size:12px;color:var(--text-muted);margin-top:3px;}
.dash-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;}
.dash-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:24px;}
.dash-card h3{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;margin-bottom:4px;color:var(--text);}
.dash-card .sub{font-size:12px;color:var(--text-muted);margin-bottom:20px;}
.health-score-ring{width:120px;height:120px;margin:0 auto 16px;position:relative;}
.health-score-ring svg{transform:rotate(-90deg);}
.score-text{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;}
.score-num{font-family:'Space Grotesk',sans-serif;font-size:30px;font-weight:700;color:var(--text);}
.score-lab{font-size:10px;color:var(--text-muted);}
.metric-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);}
.metric-row:last-child{border:none;}
.metric-label{font-size:13px;color:var(--text-muted);display:flex;align-items:center;gap:8px;}
.metric-label i{width:18px;text-align:center;color:var(--primary);}
.metric-val{font-size:14px;font-weight:700;color:var(--text);}
.metric-val.good{color:#16a34a;}
.metric-val.warn{color:#d97706;}
.metric-val.na{color:var(--text-muted);font-weight:400;}
.ai-item{padding:10px 0;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;}
.ai-item:last-child{border:none;}
.ai-item-icon{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#7c3aed22,#a855f722);display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}
.ai-item-title{font-size:13px;font-weight:600;color:var(--text);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ai-item-time{font-size:11px;color:var(--text-muted);}
.pharm-item{padding:10px 0;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;}
.pharm-item:last-child{border:none;}
.pharm-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.pharm-dot.open{background:#22c55e;}
.pharm-dot.closed{background:#ef4444;}
.pharm-name{font-size:13px;font-weight:600;color:var(--text);}
.pharm-addr{font-size:11px;color:var(--text-muted);}
.chart-container{position:relative;height:180px;}
.full-row{grid-column:1/-1;}
@media(max-width:900px){.dash-grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div id="pageTransition"></div>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search…">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="AI Assistant"><i class="fa-solid fa-robot"></i></a>
                <a href="settings.php"     class="icon-btn" data-link title="Settings"><i class="fa-solid fa-gear"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
                <div>
                    <div class="page-title">👋 Welcome back, <?= e($user['name']) ?>!</div>
                    <div class="page-subtitle" style="margin:0">Here's your health overview for today — <?= date('l, F j') ?></div>
                </div>
                <a href="physical_health.php" data-link style="padding:10px 20px;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;text-decoration:none;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;">
                    <i class="fa-solid fa-plus"></i> Log Today
                </a>
            </div>

            <!-- Stats row -->
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#dbeafe,#bfdbfe)">🤖</div>
                    <div><div class="stat-val"><?= (int)$stats['ai_chats'] ?></div><div class="stat-label">AI Conversations</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#fef9c3,#fde68a)">⭐</div>
                    <div><div class="stat-val"><?= (int)$stats['fav_count'] ?></div><div class="stat-label">Saved Pharmacies</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#dcfce7,#bbf7d0)">❤️</div>
                    <div><div class="stat-val"><?= (int)$stats['health_logs'] ?></div><div class="stat-label">Health Logs</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#ede9fe,#ddd6fe)">🧠</div>
                    <div><div class="stat-val"><?= (int)$stats['mood_logs'] ?></div><div class="stat-label">Mood Check-ins</div></div>
                </div>
            </div>

            <!-- Main grid -->
            <div class="dash-grid">

                <!-- Health Score -->
                <div class="dash-card" style="text-align:center">
                    <h3>Health Score</h3>
                    <div class="sub">Based on your logged vitals & mood</div>
                    <div class="health-score-ring">
                        <svg viewBox="0 0 120 120" width="120" height="120">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="#e2e8f0" stroke-width="10"/>
                            <circle cx="60" cy="60" r="50" fill="none"
                                stroke="url(#scoreGrad)" stroke-width="10"
                                stroke-linecap="round"
                                stroke-dasharray="<?= round(314 * $healthScore / 100) ?> 314"/>
                            <defs>
                                <linearGradient id="scoreGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#00b4d8"/>
                                    <stop offset="100%" stop-color="#2ec4b6"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="score-text">
                            <div class="score-num"><?= $healthScore ?></div>
                            <div class="score-lab">/ 100</div>
                        </div>
                    </div>
                    <div style="font-size:13px;font-weight:600;color:<?= $healthScore >= 80 ? '#16a34a' : ($healthScore >= 60 ? '#d97706' : '#dc2626') ?>">
                        <?= $healthScore >= 80 ? '✅ Excellent' : ($healthScore >= 60 ? '⚠️ Good' : '❗ Needs Attention') ?>
                    </div>
                    <a href="physical_health.php" data-link style="display:block;margin-top:14px;padding:10px;border-radius:10px;background:var(--surface2);font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;">View Full Report →</a>
                </div>

                <!-- Latest Vitals -->
                <div class="dash-card">
                    <h3>Latest Vitals</h3>
                    <div class="sub"><?= $latestHealth ? 'Logged ' . date('M j', strtotime($latestHealth['record_date'])) : 'No records yet' ?></div>
                    <?php
                    $bmi = $latestHealth['bmi'] ?? null;
                    $bmiClass = $bmi ? ($bmi < 18.5 ? 'warn' : ($bmi <= 24.9 ? 'good' : 'warn')) : 'na';
                    $bpClass  = ($latestHealth['systolic_bp'] ?? 999) <= 120 ? 'good' : 'warn';
                    $hrClass  = ($latestHealth['heart_rate']  ?? 999) <= 80  ? 'good' : 'warn';
                    ?>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-weight-scale"></i>Weight</div>
                        <div class="metric-val <?= $latestHealth && $latestHealth['weight_kg'] ? 'good' : 'na' ?>">
                            <?= $latestHealth ? dash_fmt_weight($latestHealth['weight_kg'] ?? null, $dashImperial) : '—' ?>
                        </div>
                    </div>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-chart-simple"></i>BMI</div>
                        <div class="metric-val <?= $bmiClass ?>"><?= $bmi ? number_format($bmi, 1) : '—' ?></div>
                    </div>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-heart-pulse"></i>Blood Pressure</div>
                        <div class="metric-val <?= $latestHealth ? $bpClass : 'na' ?>">
                            <?= $latestHealth && $latestHealth['systolic_bp'] ? $latestHealth['systolic_bp'].'/'.$latestHealth['diastolic_bp'].' mmHg' : '—' ?>
                        </div>
                    </div>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-heart"></i>Heart Rate</div>
                        <div class="metric-val <?= $latestHealth ? $hrClass : 'na' ?>">
                            <?= $latestHealth && $latestHealth['heart_rate'] ? $latestHealth['heart_rate'].' bpm' : '—' ?>
                        </div>
                    </div>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-droplet"></i>Blood Sugar</div>
                        <div class="metric-val <?= $latestHealth && $latestHealth['blood_sugar'] ? 'good' : 'na' ?>">
                            <?= $latestHealth && $latestHealth['blood_sugar'] ? $latestHealth['blood_sugar'].' mg/dL' : '—' ?>
                        </div>
                    </div>
                    <div class="metric-row">
                        <div class="metric-label"><i class="fa-solid fa-brain" style="color:#7c3aed"></i>Mood Today</div>
                        <div class="metric-val <?= $latestMood ? ($latestMood['mood_score'] >= 7 ? 'good' : 'warn') : 'na' ?>">
                            <?= $latestMood ? $latestMood['mood_score'].'/10' : '—' ?>
                        </div>
                    </div>
                </div>

                <!-- Health chart -->
                <div class="dash-card full-row">
                    <h3>Weekly Health Trends</h3>
                    <div class="sub">Blood pressure & mood over the past 7 days</div>
                    <div class="chart-container">
                        <canvas id="healthChart"></canvas>
                    </div>
                </div>

                <!-- Recent AI chats -->
                <div class="dash-card">
                    <h3>Recent AI Conversations</h3>
                    <div class="sub">Your latest health queries</div>
                    <?php if (empty($recentAi)): ?>
                    <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px">No conversations yet</div>
                    <?php else: ?>
                    <?php foreach ($recentAi as $s): ?>
                    <div class="ai-item">
                        <div class="ai-item-icon">🤖</div>
                        <div class="ai-item-title" style="flex:1"><?= e($s['title']) ?></div>
                        <div class="ai-item-time"><?= timeAgo($s['updated_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="ai_assistant.php" data-link style="display:block;margin-top:14px;padding:10px;border-radius:10px;background:linear-gradient(135deg,#7c3aed11,#a855f711);font-size:12px;font-weight:700;color:#7c3aed;text-decoration:none;text-align:center;">
                        Start New Conversation →
                    </a>
                </div>

                <!-- Favourite pharmacies -->
                <div class="dash-card">
                    <h3>Favourite Pharmacies</h3>
                    <div class="sub">Quick access to your saved locations</div>
                    <?php if (empty($favPharms)): ?>
                    <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px">No favourites saved yet</div>
                    <?php else: ?>
                    <?php
                    $now = date('H:i');
                    foreach ($favPharms as $ph):
                        $o = substr($ph['open_time'],0,5);  $c = substr($ph['close_time'],0,5);
                        $open = ($c<=$o)?($now>=$o||$now<=$c):($now>=$o&&$now<=$c);
                    ?>
                    <div class="pharm-item">
                        <div class="pharm-dot <?= $open ? 'open' : 'closed' ?>"></div>
                        <div>
                            <div class="pharm-name"><?= e($ph['name']) ?></div>
                            <div class="pharm-addr"><?= e($ph['address']) ?> · ⭐ <?= number_format($ph['rating'],1) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="favorite_pharmacies.php" data-link style="display:block;margin-top:14px;padding:10px;border-radius:10px;background:var(--surface2);font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;text-align:center;">
                        View All Favourites →
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Health + Mood chart
const healthData = <?= json_encode(array_values($healthChart)) ?>;
const moodData   = <?= json_encode(array_values($moodChart))   ?>;

const allDates = [];
for (let i = 6; i >= 0; i--) {
    const d = new Date(); d.setDate(d.getDate() - i);
    allDates.push(d.toISOString().split('T')[0]);
}

const bpMap   = Object.fromEntries(healthData.map(r => [r.record_date, r.systolic_bp]));
const moodMap = Object.fromEntries(moodData.map(r => [r.checkin_date, r.mood_score]));

new Chart(document.getElementById('healthChart'), {
    type: 'line',
    data: {
        labels: allDates.map(d => new Date(d).toLocaleDateString('en', { weekday: 'short', month: 'short', day: 'numeric' })),
        datasets: [
            {
                label: 'Systolic BP (mmHg)',
                data: allDates.map(d => bpMap[d] ?? null),
                borderColor: '#0096c7', backgroundColor: 'rgba(0,150,199,.08)',
                tension: .4, fill: true, spanGaps: true, yAxisID: 'y',
            },
            {
                label: 'Mood Score (×12)',
                data: allDates.map(d => moodMap[d] ? moodMap[d] * 12 : null),
                borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,.06)',
                tension: .4, fill: true, spanGaps: true, yAxisID: 'y',
                borderDash: [4, 4],
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top', labels: { font: { family: 'DM Sans' } } } },
        scales: {
            y: { min: 40, max: 180, grid: { color: 'rgba(0,0,0,.04)' },
                 ticks: { font: { family: 'DM Sans', size: 11 } } },
            x: { grid: { display: false }, ticks: { font: { family: 'DM Sans', size: 11 } } }
        }
    }
});

function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
