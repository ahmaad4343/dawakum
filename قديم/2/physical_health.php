<?php
// physical_health.php — Health condition cards + vitals tracker
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'physical';
$userId     = (int) $user['id'];
$pdo        = getDB();

$unitsQ = $pdo->prepare('SELECT units_system FROM user_settings WHERE user_id = ?');
$unitsQ->execute([$userId]);
$imperial = ($unitsQ->fetchColumn() === 'imperial');

$weightLabel = $imperial ? 'Weight (lbs)' : 'Weight (kg)';
$heightLabel = $imperial ? 'Height (in)' : 'Height (cm)';

// Last 7 days records
$recordsQ = $pdo->prepare(
    'SELECT * FROM health_records WHERE user_id = ?
     AND record_date >= CURDATE() - INTERVAL 6 DAY ORDER BY record_date ASC'
);
$recordsQ->execute([$userId]);
$records = $recordsQ->fetchAll();

// Today's record
$todayQ = $pdo->prepare('SELECT * FROM health_records WHERE user_id = ? AND record_date = CURDATE()');
$todayQ->execute([$userId]);
$today = $todayQ->fetch();

// 30-day averages
$avgQ = $pdo->prepare(
    'SELECT ROUND(AVG(weight_kg),1) AS avg_weight,
            ROUND(AVG(bmi),1) AS avg_bmi,
            ROUND(AVG(systolic_bp),0) AS avg_sys,
            ROUND(AVG(heart_rate),0) AS avg_hr
     FROM health_records WHERE user_id = ? AND record_date >= CURDATE() - INTERVAL 30 DAY'
);
$avgQ->execute([$userId]);
$avgs = $avgQ->fetch();

function bmiCategory(float $bmi): array {
    if ($bmi < 18.5) return ['Underweight', '#3b82f6'];
    if ($bmi < 25)   return ['Normal',      '#22c55e'];
    if ($bmi < 30)   return ['Overweight',  '#f97316'];
    return              ['Obese',           '#ef4444'];
}

$bmi = $avgs['avg_bmi'] ?? null;
$bmiInfo = $bmi ? bmiCategory((float)$bmi) : ['No Data', '#6b7a99'];

// Chart arrays (7 days)
$chartDays = $chartBP = $chartWeight = $chartHR = [];
$recordMap = array_column($records, null, 'record_date');
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[] = date('D', strtotime($d));
    $chartBP[]     = isset($recordMap[$d]) ? (int) $recordMap[$d]['systolic_bp'] : null;
    $wkg           = isset($recordMap[$d]) ? (float) $recordMap[$d]['weight_kg'] : null;
    $chartWeight[] = ($wkg !== null && $wkg > 0)
        ? ($imperial ? round($wkg * 2.20462, 1) : round($wkg, 1))
        : null;
    $chartHR[]     = isset($recordMap[$d]) ? (int) $recordMap[$d]['heart_rate']  : null;
}

$wDisplay = '';
$hDisplay = '';
if ($today) {
    if (!empty($today['weight_kg'])) {
        $wDisplay = $imperial
            ? (string) round((float) $today['weight_kg'] * 2.20462, 1)
            : (string) $today['weight_kg'];
    }
    if (!empty($today['height_cm'])) {
        $hDisplay = $imperial
            ? (string) round((float) $today['height_cm'] / 2.54, 1)
            : (string) $today['height_cm'];
    }
}
$weightChartLabel = $imperial ? 'Weight (lbs)' : 'Weight (kg)';

