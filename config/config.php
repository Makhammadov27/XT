<?php

return [
    'app' => [
        'name' => 'Takror',
        'debug' => (getenv('APP_DEBUG') ?: '0') === '1',
        'timezone' => 'Asia/Tashkent',
        'base' => getenv('APP_BASE') ?: null,
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'takror',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
    ],
    'mail' => [
        'host' => getenv('MAIL_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('MAIL_PORT') ?: 1025),
        'encryption' => getenv('MAIL_ENCRYPTION') ?: '',
        'user' => getenv('MAIL_USER') ?: '',
        'pass' => getenv('MAIL_PASS') ?: '',
        'from' => getenv('MAIL_FROM') ?: 'noreply@takror.local',
        'from_name' => 'Takror',
        'to' => getenv('MAIL_TO') ?: 'admin@takror.local',
    ],
    'limits' => [
        'login_attempts' => 5,
        'login_window' => 900,
        'contact_messages' => 3,
        'contact_window' => 600,
    ],
];
