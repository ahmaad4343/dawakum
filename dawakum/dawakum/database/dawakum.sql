-- ============================================================
--  Dawakum Healthcare Platform — Full Database Schema
--  Engine: MySQL 8.0+ | Charset: utf8mb4
--  Run via phpMyAdmin or: mysql -u root -p < dawakum.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS dawakum
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dawakum;

-- ============================================================
-- 1. USERS
-- ============================================================
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120)  NOT NULL,
    email         VARCHAR(180)  NOT NULL UNIQUE,
    phone_number  VARCHAR(25)   DEFAULT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    age           TINYINT UNSIGNED DEFAULT NULL,
    gender        ENUM('male','female','other') DEFAULT NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar_url    VARCHAR(500)  DEFAULT NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    last_login    DATETIME     DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email    (email),
    INDEX idx_role     (role),
    INDEX idx_active   (is_active)
) ENGINE=InnoDB;

-- ============================================================
-- 2. SESSIONS (server-side session store — optional)
-- ============================================================
CREATE TABLE user_sessions (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    token      VARCHAR(128) NOT NULL UNIQUE,
    ip_address VARCHAR(45)  DEFAULT NULL,
    user_agent TEXT         DEFAULT NULL,
    expires_at DATETIME     NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token   (token),
    INDEX idx_user    (user_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB;

-- ============================================================
-- 3. PASSWORD RESET TOKENS
-- ============================================================
CREATE TABLE password_resets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(180) NOT NULL,
    token      VARCHAR(128) NOT NULL UNIQUE,
    expires_at DATETIME     NOT NULL,
    used       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token)
) ENGINE=InnoDB;

-- ============================================================
-- 4. PHARMACIES
-- ============================================================
CREATE TABLE pharmacies (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200)    NOT NULL,
    address      VARCHAR(400)    NOT NULL,
    phone        VARCHAR(30)     DEFAULT NULL,
    latitude     DECIMAL(10, 7)  NOT NULL,
    longitude    DECIMAL(10, 7)  NOT NULL,
    open_time    TIME            DEFAULT NULL,
    close_time   TIME            DEFAULT NULL,
    rating       DECIMAL(3, 2)   DEFAULT 0.00,
    rating_count INT UNSIGNED    DEFAULT 0,
    is_open_24h  TINYINT(1)      DEFAULT 0,
    is_active    TINYINT(1)      NOT NULL DEFAULT 1,
    image_url    VARCHAR(500)    DEFAULT NULL,
    description  TEXT            DEFAULT NULL,
    created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active   (is_active),
    INDEX idx_location (latitude, longitude)
) ENGINE=InnoDB;

