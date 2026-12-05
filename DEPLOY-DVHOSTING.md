# Deploy Vanguard Core PHP on DVHosting cPanel

This branch is a **plain PHP 8.3 + MariaDB 10.11 application**. It does not use Laravel, Composer, Redis, Node, SSH, Artisan, or a queue worker. The public entry point is the repository-root `index.php`.

## 1. Prepare the hosting account

1. In cPanel, select PHP 8.3.
2. Enable PDO, PDO_MySQL, Fileinfo, OpenSSL, Mbstring and JSON extensions.
3. Create a MariaDB database and database user in **MySQL Databases**.
4. Grant that user **ALL PRIVILEGES** on the new database.
5. Note the exact database name, username, host and password shown by cPanel.

## 2. Upload the PHP branch

Upload the contents of the `php` branch into the domain's document root (usually `public_html`) using File Manager or FileZilla. Keep the directory structure intact. The root `index.php`, `.htaccess`, `index.html`, `app-php/` and `database/` must remain in their expected relative locations.

Do not upload your private `.env` file to GitHub. The repository's `.htaccess` denies web access to environment files, source directories, SQL files and documentation. Confirm that Apache/LiteSpeed honors `.htaccess`.

## 3. Configure the database

1. Copy `.env.example` to a new file named `.env` in the application root.
2. Fill in DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD using the cPanel values.
3. Keep APP_DEBUG=false.
4. In phpMyAdmin, select the new database and import **database/complete-schema.sql**.
5. Wait for phpMyAdmin to report that the import completed without errors.

Import the merged schema once into a new, empty database. Do not import both `complete-schema.sql` and older overlapping schema files into the same database.

## 4. First access and checks

Open your HTTPS domain. Check:
- Public homepage loads.
- `/plans` can read active plans from MariaDB.
- Registration creates a user and the five wallet rows.
- Login and logout work.
- A normal user cannot open `/admin`.
- An admin account with an assigned `admin` or `super-admin` role can open `/admin`.

Do not use credentials copied from old deployment notes. Use a unique admin password and change any pre-existing/default credentials before testing.

## 5. File permissions and private uploads

The web server must be able to read PHP files and write only to directories explicitly used for uploads/logs. Do not make the whole project writable. KYC uploads must be stored outside the public document root or in a directory with script execution and direct HTTP access denied.

## Current migration status

This branch is still being ported. The current working features are listed in `README-PHP.md`. Do not launch with real investors, accept money, calculate or promise returns, or process withdrawals until all required workflows, payment verification, authorization, ledger integrity, backups and security tests are implemented and independently reviewed.

## Troubleshooting

- **500 error:** check cPanel → Metrics → Errors and the PHP error log. Keep APP_DEBUG=false on a public site.
- **Database connection error:** verify the exact cPanel-prefixed database and username, password, host, and PDO_MySQL availability.
- **404 on routes:** confirm `.htaccess` is uploaded and Apache/LiteSpeed rewrite support is enabled.
- **CSS missing:** confirm `app-php/ui.css` exists and is readable.
- **Access denied on SQL or environment files:** expected; import SQL through phpMyAdmin, never through a browser URL.
