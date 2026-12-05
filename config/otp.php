<?php

return [
    'expiry_minutes' => env('OTP_EXPIRY_MINUTES', 10),
    'length'         => env('OTP_LENGTH', 6),
    'max_attempts'   => env('OTP_MAX_ATTEMPTS', 3),

    'sms' => [
        'provider'   => env('SMS_PROVIDER', 'dvhosting'),
        'dvhosting'  => [
            'api_url'   => env('DVHOSTING_API_URL', 'https://dvhosting.in/api/sms/send'),
            'username'  => env('DVHOSTING_USERNAME'),
            'password'  => env('DVHOSTING_PASSWORD'),
            'sender_id' => env('DVHOSTING_SENDER_ID', 'VANGRD'),
            'sms_type'  => env('DVHOSTING_SMS_TYPE', 'text'),
            'route'     => env('DVHOSTING_ROUTE', 'TA'),
        ],
    ],

    'channels' => [
        'signup'          => ['sms', 'email'],
        'login'           => ['sms'],
        'forgot_password' => ['sms', 'email'],
        'withdrawal'      => ['sms'],
        'kyc'             => ['email'],
    ],

    'messages' => [
        'signup'          => 'Your Vanguard Group registration OTP is {otp}. Valid for {expiry} minutes. Do not share with anyone.',
        'login'           => 'Your Vanguard Group login OTP is {otp}. Valid for {expiry} minutes.',
        'forgot_password' => 'Your Vanguard Group password reset OTP is {otp}. Valid for {expiry} minutes.',
        'withdrawal'      => 'Your Vanguard Group withdrawal OTP is {otp}. Valid for {expiry} minutes. If not requested, contact support.',
        'kyc'             => 'Your Vanguard Group KYC verification OTP is {otp}. Valid for {expiry} minutes.',
    ],
];
