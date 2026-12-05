# Vanguard — Core PHP edition

This is a partial Core PHP migration, not a completed production application. It targets PHP 8.x with PDO MySQL and MariaDB on ordinary Apache/LiteSpeed shared hosting. It does not need Laravel, Composer, Node.js, Redis or SSH for the currently ported pages.

## Setup
1. Create a MariaDB/MySQL database and database user in your hosting panel.
2. Import `database/complete-schema.sql` once into the empty database using phpMyAdmin.
3. Edit the root `config.php` and enter the database host, database name, username and password.
4. Upload the branch contents to your hosting document root, keeping folder structure intact.
5. Select a supported PHP 8.x version and enable PDO MySQL, Fileinfo, OpenSSL, Mbstring and JSON.
6. Enable HTTPS and test the site.

## Present implementation
- Static public landing page and Core PHP route front controller.
- Shared PDO connection, session handling, CSRF helpers and escaped output.
- Basic registration, login and logout.
- User dashboard, plan listing, profile updates, notification list and video gallery.
- Read-only wallet/investment/deposit/withdrawal/referral histories.
- Support ticket creation.
- Limited admin dashboard, user list, KYC review UI, plan create/toggle and ticket status updates.

## Not implemented or not proven end-to-end
OTP delivery and verification, password reset, 2FA, KYC file uploads, complete user/admin CRUD, payment initiation and verified webhook handling, deposit approval and wallet credit, investment creation, wallet transfers, withdrawal requests and payouts, ROI scheduler, referral commission engine, invoice/PDF generation, full email/SMS/Telegram integration, complete content management, exports, complete audit trail, and full authorization coverage.

Do not accept deposits, process withdrawals, or invite real investors using this branch. Financial flows and investment-related claims need legal/regulatory review and independent security testing before any live use.

## Database
The SQL schema is provided for import, but a clean MariaDB import and every query used by the Core PHP code still need compatibility testing. A successful import alone does not prove the application is operational.
