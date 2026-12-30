<?php
/**
 * Admin: website announcements list (notification bar, banner, popup notices).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

if (is_post()) {
    require_csrf();
    $action = post_string('action', 20);
    $id = post_int('id', 0, 1);

    if ($action === 'toggle') {
        $row = admin_find($pdo, 'announcements', $id);
        if (!$row) {
            flash('error', 'That announcement could not be found.');
        } else {
            $newStatus = $row['status'] === 'published' ? 'draft' : 'published';
            $pdo->prepare('UPDATE announcements SET status = :status WHERE id = :id')->execute([':status' => $newStatus, ':id' => $id]);
            if ($newStatus === 'published') {
                $row['status'] = 'published';
                $state = announcement_state($row);
                if ($state === 'scheduled') {
                    flash('success', 'Announcement published. It is scheduled and will appear automatically on ' . format_date((string) $row['starts_at'], 'M j, Y · H:i') . '.');
                } elseif ($state === 'expired') {
                    flash('error', 'Announcement published, but its end date is already in the past — update the schedule to make it visible.');
                } else {
                    flash('success', 'Announcement published. It is live on the website now.');
                }
            } else {
                flash('success', 'Announcement unpublished. It no longer appears on the website.');
            }
        }
        admin_redirect('announcements.php');
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', $stmt->rowCount() ? 'Announcement deleted.' : 'Announcement not found.');
        admin_redirect('announcements.php');
    }
    admin_redirect('announcements.php');
}

$rows = $pdo->query('SELECT * FROM announcements ORDER BY priority DESC, COALESCE(starts_at, created_at) DESC, id DESC')->fetchAll();
foreach ($rows as &$row) {
    $row['state'] = announcement_state($row);
}
unset($row);

$counts = ['all' => count($rows), 'live' => 0, 'scheduled' => 0, 'expired' => 0, 'draft' => 0];
foreach ($rows as $row) {
    $counts[$row['state']]++;
}

$filter = get_string('status', 20);
if (!in_array($filter, ['live', 'scheduled', 'expired', 'draft'], true)) {
    $filter = '';
}
$items = $filter === '' ? $rows : array_values(array_filter($rows, static fn(array $r): bool => $r['state'] === $filter));

$displayTypes = announcement_display_types();
$toneLabels = ['gold' => 'Gold', 'info' => 'Blue', 'success' => 'Green', 'warning' => 'Amber', 'danger' => 'Red'];

$adminTitle = 'Announcements';
$adminActive = 'announcements';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter announcements">
        <a class="admin-tab<?= $filter === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('announcements.php')) ?>">All <span><?= $counts['all'] ?></span></a>
        <a class="admin-tab<?= $filter === 'live' ? ' is-active' : '' ?>" href="<?= e(admin_url('announcements.php?status=live')) ?>">Live <span><?= $counts['live'] ?></span></a>
        <a class="admin-tab<?= $filter === 'scheduled' ? ' is-active' : '' ?>" href="<?= e(admin_url('announcements.php?status=scheduled')) ?>">Scheduled <span><?= $counts['scheduled'] ?></span></a>
        <a class="admin-tab<?= $filter === 'expired' ? ' is-active' : '' ?>" href="<?= e(admin_url('announcements.php?status=expired')) ?>">Expired <span><?= $counts['expired'] ?></span></a>
        <a class="admin-tab<?= $filter === 'draft' ? ' is-active' : '' ?>" href="<?= e(admin_url('announcements.php?status=draft')) ?>">Drafts <span><?= $counts['draft'] ?></span></a>
    </div>
    <div class="admin-toolbar-actions">
        <a class="btn btn-primary" href="<?= e(admin_url('announcement-edit.php')) ?>"><?= admin_icon('plus') ?> New announcement</a>
    </div>
</div>

<section class="admin-card">
    <?php if ($items): ?>
    <div class="table-wrap">
        <table class="admin-table ann-admin-table">
            <thead>
                <tr><th>Announcement</th><th>Display</th><th>Schedule</th><th>Status</th><th class="text-right">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <?php $type = $displayTypes[$item['display_type']] ?? $displayTypes['bar']; ?>
                <tr>
                    <td>
                        <strong><?= e($item['title']) ?></strong>
                        <span class="table-sub"><?= e(excerpt_text((string) $item['message'], 90)) ?></span>
                        <span class="table-sub"><?= e(announcement_category_label((string) $item['category'])) ?><?= $item['link_url'] !== '' ? ' · links to ' . e(excerpt_text((string) $item['link_url'], 40)) : '' ?></span>
                    </td>
                    <td>
                        <span class="ann-chip"><span class="ann-dot ann-dot-<?= e($item['tone']) ?>"></span><?= e($type['label']) ?></span>
                        <span class="table-sub"><?= e($toneLabels[$item['tone']] ?? 'Gold') ?><?= (int) $item['is_dismissible'] === 1 ? ' · dismissible' : ' · always on' ?></span>
                    </td>
                    <td>
                        <?php if ($item['starts_at'] === null && $item['ends_at'] === null): ?>
                        <span>Always on</span>
                        <span class="table-sub">Runs until unpublished</span>
                        <?php else: ?>
                        <span><?= $item['starts_at'] ? e(format_date($item['starts_at'], 'M j, Y · H:i')) : 'Starts immediately' ?></span>
                        <span class="table-sub">→ <?= $item['ends_at'] ? e(format_date($item['ends_at'], 'M j, Y · H:i')) : 'No end date' ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= announcement_state_badge((string) $item['state']) ?>
                        <span class="table-sub">Priority <?= (int) $item['priority'] ?></span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a class="table-link" href="<?= e(admin_url('announcement-edit.php?id=' . (int) $item['id'])) ?>">Edit</a>
                            <form action="<?= e(admin_url('announcements.php')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="table-link"><?= $item['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                            </form>
                            <form action="<?= e(admin_url('announcements.php')) ?>" method="post" data-confirm="Delete “<?= e($item['title']) ?>”? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="table-link table-link-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php elseif ($filter !== ''): ?>
    <div class="admin-empty-state">
        <h2>No <?= e($filter) ?> announcements.</h2>
        <p>Try another filter, or create a new announcement.</p>
        <a class="btn btn-outline" href="<?= e(admin_url('announcements.php')) ?>">Show all announcements</a>
    </div>
    <?php else: ?>
    <div class="admin-empty-state">
        <h2>No announcements yet.</h2>
        <p>Create a notification bar, banner or popup to let visitors know about holidays, maintenance, interruptions, events and important updates. Published notices appear and disappear on schedule.</p>
        <a class="btn btn-primary" href="<?= e(admin_url('announcement-edit.php')) ?>"><?= admin_icon('plus') ?> New announcement</a>
    </div>
    <?php endif; ?>

    <div class="admin-note-box">
        <strong>How visibility works.</strong> An announcement appears on the public site only while its status is <em>Published</em> and the current time falls inside its schedule (blank start = live immediately, blank end = runs until unpublished).
        One slot per display type is shown at a time: when several announcements of the same type are live, the highest <em>priority</em> wins.
        Visitors who dismiss a bar or banner stop seeing it until you edit that announcement; popups are shown again only after an edit.
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
