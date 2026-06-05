<?php
// config/constants.php — Application-wide constants and API keys
// ---------------------------------------------------------------
//  IMPORTANT: Never commit real API keys to version control.
//  For production, use environment variables (.env) instead.
// ---------------------------------------------------------------

// ===== ENVIRONMENT =====
define('APP_ENV',  'development');  // 'development' | 'production'
define('APP_NAME', 'Dawakum');
define('APP_URL',  'http://localhost:8080/dawakum');

// ===== API KEYS =====
// Get your Gemini key at: https://aistudio.google.com/app/apikey
// ملاحظة: تأكد من وضع مفتاح Gemini هنا لاحقاً لتفعيل المساعد الذكي
define('GEMINI_API_KEY',  'YOUR_GEMINI_API_KEY_HERE'); 
define('GEMINI_MODEL',    'gemini-2.0-flash');
define('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent');

// تم وضع مفتاح جوجل ماب الخاص بك هنا
define('GOOGLE_MAPS_API_KEY', 'AIzaSyAKowpKsx3JEydrAxa60Y_Umw7VlBozpF8');

// ===== SESSION =====
define('SESSION_NAME',     'dawakum_sess');
define('SESSION_LIFETIME', 7200);   // 2 hours in seconds

// ===== SECURITY =====
define('BCRYPT_COST',      12);
define('CSRF_TOKEN_LEN',   32);
define('RESET_TOKEN_TTL',  3600);   // 1 hour

// ===== AI SYSTEM PROMPT =====
define('AI_SYSTEM_PROMPT',
    'You are Dawakum, a professional AI healthcare assistant. ' .
    'You specialise in medicine information, pharmacy services, mental health support, ' .
    'physical wellness, and nutrition. ' .
    'Always be empathetic, clear, and evidence-based. ' .
    'For serious medical concerns, always recommend consulting a qualified healthcare professional. ' .
    'Never provide specific prescription dosages. ' .
    'Keep responses concise (under 400 words) unless the user requests detailed information. ' .
    'Format your responses with clear headings and bullet points when appropriate.'
);

// ===== PAGINATION =====
define('ITEMS_PER_PAGE', 15);

// ===== ERROR DISPLAY (development only) =====
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}