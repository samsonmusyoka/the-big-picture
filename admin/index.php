<?php
/**
 * Admin dashboard.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
$user = require_admin();
$pdo = db();

$stats = [
    'episodes' => (int) $pdo->query('SELECT COUNT(*) FROM episodes')->fetchColumn(),
    'episodes_published' => (int) $pdo->query("SELECT COUNT(*) FROM episodes WHERE status = 'published'")->fetchColumn(),
    'articles' => (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
    'articles_published' => (int) $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn(),
    'products' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn(),
    'orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'orders_pending' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'messages_new' => (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn(),
    'subscribers' => (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn(),
];

$recentEpisodes = admin_can('episodes') ? $pdo->query('SELECT id, title, episode_number, status, publish_date FROM episodes ORDER BY updated_at DESC LIMIT 5')->fetchAll() : [];
$recentOrders = admin_can('orders') ? $pdo->query('SELECT id, order_number, customer_name, total, status, created_at FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll() : [];
$recentMessages = admin_can('messages') ? $pdo->query('SELECT id, name, subject, topic, status, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5')->fetchAll() : [];

$announcementStats = ['total' => 0, 'live' => 0, 'scheduled' => 0, 'expired' => 0, 'draft' => 0];
if (admin_can('announcements')) {
    try {
        foreach ($pdo->query('SELECT status, starts_at, ends_at FROM announcements')->fetchAll() as $row) {
            $announcementStats['total']++;
            $announcementStats[announcement_state($row)]++;
        }
    } catch (Throwable $e) {
        error_log('[TBP] Announcement stats unavailable: ' . $e->getMessage());
    }
}

$lastLoginStmt = $pdo->prepare('SELECT last_login_at FROM admin_users WHERE id = :id');
$lastLoginStmt->execute([':id' => $user['id']]);
$lastLogin = (string) ($lastLoginStmt->fetchColumn() ?: '');
$uploadsWritable = is_dir(config('uploads.dir')) ? is_writable((string) config('uploads.dir')) : is_writable(dirname((string) config('uploads.dir')));
$demoMode = setting_is_true('demo_mode');

$adminTitle = 'Dashboard';
$adminActive = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-welcome">
    <div>
        <p class="eyebrow eyebrow-gold"><?= e(date('l, F j')) ?></p>
        <h2>Welcome back, <?= e($user['name']) ?>.</h2>
        <p>You are signed in as <strong><?= e(admin_role_label($user['role'])) ?></strong>. <?= $lastLogin ? 'Last sign-in: ' . e(format_date($lastLogin, 'M j, Y · H:i')) . '.' : 'This is your first sign-in.' ?></p>
    </div>
    <div class="admin-welcome-actions">
        <?php if (admin_can('episodes')): ?><a class="btn btn-primary" href="<?= e(admin_url('episode-edit.php')) ?>"><?= admin_icon('plus') ?> New episode</a><?php endif; ?>
        <?php if (admin_can('articles')): ?><a class="btn btn-outline" href="<?= e(admin_url('article-edit.php')) ?>"><?= admin_icon('plus') ?> New explainer</a><?php endif; ?>
        <?php if (admin_can('products')): ?><a class="btn btn-outline" href="<?= e(admin_url('product-edit.php')) ?>"><?= admin_icon('plus') ?> New product</a><?php endif; ?>
    </div>
</div>

<div class="stat-grid">
    <?php if (admin_can('episodes')): ?>
    <a class="stat-card" href="<?= e(admin_url('episodes.php')) ?>">
        <span class="stat-icon"><?= admin_icon('film') ?></span>
        <span class="stat-value"><?= $stats['episodes'] ?></span>
        <span class="stat-label">Episodes</span>
        <span class="stat-meta"><?= $stats['episodes_published'] ?> published · <?= $stats['episodes'] - $stats['episodes_published'] ?> draft</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('articles')): ?>
    <a class="stat-card" href="<?= e(admin_url('articles.php')) ?>">
        <span class="stat-icon"><?= admin_icon('book') ?></span>
        <span class="stat-value"><?= $stats['articles'] ?></span>
        <span class="stat-label">Explainers</span>
        <span class="stat-meta"><?= $stats['articles_published'] ?> published · <?= $stats['articles'] - $stats['articles_published'] ?> draft</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('products')): ?>
    <a class="stat-card" href="<?= e(admin_url('products.php')) ?>">
        <span class="stat-icon"><?= admin_icon('bag') ?></span>
        <span class="stat-value"><?= $stats['products'] ?></span>
        <span class="stat-label">Active products</span>
        <span class="stat-meta">Demo storefront catalogue</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('orders')): ?>
    <a class="stat-card" href="<?= e(admin_url('orders.php')) ?>">
        <span class="stat-icon"><?= admin_icon('receipt') ?></span>
        <span class="stat-value"><?= $stats['orders'] ?></span>
        <span class="stat-label">Demo orders</span>
        <span class="stat-meta"><?= $stats['orders_pending'] ?> pending · no payment taken</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('messages')): ?>
    <a class="stat-card" href="<?= e(admin_url('messages.php')) ?>">
        <span class="stat-icon"><?= admin_icon('mail') ?></span>
        <span class="stat-value"><?= $stats['messages_new'] ?></span>
        <span class="stat-label">New messages</span>
        <span class="stat-meta">Contact &amp; corrections inbox</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('subscribers')): ?>
    <a class="stat-card" href="<?= e(admin_url('subscribers.php')) ?>">
        <span class="stat-icon"><?= admin_icon('users') ?></span>
        <span class="stat-value"><?= $stats['subscribers'] ?></span>
        <span class="stat-label">Subscribers</span>
        <span class="stat-meta">Sunday Atlas newsletter</span>
    </a>
    <?php endif; ?>
    <?php if (admin_can('announcements')): ?>
    <a class="stat-card" href="<?= e(admin_url('announcements.php')) ?>">
        <span class="stat-icon"><?= admin_icon('megaphone') ?></span>
        <span class="stat-value"><?= $announcementStats['live'] ?></span>
        <span class="stat-label">Live announcements</span>
        <span class="stat-meta"><?= $announcementStats['scheduled'] ?> scheduled · <?= $announcementStats['draft'] ?> draft · <?= $announcementStats['expired'] ?> expired</span>
    </a>
    <?php endif; ?>
</div>

<div class="admin-dashboard-grid">
    <div class="admin-dashboard-main">
        <?php if (admin_can('episodes')): ?>
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Recently updated episodes</h2>
                <a class="text-link" href="<?= e(admin_url('episodes.php')) ?>">Manage all <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($recentEpisodes): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Episode</th><th>Publish date</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentEpisodes as $ep): ?>
                        <tr>
                            <td><strong><?= (int) $ep['episode_number'] ? 'EP ' . (int) $ep['episode_number'] . ' · ' : '' ?><?= e($ep['title']) ?></strong></td>
                            <td><?= e(format_date($ep['publish_date'])) ?></td>
                            <td><?= admin_status_badge((string) $ep['status']) ?></td>
                            <td class="text-right"><a class="table-link" href="<?= e(admin_url('episode-edit.php?id=' . (int) $ep['id'])) ?>">Edit</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="admin-empty">No episodes yet. <a href="<?= e(admin_url('episode-edit.php')) ?>">Create the first one</a>.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if (admin_can('orders')): ?>
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Recent orders <span class="badge badge-gold">Demo</span></h2>
                <a class="text-link" href="<?= e(admin_url('orders.php')) ?>">View all <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($recentOrders): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong><span class="table-sub"><?= e(format_date($order['created_at'], 'M j, Y')) ?></span></td>
                            <td><?= e($order['customer_name']) ?></td>
                            <td><?= e(money((float) $order['total'])) ?></td>
                            <td><?= admin_status_badge((string) $order['status']) ?></td>
                            <td class="text-right"><a class="table-link" href="<?= e(admin_url('order-view.php?id=' . (int) $order['id'])) ?>">View</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="admin-empty">No demo orders yet.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if (admin_can('messages')): ?>
        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Latest messages</h2>
                <a class="text-link" href="<?= e(admin_url('messages.php')) ?>">Open inbox <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($recentMessages): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>From</th><th>Subject</th><th>Topic</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentMessages as $msg): ?>
                        <tr>
                            <td><strong><?= e($msg['name']) ?></strong></td>
                            <td><?= e($msg['subject']) ?></td>
                            <td><?= e(admin_topic_label((string) $msg['topic'])) ?></td>
                            <td><?= admin_status_badge((string) $msg['status']) ?></td>
                            <td class="text-right"><a class="table-link" href="<?= e(admin_url('messages.php?id=' . (int) $msg['id'])) ?>">Read</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="admin-empty">The inbox is empty.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </div>

    <aside class="admin-dashboard-side">
        <section class="admin-card">
            <div class="admin-card-head"><h2>System status</h2></div>
            <ul class="status-list">
                <li><span>Database</span><strong class="status-ok">Connected</strong></li>
                <li><span>PHP version</span><strong><?= e(PHP_VERSION) ?></strong></li>
                <li><span>Uploads folder</span><strong class="<?= $uploadsWritable ? 'status-ok' : 'status-bad' ?>"><?= $uploadsWritable ? 'Writable' : 'Not writable' ?></strong></li>
                <li><span>App environment</span><strong><?= e((string) config('app.env', 'production')) ?></strong></li>
                <li><span>Debug mode</span><strong class="<?= config('app.debug') ? 'status-bad' : 'status-ok' ?>"><?= config('app.debug') ? 'ON — turn off in production' : 'Off' ?></strong></li>
                <li><span>Store mode</span><strong><?= $demoMode ? 'Demo (no payments)' : 'Live' ?></strong></li>
                <li><span>HTTPS</span><strong class="<?= is_https() ? 'status-ok' : 'status-warn' ?>"><?= is_https() ? 'Active' : 'Not detected' ?></strong></li>
            </ul>
            <?php if (!$uploadsWritable): ?>
            <p class="admin-empty">Make <code>assets/uploads</code> writable by PHP (for example <code>chmod 775</code>) to enable image uploads.</p>
            <?php endif; ?>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Quick links</h2></div>
            <ul class="quick-links">
                <li><a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Open public homepage <span aria-hidden="true">↗</span></a></li>
                <li><a href="<?= e(url('/documentaries')) ?>" target="_blank" rel="noopener">Documentary library <span aria-hidden="true">↗</span></a></li>
                <li><a href="<?= e(url('/explainers')) ?>" target="_blank" rel="noopener">Explainer library <span aria-hidden="true">↗</span></a></li>
                <li><a href="<?= e(url('/merch')) ?>" target="_blank" rel="noopener">Merchandise storefront <span aria-hidden="true">↗</span></a></li>
                <li><a href="<?= e(url('/sitemap.xml')) ?>" target="_blank" rel="noopener">XML sitemap <span aria-hidden="true">↗</span></a></li>
            </ul>
        </section>

        <section class="admin-card admin-card-gold">
            <p class="eyebrow eyebrow-gold">Launch reminder</p>
            <h2>Before you go live</h2>
            <p>Change the seeded admin passwords, set <code>APP_DEBUG=false</code>, connect real email delivery, replace placeholder social links and read the security and deployment checklists in <code>docs/</code>.</p>
            <a class="btn btn-small btn-outline" href="<?= e(admin_url('account.php')) ?>">Update my password</a>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