$phCards = [
    ['key' => 'obesity', 'icon' => '🏋️', 'gradient' => 'linear-gradient(135deg, #f59e0b, #ef4444)',
        'title_ar' => 'السمنة وإدارة الوزن', 'desc_ar' => 'سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة يومية.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Obesity & Weight Management',
        'desc_en' => 'Cause, 3-week diet, forbidden foods, workouts, tracking.', 'action_en' => 'Open full program'],
    ['key' => 'diabetes', 'icon' => '💉', 'gradient' => 'linear-gradient(135deg, #0096c7, #2ec4b6)',
        'title_ar' => 'السكري والتحكم بالجلوكوز', 'desc_ar' => 'استقرار السكر مع جداول غذائية وتمارين ومتابعة القراءات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Diabetes & Glycemic Control',
        'desc_en' => 'Stabilize glucose with diet, exercise, and daily log.', 'action_en' => 'Open full program'],
    ['key' => 'hypertension', 'icon' => '❤️', 'gradient' => 'linear-gradient(135deg, #3b82f6, #0077b6)',
        'title_ar' => 'ضغط الدم وحمية DASH', 'desc_ar' => 'خفض الضغط طبيعياً عبر DASH وتقليل الملح والتوتر.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Hypertension & DASH Diet',
        'desc_en' => 'Lower BP with DASH diet, low sodium, and cardio.', 'action_en' => 'Open full program'],
    ['key' => 'cholesterol', 'icon' => '🫀', 'gradient' => 'linear-gradient(135deg, #8b5cf6, #6366f1)',
        'title_ar' => 'ارتفاع الكوليسترول', 'desc_ar' => 'خفض LDL ورفع HDL عبر ألياف وأوميغا 3 وتمارين.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'High Cholesterol',
        'desc_en' => 'Lower LDL with fiber, omega-3, and activity.', 'action_en' => 'Open full program'],
    ['key' => 'anemia', 'icon' => '🥩', 'gradient' => 'linear-gradient(135deg, #ec4899, #f43f5e)',
        'title_ar' => 'فقر الدم (أنيميا)', 'desc_ar' => 'رفع الحديد والطاقة مع غذاء غني وفيتامين C.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Anemia',
        'desc_en' => 'Boost iron and energy with iron-rich meals.', 'action_en' => 'Open full program'],
    ['key' => 'reflux', 'icon' => '🤢', 'gradient' => 'linear-gradient(135deg, #f97316, #ea580c)',
        'title_ar' => 'حرقة المعدة وارتجاع المريء', 'desc_ar' => 'تهدئة المعدة وتجنب المحفزات مع غذاء لطيف.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'GERD & Heartburn',
        'desc_en' => 'Soothe reflux with gentle meals and trigger avoidance.', 'action_en' => 'Open full program'],
    ['key' => 'osteoporosis', 'icon' => '🦴', 'gradient' => 'linear-gradient(135deg, #14b8a6, #0d9488)',
        'title_ar' => 'هشاشة العظام', 'desc_ar' => 'تقوية العظام بالكالسيوم وفيتامين D وتمارين تحمل.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Osteoporosis',
        'desc_en' => 'Bone strength with calcium, vitamin D, weight-bearing exercise.', 'action_en' => 'Open full program'],
    ['key' => 'thyroid', 'icon' => '🦋', 'gradient' => 'linear-gradient(135deg, #a855f7, #7c3aed)',
        'title_ar' => 'اضطرابات الغدة الدرقية', 'desc_ar' => 'توازن هرموني عبر يود سليم، بروتين، ونوم منتظم.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Thyroid Disorders',
        'desc_en' => 'Hormonal balance with iodine-aware diet and rest.', 'action_en' => 'Open full program'],
    ['key' => 'migraine', 'icon' => '🤕', 'gradient' => 'linear-gradient(135deg, #6366f1, #4f46e5)',
        'title_ar' => 'الصداع النصفي والشقيقة', 'desc_ar' => 'تقليل النوبات عبر غذاء منتظم وتجنب المحفزات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Migraine & Headaches',
        'desc_en' => 'Fewer attacks with regular meals and trigger control.', 'action_en' => 'Open full program'],
    ['key' => 'arthritis', 'icon' => '🦵', 'gradient' => 'linear-gradient(135deg, #0ea5e9, #0284c7)',
        'title_ar' => 'التهاب المفاصل', 'desc_ar' => 'تخفيف الألم بالأطعمة المضادة للالتهاب وحركة لطيفة.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Arthritis & Joint Pain',
        'desc_en' => 'Ease pain with anti-inflammatory foods and gentle movement.', 'action_en' => 'Open full program'],
    ['key' => 'asthma', 'icon' => '🫁', 'gradient' => 'linear-gradient(135deg, #22d3ee, #0891b2)',
        'title_ar' => 'الربو وصحة الرئة', 'desc_ar' => 'تنفس أفضل عبر غذاء مضاد للالتهاب وتجنب المحفزات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Asthma & Lung Health',
        'desc_en' => 'Better breathing with anti-inflammatory nutrition.', 'action_en' => 'Open full program'],
    ['key' => 'fatty_liver', 'icon' => '🍃', 'gradient' => 'linear-gradient(135deg, #84cc16, #65a30d)',
        'title_ar' => 'الكبد الدهني', 'desc_ar' => 'تحسين وظائف الكبد بتقليل السكريات والدهون المكررة.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Fatty Liver (NAFLD)',
        'desc_en' => 'Support liver function with low sugar and healthy fats.', 'action_en' => 'Open full program'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Physical Health — Dawakum</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.ph-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:24px;}
.ph-stat{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:18px;text-align:center;}
.ph-stat-icon{font-size:28px;margin-bottom:6px;}
.ph-stat-val{font-family:'Space Grotesk',sans-serif;font-size:24px;font-weight:700;color:var(--primary);}
.ph-stat-label{font-size:12px;color:var(--text-muted);margin-top:2px;}
.log-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:28px;margin-bottom:24px;}
.log-card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px;}
.log-card .sub{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
.form-group label{display:block;font-size:13px;font-weight:600;color:var(--text);margin-bottom:7px;}
.form-group input{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;outline:none;font-family:'DM Sans',sans-serif;font-size:14px;transition:.2s;}
.form-group input:focus{border-color:var(--primary-light);box-shadow:0 0 0 3px rgba(0,180,216,.1);}
.save-btn{padding:12px 28px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;margin-top:16px;}
.save-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,150,199,.3);}
.save-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.chart-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:24px;margin-bottom:24px;}
.chart-card h3{font-family:'Space Grotesk',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;}
.chart-wrap{height:200px;}
.bmi-bar{height:10px;border-radius:5px;background:linear-gradient(to right,#3b82f6 25%,#22c55e 25% 50%,#f97316 50% 75%,#ef4444 75%);margin:10px 0;position:relative;}
.bmi-marker{position:absolute;width:3px;height:20px;background:#1a2744;border-radius:2px;top:-5px;transition:.4s;}
.bmi-labels{display:flex;justify-content:space-between;font-size:10px;color:var(--text-muted);}
.record-table table{width:100%;border-collapse:collapse;font-size:13px;}
.record-table th{text-align:left;padding:10px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:1px solid var(--border);}
.record-table td{padding:10px 12px;border-bottom:1px solid var(--border);}
.record-table tr:last-child td{border:none;}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:var(--primary);color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;}
.toast.show{opacity:1;transform:translateY(0);}
.today-banner{background:linear-gradient(135deg,rgba(0,180,216,.06),rgba(46,196,182,.04));border:1px solid rgba(0,180,216,.15);border-radius:12px;padding:14px 18px;font-size:13px;color:var(--primary);font-weight:600;display:flex;align-items:center;gap:10px;margin-bottom:16px;}

/* Health condition cards — 3D / glass / premium */
.guide-section{margin-bottom:32px;}
.guide-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;flex-wrap:wrap;gap:12px;}
.guide-title{font-family:'Space Grotesk',sans-serif;font-size:1.125rem;font-weight:700;display:flex;align-items:center;gap:10px;}
.guide-lang-switch{display:flex;background:var(--surface2);border:1.5px solid var(--border);border-radius:20px;padding:3px;gap:2px;}
.guide-lang-btn{border:none;background:transparent;padding:6px 14px;border-radius:16px;font-size:12px;font-weight:700;cursor:pointer;color:var(--text-muted);transition:0.2s;}
.guide-lang-btn.active{background:white;color:var(--primary);box-shadow:var(--shadow-sm);}

.guide-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:26px;perspective:1400px;}

