<?php
// pharmacies_map.php — Dynamic pharmacy map with DB + Google Maps
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'map';

// ─────────────────────────────────────────────────────────────
// تحميل الصيدليات من قاعدة البيانات (المرتبطة بلوحة التحكم)
// مع الاحتفاظ ببيانات روابط Google Maps
// ─────────────────────────────────────────────────────────────

// روابط Google Maps لكل صيدلية (حسب الاسم)
$mapsLinks = [
    'صيدلية بلازما'           => 'https://maps.app.goo.gl/qAyZEUS6UL86UvFT7',
    'صيدلية بوابة معان'       => 'https://maps.app.goo.gl/wAdYCZkt2QrLD95f7',
    'صيدلية زنك'              => 'https://maps.app.goo.gl/nVRJXS7K7BUEqqJD8',
    'صيدلية عنايات'           => 'https://maps.app.goo.gl/4QhbGSwz7aZLhHfd6',
    'صيدلية منصور ابو طويلة'  => 'https://maps.app.goo.gl/Eq6isX2L5A6GJo1K6',
    'صيدلية سما زمزم'         => 'https://maps.app.goo.gl/9FeSEF4kdiFQw9JM6',
    'صيدلية عيون معان'        => 'https://maps.app.goo.gl/PN8x3pSd7cEktuEi6',
    'صيدلية إكسترا كير'       => 'https://maps.app.goo.gl/iFpNcUrWMQZB1s4v8',
    'صيدلية طيبة'             => 'https://maps.app.goo.gl/s3c5vvUHfvhzEFsEA',
    'صيدلية ميجا'             => 'https://maps.app.goo.gl/hnNpSfsC66pmd84EA',
    'صيدلية نبض معان'         => 'https://maps.app.goo.gl/xtxUbac2Pkohjk2o7',
    'صيدلية بلسم'             => 'https://maps.app.goo.gl/pePQdofSpH4apmGdA',
    'صيدلية كنزي'             => 'https://maps.app.goo.gl/uaFeaB5n4tCxdeKm7',
    'محطة الرعاية'            => 'https://maps.app.goo.gl/DhkpARcrR57aJvyz7',
    'العلاج الأمثل'           => 'https://maps.app.goo.gl/zAYFWn3NHo8MS6Wc7',
];