-- ============================================================
-- 5. MEDICINES (drugs available at pharmacies)
-- ============================================================
CREATE TABLE medicines (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,
    generic_name VARCHAR(200) DEFAULT NULL,
    category     VARCHAR(100) DEFAULT NULL,
    description  TEXT         DEFAULT NULL,
    requires_rx  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name     (name),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- ============================================================
-- 6. PHARMACY–MEDICINE AVAILABILITY (pivot)
-- ============================================================
CREATE TABLE pharmacy_medicines (
    pharmacy_id INT UNSIGNED NOT NULL,
    medicine_id INT UNSIGNED NOT NULL,
    in_stock    TINYINT(1)   NOT NULL DEFAULT 1,
    price       DECIMAL(8,3) DEFAULT NULL,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (pharmacy_id, medicine_id),
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id) ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. FAVOURITE PHARMACIES
-- ============================================================
CREATE TABLE favorites (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    pharmacy_id INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_pharmacy (user_id, pharmacy_id),
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 8. AI CHAT SESSIONS
-- ============================================================
CREATE TABLE ai_sessions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(255) DEFAULT 'New Conversation',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 9. AI CHAT MESSAGES
-- ============================================================
CREATE TABLE ai_messages (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    role        ENUM('user','assistant') NOT NULL,
    content     TEXT         NOT NULL,
    tokens_used INT UNSIGNED DEFAULT 0,
    model_used  VARCHAR(80)  DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES ai_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)       ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_user    (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- 10. HEALTH ARTICLES (shared by mental & physical health pages)
-- ============================================================
CREATE TABLE health_articles (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(300)  NOT NULL,
    slug         VARCHAR(320)  NOT NULL UNIQUE,
    category     ENUM('mental','physical','nutrition','general') NOT NULL DEFAULT 'general',
    summary      VARCHAR(500)  DEFAULT NULL,
    content      LONGTEXT      NOT NULL,
    image_url    VARCHAR(500)  DEFAULT NULL,
    author       VARCHAR(120)  DEFAULT 'Dawakum Editorial',
    is_published TINYINT(1)    NOT NULL DEFAULT 1,
    read_time    TINYINT UNSIGNED DEFAULT 5,
    views        INT UNSIGNED  DEFAULT 0,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category  (category),
    INDEX idx_published (is_published),
    INDEX idx_slug      (slug)
) ENGINE=InnoDB;

-- ============================================================
-- 11. USER HEALTH RECORDS (physical health tracking)
-- ============================================================
CREATE TABLE health_records (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    record_date  DATE         NOT NULL,
    weight_kg    DECIMAL(5,2) DEFAULT NULL,
    height_cm    DECIMAL(5,1) DEFAULT NULL,
    bmi          DECIMAL(4,2) DEFAULT NULL,
    systolic_bp  SMALLINT     DEFAULT NULL,
    diastolic_bp SMALLINT     DEFAULT NULL,
    heart_rate   SMALLINT     DEFAULT NULL,
    blood_sugar  DECIMAL(5,1) DEFAULT NULL,
    notes        TEXT         DEFAULT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_date (record_date)
) ENGINE=InnoDB;

-- ============================================================
-- 12. MENTAL HEALTH CHECK-INS
-- ============================================================
CREATE TABLE mental_checkins (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    mood_score   TINYINT UNSIGNED NOT NULL COMMENT '1-10 scale',
    anxiety      TINYINT UNSIGNED DEFAULT NULL COMMENT '1-10',
    sleep_hours  DECIMAL(3,1)     DEFAULT NULL,
    notes        TEXT             DEFAULT NULL,
    checkin_date DATE             NOT NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_date (checkin_date)
) ENGINE=InnoDB;

-- ============================================================
-- 13. USER SETTINGS
-- ============================================================
CREATE TABLE user_settings (
    user_id              INT UNSIGNED NOT NULL PRIMARY KEY,
    language             VARCHAR(10)  NOT NULL DEFAULT 'en',
    notifications_email  TINYINT(1)  NOT NULL DEFAULT 1,
    notifications_push   TINYINT(1)  NOT NULL DEFAULT 1,
    ai_save_history      TINYINT(1)  NOT NULL DEFAULT 1,
    dark_mode            TINYINT(1)  NOT NULL DEFAULT 0,
    units_system         ENUM('metric','imperial') DEFAULT 'metric',
    privacy_public       TINYINT(1)  NOT NULL DEFAULT 0,
    updated_at           DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 14. ADMIN ACTIVITY LOG
-- ============================================================
CREATE TABLE admin_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    action      VARCHAR(100) NOT NULL,
    target_type VARCHAR(60)  DEFAULT NULL COMMENT 'e.g. user, pharmacy, article',
    target_id   INT UNSIGNED DEFAULT NULL,
    details     TEXT         DEFAULT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin   (admin_id),
    INDEX idx_action  (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- 15. SITE SETTINGS (key–value store for admin-editable config)
-- ============================================================
CREATE TABLE site_settings (
    setting_key   VARCHAR(80)  NOT NULL PRIMARY KEY,
    setting_value TEXT         DEFAULT NULL,
    setting_group VARCHAR(60)  NOT NULL DEFAULT 'general',
    label         VARCHAR(120) DEFAULT NULL,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_group (setting_group)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin user  (password: Admin@1234)
INSERT INTO users (full_name, email, phone_number, password_hash, age, gender, role) VALUES
('Admin Dawakum', 'admin@dawakum.com', '+962300000000',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'admin');

-- Demo user  (password: User@1234)
INSERT INTO users (full_name, email, phone_number, password_hash, age, gender, role) VALUES
('Ahmad Al-Rashid', 'ahmad@gmail.com', '+96279000001',
 '$2y$12$TKh8H1.PjcHdvL3jS6fGC.8QvmPLqlBCQ6vJuBnl.rPygvhO.aGYC', 25, 'male', 'user');

-- Default settings for demo user
INSERT INTO user_settings (user_id) VALUES (2);

-- Site settings
INSERT INTO site_settings (setting_key, setting_value, setting_group, label) VALUES
('site_name',        'Dawakum',                    'general', 'Site Name'),
('site_tagline',     'Your AI Healthcare Companion','general', 'Tagline'),
('contact_email',    'support@dawakum.com',         'general', 'Contact Email'),
('gemini_model',     'gemini-2.0-flash',            'ai',      'Gemini Model'),
('ai_max_tokens',    '2048',                        'ai',      'Max Tokens'),
('ai_system_prompt', 'You are Dawakum, a professional AI healthcare assistant specializing in medicine, pharmacy, mental health, and general wellness. Always remind users to consult a real doctor for serious medical issues. Keep answers clear, concise, and evidence-based. Do not provide specific dosage recommendations.', 'ai', 'AI System Prompt'),
('maps_api_key',     '',                            'maps',    'Google Maps API Key'),
('maps_center_lat',  '30.2021',                    'maps',    'Default Map Latitude'),
('maps_center_lng',  '35.7349',                    'maps',    'Default Map Longitude'),
('maps_zoom',        '14',                          'maps',    'Default Zoom Level');

-- Pharmacies in Ma'an, Jordan
INSERT INTO pharmacies (name, address, phone, latitude, longitude, open_time, close_time, rating, rating_count, is_active) VALUES
('Al-Rashid Pharmacy',      "King Hussein Street, Ma'an",  '+962 3 213 1001', 30.2021000, 35.7349000, '08:00', '22:00', 4.80, 142, 1),
('Al-Shifa Pharmacy',       "Al-Quwaysimeh, Ma'an",        '+962 3 213 2002', 30.1998000, 35.7371000, '07:30', '23:00', 4.60, 98,  1),
('Al-Amal Pharmacy',        "Al-Manshiyya, Ma'an",         '+962 3 213 3003', 30.2044000, 35.7320000, '08:00', '21:00', 4.50, 76,  1),
('Al-Huda Pharmacy',        "Al-Hasimiyyin, Ma'an",        '+962 3 213 4004', 30.2010000, 35.7400000, '09:00', '20:00', 4.30, 54,  1),
('Al-Noor Pharmacy',        "Al-Bayadha, Ma'an",           '+962 3 213 5005', 30.2055000, 35.7290000, '08:00', '23:59', 4.70, 115, 1),
('Al-Salam Pharmacy',       "Al-Nabawiyya, Ma'an",         '+962 3 213 6006', 30.1980000, 35.7330000, '07:00', '22:00', 4.40, 63,  1),
('Ibn Sina Pharmacy',       "University Road, Ma'an",      '+962 3 213 7007', 30.2030000, 35.7280000, '08:00', '23:00', 4.90, 203, 1),
('Al-Hayat Pharmacy',       "Al-Zahraa, Ma'an",            '+962 3 213 8008', 30.1970000, 35.7360000, '08:30', '21:30', 4.20, 41,  1),
('Al-Rahma Pharmacy',       "Old City Center, Ma'an",      '+962 3 213 9009', 30.2060000, 35.7410000, '07:00', '23:30', 4.60, 88,  1),
('Al-Shifaa Al-Jadid Pharmacy', "Al-Matar Road, Ma'an",   '+962 3 213 1010', 30.1990000, 35.7295000, '08:00', '22:00', 4.50, 72,  1);

-- Medicines
INSERT INTO medicines (name, generic_name, category, requires_rx) VALUES
('Panadol','Paracetamol','Analgesic',0),
('Amoxicillin','Amoxicillin','Antibiotic',1),
('Vitamin C','Ascorbic Acid','Supplement',0),
('Ibuprofen','Ibuprofen','NSAID',0),
('Omeprazole','Omeprazole','GI',0),
('Metformin','Metformin HCl','Diabetes',1),
('Cetirizine','Cetirizine','Antihistamine',0),
('Atorvastatin','Atorvastatin Calcium','Cholesterol',1),
('Azithromycin','Azithromycin','Antibiotic',1),
('Aspirin','Acetylsalicylic Acid','Analgesic',0),
('Lisinopril','Lisinopril','Antihypertensive',1),
('Metoprolol','Metoprolol Tartrate','Cardiac',1),
('Amlodipine','Amlodipine Besylate','Antihypertensive',1),
('Warfarin','Warfarin Sodium','Anticoagulant',1),
('Levothyroxine','Levothyroxine Sodium','Thyroid',1),
('Fluoxetine','Fluoxetine HCl','Antidepressant',1),
('Sertraline','Sertraline HCl','Antidepressant',1),
('Pantoprazole','Pantoprazole Sodium','GI',1),
('Prednisone','Prednisone','Corticosteroid',1),
('Albuterol','Salbutamol','Bronchodilator',1),
('Furosemide','Furosemide','Diuretic',1),
('Gabapentin','Gabapentin','Anticonvulsant',1),
('Tramadol','Tramadol HCl','Opioid Analgesic',1),
('Diclofenac','Diclofenac Sodium','NSAID',0),
('Clopidogrel','Clopidogrel Bisulfate','Antiplatelet',1),
('Hydrochlorothiazide','HCTZ','Diuretic',1),
('Insulin Glargine','Insulin Glargine','Diabetes',1),
('Dexamethasone','Dexamethasone','Corticosteroid',1),
('Ranitidine','Ranitidine HCl','GI',0),
('Clarithromycin','Clarithromycin','Antibiotic',1),
('Levofloxacin','Levofloxacin','Antibiotic',1),
('Metronidazole','Metronidazole','Antibiotic',1),
('Spironolactone','Spironolactone','Diuretic',1),
('Bisoprolol','Bisoprolol Fumarate','Cardiac',1),
('Lansoprazole','Lansoprazole','GI',0),
('Rosuvastatin','Rosuvastatin Calcium','Cholesterol',1),
('Empagliflozin','Empagliflozin','Diabetes',1),
('Sitagliptin','Sitagliptin Phosphate','Diabetes',1),
('Pregabalin','Pregabalin','Anticonvulsant',1),
('Loratadine','Loratadine','Antihistamine',0),
('Montelukast','Montelukast Sodium','Asthma',1),
('Hydroxyzine','Hydroxyzine HCl','Antihistamine',1),
('Doxycycline','Doxycycline Hyclate','Antibiotic',1),
('Cefuroxime','Cefuroxime Axetil','Antibiotic',1),
('Codeine Phosphate','Codeine Phosphate','Opioid Analgesic',1),
('Zinc Supplement','Zinc Gluconate','Supplement',0),
('Magnesium Citrate','Magnesium Citrate','Supplement',0),
('Vitamin D3','Cholecalciferol','Supplement',0),
('Paracetamol 650mg','Paracetamol','Analgesic',0),
('Calcium Carbonate','Calcium Carbonate','Supplement',0);

-- Pharmacy–Medicine availability (pharmacy 1)
INSERT INTO pharmacy_medicines (pharmacy_id, medicine_id, in_stock) VALUES
(1,1,1),(1,2,1),(1,3,1),(1,4,1),(1,5,1),(1,10,1),(1,15,1),(1,20,1),(1,42,1),(1,50,1),
(2,1,1),(2,2,1),(2,6,1),(2,7,1),(2,12,1),(2,17,1),(2,30,1),(2,40,1),(2,49,1),
(3,3,1),(3,4,1),(3,5,1),(3,8,1),(3,9,1),(3,11,1),(3,25,1),(3,33,1),(3,48,1),
(4,1,1),(4,10,1),(4,13,1),(4,14,1),(4,19,1),(4,21,1),(4,31,1),(4,44,1),
(5,2,1),(5,6,1),(5,15,1),(5,16,1),(5,22,1),(5,28,1),(5,35,1),(5,38,1),(5,39,1),
(6,4,1),(6,7,1),(6,8,1),(6,23,1),(6,24,1),(6,32,1),(6,41,1),(6,47,1),
(7,1,1),(7,2,1),(7,3,1),(7,5,1),(7,6,1),(7,9,1),(7,10,1),(7,17,1),(7,18,1),(7,36,1),(7,37,1),(7,50,1),
(8,3,1),(8,11,1),(8,20,1),(8,25,1),(8,26,1),(8,29,1),(8,34,1),(8,43,1),(8,46,1),
(9,1,1),(9,4,1),(9,7,1),(9,10,1),(9,12,1),(9,19,1),(9,27,1),(9,40,1),(9,45,1),(9,49,1),
(10,2,1),(10,5,1),(10,8,1),(10,13,1),(10,16,1),(10,21,1),(10,30,1),(10,38,1),(10,42,1),(10,48,1);

-- Health articles
INSERT INTO health_articles (title, slug, category, summary, content, read_time) VALUES
('Understanding Blood Pressure', 'understanding-blood-pressure', 'physical',
 'A complete guide to understanding systolic and diastolic readings.',
 '<p>Blood pressure is measured in millimeters of mercury (mmHg) and is expressed as two numbers...</p>', 4),
('Managing Anxiety Daily', 'managing-anxiety-daily', 'mental',
 'Practical evidence-based strategies to manage everyday anxiety.',
 '<p>Anxiety disorders affect millions globally. With the right tools you can regain control...</p>', 6),
('The Mediterranean Diet', 'mediterranean-diet', 'nutrition',
 'How the Mediterranean diet reduces cardiovascular risk.',
 '<p>Rich in fruits, vegetables, whole grains, and olive oil, this diet is backed by decades of research...</p>', 5),
('Sleep Hygiene Basics', 'sleep-hygiene-basics', 'mental',
 'Improve your sleep quality with these evidence-based habits.',
 '<p>Quality sleep is foundational to both mental and physical health...</p>', 3),
('Diabetes Prevention', 'diabetes-prevention', 'physical',
 'Lifestyle changes that dramatically reduce your risk of Type 2 diabetes.',
 '<p>Type 2 diabetes is largely preventable through diet, exercise, and weight management...</p>', 7);

-- Demo favourites for user 2
INSERT INTO favorites (user_id, pharmacy_id) VALUES (2, 1), (2, 7), (2, 5);

-- Demo health records for user 2
INSERT INTO health_records (user_id, record_date, weight_kg, height_cm, bmi, systolic_bp, diastolic_bp, heart_rate) VALUES
(2, CURDATE() - INTERVAL 6 DAY, 78.5, 175.0, 25.6, 120, 80, 72),
(2, CURDATE() - INTERVAL 5 DAY, 78.2, 175.0, 25.5, 118, 78, 70),
(2, CURDATE() - INTERVAL 4 DAY, 77.9, 175.0, 25.4, 122, 82, 74),
(2, CURDATE() - INTERVAL 3 DAY, 77.6, 175.0, 25.3, 119, 79, 71),
(2, CURDATE() - INTERVAL 2 DAY, 77.4, 175.0, 25.3, 121, 81, 73),
(2, CURDATE() - INTERVAL 1 DAY, 77.0, 175.0, 25.2, 117, 77, 69),
(2, CURDATE(),                  76.8, 175.0, 25.1, 118, 78, 70);

-- Demo mental check-ins for user 2
INSERT INTO mental_checkins (user_id, mood_score, anxiety, sleep_hours, checkin_date) VALUES
(2, 7, 3, 7.5, CURDATE() - INTERVAL 6 DAY),
(2, 6, 4, 6.0, CURDATE() - INTERVAL 5 DAY),
(2, 8, 2, 8.0, CURDATE() - INTERVAL 4 DAY),
(2, 7, 3, 7.0, CURDATE() - INTERVAL 3 DAY),
(2, 9, 2, 8.5, CURDATE() - INTERVAL 2 DAY),
(2, 8, 2, 7.5, CURDATE() - INTERVAL 1 DAY),
(2, 8, 3, 8.0, CURDATE());
