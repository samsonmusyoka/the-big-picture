<?php
/**
 * The Big Picture — application bootstrap.
 * Load this at the top of every public and admin entry point.
 */
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

$GLOBALS['tbp_config'] = require ROOT_PATH . '/config.php';

require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/db.php';
require_once ROOT_PATH . '/includes/csrf.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/upload.php';
require_once ROOT_PATH . '/includes/content.php';
require_once ROOT_PATH . '/includes/partials.php';

$appConfig = config('app');

date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));

if (!empty($appConfig['debug'])) {
    @ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    @ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
@ini_set('log_errors', '1');
if (is_dir(ROOT_PATH . '/storage/logs') && is_writable(ROOT_PATH . '/storage/logs')) {
    @ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[TBP] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $debug = (bool) config('app.debug', false);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Something went wrong | The Big Picture</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#091219;color:#F5F7F6;font-family:system-ui,sans-serif;padding:2rem}main{max-width:600px}h1{font-family:Georgia,serif;font-size:2.2rem;line-height:1.15}p{color:#9DB1B6;line-height:1.7}a{color:#EEB945}pre{white-space:pre-wrap;background:#0e1a23;padding:1rem;border-radius:8px;color:#9DB1B6;font-size:.8rem}</style></head><body><main><p style="color:#EEB945;letter-spacing:.18em;text-transform:uppercase;font-size:.75rem">The Big Picture</p><h1>Something went wrong on our side.</h1><p>Our team has been notified. Please return to the <a href="' . e(url('/')) . '">home page</a> and try again.</p>' . ($debug ? '<pre>' . e($e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>' : '') . '</main></body></html>';
});

/* Force HTTPS when configured (skip CLI and localhost development). */
if (!empty($appConfig['force_https']) && !is_https() && PHP_SAPI !== 'cli') {
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '' && !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $host)) {
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?? $host;
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: https://' . $host . $uri, true, 301);
        exit;
    }
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $secureCookie = is_https();
    session_name((string) config('security.session_name', 'tbp_session'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.cookie_httponly', '1');
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    if (empty($GLOBALS['tbp_csp_nonce'])) {
        $GLOBALS['tbp_csp_nonce'] = base64_encode(random_bytes(16));
    }
    $nonce = (string) $GLOBALS['tbp_csp_nonce'];
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    $csp = "default-src 'self'; "
        . "base-uri 'self'; "
        . "object-src 'none'; "
        . "frame-ancestors 'self'; "
        . "form-action 'self'; "
        . "script-src 'self' 'nonce-" . $nonce . "'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data: https:; "
        . "media-src 'self' https:; "
        . "frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com; "
        . "connect-src 'self';";
    if (is_https()) {
        $csp .= " upgrade-insecure-requests;";
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header('Content-Security-Policy: ' . $csp);
}

/** CSP nonce for JSON-LD data blocks. */
function csp_nonce(): string
{
    if (empty($GLOBALS['tbp_csp_nonce'])) {
        $GLOBALS['tbp_csp_nonce'] = base64_encode(random_bytes(16));
    }
    return (string) $GLOBALS['tbp_csp_nonce'];
}
