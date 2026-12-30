<?php
/**
 * CSRF protection: one random token per session, verified with hash_equals().
 */
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['tbp_csrf_token']) || !is_string($_SESSION['tbp_csrf_token'])) {
        $_SESSION['tbp_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['tbp_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_rotate(): void
{
    $_SESSION['tbp_csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf(?string $token = null): bool
{
    $expected = $_SESSION['tbp_csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }
    $provided = $token ?? ($_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($provided) || $provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

/** Abort the request with a 419 page when a state-changing POST lacks a valid token. */
function require_csrf(): void
{
    if (verify_csrf()) {
        return;
    }
    http_response_code(419);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Session expired | The Big Picture</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#091219;color:#F5F7F6;font-family:system-ui,sans-serif;padding:2rem}main{max-width:520px;text-align:center}h1{font-family:Georgia,serif;font-size:2.2rem;margin:.5rem 0 1rem}p{color:#9DB1B6;line-height:1.7}a{display:inline-block;margin-top:1rem;background:#EEB945;color:#091219;padding:.8rem 1.4rem;border-radius:999px;font-weight:700;text-decoration:none}</style></head><body><main><p style="color:#EEB945;letter-spacing:.18em;text-transform:uppercase;font-size:.75rem">The Big Picture</p><h1>Your session expired.</h1><p>For your security, this form was not submitted. Go back, refresh the page and try again.</p><a href="javascript:history.back()">Go back</a></main></body></html>';
    exit;
}
