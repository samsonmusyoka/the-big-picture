<?php
/**
 * Admin: manage episode categories and explainer types.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

if (is_post()) {
    require_csrf();
    $entity = post_string('entity', 20);
    $action = post_string('action', 20);

    if ($entity === 'episode' && $action === 'save') {
        $catId = post_int('id', 0, 0);
        $name = post_string('name', 80);
        $slug = post_string('slug', 90);
        $description = post_string('description', 400);
        $color = post_string('accent_color', 7);
        $order = post_int('display_order', 0, 0, 999);
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#EEB945';
        }
        if (mb_strlen($name) < 2) {
            flash('error', 'Category name is required.');
        } else {
            $finalSlug = unique_slug($pdo, 'categories', $slug !== '' ? $slug : $name, $catId);
            if ($catId > 0) {
                $pdo->prepare('UPDATE categories SET name = :name, slug = :slug, description = :description, accent_color = :color, display_order = :sort_order WHERE id = :id')
                    ->execute([':name' => $name, ':slug' => $finalSlug, ':description' => $description, ':color' => $color, ':sort_order' => $order, ':id' => $catId]);
                flash('success', 'Category updated.');
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug, description, accent_color, display_order) VALUES (:name, :slug, :description, :color, :sort_order)')
                    ->execute([':name' => $name, ':slug' => $finalSlug, ':description' => $description, ':color' => $color, ':sort_order' => $order]);
                flash('success', 'Category created.');
            }
        }
        admin_redirect('categories.php');
    }

    if ($entity === 'episode' && $action === 'delete') {
        $catId = post_int('id', 0, 1);
        $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $catId]);
        flash('success', 'Category deleted. Any episodes in it are now uncategorised.');
        admin_redirect('categories.php');
    }

    if ($entity === 'article' && $action === 'save') {
        $catId = post_int('id', 0, 0);
        $name = post_string('name', 80);
        $slug = post_string('slug', 90);
        $description = post_string('description', 400);
        $order = post_int('display_order', 0, 0, 999);
        if (mb_strlen($name) < 2) {
            flash('error', 'Explainer type name is required.');
        } else {
            $finalSlug = unique_slug($pdo, 'article_categories', $slug !== '' ? $slug : $name, $catId);
            if ($catId > 0) {
                $pdo->prepare('UPDATE article_categories SET name = :name, slug = :slug, description = :description, display_order = :sort_order WHERE id = :id')
                    ->execute([':name' => $name, ':slug' => $finalSlug, ':description' => $description, ':sort_order' => $order, ':id' => $catId]);
                flash('success', 'Explainer type updated.');
            } else {
                $pdo->prepare('INSERT INTO article_categories (name, slug, description, display_order) VALUES (:name, :slug, :description, :sort_order)')
                    ->execute([':name' => $name, ':slug' => $finalSlug, ':description' => $description, ':sort_order' => $order]);
                flash('success', 'Explainer type created.');
            }
        }
        admin_redirect('categories.php');
    }

    if ($entity === 'article' && $action === 'delete') {
        $catId = post_int('id', 0, 1);
        $pdo->prepare('DELETE FROM article_categories WHERE id = :id')->execute([':id' => $catId]);
        flash('success', 'Explainer type deleted. Any explainers in it are now uncategorised.');
        admin_redirect('categories.php');
    }
    admin_redirect('categories.php');
}

$episodeCategories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM episodes e WHERE e.category_id = c.id) AS episode_count FROM categories c ORDER BY c.display_order ASC, c.name ASC')->fetchAll();
$articleCategories = $pdo->query('SELECT ac.*, (SELECT COUNT(*) FROM articles a WHERE a.article_category_id = ac.id) AS article_count FROM article_categories ac ORDER BY ac.display_order ASC, ac.name ASC')->fetchAll();

$editEpisodeId = get_int('edit_episode', 0, 0);
$editEpisode = $editEpisodeId > 0 ? admin_find($pdo, 'categories', $editEpisodeId) : null;
$editArticleId = get_int('edit_article', 0, 0);
$editArticle = $editArticleId > 0 ? admin_find($pdo, 'article_categories', $editArticleId) : null;

$adminTitle = 'Categories';
$adminActive = 'categories';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-two-col admin-two-col-even">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Documentary categories <span class="badge badge-muted"><?= count($episodeCategories) ?></span></h2>
            <p class="admin-card-note">Used for homepage browsing, library filters and the <code>/category/&lt;slug&gt;</code> archive pages.</p>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Category</th><th>Slug</th><th>Episodes</th><th>Order</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($episodeCategories as $cat): ?>
                    <tr>
                        <td><span class="color-dot" style="background: <?= e($cat['accent_color']) ?>"></span><strong><?= e($cat['name']) ?></strong></td>
                        <td><code><?= e($cat['slug']) ?></code></td>
                        <td><?= (int) $cat['episode_count'] ?></td>
                        <td><?= (int) $cat['display_order'] ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="table-link" href="<?= e(admin_url('categories.php?edit_episode=' . (int) $cat['id'] . '#episode-category-form')) ?>">Edit</a>
                                <form action="<?= e(admin_url('categories.php')) ?>" method="post" data-confirm="Delete category “<?= e($cat['name']) ?>”? Its episodes will become uncategorised.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="entity" value="episode">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="table-link table-link-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form class="admin-subform" id="episode-category-form" action="<?= e(admin_url('categories.php')) ?>#episode-category-form" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="episode">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editEpisode ? (int) $editEpisode['id'] : 0 ?>">
            <h3><?= $editEpisode ? 'Edit category: ' . e($editEpisode['name']) : 'Add a documentary category' ?></h3>
            <div class="form-grid">
                <div class="form-row">
                    <label for="cat-name">Name</label>
                    <input type="text" id="cat-name" name="name" value="<?= e($editEpisode['name'] ?? '') ?>" maxlength="80" required placeholder="Geography">
                </div>
                <div class="form-row">
                    <label for="cat-slug">Slug <span class="label-optional">(optional)</span></label>
                    <input type="text" id="cat-slug" name="slug" value="<?= e($editEpisode['slug'] ?? '') ?>" maxlength="90" placeholder="geography">
                </div>
            </div>
            <div class="form-row">
                <label for="cat-desc">Description</label>
                <textarea id="cat-desc" name="description" rows="2" maxlength="400" placeholder="One sentence shown on category cards and archive headers."><?= e($editEpisode['description'] ?? '') ?></textarea>
            </div>
            <div class="form-grid form-grid-3">
                <div class="form-row">
                    <label for="cat-color">Accent colour</label>
                    <input type="color" id="cat-color" name="accent_color" value="<?= e($editEpisode['accent_color'] ?? '#EEB945') ?>">
                </div>
                <div class="form-row">
                    <label for="cat-order">Display order</label>
                    <input type="number" id="cat-order" name="display_order" value="<?= (int) ($editEpisode['display_order'] ?? (count($episodeCategories) + 1)) ?>" min="0" max="999">
                </div>
            </div>
            <div class="admin-subform-actions">
                <button type="submit" class="btn btn-primary"><?= $editEpisode ? 'Update category' : 'Add category' ?></button>
                <?php if ($editEpisode): ?><a class="btn btn-outline" href="<?= e(admin_url('categories.php')) ?>">Cancel edit</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Explainer types <span class="badge badge-muted"><?= count($articleCategories) ?></span></h2>
            <p class="admin-card-note">Used for the Explainers library filters and <code>/explainers/category/&lt;slug&gt;</code> pages.</p>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Type</th><th>Slug</th><th>Explainers</th><th>Order</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($articleCategories as $cat): ?>
                    <tr>
                        <td><strong><?= e($cat['name']) ?></strong></td>
                        <td><code><?= e($cat['slug']) ?></code></td>
                        <td><?= (int) $cat['article_count'] ?></td>
                        <td><?= (int) $cat['display_order'] ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="table-link" href="<?= e(admin_url('categories.php?edit_article=' . (int) $cat['id'] . '#article-category-form')) ?>">Edit</a>
                                <form action="<?= e(admin_url('categories.php')) ?>" method="post" data-confirm="Delete explainer type “<?= e($cat['name']) ?>”? Its explainers will become uncategorised.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="entity" value="article">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="table-link table-link-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form class="admin-subform" id="article-category-form" action="<?= e(admin_url('categories.php')) ?>#article-category-form" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="article">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editArticle ? (int) $editArticle['id'] : 0 ?>">
            <h3><?= $editArticle ? 'Edit type: ' . e($editArticle['name']) : 'Add an explainer type' ?></h3>
            <div class="form-grid">
                <div class="form-row">
                    <label for="atype-name">Name</label>
                    <input type="text" id="atype-name" name="name" value="<?= e($editArticle['name'] ?? '') ?>" maxlength="80" required placeholder="Glossary">
                </div>
                <div class="form-row">
                    <label for="atype-slug">Slug <span class="label-optional">(optional)</span></label>
                    <input type="text" id="atype-slug" name="slug" value="<?= e($editArticle['slug'] ?? '') ?>" maxlength="90" placeholder="glossary">
                </div>
            </div>
            <div class="form-row">
                <label for="atype-desc">Description</label>
                <textarea id="atype-desc" name="description" rows="2" maxlength="400" placeholder="One sentence describing this explainer type."><?= e($editArticle['description'] ?? '') ?></textarea>
            </div>
            <div class="form-row">
                <label for="atype-order">Display order</label>
                <input type="number" id="atype-order" name="display_order" value="<?= (int) ($editArticle['display_order'] ?? (count($articleCategories) + 1)) ?>" min="0" max="999">
            </div>
            <div class="admin-subform-actions">
                <button type="submit" class="btn btn-primary"><?= $editArticle ? 'Update type' : 'Add explainer type' ?></button>
                <?php if ($editArticle): ?><a class="btn btn-outline" href="<?= e(admin_url('categories.php')) ?>">Cancel edit</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
