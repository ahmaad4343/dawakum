/**
 * Dawakum UI i18n — Arabic / English toggle (client + optional server sync).
 */
(function () {
    'use strict';

    var STR = {
        en: {
            nav_main: 'Main Menu',
            nav_health: 'Health',
            nav_tools: 'Tools',
            nav_account: 'Account',
            nav_home: 'Home',
            nav_dashboard: 'Dashboard',
            nav_physical: 'Physical Health',
            nav_mental: 'Mental Health',
            nav_encyclopedia: 'Drug Encyclopedia',
            nav_ai: 'AI Assistant',
            nav_map: 'Pharmacies Map',
            nav_favorites: 'Favourite Pharmacies',
            nav_settings: 'Settings',
            nav_admin: 'Admin Panel',
            ai_badge: 'AI',
            admin_badge: 'Admin',
            logout_title: 'Log out',
            logout_label: 'Log out',
            search_placeholder: 'Search medicines, articles…',
            page_home: 'Home',
            page_dashboard: 'Dashboard',
            page_physical: 'Physical Health',
            page_mental: 'Mental Health',
            page_encyclopedia: 'Drug Encyclopedia',
            page_ai: 'AI Assistant',
            page_map: 'Pharmacy Map',
            page_favorites: 'Favourite Pharmacies',
            page_settings: 'Settings',
            page_admin: 'Admin Panel',
            greeting_morning: 'Good Morning',
            greeting_afternoon: 'Good Afternoon',
            greeting_evening: 'Good Evening',
            hero_ask_ai: 'Ask AI Assistant',
            hero_log_vitals: 'Log Vitals',
            hero_find_pharmacy: 'Find Pharmacy',
            quick_actions: 'Quick Actions',
            health_articles: 'Health Articles',
            view_all: 'View all →',
            ai_conversations: 'AI Conversations',
            current_bmi: 'Current BMI',
            saved_pharmacies: 'Saved Pharmacies',
            todays_mood: "Today's Mood",
            mood_prompt_title: 'How are you feeling today?',
            mood_prompt_sub: 'Log your mood for a full mental health picture',
            full_checkin: 'Full Check-in',
            latest_vitals: 'Latest Vitals',
            open_nearby: 'Open Nearby',
            ai_health_tip: 'AI Health Tip',
            ask_more_tips: 'Ask AI for More Tips →',
            view_map: 'View All on Map →',
            view_report: 'View Full Report →',
            start_tracking: 'Start Tracking →',
            login_title: 'Sign In',
            login_tab: 'Sign In',
            register_tab: 'Create Account',
            email_label: 'Email Address',
            password_label: 'Password',
            forgot_link: 'Forgot password?',
            login_submit: 'Log In',
            login_or: 'or',
            no_account: "Don't have an account?",
            create_one: 'Create one',
            full_name: 'Full Name',
            phone: 'Phone Number',
            age: 'Age',
            gender: 'Gender',
            gender_select: 'Select',
            gender_male: 'Male',
            gender_female: 'Female',
            gender_other: 'Other',
            confirm_password: 'Confirm Password',
            register_submit: 'Create Account',
            terms: 'By registering you agree to our Terms of Service and Privacy Policy.',
            forgot_title: 'Reset Password',
            forgot_sub: 'Enter your email and we will send you a reset link if the account exists.',
            forgot_submit: 'Send Reset Link',
            back_signin: 'Back to Sign In',
            brand_tagline: 'Your smart pharmacy & health companion',
            save: 'Save',
            loading: 'Loading…'
        },
        ar: {
            nav_main: 'القائمة الرئيسية',
            nav_health: 'الصحة',
            nav_tools: 'الأدوات',
            nav_account: 'الحساب',
            nav_home: 'الرئيسية',
            nav_dashboard: 'لوحة التحكم',
            nav_physical: 'الصحة الجسدية',
            nav_mental: 'الصحة النفسية',
            nav_encyclopedia: 'موسوعة الأدوية',
            nav_ai: 'المساعد الذكي',
            nav_map: 'خريطة الصيدليات',
            nav_favorites: 'الصيدليات المفضلة',
            nav_settings: 'الإعدادات',
            nav_admin: 'لوحة الإدارة',
            ai_badge: 'ذكاء',
            admin_badge: 'إدارة',
            logout_title: 'تسجيل الخروج',
            logout_label: 'تسجيل الخروج',
            search_placeholder: 'ابحث عن أدوية، مقالات…',
            page_home: 'الرئيسية',
            page_dashboard: 'لوحة التحكم',
            page_physical: 'الصحة الجسدية',
            page_mental: 'الصحة النفسية',
            page_encyclopedia: 'موسوعة الأدوية',
            page_ai: 'المساعد الذكي',
            page_map: 'خريطة الصيدليات',
            page_favorites: 'الصيدليات المفضلة',
            page_settings: 'الإعدادات',
            page_admin: 'لوحة الإدارة',
            greeting_morning: 'صباح الخير',
            greeting_afternoon: 'مساء الخير',
            greeting_evening: 'مساء الخير',
            hero_ask_ai: 'اسأل المساعد الذكي',
            hero_log_vitals: 'سجّل العلامات الحيوية',
            hero_find_pharmacy: 'ابحث عن صيدلية',
            quick_actions: 'إجراءات سريعة',
            health_articles: 'مقالات صحية',
            view_all: 'عرض الكل ←',
            ai_conversations: 'محادثات الذكاء الاصطناعي',
            current_bmi: 'مؤشر كتلة الجسم',
            saved_pharmacies: 'صيدليات محفوظة',
            todays_mood: 'مزاج اليوم',
            mood_prompt_title: 'كيف تشعر اليوم؟',
            mood_prompt_sub: 'سجّل مزاجك لمتابعة صحتك النفسية',
            full_checkin: 'تسجيل كامل',
            latest_vitals: 'آخر العلامات الحيوية',
            open_nearby: 'مفتوحة قريباً',
            ai_health_tip: 'نصيحة صحية من الذكاء الاصطناعي',
            ask_more_tips: 'اسأل الذكاء الاصطناعي ←',
            view_map: 'عرض على الخريطة ←',
            view_report: 'التقرير الكامل ←',
            start_tracking: 'ابدأ المتابعة ←',
            login_title: 'تسجيل الدخول',
            login_tab: 'تسجيل الدخول',
            register_tab: 'إنشاء حساب',
            email_label: 'البريد الإلكتروني',
            password_label: 'كلمة المرور',
            forgot_link: 'نسيت كلمة المرور؟',
            login_submit: 'دخول',
            login_or: 'أو',
            no_account: 'ليس لديك حساب؟',
            create_one: 'أنشئ حساباً',
            full_name: 'الاسم الكامل',
            phone: 'رقم الهاتف',
            age: 'العمر',
            gender: 'الجنس',
            gender_select: 'اختر',
            gender_male: 'ذكر',
            gender_female: 'أنثى',
            gender_other: 'آخر',
            confirm_password: 'تأكيد كلمة المرور',
            register_submit: 'إنشاء حساب',
            terms: 'بالتسجيل فإنك توافق على شروط الخدمة وسياسة الخصوصية.',
            forgot_title: 'إعادة تعيين كلمة المرور',
            forgot_sub: 'أدخل بريدك وسنرسل رابطاً إذا كان الحساب مسجلاً.',
            forgot_submit: 'إرسال رابط الاستعادة',
            back_signin: 'العودة لتسجيل الدخول',
            brand_tagline: 'رفيقك الذكي للصيدلة والصحة',
            save: 'حفظ',
            loading: 'جاري التحميل…'
        }
    };

    function apply(lang) {
        if (!STR[lang]) lang = 'en';
        var root = document.documentElement;
        root.setAttribute('lang', lang);
        root.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
        try {
            localStorage.setItem('dawakum_lang', lang);
        } catch (e) {}

        document.querySelectorAll('[data-i18n]').forEach(function (el) {
            var k = el.getAttribute('data-i18n');
            if (STR[lang][k]) el.textContent = STR[lang][k];
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-placeholder');
            if (STR[lang][k]) el.setAttribute('placeholder', STR[lang][k]);
        });
        document.querySelectorAll('[data-i18n-title]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-title');
            if (STR[lang][k]) el.setAttribute('title', STR[lang][k]);
        });
        document.querySelectorAll('[data-i18n-aria]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-aria');
            if (STR[lang][k]) el.setAttribute('aria-label', STR[lang][k]);
        });

        document.querySelectorAll('.lang-toggle-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-lang') === lang);
        });

        window.dispatchEvent(new CustomEvent('dawakum:lang', { detail: { lang: lang } }));
    }

    window.DawakumI18n = {
        strings: STR,
        apply: apply,
        init: function (serverLang, syncUrl) {
            var stored = null;
            try {
                stored = localStorage.getItem('dawakum_lang');
            } catch (e) {}
            var lang = stored || serverLang || 'en';
            if (lang !== 'en' && lang !== 'ar') lang = 'en';
            apply(lang);
            var self = this;
            document.querySelectorAll('.lang-toggle-btn').forEach(function (btn) {
                btn.onclick = function () {
                    var l = btn.getAttribute('data-lang');
                    self.setLang(l, syncUrl);
                };
            });
            return lang;
        },
        getLang: function () {
            try {
                return localStorage.getItem('dawakum_lang') || document.documentElement.getAttribute('lang') || 'en';
            } catch (e) {
                return 'en';
            }
        },
        setLang: function (lang, syncUrl) {
            apply(lang);
            if (syncUrl) {
                fetch(syncUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ language: lang }),
                    credentials: 'same-origin'
                }).catch(function () {});
            }
        }
    };
})();
