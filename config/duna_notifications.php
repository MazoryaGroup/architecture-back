<?php


return [

    'dashboard_url' => env('DUNA_DASHBOARD_URL'),

    'email' => [
        'mode' => env('DUNA_EMAIL_MODE', 'simulated'),
        'mailer' => env('DUNA_EMAIL_MAILER', 'smtp'),
    ],

    'sms' => [
        'mode' => env('DUNA_SMS_MODE', 'simulated'),
        'api_key' => env('DUNA_SMSIR_API_KEY'),
    ],

    'worker_enabled' => env(
        'DUNA_NOTIFICATION_WORKER_ENABLED',
        false
    ),
    'subscription_reminder_days' => (int) env(
        'DUNA_SUBSCRIPTION_REMINDER_DAYS',
        3
    ),
];
