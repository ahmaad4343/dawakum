<?php
// home.php — Main home page after login
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'home';
$userId     = (int) $user['id'];
$pdo        = getDB();

$unitsQ = $pdo->prepare('SELECT units_system FROM user_settings WHERE user_id = ?');
$unitsQ->execute([$userId]);
$useImperial = ($unitsQ->fetchColumn() === 'imperial');

/**
 * @param mixed $kg
 */
function home_fmt_weight($kg, bool $imperial): string {
    if ($kg === null || $kg === '') {
        return '—';
    }
    $v = (float) $kg;
    if ($imperial) {
        return number_format($v * 2.20462, 1) . ' lbs';
    }
    return $v . ' kg';
}

/** @param string|null $open @param string|null $close */
function home_pharmacy_open_now($open, $close, string $nowHi): bool {
    if (!$open || !$close) {
        return false;
    }
    $o = substr($open, 0, 5);
    $c = substr($close, 0, 5);
    if ($c <= $o) {
        return ($nowHi >= $o || $nowHi <= $c);
    }
    return ($nowHi >= $o && $nowHi <= $c);
}

// Greeting based on time
$hour = (int)date('G');
$greetingKey = $hour < 12 ? 'greeting_morning' : ($hour < 18 ? 'greeting_afternoon' : 'greeting_evening');
$greeting    = $hour < 12 ? 'صباح الخير' : ($hour < 18 ? 'مساء الخير' : 'مساء الخير');

// Latest health record (for quick summary)
$latestVitalQ = $pdo->prepare(
    'SELECT weight_kg, bmi, systolic_bp, heart_rate, record_date
     FROM health_records WHERE user_id = ? ORDER BY record_date DESC LIMIT 1'
);
$latestVitalQ->execute([$userId]);
$latestVital = $latestVitalQ->fetch();

// Today's mood check-in
$moodQ = $pdo->prepare(
    'SELECT mood_score FROM mental_checkins WHERE user_id = ? AND checkin_date = CURDATE()'
);
$moodQ->execute([$userId]);
$todayMood = $moodQ->fetchColumn();

// User AI session count
$aiCountQ = $pdo->prepare('SELECT COUNT(*) FROM ai_sessions WHERE user_id = ?');
$aiCountQ->execute([$userId]);
$aiCount = (int)$aiCountQ->fetchColumn();

// Favourite pharmacy count
$favCountQ = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
$favCountQ->execute([$userId]);
$favCount = (int)$favCountQ->fetchColumn();

// Recent health articles (all categories)
$articlesQ = $pdo->query(
    "SELECT id, title, category, summary, read_time, author, created_at
     FROM health_articles WHERE is_published = 1 ORDER BY created_at DESC LIMIT 6"
);
$articles = $articlesQ->fetchAll();

// Nearby open pharmacies (handles overnight hours in PHP — SQL BETWEEN misses those)
$pharmCand = $pdo->query(
    'SELECT name, address, rating, open_time, close_time FROM pharmacies
     WHERE is_active = 1 ORDER BY rating DESC LIMIT 24'
)->fetchAll();
$nowHi     = date('H:i');
$openPharms = [];
foreach ($pharmCand as $ph) {
    if (home_pharmacy_open_now($ph['open_time'], $ph['close_time'], $nowHi)) {
        $openPharms[] = $ph;
        if (count($openPharms) >= 3) {
            break;
        }
    }
}

// BMI category colour
$bmi      = $latestVital['bmi'] ?? null;
$bmiColor = '#0096c7';
if ($bmi) {
    if ($bmi < 18.5)     $bmiColor = '#3b82f6';
    elseif ($bmi < 25)   $bmiColor = '#22c55e';
    elseif ($bmi < 30)   $bmiColor = '#f97316';
    else                 $bmiColor = '#ef4444';
}

