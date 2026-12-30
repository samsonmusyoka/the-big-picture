<?php
/**
 * The Big Picture — example configuration (array style).
 *
 * OPTION A (recommended): keep the shipped config.php, copy .env.example to
 * .env, and fill in real values there.
 *
 * OPTION B (shared hosting without environment variables): copy this file over
 * config.php and replace every value below with your own. Never commit the
 * resulting config.php if it contains real passwords or keys.
 */
declare(strict_types=1);

return [
    'app' => [
        'name' => 'The Big Picture',
        'env' => 'production',                 // production | staging | development
        'debug' => false,                      // never true in production
        'url' => 'https://thebigpicture.example', // no trailing slash; include subfolder if any
        'timezone' => 'Africa/Nairobi',
        'key' => 'replace-with-a-64-character-random-string',
        'force_https' => true,
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'the_big_picture',
        'user' => 'tbp_user',
        'pass' => 'replace-with-a-strong-database-password',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from_email' => 'hello@thebigpicture.example',
        'from_name' => 'The Big Picture',
        'reply_to' => 'hello@thebigpicture.example',
    ],
    'security' => [
        'session_name' => 'tbp_session',
        'login_max_attempts' => 5,
        'login_lockout_minutes' => 15,
        'admin_idle_minutes' => 120,
        'trusted_proxies' => [],               // e.g. ['127.0.0.1'] behind a local reverse proxy
    ],
    'uploads' => [
        'dir' => __DIR__ . '/assets/uploads',
        'url' => 'assets/uploads',
        'max_bytes' => 3 * 1024 * 1024,
        'allowed_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
        'video_max_bytes' => 1024 * 1024 * 1024,   // episode video uploads (also limited by php.ini)
        'video_allowed_mimes' => [
            'video/mp4' => 'mp4',
            'video/x-m4v' => 'm4v',
            'video/webm' => 'webm',
            'video/ogg' => 'ogv',
            'video/quicktime' => 'mov',
        ],
    ],
];
