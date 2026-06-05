# Dawakum — Healthcare AI Platform
## Complete Backend Setup Guide

---

## 📁 Final Project Structure

```
htdocs/dawakum/
│
├── index.php                 ← Login / Register page
├── home.php                  ← Home page (after login)
├── dashboard.php             ← Health dashboard
├── ai_assistant.php          ← AI Chat (Gemini)
├── encyclopedia.php          ← Drug Encyclopedia
├── pharmacies_map.php        ← Pharmacy Map (Google Maps)
├── favorite_pharmacies.php   ← Saved pharmacies
├── mental_health.php         ← Mood tracker
├── physical_health.php       ← Vitals tracker
├── settings.php              ← Account settings
├── admin.php                 ← Admin dashboard
├── logout.php                ← Session destroyer
├── sidebar.php               ← Shared sidebar component
├── shared.css                ← Global styles
├── .htaccess                 ← Apache security rules
│
├── config/
│   ├── constants.php         ← API keys, app settings ⚠️ EDIT THIS
│   └── db.php                ← PDO database connection
│
├── includes/
│   ├── auth.php              ← Session, guards, CSRF
│   └── helpers.php           ← Utilities, sanitisation
│
├── auth/
│   ├── login.php             ← POST /auth/login.php
│   └── register.php         ← POST /auth/register.php
│
├── api/
│   ├── chat.php              ← POST  AI messages (Gemini)
│   ├── pharmacies.php        ← GET/POST/PUT/DELETE pharmacies
│   ├── favorites.php         ← GET/POST/DELETE favourites
│   ├── health.php            ← GET/POST health records
│   ├── settings.php          ← GET/POST/PUT user settings
│   └── admin.php             ← Admin CRUD API
│
└── database/
    └── dawakum.sql           ← Full database schema + seed data
```

---

## 🚀 Step 1 — Install XAMPP

1. Download XAMPP from: https://www.apachefriends.org
2. Install and open **XAMPP Control Panel**
3. Start **Apache** and **MySQL**

---

## 📂 Step 2 — Copy Project Files

