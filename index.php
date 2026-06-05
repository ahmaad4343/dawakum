<?php
// index.php — Login / Register / Forgot Password
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/auth.php';

bootSession();

// Already logged in → redirect
if (isLoggedIn()) {
    $user = currentUser();
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'home.php'));
    exit;
}

// Handle flash messages from redirects
$flashMsg = '';
$flashType = '';
if (isset($_GET['msg'])) {
    $msgs = [
        'logged_out' => ['تم تسجيل الخروج بنجاح. نراك قريباً!', 'success'],
        'login_required' => ['يرجى تسجيل الدخول للوصول إلى هذه الصفحة.', 'error'],
        'access_denied' => ['ليس لديك صلاحية لعرض هذه الصفحة.', 'error'],
    ];
    [$flashMsg, $flashType] = $msgs[$_GET['msg']] ?? ['', ''];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>دواكم | تسجيل الدخول</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-size: 19px;
        }

        @media(max-width:480px) {
            html {
                font-size: 17px;
            }
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'DM Sans', system-ui, sans-serif;
            background: #ffffff;
            background-image:
                radial-gradient(ellipse 120% 80% at 20% 0%, rgba(0, 180, 216, .45) 0%, transparent 50%),
                radial-gradient(ellipse 100% 60% at 100% 100%, rgba(46, 196, 182, .35) 0%, transparent 45%),
                linear-gradient(165deg, #e0f7ff 0%, #b8ecff 35%, #00b4d8 100%);
            color: #0c4a6e;
            overflow-x: hidden;
            padding: 20px;
        }

        .auth-shell {
            display: flex;
            width: 100%;
            max-width: 1040px;
            min-height: min(92vh, 720px);
            position: relative;
            z-index: 2;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: 0 28px 70px rgba(0, 119, 182, .28);
        }

        .auth-visual {
            flex: 1.1;
            min-width: 0;
            background:
                linear-gradient(135deg, rgba(255, 255, 255, .15), rgba(0, 180, 216, .25)),
                url('https://images.unsplash.com/photo-1587854692152-cf33064628d1?w=1200&q=80') center/cover no-repeat;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            color: #fff;
            text-align: center;
        }

        .auth-visual h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(1.4rem, 3vw, 2rem);
            font-weight: 700;
            text-shadow: 0 2px 12px rgba(0, 0, 0, .35);
        }

        .auth-visual p {
            font-size: 1.05rem;
            opacity: .95;
            margin-top: .5rem;
            line-height: 1.5;
            max-width: 320px;
            text-shadow: 0 1px 8px rgba(0, 0, 0, .3);
        }

        @media(max-width:900px) {
            .auth-visual {
                display: none;
            }

            .auth-shell {
                max-width: 480px;
            }
        }

        .mesh-blob {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: .35;
            pointer-events: none;
            z-index: 0;
        }

        .mb1 {
            width: min(90vw, 520px);
            height: min(90vw, 520px);
            top: -8%;
            left: -15%;
            background: #00b4d8;
        }

        .mb2 {
            width: min(70vw, 420px);
            height: min(70vw, 420px);
            bottom: -10%;
            right: -10%;
            background: #2ec4b6;
        }

        .auth-card {
            position: relative;
            flex: 1;
            width: 100%;
            max-width: 480px;
            max-height: 92vh;
            overflow-y: auto;
            padding: 2rem 1.85rem;
            border-radius: 0;
            background: linear-gradient(180deg, #ffffff 0%, #f0f9ff 100%);
            border: none;
            border-inline-start: 1px solid rgba(0, 180, 216, .2);
            box-shadow: 0 24px 60px rgba(0, 0, 0, .45), inset 0 1px 0 rgba(255, 255, 255, .2);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            scrollbar-width: thin;
        }

        .auth-card::-webkit-scrollbar {
            width: 6px;
        }

        .auth-card::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .2);
            border-radius: 6px;
        }

        .brand-tag-mobile {
            display: none;
            font-size: .95rem;
            color: #0284c7;
            margin-bottom: 1rem;
        }

        @media(max-width:900px) {
            .brand-tag-mobile {
                display: block;
            }
        }

        .logo-icon {
            margin-bottom: 8px;
            display: inline-block;
            line-height: 1;
        }

        .logo-icon img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            filter: drop-shadow(0 4px 12px rgba(0, 119, 182, 0.25));
            transition: transform 0.3s ease;
        }

        .logo-icon img:hover {
            transform: scale(1.05);
        }

        .auth-visual-logo {
            margin-bottom: 1.5rem;
        }

        .auth-visual-logo img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            filter: drop-shadow(0 6px 20px rgba(0, 0, 0, 0.3));
            background: rgba(255, 255, 255, 0.15);
            border-radius: 24px;
            padding: 12px;
            backdrop-filter: blur(10px);
        }

        .title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(1.65rem, 4vw, 2rem);
            font-weight: 700;
            letter-spacing: .02em;
            margin-bottom: .35rem;
            color: #0369a1;
        }

        .brand-tag {
            font-size: 1rem;
            color: #0284c7;
            margin-bottom: 1.1rem;
            line-height: 1.45;
        }

        .toggle {
            display: flex;
            position: relative;
            background: rgba(0, 180, 216, .12);
            border-radius: 999px;
            padding: 5px;
            margin-bottom: 1.35rem;
            gap: 4px;
            contain: layout style;
        }

        .toggle button {
            flex: 1;
            position: relative;
            z-index: 2;
            padding: .65rem .5rem;
            border: none;
            background: transparent;
            color: #0369a1;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            font-family: inherit;
            transition: color .25s ease;
            border-radius: 999px;
        }

        .toggle button.active {
            color: #0369a1;
        }

        .slider {
            position: absolute;
            top: 5px;
            bottom: 5px;
            left: 5px;
            width: calc(50% - 7px);
            background: #fff;
            border-radius: 999px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .18);
            transition: left .38s cubic-bezier(.22, 1, .36, 1);
            will-change: left;
        }

        .slider.right {
            left: calc(50% + 2px);
        }

        .input-group {
            margin-bottom: 1rem;
            position: relative;
            text-align: left;
        }

        .input-group label {
            display: block;
            font-size: .95rem;
            font-weight: 600;
            color: #0369a1;
            margin-bottom: .4rem;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: .85rem 2.6rem .85rem .9rem;
            border: 1.5px solid rgba(0, 180, 216, .35);
            border-radius: .65rem;
            outline: none;
            font-size: 1.05rem;
            font-family: inherit;
            background: #fff;
            color: #0c4a6e;
            transition: .2s;
        }

        .input-group select {
            padding-right: .85rem;
        }

        .input-group select option {
            background: #fff;
            color: #0c4a6e;
        }

        .input-group input::placeholder {
            color: #94a3b8;
        }

        .input-group input:focus,
        .input-group select:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 4px rgba(0, 180, 216, .2);
        }

        .input-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem;
        }

        .eye-btn {
            position: absolute;
            inset-inline-end: 10px;
            top: 2.15rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #0369a1;
            font-size: .9rem;
            transition: .2s;
        }

        .eye-btn:hover {
            color: #00b4d8;
        }

        .strength-bar {
            height: 4px;
            border-radius: 2px;
            margin-top: 6px;
            background: rgba(255, 255, 255, .12);
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            border-radius: 2px;
            transition: width .4s, background .4s;
            width: 0;
        }

        .strength-text {
            font-size: .65rem;
            color: rgba(255, 255, 255, .55);
            margin-top: 4px;
        }

        .submit-btn {
            width: 100%;
            padding: .85rem;
            border: none;
            border-radius: .75rem;
            margin-top: .35rem;
            background: linear-gradient(135deg, #fff 0%, #e0f7ff 100%);
            color: #075985;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            font-family: inherit;
            transition: transform .2s, box-shadow .2s;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .15);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(0, 180, 216, .35);
        }

        .submit-btn:disabled {
            opacity: .65;
            cursor: not-allowed;
            transform: none;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 1.1rem 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, .15);
        }

        .divider span {
            font-size: .75rem;
            color: rgba(255, 255, 255, .45);
        }

        .terms {
            font-size: .7rem;
            color: rgba(255, 255, 255, .45);
            margin-top: 1rem;
            line-height: 1.55;
        }

        .terms a {
            color: #7dd3fc;
        }

        .error-msg,
        .success-msg {
            border-radius: .65rem;
            padding: .65rem .9rem;
            font-size: .88rem;
            margin-bottom: .85rem;
            display: none;
            align-items: flex-start;
            gap: .5rem;
            text-align: left;
            line-height: 1.45;
        }

        .error-msg {
            background: rgba(255, 0, 0, 0.2);
            border: 1px solid rgba(205, 7, 7, 0.45);
            color: #ff0000;
        }

        .success-msg {
            background: rgba(0, 255, 94, 0.2);
            border: 1px solid rgba(74, 222, 128, .4);
            color: #139c04;
        }

        .error-msg.show,
        .success-msg.show {
            display: flex;
        }

        .register-form,
        .forgot-form {
            display: none;
        }

        .forgot-link {
            font-size: .9rem;
            color: #0284c7;
            cursor: pointer;
            text-decoration: underline;
            background: none;
            border: none;
            font-family: inherit;
        }

        .forgot-link:hover {
            color: #0369a1;
        }

        .back-link {
            font-size: .95rem;
            color: #0369a1;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: 1rem;
            background: none;
            border: none;
            font-family: inherit;
        }

        .forgot-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: .35rem;
            color: #0369a1;
        }

        .forgot-sub {
            font-size: 1rem;
            color: #64748b;
            margin-bottom: 1.25rem;
            line-height: 1.5;
        }

        .auth-footer {
            font-size: .95rem;
            color: #64748b;
        }

        .auth-footer a {
            color: #0284c7;
            font-weight: 600;
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(7, 89, 133, .25);
            border-top-color: #075985;
            border-radius: 50%;
            animation: spin .6s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg)
            }
        }
    </style>