/* base card — kept selectors that JS/markup rely on */
button.guide-card,.guide-card{
    width:100%;
    position:relative;
    display:flex;flex-direction:column;
    min-height:296px;
    padding:30px 26px 24px;
    border:1px solid rgba(255,255,255,0.7);
    border-radius:calc(var(--radius) + 6px);
    background:
        radial-gradient(120% 80% at 0% 0%, rgba(255,255,255,0.95), rgba(255,255,255,0.78) 55%, rgba(255,255,255,0.65) 100%);
    backdrop-filter:blur(14px);
    -webkit-backdrop-filter:blur(14px);
    cursor:pointer;overflow:hidden;
    text-align:start;font-family:inherit;font-size:inherit;color:inherit;
    appearance:none;-webkit-appearance:none;
    transform-style:preserve-3d;
    transform:perspective(1200px) rotateX(0) rotateY(0) translateZ(0);
    transition:transform .45s cubic-bezier(.2,.7,.2,1.2), box-shadow .35s ease, border-color .3s;
    box-shadow:
        0 1px 0 rgba(255,255,255,0.9) inset,
        0 12px 28px -16px rgba(15,32,80,0.18),
        0 4px 10px -6px rgba(15,32,80,0.10);
    z-index:1;
}
button.guide-card:focus-visible{outline:2px solid var(--primary-light);outline-offset:4px;}

/* aura halo bleeding the card gradient out (depth) */
.guide-card::after{
    content:'';position:absolute;inset:-2px;border-radius:inherit;padding:1.5px;
    background:var(--gradient);
    -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);
    -webkit-mask-composite:xor;mask-composite:exclude;
    opacity:.35;transition:opacity .35s;pointer-events:none;
}
.guide-card:hover::after{opacity:.9;}

/* top accent bar — gradient per card (color preserved via --gradient) */
.guide-card::before{
    content:'';position:absolute;top:0;left:0;right:0;height:6px;
    background:var(--gradient);
    border-top-left-radius:inherit;border-top-right-radius:inherit;
    box-shadow:0 6px 22px -6px currentColor;
    opacity:.95;
}

/* soft floating colored blob in the corner for 3D depth */
.guide-card-glow{
    position:absolute;top:-60px;inset-inline-end:-60px;
    width:200px;height:200px;border-radius:50%;
    background:var(--gradient);
    filter:blur(40px);opacity:.22;
    transition:opacity .4s, transform .6s ease;
    pointer-events:none;transform:translateZ(0);
}
.guide-card:hover .guide-card-glow{opacity:.42;transform:scale(1.15) translateZ(0);}

/* shine sweep (kept selector) */
.guide-card-shine{
    position:absolute;top:-50%;left:-50%;width:200%;height:200%;
    background:linear-gradient(105deg,transparent 40%,rgba(255,255,255,0.55) 50%,transparent 60%);
    transform:translateX(-100%) rotate(25deg);
    transition:transform .9s ease;pointer-events:none;z-index:2;
}
.guide-card:hover .guide-card-shine{transform:translateX(100%) rotate(25deg);}

.guide-card-icon,.guide-card-title,.guide-card-desc,.guide-card-tags,.guide-card-action,.guide-card-action i{pointer-events:none;position:relative;z-index:3;}

/* floating 3D icon orb with card gradient */
.guide-card-icon{
    font-size:32px;margin-bottom:16px;
    width:68px;height:68px;border-radius:20px;
    background:var(--gradient);
    color:#fff;
    display:flex;align-items:center;justify-content:center;
    transform:translateZ(40px);
    box-shadow:
        0 10px 22px -8px rgba(15,32,80,0.35),
        inset 0 2px 0 rgba(255,255,255,0.55),
        inset 0 -6px 12px rgba(0,0,0,0.12);
    transition:transform .5s cubic-bezier(.2,.7,.2,1.2);
    text-shadow:0 2px 6px rgba(0,0,0,0.18);
}
.guide-card:hover .guide-card-icon{transform:translateZ(60px) rotate(-6deg) scale(1.06);}

.guide-card-title{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:8px;color:var(--text);letter-spacing:-.01em;transform:translateZ(24px);}
.guide-card-desc{font-size:12.5px;color:var(--text-muted);line-height:1.6;flex-grow:1;margin-bottom:16px;transform:translateZ(14px);}

.guide-card-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px;transform:translateZ(18px);}
.guide-tag{
    font-size:10px;font-weight:700;padding:5px 11px;border-radius:20px;
    background:rgba(255,255,255,0.7);
    color:var(--primary);
    border:1px solid var(--border);
    backdrop-filter:blur(6px);
    box-shadow:0 2px 6px -3px rgba(15,32,80,0.18);
}

.guide-card-action{
    font-size:12.5px;font-weight:700;color:#fff;
    display:inline-flex;align-items:center;gap:8px;
    margin-top:auto;padding:9px 16px;border-radius:14px;
    background:var(--gradient);
    align-self:flex-start;
    box-shadow:0 8px 18px -8px rgba(15,32,80,0.45), inset 0 1px 0 rgba(255,255,255,0.4);
    transform:translateZ(30px);
    transition:transform .3s ease, box-shadow .3s ease;
}
.guide-card:hover .guide-card-action{transform:translateZ(46px) translateY(-2px);box-shadow:0 14px 26px -10px rgba(15,32,80,0.55), inset 0 1px 0 rgba(255,255,255,0.5);}
.guide-card-action i{transition:transform 0.25s;}
.guide-card:hover .guide-card-action i{transform:translateX(5px);}
html[dir="rtl"] .guide-card-action i{transform:scaleX(-1);}
html[dir="rtl"] .guide-card:hover .guide-card-action i{transform:scaleX(-1) translateX(5px);}

@media (prefers-reduced-motion: reduce){
    button.guide-card,.guide-card{transition:none;transform:none !important;}
    .guide-card-icon,.guide-card-action,.guide-card-title,.guide-card-desc,.guide-card-tags{transform:none !important;}
}

.vitals-section{margin-top:32px;}
.vitals-details{background:white;border-radius:var(--radius);border:1px solid var(--border);overflow:hidden;box-shadow:var(--shadow-sm);}
.vitals-details summary{padding:18px 24px;cursor:pointer;font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;color:var(--text);list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px;background:var(--surface2);}
.vitals-details summary::-webkit-details-marker{display:none;}
.vitals-details summary::after{content:'▼';font-size:11px;color:var(--primary);transition:transform .25s;}
.vitals-details[open] summary::after{transform:rotate(180deg);}
.vitals-details-inner{padding:0 24px 24px;}
.vitals-section-title{display:none;}

