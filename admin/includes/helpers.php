<?php
/**
 * Admin-only helpers.
 */
declare(strict_types=1);

function admin_url(string $path = ''): string
{
    return url('/admin/' . ltrim($path, '/'));
}

/** Generate a unique slug for a whitelisted table. */
function unique_slug(PDO $pdo, string $table, string $slug, int $excludeId = 0): string
{
    $allowed = ['episodes', 'articles', 'categories', 'article_categories', 'products'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Slug table not allowed.');
    }
    $base = slugify($slug);
    $candidate = $base;
    $n = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE slug = :slug" . ($excludeId > 0 ? ' AND id <> :id' : '');
        $stmt = $pdo->prepare($sql);
        $params = [':slug' => $candidate];
        if ($excludeId > 0) {
            $params[':id'] = $excludeId;
        }
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = substr($base, 0, 180) . '-' . $n;
        $n++;
    }
}

/** Parse "MM:SS" or "HH:MM:SS" into seconds; returns null when invalid. */
function parse_duration_input(string $value): ?int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    if (preg_match('/^(\d{1,3}):([0-5]\d)$/', $value, $m)) {
        return ((int) $m[1]) * 60 + (int) $m[2];
    }
    if (preg_match('/^(\d{1,2}):([0-5]\d):([0-5]\d)$/', $value, $m)) {
        return ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (int) $m[3];
    }
    return null;
}

/** Return a simple inline SVG for admin navigation. */
function admin_icon(string $name): string
{
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'film' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 5v14M17 5v14M3 9h4M3 15h4M17 9h4M17 15h4"/><path d="m10.5 9.5 4.5 2.5-4.5 2.5Z"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5Z"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
        'bag' => '<path d="M5 8h14l-1.2 11H6.2Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2Z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c.4-3.5 2.7-5.5 6-5.5s5.6 2 6 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.6c2.7.2 4.5 1.9 5 4.8"/>',
        'share' => '<circle cx="6" cy="12" r="2.5"/><circle cx="17" cy="5.5" r="2.5"/><circle cx="17" cy="18.5" r="2.5"/><path d="m8.2 10.9 6.6-4.2M8.2 13.1l6.6 4.2"/>',
        'megaphone' => '<path d="M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1Z"/><path d="M16 9a4 4 0 0 1 0 6M19 6.5a8 8 0 0 1 0 11"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.2a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.2a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.2a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1h.2a2 2 0 1 1 0 4h-.2a1.7 1.7 0 0 0-1.5 1Z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.2 3.5-6.5 8-6.5s7.4 2.3 8 6.5"/>',
        'logout' => '<path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    ];
    $body = $icons[$name] ?? $icons['dashboard'];
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function admin_status_badge(string $status): string
{
    $map = [
        'published' => 'success', 'active' => 'success', 'paid' => 'success', 'completed' => 'success', 'shipped' => 'success', 'replied' => 'success',
        'draft' => 'muted', 'archived' => 'muted', 'unsubscribed' => 'muted', 'cancelled' => 'danger',
        'pending' => 'warning', 'processing' => 'info', 'new' => 'gold', 'read' => 'muted', 'demo_recorded' => 'gold', 'demo_unpaid' => 'warning', 'refunded' => 'muted',
    ];
    $tone = $map[$status] ?? 'muted';
    return '<span class="badge badge-' . e($tone) . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function admin_topic_label(string $topic): string
{
    return match ($topic) {
        'general' => 'General / feedback',
        'business' => 'Business & partnerships',
        'corrections' => 'Corrections',
        'sponsorship' => 'Sponsorship',
        'press' => 'Press & interviews',
        default => ucfirst($topic),
    };
}

/** Validate a posted password's strength (returns error message or empty string). */
function password_strength_error(string $password): string
{
    if (strlen($password) < 12) {
        return 'Password must be at least 12 characters long.';
    }
    $classes = 0;
    $classes += preg_match('/[a-z]/', $password) ? 1 : 0;
    $classes += preg_match('/[A-Z]/', $password) ? 1 : 0;
    $classes += preg_match('/\d/', $password) ? 1 : 0;
    $classes += preg_match('/[^A-Za-z0-9]/', $password) ? 1 : 0;
    if ($classes < 3) {
        return 'Password must include at least three of: lowercase, uppercase, numbers and symbols.';
    }
    return '';
}

/** Fetch a single row by id from a whitelisted table. */
function admin_find(PDO $pdo, string $table, int $id): ?array
{
    $allowed = ['episodes', 'articles', 'categories', 'article_categories', 'products', 'orders', 'contact_messages', 'social_links', 'announcements'];
    if (!in_array($table, $allowed, true)) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* -------------------------------------------------------------------------
 * Announcements
 * ---------------------------------------------------------------------- */

/** Lifecycle badge for an announcement: live | scheduled | expired | draft. */
function announcement_state_badge(string $state): string
{
    $map = [
        'live' => ['success', 'Live now'],
        'scheduled' => ['info', 'Scheduled'],
        'expired' => ['muted', 'Expired'],
        'draft' => ['muted', 'Draft'],
    ];
    $entry = $map[$state] ?? ['muted', ucfirst($state)];
    return '<span class="badge badge-' . e($entry[0]) . '">' . e($entry[1]) . '</span>';
}

/** Parse a datetime-local value ("YYYY-MM-DDTHH:MM") to "YYYY-MM-DD HH:MM:SS". Empty → null, invalid → false. */
function parse_datetime_local(string $value): string|false|null
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
        $dt = DateTimeImmutable::createFromFormat($format, $value);
        if ($dt !== false && $dt->format($format) === $value) {
            return $dt->format('Y-m-d H:i:s');
        }
    }
    return false;
}

/** Format a stored DATETIME for a datetime-local input ("YYYY-MM-DDTHH:MM"). */
function datetime_local_value(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\TH:i');
    } catch (Throwable) {
        return '';
    }
}

/** Redirect back to an admin page after a mutation. */
function admin_redirect(string $path): never
{
    redirect('/admin/' . ltrim($path, '/'));
}

/** True when the current admin request expects a JSON response (XHR form uploads). */
function admin_wants_json(): bool
{
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
        return true;
    }
    return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

/** Send a JSON response and stop. */
function admin_json(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