</head>

<body>
    <div class="mesh-blob mb1"></div>
    <div class="mesh-blob mb2"></div>

    <div class="auth-shell">
        <div class="auth-visual">
            <div class="auth-visual-logo"><img src="logo.png" alt="Dawakum Logo"></div>
            <h2>Dawakum</h2>
            <p data-i18n="brand_tagline">رفيقك الذكي للصيدلة والصحة</p>
        </div>
        <div class="auth-card">
            <div class="logo-icon"><img src="logo.png" alt="Dawakum Logo"></div>
            <div class="title">دواكم</div>
            <p class="brand-tag-mobile" data-i18n="brand_tagline">رفيقك الذكي للصيدلة والصحة</p>

            <div class="toggle" id="tabToggle">
                <div class="slider" id="slider"></div>
                <button id="loginBtn" class="active" data-i18n="login_tab">تسجيل الدخول</button>
                <button id="registerBtn" data-i18n="register_tab">إنشاء حساب</button>
            </div>

            <div class="error-msg" id="errorMsg"><i class="fa-solid fa-circle-exclamation"></i><span
                    id="errorText"></span></div>
            <div class="success-msg" id="successMsg"><i class="fa-solid fa-circle-check"></i><span
                    id="successText"></span></div>

            <?php if ($flashMsg): ?>
                <script>
                    window.addEventListener('DOMContentLoaded', () => {
                        <?= $flashType === 'success' ? 'showSuccess' : 'showError' ?>(<?= json_encode($flashMsg) ?>);
                    });
                </script>
            <?php endif; ?>

            <!-- LOGIN -->
            <form id="loginForm" onsubmit="handleLogin(event)">
                <div class="input-group">
                    <label data-i18n="email_label">البريد الإلكتروني</label>
                    <input type="email" id="loginEmail" placeholder="بريدك@example.com" required autocomplete="email">
                </div>
                <div class="input-group">
                    <label data-i18n="password_label">كلمة المرور</label>
                    <input type="password" id="loginPass" placeholder="أدخل كلمة المرور" required
                        autocomplete="current-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('loginPass',this)"><i
                            class="fa-solid fa-eye"></i></button>
                </div>
                <div style="text-align:right;margin-top:-6px;margin-bottom:10px;">
                    <button type="button" class="forgot-link" onclick="switchTab('forgot')"
                        data-i18n="forgot_link">نسيت كلمة المرور؟</button>
                </div>
                <button type="submit" class="submit-btn" id="loginSubmit" data-i18n="login_submit">دخول</button>
                <div class="divider"><span data-i18n="login_or">أو</span></div>
                <p class="auth-footer"><span data-i18n="no_account">ليس لديك حساب؟</span> <a href="#"
                        onclick="switchTab('register');return false;" data-i18n="create_one">أنشئ حساباً</a></p>
            </form>

            <!-- REGISTER -->
            <form id="registerForm" class="register-form" onsubmit="handleRegister(event)">
                <div class="input-group">
                    <label data-i18n="full_name">الاسم الكامل</label>
                    <input type="text" id="regName" placeholder="أحمد الراشد" required autocomplete="name">
                </div>
                <div class="input-group">
                    <label data-i18n="email_label">البريد الإلكتروني</label>
                    <input type="email" id="regEmail" placeholder="بريدك@example.com" required autocomplete="email">
                </div>
                <div class="input-group">
                    <label data-i18n="phone">رقم الهاتف</label>
                    <input type="tel" id="regPhone" placeholder="+962 7X XXX XXXX">
                </div>
                <div class="input-row">
                    <div class="input-group">
                        <label data-i18n="age">العمر</label>
                        <input type="number" id="regAge" placeholder="25" min="1" max="120">
                    </div>
                    <div class="input-group">
                        <label data-i18n="gender">الجنس</label>
                        <select id="regGender">
                            <option value="" disabled selected data-i18n="gender_select">اختر</option>
                            <option value="male" data-i18n="gender_male">ذكر</option>
                            <option value="female" data-i18n="gender_female">أنثى</option>
                            <option value="other" data-i18n="gender_other">آخر</option>
                        </select>
                    </div>
                </div>
                <div class="input-group">
                    <label data-i18n="password_label">كلمة المرور</label>
                    <input type="password" id="regPass" placeholder="أنشئ كلمة مرور قوية" required
                        oninput="checkStrength(this.value)" autocomplete="new-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('regPass',this)"><i
                            class="fa-solid fa-eye"></i></button>
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                </div>
                <div class="input-group">
                    <label data-i18n="confirm_password">تأكيد كلمة المرور</label>
                    <input type="password" id="regPassConfirm" placeholder="أعد إدخال كلمة المرور" required
                        autocomplete="new-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('regPassConfirm',this)"><i
                            class="fa-solid fa-eye"></i></button>
                </div>
                <button type="submit" class="submit-btn" id="regSubmit" data-i18n="register_submit">إنشاء حساب</button>
                <div class="terms" data-i18n="terms">بالتسجيل فإنك توافق على شروط الخدمة وسياسة الخصوصية.</div>
            </form>

            <!-- FORGOT PASSWORD -->
            <div id="forgotForm" class="forgot-form">
                <button class="back-link" onclick="switchTab('login')"><i class="fa-solid fa-arrow-right"></i> <span data-i18n="back_signin">العودة لتسجيل الدخول</span></button>
                <div class="forgot-title" data-i18n="forgot_title">إعادة تعيين كلمة المرور</div>
                <div class="forgot-sub" data-i18n="forgot_sub">أدخل بريدك وسنرسل رابطاً إذا كان الحساب مسجلاً.</div>
                <form onsubmit="handleForgot(event)">
                    <div class="input-group">
                        <label data-i18n="email_label">البريد الإلكتروني</label>
                        <input type="email" id="forgotEmail" placeholder="بريدك@example.com" required>
                    </div>
                    <button type="submit" class="submit-btn" id="forgotSubmit"><i class="fa-solid fa-paper-plane" style="margin-left:8px"></i><span data-i18n="forgot_submit">إرسال رابط الاستعادة</span></button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const loginBtn = document.getElementById('loginBtn'), registerBtn = document.getElementById('registerBtn');
        const slider = document.getElementById('slider'), tabToggle = document.getElementById('tabToggle');
        const loginForm = document.getElementById('loginForm'), registerForm = document.getElementById('registerForm');
        const forgotForm = document.getElementById('forgotForm');

        function switchTab(tab) {
            hideMessages();
            tabToggle.style.display = (tab === 'forgot') ? 'none' : 'flex';
            loginForm.style.display = registerForm.style.display = forgotForm.style.display = 'none';
            if (tab === 'login') { slider.classList.remove('right'); loginBtn.classList.add('active'); registerBtn.classList.remove('active'); loginForm.style.display = 'block'; }
            else if (tab === 'register') { slider.classList.add('right'); registerBtn.classList.add('active'); loginBtn.classList.remove('active'); registerForm.style.display = 'block'; }
            else if (tab === 'forgot') { forgotForm.style.display = 'block'; }
        }
        loginBtn.onclick = () => switchTab('login');
        registerBtn.onclick = () => switchTab('register');

        function toggleEye(id, btn) {
            const el = document.getElementById(id), icon = btn.querySelector('i');
            el.type = el.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash');
        }

        function checkStrength(val) {
            const fill = document.getElementById('strengthFill'), text = document.getElementById('strengthText');
            let s = 0; if (val.length >= 8) s++; if (/[A-Z]/.test(val)) s++; if (/[0-9]/.test(val)) s++; if (/[^A-Za-z0-9]/.test(val)) s++;
            const colors = ['', '#ff0000', '#f97316', '#eab308', '#22c55e'], labels = ['', 'ضعيفة', 'متوسطة', 'جيدة', 'قوية'];
            fill.style.width = (s * 25) + '%'; fill.style.background = colors[s] || '';
            text.textContent = s > 0 ? labels[s] : ''; text.style.color = colors[s] || 'rgba(255,255,255,.6)';
        }

        function showError(msg) { document.getElementById('errorText').textContent = msg; document.getElementById('errorMsg').classList.add('show'); document.getElementById('successMsg').classList.remove('show'); setTimeout(() => document.getElementById('errorMsg').classList.remove('show'), 5000); }
        function showSuccess(msg) { document.getElementById('successText').textContent = msg; document.getElementById('successMsg').classList.add('show'); document.getElementById('errorMsg').classList.remove('show'); }
        function hideMessages() { document.getElementById('errorMsg').classList.remove('show'); document.getElementById('successMsg').classList.remove('show'); }

        function setLoading(btnId, loading, text = '') {
            const btn = document.getElementById(btnId);
            if (loading) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>' + text; }
            else { btn.disabled = false; btn.textContent = text; }
        }

        /* LOGIN */
        async function handleLogin(e) {
            e.preventDefault(); hideMessages();
            setLoading('loginSubmit', true, 'جاري الدخول…');
            try {
                const res = await fetch('auth/login.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: document.getElementById('loginEmail').value, password: document.getElementById('loginPass').value }) });
                const data = await res.json();
                if (data.success) { showSuccess('مرحباً بعودتك! جاري التحويل…'); setTimeout(() => location.href = data.redirect, 800); }
                else { showError(data.message || 'فشل تسجيل الدخول.'); setLoading('loginSubmit', false, 'دخول'); }
            } catch (err) { showError('خطأ في الخادم. حاول مرة أخرى.'); setLoading('loginSubmit', false, 'دخول'); }
        }

        /* REGISTER */
        async function handleRegister(e) {
            e.preventDefault(); hideMessages();
            const pass = document.getElementById('regPass').value, confirm = document.getElementById('regPassConfirm').value;
            if (pass !== confirm) { showError('كلمتا المرور غير متطابقتين.'); return; }
            if (pass.length < 8) { showError('يجب أن تكون كلمة المرور 8 أحرف على الأقل.'); return; }
            setLoading('regSubmit', true, 'جاري إنشاء الحساب…');
            try {
                const res = await fetch('auth/register.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ full_name: document.getElementById('regName').value, email: document.getElementById('regEmail').value, phone_number: document.getElementById('regPhone').value, age: document.getElementById('regAge').value, gender: document.getElementById('regGender').value, password: pass }) });
                const data = await res.json();
                if (data.success) { showSuccess('تم إنشاء الحساب! يرجى تسجيل الدخول.'); setTimeout(() => switchTab('login'), 2000); }
                else { showError(data.message || 'فشل التسجيل.'); }
            } catch (err) { showError('خطأ في الخادم. حاول مرة أخرى.'); }
            finally { setLoading('regSubmit', false, 'إنشاء حساب'); }
        }

        async function handleForgot(e) {
    e.preventDefault(); 
    hideMessages();
    const email = document.getElementById('forgotEmail').value;
    const btn = e.target.querySelector('.submit-btn');
    
    setLoading(btn.id || 'forgotSubmit', true, 'جاري الإرسال…');

    try {
        const res = await fetch('auth/forgot_password.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, 
            body: JSON.stringify({ email: email }) 
        });
        const data = await res.json();
        
        if (data.success) {
            showSuccess('إذا كان البريد مسجلاً، تم إرسال رابط إعادة التعيين.');
        } else {
            showError(data.message || 'حدث خطأ ما.');
        }
    } catch (err) {
        showError('خطأ في الخادم. حاول مرة أخرى.');
    } finally {
        setLoading(btn.id || 'forgotSubmit', false, 'إرسال رابط الاستعادة');
    }
}
    </script>
    <script src="assets/i18n.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.DawakumI18n) DawakumI18n.init();
        });
    </script>
</body>

</html>