/* Modal Overlay & Container */
.modal-overlay{position:fixed;inset:0;background:rgba(26, 39, 68, 0.4);backdrop-filter:blur(6px);z-index:9999;display:none;align-items:center;justify-content:center;opacity:0;transition:opacity 0.3s ease;padding:16px;pointer-events:none;}
.modal-overlay.show{display:flex;opacity:1;pointer-events:auto;}
.guide-modal{background:white;border-radius:var(--radius);border:1px solid var(--border);width:100%;max-width:920px;max-height:90vh;display:flex;flex-direction:column;box-shadow:var(--shadow-lg);animation:modalIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);overflow:hidden;}
@keyframes modalIn{from{transform:translateY(24px) scale(0.96);opacity:0;}to{transform:translateY(0) scale(1);opacity:1;}}
.guide-modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:var(--surface2);position:relative;}
.guide-modal-title-area{display:flex;align-items:center;gap:12px;}
.guide-modal-icon{font-size:24px;width:40px;height:40px;border-radius:10px;background:white;display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-sm);}
.guide-modal-title{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;color:var(--text);}
.guide-modal-close{background:none;border:none;font-size:18px;color:var(--text-muted);cursor:pointer;padding:6px;border-radius:8px;transition:0.2s;display:flex;align-items:center;justify-content:center;}
.guide-modal-close:hover{background:rgba(239, 68, 68, 0.08);color:#ef4444;}
.guide-modal-body{padding:24px;overflow-y:auto;flex:1;}

/* Modal Navigation Tabs */
.guide-tabs{display:flex;border-bottom:2px solid var(--border);margin-bottom:20px;gap:4px;overflow-x:auto;flex-wrap:nowrap;padding-bottom:2px;}
.guide-tabs::-webkit-scrollbar{height:4px;}
.guide-tab-btn{border:none;background:transparent;padding:10px 14px;font-size:12px;font-weight:700;cursor:pointer;color:var(--text-muted);position:relative;transition:0.2s;font-family:inherit;white-space:nowrap;flex-shrink:0;}
.guide-tab-btn.active{color:var(--primary);}
.guide-tab-btn.active::after{content:'';position:absolute;bottom:-2px;left:0;width:100%;height:2px;background:var(--primary);border-radius:2px;}
.guide-tab-pane{display:none;}
.guide-tab-pane.active{display:block;}
.cause-box{padding:18px 20px;background:linear-gradient(135deg,rgba(0,180,216,.06),rgba(46,196,182,.04));border:1px solid rgba(0,150,199,.15);border-radius:12px;font-size:14px;line-height:1.7;color:var(--text);}
.cause-box strong{color:var(--primary);display:block;margin-bottom:8px;font-size:13px;}
.forbidden-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;}
.forbidden-item{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;background:rgba(239,68,68,.04);border:1px solid rgba(239,68,68,.12);border-radius:12px;font-size:13px;line-height:1.5;}
.forbidden-item i{color:#ef4444;margin-top:2px;flex-shrink:0;}
.week-badge{display:inline-block;padding:4px 12px;background:var(--surface2);border-radius:20px;font-size:11px;font-weight:700;color:var(--primary);margin-bottom:12px;}
.track-table{width:100%;border-collapse:collapse;font-size:12px;}
.track-table th{background:var(--surface2);padding:10px 8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);border-bottom:2px solid var(--border);}
.track-table td{padding:8px;border-bottom:1px solid var(--border);}
.track-table input,.track-table select{width:100%;padding:6px 8px;border:1.5px solid var(--border);border-radius:8px;font-size:12px;font-family:inherit;}
.track-actions{display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;}
.track-btn{padding:8px 16px;border:none;border-radius:10px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;transition:.2s;}
.track-btn-primary{background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;}
.track-btn-ghost{background:var(--surface2);color:var(--text-muted);border:1px solid var(--border);}

/* Weekly Schedule table & lists */
.diet-table-wrap{overflow-x:auto;}
.diet-table{width:100%;border-collapse:collapse;margin-top:8px;}
.diet-table th{background:var(--surface2);font-weight:700;font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.8px;padding:12px 16px;text-align:left;border-bottom:2px solid var(--border);}
html[dir="rtl"] .diet-table th{text-align:right;}
.diet-table td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:13px;line-height:1.6;color:var(--text);vertical-align:top;}
.diet-table tr:hover td{background:rgba(0, 150, 199, 0.015);}
.diet-day-col{font-weight:700;color:var(--primary);width:110px;}
.meal-block{margin-bottom:6px;}
.meal-block strong{font-weight:600;color:var(--primary);}

