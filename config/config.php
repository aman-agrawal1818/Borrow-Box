<?php
return [
    'app_name' => 'BORROWBOX',
    'base_url' => '/BORROWBOX_V2/public',
    'environment' => 'production',
    'debug' => false,

    'db' => [
    'host' => 'sql300.infinityfree.com',
    'name' => 'if0_43360650_borrowbox_v2',
    'user' => 'if0_43360650',
    'pass' => '8817646480Aman',
    'charset' => 'utf8mb4',
],

    'mail' => [
        'from' => 'no-reply@example.com',
        'smtp_host' => '',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_port' => 587,
    ],

    'google' => [
        'client_id' => '',
        'client_secret' => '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',
        'redirect_uri' => 'https://borrowbox.infinityfree.me/BORROWBOX_V2/public/google-callback.php',
    ],

    'app_secret' => 'REPLACE_WITH_A_LONG_RANDOM_SECRET'
];
