<?php
/**
 * Admin: explainers / articles list.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

if (is_post() && post_string('action', 20) === 'delete') {
    require_csrf();
    $id = post_int('id', 0, 1);
    $stmt = $pdo->prepare('DELETE FROM articles WHERE id = :id');
    $stmt->execute([':id' => $id]);
    flash('success', $stmt->rowCount() ? 'Explainer deleted.' : 'Explainer not found.');
    admin_redirect('articles.php');
}

$status = get_string('status', 20);
if (!in_array($status, ['published', 'draft'], true)) {
    $status = '';
}
$type = get_string('type', 90);
$q = get_string('q', 100);
$types = get_article_categories();

$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'a.status = :status';
    $params[':status'] = $status;
}
if ($type !== '') {
    $where[] = 'ac.slug = :type';
    $params[':type'] = $type;
}
if ($q !== '') {
    $where[] = '(a.title LIKE :q1 OR a.slug LIKE :q2)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
$sql = 'SELECT a.*, ac.name AS category_name FROM articles a LEFT JOIN article_categories ac ON ac.id = a.article_category_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY a.publish_date DESC, a.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

$counts = [
    'all' => (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
    'published' => (int) $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn(),
    'draft' => (int) $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'draft'")->fetchColumn(),
];

$adminTitle = 'Explainers';
$adminActive = 'articles';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter explainers">
        <a class="admin-tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('articles.php')) ?>">All <span><?= $counts['all'] ?></span></a>
        <a class="admin-tab<?= $status === 'published' ? ' is-active' : '' ?>" href="<?= e(admin_url('articles.php?status=published')) ?>">Published <span><?= $counts['published'] ?></span></a>
        <a class="admin-tab<?= $status === 'draft' ? ' is-active' : '' ?>" href="<?= e(admin_url('articles.php?status=draft')) ?>">Drafts <span><?= $counts['draft'] ?></span></a>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('articles.php')) ?>" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr-only" for="art-type-filter">Filter by type</label>
            <select id="art-type-filter" name="type">
                <option value="">All types</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= e($t['slug']) ?>"<?= $type === $t['slug'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="art-search">Search explainers</label>
            <input type="search" id="art-search" name="q" value="<?= e($q) ?>" placeholder="Search title or slug…">
            <button type="submit" class="btn btn-small btn-outline">Filter</button>
        </form>
        <a class="btn btn-primary" href="<?= e(admin_url('article-edit.php')) ?>"><?= admin_icon('plus') ?> New explainer</a>
    </div>
</div>

<section class="admin-card">
    <?php if ($articles): ?>
    <div class="table-wrap">
        <table class="admin-table admin-table-media">
            <thead><tr><th>Explainer</th><th>Type</th><th>Author</th><th>Publish date</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                <tr>
                    <td>
                        <div class="table-media">
                            <img src="<?= e(image_url($article['featured_image'])) ?>" alt="" width="96" height="60" loading="lazy">
                            <div>
                                <strong><?= e($article['title']) ?></strong>
                                <span class="table-sub">/article/<?= e($article['slug']) ?><?= (int) $article['is_featured'] === 1 ? ' · Featured' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($article['category_name'] ?? '—') ?></td>
                    <td><?= e($article['author_name']) ?></td>
                    <td><?= e(format_date($article['publish_date'])) ?></td>
                    <td><?= admin_status_badge((string) $article['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a class="table-link" href="<?= e(admin_url('article-edit.php?id=' . (int) $article['id'])) ?>">Edit</a>
                            <?php if ($article['status'] === 'published'): ?><a class="table-link" href="<?= e(url('/article/' . $article['slug'])) ?>" target="_blank" rel="noopener">View ↗</a><?php endif; ?>
                            <form action="<?= e(admin_url('articles.php')) ?>" method="post" data-confirm="Delete “<?= e($article['title']) ?>”? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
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
        <h2>No explainers found.</h2>
        <p>Adjust your filters or write a new explainer for The Big Picture Explained.</p>
        <a class="btn btn-primary" href="<?= e(admin_url('article-edit.php')) ?>"><?= admin_icon('plus') ?> New explainer</a>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
