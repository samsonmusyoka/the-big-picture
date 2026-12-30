<?php
/**
 * PDO connection factory (MySQL / MariaDB).
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = config('db');
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        (int) $cfg['port'],
        $cfg['name'],
        $cfg['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[TBP] Database connection failed: ' . $e->getMessage());
        db_failure_page($e);
    }

    return $pdo;
}

function db_failure_page(Throwable $e): never
{
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 300');
    $debug = (bool) config('app.debug', false);
    $detail = $debug ? '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>' : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Service temporarily unavailable | The Big Picture</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#091219;color:#F5F7F6;font-family:Inter,system-ui,sans-serif;padding:2rem}main{max-width:580px}h1{font-size:2rem;line-height:1.1;margin:0 0 1rem}p{color:#9DB1B6;line-height:1.7}code{color:#EEB945}pre{white-space:pre-wrap;background:#0e1a23;padding:1rem;border-radius:8px;color:#9DB1B6;font-size:.8rem}</style></head><body><main><p style="color:#EEB945;letter-spacing:.18em;text-transform:uppercase;font-size:.75rem">The Big Picture</p><h1>The atlas is being redrawn.</h1><p>We cannot reach the content database right now. Please try again in a few minutes.</p>' . ($debug ? $detail : '') . '</main></body></html>';
    exit;
}
