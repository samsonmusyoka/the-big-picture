<?php
/**
 * Admin: export newsletter subscribers as CSV (POST + CSRF only).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'editor']);

if (!is_post()) {
    admin_redirect('subscribers.php');
}
require_csrf();

$includeUnsubscribed = isset($_POST['include_unsubscribed']);
$includeSource = isset($_POST['include_source']);

$sql = 'SELECT email, name, status, source, created_at FROM newsletter_subscribers';
if (!$includeUnsubscribed) {
    $sql .= " WHERE status = 'subscribed'";
}
$sql .= ' ORDER BY created_at ASC, id ASC';
$rows = db()->query($sql)->fetchAll();

$filename = 'the-big-picture-subscribers-' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}

// UTF-8 BOM so Excel shows accented characters correctly.
fwrite($out, "\xEF\xBB\xBF");

$headers = ['Email', 'Name', 'Status'];
if ($includeSource) {
    $headers[] = 'Source';
}
$headers[] = 'Created at (UTC)';
fputcsv($out, $headers, ',', '"', '');

// Neutralise spreadsheet formula injection (=, +, -, @ at the start of a cell).
$safe = static function (?string $value): string {
    $value = (string) $value;
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
};

foreach ($rows as $row) {
    $line = [
        $safe($row['email']),
        $safe($row['name'] ?? ''),
        $safe($row['status']),
    ];
    if ($includeSource) {
        $line[] = $safe($row['source']);
    }
    $line[] = $safe($row['created_at']);
    fputcsv($out, $line, ',', '"', '');
}

fclose($out);
exit;