.workout-list, .advice-list{list-style:none;padding:0;}
.workout-item, .advice-item{display:flex;gap:12px;padding:12px 16px;background:var(--surface2);border-radius:12px;margin-bottom:10px;border:1px solid var(--border);font-size:13px;line-height:1.6;}
.workout-item i, .advice-item i{color:var(--primary);font-size:14px;margin-top:3px;}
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
                <i class="fa-solid fa-heart-pulse" style="color:var(--primary)"></i>
                <input type="text" placeholder="Physical Health Tracker" readonly style="cursor:default">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="Ask AI"><i class="fa-solid fa-robot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_physical">❤️ Physical Health</div>
            <div class="page-subtitle" id="pageSubtitle">برامج صحية لكل حالة — سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة</div>

            <!-- Health condition cards -->
            <div class="guide-section">
                <div class="guide-header">
                    <div class="guide-title">
                        <span style="font-size: 22px;">🥗</span>
                        <span id="sectionTitle">البرامج الصحية للحالات المرضية</span>
                    </div>
                    <div class="guide-lang-switch">
                        <button type="button" class="guide-lang-btn active" id="btnAr" onclick="setGuideLang('ar')">عربي</button>
                        <button type="button" class="guide-lang-btn" id="btnEn" onclick="setGuideLang('en')">EN</button>
                    </div>
                </div>

                <div class="guide-grid" id="guideGrid">
                    <?php foreach ($phCards as $card): ?>
                    <button type="button" class="guide-card ph-card" style="--gradient:<?= e($card['gradient']) ?>"
                         data-key="<?= e($card['key']) ?>"
                         aria-label="<?= e($card['title_ar']) ?>">
                        <div class="guide-card-glow"></div>
                        <div class="guide-card-shine"></div>
                        <div class="guide-card-icon"><?= $card['icon'] ?></div>
                        <div class="guide-card-title ph-card-title"
                             data-ar="<?= e($card['title_ar']) ?>"
                             data-en="<?= e($card['title_en']) ?>"><?= e($card['title_ar']) ?></div>
                        <div class="guide-card-desc ph-card-desc"
                             data-ar="<?= e($card['desc_ar']) ?>"
                             data-en="<?= e($card['desc_en']) ?>"><?= e($card['desc_ar']) ?></div>
                        <div class="guide-card-tags ph-card-tags">
                            <span class="guide-tag ph-tag" data-ar="3 أسابيع" data-en="3 weeks">3 أسابيع</span>
                            <span class="guide-tag ph-tag" data-ar="ممنوعات" data-en="Forbidden">ممنوعات</span>
                            <span class="guide-tag ph-tag" data-ar="تمارين" data-en="Workouts">تمارين</span>
                            <span class="guide-tag ph-tag" data-ar="متابعة" data-en="Tracking">متابعة</span>
                        </div>
                        <div class="guide-card-action">
                            <span class="ph-card-action"
                                  data-ar="<?= e($card['action_ar']) ?>"
                                  data-en="<?= e($card['action_en']) ?>"><?= e($card['action_ar']) ?></span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Detail Modal -->
            <div id="guideModalOverlay" class="modal-overlay" onclick="closeGuideModal(event)">
                <div class="guide-modal" onclick="event.stopPropagation()">
                    <div class="guide-modal-header">
                        <div class="guide-modal-title-area">
                            <div class="guide-modal-icon" id="modalIcon">🥗</div>
                            <div class="guide-modal-title" id="modalTitle">Diet Plan</div>
                        </div>
                        <button type="button" class="guide-modal-close" onclick="closeGuideModal(event)">✕</button>
                    </div>
                    <div class="guide-modal-body">
                        <div class="guide-tabs" id="guideTabs"></div>

                        <div id="tabPaneCause" class="guide-tab-pane active">
                            <div class="cause-box" id="causeBox"></div>
                        </div>
                        <div id="tabPaneWeek1" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge1"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th id="thDay">اليوم</th><th id="thDiet">الوجبات</th></tr></thead><tbody id="dietWeek1"></tbody></table></div>
                        </div>
                        <div id="tabPaneWeek2" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge2"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th class="thDayClone">اليوم</th><th class="thDietClone">الوجبات</th></tr></thead><tbody id="dietWeek2"></tbody></table></div>
                        </div>
                        <div id="tabPaneWeek3" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge3"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th class="thDayClone">اليوم</th><th class="thDietClone">الوجبات</th></tr></thead><tbody id="dietWeek3"></tbody></table></div>
                        </div>
                        <div id="tabPaneForbidden" class="guide-tab-pane">
                            <div class="forbidden-grid" id="forbiddenGrid"></div>
                        </div>
                        <div id="tabPaneWorkout" class="guide-tab-pane">
                            <ul class="workout-list" id="workoutList"></ul>
                        </div>
                        <div id="tabPaneTrack" class="guide-tab-pane">
                            <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px" id="trackHint"></p>
                            <div class="diet-table-wrap">
                                <table class="track-table">
                                    <thead><tr id="trackHead"></tr></thead>
                                    <tbody id="trackBody"></tbody>
                                </table>
                            </div>
                            <div class="track-actions">
                                <button type="button" class="track-btn track-btn-primary" id="trackAddRow" onclick="addTrackRow()"></button>
                                <button type="button" class="track-btn track-btn-ghost" id="trackSaveBtn" onclick="saveTrackData()"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="vitals-section">
            <details class="vitals-details">
                <summary><span><i class="fa-solid fa-chart-line" style="color:var(--primary);margin-right:8px"></i> <span id="vitalsSectionTitle">تسجيل العلامات الحيوية (اختياري)</span></span></summary>
                <div class="vitals-details-inner">
            <div class="log-card" style="margin-bottom:16px;border:none;box-shadow:none;padding:20px 0 0">
                <h3>📋 Log Today's Vitals</h3>
                <div class="sub"><?= $today ? 'Today\'s record exists — update below to overwrite' : 'Enter your measurements for today, ' . date('F j, Y') ?></div>

                <?php if ($today): ?>
                <div class="today-banner">
                    <i class="fa-solid fa-circle-check"></i>
                    Today: <?= $today['weight_kg'] ? ($imperial ? round((float)$today['weight_kg']*2.20462,1).' lbs' : $today['weight_kg'].' kg') : '—' ?> · BMI <?= $today['bmi'] ?? '—' ?> · BP <?= ($today['systolic_bp'] ? $today['systolic_bp'].'/'.$today['diastolic_bp'].' mmHg' : '—') ?> · HR <?= $today['heart_rate'] ?? '—' ?> bpm
                </div>
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group"><label><?= e($weightLabel) ?></label><input type="number" id="weight" step="0.1" placeholder="<?= $imperial ? 'e.g. 165' : 'e.g. 75.5' ?>" value="<?= e($wDisplay) ?>"></div>
                    <div class="form-group"><label><?= e($heightLabel) ?></label><input type="number" id="height" step="0.1" placeholder="<?= $imperial ? 'e.g. 69' : 'e.g. 175' ?>" value="<?= e($hDisplay) ?>"></div>
                    <div class="form-group"><label>Systolic BP (mmHg)</label><input type="number" id="sysbt" placeholder="e.g. 120" value="<?= $today['systolic_bp'] ?? '' ?>"></div>
                    <div class="form-group"><label>Diastolic BP (mmHg)</label><input type="number" id="diabp" placeholder="e.g. 80" value="<?= $today['diastolic_bp'] ?? '' ?>"></div>
                    <div class="form-group"><label>Heart Rate (bpm)</label><input type="number" id="hr" placeholder="e.g. 72" value="<?= $today['heart_rate'] ?? '' ?>"></div>
                    <div class="form-group"><label>Blood Sugar (mg/dL)</label><input type="number" id="sugar" step="0.1" placeholder="e.g. 95" value="<?= $today['blood_sugar'] ?? '' ?>"></div>
                </div>
                <div class="form-group" style="margin-top:4px"><label>Notes</label><input type="text" id="notes" placeholder="Any notes…" value="<?= e($today['notes'] ?? '') ?>"></div>

                <!-- Live BMI calculator -->
                <div id="bmiPreview" style="display:none;margin-top:12px;padding:12px 16px;background:var(--surface2);border-radius:10px;font-size:13px;font-weight:600;color:var(--text)">
                    Calculated BMI: <span id="bmiCalc" style="color:var(--primary)"></span>
                </div>

                <button class="save-btn" id="saveBtn" onclick="saveVitals()">
                    <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px"></i>
                    <?= $today ? 'Update Record' : 'Save Today\'s Vitals' ?>
                </button>
            </div>

            <!-- Trends chart -->
            <div class="chart-card">
                <h3>📈 7-Day Vitals Trends</h3>
                <div class="chart-wrap"><canvas id="vitalsChart"></canvas></div>
            </div>

            <!-- History table -->
            <?php if (!empty($records)): ?>
            <div class="log-card record-table">
                <h3>📅 Recent Records</h3>
                <table>
                    <thead><tr><th>Date</th><th>Weight</th><th>BMI</th><th>BP</th><th>Heart Rate</th><th>Sugar</th></tr></thead>
                    <tbody>
                    <?php foreach (array_reverse($records) as $r): ?>
                    <tr>
                        <td><?= date('M j', strtotime($r['record_date'])) ?></td>
                        <td><?= $r['weight_kg'] ? ($imperial ? number_format((float)$r['weight_kg']*2.20462,1).' lbs' : $r['weight_kg'].' kg') : '—' ?></td>
                        <td><?= $r['bmi'] ?? '—' ?></td>
                        <td><?= $r['systolic_bp'] ? $r['systolic_bp'].'/'.$r['diastolic_bp'] : '—' ?></td>
                        <td><?= $r['heart_rate'] ? $r['heart_rate'].' bpm' : '—' ?></td>
                        <td><?= $r['blood_sugar'] ? $r['blood_sugar'].' mg/dL' : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
                </div>
            </details>
            </div>

        </div>
    </div>
