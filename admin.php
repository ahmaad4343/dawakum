<?php
// admin.php — لوحة تحكم المدير
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireAdmin();
$activePage = 'admin';
$pdo        = getDB();

// إحصائيات المنصة
$totalUsers     = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role="user"')->fetchColumn();
$totalPharms    = (int)$pdo->query('SELECT COUNT(*) FROM pharmacies WHERE is_active=1')->fetchColumn();
$totalAiMsgs    = (int)$pdo->query('SELECT COUNT(*) FROM ai_messages WHERE role="user"')->fetchColumn();
$totalArticles  = (int)$pdo->query('SELECT COUNT(*) FROM health_articles')->fetchColumn();
$newUsers7d     = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 7 DAY AND role="user"')->fetchColumn();
$newChats7d     = (int)$pdo->query('SELECT COUNT(*) FROM ai_messages WHERE created_at >= NOW() - INTERVAL 7 DAY AND role="user"')->fetchColumn();

// آخر المستخدمين
$recentUsers = $pdo->query(
    'SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 10'
)->fetchAll();

// سجلات الذكاء الاصطناعي
$recentAiLogs = $pdo->query(
    'SELECT m.content, m.created_at, m.tokens_used, u.full_name, u.email
     FROM ai_messages m JOIN users u ON u.id = m.user_id
     WHERE m.role = "user" ORDER BY m.created_at DESC LIMIT 8'
)->fetchAll();

// سجل المدير
$adminLogs = $pdo->query(
    'SELECT al.action, al.target_type, al.created_at, u.full_name
     FROM admin_logs al JOIN users u ON u.id = al.admin_id
     ORDER BY al.created_at DESC LIMIT 8'
)->fetchAll();

// الصيدليات
$pharmList = $pdo->query(
    'SELECT p.id, p.name, p.address, p.phone, p.rating, p.is_active,
            COUNT(pm.medicine_id) AS med_count
     FROM pharmacies p LEFT JOIN pharmacy_medicines pm ON pm.pharmacy_id = p.id
     GROUP BY p.id ORDER BY p.id ASC'
)->fetchAll();

// رسائل الذكاء الاصطناعي يومياً (آخر 14 يوم)
$aiDailyRaw = $pdo->query(
    'SELECT DATE(created_at) AS day, COUNT(*) AS cnt
     FROM ai_messages WHERE role="user" AND created_at >= NOW() - INTERVAL 14 DAY
     GROUP BY day ORDER BY day ASC'
)->fetchAll();
$aiDailyMap = array_column($aiDailyRaw, 'cnt', 'day');

$chartDays = $chartCnts = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[] = date('M j', strtotime($d));
    $chartCnts[] = (int)($aiDailyMap[$d] ?? 0);
}

