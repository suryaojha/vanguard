<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app'),
            'throw'  => false,
        ],

        // Public disk — served via storage symlink
        // Run: php artisan storage:link
        // Files go to: storage/app/public/
        // Web URL:     https://yourdomain.com/storage/
        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw'      => false,
        ],

        // KYC documents (private — not web-accessible directly)
        'kyc' => [
            'driver'     => 'local',
            'root'       => storage_path('app/kyc'),
            'visibility' => 'private',
            'throw'      => false,
        ],

    ],

    // ============================================================
    // FOLDER STRUCTURE INSIDE storage/app/public/
    // ============================================================
    // projects/        ← project images uploaded by admin
    // plans/           ← investment plan images uploaded by admin
    // blogs/           ← blog post featured images
    // profiles/        ← user profile photos
    // banners/         ← homepage banner images
    //
    // INSIDE storage/app/kyc/  (PRIVATE)
    // pan/             ← PAN card scans
    // aadhaar/         ← Aadhaar card scans
    // bank/            ← bank passbook / cancelled cheque
    // selfie/          ← user selfie with doc
    // ============================================================

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