</div>

<?php $phGuidesJsPath = __DIR__ . '/assets/physical-guides-data.js'; ?>
<script>
<?php if (is_readable($phGuidesJsPath)) { readfile($phGuidesJsPath); } ?>
</script>
<script>
const IMPERIAL = <?= $imperial ? 'true' : 'false' ?>;
const guidesData = window.PHYSICAL_GUIDES || (typeof PHYSICAL_GUIDES !== 'undefined' ? PHYSICAL_GUIDES : {});
const GUIDE_KEYS = ['obesity','diabetes','hypertension','cholesterol','anemia','reflux','osteoporosis','thyroid','migraine','arthritis','asthma','fatty_liver'];
let currentGuideLang = 'ar';
let activeGuideKey = 'obesity';

const UI_LABELS = {
    ar: {
        section: 'البرامج الصحية للحالات المرضية',
        subtitle: 'برامج صحية لكل حالة — سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة',
        vitals: 'تسجيل العلامات الحيوية (اختياري)',
        tags: ['3 أسابيع','ممنوعات','تمارين','متابعة'],
        tabs: { cause:'السبب', w1:'الأسبوع 1', w2:'الأسبوع 2', w3:'الأسبوع 3', forbidden:'ممنوعات', workout:'تمارين', track:'متابعة' },
        causeLbl: 'أسباب الحالة وعوامل الخطر:',
        week1: 'الأسبوع الأول', week2: 'الأسبوع الثاني', week3: 'الأسبوع الثالث',
        thDay: 'اليوم', thDiet: 'الوجبات',
        trackHint: 'سجّل قياساتك يومياً — تُحفظ محلياً في متصفحك.',
        trackAdd: '+ إضافة صف', trackSave: 'حفظ المتابعة'
    },
    en: {
        section: 'Health Programs by Condition',
        subtitle: 'Programs per condition — cause, 3-week diet, forbidden, exercise, tracking',
        vitals: 'Log Your Vitals (optional)',
        tags: ['3 weeks','Forbidden','Workouts','Tracking'],
        tabs: { cause:'Cause', w1:'Week 1', w2:'Week 2', w3:'Week 3', forbidden:'Forbidden', workout:'Exercise', track:'Tracking' },
        causeLbl: 'Causes & risk factors:',
        week1: 'Week 1', week2: 'Week 2', week3: 'Week 3',
        thDay: 'Day', thDiet: 'Meals',
        trackHint: 'Log daily — saved locally in your browser.',
        trackAdd: '+ Add row', trackSave: 'Save tracking'
    }
};

function renderGuideCards() {
    const lang = currentGuideLang;
    document.querySelectorAll('.ph-card-title').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-card-desc').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-card-action').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-tag').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
}

function buildGuideTabs() {
    const tabsEl = document.getElementById('guideTabs');
    if (!tabsEl) return;
    const L = UI_LABELS[currentGuideLang].tabs;
    const tabs = [
        ['cause', L.cause], ['week1', L.w1], ['week2', L.w2], ['week3', L.w3],
        ['forbidden', L.forbidden], ['workout', L.workout], ['track', L.track]
    ];
    tabsEl.innerHTML = tabs.map(([id, lbl], i) =>
        `<button type="button" class="guide-tab-btn${i===0?' active':''}" data-tab="${id}" onclick="setGuideTab('${id}')">${lbl}</button>`
    ).join('');
}