$catColors = [
    'mental'   => ['#7c3aed','#ede9fe','الصحة النفسية'],
    'physical' => ['#0096c7','#dbeafe','الصحة الجسدية'],
    'nutrition'=> ['#16a34a','#dcfce7','التغذية'],
    'general'  => ['#d97706','#fef9c3','صحة عامة'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>الرئيسية — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
/* Hero banner */
.hero.hero-banner-img{border-radius:var(--radius);padding:36px 40px;color:white;margin-bottom:24px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;top:-60px;right:-60px;width:280px;height:280px;
    border-radius:50%;background:rgba(255,255,255,.07);}
.hero::after{content:'';position:absolute;bottom:-80px;right:80px;width:200px;height:200px;
    border-radius:50%;background:rgba(255,255,255,.05);}
.hero-greeting{font-size:14px;font-weight:500;opacity:.85;margin-bottom:6px;}
.hero-name{font-family:'Space Grotesk',sans-serif;font-size:30px;font-weight:700;margin-bottom:8px;}
.hero-sub{font-size:14px;opacity:.8;margin-bottom:24px;line-height:1.6;}
.hero-actions{display:flex;gap:10px;flex-wrap:wrap;}
.hero-btn{padding:11px 22px;border-radius:12px;font-size:13px;font-weight:700;
    cursor:pointer;font-family:'DM Sans',sans-serif;transition:.25s;text-decoration:none;
    display:inline-flex;align-items:center;gap:8px;}
.hero-btn.primary{background:white;color:#0077b6;border:none;}
.hero-btn.primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.2);}
.hero-btn.outline{background:rgba(255,255,255,.15);color:white;border:1.5px solid rgba(255,255,255,.4);backdrop-filter:blur(6px);}
.hero-btn.outline:hover{background:rgba(255,255,255,.25);}

/* Quick stats strip */
.quick-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:28px;}
.qs-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:18px;display:flex;align-items:center;gap:12px;transition:.3s;cursor:default;}
.qs-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px);}
.qs-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.qs-val{font-family:'Space Grotesk',sans-serif;font-size:22px;font-weight:700;line-height:1;}
.qs-label{font-size:11px;color:var(--text-muted);margin-top:3px;}

/* Quick actions */
.actions-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-bottom:28px;}
.action-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:22px;
    text-align:center;cursor:pointer;transition:.3s;text-decoration:none;display:block;color:inherit;}
.action-card:hover{box-shadow:var(--shadow-md);transform:translateY(-3px);}
.action-icon{width:54px;height:54px;border-radius:16px;display:flex;align-items:center;justify-content:center;
    font-size:24px;margin:0 auto 12px;}
.action-title{font-family:'Space Grotesk',sans-serif;font-size:14px;font-weight:700;margin-bottom:4px;}
.action-sub{font-size:12px;color:var(--text-muted);}

/* Two-column layout */
.home-grid{display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;}

/* Articles */
.section-title{font-family:'Space Grotesk',sans-serif;font-size:1.125rem;font-weight:700;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.section-title a,.section-all-link{font-size:.9rem;font-weight:600;color:var(--primary);text-decoration:none;}
.section-all-link:hover,.section-title a:hover{text-decoration:underline;}
.article-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;
    margin-bottom:14px;transition:.3s;cursor:pointer;display:flex;gap:16px;align-items:flex-start;}
.article-card:hover{box-shadow:var(--shadow-md);transform:translateY(-3px);}
.articles-carousel{margin:0 -6px;padding:0 6px;}
.articles-track{
    display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;
    -webkit-overflow-scrolling:touch;padding-bottom:12px;overscroll-behavior-x:contain;
}
.articles-track::-webkit-scrollbar{height:6px;}
.articles-track::-webkit-scrollbar-thumb{background:rgba(0,150,199,.28);border-radius:6px;}
.article-card{flex:0 0 min(100%,380px);scroll-snap-align:start;min-width:min(100%,380px);}
.article-cat-dot{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;
    font-size:18px;flex-shrink:0;}
.article-title{font-family:'Space Grotesk',sans-serif;font-size:14px;font-weight:700;margin-bottom:4px;}
.article-summary{font-size:12px;color:var(--text-muted);line-height:1.55;margin-bottom:8px;}
.article-meta{display:flex;gap:10px;font-size:11px;color:var(--text-muted);}
.article-badge{display:inline-block;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;margin-bottom:6px;}

