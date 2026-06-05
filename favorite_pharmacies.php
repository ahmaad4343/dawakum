<?php
// favorite_pharmacies.php
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'favorites';
$userId     = (int)$user['id'];

// ── نفس بيانات الصيدليات الحقيقية الموجودة في pharmacies_map.php ──
$allPharmacies = [
    ['id'=>1,  'name'=>'صيدلية بلازما',           'address'=>'معان، الأردن',                                    'phone'=>'0321361632','latitude'=>30.19520,'longitude'=>35.73650,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.5],
    ['id'=>2,  'name'=>'صيدلية بوابة معان',        'address'=>'بالقرب من الإشارة الضوئية، بجانب شركة أورنج، معان','phone'=>'0777169288','latitude'=>30.19150,'longitude'=>35.72800,'open_time'=>'07:00','close_time'=>'23:59','rating'=>4.3],
    ['id'=>3,  'name'=>'صيدلية زنك',               'address'=>'معان، الأردن',                                    'phone'=>'0781712828','latitude'=>30.19380,'longitude'=>35.73100,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.2],
    ['id'=>4,  'name'=>'صيدلية عنايات',            'address'=>'معان، الأردن',                                    'phone'=>'0321331079','latitude'=>30.19600,'longitude'=>35.73400,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>5,  'name'=>'صيدلية منصور ابو طويلة',  'address'=>'مقابل البنك الأهلي، معان',                       'phone'=>'0770773434','latitude'=>30.19250,'longitude'=>35.73550,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.7],
    ['id'=>6,  'name'=>'صيدلية سما زمزم',          'address'=>'معان، الأردن',                                    'phone'=>'0776445544','latitude'=>30.19450,'longitude'=>35.72600,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
    ['id'=>7,  'name'=>'صيدلية عيون معان',         'address'=>'معان، الأردن',                                    'phone'=>'0791903155','latitude'=>30.19700,'longitude'=>35.73750,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.5],
    ['id'=>8,  'name'=>'صيدلية إكسترا كير',        'address'=>'معان، الأردن',                                    'phone'=>'0791903155','latitude'=>30.19100,'longitude'=>35.73200,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.6],
    ['id'=>9,  'name'=>'صيدلية طيبة',              'address'=>'معان، الأردن',                                    'phone'=>'0321311151','latitude'=>30.19800,'longitude'=>35.73500,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>10, 'name'=>'صيدلية ميجا',              'address'=>'معان، الأردن',                                    'phone'=>'0770542171','latitude'=>30.19050,'longitude'=>35.73850,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.6],
    ['id'=>11, 'name'=>'صيدلية نبض معان',          'address'=>'معان، الأردن',                                    'phone'=>'0799874371','latitude'=>30.19900,'longitude'=>35.72900,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
    ['id'=>12, 'name'=>'صيدلية بلسم',              'address'=>'معان، الأردن',                                    'phone'=>'0321316953','latitude'=>30.18900,'longitude'=>35.73300,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.2],
    ['id'=>13, 'name'=>'صيدلية كنزي',              'address'=>'معان، الأردن',                                    'phone'=>'0776130444','latitude'=>30.20050,'longitude'=>35.73600,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>14, 'name'=>'محطة الرعاية',             'address'=>'معان، الأردن',                                    'phone'=>'0771110114','latitude'=>30.18750,'longitude'=>35.72700,'open_time'=>'00:00','close_time'=>'23:59','rating'=>4.1],
    ['id'=>15, 'name'=>'العلاج الأمثل',            'address'=>'معان، الأردن',                                    'phone'=>'0770313691','latitude'=>30.20200,'longitude'=>35.73150,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
];
// فهرسة بالـ id لسرعة البحث
$pharmaciesById = [];
foreach ($allPharmacies as $ph) { $pharmaciesById[$ph['id']] = $ph; }

$pdo = getDB();

// جلب IDs المفضلة مع وقت الإضافة فقط
$stmt = $pdo->prepare(
    'SELECT pharmacy_id, created_at FROM favorites WHERE user_id = ? ORDER BY created_at DESC'
);
$stmt->execute([$userId]);
$favRows = $stmt->fetchAll();

// دمج بيانات الصيدليات الحقيقية مع سجلات المفضلة
$favPharmacies = [];
foreach ($favRows as $row) {
    $id = (int)$row['pharmacy_id'];
    if (!isset($pharmaciesById[$id])) continue;
    $p = $pharmaciesById[$id];
    $favPharmacies[] = [
        'id'         => $p['id'],
        'name'       => $p['name'],
        'address'    => $p['address'],
        'phone'      => $p['phone'],
        'latitude'   => $p['latitude'],
        'longitude'  => $p['longitude'],
        'open_time'  => $p['open_time'],
        'close_time' => $p['close_time'],
        'rating'     => $p['rating'],
        'added_at'   => $row['created_at'],
        'meds_count' => 0,
    ];
}

// Annotate open_now
$now = date('H:i');
foreach ($favPharmacies as &$p) {
    $o = substr($p['open_time']  ?? '00:00', 0, 5);
    $c = substr($p['close_time'] ?? '23:59', 0, 5);
    $p['open_now']  = ($c <= $o) ? ($now >= $o || $now <= $c) : ($now >= $o && $now <= $c);
    $p['distance']  = '—';
    $p['added_ago'] = timeAgo($p['added_at']);
}
unset($p);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>الصيدليات المفضلة — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
.fav-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;}
.fav-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:22px;transition:all .3s;position:relative;}
.fav-card:hover{box-shadow:var(--shadow-md);transform:translateY(-4px);}
.fav-card-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px;}
.fav-icon{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,rgba(0,180,216,.12),rgba(46,196,182,.08));display:flex;align-items:center;justify-content:center;}
.fav-icon i{font-size:20px;color:var(--primary);}
.fav-status{font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;}
.fav-status.open{background:rgba(34,197,94,.12);color:#16a34a;}
.fav-status.closed{background:rgba(239,68,68,.1);color:#dc2626;}
.fav-name{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;color:var(--text);margin-bottom:6px;}
.fav-addr{font-size:13px;color:var(--text-muted);margin-bottom:12px;display:flex;align-items:center;gap:6px;}
.fav-meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;}
.fav-meta-item{background:var(--surface2);border-radius:10px;padding:10px;display:flex;align-items:center;gap:8px;}
.fav-meta-item i{font-size:14px;color:var(--primary);}
.fav-meta-item div{font-size:12px;}
.fav-meta-item .m-label{color:var(--text-muted);}
.fav-meta-item .m-val{font-weight:700;color:var(--text);}
.fav-actions{display:flex;gap:8px;}
.fav-btn{flex:1;padding:9px;border-radius:10px;font-size:12px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;text-align:center;display:flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;}
.fav-btn.primary{border:none;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;}
.fav-btn.outline{border:1.5px solid var(--border);background:transparent;color:var(--text-muted);}
.fav-btn.danger{border:1.5px solid rgba(239,68,68,.3);background:transparent;color:#ef4444;}
.fav-btn:hover{transform:translateY(-1px);}
.fav-added{position:absolute;top:16px;right:16px;font-size:11px;color:var(--text-muted);}
.empty-state{text-align:center;padding:80px 20px;}
.empty-icon{font-size:60px;margin-bottom:20px;}
.empty-state h3{font-family:'Space Grotesk',sans-serif;font-size:22px;font-weight:700;margin-bottom:8px;}
.empty-state p{color:var(--text-muted);font-size:14px;margin-bottom:24px;}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:#1a2744;color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;}
.toast.show{opacity:1;transform:translateY(0);}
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
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search favourite pharmacies…" oninput="filterCards(this.value)">
            </div>
            <div class="topnav-right">
                <a href="pharmacies_map.php" class="icon-btn" data-link title="Browse Map"><i class="fa-solid fa-map-location-dot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_favorites">⭐ الصيدليات المفضلة</div>
            <div class="page-subtitle" id="subtitle">
                <?= count($favPharmacies) ?> صيدلية محفوظة — وصول سريع لمواقعك الموثوقة
            </div>

            <?php if (empty($favPharmacies)): ?>
            <div class="empty-state">
                <div class="empty-icon">⭐</div>
                <h3>لا توجد صيدليات مفضلة بعد</h3>
                <p>تصفّح خريطة الصيدليات واضغط على النجمة لحفظ صيدلياتك المفضلة هنا.</p>
                <a href="pharmacies_map.php" data-link style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:25px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;text-decoration:none;font-weight:700;font-size:14px">
                    <i class="fa-solid fa-map-location-dot"></i>ابحث عن صيدليات
                </a>
            </div>
            <?php else: ?>

            <div class="fav-grid" id="favGrid">
                <?php foreach ($favPharmacies as $p): ?>
                <div class="fav-card" id="fav-<?= $p['id'] ?>" data-name="<?= e(strtolower($p['name'])) ?>" data-addr="<?= e(strtolower($p['address'])) ?>">
                    <span class="fav-added">أُضيفت <?= e($p['added_ago']) ?></span>
                    <div class="fav-card-header">
                        <div class="fav-icon"><i class="fa-solid fa-building-columns"></i></div>
                        <span class="fav-status <?= $p['open_now'] ? 'open' : 'closed' ?>">
                            <?= $p['open_now'] ? 'مفتوحة الآن' : 'مغلقة' ?>
                        </span>
                    </div>
                    <div class="fav-name"><?= e($p['name']) ?></div>
                    <div class="fav-addr">
                        <i class="fa-solid fa-location-dot" style="color:var(--primary)"></i>
                        <?= e($p['address']) ?>
                    </div>
                    <div class="fav-meta">
                        <div class="fav-meta-item">
                            <i class="fa-solid fa-clock"></i>
                            <div><div class="m-label">ساعات العمل</div><div class="m-val"><?= substr($p['open_time'],0,5) ?>–<?= substr($p['close_time'],0,5) ?></div></div>
                        </div>
                        <div class="fav-meta-item">
                            <i class="fa-solid fa-star" style="color:#f59e0b"></i>
                            <div><div class="m-label">التقييم</div><div class="m-val"><?= number_format($p['rating'],1) ?> / 5.0</div></div>
                        </div>
                        <div class="fav-meta-item">
                            <i class="fa-solid fa-phone"></i>
                            <div><div class="m-label">الهاتف</div><div class="m-val" style="font-size:11px"><?= e($p['phone']) ?></div></div>
                        </div>
                        <div class="fav-meta-item">
                            <i class="fa-solid fa-pills"></i>
                            <div><div class="m-label">الأدوية</div><div class="m-val"><?= (int)$p['meds_count'] ?> متوفر</div></div>
                        </div>
                    </div>
                    <div class="fav-actions">
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= (float)$p['latitude'] ?>,<?= (float)$p['longitude'] ?>"
                           target="_blank" class="fav-btn primary">
                            <i class="fa-solid fa-directions"></i>الاتجاهات
                        </a>
                        <a href="tel:<?= e($p['phone']) ?>" class="fav-btn outline">
                            <i class="fa-solid fa-phone"></i>اتصال
                        </a>
                        <button class="fav-btn danger" onclick="removeFav(<?= $p['id'] ?>)">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:28px;padding:20px;background:linear-gradient(135deg,rgba(0,180,216,.06),rgba(46,196,182,.04));border-radius:16px;border:1px solid rgba(0,180,216,.12);display:flex;align-items:center;gap:16px">
                <div style="width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));display:flex;align-items:center;justify-content:center;color:white;font-size:20px;flex-shrink:0">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <div>
                    <div style="font-size:14px;font-weight:700;margin-bottom:2px">اكتشف المزيد من الصيدليات</div>
                    <div style="font-size:13px;color:var(--text-muted)">تصفّح الخريطة التفاعلية لجميع صيدليات معان وأضفها إلى مفضلتك.</div>
                </div>
                <a href="pharmacies_map.php" data-link style="margin-right:auto;padding:10px 20px;border-radius:10px;background:var(--primary);color:white;text-decoration:none;font-weight:700;font-size:13px;flex-shrink:0">فتح الخريطة</a>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// ── Remove favourite ──────────────────────────────────────────
async function removeFav(id) {
    if (!confirm('إزالة هذه الصيدلية من المفضلة؟')) return;
    try {
        const res  = await fetch('api/favorites.php?id=' + id, { method: 'DELETE' });
        const data = await res.json();
        if (data.success) {
            const el = document.getElementById('fav-' + id);
            if (el) {
                el.style.transition = '.4s';
                el.style.opacity    = '0';
                el.style.transform  = 'scale(.9)';
                setTimeout(() => { el.remove(); updateSubtitle(); }, 400);
            }
            showToast('Pharmacy removed from favourites');
        }
    } catch(e) { showToast('Error removing pharmacy. Please try again.'); }
}

// ── Search / filter ───────────────────────────────────────────
function filterCards(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.fav-card').forEach(card => {
        const match = !q || card.dataset.name.includes(q) || card.dataset.addr.includes(q);
        card.style.display = match ? '' : 'none';
    });
}

function updateSubtitle() {
    const count = document.querySelectorAll('.fav-card').length;
    document.getElementById('subtitle').textContent =
        count + ' saved ' + (count === 1 ? 'pharmacy' : 'pharmacies') + ' — quick access to your trusted locations';
}

// ── Toast ─────────────────────────────────────────────────────
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2800);
}

// ── Page transitions ──────────────────────────────────────────
function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
