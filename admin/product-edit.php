<?php
/**
 * Admin: create / edit a product, its primary image and gallery.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'shop_manager']);
$pdo = db();

$id = get_int('id', 0, 0);
$isEdit = $id > 0;
$product = $isEdit ? admin_find($pdo, 'products', $id) : null;
if ($isEdit && !$product) {
    flash('error', 'That product could not be found.');
    admin_redirect('products.php');
}

$existingImages = $isEdit ? get_product_images($id) : [];
$primaryExisting = $existingImages[0]['image_path'] ?? '';
$extrasExisting = array_map(static fn(array $img): string => (string) $img['image_path'], array_slice($existingImages, 1));

$form = [
    'product_category' => $product['product_category'] ?? 'Apparel',
    'name' => $product['name'] ?? '',
    'slug' => $product['slug'] ?? '',
    'short_description' => $product['short_description'] ?? '',
    'description' => $product['description'] ?? '',
    'price' => $product ? price_plain((float) $product['price']) : '',
    'compare_at_price' => ($product && $product['compare_at_price'] !== null) ? price_plain((float) $product['compare_at_price']) : '',
    'sku' => $product['sku'] ?? '',
    'sizes' => $product['sizes'] ?? 'One Size',
    'badge' => $product['badge'] ?? '',
    'stock_quantity' => (string) ($product['stock_quantity'] ?? '100'),
    'status' => $product['status'] ?? 'draft',
    'is_featured' => (int) ($product['is_featured'] ?? 0),
    'seo_title' => $product['seo_title'] ?? '',
    'seo_description' => $product['seo_description'] ?? '',
    'image_path' => $primaryExisting,
    'extra_images' => implode("\n", $extrasExisting),
];
$errors = [];

if (is_post()) {
    require_csrf();
    $form = [
        'product_category' => post_string('product_category', 60),
        'name' => post_string('name', 180),
        'slug' => post_string('slug', 200),
        'short_description' => post_string('short_description', 320),
        'description' => isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '',
        'price' => post_string('price', 12),
        'compare_at_price' => post_string('compare_at_price', 12),
        'sku' => strtoupper(post_string('sku', 64)),
        'sizes' => post_string('sizes', 255),
        'badge' => post_string('badge', 50),
        'stock_quantity' => post_string('stock_quantity', 6),
        'status' => post_string('status', 20),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'seo_title' => post_string('seo_title', 180),
        'seo_description' => post_string('seo_description', 320),
        'image_path' => clean_media_path(post_string('image_path', 255)),
        'extra_images' => isset($_POST['extra_images']) && is_string($_POST['extra_images']) ? trim($_POST['extra_images']) : '',
    ];
    if (!in_array($form['status'], ['draft', 'active', 'archived'], true)) {
        $form['status'] = 'draft';
    }
    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Product name is required.';
    }
    if (mb_strlen($form['short_description']) < 10) {
        $errors[] = 'Short description must be at least 10 characters.';
    }
    if (mb_strlen(strip_tags($form['description'])) < 20) {
        $errors[] = 'Full description must be at least 20 characters.';
    }
    if (!is_numeric($form['price']) || (float) $form['price'] < 0.01 || (float) $form['price'] > 100000) {
        $errors[] = 'Price must be a number between 0.01 and 100,000.';
    }
    if ($form['compare_at_price'] !== '' && (!is_numeric($form['compare_at_price']) || (float) $form['compare_at_price'] <= 0)) {
        $errors[] = 'Compare-at price must be empty or a positive number.';
    } elseif ($form['compare_at_price'] !== '' && is_numeric($form['price']) && (float) $form['compare_at_price'] <= (float) $form['price']) {
        $errors[] = 'Compare-at price must be higher than the selling price (or leave it empty).';
    }
    if ($form['sku'] === '') {
        $form['sku'] = 'TBP-' . strtoupper(bin2hex(random_bytes(3)));
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9-]{2,63}$/', $form['sku'])) {
        $errors[] = 'SKU may only contain letters, numbers and hyphens (3–64 characters).';
    } else {
        $skuStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE sku = :sku' . ($isEdit ? ' AND id <> :id' : ''));
        $skuParams = [':sku' => $form['sku']];
        if ($isEdit) {
            $skuParams[':id'] = $id;
        }
        $skuStmt->execute($skuParams);
        if ((int) $skuStmt->fetchColumn() > 0) {
            $errors[] = 'That SKU is already used by another product.';
        }
    }
    if (!ctype_digit($form['stock_quantity']) || (int) $form['stock_quantity'] > 100000) {
        $errors[] = 'Stock quantity must be a whole number between 0 and 100,000.';
    }
    if ($form['slug'] !== '' && !valid_slug(strtolower($form['slug']))) {
        $errors[] = 'Slug may only contain lowercase letters, numbers and single hyphens.';
    }

    // Clean size list.
    $sizes = array_values(array_unique(array_filter(array_map(static fn(string $s): string => trim($s), explode(',', $form['sizes'])))));
    if (!$sizes) {
        $sizes = ['One Size'];
    }
    $form['sizes'] = implode(',', $sizes);

    // Primary image upload.
    $upload = handle_image_upload('image_file', $form['image_path']);
    if (!$upload['ok']) {
        $errors[] = 'Product image: ' . $upload['error'];
    } else {
        $form['image_path'] = $upload['path'];
    }
    if ($form['image_path'] === '') {
        $form['image_path'] = 'assets/img/site/product-placeholder.svg';
    }

    // Additional gallery images (one path per line).
    $extras = [];
    foreach (preg_split('/\r\n|\r|\n/', $form['extra_images']) ?: [] as $line) {
        $clean = clean_media_path($line);
        if ($clean !== '' && $clean !== $form['image_path']) {
            $extras[] = $clean;
        }
    }
    $extras = array_slice(array_values(array_unique($extras)), 0, 8);

    if (!$errors) {
        $slug = unique_slug($pdo, 'products', $form['slug'] !== '' ? $form['slug'] : $form['name'], $isEdit ? $id : 0);
        $compare = $form['compare_at_price'] !== '' ? round((float) $form['compare_at_price'], 2) : null;
        $params = [
            ':product_category' => $form['product_category'],
            ':name' => $form['name'],
            ':slug' => $slug,
            ':short_description' => $form['short_description'],
            ':description' => sanitize_editor_html($form['description']),
            ':price' => round((float) $form['price'], 2),
            ':compare_at_price' => $compare,
            ':sku' => $form['sku'],
            ':sizes' => $form['sizes'],
            ':badge' => $form['badge'] !== '' ? $form['badge'] : null,
            ':is_featured' => $form['is_featured'],
            ':stock_quantity' => (int) $form['stock_quantity'],
            ':status' => $form['status'],
            ':seo_title' => $form['seo_title'] !== '' ? $form['seo_title'] : null,
            ':seo_description' => $form['seo_description'] !== '' ? $form['seo_description'] : null,
        ];
        try {
            $pdo->beginTransaction();
            if ($isEdit) {
                $params[':id'] = $id;
                $sql = 'UPDATE products SET product_category = :product_category, name = :name, slug = :slug, short_description = :short_description,
                        description = :description, price = :price, compare_at_price = :compare_at_price, sku = :sku, sizes = :sizes,
                        badge = :badge, is_featured = :is_featured, stock_quantity = :stock_quantity, status = :status,
                        seo_title = :seo_title, seo_description = :seo_description WHERE id = :id';
                $pdo->prepare($sql)->execute($params);
            } else {
                $sql = 'INSERT INTO products (product_category, name, slug, short_description, description, price, compare_at_price, sku, sizes, badge, is_featured, stock_quantity, status, seo_title, seo_description)
                        VALUES (:product_category, :name, :slug, :short_description, :description, :price, :compare_at_price, :sku, :sizes, :badge, :is_featured, :stock_quantity, :status, :seo_title, :seo_description)';
                $pdo->prepare($sql)->execute($params);
                $id = (int) $pdo->lastInsertId();
            }

            // Rebuild gallery rows from the validated primary + extra paths.
            $pdo->prepare('DELETE FROM product_images WHERE product_id = :id')->execute([':id' => $id]);
            $imgStmt = $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES (:product_id, :image_path, :alt_text, :sort_order, :is_primary)');
            $imgStmt->execute([
                ':product_id' => $id,
                ':image_path' => $form['image_path'],
                ':alt_text' => $form['name'] . ' — primary product image',
                ':sort_order' => 1,
                ':is_primary' => 1,
            ]);
            foreach ($extras as $i => $extra) {
                $imgStmt->execute([
                    ':product_id' => $id,
                    ':image_path' => $extra,
                    ':alt_text' => $form['name'] . ' — product image ' . ($i + 2),
                    ':sort_order' => $i + 2,
                    ':is_primary' => 0,
                ]);
            }
            $pdo->commit();
            flash('success', 'Product saved. ' . ($form['status'] === 'active' ? 'It is visible in the shop.' : 'Status is ' . $form['status'] . '.'));
            admin_redirect('product-edit.php?id=' . $id . '&saved=1');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[TBP] Product save failed: ' . $e->getMessage());
            $errors[] = 'The product could not be saved because of a database error.';
        }
    }
}

$knownCategories = ['Apparel', 'Accessories', 'Prints', 'Home & Living', 'Stationery'];
$adminTitle = $isEdit ? 'Edit product' : 'New product';
$adminActive = 'products';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('products.php')) ?>"><span aria-hidden="true">←</span> All products</a>
        <p class="admin-page-sub"><?= $isEdit ? 'Editing product #' . (int) $id . '. Stock is reduced automatically by demo orders.' : 'Add an item to the demo storefront. You can refine images and pricing at any time.' ?></p>
    </div>
    <div class="admin-page-actions">
        <?php if ($isEdit && $product && $product['status'] === 'active'): ?><a class="btn btn-outline" href="<?= e(url('/product/' . $product['slug'])) ?>" target="_blank" rel="noopener">View live ↗</a><?php endif; ?>
        <button type="submit" form="product-form" class="btn btn-primary">Save product</button>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-error alert-block" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form id="product-form" class="admin-form" action="<?= e(admin_url('product-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="admin-form-grid">
        <div class="admin-form-main">
            <section class="admin-card">
                <h2 class="admin-card-title">Product content</h2>
                <div class="form-row">
                    <label for="prod-name">Name <span class="req">*</span></label>
                    <input type="text" id="prod-name" name="name" value="<?= e($form['name']) ?>" maxlength="180" required data-slug-source>
                </div>
                <div class="form-row">
                    <label for="prod-slug">URL slug</label>
                    <input type="text" id="prod-slug" name="slug" value="<?= e($form['slug']) ?>" maxlength="200" placeholder="auto-generated from the name" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-slug-target>
                    <p class="field-hint">Public URL: <code>/product/<?= e($form['slug'] ?: 'your-slug') ?></code></p>
                </div>
                <div class="form-row">
                    <label for="prod-short">Short description <span class="req">*</span></label>
                    <textarea id="prod-short" name="short_description" rows="3" maxlength="320" required><?= e($form['short_description']) ?></textarea>
                    <p class="field-hint">Used on product cards, the product page intro and as the meta description fallback.</p>
                </div>
                <div class="form-row">
                    <label for="prod-desc">Full description (HTML) <span class="req">*</span></label>
                    <textarea id="prod-desc" name="description" rows="14" class="code-area" spellcheck="false"><?= e($form['description']) ?></textarea>
                    <p class="field-hint">Allowed tags: <code>p, h2, h3, ul, ol, li, strong, em, a, table, blockquote</code>. Disallowed markup is stripped on save.</p>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">SEO</h2>
                <div class="form-row">
                    <label for="prod-seo-title">SEO title <span class="label-optional">(optional override)</span></label>
                    <input type="text" id="prod-seo-title" name="seo_title" value="<?= e($form['seo_title']) ?>" maxlength="180">
                </div>
                <div class="form-row">
                    <label for="prod-seo-desc">Meta description <span class="label-optional">(optional override)</span></label>
                    <textarea id="prod-seo-desc" name="seo_description" rows="3" maxlength="320"><?= e($form['seo_description']) ?></textarea>
                </div>
            </section>
        </div>

        <aside class="admin-form-side">
            <section class="admin-card">
                <h2 class="admin-card-title">Pricing &amp; inventory</h2>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="prod-price">Price (<?= e((string) setting('currency', 'USD')) ?>) <span class="req">*</span></label>
                        <input type="number" id="prod-price" name="price" value="<?= e($form['price']) ?>" min="0.01" max="100000" step="0.01" required inputmode="decimal">
                    </div>
                    <div class="form-row">
                        <label for="prod-compare">Compare-at price <span class="label-optional">(optional)</span></label>
                        <input type="number" id="prod-compare" name="compare_at_price" value="<?= e($form['compare_at_price']) ?>" min="0" max="100000" step="0.01" inputmode="decimal">
                    </div>
                </div>
                <div class="form-row">
                    <label for="prod-sku">SKU <span class="label-optional">(blank = auto-generate)</span></label>
                    <input type="text" id="prod-sku" name="sku" value="<?= e($form['sku']) ?>" maxlength="64" placeholder="TBP-TEE-001">
                </div>
                <div class="form-row">
                    <label for="prod-stock">Stock quantity</label>
                    <input type="number" id="prod-stock" name="stock_quantity" value="<?= e($form['stock_quantity']) ?>" min="0" max="100000" required>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="prod-category">Category</label>
                        <input type="text" id="prod-category" name="product_category" value="<?= e($form['product_category']) ?>" maxlength="60" list="product-categories" required>
                        <datalist id="product-categories">
                            <?php foreach ($knownCategories as $known): ?><option value="<?= e($known) ?>"></option><?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-row">
                        <label for="prod-badge">Badge <span class="label-optional">(optional)</span></label>
                        <input type="text" id="prod-badge" name="badge" value="<?= e($form['badge']) ?>" maxlength="50" placeholder="New / Bestseller">
                    </div>
                </div>
                <div class="form-row">
                    <label for="prod-sizes">Sizes / formats <span class="label-optional">(comma separated)</span></label>
                    <input type="text" id="prod-sizes" name="sizes" value="<?= e($form['sizes']) ?>" maxlength="255" placeholder="S,M,L,XL,XXL — or One Size">
                    <p class="field-hint">Each value becomes a selectable option. Use <code>One Size</code> for products without variants.</p>
                </div>
                <div class="form-row">
                    <label for="prod-status">Status</label>
                    <select id="prod-status" name="status">
                        <option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Draft — hidden</option>
                        <option value="active"<?= $form['status'] === 'active' ? ' selected' : '' ?>>Active — visible in shop</option>
                        <option value="archived"<?= $form['status'] === 'archived' ? ' selected' : '' ?>>Archived — hidden, kept for history</option>
                    </select>
                </div>
                <label class="checkbox-option">
                    <input type="checkbox" name="is_featured" value="1"<?= $form['is_featured'] ? ' checked' : '' ?>>
                    <span>Feature on the homepage shop strip</span>
                </label>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Images</h2>
                <div class="media-preview media-preview-square">
                    <img src="<?= e(image_url($form['image_path'])) ?>" alt="Current primary product image preview" width="240" height="240">
                </div>
                <div class="form-row">
                    <label for="prod-image">Primary image path</label>
                    <input type="text" id="prod-image" name="image_path" value="<?= e($form['image_path']) ?>" maxlength="255" placeholder="assets/img/products/my-product.svg">
                </div>
                <div class="form-row">
                    <label for="prod-image-file">Upload primary image <span class="label-optional">(JPEG, PNG, WebP · max 3 MB)</span></label>
                    <input type="file" id="prod-image-file" name="image_file" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">Square images (1600 × 1600 or larger) work best in the product grid.</p>
                </div>
                <div class="form-row">
                    <label for="prod-extra">Additional gallery images <span class="label-optional">(one path per line, up to 8)</span></label>
                    <textarea id="prod-extra" name="extra_images" rows="4" class="code-area" spellcheck="false" placeholder="assets/img/products/my-product-detail.svg"><?= e($form['extra_images']) ?></textarea>
                    <p class="field-hint">Use existing media paths under <code>assets/img/</code>, or upload files and paste their <code>assets/uploads/…</code> paths here.</p>
                </div>
            </section>
        </aside>
    </div>

    <div class="admin-save-bar">
        <a class="btn btn-outline" href="<?= e(admin_url('products.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary btn-large">Save product</button>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
