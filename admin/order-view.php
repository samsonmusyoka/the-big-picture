<?php
/**
 * Admin: view a single order and update its status.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin', 'shop_manager']);
$pdo = db();

$id = get_int('id', 0, 1);
$order = admin_find($pdo, 'orders', $id);
if (!$order) {
    flash('error', 'That order could not be found.');
    admin_redirect('orders.php');
}

if (is_post()) {
    require_csrf();
    $status = post_string('status', 20);
    $paymentStatus = post_string('payment_status', 20);
    $statuses = ['pending', 'paid', 'processing', 'shipped', 'cancelled'];
    $paymentStatuses = ['demo_unpaid', 'pending', 'paid', 'refunded'];
    if (!in_array($status, $statuses, true) || !in_array($paymentStatus, $paymentStatuses, true)) {
        flash('error', 'Please choose valid order and payment statuses.');
    } else {
        $pdo->prepare('UPDATE orders SET status = :status, payment_status = :payment_status WHERE id = :id')
            ->execute([':status' => $status, ':payment_status' => $paymentStatus, ':id' => $id]);
        flash('success', 'Order ' . $order['order_number'] . ' updated.');
    }
    admin_redirect('order-view.php?id=' . $id);
}

$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id ASC');
$stmt->execute([':id' => $id]);
$items = $stmt->fetchAll();
$order = admin_find($pdo, 'orders', $id);

$adminTitle = 'Order ' . $order['order_number'];
$adminActive = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('orders.php')) ?>"><span aria-hidden="true">←</span> All orders</a>
        <p class="admin-page-sub">Placed <?= e(format_date($order['created_at'], 'F j, Y \a\t H:i')) ?> · <?= e(ucfirst((string) $order['payment_method'])) ?> checkout</p>
    </div>
    <div class="admin-page-actions">
        <?= admin_status_badge((string) $order['status']) ?>
        <?= admin_status_badge((string) $order['payment_status']) ?>
    </div>
</div>

<div class="demo-banner demo-banner-compact" role="note">
    <span class="demo-banner-tag">Demo order</span>
    <p>No payment has been collected and no goods should be shipped for demo orders. Status controls exist so the workflow can be tested before a live payment provider is connected.</p>
</div>

<div class="admin-two-col">
    <section class="admin-card">
        <div class="admin-card-head"><h2>Items</h2><span class="badge badge-muted"><?= count($items) ?> line<?= count($items) === 1 ? '' : 's' ?></span></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Product</th><th>Size</th><th>Unit price</th><th>Qty</th><th class="text-right">Line total</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= e($item['product_name']) ?></strong><?php if (!empty($item['product_id'])): ?><span class="table-sub"><a href="<?= e(admin_url('product-edit.php?id=' . (int) $item['product_id'])) ?>">Product #<?= (int) $item['product_id'] ?></a></span><?php endif; ?></td>
                        <td><?= e($item['size'] ?: '—') ?></td>
                        <td><?= e(money((float) $item['unit_price'])) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td class="text-right"><strong><?= e(money((float) $item['line_total'])) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th colspan="4" class="text-right">Subtotal</th><td class="text-right"><?= e(money((float) $order['subtotal'])) ?></td></tr>
                    <tr><th colspan="4" class="text-right">Shipping</th><td class="text-right"><?= e((float) $order['shipping'] > 0 ? money((float) $order['shipping']) : 'Free') ?></td></tr>
                    <tr class="admin-total-row"><th colspan="4" class="text-right">Total (not charged)</th><td class="text-right"><?= e(money((float) $order['total'])) ?> <?= e(strtoupper((string) $order['currency'])) ?></td></tr>
                </tfoot>
            </table>
        </div>
        <?php if (!empty($order['notes'])): ?>
        <div class="admin-note-box">
            <p class="eyebrow eyebrow-gold">Order notes</p>
            <p><?= nl2br(e($order['notes'])) ?></p>
        </div>
        <?php endif; ?>
    </section>

    <aside class="admin-form-side">
        <section class="admin-card">
            <h2 class="admin-card-title">Customer &amp; delivery</h2>
            <dl class="admin-detail-list">
                <div><dt>Name</dt><dd><?= e($order['customer_name']) ?></dd></div>
                <div><dt>Email</dt><dd><a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a></dd></div>
                <div><dt>Address</dt><dd><?= e($order['shipping_address']) ?><br><?= e($order['city']) ?><?= $order['postal_code'] !== '' ? ', ' . e($order['postal_code']) : '' ?><br><?= e($order['country']) ?></dd></div>
                <div><dt>Placed</dt><dd><?= e(format_date($order['created_at'], 'M j, Y · H:i')) ?></dd></div>
                <div><dt>Updated</dt><dd><?= e(format_date($order['updated_at'], 'M j, Y · H:i')) ?></dd></div>
            </dl>
        </section>

        <section class="admin-card">
            <h2 class="admin-card-title">Update status</h2>
            <form action="<?= e(admin_url('order-view.php?id=' . $id)) ?>" method="post" class="admin-form">
                <?= csrf_field() ?>
                <div class="form-row">
                    <label for="order-status">Order status</label>
                    <select id="order-status" name="status">
                        <?php foreach (['pending' => 'Pending', 'paid' => 'Paid', 'processing' => 'Processing', 'shipped' => 'Shipped', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $order['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="order-payment-status">Payment status</label>
                    <select id="order-payment-status" name="payment_status">
                        <?php foreach (['demo_unpaid' => 'Demo unpaid (no payment taken)', 'pending' => 'Pending', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $order['payment_status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Update order</button>
                <p class="field-hint">Changing status here does not trigger emails or payments. Demo orders should normally remain “demo unpaid”.</p>
            </form>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
