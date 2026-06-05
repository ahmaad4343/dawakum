<?php
// encyclopedia.php — Drug Encyclopedia from database
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'encyclopedia';
$pdo        = getDB();

// Search & filter params
$search   = sanitize($_GET['q']        ?? '');
$category = sanitize($_GET['category'] ?? '');
$rxFilter = sanitize($_GET['rx']       ?? '');

// Fetch medicines from DB
$sql = 'SELECT m.id, m.name, m.generic_name, m.category, m.description,
               m.usage_instructions, m.warnings, m.image, m.pill_image, m.requires_rx,
               COUNT(pm.pharmacy_id) AS pharmacy_count
        FROM medicines m
        LEFT JOIN pharmacy_medicines pm ON pm.medicine_id = m.id AND pm.in_stock = 1
        WHERE 1=1';
$params = [];

if ($search) {
    $sql     .= ' AND (m.name LIKE ? OR m.generic_name LIKE ? OR m.category LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($category) {
    $sql     .= ' AND m.category = ?';
    $params[] = $category;
}
if ($rxFilter === '0') { $sql .= ' AND m.requires_rx = 0'; }
if ($rxFilter === '1') { $sql .= ' AND m.requires_rx = 1'; }

$sql .= ' GROUP BY m.id ORDER BY m.name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medicines = $stmt->fetchAll();

