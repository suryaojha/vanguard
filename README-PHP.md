# Vanguard — Core PHP edition for DVHosting

This branch is an incremental Core PHP migration targeting PHP 8.3 + MariaDB/MySQL on cPanel shared hosting. It does not require Laravel, Composer, Node, Redis, SSH, or a build step.

## Install
1. Create a MySQL/MariaDB database and database user in cPanel; grant all privileges.
2. Import `database/complete-schema.sql` through phpMyAdmin.
3. Copy `.env.example.php` to `.env` and set DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD.
4. Upload repository contents to the domain document root. Protect .env, SQL and app-php using the supplied .htaccess.
5. Set PHP 8.3 and enable PDO MySQL.
6. Open the domain and test public landing page, registration and login.

## Implemented so far
- Public landing page retained from existing HTML.
- Sticky/fixed public navigation with mobile overflow handling.
- Core PHP router, PDO connection, CSRF, secure sessions and escaped output.
- Registration, login and logout.
- User dashboard with live wallet, investment, ROI, referral and transaction totals.
- Plan listing from active database plans.
- Read-only investment, wallet, deposit, withdrawal and referral histories.
- KYC status page (document upload intentionally disabled).
- User support ticket creation and listing.
- Read-only admin dashboard and registration overview.
- No payment, wallet credit, investment creation, withdrawal approval or ROI payout actions enabled.

## Still to port and test
OTP delivery/verification, password reset, 2FA, KYC document upload/review, profile management, investment creation and invoice, deposit initiation and Razorpay callback/webhook verification, withdrawal requests/approvals, wallet transfers, referral commissions, ROI schedules, notification system, video gallery/admin, blogs/projects CRUD, settings, SMS/email/Telegram, reports and full audit trail.

## Security and launch
Do not enable live deposits or withdrawals until payment signature verification, idempotency, wallet ledger transaction locking, admin authorization, CSRF coverage, file-upload isolation and end-to-end tests are complete. Investment/return claims and any public solicitation of funds require qualified Indian legal/regulatory review before launch.