// إعدادات الموقع
$siteSettings = $pdo->query(
    'SELECT setting_key, setting_value, label, setting_group FROM site_settings ORDER BY setting_group, setting_key'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>لوحة التحكم — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.admin-tabs{display:flex;gap:4px;background:white;border:1px solid var(--border);border-radius:var(--radius);padding:6px;margin-bottom:24px;flex-wrap:wrap;}
.atab{padding:10px 18px;border-radius:12px;border:none;background:none;font-size:13px;font-weight:600;cursor:pointer;color:var(--text-muted);font-family:'DM Sans',sans-serif;transition:.2s;display:flex;align-items:center;gap:7px;}
.atab:hover{background:var(--surface2);color:var(--text);}
.atab.active{background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;}
.apanel{display:none;}
.apanel.active{display:block;}
.stat-row{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:16px;margin-bottom:24px;}
.astat{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:20px;display:flex;align-items:center;gap:14px;}
.astat-icon{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
.astat-val{font-family:'Space Grotesk',sans-serif;font-size:26px;font-weight:700;}
.astat-label{font-size:12px;color:var(--text-muted);}
.astat-delta{font-size:11px;font-weight:600;color:#16a34a;margin-top:2px;}
.acard{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:24px;margin-bottom:20px;}
.acard h3{font-family:'Space Grotesk',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;}
table{width:100%;border-collapse:collapse;font-size:13px;}
th{text-align:right;padding:10px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:1px solid var(--border);}
td{padding:11px 12px;border-bottom:1px solid var(--border);color:var(--text);}
tr:last-child td{border:none;}
tr:hover td{background:var(--surface2);}
.badge{display:inline-block;padding:3px 8px;border-radius:8px;font-size:11px;font-weight:700;}
.badge.active{background:rgba(34,197,94,.12);color:#16a34a;}
.badge.inactive{background:rgba(239,68,68,.1);color:#dc2626;}
.badge.admin{background:linear-gradient(135deg,#ef4444,#f97316);color:white;}
.badge.user{background:rgba(0,150,199,.1);color:var(--primary);}
.act-btn{padding:5px 10px;border-radius:7px;border:1.5px solid var(--border);background:none;font-size:11px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;color:var(--text-muted);}
.act-btn:hover{border-color:var(--primary);color:var(--primary);}
.act-btn.danger:hover{border-color:#ef4444;color:#ef4444;}
.chart-wrap{height:220px;position:relative;}
.settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.sgroup{background:var(--surface2);border-radius:12px;padding:16px;margin-bottom:16px;}
.sgroup h4{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:12px;}
.sfield{margin-bottom:12px;}
.sfield label{display:block;font-size:12px;font-weight:600;color:var(--text);margin-bottom:5px;}
.sfield input,.sfield textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:13px;outline:none;background:white;}
.sfield input:focus,.sfield textarea:focus{border-color:var(--primary-light);}
.sfield textarea{min-height:80px;resize:vertical;}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:#1a2744;color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;}
.toast.show{opacity:1;transform:translateY(0);}
.toast.success{background:#16a34a;}
.toast.error{background:#dc2626;}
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
                <i class="fa-solid fa-shield-halved" style="color:var(--primary)"></i>
                <input type="text" placeholder="لوحة التحكم" readonly style="cursor:default">
            </div>
            <div class="topnav-right">
                <span style="font-size:11px;font-weight:700;padding:4px 10px;border-radius:10px;background:linear-gradient(135deg,#ef4444,#f97316);color:white">مدير</span>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title">🛡️ لوحة التحكم</div>
            <div class="page-subtitle">نظرة عامة · مسجّل كـ <?= e($user['name']) ?></div>

            <!-- التبويبات -->
            <div class="admin-tabs">
                <button class="atab active" onclick="showTab('overview',this)"><i class="fa-solid fa-chart-pie"></i>نظرة عامة</button>
                <button class="atab" onclick="showTab('users',this)"><i class="fa-solid fa-users"></i>المستخدمون</button>
                <button class="atab" onclick="showTab('pharmacies',this)"><i class="fa-solid fa-building-columns"></i>الصيدليات</button>
                <button class="atab" onclick="showTab('ai-logs',this)"><i class="fa-solid fa-robot"></i>سجل الذكاء الاصطناعي</button>
                <button class="atab" onclick="showTab('site-settings',this)"><i class="fa-solid fa-gear"></i>الإعدادات</button>
                <button class="atab" onclick="showTab('activity',this)"><i class="fa-solid fa-list-check"></i>سجل النشاط</button>
            </div>

            <!-- نظرة عامة -->
            <div class="apanel active" id="tab-overview">
                <div class="stat-row">
                    <div class="astat"><div class="astat-icon" style="background:#dbeafe">👥</div><div><div class="astat-val"><?= $totalUsers ?></div><div class="astat-label">إجمالي المستخدمين</div><div class="astat-delta">+<?= $newUsers7d ?> هذا الأسبوع</div></div></div>
                    <div class="astat"><div class="astat-icon" style="background:#dcfce7">🏥</div><div><div class="astat-val"><?= $totalPharms ?></div><div class="astat-label">الصيدليات النشطة</div></div></div>
                    <div class="astat"><div class="astat-icon" style="background:#ede9fe">🤖</div><div><div class="astat-val"><?= $totalAiMsgs ?></div><div class="astat-label">استفسارات الذكاء الاصطناعي</div><div class="astat-delta">+<?= $newChats7d ?> هذا الأسبوع</div></div></div>
                    <div class="astat"><div class="astat-icon" style="background:#fef9c3">📰</div><div><div class="astat-val"><?= $totalArticles ?></div><div class="astat-label">المقالات الصحية</div></div></div>
                </div>

                <div class="acard">
                    <h3>استخدام الذكاء الاصطناعي (آخر 14 يوم)</h3>
                    <div class="chart-wrap"><canvas id="aiChart"></canvas></div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                    <div class="acard">
                        <h3>آخر المستخدمين</h3>
                        <table>
                            <thead><tr><th>الاسم</th><th>الدور</th><th>التسجيل</th></tr></thead>
                            <tbody>
                            <?php foreach (array_slice($recentUsers, 0, 5) as $u): ?>
                            <tr>
                                <td><?= e($u['full_name']) ?><br><small style="color:var(--text-muted)"><?= e($u['email']) ?></small></td>
                                <td><span class="badge <?= $u['role'] ?>"><?= $u['role'] === 'admin' ? 'مدير' : 'مستخدم' ?></span></td>
                                <td><?= date('M j', strtotime($u['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="acard">
                        <h3>آخر إجراءات المدير</h3>
                        <table>
                            <thead><tr><th>المدير</th><th>الإجراء</th><th>متى</th></tr></thead>
                            <tbody>
                            <?php if (empty($adminLogs)): ?>
                            <tr><td colspan="3" style="text-align:center;color:var(--text-muted)">لا توجد إجراءات بعد</td></tr>
                            <?php else: foreach ($adminLogs as $log): ?>
                            <tr>
                                <td><?= e($log['full_name']) ?></td>
                                <td><code style="font-size:11px;background:var(--surface2);padding:2px 6px;border-radius:4px"><?= e($log['action']) ?></code></td>
                                <td><?= timeAgo($log['created_at']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- المستخدمون -->
            <div class="apanel" id="tab-users">
                <div class="acard">
                    <h3>جميع المستخدمين <span style="font-size:12px;font-weight:400;color:var(--text-muted)"><?= $totalUsers ?> مستخدم</span></h3>
                    <table>
                        <thead><tr><th>#</th><th>الاسم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th>التسجيل</th><th>إجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentUsers as $u): ?>
                        <tr id="user-row-<?= $u['id'] ?>">
                            <td><?= $u['id'] ?></td>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="badge <?= $u['role'] ?>"><?= $u['role'] === 'admin' ? 'مدير' : 'مستخدم' ?></span></td>
                            <td><span class="badge <?= $u['is_active'] ? 'active' : 'inactive' ?>"><?= $u['is_active'] ? 'نشط' : 'معطّل' ?></span></td>
                            <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['id'] !== (int)$user['id']): ?>
                                <button class="act-btn" onclick="toggleUserStatus(<?= $u['id'] ?>, <?= $u['is_active'] ?>)"><?= $u['is_active'] ? 'تعطيل' : 'تفعيل' ?></button>
                                <button class="act-btn danger" onclick="deleteUser(<?= $u['id'] ?>)">حذف</button>
                                <?php else: ?>
                                <span style="font-size:11px;color:var(--text-muted)">المدير الحالي</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- الصيدليات -->
            <div class="apanel" id="tab-pharmacies">
                <div class="acard">
                    <h3>الصيدليات <button onclick="showAddPharmacy()" style="font-size:12px;font-weight:700;padding:7px 14px;border-radius:10px;border:none;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;cursor:pointer;font-family:'DM Sans',sans-serif;">+ إضافة صيدلية</button></h3>
                    <table>
                        <thead><tr><th>#</th><th>الاسم</th><th>العنوان</th><th>الهاتف</th><th>التقييم</th><th>الأدوية</th><th>الحالة</th><th>إجراءات</th></tr></thead>
                        <tbody>
                        <?php foreach ($pharmList as $ph): ?>
                        <tr>
                            <td><?= $ph['id'] ?></td>
                            <td><?= e($ph['name']) ?></td>
                            <td><?= e($ph['address']) ?></td>
                            <td><?= e($ph['phone']) ?></td>
                            <td>⭐ <?= number_format($ph['rating'],1) ?></td>
                            <td><?= (int)$ph['med_count'] ?></td>
                            <td><span class="badge <?= $ph['is_active'] ? 'active' : 'inactive' ?>"><?= $ph['is_active'] ? 'نشطة' : 'مخفية' ?></span></td>
                            <td>
                                <button class="act-btn danger" onclick="deletePharmacy(<?= $ph['id'] ?>)">حذف</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- سجل الذكاء الاصطناعي -->
            <div class="apanel" id="tab-ai-logs">
                <div class="acard">
                    <h3>آخر استفسارات الذكاء الاصطناعي</h3>
                    <table>
                        <thead><tr><th>المستخدم</th><th>الاستفسار</th><th>الرموز</th><th>متى</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentAiLogs as $log): ?>
                        <tr>
                            <td><?= e($log['full_name']) ?><br><small style="color:var(--text-muted)"><?= e($log['email']) ?></small></td>
                            <td style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($log['content']) ?></td>
                            <td><?= (int)$log['tokens_used'] ?></td>
                            <td><?= timeAgo($log['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- الإعدادات -->
            <div class="apanel" id="tab-site-settings">
                <div class="acard">
                    <h3>إعدادات الموقع</h3>
                    <form onsubmit="saveSiteSettings(event)">
                        <?php
                        $grouped = [];
                        foreach ($siteSettings as $s) { $grouped[$s['setting_group']][] = $s; }
                        foreach ($grouped as $group => $settings):
                        ?>
                        <div class="sgroup">
                            <h4>إعدادات <?= ucfirst($group) ?></h4>
                            <?php foreach ($settings as $s): ?>
                            <div class="sfield">
                                <label for="ss_<?= e($s['setting_key']) ?>"><?= e($s['label'] ?: $s['setting_key']) ?></label>
                                <?php if (strlen($s['setting_value'] ?? '') > 80): ?>
                                <textarea id="ss_<?= e($s['setting_key']) ?>" name="<?= e($s['setting_key']) ?>"><?= e($s['setting_value']) ?></textarea>
                                <?php else: ?>
                                <input type="<?= (strpos($s['setting_key'], 'key') !== false) ? 'password' : 'text' ?>"
                                       id="ss_<?= e($s['setting_key']) ?>" name="<?= e($s['setting_key']) ?>"
                                       value="<?= e($s['setting_value']) ?>">
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="save-btn" style="padding:12px 28px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;">
                            حفظ جميع الإعدادات
                        </button>
                    </form>
                </div>
            </div>

            <!-- سجل النشاط -->
            <div class="apanel" id="tab-activity">
                <div class="acard">
                    <h3>سجل نشاط المدير</h3>
                    <?php if (empty($adminLogs)): ?>
                    <p style="text-align:center;color:var(--text-muted);padding:24px">لا يوجد نشاط مسجّل بعد.</p>
                    <?php else: ?>
                    <table>
                        <thead><tr><th>المدير</th><th>الإجراء</th><th>الهدف</th><th>متى</th></tr></thead>
                        <tbody>
                        <?php foreach ($adminLogs as $log): ?>
                        <tr>
                            <td><?= e($log['full_name']) ?></td>
                            <td><code style="font-size:11px;background:var(--surface2);padding:2px 6px;border-radius:4px"><?= e($log['action']) ?></code></td>
                            <td><?= e($log['target_type'] ?? '—') ?></td>
                            <td><?= timeAgo($log['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function showTab(id, el) {
    document.querySelectorAll('.apanel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.atab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + id).classList.add('active');
    el.classList.add('active');
}

// رسم بياني لاستخدام الذكاء الاصطناعي
new Chart(document.getElementById('aiChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartDays) ?>,
        datasets: [{
            label: 'استفسارات',
            data: <?= json_encode($chartCnts) ?>,
            backgroundColor: 'rgba(0,180,216,.18)',
            borderColor: '#00b4d8',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { family: 'DM Sans' } }, grid: { color: 'rgba(0,0,0,.04)' } },
            x: { grid: { display: false }, ticks: { font: { family: 'DM Sans', size: 11 } } }
        }
    }
});

// إدارة المستخدمين
async function toggleUserStatus(id, currentStatus) {
    if (!confirm('هل تريد تغيير حالة المستخدم؟')) return;
    const res  = await fetch('api/admin.php?resource=users&id=' + id, {
        method:  'PUT',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ is_active: currentStatus ? 0 : 1 })
    });
    const data = await res.json();
    if (data.success) { showToast('تم تحديث حالة المستخدم.'); setTimeout(() => location.reload(), 1200); }
    else showToast(data.message || 'حدث خطأ.', 'error');
}

async function deleteUser(id) {
    if (!confirm('هل تريد حذف هذا المستخدم نهائياً؟ لا يمكن التراجع.')) return;
    const res  = await fetch('api/admin.php?resource=users&id=' + id, { method: 'DELETE' });
    const data = await res.json();
    if (data.success) { document.getElementById('user-row-' + id)?.remove(); showToast('تم حذف المستخدم.'); }
    else showToast(data.message || 'حدث خطأ.', 'error');
}

async function deletePharmacy(id) {
    if (!confirm('هل تريد حذف هذه الصيدلية؟')) return;
    const res  = await fetch('api/pharmacies.php?id=' + id, { method: 'DELETE' });
    const data = await res.json();
    if (data.success) { showToast('تم حذف الصيدلية.'); setTimeout(() => location.reload(), 1200); }
    else showToast(data.message || 'حدث خطأ.', 'error');
}

function showAddPharmacy() {
    const name    = prompt('اسم الصيدلية:'); if (!name) return;
    const address = prompt('العنوان:');       if (!address) return;
    const lat     = prompt('خط العرض (مثال: 30.2021):');
    const lng     = prompt('خط الطول (مثال: 35.7349):');
    const phone   = prompt('رقم الهاتف (اختياري):') || '';
    fetch('api/pharmacies.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, address, latitude: lat, longitude: lng, phone })
    }).then(r => r.json()).then(d => {
        if (d.success) { showToast('تمت إضافة الصيدلية!'); setTimeout(() => location.reload(), 1200); }
        else showToast(d.message || 'حدث خطأ.', 'error');
    });
}

async function saveSiteSettings(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const settings = {};
    formData.forEach((val, key) => { settings[key] = val; });
    const res  = await fetch('api/admin.php?resource=site_settings', {
        method:  'PUT',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ settings })
    });
    const data = await res.json();
    showToast(data.success ? 'تم حفظ الإعدادات!' : (data.message || 'حدث خطأ.'), data.success ? 'success' : 'error');
}

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'toast show ' + type;
    setTimeout(() => t.classList.remove('show'), 3000);
}

function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
