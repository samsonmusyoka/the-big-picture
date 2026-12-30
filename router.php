<?php
/**
 * Router for PHP's built-in development server:
 *   php -S 127.0.0.1:8000 router.php
 *
 * Mirrors the clean URLs defined in .htaccess. Apache/LiteSpeed ignore this
 * file entirely (it is blocked from web access there).
 */
declare(strict_types=1);

$root = __DIR__;
$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = preg_replace('#/+#', '/', $path) ?? '/';

if (str_contains($path, '..') || str_contains($path, "\0")) {
    http_response_code(400);
    exit('Bad request');
}

/** Render the styled 404 page and stop. */
$notFound = static function () use ($root): void {
    http_response_code(404);
    $_SERVER['SCRIPT_NAME'] = '/404.php';
    require $root . '/404.php';
    exit;
};

/* Top-level scripts that map to a clean URL (/about.php → /about). */
$publicPages = [
    'about', 'documentaries', 'explainers', 'documentary', 'article', 'support', 'merch',
    'product', 'cart', 'checkout', 'community', 'search', 'contact', 'privacy', 'terms', 'cookies',
    'editorial-policy', 'corrections-policy', 'ai-policy', 'merchandise-policy',
];

/* POST endpoints that are served as plain top-level PHP files. */
$postEndpoints = ['/newsletter-subscribe.php', '/newsletter-subscribe', '/support-donation.php', '/support-donation'];

/* Never expose private folders or files through the development server. */
$blocked = [
    '#^/(includes|database|storage|docs|api|tools)(/|$)#i',
    '#^/(config\.php|config\.example\.php|router\.php|README\.md|composer\.(json|lock)|package(-lock)?\.json|\.env.*|\.gitignore|\.git)(/|$)#i',
    '#^/\.#',
];
foreach ($blocked as $pattern) {
    if (preg_match($pattern, $path)) {
        $notFound();
    }
}

$target = $root . $path;

/* Canonical /index.php → / */
if ($path === '/index.php') {
    header('Location: /', true, 301);
    exit;
}

/* Front controller for the site root. */
if ($path === '/') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require $root . '/index.php';
    return true;
}

/* Form endpoints (newsletter signup, demo donation) execute directly. */
if (in_array(rtrim($path, '/'), $postEndpoints, true)) {
    $file = $root . '/' . basename(rtrim($path, '/'));
    if (!str_ends_with($file, '.php')) {
        $file .= '.php';
    }
    if (is_file($file)) {
        $_SERVER['SCRIPT_NAME'] = '/' . basename($file);
        require $file;
        return true;
    }
    $notFound();
}

/* Uploaded videos: the built-in server ignores Range requests for static
   files, which breaks seeking, so stream them through PHP in development. */
if (is_file($target) && preg_match('#^/assets/uploads/videos/[A-Za-z0-9._/\-]+\.(mp4|m4v|webm|ogv|ogg|mov)$#i', $path)) {
    require_once $root . '/includes/stream.php';
    stream_video_file($target);
    exit;
}

/* Existing static files and admin PHP files are served directly by the server. */
if (is_file($target)) {
    if (str_ends_with(strtolower($target), '.php')) {
        if (preg_match('#^/(admin|api)/.+\.php$#', $path)) {
            return false; // built-in server executes admin scripts
        }
        if ($path === '/sitemap.php') {
            header('Location: /sitemap.xml', true, 301);
            exit;
        }
        $clean = substr($path, 0, -4);
        if (in_array(ltrim($clean, '/'), $publicPages, true) && is_file($root . $clean . '.php')) {
            header('Location: ' . $clean, true, 301); // /about.php → /about
            exit;
        }
        $notFound();
    }
    if (preg_match('#^/assets/uploads/.*\.(php|phtml|phar|pht|phps|cgi|pl|py|sh)$#i', $path)) {
        $notFound();
    }
    return false; // stylesheet, script, image, robots.txt, manifest, sw.js…
}

/* Directories with an index.php (e.g. /admin/). */
if (is_dir($target) && is_file(rtrim($target, '/') . '/index.php')) {
    if (rtrim($path, '/') === '/admin') {
        $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
        require $root . '/admin/index.php';
        return true;
    }
    return false;
}

/* Rewritten routes: pattern => [script, query parameter] */
$routes = [
    '#^/sitemap\.xml$#' => ['sitemap.php', null],
    '#^/documentary/([A-Za-z0-9-]+)/?$#' => ['documentary.php', 'slug'],
    '#^/article/([A-Za-z0-9-]+)/?$#' => ['article.php', 'slug'],
    '#^/product/([A-Za-z0-9-]+)/?$#' => ['product.php', 'slug'],
    '#^/category/([A-Za-z0-9-]+)/?$#' => ['documentaries.php', 'category'],
    '#^/explainers/category/([A-Za-z0-9-]+)/?$#' => ['explainers.php', 'type'],
];

foreach ($routes as $pattern => [$script, $param]) {
    if (preg_match($pattern, $path, $m)) {
        if ($param !== null) {
            $_GET[$param] = $m[1];
            $_REQUEST[$param] = $m[1];
        }
        $_SERVER['SCRIPT_NAME'] = '/' . $script;
        require $root . '/' . $script;
        return true;
    }
}

/* Clean URLs for top-level pages: /about, /documentaries, /merch … */
if (preg_match('#^/([a-z0-9-]+)/?$#', $path, $m)) {
    $candidate = $root . '/' . $m[1] . '.php';
    if (in_array($m[1], $publicPages, true) && is_file($candidate)) {
        $_SERVER['SCRIPT_NAME'] = '/' . $m[1] . '.php';
        require $candidate;
        return true;
    }
}

$notFound();
