# Vanguard Group — Investment Platform

Nagpur-based real asset investment platform. Government-backed infrastructure & real estate projects across India — up to 18% annual returns, monthly payouts, 5-level referral income.

---

## Tech Stack

- **Backend**: PHP 8.2, PDO + MariaDB/MySQL
- **Hosting**: DVHosting cPanel shared hosting
- **Frontend**: Vanilla HTML/CSS/JS (no frameworks)
- **Architecture**: Front controller (`index.php`) + modular `app-php/` routing
- **No Composer, no Laravel** — pure PHP

---

## Project Structure

```
/
├── index.php               # Front controller — all routes go here
├── config.php              # DB credentials & app config (NOT in git)
├── .htaccess               # URL rewriting + security rules
├── .user.ini               # PHP-FPM settings for cPanel
├── app-php/
│   ├── bootstrap.php       # DB, session, helpers, flash messages
│   ├── auth/
│   │   ├── login.php       # Login page + modal tab handler
│   │   └── register.php    # Registration handler
│   ├── admin/
│   │   └── index.php       # Full admin panel (dashboard, KYC, deposits, withdrawals, payouts)
│   ├── user/
│   │   ├── dashboard.php   # Investor dashboard
│   │   ├── deposit.php     # Deposit requests
│   │   ├── withdrawal.php  # Withdrawal requests
│   │   ├── kyc.php         # KYC document upload
│   │   └── section.php     # Investments / wallet / referral / support
│   └── public/
│       ├── home.php        # Home page (dark/light mode, auth modal, SVG map, cities grid)
│       └── plans.php       # Public investment plans page
├── database/
│   └── vanguard-cpanel.sql # Full DB schema + seed data
└── uploads/                # User-uploaded files (KYC docs, images)
    ├── images/
    ├── videos/
    └── documents/
```

---

## Features

- **Home page**: Dark/light mode toggle, Maharashtra SVG investment map, 9-city investment footprint, auth modal (login + register without page redirect)
- **Auth modal**: Opens on home page — no redirect to separate login page. On success → `/dashboard` or `/admin`
- **KYC flow**: PAN + Aadhaar upload → admin approval → unlocks investment
- **Investment plans**: Fixed return, monthly income, land development, rental income, lock-in, flexible, government project types
- **ROI payouts**: Monthly/weekly/quarterly/yearly/on-maturity — admin processes via payouts panel
- **Deposits**: Bank transfer → admin approves with UTR
- **Withdrawals**: User requests → admin approves/rejects with UTR
- **Referral system**: L1 only (5%) — triggers on investment, not registration
- **Admin panel**: Users, KYC, deposits, withdrawals, ROI payouts, plans, homepage CMS

---

## Deployment on DVHosting cPanel

### 1. Upload files
Upload all files to `public_html/` (the domain root — not a subfolder inside it).

### 2. Create database
cPanel → MySQL Databases → create `CPANELUSER_vanguard` + user with ALL PRIVILEGES.

### 3. Import schema
phpMyAdmin → import `database/vanguard-cpanel.sql`

### 4. Create `config.php` in root
```php
<?php
return [
    'app' => [
        'debug'    => false,
        'base_url' => 'https://yourdomain.com',
        'timezone' => 'Asia/Kolkata',
    ],
    'database' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'CPANELUSER_vanguard',
        'username' => 'CPANELUSER_vanguard_db',
        'password' => 'YOUR_DB_PASSWORD',
        'charset'  => 'utf8mb4',
    ],
];
```

### 5. Create upload folders
```
uploads/images/     chmod 755
uploads/videos/     chmod 755
uploads/documents/  chmod 755
```

### 6. First login
Visit `yourdomain.com/admin` → `admin@vanguardgroup.in` / `Admin@123456` → **change password immediately**

---

## Routes

| URL | Handler |
|-----|---------|
| `/` | Home page |
| `/login` or `/login.php` | Login (also handles register tab) |
| `/register` or `/register.php` | Registration |
| `/logout` | Logout |
| `/dashboard` | Investor dashboard |
| `/dashboard/kyc` | KYC upload |
| `/dashboard/deposit` | Deposit request |
| `/dashboard/withdrawal` | Withdrawal request |
| `/dashboard/investments` | Investment history |
| `/dashboard/wallet` | Wallet & transactions |
| `/dashboard/referral` | Referral tree & earnings |
| `/plans` | Public plans page |
| `/admin` | Admin panel |
| `/about`, `/nagpur`, `/contact`, `/faq` | Static pages |

---

## Security

- All `app-php/` blocked from direct HTTP access via `.htaccess`
- `config.php`, `.env`, `.git` blocked from HTTP access
- PHP execution blocked inside `uploads/`
- CSRF tokens on all POST forms
- KYC required before any investment
- Phone numbers masked (last 4 digits only) in public feeds
- File uploads: random hex filenames, extension-only stored path

---

## Branch

Active development branch: `php`  
Production deploys from: `php` branch → manual upload to `public_html/`
