<?php
declare(strict_types=1);

/*
 * LOCAL XAMPP DEFAULTS.
 * Database: vanguard | Host: localhost | User: root | Password: (blank)
 * Before uploading to DVHosting, replace these values with your cPanel
 * database credentials. Never commit production credentials or API secrets.
 */
return [
    'app' => [
        'debug' => true,
        'base_url' => 'http://localhost/vanguard',
        'timezone' => 'Asia/Kolkata',
    ],
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'vanguard',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];