// Distinct categories for filter
$cats = $pdo->query('SELECT DISTINCT category FROM medicines ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

// Category colours and icons
function catLabel(string $cat): string {
    $labels = [
        'Analgesic' => 'مسكنات',
        'Antibiotic' => 'مضادات حيوية',
        'Supplement' => 'مكملات غذائية',
        'NSAID' => 'مضادات التهاب غير ستيرويدية',
        'GI' => 'جهاز هضمي',
        'Diabetes' => 'سكري',
        'Antihistamine' => 'مضادات حساسية',
        'Cholesterol' => 'كوليسترول',
        'Antihypertensive' => 'خافضات ضغط',
        'Cardiac' => 'قلبية',
        'Diuretic' => 'مدرات بول',
        'Anticonvulsant' => 'مضادات تشنج',
        'Antidepressant' => 'مضادات اكتئاب',
        'Corticosteroid' => 'كورتيزون',
        'Bronchodilator' => 'موسعات شعبية',
        'Antiplatelet' => 'مضادات صفائح',
        'Anticoagulant' => 'مضادات تخثر',
        'Thyroid' => 'غدة درقية',
        'Opioid Analgesic' => 'مسكنات أفيونية',
        'Asthma' => 'ربو',
    ];
    return $labels[$cat] ?? $cat;
}

function catStyle(string $cat): array {
    $map = [
        'Analgesic'        => ['#ef4444','#fee2e2','fa-tablets'],
        'Antibiotic'       => ['#16a34a','#dcfce7','fa-bacteria'],
        'Supplement'       => ['#d97706','#fef9c3','fa-lemon'],
        'NSAID'            => ['#f97316','#ffedd5','fa-fire-flame-curved'],
        'GI'               => ['#0891b2','#cffafe','fa-stomach'],
        'Diabetes'         => ['#7c3aed','#ede9fe','fa-syringe'],
        'Antihistamine'    => ['#0096c7','#dbeafe','fa-wind'],
        'Cholesterol'      => ['#d97706','#fef3c7','fa-droplet'],
        'Antihypertensive' => ['#dc2626','#fee2e2','fa-heart-pulse'],
        'Cardiac'          => ['#dc2626','#ffe4e6','fa-heart'],
        'Diuretic'         => ['#0284c7','#e0f2fe','fa-water'],
        'Anticonvulsant'   => ['#7c3aed','#f5f3ff','fa-brain'],
        'Antidepressant'   => ['#6d28d9','#ede9fe','fa-face-smile'],
        'Corticosteroid'   => ['#059669','#d1fae5','fa-shield'],
        'Bronchodilator'   => ['#0ea5e9','#e0f2fe','fa-lungs'],
        'Antiplatelet'     => ['#dc2626','#fee2e2','fa-blood'],
        'Anticoagulant'    => ['#b91c1c','#fee2e2','fa-droplet'],
        'Thyroid'          => ['#0d9488','#ccfbf1','fa-ribbon'],
        'Opioid Analgesic' => ['#7f1d1d','#fee2e2','fa-hand-holding-medical'],
        'Asthma'           => ['#0369a1','#e0f2fe','fa-lungs'],
    ];
    return $map[$cat] ?? ['#6b7a99','#f1f5f9','fa-pills'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>موسوعة الأدوية — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
.enc-toolbar{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:24px;}
.enc-search{flex:1;min-width:220px;display:flex;align-items:center;gap:10px;background:white;border:1.5px solid var(--border);border-radius:14px;padding:11px 16px;transition:.25s;}
.enc-search:focus-within{border-color:var(--primary-light);box-shadow:0 0 0 4px rgba(0,180,216,.08);}
.enc-search input{border:none;outline:none;background:none;font-family:'DM Sans',sans-serif;font-size:14px;width:100%;}
.enc-search i{color:var(--text-muted);}
.filter-select{padding:11px 14px;border:1.5px solid var(--border);border-radius:12px;font-family:'DM Sans',sans-serif;font-size:13px;color:var(--text);outline:none;background:white;cursor:pointer;}
.rx-toggle{display:flex;background:white;border:1.5px solid var(--border);border-radius:12px;overflow:hidden;}
.rx-toggle button{padding:10px 16px;border:none;background:none;font-size:12px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;color:var(--text-muted);transition:.2s;}
.rx-toggle button.active{background:var(--primary);color:white;}
.enc-stats{display:flex;gap:16px;margin-bottom:22px;flex-wrap:wrap;}
.enc-stat{background:white;border-radius:12px;border:1px solid var(--border);padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:600;}
.enc-stat i{color:var(--primary);}
.med-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.1rem;}
.med-card{background:linear-gradient(165deg,#fff 0%,#f8fbff 100%);border-radius:1.1rem;border:1px solid var(--border);padding:1.35rem 1.25rem 1.15rem;cursor:pointer;transition:transform .28s ease,box-shadow .28s ease,border-color .28s ease;position:relative;overflow:hidden;box-shadow:var(--shadow-sm);}
.med-card:hover{transform:translateY(-6px);box-shadow:var(--shadow-lg);border-color:rgba(0,180,216,.35);}
.med-top{display:flex;align-items:flex-start;gap:14px;margin-bottom:12px;}
.med-img{width:72px;height:72px;object-fit:contain;flex-shrink:0;}
.med-head{flex:1;min-width:0;}
.med-name{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:700;margin-bottom:4px;line-height:1.25;color:var(--text);}
.med-generic{font-size:.85rem;color:var(--text-muted);margin-bottom:8px;line-height:1.4;}
.med-cat{display:inline-block;padding:4px 11px;border-radius:999px;font-size:.72rem;font-weight:700;margin-bottom:10px;letter-spacing:.02em;}
.med-desc{font-size:.9rem;color:var(--text-muted);line-height:1.55;margin-bottom:14px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.med-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:4px;border-top:1px solid var(--border);}
.med-rx{font-size:.72rem;font-weight:700;padding:4px 10px;border-radius:8px;white-space:nowrap;}
.med-rx.rx{background:rgba(239,68,68,.12);color:#b91c1c;}
.med-rx.otc{background:rgba(34,197,94,.12);color:#15803d;}
.med-pharm{font-size:.82rem;color:var(--text-muted);display:flex;align-items:center;gap:6px;}
.med-pharm i{color:var(--primary);}
.empty{text-align:center;padding:60px 20px;grid-column:1/-1;}
.empty-icon{font-size:56px;margin-bottom:16px;}
.empty h3{font-family:'Space Grotesk',sans-serif;font-size:20px;font-weight:700;margin-bottom:8px;}
.empty p{color:var(--text-muted);font-size:14px;}
.modal-backdrop{position:fixed;inset:0;background:rgba(10,20,40,.45);backdrop-filter:blur(6px);z-index:1000;display:none;align-items:center;justify-content:center;padding:20px;}
.modal-backdrop.open{display:flex;}
.modal{background:white;border-radius:24px;width:100%;max-width:560px;max-height:88vh;overflow-y:auto;box-shadow:var(--shadow-lg);animation:modalIn .3s cubic-bezier(.34,1.56,.64,1);}
@keyframes modalIn{from{opacity:0;transform:scale(.92) translateY(20px)}to{opacity:1;transform:scale(1) translateY(0)}}
.modal-hero{padding:28px 28px 20px;position:relative;}
.modal-close{position:absolute;top:20px;right:20px;width:34px;height:34px;border-radius:50%;border:none;background:var(--surface2);cursor:pointer;font-size:16px;color:var(--text-muted);display:flex;align-items:center;justify-content:center;transition:.2s;}
.modal-close:hover{background:var(--border);color:var(--text);}
.modal-body{padding:0 28px 28px;}
.modal-section{margin-bottom:20px;}
.modal-section h4{font-family:'Space Grotesk',sans-serif;font-size:14px;font-weight:700;color:var(--text);margin-bottom:8px;display:flex;align-items:center;gap:8px;}
.modal-section p{font-size:13px;color:var(--text-muted);line-height:1.7;}
.modal-badge-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
.pill-box{width:68px;height:68px;border-radius:18px;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;}
.pill-img{width:58px;height:58px;object-fit:contain;}
.ask-ai-btn{width:100%;padding:13px;border:none;border-radius:14px;background:linear-gradient(135deg,#7c3aed,#a855f7);color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:6px;}
.ask-ai-btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(124,58,237,.35);}
</style>
</head>
<body>
<div id="pageTransition"></div>

<div class="modal-backdrop" id="modal" onclick="if(event.target===this)closeModal()">
    <div class="modal" id="modalBox">
        <div class="modal-hero" id="modalHero"></div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="topSearch" placeholder="ابحث عن الأدوية…" value="<?= e($search) ?>" oninput="liveFilter(this.value)">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="اسأل المساعد الذكي"><i class="fa-solid fa-robot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_encyclopedia">💊 موسوعة الأدوية</div>
            <div class="page-subtitle"><?= count($medicines) ?> دواء · ابحث بالاسم أو الفئة أو الاسم العلمي</div>

            <div class="enc-toolbar">
                <div class="enc-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="sideSearch" placeholder="ابحث عن دواء أو اسم علمي…" value="<?= e($search) ?>" oninput="liveFilter(this.value)">
                </div>
                <select class="filter-select" id="catFilter" onchange="applyFilters()">
                    <option value="">كل الفئات</option>
                    <?php foreach ($cats as $c): ?>
                    <option value="<?= e($c) ?>" <?= $category===$c?'selected':'' ?>><?= e(catLabel($c)) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="rx-toggle">
                    <button class="<?= $rxFilter===''?'active':'' ?>"  onclick="setRx('',this)">الكل</button>
                    <button class="<?= $rxFilter==='0'?'active':'' ?>" onclick="setRx('0',this)">بدون وصفة</button>
                    <button class="<?= $rxFilter==='1'?'active':'' ?>" onclick="setRx('1',this)">بوصفة فقط</button>
                </div>
            </div>

            <div class="enc-stats">
                <div class="enc-stat"><i class="fa-solid fa-pills"></i><span id="visCount"><?= count($medicines) ?></span> دواء معروض</div>
                <div class="enc-stat"><i class="fa-solid fa-shield-halved"></i><?= count(array_filter($medicines, function ($m) { return !empty($m['requires_rx']); })) ?> بوصفة طبية فقط</div>
                <div class="enc-stat"><i class="fa-solid fa-store"></i>متوفر في <?= $pdo->query('SELECT COUNT(*) FROM pharmacies WHERE is_active=1')->fetchColumn() ?> صيدلية</div>
            </div>

            <div class="med-grid" id="medGrid">
                <?php foreach ($medicines as $m):
                    [$color, $bg, $icon] = catStyle($m['category']);
                    $boxImage = !empty($m['image']) ? $m['image'] : 'default.png';
                    $pillImage = !empty($m['pill_image']) ? $m['pill_image'] : 'default.png';
                ?>
                <div class="med-card"
                     data-name="<?= e(strtolower($m['name'])) ?>"
                     data-generic="<?= e(strtolower($m['generic_name'] ?? '')) ?>"
                     data-cat="<?= e($m['category']) ?>"
                     data-rx="<?= (int)$m['requires_rx'] ?>"
                     style="border-top:3px solid <?= e($color) ?>"
                     onclick='openModal(<?= json_encode([
                        "id" => (int)$m["id"],
                        "name" => $m["name"],
                        "generic_name" => $m["generic_name"],
                        "category" => $m["category"],
                        "description" => $m["description"],
                        "usage_instructions" => $m["usage_instructions"],
                        "warnings" => $m["warnings"],
                        "image" => $boxImage,
                        "pill_image" => $pillImage,
                        "requires_rx" => (bool)$m["requires_rx"],
                        "pharmacy_count" => (int)$m["pharmacy_count"],
                     ], JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) ?>)'>
                    <div class="med-top">
                        <img src="images/box_images/<?= e($boxImage) ?>" alt="<?= e($m['name']) ?>" class="med-img">
                        <div class="med-head">
                            <div class="med-name"><?= e($m['name']) ?></div>
                            <?php if (!empty($m['generic_name'])): ?>
                            <div class="med-generic"><?= e($m['generic_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="med-cat" style="background:<?= $bg ?>;color:<?= $color ?>"><?= e(catLabel($m['category'])) ?></span>
                    <div class="med-desc"><?= e($m['description'] ?? 'لا يوجد وصف متاح.') ?></div>
                    <div class="med-footer">
                        <span class="med-rx <?= $m['requires_rx'] ? 'rx' : 'otc' ?>"><?= $m['requires_rx'] ? 'بوصفة فقط' : 'بدون وصفة' ?></span>
                        <span class="med-pharm"><i class="fa-solid fa-building-columns"></i><?= (int)$m['pharmacy_count'] ?> صيدلية</span>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="empty" id="emptyState" style="display:none">
                    <div class="empty-icon">🔍</div>
                    <h3>لم يُعثر على أدوية</h3>
                    <p>جرّب كلمة بحث أخرى أو أزل عوامل التصفية.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let rxActive = '<?= e($rxFilter) ?>';

function liveFilter(q) {
    document.getElementById('topSearch').value = q;
    document.getElementById('sideSearch').value = q;
    const cat = document.getElementById('catFilter').value;
    const ql = q.toLowerCase();
    const cards = document.querySelectorAll('.med-card');
    let vis = 0;
    cards.forEach(card => {
        const matchQ = !ql || card.dataset.name.includes(ql) || card.dataset.generic.includes(ql) || card.dataset.cat.toLowerCase().includes(ql);
        const matchCat = !cat || card.dataset.cat === cat;
        const matchRx = rxActive === '' || card.dataset.rx === rxActive;
        const show = matchQ && matchCat && matchRx;
        card.style.display = show ? '' : 'none';
        if (show) vis++;
    });
    document.getElementById('visCount').textContent = vis;
    document.getElementById('emptyState').style.display = vis === 0 ? 'block' : 'none';
}

function applyFilters() { liveFilter(document.getElementById('sideSearch').value); }

function setRx(val, btn) {
    rxActive = val;
    document.querySelectorAll('.rx-toggle button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    applyFilters();
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
    }[char]));
}

const CAT_LABELS = {
    'Analgesic': 'مسكنات', 'Antibiotic': 'مضادات حيوية', 'Supplement': 'مكملات غذائية',
    'NSAID': 'مضادات التهاب غير ستيرويدية', 'GI': 'جهاز هضمي', 'Diabetes': 'سكري',
    'Antihistamine': 'مضادات حساسية', 'Cholesterol': 'كوليسترول', 'Antihypertensive': 'خافضات ضغط',
    'Cardiac': 'قلبية', 'Diuretic': 'مدرات بول', 'Anticonvulsant': 'مضادات تشنج',
    'Antidepressant': 'مضادات اكتئاب', 'Corticosteroid': 'كورتيزون', 'Bronchodilator': 'موسعات شعبية',
    'Antiplatelet': 'مضادات صفائح', 'Anticoagulant': 'مضادات تخثر', 'Thyroid': 'غدة درقية',
    'Opioid Analgesic': 'مسكنات أفيونية', 'Asthma': 'ربو'
};
function catLabelJs(cat) { return CAT_LABELS[cat] || cat; }

function openModal(med) {
    const cs = getCatStyle(med.category);
    const description = med.description || 'لا يوجد وصف متاح لهذا الدواء.';
    const usage = med.usage_instructions || 'لا توجد تعليمات استخدام متاحة.';
    const warningsText = med.warnings || 'لا توجد تحذيرات متاحة.';
    const pillImage = med.pill_image || 'default.png';

    document.getElementById('modalHero').innerHTML = `
        <button class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px">
            <div class="pill-box" style="background:${cs.bg}">
                <img src="images/pill_images/${escapeHtml(pillImage)}" alt="${escapeHtml(med.name)}" class="pill-img">
            </div>
            <div>
                <div style="font-family:'Space Grotesk',sans-serif;font-size:22px;font-weight:700">${escapeHtml(med.name)}</div>
                ${med.generic_name ? `<div style="font-size:13px;color:var(--text-muted)">${escapeHtml(med.generic_name)}</div>` : ''}
            </div>
        </div>
        <div class="modal-badge-row">
            <span style="padding:5px 12px;border-radius:10px;font-size:12px;font-weight:700;background:${cs.bg};color:${cs.color}">${escapeHtml(catLabelJs(med.category))}</span>
            <span style="padding:5px 12px;border-radius:10px;font-size:12px;font-weight:700;background:${med.requires_rx?'rgba(239,68,68,.1)':'rgba(34,197,94,.1)'};color:${med.requires_rx?'#dc2626':'#16a34a'}">${med.requires_rx?'🔒 يتطلب وصفة طبية':'✅ بدون وصفة'}</span>
            <span style="padding:5px 12px;border-radius:10px;font-size:12px;font-weight:700;background:rgba(0,150,199,.1);color:var(--primary)"><i class="fa-solid fa-building-columns" style="margin-left:4px"></i>${med.pharmacy_count} صيدلية</span>
        </div>`;

    document.getElementById('modalBody').innerHTML = `
        <div class="modal-section">
            <h4><i class="fa-solid fa-circle-info" style="color:var(--primary)"></i> الوصف</h4>
            <p>${escapeHtml(description)}</p>
        </div>
        <div class="modal-section">
            <h4><i class="fa-solid fa-hand-holding-medical" style="color:#16a34a"></i> طريقة الاستخدام</h4>
            <p>${escapeHtml(usage)}</p>
        </div>
        <div class="modal-section">
            <h4><i class="fa-solid fa-triangle-exclamation" style="color:#f59e0b"></i> التحذيرات والاحتياطات</h4>
            <p>${escapeHtml(warningsText)}</p>
        </div>
        ${med.pharmacy_count > 0 ? `
        <div class="modal-section">
            <h4><i class="fa-solid fa-map-location-dot" style="color:var(--primary)"></i> متوفر في</h4>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:8px">متوفر في ${med.pharmacy_count} صيدلية في معان</p>
            <a href="pharmacies_map.php" onclick="closeModal()" data-link style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:10px;background:var(--surface2);font-size:13px;font-weight:700;color:var(--primary);text-decoration:none">
               <i class="fa-solid fa-map-location-dot"></i> عرض على الخريطة
            </a>
        </div>` : ''}
        <button class="ask-ai-btn" onclick="askAI('${String(med.name).replace(/'/g,"\\'")}')">
            <i class="fa-solid fa-robot"></i> اسأل الذكاء الاصطناعي عن ${escapeHtml(med.name)}
        </button>`;

    document.getElementById('modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('modal').classList.remove('open');
    document.body.style.overflow = '';
}

function askAI(name) {
    closeModal();
    sessionStorage.setItem('ai_prefill', `أخبرني عن ${name}: ما استخدامه، الآثار الجانبية الشائعة، ومن يجب أن يتجنبه؟`);
    goTo('ai_assistant.php');
}

function getCatStyle(cat) {
    const map = {
        'Analgesic':['#ef4444','#fee2e2','fa-tablets'],'Antibiotic':['#16a34a','#dcfce7','fa-bacteria'],
        'Supplement':['#d97706','#fef9c3','fa-lemon'],'NSAID':['#f97316','#ffedd5','fa-fire-flame-curved'],
        'GI':['#0891b2','#cffafe','fa-stomach'],'Diabetes':['#7c3aed','#ede9fe','fa-syringe'],
        'Antihistamine':['#0096c7','#dbeafe','fa-wind'],'Cholesterol':['#d97706','#fef3c7','fa-droplet'],
        'Antihypertensive':['#dc2626','#fee2e2','fa-heart-pulse'],'Cardiac':['#dc2626','#ffe4e6','fa-heart'],
        'Antidepressant':['#6d28d9','#ede9fe','fa-face-smile'],'Corticosteroid':['#059669','#d1fae5','fa-shield'],
        'Bronchodilator':['#0ea5e9','#e0f2fe','fa-lungs'],'Antiplatelet':['#dc2626','#fee2e2','fa-blood'],
        'Anticoagulant':['#b91c1c','#fee2e2','fa-droplet'],'Thyroid':['#0d9488','#ccfbf1','fa-ribbon'],
        'Opioid Analgesic':['#7f1d1d','#fee2e2','fa-hand-holding-medical'],'Asthma':['#0369a1','#e0f2fe','fa-lungs']
    };
    const v = map[cat] || ['#6b7a99','#f1f5f9','fa-pills'];
    return { color:v[0], bg:v[1], icon:v[2] };
}

window.addEventListener('load', () => {
    const prefill = sessionStorage.getItem('enc_search');
    if (prefill) { sessionStorage.removeItem('enc_search'); liveFilter(prefill); }
    const q = sessionStorage.getItem('ai_enc_search');
    if (q) { sessionStorage.removeItem('ai_enc_search'); liveFilter(q); }
});

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function goTo(url){
    if(window.DawakumUI){DawakumUI.goTo(url);}
    else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}
}
</script>
</body>
</html>
