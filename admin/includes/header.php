<?php
/**
 * Admin layout header.
 * Expects: $adminTitle (string), $adminActive (string).
 */
declare(strict_types=1);
$adminUser = admin_user();
$adminTitle = $adminTitle ?? 'Dashboard';
$adminActive = $adminActive ?? 'dashboard';

$adminNav = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'dashboard', 'cap' => 'dashboard'],
    ['key' => 'episodes', 'label' => 'Episodes', 'href' => 'episodes.php', 'icon' => 'film', 'cap' => 'episodes'],
    ['key' => 'articles', 'label' => 'Explainers', 'href' => 'articles.php', 'icon' => 'book', 'cap' => 'articles'],
    ['key' => 'categories', 'label' => 'Categories', 'href' => 'categories.php', 'icon' => 'folder', 'cap' => 'categories'],
    ['key' => 'announcements', 'label' => 'Announcements', 'href' => 'announcements.php', 'icon' => 'megaphone', 'cap' => 'announcements'],
    ['key' => 'products', 'label' => 'Products', 'href' => 'products.php', 'icon' => 'bag', 'cap' => 'products'],
    ['key' => 'orders', 'label' => 'Orders', 'href' => 'orders.php', 'icon' => 'receipt', 'cap' => 'orders'],
    ['key' => 'messages', 'label' => 'Messages', 'href' => 'messages.php', 'icon' => 'mail', 'cap' => 'messages'],
    ['key' => 'subscribers', 'label' => 'Subscribers', 'href' => 'subscribers.php', 'icon' => 'users', 'cap' => 'subscribers'],
    ['key' => 'social', 'label' => 'Social links', 'href' => 'social-links.php', 'icon' => 'share', 'cap' => 'social'],
    ['key' => 'settings', 'label' => 'Site settings', 'href' => 'settings.php', 'icon' => 'settings', 'cap' => 'settings'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#091219">
    <title><?= e($adminTitle) ?> | The Big Picture Admin</title>
    <link rel="icon" href="<?= e(asset('assets/img/site/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-main">Skip to admin content</a>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="admin-brand" href="<?= e(admin_url('index.php')) ?>">
            <img src="<?= e(asset('assets/img/site/logo-mark.svg')) ?>" alt="" width="38" height="38">
            <span>
                <strong>The Big Picture</strong>
                <small>Editorial desk</small>
            </span>
        </a>
        <nav class="admin-nav">
            <p class="admin-nav-label">Workspace</p>
            <ul>
                <?php foreach ($adminNav as $item): ?>
                    <?php if (!admin_can($item['cap'])) { continue; } ?>
                    <li>
                        <a class="admin-nav-link<?= $adminActive === $item['key'] ? ' is-active' : '' ?>" href="<?= e(admin_url($item['href'])) ?>"<?= $adminActive === $item['key'] ? ' aria-current="page"' : '' ?>>
                            <?= admin_icon($item['icon']) ?>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="admin-nav-label">Account</p>
            <ul>
                <li>
                    <a class="admin-nav-link<?= $adminActive === 'account' ? ' is-active' : '' ?>" href="<?= e(admin_url('account.php')) ?>"<?= $adminActive === 'account' ? ' aria-current="page"' : '' ?>>
                        <?= admin_icon('user') ?><span>My account</span>
                    </a>
                </li>
                <li>
                    <a class="admin-nav-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
                        <?= admin_icon('external') ?><span>View website</span>
                    </a>
                </li>
            </ul>
        </nav>
        <div class="admin-sidebar-foot">
            <p><strong><?= e($adminUser['name'] ?? '') ?></strong><span><?= e(admin_role_label((string) ($adminUser['role'] ?? ''))) ?></span></p>
            <form action="<?= e(admin_url('logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="admin-logout-btn"><?= admin_icon('logout') ?> Sign out</button>
            </form>
        </div>
    </aside>
    <div class="admin-backdrop" data-admin-backdrop hidden></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="admin-menu-toggle" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false">
                <span></span><span></span><span></span>
                <span class="sr-only">Toggle navigation</span>
            </button>
            <div class="admin-topbar-title">
                <p class="admin-topbar-kicker">The Big Picture / Admin</p>
                <h1><?= e($adminTitle) ?></h1>
            </div>
            <div class="admin-topbar-actions">
                <a class="btn btn-small btn-outline" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">View site ↗</a>
                <span class="admin-user-chip"><span class="admin-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr((string) ($adminUser['name'] ?? 'A'), 0, 1))) ?></span><?= e($adminUser['name'] ?? '') ?></span>
            </div>
        </header>

        <div class="admin-flash-region" aria-live="polite">
            <?php foreach (consume_flashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Dismiss message" data-dismiss-alert>&times;</button>
            </div>
            <?php endforeach; ?>
        </div>

        <main id="admin-main" class="admin-content" tabindex="-1">