// البيانات الاحتياطية في حال عدم توفر قاعدة البيانات
$fallbackPharmacies = [
    ['id'=>1,'name'=>'صيدلية بلازما','address'=>'معان، الأردن','phone'=>'0321361632','latitude'=>30.19520,'longitude'=>35.73650,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.5],
    ['id'=>2,'name'=>'صيدلية بوابة معان','address'=>'بالقرب من الإشارة الضوئية، بجانب شركة أورنج، معان','phone'=>'0777169288','latitude'=>30.19150,'longitude'=>35.72800,'open_time'=>'07:00','close_time'=>'23:59','rating'=>4.3],
    ['id'=>3,'name'=>'صيدلية زنك','address'=>'معان، الأردن','phone'=>'0781712828','latitude'=>30.19380,'longitude'=>35.73100,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.2],
    ['id'=>4,'name'=>'صيدلية عنايات','address'=>'معان، الأردن','phone'=>'0321331079','latitude'=>30.19600,'longitude'=>35.73400,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>5,'name'=>'صيدلية منصور ابو طويلة','address'=>'مقابل البنك الأهلي، معان','phone'=>'0770773434','latitude'=>30.19250,'longitude'=>35.73550,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.7],
    ['id'=>6,'name'=>'صيدلية سما زمزم','address'=>'معان، الأردن','phone'=>'0776445544','latitude'=>30.19450,'longitude'=>35.72600,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
    ['id'=>7,'name'=>'صيدلية عيون معان','address'=>'معان، الأردن','phone'=>'0791903155','latitude'=>30.19700,'longitude'=>35.73750,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.5],
    ['id'=>8,'name'=>'صيدلية إكسترا كير','address'=>'معان، الأردن','phone'=>'0791903155','latitude'=>30.19100,'longitude'=>35.73200,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.6],
    ['id'=>9,'name'=>'صيدلية طيبة','address'=>'معان، الأردن','phone'=>'0321311151','latitude'=>30.19800,'longitude'=>35.73500,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>10,'name'=>'صيدلية ميجا','address'=>'معان، الأردن','phone'=>'0770542171','latitude'=>30.19050,'longitude'=>35.73850,'open_time'=>'08:00','close_time'=>'23:00','rating'=>4.6],
    ['id'=>11,'name'=>'صيدلية نبض معان','address'=>'معان، الأردن','phone'=>'0799874371','latitude'=>30.19900,'longitude'=>35.72900,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
    ['id'=>12,'name'=>'صيدلية بلسم','address'=>'معان، الأردن','phone'=>'0321316953','latitude'=>30.18900,'longitude'=>35.73300,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.2],
    ['id'=>13,'name'=>'صيدلية كنزي','address'=>'معان، الأردن','phone'=>'0776130444','latitude'=>30.20050,'longitude'=>35.73600,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.4],
    ['id'=>14,'name'=>'محطة الرعاية','address'=>'معان، الأردن','phone'=>'0771110114','latitude'=>30.18750,'longitude'=>35.72700,'open_time'=>'00:00','close_time'=>'23:59','rating'=>4.1],
    ['id'=>15,'name'=>'العلاج الأمثل','address'=>'معان، الأردن','phone'=>'0770313691','latitude'=>30.20200,'longitude'=>35.73150,'open_time'=>'08:00','close_time'=>'22:00','rating'=>4.3],
];

// محاولة تحميل الصيدليات من قاعدة البيانات
$realPharmacies = [];
try {
    $pdo = getDB();
    $dbPharmacies = $pdo->query(
        'SELECT id, name, address, phone, latitude, longitude, open_time, close_time, rating
         FROM pharmacies WHERE is_active = 1 ORDER BY id ASC'
    )->fetchAll();

    if (!empty($dbPharmacies)) {
        foreach ($dbPharmacies as $p) {
            $realPharmacies[] = [
                'id'         => (int)$p['id'],
                'name'       => $p['name'],
                'address'    => $p['address'],
                'phone'      => $p['phone'] ?? '',
                'latitude'   => (float)$p['latitude'],
                'longitude'  => (float)$p['longitude'],
                'open_time'  => $p['open_time'] ?? '08:00',
                'close_time' => $p['close_time'] ?? '22:00',
                'rating'     => (float)($p['rating'] ?? 4.0),
                'maps_link'  => $mapsLinks[$p['name']] ?? '',
            ];
        }
    } else {
        // قاعدة البيانات فارغة — استخدام البيانات الاحتياطية
        foreach ($fallbackPharmacies as $p) {
            $p['maps_link'] = $mapsLinks[$p['name']] ?? '';
            $realPharmacies[] = $p;
        }
    }
} catch (Exception $e) {
    // خطأ في الاتصال — استخدام البيانات الاحتياطية
    foreach ($fallbackPharmacies as $p) {
        $p['maps_link'] = $mapsLinks[$p['name']] ?? '';
        $realPharmacies[] = $p;
    }
}

// ─────────────────────────────────────────────────────────────
// بناء مصفوفة JavaScript
// ─────────────────────────────────────────────────────────────

$jsPharmacies = [];

$now = date('H:i');

foreach ($realPharmacies as $p) {

    $open  = $p['open_time'];
    $close = $p['close_time'];

    // التعامل مع الصيدليات التي تعمل بعد منتصف الليل
    $isOpen = ($close <= $open)
        ? ($now >= $open || $now <= $close)
        : ($now >= $open && $now <= $close);

    $jsPharmacies[] = [
        'id'        => (int)$p['id'],
        'name'      => $p['name'],
        'address'   => $p['address'],
        'phone'     => $p['phone'],
        'lat'       => (float)$p['latitude'],
        'lng'       => (float)$p['longitude'],
        'open'      => substr($open, 0, 5),
        'close'     => substr($close, 0, 5),
        'rating'    => (float)$p['rating'],
        'open_now'  => $isOpen,
        'maps_link' => $p['maps_link'],
        'meds'      => [],
    ];
}

// ─────────────────────────────────────────────────────────────
// User favourites (loaded from DB separately)
// ─────────────────────────────────────────────────────────────

$userFavIds = [];

try {
    $pdo    = getDB();
    $favStmt = $pdo->prepare('SELECT pharmacy_id FROM favorites WHERE user_id = ?');
    $favStmt->execute([$user['id']]);
    $userFavIds = array_map('intval', array_column($favStmt->fetchAll(), 'pharmacy_id'));
} catch (Exception $e) {
    // DB not required for map to function
}

// ─────────────────────────────────────────────────────────────

$mapsKey = GOOGLE_MAPS_API_KEY;

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">

    <title>خريطة الصيدليات — دواكم</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="shared.css">

    <style>
        .map-layout {
            display: grid;
            grid-template-columns: 340px 1fr;
            height: calc(100vh - 67px);
            overflow: hidden;
        }

        .pharmacy-list {
            overflow-y: auto;
            border-right: 1px solid var(--border);
            background: white;
        }

        .list-header {
            padding: 18px;
            border-bottom: 1px solid var(--border);
        }

        .list-search {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 14px;
            margin-bottom: 12px;
        }

        .list-search input {
            width: 100%;
            border: none;
            outline: none;
            background: none;
        }

        .filter-row {
            display: flex;
            gap: 8px;
        }

        .filter-chip {
            padding: 6px 12px;
            border-radius: 20px;
            border: 1px solid var(--border);
            background: white;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .filter-chip.active {
            background: #0096c7;
            color: white;
            border-color: #0096c7;
        }

        .pharm-card {
            padding: 16px 18px;
            border-bottom: 1px solid var(--border);
            cursor: pointer;
            transition: .2s;
            position: relative;
        }

        .pharm-card:hover {
            background: #f8fbff;
        }

        .pharm-card.sel {
            border-left: 4px solid #0096c7;
            background: #f4fbff;
        }

        .pharm-name {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .pharm-addr {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .pharm-meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #64748b;
        }

        .pharm-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 20px;
        }

        .pharm-badge.open {
            background: #dcfce7;
            color: #16a34a;
        }

        .pharm-badge.closed {
            background: #fee2e2;
            color: #dc2626;
        }

        .maps-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
            padding: 5px 10px;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s;
        }
        .maps-btn:hover { background: #c8e6c9; }

        .fav-star {
            position: absolute;
            left: 16px;
            bottom: 16px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: #cbd5e1;
            transition: all .25s ease;
            padding: 4px;
            line-height: 1;
        }

        .fav-star:hover {
            color: #f59e0b;
            transform: scale(1.25);
        }

        .fav-star.active {
            color: #f59e0b;
        }

        .fav-star.active:hover {
            color: #d97706;
        }

        .toast-notification {
            position: fixed;
            bottom: 28px;
            right: 28px;
            padding: 12px 22px;
            background: linear-gradient(135deg, #1e293b, #334155);
            color: white;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            z-index: 9999;
            opacity: 0;
            transform: translateY(12px);
            transition: all .35s cubic-bezier(.4,0,.2,1);
            pointer-events: none;
            box-shadow: 0 8px 25px rgba(0,0,0,.2);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toast-notification.show {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        #map {
            width: 100%;
            height: 100%;
        }
    </style>
</head>

<body>

<div class="layout">
    <?php include 'sidebar.php'; ?>

    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    id="globalSearch"
                    placeholder="ابحث عن صيدليات…"
                    oninput="filterList(this.value)">
            </div>
            <div class="topnav-right">
                <button class="icon-btn" onclick="locateMe()">
                    <i class="fa-solid fa-location-crosshairs"></i>
                </button>
            </div>
        </header>

        <div class="map-layout">
            <!-- LEFT LIST -->
            <div class="pharmacy-list">
                <div class="list-header">
                    <div class="list-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            id="sideSearch"
                            placeholder="بحث…"
                            oninput="filterList(this.value)">
                    </div>

                    <div class="filter-row">
                        <button class="filter-chip active" onclick="setFilter('all',this)">الكل</button>
                        <button class="filter-chip" onclick="setFilter('open',this)">مفتوحة</button>
                        <button class="filter-chip" onclick="setFilter('nearby',this)">قريبة</button>
                    </div>
                </div>

                <div id="pharmList"></div>
            </div>

            <!-- MAP -->
            <div id="map"></div>
        </div>
    </div>
</div>

<div class="toast-notification" id="mapToast"></div>

<script>
const PHARMACIES = <?= json_encode($jsPharmacies, JSON_UNESCAPED_UNICODE) ?>;
const USER_FAVS  = <?= json_encode($userFavIds) ?>;

let favIds       = new Set(USER_FAVS);
let map;
let markers      = {};
let infoWindows  = {};
let selectedId   = null;
let activeFilter = 'all';

// ===============================
// Render pharmacy list
// ===============================
function renderList(data){
    const container = document.getElementById('pharmList');
    if(!data.length){
        container.innerHTML = `
            <div style="padding:30px;text-align:center">
                لم يُعثر على صيدليات
            </div>
        `;
        return;
    }

    container.innerHTML = data.map(p => `
        <div class="pharm-card ${selectedId===p.id?'sel':''}" id="card-${p.id}" onclick="selectPharmacy(${p.id})">
            <div class="pharm-name">${p.name}</div>
            <div class="pharm-badge ${p.open_now?'open':'closed'}">${p.open_now?'مفتوح':'مغلق'}</div>
            <div class="pharm-addr">
                <i class="fa-solid fa-location-dot"></i> ${p.address}
            </div>
            <div class="pharm-meta">
                <span>⭐ ${p.rating.toFixed(1)}</span>
                <span>🕒 ${p.open} - ${p.close}</span>
                <span>📞 ${p.phone}</span>
            </div>
            ${p.maps_link ? `<a class="maps-btn" href="${p.maps_link}" target="_blank" onclick="event.stopPropagation()"><i class="fa-solid fa-map-location-dot"></i> فتح في خرائط جوجل</a>` : ''}
            <button class="fav-star ${favIds.has(p.id)?'active':''}" onclick="event.stopPropagation(); toggleFav(${p.id}, this)" title="${favIds.has(p.id)?'إزالة من المفضلة':'إضافة للمفضلة'}">
                <i class="fa-${favIds.has(p.id)?'solid':'regular'} fa-star"></i>
            </button>
        </div>
    `).join('');
}

// ===============================
// Filters
// ===============================
function setFilter(filter,el){
    activeFilter = filter;
    document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    applyFilters();
}

function filterList(q){
    document.getElementById('sideSearch').value   = q;
    document.getElementById('globalSearch').value = q;
    applyFilters(q);
}

function applyFilters(q){
    q = q ?? document.getElementById('sideSearch').value.toLowerCase();
    let data = PHARMACIES.filter(p => {
        const matchQ = !q || p.name.toLowerCase().includes(q) || p.address.toLowerCase().includes(q);
        const matchF = activeFilter === 'all' || (activeFilter === 'open' && p.open_now);
        return matchQ && matchF;
    });
    renderList(data);
}

// ===============================
// GOOGLE MAP INITIALIZATION
// ===============================
function initMap(){
    const maanCenter = { lat: 30.1927, lng: 35.7340 };

    map = new google.maps.Map(document.getElementById("map"), {
        center: maanCenter,
        zoom: 14, // تم تعديل الزووم لرؤية أوضح لشوارع معان
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true
    });

    // إضافة صيدليات من قاعدة البيانات كـ Markers على الخريطة
    PHARMACIES.forEach(p => {
        const marker = new google.maps.Marker({
            position: { lat: p.lat, lng: p.lng },
            map: map,
            title: p.name
        });

        const infoWindow = new google.maps.InfoWindow({
            content: `
                <div style="min-width:220px; font-family: 'DM Sans', sans-serif; direction:rtl;">
                    <h4 style="margin:0 0 8px 0; color:#0096c7; font-size:14px;">${p.name}</h4>
                    <p style="margin:0 0 5px 0; font-size:12px;">📍 ${p.address}</p>
                    <p style="margin:0 0 5px 0; font-size:12px;">⭐ ${p.rating.toFixed(1)} &nbsp;|&nbsp; 🕒 ${p.open} - ${p.close}</p>
                    <p style="margin:0 0 8px 0; font-size:12px;">📞 ${p.phone}</p>
                    ${p.maps_link ? `<a href="${p.maps_link}" target="_blank" style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;background:#0096c7;color:white;border-radius:8px;font-size:12px;text-decoration:none;font-weight:600;">🗺️ فتح في خرائط جوجل</a>` : ''}
                </div>
            `
        });

        marker.addListener('click', () => {
            // Close all other info windows first
            Object.values(infoWindows).forEach(iw => iw.close());
            infoWindow.open(map, marker);
            selectPharmacy(p.id, false);
        });

        infoWindows[p.id] = infoWindow;
        markers[p.id] = marker;
    });

    renderList(PHARMACIES);
}

// ===============================
// SELECT PHARMACY FROM LIST
// ===============================
function selectPharmacy(id, pan=true){
    selectedId = id;
    document.querySelectorAll('.pharm-card').forEach(c => c.classList.remove('sel'));
    const card = document.getElementById('card-'+id);

    if(card){
        card.classList.add('sel');
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if(markers[id]){
        // Close all open infoWindows
        Object.values(infoWindows).forEach(iw => iw.close());
        // Open this pharmacy's infoWindow
        if(infoWindows[id]) infoWindows[id].open(map, markers[id]);
        if(pan){
            map.panTo(markers[id].getPosition());
            map.setZoom(17);
        }
    }
}

// ===============================
// TOGGLE FAVOURITE
// ===============================
async function toggleFav(pharmacyId, btn) {
    try {
        const res = await fetch('api/favorites.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pharmacy_id: pharmacyId })
        });
        const data = await res.json();
        if (data.success) {
            if (data.data.action === 'added') {
                favIds.add(pharmacyId);
                btn.classList.add('active');
                btn.title = 'إزالة من المفضلة';
                btn.innerHTML = '<i class="fa-solid fa-star"></i>';
            } else {
                favIds.delete(pharmacyId);
                btn.classList.remove('active');
                btn.title = 'إضافة للمفضلة';
                btn.innerHTML = '<i class="fa-regular fa-star"></i>';
            }
            showMapToast('تم بنجاح');
        } else {
            showMapToast('⚠️ حدث خطأ، حاول مرة أخرى');
        }
    } catch (e) {
        showMapToast('⚠️ حدث خطأ في الاتصال');
    }
}

// ===============================
// TOAST NOTIFICATION
// ===============================
function showMapToast(msg) {
    const t = document.getElementById('mapToast');
    t.innerHTML = msg;
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2500);
}

// Fallback in case Google Maps API fails to load
window.gm_authFailure = function() {
    document.getElementById('map').innerHTML = `
        <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; flex-direction:column; background:#f8fafc; font-family:Arial; padding:20px; box-sizing:border-box;">
            <h3 style="margin-bottom:10px;color:#dc2626;">Google Maps API Loading Error</h3>
            <p style="color:#64748b; margin-bottom:15px;">Showing Ma'an Map Fallback (Embed Mode)</p>
            <iframe width="100%" height="85%" style="border:0; border-radius:12px;" loading="lazy" allowfullscreen src="https://maps.google.com/maps?q=30.1927,35.7340&z=14&output=embed"></iframe>
        </div>
    `;
};
</script>

<!-- تم إصلاح السكربت هنا ليعمل بشكل ديناميكي ويستدعي الـ Variable الصحيح -->
<script src="https://maps.googleapis.com/maps/api/js?key=<?= $mapsKey ?>&callback=initMap" async defer></script>

</body>
</html>