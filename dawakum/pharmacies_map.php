<?php
// pharmacies_map.php — Dynamic pharmacy map with DB + Google Maps
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'map';

// Load pharmacies from DB
$pdo  = getDB();
$stmt = $pdo->query(
    'SELECT p.id, p.name, p.address, p.phone, p.latitude, p.longitude,
            p.open_time, p.close_time, p.rating, p.rating_count,
            GROUP_CONCAT(pm.medicine_id) AS med_ids,
            GROUP_CONCAT(m.name SEPARATOR "||") AS med_names
     FROM pharmacies p
     LEFT JOIN pharmacy_medicines pm ON pm.pharmacy_id = p.id AND pm.in_stock = 1
     LEFT JOIN medicines m ON m.id = pm.medicine_id
     WHERE p.is_active = 1
     GROUP BY p.id
     ORDER BY p.rating DESC'
);
$pharmacies = $stmt->fetchAll();

// Build JS-safe array
$jsPharmacies = [];
foreach ($pharmacies as $p) {
    $now     = date('H:i');
    $open    = $p['open_time']  ?? '00:00';
    $close   = $p['close_time'] ?? '23:59';
    $isOpen  = ($close <= $open)
               ? ($now >= $open || $now <= $close)
               : ($now >= $open && $now <= $close);

    $meds = [];
    if ($p['med_ids']) {
        $ids   = explode(',', $p['med_ids']);
        $names = explode('||', $p['med_names']);
        foreach ($ids as $i => $mid) {
            $meds[] = ['id' => (int)$mid, 'name' => $names[$i] ?? ''];
        }
    }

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
        'meds'      => $meds,
    ];
}

// Load user's favourited pharmacy IDs
$favStmt = $pdo->prepare('SELECT pharmacy_id FROM favorites WHERE user_id = ?');
$favStmt->execute([$user['id']]);
$userFavIds = array_column($favStmt->fetchAll(), 'pharmacy_id');
$userFavIds = array_map('intval', $userFavIds);

