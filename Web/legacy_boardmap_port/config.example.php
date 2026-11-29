<?php
declare(strict_types=1);

// Copy to config.php (ignored by Git) and set local MySQL/SMTP credentials.
return [
    'dsn' => 'mysql:host=127.0.0.1;dbname=boardmap_security;charset=utf8mb4',
    'db_user' => 'boardmap_app',
    'db_password' => 'replace-this',
    'jwt_secret' => 'replace-with-a-random-secret-at-least-32-bytes',
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => '',
    'smtp_password' => '',
    'smtp_from' => '',
    'base_url' => 'http://localhost/BoardMap-Security/Web/public',
    'upload_path' => __DIR__ . '/private_uploads',
    'captcha_secret' => 'replace-with-an-independent-random-secret',
];
