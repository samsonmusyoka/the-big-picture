<?php
/**
 * Admin: view orders (demo orders by default).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'shop_manager']);
$pdo = db();

$status = get_string('status', 20);
$statuses = ['pending', 'paid', 'processing', 'shipped', 'cancelled'];
if (!in_array($status, $statuses, true)) {
    $status = '';
}
$q = get_string('q', 100);

$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'o.status = :status';
    $params[':status'] = $status;
}
if ($q !== '') {
    $where[] = '(o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_email LIKE :q3)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$sql = 'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count FROM orders o'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY o.created_at DESC, o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusCounts = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM orders GROUP BY status')->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['c'];
}
$totalOrders = array_sum($statusCounts);

$adminTitle = 'Orders';
$adminActive = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <div class="admin-tabs" role="navigation" aria-label="Filter orders by status">
        <a class="admin-tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(admin_url('orders.php')) ?>">All <span><?= $totalOrders ?></span></a>
        <?php foreach ($statuses as $s): ?>
        <a class="admin-tab<?= $status === $s ? ' is-active' : '' ?>" href="<?= e(admin_url('orders.php?status=' . $s)) ?>"><?= e(ucfirst($s)) ?> <span><?= (int) ($statusCounts[$s] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </div>
    <div class="admin-toolbar-actions">
        <form class="admin-inline-search" action="<?= e(admin_url('orders.php')) ?>" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr-only" for="order-search">Search orders</label>
            <input type="search" id="order-search" name="q" value="<?= e($q) ?>" placeholder="Order number, name or email…">
            <button type="submit" class="btn btn-small btn-outline">Search</button>
        </form>
    </div>
</div>

<div class="demo-banner demo-banner-compact" role="note">
    <span class="demo-banner-tag">Demo commerce</span>
    <p>Orders shown here were created by the demo checkout or seeded as examples. No payment has been collected. Connect a real payment provider and fulfilment workflow before treating orders as live sales.</p>
</div>

<section class="admin-card">
    <?php if ($orders): ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th><th class="text-right">Action</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?= e($order['order_number']) ?></strong><span class="table-sub"><?= e(ucfirst((string) $order['payment_method'])) ?> checkout</span></td>
                    <td><?= e($order['customer_name']) ?><span class="table-sub"><?= e($order['customer_email']) ?></span></td>
                    <td><?= (int) $order['item_count'] ?></td>
                    <td><strong><?= e(money((float) $order['total'])) ?></strong><span class="table-sub"><?= e(strtoupper((string) $order['currency'])) ?></span></td>
                    <td><?= admin_status_badge((string) $order['status']) ?></td>
                    <td><?= admin_status_badge((string) $order['payment_status']) ?></td>
                    <td><?= e(format_date($order['created_at'], 'M j, Y')) ?><span class="table-sub"><?= e(format_date($order['created_at'], 'H:i')) ?></span></td>
                    <td class="text-right"><a class="table-link" href="<?= e(admin_url('order-view.php?id=' . (int) $order['id'])) ?>">View order</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="admin-empty-state">
        <h2>No orders found.</h2>
        <p>Try clearing the filter. New demo orders will appear here when someone completes the demo checkout.</p>
        <a class="btn btn-primary" href="<?= e(url('/merch')) ?>" target="_blank" rel="noopener">Open the demo shop ↗</a>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
