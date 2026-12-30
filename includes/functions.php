<?php
/**
 * Shared helpers: configuration, escaping, URLs, formatting, validation.
 */
declare(strict_types=1);

function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['tbp_config'] ?? [];
    if ($key === null) {
        return $config;
    }
    foreach (explode('.', $key) as $segment) {
        if (!is_array($config) || !array_key_exists($segment, $config)) {
            return $default;
        }
        $config = $config[$segment];
    }
    return $config;
}

/** Escape for HTML text and attribute contexts. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute URL from an application-relative path. */
function url(string $path = ''): string
{
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'mailto:') || str_starts_with($path, 'tel:')) {
        return $path;
    }
    $base = rtrim((string) config('app.url', ''), '/');
    if ($path === '') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

/** Application-relative path (useful for canonical links and comparisons). */
function path_url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

/** Static asset URL with cache-busting based on file modification time. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $full = ROOT_PATH . '/' . $path;
    $version = is_file($full) ? (string) filemtime($full) : null;
    $url = url($path);
    return $version ? $url . '?v=' . $version : $url;
}

/** Resolve a database-stored image path or absolute URL. */
function image_url(?string $path, string $fallback = 'assets/img/site/og-default.png'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        $path = $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return asset($path);
}

/** Return the same-site referrer when available, otherwise a safe fallback URL. */
function local_referer(string $fallback = '/'): string
{
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($referer === '') {
        return preg_match('#^https?://#i', $fallback) ? $fallback : url($fallback);
    }
    $appHost = strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));
    $refHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
    if ($appHost !== '' && $refHost === $appHost && preg_match('#^https?://#i', $referer)) {
        return $referer;
    }
    return preg_match('#^https?://#i', $fallback) ? $fallback : url($fallback);
}

function redirect(string $path, int $code = 302): never
{
    if (preg_match('#^https?://#i', $path)) {
        $location = $path;
    } else {
        $location = url($path);
    }
    header('Location: ' . $location, true, $code);
    exit;
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $basePath = rtrim((string) parse_url((string) config('app.url', ''), PHP_URL_PATH), '/');
    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }
    $path = '/' . ltrim($path, '/');
    return $path === '' ? '/' : $path;
}

function is_active(string $prefix): bool
{
    $path = current_path();
    if ($prefix === '/') {
        return $path === '/';
    }
    return $path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/');
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $trusted = (array) config('security.trusted_proxies', []);
    if ($remote !== '' && in_array($remote, $trusted, true)) {
        $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        return $proto === 'https';
    }
    return false;
}

function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $trusted = (array) config('security.trusted_proxies', []);
    if ($remote !== '' && in_array($remote, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidate = trim($parts[0]);
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }
    return $remote !== '' ? $remote : '0.0.0.0';
}

/** Irreversible, keyed IP fingerprint used for throttling and abuse logs. */
function client_ip_hash(): string
{
    return hash_hmac('sha256', client_ip(), (string) config('app.key', 'tbp'));
}

function user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $defaults = [
        'site_name' => 'The Big Picture',
        'site_subtitle' => 'The Big Picture Explained',
        'site_tagline' => 'See the connections behind the headlines.',
        'site_description' => 'Explore geography, history, politics, science, and global events through cinematic documentaries, original maps, and clear explainers from The Big Picture.',
        'twitter_handle' => '@BigPictureExp',
        'newsletter_title' => 'The Sunday Atlas',
        'newsletter_blurb' => 'One original map, one clear explainer and the stories behind our next film. Every Sunday.',
        'shipping_flat' => '8.00',
        'free_shipping_threshold' => '75.00',
        'currency' => 'USD',
        'demo_mode' => '1',
        'default_og_image' => 'assets/img/site/og-default.png',
        'hero_eyebrow' => 'Documentary • Original maps • Clear explainers',
        'footer_note' => 'Geography • History • Science • People',
        'announcement' => '',
        'contact_email' => 'hello@thebigpicture.example',
        'business_email' => 'partnerships@thebigpicture.example',
        'corrections_email' => 'corrections@thebigpicture.example',
        'press_email' => 'press@thebigpicture.example',
        'support_email' => 'support@thebigpicture.example',
        'google_site_verification' => '',
        'default_meta_title' => 'The Big Picture | Geography, History & Global Stories Explained',
    ];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        $cache = $defaults;
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'] ?? '';
        }
    } catch (Throwable $e) {
        error_log('[TBP] Settings fallback: ' . $e->getMessage());
        $cache = $defaults;
    }
    return $cache;
}

function setting(string $key, mixed $default = null): mixed
{
    $all = settings_all();
    if (array_key_exists($key, $all) && $all[$key] !== null) {
        return $all[$key];
    }
    return $default;
}

function setting_is_true(string $key): bool
{
    return filter_var(setting($key, '0'), FILTER_VALIDATE_BOOLEAN);
}

