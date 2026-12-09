# Vanguard Group — Investment Platform

Nagpur-based real asset investment platform. Government-backed infrastructure & real estate projects across India — up to 18% annual returns, monthly payouts, 5-level referral income.

---

## Tech Stack

- **Backend**: PHP 8.2, PDO + MariaDB/MySQL
- **Hosting**: DVHosting cPanel shared hosting
- **Frontend**: Vanilla HTML/CSS/JS (no frameworks, no Composer)
- **Architecture**: Front controller (`index.php`) → flat PHP file per route
- **Theme**: CSS custom properties, `data-theme="light"` default / `data-theme="dark"` override
- **Navigation**: Sidebar nav with SVG icons (drawer on mobile)

---

## Project Structure

```
/
├── index.php               # Front controller — all routes go here
├── bootstrap.php           # DB, session, helpers, flash messages, CSRF
├── config.php              # DB credentials & app config (NOT in git)
├── .htaccess               # URL rewriting + security rules
├── .user.ini               # PHP-FPM settings for cPanel
├── home.php                # Home / landing page
├── login.php               # Login page + modal tab handler
├── register.php            # Registration handler
├── logout.php              # Logout handler
├── dashboard.php           # User dashboard (main)
├── admin.php               # Admin panel
├── plans.php               # Investment plans page
├── page.php                # Static content pages (FAQ, Contact, About, etc.)
├── layout.php              # Shared sidebar nav + footer for static pages
├── section.php             # Dashboard sub-sections (investments, wallet, etc.)
├── kyc.php                 # KYC submission
├── deposit.php             # Deposit request
├── withdrawal.php          # Withdrawal request
├── profile.php             # User profile
├── notifications.php       # Notifications
├── videos.php              # Educational videos
├── ui.css                  # Optional shared CSS (legacy)
├── database/
│   └── vanguard-cpanel.sql # Full DB schema + seed data
│       # Admin login: admin@vanguardgroup.in / Admin@123456
└── uploads/                # User uploads (PHP blocked by .htaccess)
```

---

## Flat File Architecture

All PHP files live at the **root level** — zero subdirectories for application code. This prevents cPanel/PHP-FPM routing issues that caused HTTP 500 errors with subdirectory approaches.

`index.php` routes every request to the right file:
```
GET  /           → home.php
GET  /login      → login.php
POST /login      → login.php (processes auth)
GET  /dashboard  → dashboard.php
GET  /plans      → plans.php
GET  /faq        → page.php
...
```

---

## First Deploy

1. Upload all files (except `config.php`) to `public_html/`
2. Create `config.php` from the template (see `deployment-guide.md`)
3. Import `database/vanguard-cpanel.sql` via phpMyAdmin
4. Update DB credentials in `config.php`
5. Visit your domain — default admin: `admin@vanguardgroup.in` / `Admin@123456`
6. **Change admin password immediately** in Admin panel

---

## Theme System

Light mode is the **default**. Users can toggle with the sidebar button. Preference is stored in `localStorage` as `vg_theme`.

```css
:root { --gold: #c8973a; /* dark amber — visible on white */ }
[data-theme="dark"] { --gold: #f0c66b; /* bright gold — visible on dark */ }
```

An anti-flicker inline `<script>` in `<head>` applies the saved theme before paint.

---

## Security

- `config.php` and `bootstrap.php` blocked from direct HTTP access via `.htaccess`
- PHP execution blocked in `uploads/` directory
- CSRF tokens on all forms
- Passwords hashed with `password_hash()` / `PASSWORD_DEFAULT`
- KYC required before withdrawal; bank name must match KYC name
- Admin path guarded with separate session role check

---

## Branch

Active development: `php` branch → deploy to `main` after testing.
