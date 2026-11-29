<?php
// BoardMap Security - SAMPLE configuration (fake values; this file IS committed).
// Copy it to config.php (which is in .gitignore) and put the real values there.
// config.php sits outside the web root (Web/public), so it can never be downloaded.
return [
    'app_env' => 'production',              // 'production' never shows error details to users
    'base_url' => 'http://127.0.0.1:8081',  // used for links inside emails
    'copyright_owner' => 'Your Full Name',  // footer: (c) 2026 <name>. All rights reserved.

    'db_dsn' => 'mysql:host=127.0.0.1;port=3307;dbname=boardmap_security_v2;charset=utf8mb4',
    'db_user' => 'boardmap_app',
    'db_password' => 'replace-with-the-app-database-password',

    // php -r "echo bin2hex(random_bytes(32));"
    'app_secret' => 'replace-with-64-random-hex-characters',
    // php -r "echo base64_encode(random_bytes(32));"   (AES-256 needs exactly 32 bytes)
    'encryption_key' => 'replace-with-base64-of-32-random-bytes',

    // 'smtp' sends real email through PHPMailer. 'file' writes messages to
    // storage/mail_outbox/ (a local test inbox, like Mailpit) - tests only.
    'mail_transport' => 'smtp',
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => 'your.account@gmail.com',
    'smtp_password' => 'your-16-character-gmail-app-password',
    'smtp_from' => 'your.account@gmail.com',
    'smtp_from_name' => 'BoardMap Security',
    'smtp_ca_file' => '',                    // optional CA bundle path; TLS is always verified

    // IP addresses of reverse proxies you control. Empty = trust only REMOTE_ADDR.
    'trusted_proxies' => [],
];