/* Sidebar cards */
.side-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;margin-bottom:16px;}
.side-card h4{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;margin-bottom:14px;}
.vitals-list .vrow{display:flex;justify-content:space-between;align-items:center;padding:9px 0;
    border-bottom:1px solid var(--border);}
.vitals-list .vrow:last-child{border:none;}
.vrow .vlabel{font-size:12px;color:var(--text-muted);display:flex;align-items:center;gap:6px;}
.vrow .vval{font-size:13px;font-weight:700;}
.pharm-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);}
.pharm-row:last-child{border:none;}
.pharm-dot{width:8px;height:8px;border-radius:50%;background:#22c55e;flex-shrink:0;}
.pharm-info{flex:1;}
.pharm-nm{font-size:13px;font-weight:600;}
.pharm-ad{font-size:11px;color:var(--text-muted);}

/* Mood check prompt */
.mood-prompt{background:linear-gradient(135deg,rgba(124,58,237,.06),rgba(167,139,250,.04));
    border:1px solid rgba(124,58,237,.15);border-radius:var(--radius);padding:20px;margin-bottom:16px;text-align:center;}
.mood-prompt h4{font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;margin-bottom:6px;}
.mood-prompt p{font-size:13px;color:var(--text-muted);margin-bottom:14px;}
.mood-emojis{display:flex;justify-content:center;gap:10px;margin-bottom:14px;}
.mood-emojis button{width:44px;height:44px;border-radius:50%;border:2px solid transparent;
    background:var(--surface2);font-size:22px;cursor:pointer;transition:.2s;}
.mood-emojis button:hover{transform:scale(1.2);border-color:rgba(124,58,237,.3);}
.mood-emojis button.sel{border-color:#7c3aed;background:rgba(124,58,237,.08);transform:scale(1.15);}

@media(max-width:1024px){.home-grid{grid-template-columns:1fr;}}
@media(max-width:600px){.hero{padding:24px 20px;}.hero-name{font-size:22px;}.actions-grid{grid-template-columns:1fr 1fr;}}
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
                <input type="text" id="globalSearch" data-i18n-placeholder="search_placeholder" placeholder="ابحث عن أدوية، مقالات…" onkeydown="if(event.key==='Enter')(window.DawakumUI?DawakumUI.goTo:goTo)('encyclopedia.php?q='+encodeURIComponent(this.value))">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="AI Assistant">
                    <i class="fa-solid fa-robot"></i>
                </a>
                <a href="pharmacies_map.php" class="icon-btn" data-link title="Pharmacy Map">
                    <i class="fa-solid fa-map-location-dot"></i>
                </a>
                <a href="settings.php" class="icon-btn" data-link title="Settings">
                    <i class="fa-solid fa-gear"></i>
                </a>
            </div>
        </header>

        <div class="page-content">

            <!-- Hero -->
            <div class="hero hero-banner-img">
                <div class="hero-greeting" data-i18n="<?= $greetingKey ?>"><?= $greeting ?> 👋</div>
                <div class="hero-name"><?= e($user['name']) ?></div>
                <div class="hero-sub">
                    <?php if ($todayMood): ?>
                        Today's mood: <?= ['','😢','😞','😟','😕','😐','🙂','😊','😁','🤩','🥳'][(int)$todayMood] ?> <?= $todayMood ?>/10 &nbsp;·&nbsp;
                    <?php endif; ?>
                    <?= date('l, F j, Y') ?>
                </div>
                <div class="hero-actions">
                    <a href="ai_assistant.php" class="hero-btn primary" data-link>
                        <i class="fa-solid fa-robot"></i> <span data-i18n="hero_ask_ai">Ask AI Assistant</span>
                    </a>
                    <a href="physical_health.php" class="hero-btn outline" data-link>
                        <i class="fa-solid fa-plus"></i> <span data-i18n="hero_log_vitals">Log Vitals</span>
                    </a>
                    <a href="pharmacies_map.php" class="hero-btn outline" data-link>
                        <i class="fa-solid fa-map-location-dot"></i> <span data-i18n="hero_find_pharmacy">Find Pharmacy</span>
                    </a>
                </div>
            </div>

            <!-- Quick stats -->
            <div class="quick-stats">
                <div class="qs-card">
                    <div class="qs-icon" style="background:#dbeafe">🤖</div>
                    <div><div class="qs-val"><?= $aiCount ?></div><div class="qs-label" data-i18n="ai_conversations">AI Conversations</div></div>
                </div>
                <div class="qs-card">
                    <div class="qs-icon" style="background:#dcfce7">❤️</div>
                    <div>
                        <div class="qs-val" style="color:<?= $bmiColor ?>"><?= $bmi ?? '—' ?></div>
                        <div class="qs-label" data-i18n="current_bmi">Current BMI</div>
                    </div>
                </div>
                <div class="qs-card">
                    <div class="qs-icon" style="background:#fef9c3">⭐</div>
                    <div><div class="qs-val"><?= $favCount ?></div><div class="qs-label" data-i18n="saved_pharmacies">Saved Pharmacies</div></div>
                </div>
                <div class="qs-card">
                    <div class="qs-icon" style="background:#ede9fe">😊</div>
                    <div>
                        <div class="qs-val" style="color:#7c3aed"><?= $todayMood ? $todayMood.'/10' : '—' ?></div>
                        <div class="qs-label" data-i18n="todays_mood">Today's Mood</div>
                    </div>
                </div>
            </div>

            <!-- Quick actions -->
            <div class="section-title" data-i18n="quick_actions">Quick Actions</div>
            <div class="actions-grid">
                <a href="ai_assistant.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#7c3aed22,#a855f722)">🤖</div>
                    <div class="action-title">المساعد الذكي</div>
                    <div class="action-sub">اسأل عن صحتك</div>
                </a>
                <a href="encyclopedia.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#0096c722,#00b4d822)">💊</div>
                    <div class="action-title">موسوعة الأدوية</div>
                    <div class="action-sub">ابحث عن الأدوية</div>
                </a>
                <a href="physical_health.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#ef444422,#f9731622)">❤️</div>
                    <div class="action-title">سجّل العلامات</div>
                    <div class="action-sub">ضغط، وزن، نبض</div>
                </a>
                <a href="mental_health.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#7c3aed22,#a78bfa22)">🧠</div>
                    <div class="action-title">تسجيل المزاج</div>
                    <div class="action-sub">متابعة يومية نفسية</div>
                </a>
                <a href="pharmacies_map.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#16a34a22,#22c55e22)">🗺️</div>
                    <div class="action-title">ابحث عن صيدلية</div>
                    <div class="action-sub">خريطة تفاعلية</div>
                </a>
                <a href="dashboard.php" class="action-card" data-link>
                    <div class="action-icon" style="background:linear-gradient(135deg,#d9770622,#eab30822)">📊</div>
                    <div class="action-title">لوحة التحكم</div>
                    <div class="action-sub">نظرة شاملة على صحتك</div>
                </a>
            </div>

            <!-- Main two-column -->
            <div class="home-grid">

                <!-- Articles -->
                <div>
                    <div class="section-title">
                        <span data-i18n="health_articles">Health Articles</span>
                        <a href="dashboard.php" class="section-all-link" data-link data-i18n="view_all">View all →</a>
                    </div>

                    <div class="articles-carousel">
                    <div class="articles-track" id="articlesTrack">
                    <?php if (empty($articles)): ?>
                    <?php
                    $defaultArts = [
                        ['فهم ضغط الدم', 'physical', 'تعرّف على قراءات الضغط والنطاقات الصحية.', '4 دقائق', 'د. سارة ك.'],
                        ['إدارة القلق اليومي', 'mental', 'تقنيات تنفس ويقظة ذهنية مدعومة بالأدلة.', '5 دقائق', 'د. علي م.'],
                        ['أفضل أطعمة لصحة القلب', 'nutrition', 'أوميغا 3 والألياف ونظام البحر المتوسط.', '6 دقائق', 'تحرير دواكم'],
                        ['النوم والمناعة', 'mental', 'لماذا 7–9 ساعات نوم هي أقوى عادة صحية.', '4 دقائق', 'د. لينا ر.'],
                    ];
                    foreach ($defaultArts as [$t, $cat, $sum, $rt, $auth]):
                        $ci = $catColors[$cat] ?? $catColors['general'];
                    ?>
                    <div class="article-card">
                        <div class="article-cat-dot" style="background:<?= $ci[1] ?>">
                            <?= $cat === 'mental' ? '🧠' : ($cat === 'physical' ? '❤️' : ($cat === 'nutrition' ? '🥗' : '📰')) ?>
                        </div>
                        <div>
                            <span class="article-badge" style="background:<?= $ci[1] ?>;color:<?= $ci[0] ?>"><?= $ci[2] ?></span>
                            <div class="article-title"><?= e($t) ?></div>
                            <div class="article-summary"><?= e($sum) ?></div>
                            <div class="article-meta">
                                <span><i class="fa-solid fa-clock"></i> <?= $rt ?></span>
                                <span><i class="fa-solid fa-user-doctor"></i> <?= e($auth) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php else: foreach ($articles as $art):
                        $cat = $art['category'];
                        $ci  = $catColors[$cat] ?? $catColors['general'];
                        $icon = $cat === 'mental' ? '🧠' : ($cat === 'physical' ? '❤️' : ($cat === 'nutrition' ? '🥗' : '📰'));
                    ?>
                    <div class="article-card" onclick="goTo('encyclopedia.php')">
                        <div class="article-cat-dot" style="background:<?= $ci[1] ?>"><?= $icon ?></div>
                        <div>
                            <span class="article-badge" style="background:<?= $ci[1] ?>;color:<?= $ci[0] ?>"><?= $ci[2] ?></span>
                            <div class="article-title"><?= e($art['title']) ?></div>
                            <div class="article-summary"><?= e($art['summary']) ?></div>
                            <div class="article-meta">
                                <span><i class="fa-solid fa-clock"></i> <?= (int)$art['read_time'] ?> دقيقة</span>
                                <span><i class="fa-solid fa-user-doctor"></i> <?= e($art['author']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                    </div>
                    </div>
                </div>

                <!-- Right sidebar -->
                <div>
                    <!-- Mood prompt (if not checked in today) -->
                    <?php if (!$todayMood): ?>
                    <div class="mood-prompt">
                        <h4 data-i18n="mood_prompt_title">How are you feeling today?</h4>
                        <p data-i18n="mood_prompt_sub">Log your mood for a full mental health picture</p>
                        <div class="mood-emojis" id="moodEmojis">
                            <?php
                            $emojis = ['😢'=>1,'😕'=>3,'😐'=>5,'🙂'=>7,'🤩'=>10];
                            foreach ($emojis as $em => $score): ?>
                            <button onclick="quickMood(<?= $score ?>,this)" title="<?= $score ?>/10"><?= $em ?></button>
                            <?php endforeach; ?>
                        </div>
                        <a href="mental_health.php" data-link style="display:inline-block;padding:9px 20px;border-radius:10px;background:linear-gradient(135deg,#7c3aed,#a855f7);color:white;text-decoration:none;font-size:13px;font-weight:700;">
                            <span data-i18n="full_checkin">Full Check-in</span>
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Latest vitals card -->
                    <div class="side-card">
                        <h4 data-i18n="latest_vitals">📋 Latest Vitals</h4>
                        <div class="vitals-list">
                            <div class="vrow">
                                <div class="vlabel"><i class="fa-solid fa-weight-scale" style="color:var(--primary)"></i>الوزن</div>
                                <div class="vval"><?= home_fmt_weight($latestVital['weight_kg'] ?? null, $useImperial) ?></div>
                            </div>
                            <div class="vrow">
                                <div class="vlabel"><i class="fa-solid fa-chart-simple" style="color:<?= $bmiColor ?>"></i>مؤشر كتلة الجسم</div>
                                <div class="vval" style="color:<?= $bmiColor ?>"><?= $bmi ?? '—' ?></div>
                            </div>
                            <div class="vrow">
                                <div class="vlabel"><i class="fa-solid fa-heart-pulse" style="color:#ef4444"></i>ضغط الدم</div>
                                <div class="vval"><?= $latestVital['systolic_bp'] ? $latestVital['systolic_bp'].'/'.$latestVital['diastolic_bp'].' mmHg' : '—' ?></div>
                            </div>
                            <div class="vrow">
                                <div class="vlabel"><i class="fa-solid fa-heart" style="color:#f97316"></i>معدل النبض</div>
                                <div class="vval"><?= $latestVital['heart_rate'] ? $latestVital['heart_rate'].' bpm' : '—' ?></div>
                            </div>
                        </div>
                        <a href="physical_health.php" data-link style="display:block;margin-top:12px;padding:9px;border-radius:10px;background:var(--surface2);font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;text-align:center;">
                            <?= $latestVital ? 'التقرير الكامل ←' : 'ابدأ المتابعة ←' ?>
                        </a>
                    </div>

                    <!-- Open pharmacies -->
                    <?php if (!empty($openPharms)): ?>
                    <div class="side-card">
                        <h4>🏥 مفتوحة قريباً</h4>
                        <?php foreach ($openPharms as $ph): ?>
                        <div class="pharm-row">
                            <div class="pharm-dot"></div>
                            <div class="pharm-info">
                                <div class="pharm-nm"><?= e($ph['name']) ?></div>
                                <div class="pharm-ad">⭐ <?= number_format($ph['rating'],1) ?> · <?= e($ph['address']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <a href="pharmacies_map.php" data-link style="display:block;margin-top:12px;padding:9px;border-radius:10px;background:var(--surface2);font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;text-align:center;">
                            عرض الكل على الخريطة ←
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- AI tip of the day -->
                    <div class="side-card" style="background:linear-gradient(135deg,rgba(124,58,237,.04),rgba(167,139,250,.03));border-color:rgba(124,58,237,.12);">
                        <h4 style="color:#7c3aed">🤖 نصيحة صحية من الذكاء الاصطناعي</h4>
                        <?php
                        $tips = [
                            'اشرب 8 أكواب ماء يومياً على الأقل. الجفاف الخفيف قد يقلل الأداء الذهني حتى 20%.',
                            'مشي 10 دقائق بعد الوجبات قد يخفض سكر الدم حتى 22% — مفيد لمقاومة الأنسولين.',
                            'ثبات مواعيد النوم والاستيقاظ أهم من مدة النوم الكلية للصحة على المدى الطويل.',
                            'التنفس العميق (4 ثوانٍ شهيق، حبس 4، زفير 6) يفعّل الجهاز اللاودي ويخفف القلق خلال دقائق.',
                            'الألياف في كل وجبة تبطئ امتصاص الجلوكوز وتطيل الشعور بالشبع.',
                        ];
                        echo '<p style="font-size:13px;color:var(--text-muted);line-height:1.65;">'.e($tips[date('N') % count($tips)]).'</p>';
                        ?>
                        <a href="ai_assistant.php" data-link style="display:block;margin-top:12px;padding:9px;border-radius:10px;background:rgba(124,58,237,.08);font-size:12px;font-weight:700;color:#7c3aed;text-decoration:none;text-align:center;">
                            اسأل الذكاء الاصطناعي ←
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Quick mood log (without leaving page)
async function quickMood(score, btn) {
    document.querySelectorAll('.mood-emojis button').forEach(b => b.classList.remove('sel'));
    btn.classList.add('sel');
    try {
        const res  = await fetch('api/health.php?type=mental', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ mood_score: score })
        });
        const data = await res.json();
        if (data.success) {
            document.querySelector('.mood-prompt').innerHTML =
                `<div style="font-size:32px">✅</div>
                 <h4 style="margin-top:8px">Mood logged!</h4>
                 <p>${['','Terrible','Bad','Poor','Low','Neutral','Okay','Good','Great','Excellent','Perfect!'][score]} · ${score}/10</p>`;
        }
    } catch(e) { console.error(e); }
}

function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
