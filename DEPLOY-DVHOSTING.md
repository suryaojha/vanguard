# Deploy Vanguard Core PHP on DV Hosting

## Compatibility
The Core PHP code is designed for PHP 8.x + PDO MySQL and MariaDB. DV Hosting currently advertises PHP 5.x/7.x/8.x, MariaDB 10.11 and phpMyAdmin 5.2 on its single-domain cPanel page. Confirm the exact PHP version, database host and account limits in your own hosting panel before upload. See https://dvhosting.in/single-domain-cpanel-hosting.php.

## Install
1. Create a MariaDB database and database user in cPanel and grant the user all privileges on that database.
2. Import `database/complete-schema.sql` into a new, empty database through phpMyAdmin.
3. Edit `config.php` in the project root. Enter the exact database host, port, database name, username and password supplied by cPanel.
4. Upload the contents of the `php` branch to the domain document root (usually `public_html`), preserving folders.
5. Select PHP 8.x and enable PDO MySQL, Fileinfo, OpenSSL, Mbstring and JSON.
6. Enable HTTPS. Confirm that Apache/LiteSpeed honors the supplied `.htaccess`.

## Important
This branch is still an incomplete migration. Public pages and selected login/dashboard/admin functions exist, but core financial workflows are not implemented end-to-end. Do not use it for real deposits, withdrawals, investments or investor onboarding until the missing functions and tests are completed. Do not upload real secrets to GitHub. If a real password or API key was ever committed, rotate it; deleting a file from the latest branch does not erase it from Git history.
