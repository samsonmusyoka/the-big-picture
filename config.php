<?php
/**
 * The Big Picture — application configuration.
 *
 * Values are read from real environment variables or a local .env file.
 * Copy .env.example to .env and edit it for your server. Never commit .env.
 *
 * Prefer this file as-is (environment driven). See config.example.php for a
 * documented, hard-coded array alternative for shared hosting.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/env.php';
$GLOBALS['tbp_env_file'] = load_env_file(__DIR__ . '/.env');

return [
    'app' => [
        'name' => 'The Big Picture',
        'env' => (string) env('APP_ENV', 'production'),
        'debug' => env_bool('APP_DEBUG', false),
        'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
        'timezone' => (string) env('APP_TIMEZONE', 'Africa/Nairobi'),
        'key' => (string) env('APP_KEY', 'change-this-to-a-long-random-string'),
        'force_https' => env_bool('APP_FORCE_HTTPS', false),
    ],
    'db' => [
        'host' => (string) env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', 3306),
        'name' => (string) env('DB_NAME', 'the_big_picture'),
        'user' => (string) env('DB_USER', 'root'),
        'pass' => (string) env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from_email' => (string) env('MAIL_FROM_EMAIL', 'hello@thebigpicture.example'),
        'from_name' => (string) env('MAIL_FROM_NAME', 'The Big Picture'),
        'reply_to' => (string) env('MAIL_REPLY_TO', 'hello@thebigpicture.example'),
    ],
    'security' => [
        'session_name' => (string) env('SESSION_NAME', 'tbp_session'),
        'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        'login_lockout_minutes' => (int) env('LOGIN_LOCKOUT_MINUTES', 15),
        'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 120),
        'trusted_proxies' => array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))),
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
        'video_max_bytes' => (int) env('UPLOAD_VIDEO_MAX_MB', 1024) * 1024 * 1024,
        'video_allowed_mimes' => [
            'video/mp4' => 'mp4',
            'video/x-m4v' => 'm4v',
            'video/webm' => 'webm',
            'video/ogg' => 'ogv',
            'video/quicktime' => 'mov',
        ],
    ],
];
