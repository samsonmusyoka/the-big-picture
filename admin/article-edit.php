<?php
/**
 * Admin: create / edit an explainer article.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$id = get_int('id', 0, 0);
$isEdit = $id > 0;
$article = $isEdit ? admin_find($pdo, 'articles', $id) : null;
if ($isEdit && !$article) {
    flash('error', 'That explainer could not be found.');
    admin_redirect('articles.php');
}
$types = get_article_categories();

$form = [
    'title' => $article['title'] ?? '',
    'slug' => $article['slug'] ?? '',
    'article_category_id' => (int) ($article['article_category_id'] ?? 0),
    'author_name' => $article['author_name'] ?? 'The Big Picture Editorial Desk',
    'excerpt' => $article['excerpt'] ?? '',
    'content' => $article['content'] ?? '',
    'reading_minutes' => (string) ($article['reading_minutes'] ?? '5'),
    'featured_image' => $article['featured_image'] ?? '',
    'publish_date' => $article['publish_date'] ?? date('Y-m-d'),
    'status' => $article['status'] ?? 'draft',
    'is_featured' => (int) ($article['is_featured'] ?? 0),
    'seo_title' => $article['seo_title'] ?? '',
    'seo_description' => $article['seo_description'] ?? '',
];
$errors = [];

if (is_post()) {
    require_csrf();
    $form = [
        'title' => post_string('title', 200),
        'slug' => post_string('slug', 210),
        'article_category_id' => post_int('article_category_id', 0, 0),
        'author_name' => post_string('author_name', 120),
        'excerpt' => post_string('excerpt', 420),
        'content' => isset($_POST['content']) && is_string($_POST['content']) ? trim($_POST['content']) : '',
        'reading_minutes' => post_string('reading_minutes', 4),
        'featured_image' => clean_media_path(post_string('featured_image', 255)),
        'publish_date' => post_string('publish_date', 10),
        'status' => post_string('status', 20) === 'published' ? 'published' : 'draft',
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'seo_title' => post_string('seo_title', 180),
        'seo_description' => post_string('seo_description', 320),
    ];

    if (mb_strlen($form['title']) < 5) {
        $errors[] = 'Title must be at least 5 characters.';
    }
    if (mb_strlen($form['excerpt']) < 20) {
        $errors[] = 'Excerpt must be at least 20 characters — it is used on cards and as the meta description fallback.';
    }
    if (mb_strlen(strip_tags($form['content'])) < 80) {
        $errors[] = 'The explainer content is too short. Write at least a few solid paragraphs.';
    }
    if ($form['author_name'] === '') {
        $form['author_name'] = 'The Big Picture Editorial Desk';
    }
    if (!valid_date($form['publish_date'])) {
        $errors[] = 'Publish date must be a valid date (YYYY-MM-DD).';
    }
    if (!ctype_digit($form['reading_minutes']) || (int) $form['reading_minutes'] < 1 || (int) $form['reading_minutes'] > 120) {
        $errors[] = 'Reading time must be a whole number of minutes between 1 and 120.';
    }
    if ($form['slug'] !== '' && !valid_slug(strtolower($form['slug']))) {
        $errors[] = 'Slug may only contain lowercase letters, numbers and single hyphens.';
    }

    $categoryId = null;
    if ($form['article_category_id'] > 0) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM article_categories WHERE id = :id');
        $check->execute([':id' => $form['article_category_id']]);
        if ((int) $check->fetchColumn() === 1) {
            $categoryId = $form['article_category_id'];
        } else {
            $errors[] = 'The selected explainer type no longer exists.';
        }
    }

    $upload = handle_image_upload('featured_image_file', $form['featured_image']);
    if (!$upload['ok']) {
        $errors[] = 'Featured image: ' . $upload['error'];
    } else {
        $form['featured_image'] = $upload['path'];
    }

    if (!$errors) {
        $slug = unique_slug($pdo, 'articles', $form['slug'] !== '' ? $form['slug'] : $form['title'], $isEdit ? $id : 0);
        $content = sanitize_editor_html($form['content']);
        $params = [
            ':article_category_id' => $categoryId,
            ':author_name' => $form['author_name'],
            ':title' => $form['title'],
            ':slug' => $slug,
            ':excerpt' => $form['excerpt'],
            ':content' => $content,
            ':reading_minutes' => (int) $form['reading_minutes'],
            ':featured_image' => $form['featured_image'],
            ':publish_date' => $form['publish_date'],
            ':status' => $form['status'],
            ':is_featured' => $form['is_featured'],
            ':seo_title' => $form['seo_title'] !== '' ? $form['seo_title'] : null,
            ':seo_description' => $form['seo_description'] !== '' ? $form['seo_description'] : null,
        ];
        try {
            if ($isEdit) {
                $params[':id'] = $id;
                $sql = 'UPDATE articles SET article_category_id = :article_category_id, author_name = :author_name, title = :title, slug = :slug,
                        excerpt = :excerpt, content = :content, reading_minutes = :reading_minutes, featured_image = :featured_image,
                        publish_date = :publish_date, status = :status, is_featured = :is_featured, seo_title = :seo_title, seo_description = :seo_description
                        WHERE id = :id';
                $pdo->prepare($sql)->execute($params);
            } else {
                $sql = 'INSERT INTO articles (article_category_id, author_name, title, slug, excerpt, content, reading_minutes, featured_image, publish_date, status, is_featured, seo_title, seo_description)
                        VALUES (:article_category_id, :author_name, :title, :slug, :excerpt, :content, :reading_minutes, :featured_image, :publish_date, :status, :is_featured, :seo_title, :seo_description)';
                $pdo->prepare($sql)->execute($params);
                $id = (int) $pdo->lastInsertId();
            }
            flash('success', 'Explainer saved. ' . ($form['status'] === 'published' ? 'It is live on the site.' : 'It is saved as a draft.'));
            admin_redirect('article-edit.php?id=' . $id . '&saved=1');
        } catch (Throwable $e) {
            error_log('[TBP] Article save failed: ' . $e->getMessage());
            $errors[] = 'The explainer could not be saved because of a database error.';
        }
    }
}

$adminTitle = $isEdit ? 'Edit explainer' : 'New explainer';
$adminActive = 'articles';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('articles.php')) ?>"><span aria-hidden="true">←</span> All explainers</a>
        <p class="admin-page-sub"><?= $isEdit ? 'Editing explainer #' . (int) $id . '.' : 'Write a sourced explainer for The Big Picture Explained.' ?></p>
    </div>
    <div class="admin-page-actions">
        <?php if ($isEdit && $article && $article['status'] === 'published'): ?><a class="btn btn-outline" href="<?= e(url('/article/' . $article['slug'])) ?>" target="_blank" rel="noopener">View live ↗</a><?php endif; ?>
        <button type="submit" form="article-form" class="btn btn-primary">Save explainer</button>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-error alert-block" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form id="article-form" class="admin-form" action="<?= e(admin_url('article-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="admin-form-grid">
        <div class="admin-form-main">
            <section class="admin-card">
                <h2 class="admin-card-title">Explainer content</h2>
                <div class="form-row">
                    <label for="art-title">Title <span class="req">*</span></label>
                    <input type="text" id="art-title" name="title" value="<?= e($form['title']) ?>" maxlength="200" required data-slug-source>
                </div>
                <div class="form-row">
                    <label for="art-slug">URL slug</label>
                    <input type="text" id="art-slug" name="slug" value="<?= e($form['slug']) ?>" maxlength="210" placeholder="auto-generated from the title" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-slug-target>
                    <p class="field-hint">Public URL: <code>/article/<?= e($form['slug'] ?: 'your-slug') ?></code></p>
                </div>
                <div class="form-row">
                    <label for="art-excerpt">Excerpt / summary <span class="req">*</span></label>
                    <textarea id="art-excerpt" name="excerpt" rows="3" maxlength="420" required><?= e($form['excerpt']) ?></textarea>
                    <p class="field-hint">Shown on cards, at the top of the article and in search results. Aim for 140–220 characters.</p>
                </div>
                <div class="form-row">
                    <label for="art-content">Content (HTML) <span class="req">*</span></label>
                    <textarea id="art-content" name="content" rows="26" class="code-area" spellcheck="false"><?= e($form['content']) ?></textarea>
                    <p class="field-hint">Use <code>&lt;p&gt;</code> for paragraphs and <code>&lt;h2&gt;</code> for section headings — H2s automatically become the table of contents. Allowed tags: <code>p, h2, h3, h4, ul, ol, li, strong, em, a, blockquote, table, figure, code</code>. Disallowed tags and attributes are stripped on save.</p>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">SEO</h2>
                <div class="form-row">
                    <label for="art-seo-title">SEO title <span class="label-optional">(optional override)</span></label>
                    <input type="text" id="art-seo-title" name="seo_title" value="<?= e($form['seo_title']) ?>" maxlength="180">
                </div>
                <div class="form-row">
                    <label for="art-seo-desc">Meta description <span class="label-optional">(optional override)</span></label>
                    <textarea id="art-seo-desc" name="seo_description" rows="3" maxlength="320"><?= e($form['seo_description']) ?></textarea>
                    <p class="field-hint">Aim for 120–155 characters. Defaults to the excerpt.</p>
                </div>
            </section>
        </div>

        <aside class="admin-form-side">
            <section class="admin-card">
                <h2 class="admin-card-title">Publish settings</h2>
                <div class="form-row">
                    <label for="art-status">Status</label>
                    <select id="art-status" name="status">
                        <option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Draft — hidden from the public site</option>
                        <option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Published — live</option>
                    </select>
                </div>
                <div class="form-row">
                    <label for="art-type">Explainer type</label>
                    <select id="art-type" name="article_category_id">
                        <option value="0">Uncategorised</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['id'] ?>"<?= $form['article_category_id'] === (int) $type['id'] ? ' selected' : '' ?>><?= e($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="art-author">Author byline</label>
                    <input type="text" id="art-author" name="author_name" value="<?= e($form['author_name']) ?>" maxlength="120">
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="art-date">Publish date</label>
                        <input type="date" id="art-date" name="publish_date" value="<?= e($form['publish_date']) ?>" required>
                    </div>
                    <div class="form-row">
                        <label for="art-minutes">Reading minutes</label>
                        <input type="number" id="art-minutes" name="reading_minutes" value="<?= e($form['reading_minutes']) ?>" min="1" max="120" required>
                    </div>
                </div>
                <label class="checkbox-option">
                    <input type="checkbox" name="is_featured" value="1"<?= $form['is_featured'] ? ' checked' : '' ?>>
                    <span>Feature in “Popular explainers” on the homepage</span>
                </label>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Featured image</h2>
                <div class="media-preview">
                    <img src="<?= e(image_url($form['featured_image'])) ?>" alt="Current featured image preview" width="320" height="200">
                </div>
                <div class="form-row">
                    <label for="art-image">Existing image path</label>
                    <input type="text" id="art-image" name="featured_image" value="<?= e($form['featured_image']) ?>" maxlength="255" placeholder="assets/img/articles/my-explainer.svg">
                </div>
                <div class="form-row">
                    <label for="art-image-file">Upload replacement <span class="label-optional">(JPEG, PNG, WebP · max 3 MB)</span></label>
                    <input type="file" id="art-image-file" name="featured_image_file" accept="image/jpeg,image/png,image/webp">
                </div>
                <p class="field-hint">Recommended: 16:10 or 16:9 landscape, at least 1200 px wide.</p>
            </section>
        </aside>
    </div>

    <div class="admin-save-bar">
        <a class="btn btn-outline" href="<?= e(admin_url('articles.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary btn-large">Save explainer</button>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