1. Open your XAMPP installation folder (usually `C:\xampp\`)
2. Navigate to `htdocs\`
3. Create a new folder named `dawakum`
4. Copy **all project files** into `C:\xampp\htdocs\dawakum\`

Your structure should look like:
```
C:\xampp\htdocs\dawakum\index.php
C:\xampp\htdocs\dawakum\config\db.php
C:\xampp\htdocs\dawakum\database\dawakum.sql
... etc
```

---

## 🗄️ Step 3 — Create the Database

### Option A — phpMyAdmin (Easiest)
1. Open your browser → go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Name the database: `dawakum` → Click **"Create"**
4. Click the `dawakum` database → click **"Import"** tab
5. Click **"Choose File"** → select `database/dawakum.sql`
6. Click **"Go"** at the bottom → ✅ Done!

### Option B — Command Line
```bash
mysql -u root -p
CREATE DATABASE dawakum;
USE dawakum;
SOURCE C:/xampp/htdocs/dawakum/database/dawakum.sql;
```

---

## ⚙️ Step 4 — Configure API Keys

Open `config/constants.php` and edit these values:

```php
// Your Gemini API key (get it free at https://aistudio.google.com/app/apikey)
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE');

// Your Google Maps API key (get it at https://console.cloud.google.com)
// Enable: Maps JavaScript API + Places API
define('GOOGLE_MAPS_API_KEY', 'YOUR_GOOGLE_MAPS_API_KEY_HERE');
```

> ⚠️ The platform works without API keys —
> AI chat will show an error message, and the map will show a placeholder.
> All other features (health tracking, encyclopaedia, favourites) work immediately.

---

## 🔧 Step 5 — Configure Database Connection

Open `config/db.php` — the defaults work with XAMPP out of the box:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'dawakum');
define('DB_USER', 'root');
define('DB_PASS', '');        // XAMPP default: no password
```

If your MySQL root has a password, enter it here.

---

## 🌐 Step 6 — Open the Application

Visit: **`http://localhost/dawakum/`**

### Demo Accounts (ready to use)

| Role  | Email                 | Password    |
|-------|-----------------------|-------------|
| Admin | admin@dawakum.com     | Admin@1234  |
| User  | ahmad@gmail.com       | User@1234   |

> Create your own account using the Register form on the login page.

---

## 🗺️ Getting a Free Google Maps API Key

1. Go to: https://console.cloud.google.com
2. Create a new project (e.g. "Dawakum")
3. Go to **"APIs & Services"** → **"Enable APIs"**
4. Enable **"Maps JavaScript API"** and **"Places API"**
5. Go to **"Credentials"** → **"Create Credentials"** → **"API Key"**
6. Copy the key → paste it into `config/constants.php`

---

## 🤖 Getting a Free Gemini API Key

1. Go to: https://aistudio.google.com/app/apikey
2. Sign in with your Google account
3. Click **"Create API Key"**
4. Copy the key → paste it into `config/constants.php`

The free tier gives you **15 requests/minute** and **1 million tokens/day** — more than enough for development.

---

## 🔐 Default Admin Actions

Log in as admin (`admin@dawakum.com` / `Admin@1234`) to:
- Manage all users (activate/deactivate/delete)
- Add or remove pharmacies
- View all AI conversation logs
- Edit site settings (AI prompt, map centre, etc.)
- Monitor platform activity logs

---

## 🛠️ Troubleshooting

### "Database unavailable" error
- Make sure MySQL is running in XAMPP Control Panel
- Check `config/db.php` credentials match your MySQL setup

### White page / PHP error
- Make sure PHP version is **8.0+** (XAMPP 8.x includes this)
- Check XAMPP error log: `C:\xampp\apache\logs\error.log`

### Login not working
- Clear your browser cookies and try again
- Make sure the `dawakum` database was imported correctly

### AI chat not working
- Verify your Gemini API key in `config/constants.php`
- Check if the key has the **"Generative Language API"** enabled
- Try the key at: https://aistudio.google.com

### Map not showing
- Verify your Google Maps API key
- Make sure **"Maps JavaScript API"** is enabled in Google Cloud Console
- Check browser console for API errors (F12 → Console)

### "Require all denied" errors on API calls
- Make sure Apache `mod_rewrite` is enabled in XAMPP
- In `httpd.conf`, ensure `AllowOverride All` for your htdocs directory

---

## 📦 PHP Extensions Required

These are enabled by default in XAMPP 8.x:
- `pdo_mysql` — Database connection
- `curl` — Gemini API calls
- `json` — JSON encode/decode
- `session` — User sessions
- `mbstring` — Unicode string handling

---

## 🔑 Security Checklist (Before Going Live)

- [ ] Change all demo passwords
- [ ] Set a strong MySQL root password
- [ ] Set `APP_ENV = 'production'` in `config/constants.php`
- [ ] Uncomment HTTPS redirect in `.htaccess`
- [ ] Move API keys to environment variables (`.env` file)
- [ ] Set up SSL certificate (Let's Encrypt is free)
- [ ] Restrict Google Maps API key to your domain

---

## 📊 Database Tables Summary

| Table              | Purpose                            |
|--------------------|------------------------------------|
| `users`            | User accounts + roles              |
| `user_sessions`    | Server-side session tracking       |
| `password_resets`  | Password reset tokens              |
| `pharmacies`       | Pharmacy data + coordinates        |
| `medicines`        | Drug encyclopedia entries          |
| `pharmacy_medicines` | Which meds each pharmacy stocks  |
| `favorites`        | User → pharmacy bookmarks          |
| `ai_sessions`      | AI conversation groupings          |
| `ai_messages`      | Individual AI chat messages        |
| `health_records`   | Daily vitals (weight, BP, etc.)    |
| `mental_checkins`  | Daily mood + sleep logs            |
| `health_articles`  | CMS articles (mental + physical)   |
| `user_settings`    | Per-user preferences               |
| `site_settings`    | Admin-controlled platform config   |
| `admin_logs`       | Audit trail of admin actions       |

---

Built with ❤️ using PHP 8, MySQL, Google Gemini AI, and Google Maps.
