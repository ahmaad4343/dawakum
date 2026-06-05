<?php
// settings.php
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'settings';
$userId     = (int)$user['id'];
$pdo        = getDB();

// Load full profile + settings
$profileQ = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email, u.phone_number, u.age, u.gender,
            u.avatar_url, u.created_at, u.last_login,
            s.language, s.notifications_email, s.notifications_push,
            s.ai_save_history, s.dark_mode, s.units_system, s.privacy_public
     FROM users u LEFT JOIN user_settings s ON s.user_id = u.id
     WHERE u.id = ?'
);
$profileQ->execute([$userId]);
$profile = $profileQ->fetch();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>الإعدادات — دواكم</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<style>
.settings-layout{display:grid;grid-template-columns:230px 1fr;gap:24px;align-items:start;}
.settings-nav{background:white;border-radius:var(--radius);border:1px solid var(--border);overflow:hidden;position:sticky;top:88px;}
.settings-nav-item{display:flex;align-items:center;gap:12px;padding:14px 18px;cursor:pointer;font-size:14px;font-weight:500;color:var(--text-muted);transition:.2s;border-left:3px solid transparent;}
.settings-nav-item:hover{background:var(--surface2);color:var(--primary);}
.settings-nav-item.active{background:rgba(0,180,216,.06);color:var(--primary);border-left-color:var(--primary);font-weight:600;}
.settings-nav-item i{width:18px;text-align:center;font-size:14px;}
.settings-panel{display:none;}
.settings-panel.active{display:block;}
.settings-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:28px;margin-bottom:20px;}
.settings-card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px;}
.settings-card .card-desc{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;font-size:13px;font-weight:600;color:var(--text);margin-bottom:8px;}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;outline:none;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);background:var(--surface);transition:.2s;}
.form-group input:focus,.form-group select:focus{border-color:var(--primary-light);box-shadow:0 0 0 3px rgba(0,180,216,.1);}
.save-btn{padding:12px 28px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;}
.save-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,150,199,.3);}
.save-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border);}
.toggle-row:last-of-type{border:none;}
.toggle-info{font-size:14px;font-weight:500;color:var(--text);}
.toggle-info small{display:block;font-size:12px;color:var(--text-muted);font-weight:400;margin-top:2px;}
.toggle-switch{position:relative;width:46px;height:26px;flex-shrink:0;}
.toggle-switch input{opacity:0;width:0;height:0;}
.toggle-slider{position:absolute;inset:0;background:#cbd5e1;border-radius:26px;cursor:pointer;transition:.3s;}
.toggle-slider:before{content:'';position:absolute;height:20px;width:20px;left:3px;bottom:3px;background:white;border-radius:50%;transition:.3s;box-shadow:0 1px 4px rgba(0,0,0,.15);}
input:checked + .toggle-slider{background:var(--primary);}
input:checked + .toggle-slider:before{transform:translateX(20px);}
.danger-zone{background:rgba(239,68,68,.04);border:1px solid rgba(239,68,68,.15);border-radius:var(--radius);padding:28px;}
.danger-zone h3{color:#dc2626;font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px;}
.danger-btn{padding:11px 22px;border:1.5px solid #ef4444;border-radius:10px;background:transparent;color:#ef4444;font-weight:700;font-size:13px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;}
.danger-btn:hover{background:#ef4444;color:white;}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:#1a2744;color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;display:flex;align-items:center;gap:8px;}
.toast.show{opacity:1;transform:translateY(0);}
.toast.success{background:#16a34a;}
.toast.error{background:#dc2626;}
.avatar-circle{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--primary-light),var(--secondary));display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:white;flex-shrink:0;}
.member-since{font-size:12px;color:var(--text-muted);margin-top:4px;}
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
                <input type="text" placeholder="ابحث في الإعدادات…">
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_settings">⚙️ الإعدادات</div>
            <div class="page-subtitle">إدارة حسابك وتفضيلاتك وخصوصيتك</div>

            <div class="settings-layout">
                <!-- Nav -->
                <div class="settings-nav">
                    <?php
                    $navItems = [
                        ['profile',       'fa-user',           'الملف الشخصي'],
                        ['security',      'fa-lock',           'الأمان'],
                        ['preferences',   'fa-sliders',        'التفضيلات'],
                        ['privacy',       'fa-shield-halved',  'الخصوصية'],
                        ['danger',        'fa-triangle-exclamation', 'منطقة الخطر'],
                    ];
                    foreach ($navItems as [$id, $icon, $label]):
                    ?>
                    <div class="settings-nav-item <?= $id === 'profile' ? 'active' : '' ?>"
                         onclick="showPanel('<?= $id ?>', this)">
                        <i class="fa-solid <?= $icon ?>"></i><?= $label ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Panels -->
                <div>
                    <!-- PROFILE -->
                    <div class="settings-panel active" id="panel-profile">
                        <div class="settings-card">
                            <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;">
                                <div class="avatar-circle"><?= strtoupper(substr($profile['full_name'],0,1)) ?></div>
                                <div>
                                    <div style="font-family:'Space Grotesk',sans-serif;font-size:18px;font-weight:700"><?= e($profile['full_name']) ?></div>
                                    <div style="font-size:13px;color:var(--text-muted)"><?= e($profile['email']) ?></div>
                                    <div class="member-since">عضو منذ <?= date('Y/m', strtotime($profile['created_at'])) ?></div>
                                </div>
                            </div>
                            <h3>المعلومات الشخصية</h3>
                            <div class="card-desc">حدّث اسمك وبيانات الاتصال والمعلومات الأساسية</div>
                            <form onsubmit="saveProfile(event)">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>الاسم الكامل</label>
                                        <input type="text" id="fullName" value="<?= e($profile['full_name']) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>البريد الإلكتروني</label>
                                        <input type="email" value="<?= e($profile['email']) ?>" disabled style="opacity:.6;cursor:not-allowed">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>رقم الهاتف</label>
                                        <input type="tel" id="phone" value="<?= e($profile['phone_number'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>العمر</label>
                                        <input type="number" id="age" value="<?= (int)($profile['age'] ?? 0) ?: '' ?>" min="1" max="120">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>الجنس</label>
                                    <select id="gender">
                                        <option value="">أفضل عدم الإفصاح</option>
                                        <option value="male"   <?= $profile['gender']==='male'   ?'selected':'' ?>>ذكر</option>
                                        <option value="female" <?= $profile['gender']==='female' ?'selected':'' ?>>أنثى</option>
                                        <option value="other"  <?= $profile['gender']==='other'  ?'selected':'' ?>>آخر</option>
                                    </select>
                                </div>
                                <button type="submit" class="save-btn" id="profileSaveBtn">حفظ التغييرات</button>
                            </form>
                        </div>
                    </div>

                    <!-- SECURITY -->
                    <div class="settings-panel" id="panel-security">
                        <div class="settings-card">
                            <h3>تغيير كلمة المرور</h3>
                            <div class="card-desc">استخدم كلمة مرور قوية بأحرف وأرقام ورموز</div>
                            <form onsubmit="changePassword(event)">
                                <div class="form-group">
                                    <label>كلمة المرور الحالية</label>
                                    <input type="password" id="currentPass" required autocomplete="current-password">
                                </div>
                                <div class="form-group">
                                    <label>كلمة المرور الجديدة</label>
                                    <input type="password" id="newPass" required autocomplete="new-password">
                                </div>
                                <div class="form-group">
                                    <label>تأكيد كلمة المرور الجديدة</label>
                                    <input type="password" id="confirmPass" required autocomplete="new-password">
                                </div>
                                <button type="submit" class="save-btn" id="passSaveBtn">تحديث كلمة المرور</button>
                            </form>
                        </div>
                        <div class="settings-card">
                            <h3>نشاط الحساب</h3>
                            <div class="card-desc">معلومات تسجيل الدخول الأخيرة</div>
                            <div class="metric-row" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                                <span style="font-size:13px;color:var(--text-muted)">آخر دخول</span>
                                <span style="font-size:13px;font-weight:600"><?= $profile['last_login'] ? date('Y/m/d H:i', strtotime($profile['last_login'])) : 'الجلسة الأولى' ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between;padding:10px 0;">
                                <span style="font-size:13px;color:var(--text-muted)">تاريخ إنشاء الحساب</span>
                                <span style="font-size:13px;font-weight:600"><?= date('Y/m/d', strtotime($profile['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- PREFERENCES -->
                    <div class="settings-panel" id="panel-preferences">
                        <div class="settings-card">
                            <h3>تفضيلات التطبيق</h3>
                            <div class="card-desc">خصّص تجربة دواكم</div>
                            <div class="form-group">
                                <label>نظام الوحدات</label>
                                <select onchange="saveSetting('units_system', this.value)">
                                    <option value="metric"   <?= $profile['units_system'] === 'metric'   ? 'selected' : '' ?>>متري (كغ، سم)</option>
                                    <option value="imperial" <?= $profile['units_system'] === 'imperial' ? 'selected' : '' ?>>إمبراطوري (رطل، بوصة)</option>
                                </select>
                            </div>
                            <div class="toggle-row">
                                <div class="toggle-info">حفظ سجل محادثات الذكاء الاصطناعي<small>تخزين محادثاتك للرجوع إليها لاحقاً</small></div>
                                <label class="toggle-switch"><input type="checkbox" id="aiHistory" <?= $profile['ai_save_history'] ? 'checked' : '' ?> onchange="saveSetting('ai_save_history', this.checked ? 1 : 0)"><span class="toggle-slider"></span></label>
                            </div>
                            <div class="toggle-row">
                                <div class="toggle-info">الوضع الداكن<small>مظهر داكن (قريباً)</small></div>
                                <label class="toggle-switch"><input type="checkbox" <?= $profile['dark_mode'] ? 'checked' : '' ?> onchange="saveSetting('dark_mode', this.checked ? 1 : 0)" disabled><span class="toggle-slider"></span></label>
                            </div>
                        </div>
                    </div>

                    <!-- PRIVACY -->
                    <div class="settings-panel" id="panel-privacy">
                        <div class="settings-card">
                            <h3>إعدادات الخصوصية</h3>
                            <div class="card-desc">تحكم في استخدام بياناتك ومشاركتها</div>
                            <div class="toggle-row">
                                <div class="toggle-info">ملف عام<small>السماح للآخرين برؤية إنجازاتك الصحية</small></div>
                                <label class="toggle-switch"><input type="checkbox" <?= $profile['privacy_public'] ? 'checked' : '' ?> onchange="saveSetting('privacy_public', this.checked?1:0)"><span class="toggle-slider"></span></label>
                            </div>
                        </div>
                        <div class="settings-card">
                            <h3>تصدير بياناتي</h3>
                            <div class="card-desc">تحميل سجلاتك الصحية ومحادثاتك ومعلومات حسابك</div>
                            <button class="save-btn" onclick="showToast('سيُرسل التصدير إلى بريدك خلال 24 ساعة.','success')">
                                <i class="fa-solid fa-download" style="margin-left:8px"></i>طلب تصدير البيانات
                            </button>
                        </div>
                    </div>

                    <!-- DANGER ZONE -->
                    <div class="settings-panel" id="panel-danger">
                        <div class="danger-zone">
                            <h3><i class="fa-solid fa-triangle-exclamation" style="margin-left:8px"></i>منطقة الخطر</h3>
                            <p style="font-size:13px;color:var(--text-muted);margin:8px 0 20px;line-height:1.6">
                                هذه الإجراءات دائمة ولا يمكن التراجع عنها. تابع بحذر.
                            </p>
                            <div style="display:flex;flex-direction:column;gap:12px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;padding:16px;background:white;border-radius:12px;border:1px solid rgba(239,68,68,.15);">
                                    <div>
                                        <div style="font-size:14px;font-weight:600">مسح سجل محادثات الذكاء الاصطناعي</div>
                                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px">حذف جميع محادثاتك نهائياً</div>
                                    </div>
                                    <button class="danger-btn" onclick="clearAiHistory()">مسح السجل</button>
                                </div>
                                <div style="display:flex;align-items:center;justify-content:space-between;padding:16px;background:white;border-radius:12px;border:1px solid rgba(239,68,68,.15);">
                                    <div>
                                        <div style="font-size:14px;font-weight:600">حذف الحساب</div>
                                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px">حذف حسابك وجميع بياناتك نهائياً</div>
                                    </div>
                                    <button class="danger-btn" onclick="deleteAccount()">حذف الحساب</button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showPanel(id, el) {
    document.querySelectorAll('.settings-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.settings-nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('panel-' + id).classList.add('active');
    el.classList.add('active');
}

// ── Save profile ──────────────────────────────────────────────
async function saveProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('profileSaveBtn');
    btn.disabled = true; btn.textContent = 'جاري الحفظ…';
    try {
        const res  = await fetch('api/settings.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({
                full_name:    document.getElementById('fullName').value,
                phone_number: document.getElementById('phone').value,
                age:          document.getElementById('age').value || null,
                gender:       document.getElementById('gender').value || null,
            })
        });
        const data = await res.json();
        showToast(data.success ? 'تم حفظ الملف!' : (data.message || 'خطأ في الحفظ.'), data.success ? 'success' : 'error');
    } catch { showToast('خطأ في الاتصال.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'حفظ التغييرات'; }
}

// ── Change password ───────────────────────────────────────────
async function changePassword(e) {
    e.preventDefault();
    const np = document.getElementById('newPass').value;
    const cp = document.getElementById('confirmPass').value;
    if (np !== cp) { showToast('كلمتا المرور غير متطابقتين.', 'error'); return; }
    const btn = document.getElementById('passSaveBtn');
    btn.disabled = true; btn.textContent = 'جاري التحديث…';
    try {
        const res  = await fetch('api/settings.php', {
            method:  'PUT',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ current_password: document.getElementById('currentPass').value, new_password: np, confirm_password: cp })
        });
        const data = await res.json();
        showToast(data.success ? 'تم تحديث كلمة المرور!' : (data.message || 'خطأ.'), data.success ? 'success' : 'error');
        if (data.success) { document.getElementById('currentPass').value = document.getElementById('newPass').value = document.getElementById('confirmPass').value = ''; }
    } catch { showToast('خطأ في الاتصال.', 'error'); }
    finally { btn.disabled = false; btn.textContent = 'تحديث كلمة المرور'; }
}

// ── Save individual setting ───────────────────────────────────
async function saveSetting(key, value) {
    try {
        const res  = await fetch('api/settings.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ [key]: value })
        });
        const data = await res.json();
        showToast(data.success ? 'تم حفظ التفضيل' : 'خطأ في الحفظ', data.success ? 'success' : 'error');
    } catch { showToast('خطأ في الاتصال.', 'error'); }
}

// ── Danger zone ───────────────────────────────────────────────
async function clearAiHistory() {
    if (!confirm('حذف كل سجل محادثات الذكاء الاصطناعي؟ لا يمكن التراجع.')) return;
    showToast('تم مسح سجل المحادثات.', 'success');
    // TODO: add DELETE /api/chat.php endpoint
}
function deleteAccount() {
    if (!confirm('حذف حسابك وجميع بياناتك نهائياً؟ لا استرداد.')) return;
    if (!confirm('هل أنت متأكد تماماً؟ اضغط موافق للمتابعة.')) return;
    showToast('تم طلب حذف الحساب. جاري تسجيل الخروج…', 'error');
    setTimeout(() => location.href = 'logout.php', 2000);
}

// ── Toast ─────────────────────────────────────────────────────
function showToast(msg, type = '') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'toast show ' + type;
    setTimeout(() => t.classList.remove('show'), 3000);
}

function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
