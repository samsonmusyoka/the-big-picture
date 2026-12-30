<?php
/**
 * Public site header: SEO metadata, structured data, navigation.
 *
 * Expected (optional) $page array keys:
 * title, description, canonical, robots, og_type, og_image, og_image_alt,
 * body_class, schemas (array of JSON-LD arrays), article (array with
 * published_time / modified_time / section / tags), hide_announcement, scripts.
 */
declare(strict_types=1);

$defaultTitle = (string) setting('default_meta_title', 'The Big Picture | Geography, History & Global Stories Explained');
$defaultDescription = (string) setting('site_description', 'Explore geography, history, politics, science, and global events through cinematic documentaries, original maps, and clear explainers from The Big Picture.');

$meta = array_merge([
    'title' => $defaultTitle,
    'description' => $defaultDescription,
    'canonical' => current_path(),
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'og_type' => 'website',
    'og_image' => (string) setting('default_og_image', 'assets/img/site/og-default.png'),
    'og_image_alt' => 'The Big Picture — See the connections behind the headlines.',
    'body_class' => '',
    'schemas' => [],
    'article' => null,
    'hide_announcement' => false,
    'scripts' => [],
], $page ?? []);

if (!is_array($meta['schemas'])) {
    $meta['schemas'] = [];
}
$meta['schemas'] = array_merge([organization_schema(), website_schema()], $meta['schemas']);

$canonical = preg_match('#^https?://#i', (string) $meta['canonical'])
    ? (string) $meta['canonical']
    : url((string) $meta['canonical']);
$ogImage = preg_match('#^https?://#i', (string) $meta['og_image'])
    ? (string) $meta['og_image']
    : image_url((string) $meta['og_image']);
$siteName = (string) setting('site_name', 'The Big Picture');
$bodyClass = trim((string) $meta['body_class']);
$current = current_path();

$navItems = [
    ['label' => 'Documentaries', 'href' => '/documentaries', 'active' => $current === '/documentaries' || str_starts_with($current, '/documentary/') || str_starts_with($current, '/category/')],
    ['label' => 'Explainers', 'href' => '/explainers', 'active' => $current === '/explainers' || str_starts_with($current, '/article/')],
    ['label' => 'Community', 'href' => '/community', 'active' => $current === '/community'],
    ['label' => 'About', 'href' => '/about', 'active' => $current === '/about'],
    ['label' => 'Merch', 'href' => '/merch', 'active' => $current === '/merch' || str_starts_with($current, '/product/') || $current === '/cart' || $current === '/checkout'],
    ['label' => 'Support', 'href' => '/support', 'active' => $current === '/support'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <meta name="robots" content="<?= e($meta['robots']) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta name="theme-color" content="#091219">
    <meta name="color-scheme" content="dark">
    <meta name="author" content="<?= e($siteName) ?>">
    <?php if ((string) setting('google_site_verification', '') !== ''): ?>
    <meta name="google-site-verification" content="<?= e((string) setting('google_site_verification')) ?>">
    <?php endif; ?>

    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="<?= e($meta['og_type']) ?>">
    <meta property="og:title" content="<?= e($meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:alt" content="<?= e($meta['og_image_alt']) ?>">
    <?php if (!empty($meta['article'])): ?>
    <meta property="article:published_time" content="<?= e($meta['article']['published_time'] ?? '') ?>">
    <meta property="article:modified_time" content="<?= e($meta['article']['modified_time'] ?? ($meta['article']['published_time'] ?? '')) ?>">
    <?php if (!empty($meta['article']['section'])): ?><meta property="article:section" content="<?= e($meta['article']['section']) ?>"><?php endif; ?>
    <?php foreach (($meta['article']['tags'] ?? []) as $tag): ?><meta property="article:tag" content="<?= e($tag) ?>"><?php endforeach; ?>
    <?php endif; ?>

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="<?= e((string) setting('twitter_handle', '@BigPictureExp')) ?>">
    <meta name="twitter:title" content="<?= e($meta['title']) ?>">
    <meta name="twitter:description" content="<?= e($meta['description']) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($meta['og_image_alt']) ?>">

    <link rel="icon" href="<?= e(asset('assets/img/site/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="icon" href="<?= e(asset('assets/img/site/favicon-32.png')) ?>" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/img/site/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">

    <?php foreach ($meta['schemas'] as $schema): ?>
    <script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode($schema, json_ld_flags()) ?></script>
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>

<?php
/* Site-wide announcements (Admin → Announcements). A live "Notification bar"
   announcement takes precedence over the legacy one-line setting below. */
$announcementBar = $meta['hide_announcement'] ? null : announcement_for_display('bar');
$legacyAnnouncement = trim((string) setting('announcement', ''));
?>
<?php if ($announcementBar): ?>
<?php render_announcement_bar($announcementBar); ?>
<?php elseif (!$meta['hide_announcement'] && $legacyAnnouncement !== ''): ?>
<div class="announcement-bar" role="region" aria-label="Announcement">
    <div class="container announcement-inner">
        <span class="announcement-dot" aria-hidden="true"></span>
        <p><?= e($legacyAnnouncement) ?></p>
        <a href="<?= e(url('/documentaries')) ?>" class="announcement-link">Watch now <span aria-hidden="true">→</span></a>
    </div>
</div>
<?php endif; ?>

<header class="site-header" data-site-header>
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($siteName) ?> — home">
            <img src="<?= e(asset('assets/img/site/logo-mark.svg')) ?>" alt="" width="42" height="42" class="brand-mark">
            <span class="brand-text">
                <span class="brand-name"><?= e($siteName) ?></span>
                <span class="brand-sub">Explained</span>
            </span>
        </a>

        <nav class="primary-nav" id="primary-nav" aria-label="Primary navigation" data-primary-nav>
            <ul class="nav-list">
                <?php foreach ($navItems as $item): ?>
                <li>
                    <a href="<?= e(url($item['href'])) ?>" class="nav-link<?= $item['active'] ? ' is-active' : '' ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                </li>
                <?php endforeach; ?>
                <li class="nav-mobile-only"><a href="<?= e(url('/contact')) ?>" class="nav-link">Contact</a></li>
            </ul>
        </nav>

        <div class="header-actions">
            <a class="icon-button" href="<?= e(url('/search')) ?>" aria-label="Search The Big Picture">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
            </a>
            <a class="cart-button" href="<?= e(url('/cart')) ?>" aria-label="Open shopping cart">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1.2 11H6.2Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                <span class="cart-label">Cart</span>
                <span class="cart-count" data-cart-count>0</span>
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open menu" data-nav-toggle>
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<?php $announcementBanner = announcement_for_display('banner'); ?>
<?php if ($announcementBanner): ?>
<?php render_announcement_banner($announcementBanner); ?>
<?php endif; ?>

<div class="flash-region container" aria-live="polite">
    <?php foreach (consume_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Dismiss message" data-dismiss-alert>&times;</button>
    </div>
    <?php endforeach; ?>
</div>

<main id="main-content" tabindex="-1">
