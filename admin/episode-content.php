<?php
/**
 * Admin: manage chapters and sources for one episode.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);
$pdo = db();

$id = get_int('id', 0, 1);
$episode = admin_find($pdo, 'episodes', $id);
if (!$episode) {
    flash('error', 'That episode could not be found.');
    admin_redirect('episodes.php');
}

if (is_post()) {
    require_csrf();
    $action = post_string('action', 30);

    if ($action === 'add_chapter') {
        $title = post_string('title', 180);
        $startRaw = post_string('start', 12);
        $start = parse_duration_input($startRaw);
        $summary = post_string('summary', 400);
        $order = post_int('sort_order', 0, 0, 9999);
        if (mb_strlen($title) < 2) {
            flash('error', 'Chapter title is required.');
        } elseif ($start === null) {
            flash('error', 'Start time must look like MM:SS or HH:MM:SS (for example 02:12).');
        } else {
            if ($order === 0) {
                $nextStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM episode_chapters WHERE episode_id = :id');
                $nextStmt->execute([':id' => $id]);
                $order = (int) $nextStmt->fetchColumn();
            }
            $stmt = $pdo->prepare('INSERT INTO episode_chapters (episode_id, title, start_seconds, summary, sort_order) VALUES (:episode_id, :title, :start_seconds, :summary, :sort_order)');
            $stmt->execute([
                ':episode_id' => $id,
                ':title' => $title,
                ':start_seconds' => $start,
                ':summary' => $summary !== '' ? $summary : null,
                ':sort_order' => $order,
            ]);
            flash('success', 'Chapter added.');
        }
        admin_redirect('episode-content.php?id=' . $id . '#chapters');
    }

    if ($action === 'delete_chapter') {
        $chapterId = post_int('chapter_id', 0, 1);
        $stmt = $pdo->prepare('DELETE FROM episode_chapters WHERE id = :id AND episode_id = :episode_id');
        $stmt->execute([':id' => $chapterId, ':episode_id' => $id]);
        flash('success', $stmt->rowCount() ? 'Chapter deleted.' : 'Chapter not found.');
        admin_redirect('episode-content.php?id=' . $id . '#chapters');
    }

    if ($action === 'add_source') {
        $title = post_string('title', 240);
        $publisher = post_string('publisher', 160);
        $url = post_string('url', 500);
        $order = post_int('sort_order', 0, 0, 9999);
        if (mb_strlen($title) < 2) {
            flash('error', 'Source title is required.');
        } elseif (!valid_url($url)) {
            flash('error', 'Source URL must be a full http(s) link.');
        } else {
            if ($order === 0) {
                $nextStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM episode_sources WHERE episode_id = :id');
                $nextStmt->execute([':id' => $id]);
                $order = (int) $nextStmt->fetchColumn();
            }
            $stmt = $pdo->prepare('INSERT INTO episode_sources (episode_id, title, publisher, url, sort_order) VALUES (:episode_id, :title, :publisher, :url, :sort_order)');
            $stmt->execute([
                ':episode_id' => $id,
                ':title' => $title,
                ':publisher' => $publisher !== '' ? $publisher : null,
                ':url' => $url,
                ':sort_order' => $order,
            ]);
            flash('success', 'Source added.');
        }
        admin_redirect('episode-content.php?id=' . $id . '#sources');
    }

    if ($action === 'delete_source') {
        $sourceId = post_int('source_id', 0, 1);
        $stmt = $pdo->prepare('DELETE FROM episode_sources WHERE id = :id AND episode_id = :episode_id');
        $stmt->execute([':id' => $sourceId, ':episode_id' => $id]);
        flash('success', $stmt->rowCount() ? 'Source deleted.' : 'Source not found.');
        admin_redirect('episode-content.php?id=' . $id . '#sources');
    }
}

$chapters = get_episode_chapters($id);
$sources = get_episode_sources($id);

$adminTitle = 'Chapters & sources';
$adminActive = 'episodes';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('episodes.php')) ?>"><span aria-hidden="true">←</span> All episodes</a>
        <p class="admin-page-sub"><strong><?= e($episode['title']) ?></strong> · Episode <?= (int) $episode['episode_number'] ?> · <?= e(ucfirst((string) $episode['status'])) ?></p>
    </div>
    <div class="admin-page-actions">
        <a class="btn btn-outline" href="<?= e(admin_url('episode-edit.php?id=' . $id)) ?>">Edit episode details</a>
        <?php if ($episode['status'] === 'published'): ?><a class="btn btn-outline" href="<?= e(url('/documentary/' . $episode['slug'])) ?>" target="_blank" rel="noopener">View live ↗</a><?php endif; ?>
    </div>
</div>

<div class="admin-two-col">
    <section class="admin-card" id="chapters">
        <div class="admin-card-head">
            <h2>Chapters <span class="badge badge-muted"><?= count($chapters) ?></span></h2>
            <p class="admin-card-note">Shown on the episode page so viewers can jump to a moment.</p>
        </div>

        <?php if ($chapters): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Start</th><th>Chapter</th><th>Order</th><th class="text-right">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($chapters as $chapter): ?>
                    <tr>
                        <td><code><?= e(format_duration((int) $chapter['start_seconds'])) ?></code></td>
                        <td><strong><?= e($chapter['title']) ?></strong><?php if (!empty($chapter['summary'])): ?><span class="table-sub"><?= e($chapter['summary']) ?></span><?php endif; ?></td>
                        <td><?= (int) $chapter['sort_order'] ?></td>
                        <td class="text-right">
                            <form action="<?= e(admin_url('episode-content.php?id=' . $id)) ?>" method="post" data-confirm="Delete chapter “<?= e($chapter['title']) ?>”?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_chapter">
                                <input type="hidden" name="chapter_id" value="<?= (int) $chapter['id'] ?>">
                                <button type="submit" class="table-link table-link-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="admin-empty">No chapters yet. Add the first one below.</p>
        <?php endif; ?>

        <form class="admin-subform" action="<?= e(admin_url('episode-content.php?id=' . $id)) ?>#chapters" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_chapter">
            <h3>Add a chapter</h3>
            <div class="form-grid form-grid-3">
                <div class="form-row">
                    <label for="ch-start">Start time</label>
                    <input type="text" id="ch-start" name="start" placeholder="02:12" pattern="\d{1,3}:[0-5]\d(:[0-5]\d)?" required>
                </div>
                <div class="form-row">
                    <label for="ch-order">Sort order <span class="label-optional">(optional)</span></label>
                    <input type="number" id="ch-order" name="sort_order" min="0" max="9999" placeholder="Auto">
                </div>
                <div class="form-row">
                    <label for="ch-title">Chapter title</label>
                    <input type="text" id="ch-title" name="title" maxlength="180" required placeholder="Oil, pipelines and leverage">
                </div>
            </div>
            <div class="form-row">
                <label for="ch-summary">Short summary <span class="label-optional">(optional)</span></label>
                <input type="text" id="ch-summary" name="summary" maxlength="400" placeholder="One sentence describing this section of the film.">
            </div>
            <button type="submit" class="btn btn-primary"><?= admin_icon('plus') ?> Add chapter</button>
        </form>
    </section>

    <section class="admin-card" id="sources">
        <div class="admin-card-head">
            <h2>Sources &amp; further reading <span class="badge badge-muted"><?= count($sources) ?></span></h2>
            <p class="admin-card-note">Linked publicly under the film to document the evidence base.</p>
        </div>

        <?php if ($sources): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Source</th><th>Order</th><th class="text-right">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($sources as $source): ?>
                    <tr>
                        <td>
                            <strong><?= e($source['title']) ?></strong>
                            <span class="table-sub"><?= e($source['publisher'] ?? '') ?><?= !empty($source['publisher']) ? ' · ' : '' ?><a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(excerpt_text($source['url'], 52)) ?> ↗</a></span>
                        </td>
                        <td><?= (int) $source['sort_order'] ?></td>
                        <td class="text-right">
                            <form action="<?= e(admin_url('episode-content.php?id=' . $id)) ?>" method="post" data-confirm="Delete source “<?= e($source['title']) ?>”?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_source">
                                <input type="hidden" name="source_id" value="<?= (int) $source['id'] ?>">
                                <button type="submit" class="table-link table-link-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="admin-empty">No sources yet. Add the first one below.</p>
        <?php endif; ?>

        <form class="admin-subform" action="<?= e(admin_url('episode-content.php?id=' . $id)) ?>#sources" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_source">
            <h3>Add a source</h3>
            <div class="form-row">
                <label for="src-title">Title</label>
                <input type="text" id="src-title" name="title" maxlength="240" required placeholder="World Bank country overview">
            </div>
            <div class="form-grid">
                <div class="form-row">
                    <label for="src-publisher">Publisher <span class="label-optional">(optional)</span></label>
                    <input type="text" id="src-publisher" name="publisher" maxlength="160" placeholder="World Bank">
                </div>
                <div class="form-row">
                    <label for="src-order">Sort order <span class="label-optional">(optional)</span></label>
                    <input type="number" id="src-order" name="sort_order" min="0" max="9999" placeholder="Auto">
                </div>
            </div>
            <div class="form-row">
                <label for="src-url">URL</label>
                <input type="url" id="src-url" name="url" maxlength="500" required placeholder="https://…">
            </div>
            <button type="submit" class="btn btn-primary"><?= admin_icon('plus') ?> Add source</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
