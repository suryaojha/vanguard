# Vanguard Group — dvhosting Deployment Guide
**Host:** reliefwavefoundation.us.cc | **PHP:** 8.3 | **DB:** MariaDB 10.11 | **No SSH / No Redis**

---

## PRE-DEPLOYMENT (do on your local machine)

### 1. Install composer dependencies locally
```bash
composer install --no-dev --optimize-autoloader
```
This creates the `vendor/` folder. Upload it to the server.

### 2. Build frontend assets (if using Vite/Mix)
```bash
npm install && npm run build
```
Upload the `public/build/` folder.

---

## STEP 1 — Upload Files to Server

Upload via **cPanel File Manager** or **FileZilla FTP**:

| Upload this | To this path on server |
|---|---|
| All project files | `/home/USERNAME/public_html/` |
| `vendor/` folder | `/home/USERNAME/public_html/vendor/` |
| `public/build/` | `/home/USERNAME/public_html/public/build/` |

> **Important:** The `public/` folder contents go INTO `public_html/` directly.  
> Move the contents of `public/` → `public_html/` and move everything else to `/home/USERNAME/vanguard/`

**Recommended folder structure on server:**
```
/home/USERNAME/
├── vanguard/           ← Laravel app (not web-accessible)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   └── vendor/
└── public_html/        ← Web root (public folder contents here)
    ├── index.php
    ├── .htaccess
    └── build/
```

Then edit `public_html/index.php` — change the app path:
```php
// Change this line:
require __DIR__.'/../vendor/autoload.php';
// To:
require __DIR__.'/../vanguard/vendor/autoload.php';

// Change this line:
$app = require_once __DIR__.'/../bootstrap/app.php';
// To:
$app = require_once __DIR__.'/../vanguard/bootstrap/app.php';
```

---

## STEP 2 — Create Database in cPanel

1. Go to **cPanel → MySQL Databases**
2. Create database: `USERNAME_vanguard`
3. Create user: `USERNAME_vguser`
4. Set a strong password and **note it down**
5. Add user to database with **ALL PRIVILEGES**

---

## STEP 3 — Configure .env

1. Copy `.env.dvhosting` → rename to `.env`
2. Fill in these values:

```env
APP_KEY=                     ← Generate below
DB_DATABASE=USERNAME_vanguard
DB_USERNAME=USERNAME_vguser
DB_PASSWORD=your_db_password

MAIL_USERNAME=info@reliefwavefoundation.us.cc
MAIL_PASSWORD=your_email_password

DVHOSTING_USERNAME=your_dvhosting_username
DVHOSTING_PASSWORD=your_dvhosting_api_key

RAZORPAY_KEY_ID=rzp_live_...
RAZORPAY_KEY_SECRET=...
RAZORPAY_WEBHOOK_SECRET=...
```

**Generate APP_KEY** — run in cPanel Terminal:
```bash
php artisan key:generate
```
Or generate manually: `base64:` + 32 random bytes in base64.

---

## STEP 4 — Import Database Schema

1. Go to **cPanel → phpMyAdmin**
2. Select your database `USERNAME_vanguard`
3. Click **Import** tab
4. Import `database/complete-schema.sql` first
5. Then import `database/add_video_otp_tables.sql`
6. Then import `database/admin-seed.sql`

> This creates all tables + seeds admin user + OTP settings.

---

## STEP 5 — Run Artisan Commands

In **cPanel → Terminal** (or via SSH if available):

```bash
cd /home/USERNAME/vanguard

# Generate app key (if not done in Step 3)
php artisan key:generate

# Clear and cache config
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Create storage symlink (for uploaded files)
php artisan storage:link

# Run migrations (if not using SQL import)
# php artisan migrate --force

# Seed admin user (if not using SQL import)
# php artisan db:seed
```

---

## STEP 6 — Set Up Cron Jobs

Go to **cPanel → Cron Jobs** and add:

