<?php
/**
 * Admin: create / edit an episode.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$id = get_int('id', 0, 0);
$isEdit = $id > 0;
$episode = $isEdit ? admin_find($pdo, 'episodes', $id) : null;
if ($isEdit && !$episode) {
    flash('error', 'That episode could not be found.');
    admin_redirect('episodes.php');
}
$categories = get_categories();

$form = [
    'title' => $episode['title'] ?? '',
    'slug' => $episode['slug'] ?? '',
    'category_id' => (int) ($episode['category_id'] ?? 0),
    'episode_number' => (string) ($episode['episode_number'] ?? ''),
    'short_description' => $episode['short_description'] ?? '',
    'summary' => $episode['summary'] ?? '',
    'body' => $episode['body'] ?? '',
    'duration' => $episode ? format_duration((int) $episode['duration_seconds']) : '12:00',
    'publish_date' => $episode['publish_date'] ?? date('Y-m-d'),
    'video_url' => $episode['video_url'] ?? '',
    'thumbnail' => $episode['thumbnail'] ?? '',
    'featured' => (int) ($episode['featured'] ?? 0),
    'status' => $episode['status'] ?? 'draft',
    'ai_disclosure' => $episode['ai_disclosure'] ?? '',
    'credits' => $episode['credits'] ?? '',
    'seo_title' => $episode['seo_title'] ?? '',
    'seo_description' => $episode['seo_description'] ?? '',
];
$errors = [];

// XHR submissions (video upload with progress) expect JSON instead of redirects.
$wantsJson = is_post() && admin_wants_json();
$redirectAfterSave = static function (string $target) use ($wantsJson): never {
    if ($wantsJson) {
        admin_json(['ok' => true, 'redirect' => admin_url($target)]);
    }
    admin_redirect($target);
};

// When a video exceeds post_max_size PHP discards $_POST and $_FILES entirely,
// so detect it up front and explain what happened instead of failing CSRF.
$postMax = ini_size_bytes((string) ini_get('post_max_size'));
$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
$postTooLarge = is_post() && empty($_POST) && empty($_FILES) && $postMax > 0 && $contentLength > $postMax;
if ($postTooLarge) {
    $errors[] = 'The upload is larger than this server accepts in one request (' . format_bytes($postMax) . '). Raise post_max_size or upload a smaller video.';
}

if (is_post() && !$postTooLarge) {
    require_csrf();
    $form = [
        'title' => post_string('title', 180),
        'slug' => post_string('slug', 200),
        'category_id' => post_int('category_id', 0, 0),
        'episode_number' => post_string('episode_number', 6),
        'short_description' => post_string('short_description', 320),
        'summary' => post_string('summary', 4000),
        'body' => isset($_POST['body']) && is_string($_POST['body']) ? trim($_POST['body']) : '',
        'duration' => post_string('duration', 12),
        'publish_date' => post_string('publish_date', 10),
        'video_url' => clean_video_source(post_string('video_url', 500)),
        'thumbnail' => clean_media_path(post_string('thumbnail', 255)),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'status' => post_string('status', 20) === 'published' ? 'published' : 'draft',
        'ai_disclosure' => post_string('ai_disclosure', 600),
        'credits' => post_string('credits', 2000),
        'seo_title' => post_string('seo_title', 180),
        'seo_description' => post_string('seo_description', 320),
    ];

    if (mb_strlen($form['title']) < 3) {
        $errors[] = 'Title must be at least 3 characters.';
    }
    if (mb_strlen($form['short_description']) < 10) {
        $errors[] = 'Short description must be at least 10 characters.';
    }
    if (!valid_date($form['publish_date'])) {
        $errors[] = 'Publish date must be a valid date (YYYY-MM-DD).';
    }
    $durationSeconds = parse_duration_input($form['duration']);
    if ($durationSeconds === null) {
        $errors[] = 'Duration must look like MM:SS or HH:MM:SS (for example 24:18).';
        $durationSeconds = 0;
    }
    if ($form['video_url'] !== '' && !valid_url($form['video_url']) && !is_local_video_path($form['video_url'])) {
        $errors[] = 'Video source must be an uploaded video file or a full http(s) URL (YouTube, Vimeo or a direct video link) — or leave it empty to show the placeholder player.';
    }
    if (mb_strlen($form['slug']) > 0 && !valid_slug(strtolower($form['slug']))) {
        $errors[] = 'Slug may only contain lowercase letters, numbers and single hyphens.';
    }

    // Category (optional).
    $categoryId = null;
    if ($form['category_id'] > 0) {
        $catCheck = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
        $catCheck->execute([':id' => $form['category_id']]);
        if ((int) $catCheck->fetchColumn() === 1) {
            $categoryId = $form['category_id'];
        } else {
            $errors[] = 'The selected category no longer exists.';
        }
    }

    // Episode number (auto-assign when empty).
    $episodeNumber = null;
    if ($form['episode_number'] === '') {
        $next = (int) $pdo->query('SELECT COALESCE(MAX(episode_number), 0) + 1 FROM episodes')->fetchColumn();
        $episodeNumber = $next;
        $form['episode_number'] = (string) $next;
    } elseif (!ctype_digit($form['episode_number']) || (int) $form['episode_number'] < 1 || (int) $form['episode_number'] > 9999) {
        $errors[] = 'Episode number must be a whole number between 1 and 9999 (or leave blank to auto-assign).';
    } else {
        $episodeNumber = (int) $form['episode_number'];
        $numStmt = $pdo->prepare('SELECT COUNT(*) FROM episodes WHERE episode_number = :n' . ($isEdit ? ' AND id <> :id' : ''));
        $numParams = [':n' => $episodeNumber];
        if ($isEdit) {
            $numParams[':id'] = $id;
        }
        $numStmt->execute($numParams);
        if ((int) $numStmt->fetchColumn() > 0) {
            $errors[] = 'Episode number ' . $episodeNumber . ' is already used. Choose another number.';
        }
    }

    // Thumbnail upload.
    $upload = handle_image_upload('thumbnail_file', $form['thumbnail']);
    if (!$upload['ok']) {
        $errors[] = 'Thumbnail: ' . $upload['error'];
    } else {
        $form['thumbnail'] = $upload['path'];
    }

    // Video upload (takes precedence over the URL field when a new file is chosen).
    $removeVideo = isset($_POST['remove_video']);
    $videoUpload = handle_video_upload('video_file', '');
    if (!$videoUpload['ok']) {
        $errors[] = 'Video: ' . $videoUpload['error'];
    } elseif ($videoUpload['path'] !== '') {
        $form['video_url'] = $videoUpload['path'];
        $removeVideo = false;
    }
    if ($removeVideo) {
        $form['video_url'] = '';
    }

    // Never leave freshly uploaded files on disk when the form has errors.
    if ($errors) {
        $existingThumb = (string) ($episode['thumbnail'] ?? '');
        if ($upload['ok'] && $upload['path'] !== '' && $upload['path'] !== $existingThumb && str_starts_with($upload['path'], 'assets/uploads/')) {
            @unlink(ROOT_PATH . '/' . $upload['path']);
            $form['thumbnail'] = $existingThumb;
        }
        if ($videoUpload['ok'] && $videoUpload['path'] !== '' && is_local_video_path($videoUpload['path'])) {
            delete_local_video($videoUpload['path']);
            $form['video_url'] = (string) ($episode['video_url'] ?? '');
        }
    }

    if (!$errors) {
        $slug = unique_slug($pdo, 'episodes', $form['slug'] !== '' ? $form['slug'] : $form['title'], $isEdit ? $id : 0);
        $provider = 'youtube';
        if ($form['video_url'] !== '') {
            if (is_local_video_path($form['video_url'])) {
                $provider = 'self';
            } elseif (preg_match('#vimeo\.com#i', $form['video_url'])) {
                $provider = 'vimeo';
            } elseif (preg_match('#\.(mp4|m4v|webm|ogv|ogg|mov)(\?.*)?$#i', $form['video_url'])) {
                $provider = 'self';
            }
        }
        $bodyValue = $form['body'] !== '' ? sanitize_editor_html($form['body']) : null;
        $summaryValue = $form['summary'] !== '' ? $form['summary'] : null;
        $params = [
            ':category_id' => $categoryId,
            ':episode_number' => $episodeNumber,
            ':title' => $form['title'],
            ':slug' => $slug,
            ':short_description' => $form['short_description'],
            ':summary' => $summaryValue,
            ':body' => $bodyValue,
            ':duration_seconds' => $durationSeconds,
            ':publish_date' => $form['publish_date'],
            ':video_url' => $form['video_url'] !== '' ? $form['video_url'] : null,
            ':video_provider' => $provider,
            ':thumbnail' => $form['thumbnail'],
            ':featured' => $form['featured'],
            ':status' => $form['status'],
            ':ai_disclosure' => $form['ai_disclosure'] !== '' ? $form['ai_disclosure'] : null,
            ':credits' => $form['credits'] !== '' ? $form['credits'] : null,
            ':seo_title' => $form['seo_title'] !== '' ? $form['seo_title'] : null,
            ':seo_description' => $form['seo_description'] !== '' ? $form['seo_description'] : null,
        ];
        try {
            if ($isEdit) {
                $params[':id'] = $id;
                $sql = 'UPDATE episodes SET category_id = :category_id, episode_number = :episode_number, title = :title, slug = :slug,
                        short_description = :short_description, summary = :summary, body = :body, duration_seconds = :duration_seconds,
                        publish_date = :publish_date, video_url = :video_url, video_provider = :video_provider, thumbnail = :thumbnail,
                        featured = :featured, status = :status, ai_disclosure = :ai_disclosure, credits = :credits,
                        seo_title = :seo_title, seo_description = :seo_description WHERE id = :id';
                $pdo->prepare($sql)->execute($params);
                flash('success', 'Episode saved. ' . ($form['status'] === 'published' ? 'It is live on the site.' : 'It is saved as a draft.'));
            } else {
                $sql = 'INSERT INTO episodes (category_id, episode_number, title, slug, short_description, summary, body, duration_seconds, publish_date, video_url, video_provider, thumbnail, featured, status, ai_disclosure, credits, seo_title, seo_description)
                        VALUES (:category_id, :episode_number, :title, :slug, :short_description, :summary, :body, :duration_seconds, :publish_date, :video_url, :video_provider, :thumbnail, :featured, :status, :ai_disclosure, :credits, :seo_title, :seo_description)';
                $pdo->prepare($sql)->execute($params);
                $id = (int) $pdo->lastInsertId();
                flash('success', 'Episode created. Add chapters and sources next.');
                $redirectAfterSave('episode-edit.php?id=' . $id . '&saved=1');
            }

            // Clean up a replaced or removed upload once it is no longer referenced.
            $oldVideo = (string) ($episode['video_url'] ?? '');
            if ($oldVideo !== '' && $oldVideo !== $form['video_url'] && is_local_video_path($oldVideo)) {
                $refStmt = $pdo->prepare('SELECT COUNT(*) FROM episodes WHERE video_url = :v AND id <> :id');
                $refStmt->execute([':v' => $oldVideo, ':id' => $id]);
                if ((int) $refStmt->fetchColumn() === 0) {
                    delete_local_video($oldVideo);
                }
            }
            $redirectAfterSave('episode-edit.php?id=' . $id . '&saved=1');
        } catch (Throwable $e) {
            error_log('[TBP] Episode save failed: ' . $e->getMessage());
            $errors[] = 'The episode could not be saved because of a database error.';
        }
    }
}

if ($wantsJson && $errors) {
    admin_json(['ok' => false, 'errors' => array_values($errors)], 422);
}

$videoUploadLimit = video_upload_limit();
$videoLimitLabel = $videoUploadLimit > 0 ? format_bytes($videoUploadLimit) : '';
$isLocalVideo = is_local_video_path($form['video_url']);
$localVideoPath = $isLocalVideo ? ROOT_PATH . '/' . $form['video_url'] : '';
$localVideoBytes = $localVideoPath !== '' && is_file($localVideoPath) ? (int) filesize($localVideoPath) : 0;

$adminTitle = $isEdit ? 'Edit episode' : 'New episode';
$adminActive = 'episodes';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('episodes.php')) ?>"><span aria-hidden="true">←</span> All episodes</a>
        <p class="admin-page-sub"><?= $isEdit ? 'Editing episode #' . (int) $id . '. Changes go live immediately when status is Published.' : 'Create a new documentary or episode. You can add chapters and sources after saving.' ?></p>
    </div>
    <div class="admin-page-actions">
        <?php if ($isEdit): ?><a class="btn btn-outline" href="<?= e(admin_url('episode-content.php?id=' . $id)) ?>">Chapters &amp; sources</a><?php endif; ?>
        <?php if ($isEdit && $episode && $episode['status'] === 'published'): ?><a class="btn btn-outline" href="<?= e(url('/documentary/' . $episode['slug'])) ?>" target="_blank" rel="noopener">View live ↗</a><?php endif; ?>
        <button type="submit" form="episode-form" class="btn btn-primary">Save episode</button>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-error alert-block" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form id="episode-form" class="admin-form" action="<?= e(admin_url('episode-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="admin-form-grid">
        <div class="admin-form-main">
            <section class="admin-card">
                <h2 class="admin-card-title">Core content</h2>
                <div class="form-row">
                    <label for="ep-title">Title <span class="req">*</span></label>
                    <input type="text" id="ep-title" name="title" value="<?= e($form['title']) ?>" maxlength="180" required data-slug-source>
                </div>
                <div class="form-row">
                    <label for="ep-slug">URL slug</label>
                    <input type="text" id="ep-slug" name="slug" value="<?= e($form['slug']) ?>" maxlength="200" placeholder="auto-generated from the title" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-slug-target>
                    <p class="field-hint">Public URL: <code>/documentary/<?= e($form['slug'] ?: 'your-slug') ?></code>. Leave blank to generate automatically.</p>
                </div>
                <div class="form-row">
                    <label for="ep-short">Short description <span class="req">*</span></label>
                    <textarea id="ep-short" name="short_description" rows="3" maxlength="320" required><?= e($form['short_description']) ?></textarea>
                    <p class="field-hint">Used on cards and as the fallback meta description. Up to 320 characters.</p>
                </div>
                <div class="form-row">
                    <label for="ep-summary">Full summary</label>
                    <textarea id="ep-summary" name="summary" rows="5" maxlength="4000"><?= e($form['summary']) ?></textarea>
                    <p class="field-hint">Shown in the “About this film” section and used in VideoObject structured data.</p>
                </div>
                <div class="form-row">
                    <label for="ep-body">Long-form film notes <span class="label-optional">(optional HTML)</span></label>
                    <textarea id="ep-body" name="body" rows="14" class="code-area" spellcheck="false"><?= e($form['body']) ?></textarea>
                    <p class="field-hint">Allowed tags: <code>p, h2, h3, h4, ul, ol, li, strong, em, a, blockquote, table, figure</code>. Everything else is stripped on save for security.</p>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Transparency &amp; credits</h2>
                <div class="form-row">
                    <label for="ep-ai">AI-content disclosure <span class="label-optional">(leave blank if none needed)</span></label>
                    <textarea id="ep-ai" name="ai_disclosure" rows="3" maxlength="600"><?= e($form['ai_disclosure']) ?></textarea>
                    <p class="field-hint">Plain-language note shown on the episode page when AI meaningfully assisted the film.</p>
                </div>
                <div class="form-row">
                    <label for="ep-credits">Credits</label>
                    <textarea id="ep-credits" name="credits" rows="4" maxlength="2000"><?= e($form['credits']) ?></textarea>
                    <p class="field-hint">Presenter, director, research, cartography, editor and executive producer.</p>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">SEO</h2>
                <div class="form-row">
                    <label for="ep-seo-title">SEO title <span class="label-optional">(optional override)</span></label>
                    <input type="text" id="ep-seo-title" name="seo_title" value="<?= e($form['seo_title']) ?>" maxlength="180">
                </div>
                <div class="form-row">
                    <label for="ep-seo-desc">Meta description <span class="label-optional">(optional override)</span></label>
                    <textarea id="ep-seo-desc" name="seo_description" rows="3" maxlength="320"><?= e($form['seo_description']) ?></textarea>
                    <p class="field-hint">Aim for 120–155 characters.</p>
                </div>
            </section>
        </div>

        <aside class="admin-form-side">
            <section class="admin-card">
                <h2 class="admin-card-title">Publish settings</h2>
                <div class="form-row">
                    <label for="ep-status">Status</label>
                    <select id="ep-status" name="status">
                        <option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Draft — hidden from the public site</option>
                        <option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Published — live</option>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="ep-date">Publish date</label>
                        <input type="date" id="ep-date" name="publish_date" value="<?= e($form['publish_date']) ?>" required>
                    </div>
                    <div class="form-row">
                        <label for="ep-number">Episode number</label>
                        <input type="number" id="ep-number" name="episode_number" value="<?= e($form['episode_number']) ?>" min="1" max="9999" placeholder="Auto">
                    </div>
                </div>
                <div class="form-row">
                    <label for="ep-category">Category</label>
                    <select id="ep-category" name="category_id">
                        <option value="0">Uncategorised</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"<?= $form['category_id'] === (int) $cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="ep-duration">Duration (MM:SS or HH:MM:SS)</label>
                    <input type="text" id="ep-duration" name="duration" value="<?= e($form['duration']) ?>" placeholder="24:18" pattern="\d{1,3}:[0-5]\d(:[0-5]\d)?" required>
                </div>
                <label class="checkbox-option">
                    <input type="checkbox" name="featured" value="1"<?= $form['featured'] ? ' checked' : '' ?>>
                    <span>Feature this episode on the homepage hero</span>
                </label>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Thumbnail</h2>
                <div class="media-preview">
                    <img src="<?= e(image_url($form['thumbnail'])) ?>" alt="Current episode thumbnail preview" width="320" height="180">
                </div>
                <div class="form-row">
                    <label for="ep-thumbnail">Existing image path</label>
                    <input type="text" id="ep-thumbnail" name="thumbnail" value="<?= e($form['thumbnail']) ?>" maxlength="255" placeholder="assets/img/episodes/my-film.svg">
                </div>
                <div class="form-row">
                    <label for="ep-thumbnail-file">Upload replacement <span class="label-optional">(JPEG, PNG, WebP · max 3 MB)</span></label>
                    <input type="file" id="ep-thumbnail-file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp">
                </div>
                <p class="field-hint">Recommended: 16:9 landscape, 1280 × 720 or larger. Uploads are stored in <code>assets/uploads/YYYY/MM/</code>.</p>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Video source</h2>
                <?php if ($isLocalVideo): ?>
                <video class="media-preview video-preview" controls preload="metadata" playsinline poster="<?= e(image_url($form['thumbnail'])) ?>" src="<?= e(url('/' . $form['video_url'])) ?>"></video>
                <p class="field-hint">Currently playing from your upload: <code><?= e($form['video_url']) ?></code><?= $localVideoBytes > 0 ? ' · ' . e(format_bytes($localVideoBytes)) : '' ?>.</p>
                <?php elseif ($form['video_url'] !== ''): ?>
                <p class="field-hint">Current source: <code><?= e($form['video_url']) ?></code></p>
                <?php endif; ?>

                <div class="form-row">
                    <label for="ep-video-file">Upload a video from your computer <span class="label-optional">(MP4, M4V, WebM, OGV, MOV<?= $videoLimitLabel !== '' ? ' · up to ' . e($videoLimitLabel) : '' ?>)</span></label>
                    <input type="file" id="ep-video-file" name="video_file" accept="video/mp4,video/webm,video/ogg,video/quicktime,video/x-m4v,.mp4,.m4v,.webm,.ogv,.ogg,.mov" data-video-file data-max-bytes="<?= (int) $videoUploadLimit ?>" data-max-label="<?= e($videoLimitLabel) ?>">
                    <p class="field-hint" data-video-file-info>Your file is stored in <code>assets/uploads/videos/YYYY/MM/</code> and played directly on the episode page. Leave this empty to keep the current video.</p>
                </div>

                <?php if ($isLocalVideo): ?>
                <label class="checkbox-option">
                    <input type="checkbox" name="remove_video" value="1">
                    <span>Remove uploaded video (falls back to the URL below, or the placeholder player)</span>
                </label>
                <?php endif; ?>

                <hr class="admin-rule">
                <div class="form-row">
                    <label for="ep-video">Or use a YouTube, Vimeo or MP4 URL</label>
                    <input type="text" inputmode="url" id="ep-video" name="video_url" value="<?= e($form['video_url']) ?>" maxlength="500" placeholder="https://www.youtube.com/watch?v=…">
                    <p class="field-hint">An uploaded file wins over this field. Paste a YouTube/Vimeo link or a direct MP4/WebM/OGV/MOV URL, or leave both empty to show the clearly labelled placeholder player. YouTube embeds use <code>youtube-nocookie.com</code>; Vimeo embeds use <code>dnt=1</code>.</p>
                </div>
            </section>
        </aside>
    </div>

    <div class="admin-save-bar">
        <a class="btn btn-outline" href="<?= e(admin_url('episodes.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary btn-large">Save episode</button>
    </div>
</form>

<div class="upload-hud" data-upload-progress hidden role="status" aria-live="polite">
    <span class="upload-hud-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
    </span>
    <div class="upload-hud-body">
        <div class="upload-hud-head">
            <span class="upload-hud-label" data-upload-progress-label>Uploading video…</span>
            <span class="upload-hud-pct" data-upload-progress-pct>0%</span>
        </div>
        <div class="upload-hud-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-upload-progress-track>
            <div class="upload-hud-bar" data-upload-progress-bar></div>
        </div>
        <p class="upload-hud-meta" data-upload-progress-meta></p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
