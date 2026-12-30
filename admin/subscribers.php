<?php
/**
 * Admin: newsletter subscribers list + export trigger.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$status = get_string('status', 20);
if (!in_array($status, ['subscribed', 'unsubscribed'], true)) {
    $status = '';
}
$q = get_string('q', 100);
$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($q !== '') {
    $where[] = '(email LIKE :q1 OR name LIKE :q2 OR source LIKE :q3)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$stmt = $pdo->prepare('SELECT * FROM newsletter_subscribers' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC');
$stmt->execute($params);
$subscribers = $stmt->fetchAll();

$counts = [
    'subscribed' => (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")->fetchColumn(),
    'unsubscribed' => (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'unsubscribed'")->fetchColumn(),
];
$all = $counts['subscribed'] + $counts['unsubscribed'];

$adminTitle = 'Subscribers';
$adminActive = 'subscribers';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter subscribers">
        <a class="admin-tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('subscribers.php')) ?>">All <span><?= $all ?></span></a>
        <a class="admin-tab<?= $status === 'subscribed' ? ' is-active' : '' ?>" href="<?= e(admin_url('subscribers.php?status=subscribed')) ?>">Subscribed <span><?= $counts['subscribed'] ?></span></a>
        <a class="admin-tab<?= $status === 'unsubscribed' ? ' is-active' : '' ?>" href="<?= e(admin_url('subscribers.php?status=unsubscribed')) ?>">Unsubscribed <span><?= $counts['unsubscribed'] ?></span></a>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('subscribers.php')) ?>" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr-only" for="sub-search">Search subscribers</label>
            <input type="search" id="sub-search" name="q" value="<?= e($q) ?>" placeholder="Email, name or source…">
            <button type="submit" class="btn btn-small btn-outline">Search</button>
        </form>
    </div>
</div>

<div class="admin-two-col admin-two-col-even">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Newsletter list <span class="badge badge-muted"><?= count($subscribers) ?></span></h2>
        </div>
        <?php if ($subscribers): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Email</th><th>Name</th><th>Source</th><th>Status</th><th>Joined</th></tr></thead>
                <tbody>
                    <?php foreach ($subscribers as $sub): ?>
                    <tr>
                        <td><strong><?= e($sub['email']) ?></strong></td>
                        <td><?= e($sub['name'] ?? '—') ?></td>
                        <td><code><?= e($sub['source']) ?></code></td>
                        <td><?= admin_status_badge((string) $sub['status']) ?></td>
                        <td><?= e(format_date($sub['created_at'], 'M j, Y')) ?><span class="table-sub"><?= e(format_date($sub['created_at'], 'H:i')) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="admin-empty">No subscribers match this view.</p>
        <?php endif; ?>
    </section>

    <aside class="admin-form-side">
        <section class="admin-card">
            <h2 class="admin-card-title">Export subscribers</h2>
            <p class="admin-card-note">Download a UTF-8 CSV that opens cleanly in Excel, Google Sheets, LibreOffice and most email platforms. Exporting is logged by your web server like any other admin action.</p>
            <form action="<?= e(admin_url('subscribers-export.php')) ?>" method="post" class="admin-form">
                <?= csrf_field() ?>
                <label class="checkbox-option">
                    <input type="checkbox" name="include_unsubscribed" value="1">
                    <span>Include unsubscribed addresses</span>
                </label>
                <label class="checkbox-option">
                    <input type="checkbox" name="include_source" value="1" checked>
                    <span>Include signup source and timestamps</span>
                </label>
                <button type="submit" class="btn btn-primary btn-block">Download CSV export</button>
            </form>
            <hr class="aside-rule">
            <p class="admin-card-note"><strong>Privacy reminder:</strong> subscriber emails are personal data. Export only for legitimate newsletter delivery or backup, store the file securely, delete it when done and never upload it to tools that train on customer data. Honour unsubscribe requests promptly.</p>
        </section>
        <section class="admin-card">
            <h2 class="admin-card-title">Newsletter snapshot</h2>
            <ul class="status-list">
                <li><span>Active subscribers</span><strong><?= $counts['subscribed'] ?></strong></li>
                <li><span>Unsubscribed</span><strong><?= $counts['unsubscribed'] ?></strong></li>
                <li><span>Total records</span><strong><?= $all ?></strong></li>
                <li><span>Newsletter name</span><strong><?= e((string) setting('newsletter_title', 'The Sunday Atlas')) ?></strong></li>
            </ul>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
