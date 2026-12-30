<?php
/**
 * Admin: episodes list.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

if (is_post() && post_string('action', 20) === 'delete') {
    require_csrf();
    $id = post_int('id', 0, 1);
    $stmt = $pdo->prepare('DELETE FROM episodes WHERE id = :id');
    $stmt->execute([':id' => $id]);
    flash('success', $stmt->rowCount() ? 'Episode deleted along with its chapters and sources.' : 'Episode not found.');
    admin_redirect('episodes.php');
}

$status = get_string('status', 20);
if (!in_array($status, ['published', 'draft'], true)) {
    $status = '';
}
$q = get_string('q', 100);
$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'e.status = :status';
    $params[':status'] = $status;
}
if ($q !== '') {
    $where[] = '(e.title LIKE :q1 OR e.slug LIKE :q2)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
$sql = 'SELECT e.*, c.name AS category_name FROM episodes e LEFT JOIN categories c ON c.id = e.category_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY e.episode_number DESC, e.publish_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$episodes = $stmt->fetchAll();

$counts = [
    'all' => (int) $pdo->query('SELECT COUNT(*) FROM episodes')->fetchColumn(),
    'published' => (int) $pdo->query("SELECT COUNT(*) FROM episodes WHERE status = 'published'")->fetchColumn(),
    'draft' => (int) $pdo->query("SELECT COUNT(*) FROM episodes WHERE status = 'draft'")->fetchColumn(),
];

$adminTitle = 'Episodes';
$adminActive = 'episodes';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter episodes">
        <a class="admin-tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('episodes.php' . ($q !== '' ? '?q=' . rawurlencode($q) : ''))) ?>">All <span><?= $counts['all'] ?></span></a>
        <a class="admin-tab<?= $status === 'published' ? ' is-active' : '' ?>" href="<?= e(admin_url('episodes.php?status=published' . ($q !== '' ? '&q=' . rawurlencode($q) : ''))) ?>">Published <span><?= $counts['published'] ?></span></a>
        <a class="admin-tab<?= $status === 'draft' ? ' is-active' : '' ?>" href="<?= e(admin_url('episodes.php?status=draft' . ($q !== '' ? '&q=' . rawurlencode($q) : ''))) ?>">Drafts <span><?= $counts['draft'] ?></span></a>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('episodes.php')) ?>" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr-only" for="ep-search">Search episodes</label>
            <input type="search" id="ep-search" name="q" value="<?= e($q) ?>" placeholder="Search title or slug…">
            <button type="submit" class="btn btn-small btn-outline">Search</button>
        </form>
        <a class="btn btn-primary" href="<?= e(admin_url('episode-edit.php')) ?>"><?= admin_icon('plus') ?> New episode</a>
    </div>
</div>

<section class="admin-card">
    <?php if ($episodes): ?>
    <div class="table-wrap">
        <table class="admin-table admin-table-media">
            <thead>
                <tr><th>Episode</th><th>Category</th><th>Duration</th><th>Publish date</th><th>Status</th><th class="text-right">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($episodes as $ep): ?>
                <tr>
                    <td>
                        <div class="table-media">
                            <img src="<?= e(image_url($ep['thumbnail'])) ?>" alt="" width="112" height="63" loading="lazy">
                            <div>
                                <strong><?= e($ep['title']) ?></strong>
                                <span class="table-sub">EP <?= (int) $ep['episode_number'] ?> · /documentary/<?= e($ep['slug']) ?><?= (int) $ep['featured'] === 1 ? ' · Featured' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($ep['category_name'] ?? '—') ?></td>
                    <td><?= e(format_duration((int) $ep['duration_seconds'])) ?></td>
                    <td><?= e(format_date($ep['publish_date'])) ?></td>
                    <td><?= admin_status_badge((string) $ep['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a class="table-link" href="<?= e(admin_url('episode-content.php?id=' . (int) $ep['id'])) ?>">Chapters &amp; sources</a>
                            <a class="table-link" href="<?= e(admin_url('episode-edit.php?id=' . (int) $ep['id'])) ?>">Edit</a>
                            <?php if ($ep['status'] === 'published'): ?><a class="table-link" href="<?= e(url('/documentary/' . $ep['slug'])) ?>" target="_blank" rel="noopener">View ↗</a><?php endif; ?>
                            <form action="<?= e(admin_url('episodes.php')) ?>" method="post" data-confirm="Delete “<?= e($ep['title']) ?>” and all of its chapters and sources? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $ep['id'] ?>">
                                <button type="submit" class="table-link table-link-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="admin-empty-state">
        <h2>No episodes found.</h2>
        <p><?= ($q !== '' || $status !== '') ? 'Try a different filter or search term.' : 'Create your first documentary episode to populate the library.' ?></p>
        <a class="btn btn-primary" href="<?= e(admin_url('episode-edit.php')) ?>"><?= admin_icon('plus') ?> New episode</a>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
