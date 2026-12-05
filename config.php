<?php
declare(strict_types=1);

/*
 * Vanguard database configuration.
 * Edit these values after creating your database in the hosting control panel.
 * Never commit real passwords or payment/API secrets to GitHub.
 */
return [
    'app' => [
        'debug' => false,
        'base_url' => 'https://your-domain.example',
        'timezone' => 'Asia/Kolkata',
    ],
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpanel_database_name',
        'username' => 'cpanel_database_user',
        'password' => 'CHANGE_THIS_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
];