function fillDietWeek(tbodyId, days) {
    const tb = document.getElementById(tbodyId);
    if (!tb || !Array.isArray(days)) return;
    tb.innerHTML = '';
    days.forEach(d => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td class="diet-day-col">${d.day}</td><td>${d.meal}</td>`;
        tb.appendChild(tr);
    });
}

function loadTrackData(key) {
    try { return JSON.parse(localStorage.getItem('dawakum_track_' + key) || '[]'); }
    catch(e) { return []; }
}

function renderTrackTable(key) {
    const item = guidesData[key];
    if (!item || !item[currentGuideLang]) return;
    const d = item[currentGuideLang];
    const cols = d.trackCols;
    const head = document.getElementById('trackHead');
    head.innerHTML = cols.map(c => `<th>${c}</th>`).join('');
    const rows = loadTrackData(key);
    const body = document.getElementById('trackBody');
    body.innerHTML = '';
    const n = Math.max(rows.length, 5);
    for (let i = 0; i < n; i++) {
        const row = rows[i] || {};
        const tr = document.createElement('tr');
        tr.innerHTML = cols.map((_, ci) => {
            const val = row[ci] != null ? row[ci] : '';
            if (ci === cols.length - 1) return `<td><input type="text" data-ci="${ci}" value="${val}"></td>`;
            return `<td><input type="text" data-ci="${ci}" value="${val}"></td>`;
        }).join('');
        body.appendChild(tr);
    }
}

function addTrackRow() {
    const d = guidesData[activeGuideKey][currentGuideLang];
    const tr = document.createElement('tr');
    tr.innerHTML = d.trackCols.map((_, ci) => `<td><input type="text" data-ci="${ci}"></td>`).join('');
    document.getElementById('trackBody').appendChild(tr);
}

function saveTrackData() {
    const d = guidesData[activeGuideKey][currentGuideLang];
    const rows = [];
    document.querySelectorAll('#trackBody tr').forEach(tr => {
        const row = [];
        let hasVal = false;
        tr.querySelectorAll('input').forEach(inp => {
            row.push(inp.value);
            if (inp.value.trim()) hasVal = true;
        });
        if (hasVal) rows.push(row);
    });
    localStorage.setItem('dawakum_track_' + activeGuideKey, JSON.stringify(rows));
    showToast(currentGuideLang === 'ar' ? '✅ تم حفظ جدول المتابعة' : '✅ Tracking saved');
}

function setGuideLang(lang) {
    if (!UI_LABELS[lang]) lang = 'ar';
    currentGuideLang = lang;
    const btnAr = document.getElementById('btnAr');
    const btnEn = document.getElementById('btnEn');
    if (btnAr) btnAr.classList.toggle('active', lang === 'ar');
    if (btnEn) btnEn.classList.toggle('active', lang === 'en');
    const L = UI_LABELS[lang];
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
    setText('sectionTitle', L.section);
    setText('pageSubtitle', L.subtitle);
    setText('vitalsSectionTitle', L.vitals);
    setText('thDay', L.thDay);
    document.querySelectorAll('.thDayClone').forEach(el => { el.textContent = L.thDay; });
    document.querySelectorAll('.thDietClone').forEach(el => { el.textContent = L.thDiet; });
    setText('trackHint', L.trackHint);
    setText('trackAddRow', L.trackAdd);
    setText('trackSaveBtn', L.trackSave);
    renderGuideCards();
    buildGuideTabs();
    const overlay = document.getElementById('guideModalOverlay');
    if (overlay && overlay.classList.contains('show')) openGuideModal(activeGuideKey);
}

function openGuideModal(key) {
    if (!key) return;
    activeGuideKey = key;
    const data = window.PHYSICAL_GUIDES || guidesData || {};
    const item = data[key];
    if (!item) {
        showToast(currentGuideLang === 'ar' ? 'تعذّر تحميل بيانات البرنامج' : 'Could not load program data');
        return;
    }
    const d = item[currentGuideLang] || item.ar || item.en;
    if (!d || !Array.isArray(d.weeks)) {
        showToast(currentGuideLang === 'ar' ? 'بيانات البرنامج غير متوفرة' : 'Program data unavailable');
        return;
    }
    try {
        const L = UI_LABELS[currentGuideLang];
        document.getElementById('modalIcon').textContent = item.icon || '📋';
        document.getElementById('modalTitle').textContent = d.title || key;
        document.getElementById('causeBox').innerHTML = `<strong>${L.causeLbl}</strong>${d.cause || ''}`;
        document.getElementById('weekBadge1').textContent = L.week1;
        document.getElementById('weekBadge2').textContent = L.week2;
        document.getElementById('weekBadge3').textContent = L.week3;
        fillDietWeek('dietWeek1', d.weeks[0]);
        fillDietWeek('dietWeek2', d.weeks[1]);
        fillDietWeek('dietWeek3', d.weeks[2]);
        document.getElementById('forbiddenGrid').innerHTML = (d.forbidden || []).map(f =>
            `<div class="forbidden-item"><i class="fa-solid fa-ban"></i><span>${f}</span></div>`
        ).join('');
        document.getElementById('workoutList').innerHTML = (d.workout || []).map(w =>
            `<li class="workout-item"><i class="fa-solid fa-dumbbell"></i><span>${w}</span></li>`
        ).join('');
        renderTrackTable(key);
        const overlay = document.getElementById('guideModalOverlay');
        if (!overlay) return;
        overlay.style.display = 'flex';
        requestAnimationFrame(function () { overlay.classList.add('show'); });
        setGuideTab('cause');
    } catch (err) {
        console.error('openGuideModal', err);
        showToast(currentGuideLang === 'ar' ? 'خطأ في فتح البرنامج' : 'Error opening program');
    }
}

function closeGuideModal(e) {
    if (e && e.target !== document.getElementById('guideModalOverlay') && !e.target.closest('.guide-modal-close')) return;
    const overlay = document.getElementById('guideModalOverlay');
    overlay.classList.remove('show');
    setTimeout(() => overlay.style.display = 'none', 300);
}

function setGuideTab(tabName) {
    const map = { cause:'Cause', week1:'Week1', week2:'Week2', week3:'Week3', forbidden:'Forbidden', workout:'Workout', track:'Track' };
    const suffix = map[tabName] || 'Cause';
    document.querySelectorAll('.guide-tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    ['Cause','Week1','Week2','Week3','Forbidden','Workout','Track'].forEach(s => {
        const el = document.getElementById('tabPane' + s);
        if (el) el.classList.toggle('active', s === suffix);
    });
}


function bindGuideCards() {
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.ph-card').forEach(function (btn) {
        if (btn.dataset.phBound === '1') return;
        btn.dataset.phBound = '1';
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openGuideModal(this.dataset.key);
        });
        if (reduceMotion) return;
        // 3D tilt on pointer move
        btn.addEventListener('pointermove', function (ev) {
            const r = btn.getBoundingClientRect();
            const x = (ev.clientX - r.left) / r.width;
            const y = (ev.clientY - r.top) / r.height;
            const rx = (0.5 - y) * 10;   // rotateX
            const ry = (x - 0.5) * 12;   // rotateY
            btn.style.transform = `perspective(1200px) rotateX(${rx}deg) rotateY(${ry}deg) translateZ(0)`;
        });
        btn.addEventListener('pointerleave', function () {
            btn.style.transform = 'perspective(1200px) rotateX(0) rotateY(0) translateZ(0)';
        });
    });
}

function getPreferredGuideLang() {
    if (window.DawakumI18n && typeof DawakumI18n.getLang === 'function') {
        const ui = DawakumI18n.getLang();
        if (ui === 'en' || ui === 'ar') return ui;
    }
    try {
        const stored = localStorage.getItem('dawakum_lang');
        if (stored === 'en' || stored === 'ar') return stored;
    } catch (e) {}
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'ar';
}

function initPhysicalHealthPage() {
    bindGuideCards();
    setGuideLang(getPreferredGuideLang());
}

function initVitalsChart() {
    const canvas = document.getElementById('vitalsChart');
    if (!canvas || typeof Chart === 'undefined') return;
    try {
        new Chart(canvas, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartDays) ?>,
                datasets: [
                    { label: <?= json_encode($weightChartLabel) ?>, data: <?= json_encode($chartWeight) ?>,
                      borderColor:'#2ec4b6', backgroundColor:'rgba(46,196,182,.08)', tension:.4, fill:true, spanGaps:true, pointRadius:3, yAxisID:'y1' },
                    { label: 'Systolic BP', data: <?= json_encode($chartBP) ?>,
                      borderColor:'#0096c7', backgroundColor:'rgba(0,150,199,.08)', tension:.4, fill:true, spanGaps:true, pointRadius:4, yAxisID:'y' },
                    { label: 'Heart Rate',  data: <?= json_encode($chartHR) ?>,
                      borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.05)', tension:.4, fill:true, spanGaps:true, pointRadius:4, borderDash:[4,3], yAxisID:'y' },
                ]
            },
            options: {
                responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{ position:'top', labels:{ font:{family:'DM Sans'} } } },
                scales:{
                    y:{ type:'linear', position:'left', min:40, max:200, grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{family:'DM Sans'}} },
                    y1:{ type:'linear', position:'right', grid:{drawOnChartArea:false}, ticks:{font:{family:'DM Sans'}} },
                    x:{ grid:{display:false}, ticks:{font:{family:'DM Sans',size:12}} }
                }
            }
        });
    } catch (err) { console.warn('Vitals chart:', err); }
}

function bootPhysicalHealth() {
    initPhysicalHealthPage();
    initVitalsChart();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPhysicalHealth);
} else {
    bootPhysicalHealth();
}
window.addEventListener('load', function () {
    bindGuideCards();
});
window.addEventListener('dawakum:lang', function (e) {
    if (e.detail && (e.detail.lang === 'ar' || e.detail.lang === 'en')) {
        setGuideLang(e.detail.lang);
    }
});

window.openGuideModal = openGuideModal;
window.closeGuideModal = closeGuideModal;
window.setGuideLang = setGuideLang;
window.setGuideTab = setGuideTab;

function inputWeightToKg(v) {
    if (v === '' || v == null || isNaN(v)) return null;
    var n = parseFloat(v);
    return IMPERIAL ? n * 0.45359237 : n;
}
function inputHeightToCm(v) {
    if (v === '' || v == null || isNaN(v)) return null;
    var n = parseFloat(v);
    return IMPERIAL ? n * 2.54 : n;
}

var weightEl = document.getElementById('weight');
var heightEl = document.getElementById('height');
if (weightEl) weightEl.addEventListener('input', calcBMI);
if (heightEl) heightEl.addEventListener('input', calcBMI);

function calcBMI() {
    const wKg = inputWeightToKg(document.getElementById('weight').value);
    const hCm = inputHeightToCm(document.getElementById('height').value);
    const h = hCm ? hCm / 100 : 0;
    const w = wKg;
    const preview = document.getElementById('bmiPreview');
    if (w && h) {
        const bmi = (w / (h * h)).toFixed(1);
        document.getElementById('bmiCalc').textContent = bmi;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// Save vitals
async function saveVitals() {
    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving…';
    try {
        const res  = await fetch('api/health.php?type=physical', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({
                weight_kg:    inputWeightToKg(document.getElementById('weight').value),
                height_cm:    inputHeightToCm(document.getElementById('height').value),
                systolic_bp:  parseInt(document.getElementById('sysbt').value)   || null,
                diastolic_bp: parseInt(document.getElementById('diabp').value)   || null,
                heart_rate:   parseInt(document.getElementById('hr').value)      || null,
                blood_sugar:  parseFloat(document.getElementById('sugar').value) || null,
                notes:        document.getElementById('notes').value,
            })
        });
        const data = await res.json();
        showToast(data.success ? '✅ Vitals saved!' : '❌ ' + (data.message || 'Error.'));
        if (data.success) setTimeout(() => location.reload(), 1200);
    } catch(e) { showToast('❌ Network error.'); }
    finally { btn.disabled = false; btn.textContent = '<?= $today ? 'Update Record' : 'Save Today\'s Vitals' ?>'; }
}

function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000);}
function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
