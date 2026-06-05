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
        'logged_out' => ['Logged out successfully. See you soon!', 'success'],
        'login_required' => ['Please sign in to access that page.', 'error'],
        'access_denied' => ['You do not have permission to view that page.', 'error'],
    ];
    [$flashMsg, $flashType] = $msgs[$_GET['msg']] ?? ['', ''];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Dawakum | Sign In</title>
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
            justify-content: flex-end;
            padding: 2rem;
            color: #fff;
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

        .auth-lang {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
            margin-bottom: 12px;
        }

        .auth-lang button {
            border: 1.5px solid rgba(0, 180, 216, .45);
            background: #f0f9ff;
            color: #0369a1;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: .85rem;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .auth-lang button.active {
            background: linear-gradient(135deg, #00b4d8, #2ec4b6);
            color: #fff;
            border-color: transparent;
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
            font-size: 2.75rem;
            margin-bottom: 4px;
            display: inline-block;
            line-height: 1;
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
            <h2>Dawakum</h2>
            <p data-i18n="brand_tagline">Your smart pharmacy &amp; health companion</p>
        </div>
        <div class="auth-card">
            <div class="auth-lang">
                <button type="button" id="langEn" class="active">EN</button>
                <button type="button" id="langAr">عربي</button>
            </div>
            <div class="logo-icon">💊</div>
            <div class="title">Dawakum</div>
            <p class="brand-tag-mobile" data-i18n="brand_tagline">Your smart pharmacy &amp; health companion</p>

            <div class="toggle" id="tabToggle">
                <div class="slider" id="slider"></div>
                <button id="loginBtn" class="active" data-i18n="login_tab">Sign In</button>
                <button id="registerBtn" data-i18n="register_tab">Create Account</button>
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
                    <label data-i18n="email_label">Email Address</label>
                    <input type="email" id="loginEmail" placeholder="your@email.com" required autocomplete="email">
                </div>
                <div class="input-group">
                    <label data-i18n="password_label">Password</label>
                    <input type="password" id="loginPass" placeholder="Enter your password" required
                        autocomplete="current-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('loginPass',this)"><i
                            class="fa-solid fa-eye"></i></button>
                </div>
                <div style="text-align:right;margin-top:-6px;margin-bottom:10px;">
                    <button type="button" class="forgot-link" onclick="switchTab('forgot')"
                        data-i18n="forgot_link">Forgot password?</button>
                </div>
                <button type="submit" class="submit-btn" id="loginSubmit" data-i18n="login_submit">Log In</button>
                <div class="divider"><span data-i18n="login_or">or</span></div>
                <p class="auth-footer"><span data-i18n="no_account">Don't have an account?</span> <a href="#"
                        onclick="switchTab('register');return false;" data-i18n="create_one">Create one</a></p>
            </form>

            <!-- REGISTER -->
            <form id="registerForm" class="register-form" onsubmit="handleRegister(event)">
                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" id="regName" placeholder="Ahmad Al-Rashid" required autocomplete="name">
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" id="regEmail" placeholder="your@email.com" required autocomplete="email">
                </div>
                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="tel" id="regPhone" placeholder="+962 7X XXX XXXX">
                </div>
                <div class="input-row">
                    <div class="input-group">
                        <label>Age</label>
                        <input type="number" id="regAge" placeholder="25" min="1" max="120">
                    </div>
                    <div class="input-group">
                        <label>Gender</label>
                        <select id="regGender">
                            <option value="" disabled selected>Select</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" id="regPass" placeholder="Create a strong password" required
                        oninput="checkStrength(this.value)" autocomplete="new-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('regPass',this)"><i
                            class="fa-solid fa-eye"></i></button>
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                </div>
                <div class="input-group">
                    <label>Confirm Password</label>
                    <input type="password" id="regPassConfirm" placeholder="Repeat your password" required
                        autocomplete="new-password">
                    <button type="button" class="eye-btn" onclick="toggleEye('regPassConfirm',this)"><i
                            class="fa-solid fa-eye"></i></button>
                </div>
                <button type="submit" class="submit-btn" id="regSubmit">Create Account</button>
                <div class="terms">By registering you agree to our <a href="#">Terms of Service</a> and <a
                        href="#">Privacy Policy</a>.</div>
            </form>

            <!-- FORGOT PASSWORD -->
            <div id="forgotForm" class="forgot-form">
                <button class="back-link" onclick="switchTab('login')"><i class="fa-solid fa-arrow-left"></i> Back to
                    Sign In</button>
                <div class="forgot-title">Reset Password</div>
                <div class="forgot-sub">Enter your email and we'll send you a reset link (feature requires email server
                    configuration).</div>
                <form onsubmit="handleForgot(event)">
                    <div class="input-group" style="text-align:left">
                        <label>Email Address</label>
                        <input type="email" id="forgotEmail" placeholder="your@email.com" required>
                    </div>
                    <button type="submit" class="submit-btn"><i class="fa-solid fa-paper-plane"
                            style="margin-right:8px"></i>Send Reset Link</button>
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
            const colors = ['', '#ff0000', '#f97316', '#eab308', '#22c55e'], labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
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
            setLoading('loginSubmit', true, 'Signing in…');
            try {
                const res = await fetch('auth/login.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: document.getElementById('loginEmail').value, password: document.getElementById('loginPass').value }) });
                const data = await res.json();
                if (data.success) { showSuccess('Welcome back! Redirecting…'); setTimeout(() => location.href = data.redirect, 800); }
                else { showError(data.message || 'Login failed.'); setLoading('loginSubmit', false, 'Log In'); }
            } catch (err) { showError('Server error. Please try again.'); setLoading('loginSubmit', false, 'Log In'); }
        }

        /* REGISTER */
        async function handleRegister(e) {
            e.preventDefault(); hideMessages();
            const pass = document.getElementById('regPass').value, confirm = document.getElementById('regPassConfirm').value;
            if (pass !== confirm) { showError('Passwords do not match.'); return; }
            if (pass.length < 8) { showError('Password must be at least 8 characters.'); return; }
            setLoading('regSubmit', true, 'Creating account…');
            try {
                const res = await fetch('auth/register.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ full_name: document.getElementById('regName').value, email: document.getElementById('regEmail').value, phone_number: document.getElementById('regPhone').value, age: document.getElementById('regAge').value, gender: document.getElementById('regGender').value, password: pass }) });
                const data = await res.json();
                if (data.success) { showSuccess('Account created! Please sign in.'); setTimeout(() => switchTab('login'), 2000); }
                else { showError(data.message || 'Registration failed.'); }
            } catch (err) { showError('Server error. Please try again.'); }
            finally { setLoading('regSubmit', false, 'Create Account'); }
        }

        /* FORGOT */
        async function handleForgot(e) {
            e.preventDefault(); hideMessages();
            showSuccess('If this email is registered, a reset link has been sent.');
            // TODO: Implement server-side email sending with PHPMailer
        }
    </script>
    <script src="assets/i18n.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.DawakumI18n) {
                DawakumI18n.init('en', null);
                document.getElementById('langEn').onclick = function () { DawakumI18n.setLang('en', null); document.getElementById('langEn').classList.add('active'); document.getElementById('langAr').classList.remove('active'); };
                document.getElementById('langAr').onclick = function () { DawakumI18n.setLang('ar', null); document.getElementById('langAr').classList.add('active'); document.getElementById('langEn').classList.remove('active'); };
            }
        });
    </script>
</body>

</html>