/* -------------------------------------------------------------------------
 * Flash messages
 * ---------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['tbp_flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $items = $_SESSION['tbp_flash'] ?? [];
    unset($_SESSION['tbp_flash']);
    return is_array($items) ? $items : [];
}

/* -------------------------------------------------------------------------
 * Formatting
 * ---------------------------------------------------------------------- */

function format_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    try {
        return (new DateTimeImmutable($date))->format($format);
    } catch (Throwable) {
        return (string) $date;
    }
}

function format_duration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
}

function duration_label(int $seconds): string
{
    $minutes = max(1, (int) round($seconds / 60));
    if ($minutes >= 60) {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $m > 0 ? sprintf('%d hr %d min', $h, $m) : sprintf('%d hr', $h);
    }
    return sprintf('%d min', $minutes);
}

function currency_symbol(?string $currency = null): string
{
    $currency = $currency ?? (string) setting('currency', 'USD');
    return match (strtoupper($currency)) {
        'USD' => '$',
        'GBP' => '£',
        'EUR' => '€',
        'KES' => 'KSh ',
        'NGN' => '₦',
        'ZAR' => 'R',
        default => strtoupper($currency) . ' ',
    };
}

function money(float|string $amount): string
{
    return currency_symbol() . number_format((float) $amount, 2, '.', ',');
}

function shipping_cost(float $subtotal): float
{
    $threshold = (float) setting('free_shipping_threshold', '75.00');
    if ($threshold > 0 && $subtotal >= $threshold) {
        return 0.0;
    }
    return round((float) setting('shipping_flat', '8.00'), 2);
}

function price_plain(float|string $amount): string
{
    return number_format((float) $amount, 2, '.', '');
}

function json_ld_flags(): int
{
    return JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
}

function excerpt_text(string $text, int $limit = 150): string
{
    $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($clean) <= $limit) {
        return $clean;
    }
    $cut = mb_substr($clean, 0, $limit);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $limit * 0.6) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " ,.;:") . '…';
}

function slugify(string $text): string
{
    $text = trim($text);
    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 190) : 'item';
}

/* -------------------------------------------------------------------------
 * Input cleaning (output escaping happens at render time with e())
 * ---------------------------------------------------------------------- */

function post_string(string $key, int $maxLength = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return trim(mb_substr($value, 0, $maxLength));
}

