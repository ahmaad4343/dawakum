/**
 * Dawakum UI — Arabic only
 */
(function () {
    'use strict';

    var STR = {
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
    };

    function apply() {
        var root = document.documentElement;
        root.setAttribute('lang', 'ar');
        root.setAttribute('dir', 'rtl');
        try {
            localStorage.setItem('dawakum_lang', 'ar');
        } catch (e) {}

        document.querySelectorAll('[data-i18n]').forEach(function (el) {
            var k = el.getAttribute('data-i18n');
            if (STR[k]) el.textContent = STR[k];
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-placeholder');
            if (STR[k]) el.setAttribute('placeholder', STR[k]);
        });
        document.querySelectorAll('[data-i18n-title]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-title');
            if (STR[k]) el.setAttribute('title', STR[k]);
        });
        document.querySelectorAll('[data-i18n-aria]').forEach(function (el) {
            var k = el.getAttribute('data-i18n-aria');
            if (STR[k]) el.setAttribute('aria-label', STR[k]);
        });

        window.dispatchEvent(new CustomEvent('dawakum:lang', { detail: { lang: 'ar' } }));
    }

    window.DawakumI18n = {
        strings: { ar: STR },
        apply: apply,
        init: function () {
            apply();
            return 'ar';
        },
        getLang: function () {
            return 'ar';
        },
        setLang: function () {
            apply();
        }
    };
})();