**Laravel Scheduler** (runs every minute):
```
* * * * * php /home/USERNAME/vanguard/artisan schedule:run >> /dev/null 2>&1
```

**Queue Worker** (runs every 5 minutes, processes 10 jobs max):
```
*/5 * * * * php /home/USERNAME/vanguard/artisan queue:work --once --max-jobs=10 >> /dev/null 2>&1
```

> Since there's no Supervisor on dvhosting, `queue:work --once` runs jobs on a schedule instead of continuously.

---

## STEP 7 — Set Folder Permissions

In cPanel File Manager or Terminal:
```bash
chmod -R 755 /home/USERNAME/vanguard/storage
chmod -R 755 /home/USERNAME/vanguard/bootstrap/cache
```

---

## STEP 8 — Configure OTP / SMS (dvhosting SMS Panel)

1. Log in to **dvhosting.in → Client Area**
2. Go to **SMS Panel → API Credentials**
3. Copy your **Username** and **API Key (Password)**
4. Add to `.env`:
   ```env
   DVHOSTING_USERNAME=your_username
   DVHOSTING_PASSWORD=your_api_key
   DVHOSTING_SENDER_ID=VANGRD
   ```
5. Test SMS from **Admin Panel → Settings → Test SMS**

**OTP Flow:**
- User registers → OTP sent to mobile via dvhosting SMS API
- OTP stored in `otps` table, expires in 10 min, max 3 attempts
- After 3 failed attempts, OTP is locked for 30 min
- Admin can configure OTP channels in **Admin → Settings → OTP**

---

## STEP 9 — Set Up Free SSL

1. Go to **cPanel → SSL/TLS → Let's Encrypt SSL**
2. Select your domain `reliefwavefoundation.us.cc`
3. Click **Issue** — SSL installs automatically (free)
4. Verify: visit `https://reliefwavefoundation.us.cc` — should show padlock

---

## STEP 10 — First Admin Login

```
URL:      https://reliefwavefoundation.us.cc/admin
Email:    suryaojha507@gmail.com
Password: Surya@321
```

> **IMPORTANT:** Change the password immediately after first login!  
> Go to Admin → Profile → Change Password

---

## POST-DEPLOYMENT CHECKLIST

- [ ] Homepage loads at `https://reliefwavefoundation.us.cc`
- [ ] Admin login works at `/admin`
- [ ] Register a test user — OTP SMS received on mobile
- [ ] Test email OTP — check inbox
- [ ] Upload a test KYC document
- [ ] Add an investment plan in Admin
- [ ] Add a government project in Admin
- [ ] Add a YouTube video in Admin → Videos
- [ ] Test Razorpay payment in test mode first
- [ ] Change admin password from default `Surya@321`
- [ ] Enable SSL and verify HTTPS works
- [ ] Set `APP_DEBUG=false` in `.env` for production

---

## TROUBLESHOOTING

| Problem | Fix |
|---|---|
| 500 error | Check `storage/logs/laravel.log`. Set `APP_DEBUG=true` temporarily |
| OTP not received | Verify DVHOSTING_USERNAME and DVHOSTING_PASSWORD in .env |
| File uploads fail | Run `php artisan storage:link`, check `storage/` permissions (755) |
| Queue not processing | Verify cron job is set, check `jobs` table in phpMyAdmin |
| DB connection error | Verify DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env match cPanel |
| White screen | PHP error — check error logs in cPanel → Error Log |
| CSS not loading | Run `npm run build`, upload `public/build/` folder |

---

## OTP ADMIN CONFIGURATION

After logging in to Admin, go to **Settings → OTP & SMS**:

| Setting | Recommended Value |
|---|---|
| SMS Provider | dvhosting |
| OTP Length | 6 |
| OTP Expiry | 10 minutes |
| Max Attempts | 3 |
| Signup OTP | SMS + Email |
| Login OTP | SMS only |
| Withdrawal OTP | SMS only |

---

*Generated for Vanguard Group | dvhosting deployment | reliefwavefoundation.us.cc*
