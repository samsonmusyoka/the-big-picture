<?php
/**
 * Admin: create / edit a website announcement (notification bar, banner or popup).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$id = get_int('id', 0, 0);
$isEdit = $id > 0;
$announcement = $isEdit ? admin_find($pdo, 'announcements', $id) : null;
if ($isEdit && !$announcement) {
    flash('error', 'That announcement could not be found.');
    admin_redirect('announcements.php');
}

$categories = announcement_categories();
$displayTypes = announcement_display_types();
$tones = announcement_tones();

$form = [
    'title' => $announcement['title'] ?? '',
    'message' => $announcement['message'] ?? '',
    'category' => $announcement['category'] ?? 'general',
    'display_type' => $announcement['display_type'] ?? 'bar',
    'tone' => $announcement['tone'] ?? 'gold',
    'link_label' => $announcement['link_label'] ?? '',
    'link_url' => $announcement['link_url'] ?? '',
    'starts_at' => datetime_local_value($announcement['starts_at'] ?? null),
    'ends_at' => datetime_local_value($announcement['ends_at'] ?? null),
    'priority' => (int) ($announcement['priority'] ?? 0),
    'is_dismissible' => (int) ($announcement['is_dismissible'] ?? 1),
    'status' => $announcement['status'] ?? 'draft',
];
$errors = [];

if (is_post()) {
    require_csrf();
    $form = [
        'title' => post_string('title', 160),
        'message' => post_string('message', 1000),
        'category' => post_string('category', 20),
        'display_type' => post_string('display_type', 20),
        'tone' => post_string('tone', 20),
        'link_label' => post_string('link_label', 80),
        'link_url' => post_string('link_url', 500),
        'starts_at' => post_string('starts_at', 20),
        'ends_at' => post_string('ends_at', 20),
        'priority' => post_int('priority', 0, 0, 99),
        'is_dismissible' => isset($_POST['is_dismissible']) ? 1 : 0,
        'status' => post_string('status', 20) === 'published' ? 'published' : 'draft',
    ];

    if (mb_strlen($form['title']) < 3) {
        $errors[] = 'Title must be at least 3 characters.';
    }
    if (mb_strlen($form['message']) < 3) {
        $errors[] = 'Message must be at least 3 characters.';
    }
    if (!array_key_exists($form['category'], $categories)) {
        $errors[] = 'Choose a valid announcement category.';
    }
    if (!array_key_exists($form['display_type'], $displayTypes)) {
        $errors[] = 'Choose a valid display type.';
    }
    if (!array_key_exists($form['tone'], $tones)) {
        $errors[] = 'Choose a valid colour tone.';
    }
    if ($form['link_url'] !== '' && !valid_link($form['link_url'])) {
        $errors[] = 'Link URL must be a site path such as /support, an anchor like #newsletter or a full http(s) address — or leave the link fields empty.';
    }
    $startsSql = parse_datetime_local($form['starts_at']);
    $endsSql = parse_datetime_local($form['ends_at']);
    if ($startsSql === false) {
        $errors[] = 'Start date is not valid. Use the date & time picker or leave it empty.';
    }
    if ($endsSql === false) {
        $errors[] = 'End date is not valid. Use the date & time picker or leave it empty.';
    }
    if (is_string($startsSql) && is_string($endsSql) && strtotime($endsSql) <= strtotime($startsSql)) {
        $errors[] = 'End date must be after the start date.';
    }
    if ($form['link_url'] === '') {
        $form['link_label'] = '';
    }

    if (!$errors) {
        $params = [
            ':title' => $form['title'],
            ':message' => $form['message'],
            ':category' => $form['category'],
            ':display_type' => $form['display_type'],
            ':tone' => $form['tone'],
            ':link_label' => $form['link_label'],
            ':link_url' => $form['link_url'],
            ':starts_at' => $startsSql,
            ':ends_at' => $endsSql,
            ':priority' => $form['priority'],
            ':is_dismissible' => $form['is_dismissible'],
            ':status' => $form['status'],
        ];
        if ($isEdit) {
            $params[':id'] = $id;
            $pdo->prepare(
                'UPDATE announcements
                    SET title = :title, message = :message, category = :category, display_type = :display_type,
                        tone = :tone, link_label = :link_label, link_url = :link_url, starts_at = :starts_at,
                        ends_at = :ends_at, priority = :priority, is_dismissible = :is_dismissible, status = :status
                  WHERE id = :id'
            )->execute($params);
            $savedId = $id;
        } else {
            $params[':created_by'] = (int) admin_user()['id'];
            $pdo->prepare(
                'INSERT INTO announcements
                    (title, message, category, display_type, tone, link_label, link_url, starts_at, ends_at, priority, is_dismissible, status, created_by)
                 VALUES
                    (:title, :message, :category, :display_type, :tone, :link_label, :link_url, :starts_at, :ends_at, :priority, :is_dismissible, :status, :created_by)'
            )->execute($params);
            $savedId = (int) $pdo->lastInsertId();
        }

        $saved = admin_find($pdo, 'announcements', $savedId);
        $state = $saved ? announcement_state($saved) : 'draft';
        $message = match ($state) {
            'live' => 'Announcement published — it is live on the website now.',
            'scheduled' => 'Announcement saved. It is scheduled to appear automatically on ' . format_date((string) $saved['starts_at'], 'M j, Y · H:i') . '.',
            'expired' => 'Announcement saved, but its end date has already passed — it will not be shown until you extend the schedule.',
            default => 'Announcement saved as a draft. Publish it when you are ready.',
        };
        flash($state === 'expired' ? 'error' : 'success', $message);
        admin_redirect('announcement-edit.php?id=' . $savedId);
    }
}

$currentState = $announcement ? announcement_state($announcement) : 'draft';
$typeIcons = [
    'bar' => '<rect x="3" y="4" width="18" height="5" rx="1.5"/><rect x="3" y="12" width="18" height="8" rx="1.5" opacity=".3"/>',
    'banner' => '<rect x="3" y="4" width="18" height="4" rx="1.5" opacity=".3"/><rect x="3" y="10" width="18" height="10" rx="2"/><path d="M6.5 14h5M6.5 17h8"/>',
    'popup' => '<rect x="3" y="4" width="18" height="16" rx="2" opacity=".3"/><rect x="7" y="8" width="10" height="8" rx="1.5"/><path d="M9.5 11h5M9.5 13.5h3"/>',
];

$adminTitle = $isEdit ? 'Edit announcement' : 'New announcement';
$adminActive = 'announcements';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('announcements.php')) ?>"><span aria-hidden="true">←</span> All announcements</a>
        <p class="admin-page-sub"><?= $isEdit ? 'Update the message, placement or schedule. Changes take effect on the public site as soon as you save.' : 'Write a notice for holidays, maintenance, service interruptions, events or important updates. Published announcements appear and disappear automatically on schedule.' ?></p>
    </div>
    <div class="admin-page-actions">
        <?php if ($isEdit): ?><?= announcement_state_badge($currentState) ?><?php endif; ?>
        <button type="submit" form="announcement-form" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create announcement' ?></button>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-error alert-block" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form id="announcement-form" class="admin-form" action="<?= e(admin_url('announcement-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" data-ann-form>
    <?= csrf_field() ?>
    <div class="admin-form-grid">
        <div class="admin-form-main">
            <section class="admin-card">
                <h2 class="admin-card-title">Message</h2>
                <div class="form-row">
                    <label for="ann-title">Title <span class="req" aria-hidden="true">*</span></label>
                    <input type="text" id="ann-title" name="title" value="<?= e($form['title']) ?>" maxlength="160" required placeholder="e.g. Scheduled maintenance this Sunday" autocomplete="off" data-ann-field="title">
                    <p class="field-hint">Bold lead-in on the notification bar, the heading on a banner and the title of a popup.</p>
                </div>
                <div class="form-row">
                    <label for="ann-message">Message <span class="req" aria-hidden="true">*</span></label>
                    <textarea id="ann-message" name="message" rows="4" maxlength="1000" required placeholder="Tell visitors what is happening, when, and what they should do." data-ann-field="message"><?= e($form['message']) ?></textarea>
                    <p class="field-hint">Plain text only — line breaks are kept. Keep notification-bar messages to one or two short sentences.</p>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="ann-category">Category</label>
                        <select id="ann-category" name="category" data-ann-field="category">
                            <?php foreach ($categories as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $form['category'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-hint">Chooses the matching icon and eyebrow label.</p>
                    </div>
                    <div class="form-row">
                        <label for="ann-tone">Colour tone</label>
                        <select id="ann-tone" name="tone" data-ann-field="tone">
                            <?php foreach ($tones as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $form['tone'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="ann-link-label">Link label <span class="label-optional">(optional)</span></label>
                        <input type="text" id="ann-link-label" name="link_label" value="<?= e($form['link_label']) ?>" maxlength="80" placeholder="e.g. Read the update" autocomplete="off" data-ann-field="link_label">
                    </div>
                    <div class="form-row">
                        <label for="ann-link-url">Link URL <span class="label-optional">(optional)</span></label>
                        <input type="text" id="ann-link-url" name="link_url" value="<?= e($form['link_url']) ?>" maxlength="500" placeholder="/support or https://…" autocomplete="off" data-ann-field="link_url">
                        <p class="field-hint">Site path (<code>/support</code>), anchor (<code>#newsletter</code>) or full <code>https://</code> address. The label defaults to “Learn more”.</p>
                    </div>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">Display</h2>
                    <p class="admin-card-note">One announcement per slot is shown at a time.</p>
                </div>
                <fieldset class="ann-type-fieldset">
                    <legend class="form-label">Where should it appear?</legend>
                    <div class="ann-type-grid">
                        <?php foreach ($displayTypes as $key => $info): ?>
                        <label class="ann-type-option">
                            <input type="radio" name="display_type" value="<?= e($key) ?>"<?= $form['display_type'] === $key ? ' checked' : '' ?> data-ann-field="display_type">
                            <span class="ann-type-card">
                                <span class="ann-type-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $typeIcons[$key] ?? '' ?></svg></span>
                                <span class="ann-type-title"><?= e($info['label']) ?></span>
                                <span class="ann-type-hint"><?= e($info['hint']) ?></span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <label class="checkbox-option">
                    <input type="checkbox" name="is_dismissible" value="1"<?= (int) $form['is_dismissible'] === 1 ? ' checked' : '' ?> data-ann-field="is_dismissible">
                    <span><strong>Visitors can dismiss it.</strong> A dismissed bar or banner stays hidden for that visitor until you edit the announcement again. Untick for critical notices that must stay visible; a popup always gets a close button, but if it is not dismissible it returns on the next page view.</span>
                </label>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">Schedule &amp; publishing</h2>
                    <p class="admin-card-note">Times use the site timezone (<?= e(date_default_timezone_get()) ?>).</p>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="ann-starts">Starts <span class="label-optional">(optional)</span></label>
                        <input type="datetime-local" id="ann-starts" name="starts_at" value="<?= e($form['starts_at']) ?>">
                        <p class="field-hint">Leave empty to start as soon as it is published.</p>
                    </div>
                    <div class="form-row">
                        <label for="ann-ends">Ends <span class="label-optional">(optional)</span></label>
                        <input type="datetime-local" id="ann-ends" name="ends_at" value="<?= e($form['ends_at']) ?>">
                        <p class="field-hint">Leave empty to keep running until you unpublish it.</p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="ann-priority">Priority</label>
                        <input type="number" id="ann-priority" name="priority" value="<?= (int) $form['priority'] ?>" min="0" max="99" step="1">
                        <p class="field-hint">0–99. If several announcements of the same display type are live, the highest priority is shown.</p>
                    </div>
                    <div class="form-row">
                        <label for="ann-status">Status</label>
                        <select id="ann-status" name="status">
                            <option value="draft"<?= $form['status'] !== 'published' ? ' selected' : '' ?>>Draft — hidden from the site</option>
                            <option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Published — show on schedule</option>
                        </select>
                        <p class="field-hint">Published notices appear automatically inside the schedule window and vanish when it ends.</p>
                    </div>
                </div>
            </section>
        </div>

        <aside class="admin-form-side">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">Live preview</h2>
                    <span class="badge badge-muted" data-ann-preview-type-label><?= e($displayTypes[$form['display_type']]['label'] ?? 'Notification bar') ?></span>
                </div>
                <div class="ann-preview" data-ann-preview data-ann-mode="<?= e(array_key_exists($form['display_type'], $displayTypes) ? $form['display_type'] : 'bar') ?>" data-tone="<?= e(array_key_exists($form['tone'], $tones) ? $form['tone'] : 'gold') ?>" aria-hidden="true">
                    <div class="ann-preview-chrome"><span></span><span></span><span></span><i class="ann-preview-url">thebigpicture.example</i></div>
                    <div class="ann-preview-page">
                        <div class="ann-preview-part" data-preview-part="bar">
                            <span class="ann-preview-bar-icon"><?= announcement_icon('general') ?></span>
                            <span class="ann-preview-bar-text"><b data-preview="title">Announcement title</b> · <span data-preview="message">Your message appears here.</span></span>
                            <span class="ann-preview-pill" data-preview="cta">Learn more →</span>
                            <span class="ann-preview-x" data-preview="close">×</span>
                        </div>
                        <div class="ann-preview-header">
                            <span class="ann-preview-brand"><i></i>The Big Picture</span>
                            <span class="ann-preview-nav"><i></i><i></i><i></i><i></i></span>
                        </div>
                        <div class="ann-preview-part ann-preview-banner" data-preview-part="banner">
                            <span class="ann-preview-badge"><?= announcement_icon('general') ?></span>
                            <span class="ann-preview-banner-body">
                                <small data-preview="eyebrow">General notice</small>
                                <b data-preview="title">Announcement title</b>
                                <span data-preview="message">Your message appears here.</span>
                                <span class="ann-preview-pill" data-preview="cta">Learn more →</span>
                            </span>
                            <span class="ann-preview-x" data-preview="close">×</span>
                        </div>
                        <div class="ann-preview-body"><i></i><i></i><i></i><i></i></div>
                        <div class="ann-preview-part ann-preview-popup-layer" data-preview-part="popup">
                            <div class="ann-preview-popup">
                                <span class="ann-preview-badge"><?= announcement_icon('general') ?></span>
                                <small data-preview="eyebrow">General notice</small>
                                <b data-preview="title">Announcement title</b>
                                <span data-preview="message">Your message appears here.</span>
                                <span class="ann-preview-popup-actions">
                                    <span class="ann-preview-pill" data-preview="cta">Learn more →</span>
                                    <span class="ann-preview-ghost">Close</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="admin-card-note">Mirrors the public styling. The notification bar sits at the very top of every page, the banner directly under the site header, and the popup is centred over the page until dismissed.</p>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><h2 class="admin-card-title">Checklist</h2></div>
                <ul class="status-list">
                    <li><span>Live slot</span><strong><?= e(($displayTypes[$form['display_type']]['label'] ?? 'Notification bar')) ?></strong></li>
                    <li><span>Schedule</span><strong><?= ($form['starts_at'] === '' && $form['ends_at'] === '') ? 'Always on' : ($form['starts_at'] !== '' ? e(format_date($form['starts_at'], 'M j, H:i')) : 'Now') . ' → ' . ($form['ends_at'] !== '' ? e(format_date($form['ends_at'], 'M j, H:i')) : 'open') ?></strong></li>
                    <li><span>Status</span><strong><?= announcement_state_badge($currentState) ?></strong></li>
                </ul>
            </section>

            <?php if ($isEdit): ?>
            <section class="admin-card admin-card-danger">
                <h2 class="admin-card-title">Remove announcement</h2>
                <p class="admin-card-note">Deleting is permanent. To take it offline temporarily, set its status to Draft and save, or use Unpublish in the list.</p>
                <button type="submit" form="announcement-delete-form" class="btn btn-danger btn-small">Delete announcement</button>
            </section>
            <?php endif; ?>
        </aside>
    </div>

    <div class="admin-save-bar">
        <p><?= $isEdit ? 'Last updated ' . e(format_date($announcement['updated_at'] ?? '', 'M j, Y · H:i')) : 'New announcements stay hidden until you choose Published.' ?></p>
        <a class="btn btn-outline" href="<?= e(admin_url('announcements.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary btn-large"><?= $isEdit ? 'Save changes' : 'Create announcement' ?></button>
    </div>
</form>

<?php if ($isEdit): ?>
<form id="announcement-delete-form" action="<?= e(admin_url('announcements.php')) ?>" method="post" data-confirm="Delete “<?= e($announcement['title']) ?>”? This cannot be undone." hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>">
</form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
