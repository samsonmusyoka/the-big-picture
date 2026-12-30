<?php
/**
 * Admin: manage social channel links.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();
$iconOptions = ['youtube', 'tiktok', 'instagram', 'x', 'facebook', 'threads', 'patreon', 'link'];

if (is_post()) {
    require_csrf();
    $action = post_string('action', 20);

    if ($action === 'save') {
        $linkId = post_int('id', 0, 0);
        $platform = strtolower(preg_replace('/[^a-z0-9_-]/', '', strtolower(post_string('platform', 40))) ?? '');
        $label = post_string('label', 80);
        $url = post_string('url', 500);
        $handle = post_string('handle', 100);
        $icon = post_string('icon', 40);
        $followers = post_string('followers_label', 40);
        $order = post_int('display_order', 0, 0, 999);
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (!in_array($icon, $iconOptions, true)) {
            $icon = 'link';
        }
        if ($platform === '' || $label === '') {
            flash('error', 'Platform key and label are required.');
        } elseif (!valid_url($url)) {
            flash('error', 'Profile URL must be a full http(s) link.');
        } else {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM social_links WHERE platform = :platform' . ($linkId > 0 ? ' AND id <> :id' : ''));
            $dupParams = [':platform' => $platform];
            if ($linkId > 0) {
                $dupParams[':id'] = $linkId;
            }
            $dup->execute($dupParams);
            if ((int) $dup->fetchColumn() > 0) {
                flash('error', 'A social link with that platform key already exists.');
            } else {
                $params = [
                    ':platform' => $platform, ':label' => $label, ':url' => $url, ':handle' => $handle, ':icon' => $icon,
                    ':followers_label' => $followers, ':display_order' => $order, ':is_active' => $active,
                ];
                if ($linkId > 0) {
                    $params[':id'] = $linkId;
                    $pdo->prepare('UPDATE social_links SET platform = :platform, label = :label, url = :url, handle = :handle, icon = :icon, followers_label = :followers_label, display_order = :display_order, is_active = :is_active WHERE id = :id')->execute($params);
                    flash('success', 'Social link updated.');
                } else {
                    $pdo->prepare('INSERT INTO social_links (platform, label, url, handle, icon, followers_label, display_order, is_active) VALUES (:platform, :label, :url, :handle, :icon, :followers_label, :display_order, :is_active)')->execute($params);
                    flash('success', 'Social link added.');
                }
            }
        }
        admin_redirect('social-links.php');
    }

    if ($action === 'delete') {
        $linkId = post_int('id', 0, 1);
        $pdo->prepare('DELETE FROM social_links WHERE id = :id')->execute([':id' => $linkId]);
        flash('success', 'Social link deleted.');
        admin_redirect('social-links.php');
    }
    admin_redirect('social-links.php');
}

$links = $pdo->query('SELECT * FROM social_links ORDER BY display_order ASC, id ASC')->fetchAll();
$editId = get_int('edit', 0, 0);
$edit = $editId > 0 ? admin_find($pdo, 'social_links', $editId) : null;

$adminTitle = 'Social links';
$adminActive = 'social';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-two-col">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Channels <span class="badge badge-muted"><?= count($links) ?></span></h2>
            <p class="admin-card-note">Active links appear in the footer, homepage social strip, community hub and Organization structured data (<code>sameAs</code>).</p>
        </div>
        <?php if ($links): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Platform</th><th>Handle / note</th><th>Order</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($links as $link): ?>
                    <tr>
                        <td>
                            <strong><?= e($link['label']) ?></strong>
                            <span class="table-sub"><code><?= e($link['platform']) ?></code> · <?= e($link['icon']) ?> · <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(excerpt_text($link['url'], 42)) ?> ↗</a></span>
                        </td>
                        <td><?= e($link['handle'] ?: '—') ?><span class="table-sub"><?= e($link['followers_label'] ?? '') ?></span></td>
                        <td><?= (int) $link['display_order'] ?></td>
                        <td><?= (int) $link['is_active'] === 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-muted">Hidden</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="table-link" href="<?= e(admin_url('social-links.php?edit=' . (int) $link['id'] . '#social-form')) ?>">Edit</a>
                                <form action="<?= e(admin_url('social-links.php')) ?>" method="post" data-confirm="Delete the <?= e($link['label']) ?> link?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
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
        <p class="admin-empty">No social links yet.</p>
        <?php endif; ?>
        <div class="demo-banner demo-banner-compact" role="note">
            <span class="demo-banner-tag">Placeholders</span>
            <p>The seeded profile URLs are illustrative launch placeholders. Verify every account before going live, or set a link to Hidden.</p>
        </div>
    </section>

    <aside class="admin-form-side">
        <section class="admin-card" id="social-form">
            <h2 class="admin-card-title"><?= $edit ? 'Edit social link' : 'Add social link' ?></h2>
            <form action="<?= e(admin_url('social-links.php')) ?>" method="post" class="admin-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
                <div class="form-grid">
                    <div class="form-row">
                        <label for="social-platform">Platform key</label>
                        <input type="text" id="social-platform" name="platform" value="<?= e($edit['platform'] ?? '') ?>" maxlength="40" required placeholder="youtube">
                        <p class="field-hint">Lowercase letters, numbers, hyphens, underscores.</p>
                    </div>
                    <div class="form-row">
                        <label for="social-label">Label</label>
                        <input type="text" id="social-label" name="label" value="<?= e($edit['label'] ?? '') ?>" maxlength="80" required placeholder="YouTube">
                    </div>
                </div>
                <div class="form-row">
                    <label for="social-url">Profile URL</label>
                    <input type="url" id="social-url" name="url" value="<?= e($edit['url'] ?? '') ?>" maxlength="500" required placeholder="https://www.youtube.com/@YourHandle">
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="social-handle">Handle</label>
                        <input type="text" id="social-handle" name="handle" value="<?= e($edit['handle'] ?? '') ?>" maxlength="100" placeholder="@TheBigPictureExplained">
                    </div>
                    <div class="form-row">
                        <label for="social-icon">Icon</label>
                        <select id="social-icon" name="icon">
                            <?php foreach ($iconOptions as $icon): ?>
                            <option value="<?= e($icon) ?>"<?= ($edit['icon'] ?? 'link') === $icon ? ' selected' : '' ?>><?= e(ucfirst($icon)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <label for="social-note">Short description / follower note</label>
                    <input type="text" id="social-note" name="followers_label" value="<?= e($edit['followers_label'] ?? '') ?>" maxlength="40" placeholder="Documentaries & explainers">
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="social-order">Display order</label>
                        <input type="number" id="social-order" name="display_order" value="<?= (int) ($edit['display_order'] ?? (count($links) + 1)) ?>" min="0" max="999">
                    </div>
                </div>
                <label class="checkbox-option">
                    <input type="checkbox" name="is_active" value="1"<?= !$edit || (int) $edit['is_active'] === 1 ? ' checked' : '' ?>>
                    <span>Active — show on the website</span>
                </label>
                <div class="admin-subform-actions">
                    <button type="submit" class="btn btn-primary"><?= $edit ? 'Update link' : 'Add link' ?></button>
                    <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(admin_url('social-links.php')) ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
