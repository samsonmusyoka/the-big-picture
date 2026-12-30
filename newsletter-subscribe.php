<?php
/**
 * Newsletter subscription endpoint (POST only, CSRF protected, honeypot guarded).
 * Responds with JSON when called via fetch (Accept: application/json), otherwise
 * flashes a message and redirects back to the referring page.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('/support#newsletter');
}

$wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
$ok = false;
$message = '';

if (!verify_csrf()) {
    $message = 'Your session expired. Please refresh the page and try again.';
} elseif (post_string('website', 100) !== '') {
    // Honeypot: silently accept without writing anything when a bot fills the hidden field.
    $ok = true;
    $message = 'You are on the list. Welcome to The Sunday Atlas.';
} else {
    $email = strtolower(post_string('email', 190));
    $source = preg_replace('/[^a-z0-9_-]/', '', strtolower(post_string('source', 60))) ?: 'website';
    $source = substr($source, 0, 80);

    if (!valid_email($email)) {
        $message = 'Please enter a valid email address, for example name@example.com.';
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO newsletter_subscribers (email, source, status, ip_hash)
                 VALUES (:email, :source, "subscribed", :ip)
                 ON DUPLICATE KEY UPDATE status = "subscribed", source = VALUES(source), ip_hash = VALUES(ip_hash), updated_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute([
                ':email' => $email,
                ':source' => $source,
                ':ip' => client_ip_hash(),
            ]);
            $ok = true;
            $message = 'You are on the list. Welcome to The Sunday Atlas — look out for the next edition.';
        } catch (Throwable $e) {
            error_log('[TBP] Newsletter signup failed: ' . $e->getMessage());
            $message = 'We could not save your subscription just now. Please try again in a moment.';
        }
    }
}

if ($wantsJson) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

flash($ok ? 'success' : 'error', $message);
redirect(local_referer('/support#newsletter'));