$mapsKey = GOOGLE_MAPS_API_KEY;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Pharmacy Map — Dawakum</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
.map-layout{display:grid;grid-template-columns:340px 1fr;gap:0;height:calc(100vh - 67px);overflow:hidden;}
.pharmacy-list{overflow-y:auto;border-right:1px solid var(--border);background:white;display:flex;flex-direction:column;}
.pharmacy-list::-webkit-scrollbar{width:4px;}
.pharmacy-list::-webkit-scrollbar-thumb{background:rgba(0,150,199,.2);border-radius:4px;}
.list-header{padding:18px 20px;border-bottom:1px solid var(--border);flex-shrink:0;}
.list-search{display:flex;align-items:center;gap:10px;background:var(--surface2);border:1.5px solid var(--border);border-radius:10px;padding:10px 14px;margin-bottom:12px;}
.list-search input{border:none;outline:none;background:none;font-family:'DM Sans',sans-serif;font-size:13px;color:var(--text);width:100%;}
.list-search i{color:var(--text-muted);font-size:13px;}
.filter-row{display:flex;gap:8px;flex-wrap:wrap;}
.filter-chip{padding:5px 12px;border-radius:16px;border:1.5px solid var(--border);background:transparent;font-size:12px;font-weight:600;cursor:pointer;color:var(--text-muted);transition:.2s;font-family:'DM Sans',sans-serif;}
.filter-chip.active,.filter-chip:hover{background:var(--primary);border-color:var(--primary);color:white;}
.pharm-card{padding:16px 20px;border-bottom:1px solid var(--border);cursor:pointer;transition:.2s;position:relative;}
.pharm-card:hover,.pharm-card.sel{background:rgba(0,150,199,.04);}
.pharm-card.sel{border-left:3px solid var(--primary);}
.pharm-header{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:8px;}
.pharm-name{font-size:14px;font-weight:700;color:var(--text);flex:1;}
.pharm-badge{font-size:10px;font-weight:700;padding:3px 8px;border-radius:10px;flex-shrink:0;}
.pharm-badge.open{background:rgba(34,197,94,.12);color:#16a34a;}
.pharm-badge.closed{background:rgba(239,68,68,.1);color:#dc2626;}
.pharm-addr{font-size:12px;color:var(--text-muted);margin-bottom:6px;display:flex;align-items:center;gap:5px;}
.pharm-meta{display:flex;gap:14px;font-size:12px;color:var(--text-muted);}
.pharm-meta span{display:flex;align-items:center;gap:4px;}
.pharm-meta i{font-size:11px;color:var(--primary);}
.fav-star{position:absolute;bottom:14px;right:16px;background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-muted);transition:.2s;}
.fav-star.active{color:#f59e0b;}
.fav-star:hover{transform:scale(1.2);}
#map{width:100%;height:100%;}
.map-no-key{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;background:var(--surface2);gap:12px;color:var(--text-muted);font-size:14px;text-align:center;padding:40px;}
.map-no-key i{font-size:48px;color:var(--primary);margin-bottom:8px;}
.map-no-key code{background:var(--surface);border:1px solid var(--border);padding:6px 12px;border-radius:8px;font-size:12px;color:var(--text);}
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
                <input type="text" id="globalSearch" placeholder="Search pharmacies or medicines…" oninput="filterList(this.value)">
            </div>
            <div class="topnav-right">
                <button class="icon-btn" onclick="locateMe()" title="Locate me"><i class="fa-solid fa-location-crosshairs"></i></button>
                <a href="favorite_pharmacies.php" class="icon-btn" data-link title="Favourites"><i class="fa-solid fa-star"></i></a>
            </div>
        </header>

        <div class="map-layout">
            <!-- Pharmacy list -->
            <div class="pharmacy-list">
                <div class="list-header">
                    <div class="list-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="sideSearch" placeholder="Search pharmacies…" oninput="filterList(this.value)">
                    </div>
                    <div class="filter-row">
                        <button class="filter-chip active" onclick="setFilter('all',this)">All</button>
                        <button class="filter-chip" onclick="setFilter('open',this)">Open Now</button>
                        <button class="filter-chip" onclick="setFilter('nearby',this)">Nearby</button>
                    </div>
                </div>
                <div id="pharmList"></div>
            </div>

            <!-- Google Map -->
            <div id="mapContainer">
                <?php if (!$mapsKey || $mapsKey === 'YOUR_GOOGLE_MAPS_API_KEY_HERE'): ?>
                <div class="map-no-key">
                    <i class="fa-solid fa-map"></i>
                    <strong>Google Maps API Key Required</strong>
                    <p>Add your API key in <code>config/constants.php</code></p>
                    <p style="font-size:12px;margin-top:8px">Get one free at <a href="https://console.cloud.google.com" target="_blank" style="color:var(--primary)">console.cloud.google.com</a></p>
                </div>
                <?php else: ?>
                <div id="map"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const PHARMACIES  = <?= json_encode($jsPharmacies, JSON_UNESCAPED_UNICODE) ?>;
const USER_FAVS   = <?= json_encode($userFavIds) ?>;
let favIds        = new Set(USER_FAVS);
let activeFilter  = 'all';
let userLat       = null, userLng = null;
let map, markers  = {};
let selectedId    = null;

// ── Render pharmacy list ───────────────────────────────────────
function renderList(data) {
    const container = document.getElementById('pharmList');
    if (!data.length) {
        container.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-muted);font-size:13px">No pharmacies found</div>';
        return;
    }
    container.innerHTML = data.map(p => `
        <div class="pharm-card ${selectedId===p.id?'sel':''}" id="card-${p.id}" onclick="selectPharmacy(${p.id})">
            <div class="pharm-header">
                <div class="pharm-name">${p.name}</div>
                <span class="pharm-badge ${p.open_now?'open':'closed'}">${p.open_now?'Open':'Closed'}</span>
            </div>
            <div class="pharm-addr"><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i>${p.address}</div>
            <div class="pharm-meta">
                <span><i class="fa-solid fa-star" style="color:#f59e0b"></i>${p.rating.toFixed(1)}</span>
                <span><i class="fa-solid fa-clock"></i>${p.open}–${p.close}</span>
                <span><i class="fa-solid fa-pills"></i>${p.meds.length} meds</span>
                ${p.distance_km!=null?`<span><i class="fa-solid fa-route"></i>${p.distance_km} km</span>`:''}
            </div>
            <button class="fav-star ${favIds.has(p.id)?'active':''}" onclick="toggleFav(event,${p.id})" title="Favourite">
                <i class="fa-${favIds.has(p.id)?'solid':'regular'} fa-star"></i>
            </button>
        </div>
    `).join('');
}

// ── Filter helpers ────────────────────────────────────────────
function setFilter(f, el) {
    activeFilter = f;
    document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    applyFilters();
}

function filterList(q) {
    document.getElementById('sideSearch').value = q;
    document.getElementById('globalSearch').value = q;
    applyFilters(q);
}

function applyFilters(q) {
    q = q ?? document.getElementById('sideSearch').value.toLowerCase();
    let data = PHARMACIES.filter(p => {
        const matchQ = !q || p.name.toLowerCase().includes(q) ||
                       p.address.toLowerCase().includes(q) ||
                       p.meds.some(m => m.name.toLowerCase().includes(q));
        const matchF = activeFilter === 'all' ||
                       (activeFilter === 'open'   && p.open_now) ||
                       (activeFilter === 'nearby' && p.distance_km != null && p.distance_km <= 2);
        return matchQ && matchF;
    });
    if (activeFilter === 'nearby' && userLat) {
        data.sort((a, b) => (a.distance_km ?? 999) - (b.distance_km ?? 999));
    }
    renderList(data);
}

// ── Google Maps integration ───────────────────────────────────
function initMap() {
    const center = { lat: 30.2021, lng: 35.7349 };
    map = new google.maps.Map(document.getElementById('map'), {
        zoom: 14, center,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true,
        styles: [
            { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#e8f4fc' }] },
            { featureType: 'road',  elementType: 'geometry', stylers: [{ color: '#ffffff' }] },
        ]
    });

    PHARMACIES.forEach(p => {
        const marker = new google.maps.Marker({
            position: { lat: p.lat, lng: p.lng },
            map,
            title: p.name,
            icon: {
                url: `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(
                    `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="44" viewBox="0 0 36 44">
                        <ellipse cx="18" cy="40" rx="8" ry="3" fill="rgba(0,0,0,.15)"/>
                        <path d="M18 2C10.3 2 4 8.3 4 16c0 11 14 26 14 26S32 27 32 16C32 8.3 25.7 2 18 2z"
                              fill="${p.open_now ? '#0096c7' : '#94a3b8'}"/>
                        <text x="18" y="20" text-anchor="middle" font-family="sans-serif"
                              font-size="14" fill="white">+</text>
                    </svg>`
                )}`,
                scaledSize: new google.maps.Size(36, 44),
                anchor: new google.maps.Point(18, 44),
            }
        });

        const infoContent = `
            <div style="font-family:'DM Sans',sans-serif;min-width:220px;padding:4px">
                <div style="font-weight:700;font-size:14px;color:#1a2744;margin-bottom:4px">${p.name}</div>
                <div style="font-size:12px;color:#6b7a99;margin-bottom:8px">${p.address}</div>
                <div style="display:flex;gap:12px;font-size:12px;margin-bottom:10px">
                    <span style="color:#16a34a;font-weight:600">${p.open_now ? '● Open Now' : '● Closed'}</span>
                    <span>⭐ ${p.rating.toFixed(1)}</span>
                    <span>💊 ${p.meds.length} medicines</span>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="https://www.google.com/maps/dir/?api=1&destination=${p.lat},${p.lng}"
                       target="_blank"
                       style="flex:1;text-align:center;padding:7px;border-radius:8px;background:#0096c7;color:white;text-decoration:none;font-size:12px;font-weight:700">
                       Directions
                    </a>
                    <a href="tel:${p.phone}"
                       style="padding:7px 12px;border-radius:8px;border:1px solid #e2e8f0;font-size:12px;color:#1a2744;text-decoration:none;font-weight:600">
                       📞 Call
                    </a>
                </div>
            </div>`;

        const infoWindow = new google.maps.InfoWindow({ content: infoContent });

        marker.addListener('click', () => {
            Object.values(markers).forEach(m => m.iw?.close());
            infoWindow.open(map, marker);
            selectPharmacy(p.id, false);
        });

        marker.iw = infoWindow;
        markers[p.id] = marker;
    });
}

function selectPharmacy(id, panToMap = true) {
    selectedId = id;
    document.querySelectorAll('.pharm-card').forEach(c => c.classList.remove('sel'));
    const card = document.getElementById('card-' + id);
    if (card) { card.classList.add('sel'); card.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }

    if (panToMap && map && markers[id]) {
        map.panTo(markers[id].getPosition());
        map.setZoom(16);
    }
}

// ── Favourites ────────────────────────────────────────────────
async function toggleFav(e, id) {
    e.stopPropagation();
    try {
        const res  = await fetch('api/favorites.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pharmacy_id: id })
        });
        const data = await res.json();
        if (data.success) {
            if (data.action === 'added') favIds.add(id);
            else                        favIds.delete(id);
            applyFilters();
        }
    } catch(err) { console.error('Fav error:', err); }
}

// ── Geolocation ───────────────────────────────────────────────
function locateMe() {
    if (!navigator.geolocation) return alert('Geolocation not supported.');
    navigator.geolocation.getCurrentPosition(pos => {
        userLat = pos.coords.latitude;
        userLng = pos.coords.longitude;

        // Calculate distances
        PHARMACIES.forEach(p => {
            const R = 6371;
            const dLat = (p.lat - userLat) * Math.PI / 180;
            const dLng = (p.lng - userLng) * Math.PI / 180;
            const a = Math.sin(dLat/2)**2 + Math.cos(userLat*Math.PI/180) *
                      Math.cos(p.lat*Math.PI/180) * Math.sin(dLng/2)**2;
            p.distance_km = +(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a))).toFixed(2);
        });

        if (map) {
            new google.maps.Marker({
                position: { lat: userLat, lng: userLng },
                map,
                title: 'You are here',
                icon: { url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png' }
            });
            map.panTo({ lat: userLat, lng: userLng });
            map.setZoom(14);
        }

        applyFilters();
    }, () => alert('Could not access your location.'));
}

// ── Page transition ───────────────────────────────────────────
function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}

// ── Init ──────────────────────────────────────────────────────
renderList(PHARMACIES);
</script>

<?php if ($mapsKey && $mapsKey !== 'YOUR_GOOGLE_MAPS_API_KEY_HERE'): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= e($mapsKey) ?>&callback=initMap&libraries=places" async defer></script>
<?php endif; ?>
</body>
</html>
