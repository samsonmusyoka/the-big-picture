<?php
/**
 * Admin: contact inbox (list + single message view).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$statuses = ['new', 'read', 'replied', 'archived'];
$topics = ['general', 'business', 'corrections', 'sponsorship', 'press'];

if (is_post()) {
    require_csrf();
    $action = post_string('action', 30);
    $msgId = post_int('id', 0, 1);
    if ($action === 'update_status') {
        $newStatus = post_string('status', 20);
        if (in_array($newStatus, $statuses, true)) {
            $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id')->execute([':status' => $newStatus, ':id' => $msgId]);
            flash('success', 'Message marked as ' . $newStatus . '.');
            admin_redirect('messages.php?id=' . $msgId);
        }
        flash('error', 'Invalid message status.');
        admin_redirect('messages.php?id=' . $msgId);
    }
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = :id')->execute([':id' => $msgId]);
        flash('success', 'Message deleted.');
        admin_redirect('messages.php');
    }
    admin_redirect('messages.php');
}

$viewId = get_int('id', 0, 0);
if ($viewId > 0) {
    $message = admin_find($pdo, 'contact_messages', $viewId);
    if (!$message) {
        flash('error', 'That message could not be found.');
        admin_redirect('messages.php');
    }
    $adminTitle = 'Message from ' . $message['name'];
    $adminActive = 'messages';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="admin-page-head">
        <div>
            <a class="back-link" href="<?= e(admin_url('messages.php')) ?>"><span aria-hidden="true">←</span> All messages</a>
            <p class="admin-page-sub">Received <?= e(format_date($message['created_at'], 'F j, Y \a\t H:i')) ?> · <?= e(admin_topic_label((string) $message['topic'])) ?></p>
        </div>
        <div class="admin-page-actions">
            <?= admin_status_badge((string) $message['status']) ?>
            <a class="btn btn-primary" href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: ' . $message['subject']) ?>">Reply by email</a>
        </div>
    </div>

    <div class="admin-two-col">
        <section class="admin-card">
            <div class="admin-card-head">
                <h2><?= e($message['subject']) ?></h2>
            </div>
            <div class="message-meta">
                <p><strong><?= e($message['name']) ?></strong> &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;</p>
            </div>
            <div class="message-body"><?= nl2br(e($message['message'])) ?></div>
            <div class="admin-note-box">
                <p class="eyebrow eyebrow-gold">Internal handling note</p>
                <p>Replying by email does not automatically update this message. After you reply, set the status to “Replied”. For corrections, follow the <a href="<?= e(url('/corrections-policy')) ?>" target="_blank" rel="noopener">Corrections Policy</a> and log verified changes on the article or episode.</p>
            </div>
        </section>

        <aside class="admin-form-side">
            <section class="admin-card">
                <h2 class="admin-card-title">Message details</h2>
                <dl class="admin-detail-list">
                    <div><dt>From</dt><dd><?= e($message['name']) ?></dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></dd></div>
                    <div><dt>Topic</dt><dd><?= e(admin_topic_label((string) $message['topic'])) ?></dd></div>
                    <div><dt>Received</dt><dd><?= e(format_date($message['created_at'], 'M j, Y · H:i')) ?></dd></div>
                    <div><dt>Status</dt><dd><?= admin_status_badge((string) $message['status']) ?></dd></div>
                </dl>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Update status</h2>
                <form action="<?= e(admin_url('messages.php?id=' . $viewId)) ?>" method="post" class="admin-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="<?= $viewId ?>">
                    <div class="form-row">
                        <label for="msg-status">Status</label>
                        <select id="msg-status" name="status">
                            <?php foreach (['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'] as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $message['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save status</button>
                </form>
            </section>

            <section class="admin-card admin-card-danger">
                <h2 class="admin-card-title">Delete message</h2>
                <p class="admin-card-note">Permanent. Export or note anything you need for the correction log first.</p>
                <form action="<?= e(admin_url('messages.php')) ?>" method="post" data-confirm="Permanently delete the message from <?= e($message['name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $viewId ?>">
                    <button type="submit" class="btn btn-danger btn-block">Delete message</button>
                </form>
            </section>
        </aside>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$status = get_string('status', 20);
if (!in_array($status, $statuses, true)) {
    $status = '';
}
$topic = get_string('topic', 20);
if (!in_array($topic, $topics, true)) {
    $topic = '';
}
$q = get_string('q', 100);

$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($topic !== '') {
    $where[] = 'topic = :topic';
    $params[':topic'] = $topic;
}
if ($q !== '') {
    $where[] = '(name LIKE :q1 OR email LIKE :q2 OR subject LIKE :q3 OR message LIKE :q4)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
$stmt = $pdo->prepare('SELECT * FROM contact_messages' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC');
$stmt->execute($params);
$messages = $stmt->fetchAll();

$counts = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM contact_messages GROUP BY status')->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['c'];
}
$totalMessages = array_sum($counts);

$adminTitle = 'Messages';
$adminActive = 'messages';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter messages by status">
        <a class="admin-tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('messages.php')) ?>">All <span><?= $totalMessages ?></span></a>
        <?php foreach ($statuses as $s): ?>
        <a class="admin-tab<?= $status === $s ? ' is-active' : '' ?>" href="<?= e(admin_url('messages.php?status=' . $s)) ?>"><?= e(ucfirst($s)) ?> <span><?= (int) ($counts[$s] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('messages.php')) ?>" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr-only" for="msg-topic-filter">Filter by topic</label>
            <select id="msg-topic-filter" name="topic">
                <option value="">All topics</option>
                <?php foreach ($topics as $t): ?>
                <option value="<?= e($t) ?>"<?= $topic === $t ? ' selected' : '' ?>><?= e(admin_topic_label($t)) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="msg-search">Search messages</label>
            <input type="search" id="msg-search" name="q" value="<?= e($q) ?>" placeholder="Name, email, subject, text…">
            <button type="submit" class="btn btn-small btn-outline">Filter</button>
        </form>
    </div>
</div>

<section class="admin-card">
    <?php if ($messages): ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>From</th><th>Subject</th><th>Topic</th><th>Status</th><th>Received</th><th class="text-right">Action</th></tr></thead>
            <tbody>
                <?php foreach ($messages as $msg): ?>
                <tr class="<?= $msg['status'] === 'new' ? 'row-unread' : '' ?>">
                    <td><strong><?= e($msg['name']) ?></strong><span class="table-sub"><?= e($msg['email']) ?></span></td>
                    <td><?= e($msg['subject']) ?><span class="table-sub"><?= e(excerpt_text((string) $msg['message'], 86)) ?></span></td>
                    <td><?= e(admin_topic_label((string) $msg['topic'])) ?></td>
                    <td><?= admin_status_badge((string) $msg['status']) ?></td>
                    <td><?= e(format_date($msg['created_at'], 'M j, Y')) ?><span class="table-sub"><?= e(format_date($msg['created_at'], 'H:i')) ?></span></td>
                    <td class="text-right"><a class="table-link" href="<?= e(admin_url('messages.php?id=' . (int) $msg['id'])) ?>">Open</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="admin-empty-state">
        <h2>No messages found.</h2>
        <p><?= ($status !== '' || $topic !== '' || $q !== '') ? 'Try clearing the filters.' : 'Messages sent through the public contact form will appear here.' ?></p>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
