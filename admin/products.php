<?php
/**
 * Admin: products list.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'shop_manager']);
$pdo = db();

if (is_post() && post_string('action', 20) === 'delete') {
    require_csrf();
    $id = post_int('id', 0, 1);
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    flash('success', $stmt->rowCount() ? 'Product deleted. Existing order items keep their historical product name and price.' : 'Product not found.');
    admin_redirect('products.php');
}

$category = get_string('category', 60);
$q = get_string('q', 100);
$where = [];
$params = [];
if ($category !== '') {
    $where[] = 'p.product_category = :category';
    $params[':category'] = $category;
}
if ($q !== '') {
    $where[] = '(p.name LIKE :q1 OR p.sku LIKE :q2 OR p.slug LIKE :q3)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$sql = 'SELECT p.*, (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image FROM products p'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY p.is_featured DESC, p.id ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = get_product_categories();
$allCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

$adminTitle = 'Products';
$adminActive = 'products';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter products">
        <a class="admin-tab<?= $category === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('products.php')) ?>">All <span><?= $allCount ?></span></a>
        <?php foreach ($categories as $cat): ?>
        <a class="admin-tab<?= $category === $cat['product_category'] ? ' is-active' : '' ?>" href="<?= e(admin_url('products.php?category=' . rawurlencode($cat['product_category']))) ?>"><?= e($cat['product_category']) ?> <span><?= (int) $cat['product_count'] ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('products.php')) ?>" method="get" role="search">
            <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
            <label class="sr-only" for="prod-search">Search products</label>
            <input type="search" id="prod-search" name="q" value="<?= e($q) ?>" placeholder="Search name, SKU, slug…">
            <button type="submit" class="btn btn-small btn-outline">Search</button>
        </form>
        <a class="btn btn-primary" href="<?= e(admin_url('product-edit.php')) ?>"><?= admin_icon('plus') ?> New product</a>
    </div>
</div>

<section class="admin-card">
    <?php if ($products): ?>
    <div class="table-wrap">
        <table class="admin-table admin-table-media">
            <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <div class="table-media">
                            <img src="<?= e(image_url($product['primary_image'] ?? '')) ?>" alt="" width="64" height="64" loading="lazy">
                            <div>
                                <strong><?= e($product['name']) ?></strong>
                                <span class="table-sub"><?= e($product['sku']) ?> · /product/<?= e($product['slug']) ?><?= (int) $product['is_featured'] === 1 ? ' · Featured' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($product['product_category']) ?></td>
                    <td>
                        <strong><?= e(money((float) $product['price'])) ?></strong>
                        <?php if (!empty($product['compare_at_price'])): ?><span class="table-sub"><s><?= e(money((float) $product['compare_at_price'])) ?></s></span><?php endif; ?>
                    </td>
                    <td><?= (int) $product['stock_quantity'] ?></td>
                    <td><?= admin_status_badge((string) $product['status']) ?></td>
                    <td>
                        <div class="table-actions">
                            <a class="table-link" href="<?= e(admin_url('product-edit.php?id=' . (int) $product['id'])) ?>">Edit</a>
                            <?php if ($product['status'] === 'active'): ?><a class="table-link" href="<?= e(url('/product/' . $product['slug'])) ?>" target="_blank" rel="noopener">View ↗</a><?php endif; ?>
                            <form action="<?= e(admin_url('products.php')) ?>" method="post" data-confirm="Delete “<?= e($product['name']) ?>” from the catalogue? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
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
        <h2>No products found.</h2>
        <p>Add a product to populate the demo storefront.</p>
        <a class="btn btn-primary" href="<?= e(admin_url('product-edit.php')) ?>"><?= admin_icon('plus') ?> New product</a>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
