<?php
declare(strict_types=1);

/*
 * VANGUARD GROUP — APPLICATION CONFIGURATION
 *
 * LOCAL (XAMPP/WAMP):  host=localhost, name=vanguard, username=root, password=''
 *
 * DVHOSTING / cPanel:
 *   1. cPanel → MySQL Databases → create DB and user (name format: CPANELUSER_vanguard)
 *   2. Import database/vanguard-cpanel.sql via phpMyAdmin
 *   3. Change the values below on the SERVER copy of this file
 *   4. Set debug => false and base_url => your real domain
 *
 * NEVER commit production credentials to git.
 */
return [
    'app' => [
        'debug'    => false,          // ← set false on production
        'base_url' => 'https://vanguardgroup.site/',  // ← set your domain on production
        'timezone' => 'Asia/Kolkata',
    ],
    'database' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'vang228684_vanguard_db',    // ← cPanel: CPANELUSER_vanguard
        'username' => 'vang228684_vanguard_db',        // ← cPanel: CPANELUSER_vanguard
        'password' => 'vang228684_vanguard_db',            // ← cPanel: your DB password
        'charset'  => 'utf8mb4',
    ],
];