function get_string(string $key, int $maxLength = 255): string
{
    $value = $_GET[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return trim(mb_substr($value, 0, $maxLength));
}

function post_int(string $key, int $default = 0, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
{
    $raw = $_POST[$key] ?? null;
    if (!is_scalar($raw) || !is_numeric($raw)) {
        return $default;
    }
    return max($min, min($max, (int) $raw));
}

function get_int(string $key, int $default = 0, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
{
    $raw = $_GET[$key] ?? null;
    if (!is_scalar($raw) || !is_numeric($raw)) {
        return $default;
    }
    return max($min, min($max, (int) $raw));
}

function valid_email(string $email): bool
{
    return $email !== '' && strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_slug(string $slug): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
}

function valid_date(string $date): bool
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function valid_url(string $url): bool
{
    if ($url === '') {
        return false;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

/** Accept http(s) URLs, site-relative paths and anchors; reject javascript: and data:. */
function valid_link(string $url): bool
{
    if ($url === '') {
        return false;
    }
    if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
        return !str_starts_with($url, '//');
    }
    return valid_url($url);
}

/* -------------------------------------------------------------------------
 * Content rendering (defence-in-depth allowlist sanitizer for admin HTML)
 * ---------------------------------------------------------------------- */

function sanitize_editor_html(string $html): string
{
    $allowed = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'blockquote' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['scope', 'colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'sup' => [], 'sub' => [], 'code' => [], 'pre' => [],
    ];

    if (trim($html) === '') {
        return '';
    }

    if (!class_exists('DOMDocument')) {
        $safe = strip_tags($html, '<' . implode('><', array_keys($allowed)) . '>');
        return preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $safe) ?? '';
    }

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<?xml encoding="UTF-8"><div id="tbp-root">' . $html . '</div>';
    $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $dom->getElementById('tbp-root');
    if (!$root) {
        return e(strip_tags($html));
    }

    $walk = function (DOMNode $node) use (&$walk, $allowed): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (!array_key_exists($tag, $allowed)) {
                // Keep text content, drop the element entirely.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $walk($child);
            $keep = $allowed[$tag];
            $attrs = [];
            foreach ($child->attributes as $attr) {
                $attrs[] = $attr->nodeName;
            }
            foreach ($attrs as $attrName) {
                $lower = strtolower($attrName);
                if (!in_array($lower, $keep, true)) {
                    $child->removeAttribute($attrName);
                }
            }
            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                $ok = $href !== '' && (
                    str_starts_with($href, '/') && !str_starts_with($href, '//')
                    || str_starts_with($href, '#')
                    || preg_match('#^https?://#i', $href)
                    || preg_match('#^mailto:#i', $href)
                );
                if (!$ok) {
                    $child->removeAttribute('href');
                }
                if (strtolower($child->getAttribute('target')) === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                } else {
                    $child->removeAttribute('target');
                    $child->removeAttribute('rel');
                }
            }
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return trim($out);
}

function render_content(string $html): void
{
    echo sanitize_editor_html($html);
}

/* -------------------------------------------------------------------------
 * Pagination
 * ---------------------------------------------------------------------- */

function paginate(int $total, int $perPage, int $currentPage): array
{
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $current = max(1, min($pages, $currentPage));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'pages' => $pages,
        'current' => $current,
        'offset' => ($current - 1) * $perPage,
    ];
}

/** Lightweight inline SVG icon set for social platforms and UI glyphs. */
function social_icon(string $name): string
{
    $icons = [
        'youtube' => '<path d="M21.6 7.2a2.8 2.8 0 0 0-2-2C17.9 4.8 12 4.8 12 4.8s-5.9 0-7.6.4a2.8 2.8 0 0 0-2 2A29 29 0 0 0 2 12a29 29 0 0 0 .4 4.8 2.8 2.8 0 0 0 2 2c1.7.4 7.6.4 7.6.4s5.9 0 7.6-.4a2.8 2.8 0 0 0 2-2A29 29 0 0 0 22 12a29 29 0 0 0-.4-4.8ZM10 15.2V8.8l5.2 3.2Z"/>',
        'tiktok' => '<path d="M16.6 3c.3 2.1 1.5 3.6 3.6 3.9v3c-1.4.1-2.7-.3-3.9-1v6.6a5.8 5.8 0 1 1-5-5.7v3.1a2.7 2.7 0 1 0 2 2.6V3Z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.1"/>',
        'x' => '<path d="M4 3h4.2l4.3 5.8L17.4 3H20l-6 7.3L20.5 21h-4.2l-4.7-6.4L6.1 21H3.5l6.4-7.9Z"/>',
        'facebook' => '<path d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.6-1.5h1.6V4.3c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1v2.1H7.7v3h2.6V21Z"/>',
        'threads' => '<path d="M17.8 11.2c-.2-3.4-2.4-5.5-5.7-5.5-2.6 0-4.7 1.3-5.6 3.5l2.3 1c.6-1.4 1.8-2.1 3.3-2.1 1.8 0 2.9 1 3.1 2.7-.9-.2-1.8-.3-2.7-.2-2.9.2-4.8 1.9-4.7 4.2.1 2.1 1.8 3.5 4.2 3.5 2.2 0 4-1 4.9-2.8.8.6 1.3 1.6 1.3 2.8 0 2.3-1.7 4.2-5.5 4.2-3 0-5.1-1.1-6.3-3.3L5.8 21c1.6 2.8 4.5 4.2 8.5 4.2 4.9 0 8.2-2.8 8.2-7.5 0-2.7-.9-4.8-2.4-6.2l-2.3-.3Zm-3.4 5.3c-1.1 0-1.9-.5-1.9-1.3 0-.9 1.1-1.5 2.7-1.5.8 0 1.6.1 2.3.3-.3 1.5-1.6 2.5-3.1 2.5Z"/>',
        'patreon' => '<rect x="3" y="3" width="3.2" height="18" rx="1"/><circle cx="14.4" cy="9.9" r="5.8"/>',
        'link' => '<path d="M10.6 13.4a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.4 1.4 1.7 1.7 1.4-1.4a1.6 1.6 0 0 1 2.3 2.3l-3 3a1.6 1.6 0 0 1-2.3 0Zm2.8-2.8a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1.4-1.4-1.7-1.7-1.4 1.4a1.6 1.6 0 0 1-2.3-2.3l3-3a1.6 1.6 0 0 1 2.3 0Z"/>',
    ];
    $body = $icons[$name] ?? $icons['link'];
    return '<svg class="icon icon-' . e($name) . '" viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/* -------------------------------------------------------------------------
 * Structured data helpers
 * ---------------------------------------------------------------------- */

function organization_schema(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => url('/#organization'),
        'name' => setting('site_name', 'The Big Picture'),
        'alternateName' => setting('site_subtitle', 'The Big Picture Explained'),
        'url' => url('/'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => url('assets/img/site/logo-mark.svg'),
            'width' => 512,
            'height' => 512,
        ],
        'slogan' => setting('site_tagline'),
        'description' => setting('site_description'),
        'foundingDate' => '2024',
        'sameAs' => array_column(social_links(), 'url'),
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'contactType' => 'editorial',
                'email' => setting('contact_email', 'hello@thebigpicture.example'),
                'availableLanguage' => ['English'],
            ],
        ],
    ];
}

function website_schema(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => url('/#website'),
        'url' => url('/'),
        'name' => setting('site_name', 'The Big Picture'),
        'alternateName' => setting('site_subtitle', 'The Big Picture Explained'),
        'description' => setting('site_description'),
        'publisher' => ['@id' => url('/#organization')],
        'inLanguage' => 'en',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => url('search') . '?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function breadcrumb_schema(array $items): array
{
    $list = [];
    foreach (array_values($items) as $i => $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name'],
            'item' => $item['url'] ?? url('/'),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}
