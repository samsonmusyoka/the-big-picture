<?php
/**
 * Demo checkout: validates the cart server-side, creates a demo order and shows confirmation.
 * No payment is processed. No card data is collected.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$form = [
    'customer_name' => '',
    'customer_email' => '',
    'shipping_address' => '',
    'city' => '',
    'postal_code' => '',
    'country' => '',
    'notes' => '',
];
$order = null;
$orderItems = [];

if (is_post()) {
    $form = [
        'customer_name' => post_string('customer_name', 140),
        'customer_email' => strtolower(post_string('customer_email', 190)),
        'shipping_address' => post_string('shipping_address', 255),
        'city' => post_string('city', 120),
        'postal_code' => post_string('postal_code', 30),
        'country' => post_string('country', 100),
        'notes' => post_string('notes', 500),
    ];

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the order could be placed. Please review your details and submit again.';
    }
    if (post_string('website', 100) !== '') {
        $errors[] = 'The order could not be validated. Please try again.';
    }

    if (mb_strlen($form['customer_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!valid_email($form['customer_email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($form['shipping_address']) < 5) {
        $errors[] = 'Please enter a full street address.';
    }
    if (mb_strlen($form['city']) < 2) {
        $errors[] = 'Please enter your city or town.';
    }
    if (mb_strlen($form['country']) < 2) {
        $errors[] = 'Please enter your country.';
    }

    $rawPayload = $_POST['cart_payload'] ?? '';
    $decoded = is_string($rawPayload) ? json_decode($rawPayload, true) : null;
    $normalized = [];

    if (!is_array($decoded) || $decoded === []) {
        $errors[] = 'Your cart is empty. Add something from the shop before checking out.';
    } else {
        foreach (array_slice($decoded, 0, 50) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            $size = substr(trim((string) ($row['size'] ?? '')), 0, 30);
            if ($pid <= 0 || $qty < 1) {
                continue;
            }
            $qty = min(20, $qty);
            $key = $pid . '|' . strtolower($size);
            if (isset($normalized[$key])) {
                $normalized[$key]['quantity'] = min(20, $normalized[$key]['quantity'] + $qty);
            } else {
                $normalized[$key] = ['product_id' => $pid, 'quantity' => $qty, 'size' => $size];
            }
        }
    }

    $lineItems = [];
    $subtotal = 0.0;
    if (!$normalized) {
        if (!in_array('Your cart is empty. Add something from the shop before checking out.', $errors, true)) {
            $errors[] = 'Your cart is empty. Add something from the shop before checking out.';
        }
    } else {
        $productStmt = db()->prepare("SELECT * FROM products WHERE id = :id AND status = 'active' LIMIT 1");
        foreach ($normalized as $row) {
            $productStmt->execute([':id' => $row['product_id']]);
            $product = $productStmt->fetch();
            if (!$product) {
                $errors[] = 'One of the items in your cart is no longer available. Please remove it and try again.';
                continue;
            }
            $sizes = array_values(array_filter(array_map('trim', explode(',', (string) $product['sizes']))));
            $size = $row['size'];
            $sizeOk = false;
            if (!$sizes) {
                $sizeOk = true;
            } else {
                foreach ($sizes as $allowedSize) {
                    if (strcasecmp($allowedSize, $size) === 0) {
                        $size = $allowedSize;
                        $sizeOk = true;
                        break;
                    }
                }
            }
            if (!$sizeOk && $size === '' && count($sizes) === 1) {
                $size = $sizes[0];
                $sizeOk = true;
            }
            if (!$sizeOk) {
                $errors[] = 'Please choose a valid size for ' . $product['name'] . '.';
                continue;
            }
            if ((int) $product['stock_quantity'] < $row['quantity']) {
                $errors[] = 'Only ' . (int) $product['stock_quantity'] . ' of ' . $product['name'] . ' remain in the demo inventory.';
                continue;
            }
            $unit = round((float) $product['price'], 2);
            $lineTotal = round($unit * $row['quantity'], 2);
            $subtotal += $lineTotal;
            $lineItems[] = [
                'product_id' => (int) $product['id'],
                'product_name' => $product['name'],
                'size' => $size,
                'unit_price' => $unit,
                'quantity' => $row['quantity'],
                'line_total' => round($lineTotal, 2),
            ];
        }
        $subtotal = round($subtotal, 2);
    }

    if (!$errors && $lineItems) {
        $shipping = shipping_cost($subtotal);
        $total = round($subtotal + $shipping, 2);

        try {
            $pdo = db();
            $pdo->beginTransaction();

            // Re-check stock under row locks to prevent overselling.
            $lockStmt = $pdo->prepare('SELECT name, stock_quantity FROM products WHERE id = :id FOR UPDATE');
            foreach ($lineItems as &$item) {
                $lockStmt->execute([':id' => $item['product_id']]);
                $locked = $lockStmt->fetch();
                if (!$locked || (int) $locked['stock_quantity'] < $item['quantity']) {
                    throw new RuntimeException('Inventory changed for ' . $item['product_name'] . '.');
                }
            }
            unset($item);

            $orderNumber = '';
            $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_number = :number');
            for ($attempt = 0; $attempt < 6; $attempt++) {
                $candidate = 'TBP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $checkStmt->execute([':number' => $candidate]);
                if ((int) $checkStmt->fetchColumn() === 0) {
                    $orderNumber = $candidate;
                    break;
                }
            }
            if ($orderNumber === '') {
                throw new RuntimeException('Could not allocate an order number.');
            }

            $insertOrder = $pdo->prepare(
                'INSERT INTO orders (order_number, customer_name, customer_email, shipping_address, city, postal_code, country, subtotal, shipping, total, currency, status, payment_method, payment_status, notes)
                 VALUES (:order_number, :customer_name, :customer_email, :shipping_address, :city, :postal_code, :country, :subtotal, :shipping, :total, :currency, "pending", "demo", "demo_unpaid", :notes)'
            );
            $insertOrder->execute([
                ':order_number' => $orderNumber,
                ':customer_name' => $form['customer_name'],
                ':customer_email' => $form['customer_email'],
                ':shipping_address' => $form['shipping_address'],
                ':city' => $form['city'],
                ':postal_code' => $form['postal_code'],
                ':country' => $form['country'],
                ':subtotal' => $subtotal,
                ':shipping' => $shipping,
                ':total' => $total,
                ':currency' => strtoupper((string) setting('currency', 'USD')),
                ':notes' => $form['notes'] !== '' ? 'DEMO ORDER — no payment collected. Customer note: ' . $form['notes'] : 'DEMO ORDER — no payment collected.',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity, line_total)
                 VALUES (:order_id, :product_id, :product_name, :size, :unit_price, :quantity, :line_total)'
            );
            $decrement = $pdo->prepare('UPDATE products SET stock_quantity = GREATEST(stock_quantity - :qty, 0) WHERE id = :id');
            foreach ($lineItems as $item) {
                $insertItem->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $item['product_id'],
                    ':product_name' => $item['product_name'],
                    ':size' => $item['size'],
                    ':unit_price' => $item['unit_price'],
                    ':quantity' => $item['quantity'],
                    ':line_total' => $item['line_total'],
                ]);
                $decrement->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
            }

            $pdo->commit();
            redirect('/checkout?success=' . rawurlencode($orderNumber) . '#confirmation');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[TBP] Demo checkout failed: ' . $e->getMessage());
            $errors[] = 'We could not place the demo order just now. Please try again in a moment.';
        }
    }
} else {
    $successNumber = get_string('success', 32);
    if ($successNumber !== '') {
        if (!preg_match('/^TBP-\d{4}-[A-Z0-9]{6}$/', $successNumber)) {
            http_response_code(404);
            require ROOT_PATH . '/404.php';
            exit;
        }
        $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :number LIMIT 1');
        $stmt->execute([':number' => $successNumber]);
        $found = $stmt->fetch();
        if (!$found) {
            http_response_code(404);
            require ROOT_PATH . '/404.php';
            exit;
        }
        $order = $found;
        $stmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id ASC');
        $stmt->execute([':id' => $order['id']]);
        $orderItems = $stmt->fetchAll();
    }
}

$page = [
    'title' => $order ? ('Demo Order ' . $order['order_number'] . ' Confirmed | The Big Picture') : 'Demo Checkout | The Big Picture Shop',
    'description' => 'Complete the demonstration checkout for The Big Picture merchandise. No payment is processed and no goods are shipped.',
    'canonical' => '/checkout',
    'robots' => 'noindex, follow',
    'body_class' => 'page-checkout',
    'schemas' => [
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Merchandise', 'url' => url('/merch')],
            ['name' => 'Checkout', 'url' => url('/checkout')],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<?php if ($order): ?>
<section class="section confirmation-section" data-checkout-success>
    <div class="container narrow">
        <div class="confirmation-card" id="confirmation">
            <div class="confirmation-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4.5 12.5 5 5 10-11"/></svg>
            </div>
            <p class="eyebrow eyebrow-gold">Demo order received — no payment taken</p>
            <h1 class="page-title">Thank you, <?= e($order['customer_name']) ?>.</h1>
            <p class="page-lede">Your demo order <strong><?= e($order['order_number']) ?></strong> has been recorded. This is a preview checkout: no money was charged, no card details were collected and no goods will be shipped.</p>

            <div class="confirmation-details">
                <div>
                    <h2 class="confirmation-subtitle">Order summary</h2>
                    <table class="order-table">
                        <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><strong><?= e($item['product_name']) ?></strong><span class="order-meta">Size: <?= e($item['size'] ?: '—') ?> · <?= e(money((float) $item['unit_price'])) ?> each</span></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td><?= e(money((float) $item['line_total'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th scope="row" colspan="2">Subtotal</th><td><?= e(money((float) $order['subtotal'])) ?></td></tr>
                            <tr><th scope="row" colspan="2">Shipping (demo)</th><td><?= e((float) $order['shipping'] > 0 ? money((float) $order['shipping']) : 'Free') ?></td></tr>
                            <tr class="order-total"><th scope="row" colspan="2">Total (not charged)</th><td><?= e(money((float) $order['total'])) ?></td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="confirmation-side">
                    <h2 class="confirmation-subtitle">Delivery details</h2>
                    <address>
                        <?= e($order['customer_name']) ?><br>
                        <?= e($order['shipping_address']) ?><br>
                        <?= e($order['city']) ?><?= $order['postal_code'] !== '' ? ', ' . e($order['postal_code']) : '' ?><br>
                        <?= e($order['country']) ?>
                    </address>
                    <p class="order-meta">Confirmation would be emailed to <?= e($order['customer_email']) ?> when live email delivery is connected.</p>
                    <div class="demo-payment-box">
                        <p><strong>Payment status: demo unpaid.</strong> Connect Stripe, PayPal or another provider to turn this into a live checkout.</p>
                    </div>
                </div>
            </div>

            <div class="confirmation-actions">
                <a class="btn btn-primary btn-large" href="<?= e(url('/merch')) ?>">Continue browsing the shop</a>
                <a class="btn btn-outline btn-large" href="<?= e(url('/documentaries')) ?>">Watch a documentary</a>
            </div>
            <p class="confirmation-help">Questions about demo orders? Email <a href="mailto:<?= e((string) setting('support_email', 'support@thebigpicture.example')) ?>"><?= e((string) setting('support_email', 'support@thebigpicture.example')) ?></a> or read the <a href="<?= e(url('/merchandise-policy')) ?>">Merchandise &amp; Returns Policy</a>.</p>
        </div>
    </div>
</section>

<?php else: ?>
<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Merchandise', 'url' => url('/merch')], ['name' => 'Cart', 'url' => url('/cart')], ['name' => 'Checkout']]); ?>
        <p class="eyebrow eyebrow-gold">Demo checkout</p>
        <h1 class="page-title">Almost there — without the payment part.</h1>
        <p class="page-lede">This checkout creates a demonstration order in our database so you can see the complete flow. No payment is taken, no card details are requested and nothing is shipped.</p>
    </div>
</section>

<section class="section section-tight-top">
    <div class="container">
        <?php if ($errors): ?>
        <div class="alert alert-error alert-block" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="checkout-layout" data-checkout-page
             data-currency="<?= e(strtoupper((string) setting('currency', 'USD'))) ?>"
             data-flat-shipping="<?= e(price_plain((float) setting('shipping_flat', '8.00'))) ?>"
             data-free-shipping="<?= e(price_plain((float) setting('free_shipping_threshold', '75.00'))) ?>">
            <form class="checkout-form form" action="<?= e(url('/checkout')) ?>" method="post" data-checkout-form novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="cart_payload" value="" data-checkout-payload>
                <div class="hp-field" aria-hidden="true">
                    <label for="co-website">Leave this field empty</label>
                    <input type="text" id="co-website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="checkout-card">
                    <h2 class="checkout-card-title"><span>01</span> Contact details</h2>
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="co-name">Full name</label>
                            <input type="text" id="co-name" name="customer_name" value="<?= e($form['customer_name']) ?>" maxlength="140" required autocomplete="name">
                        </div>
                        <div class="form-row">
                            <label for="co-email">Email address</label>
                            <input type="email" id="co-email" name="customer_email" value="<?= e($form['customer_email']) ?>" maxlength="190" required autocomplete="email">
                        </div>
                    </div>
                </div>

                <div class="checkout-card">
                    <h2 class="checkout-card-title"><span>02</span> Shipping address <small>(demo — nothing is shipped)</small></h2>
                    <div class="form-row">
                        <label for="co-address">Street address</label>
                        <input type="text" id="co-address" name="shipping_address" value="<?= e($form['shipping_address']) ?>" maxlength="255" required autocomplete="street-address">
                    </div>
                    <div class="form-grid form-grid-3">
                        <div class="form-row">
                            <label for="co-city">City / town</label>
                            <input type="text" id="co-city" name="city" value="<?= e($form['city']) ?>" maxlength="120" required autocomplete="address-level2">
                        </div>
                        <div class="form-row">
                            <label for="co-postal">Postal code <span class="label-optional">(optional)</span></label>
                            <input type="text" id="co-postal" name="postal_code" value="<?= e($form['postal_code']) ?>" maxlength="30" autocomplete="postal-code">
                        </div>
                        <div class="form-row">
                            <label for="co-country">Country</label>
                            <input type="text" id="co-country" name="country" value="<?= e($form['country']) ?>" maxlength="100" required autocomplete="country-name">
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="co-notes">Order note <span class="label-optional">(optional)</span></label>
                        <textarea id="co-notes" name="notes" rows="3" maxlength="500" placeholder="Gift note, delivery hint or feedback on this demo"><?= e($form['notes']) ?></textarea>
                    </div>
                </div>

                <div class="checkout-card">
                    <h2 class="checkout-card-title"><span>03</span> Payment</h2>
                    <div class="demo-payment-box">
                        <p><strong>Payment gateway placeholder.</strong> This demo does not collect card details. When live payments are connected, this step will hand off to a PCI-compliant provider such as Stripe or PayPal.</p>
                    </div>
                    <label class="checkbox-option">
                        <input type="checkbox" required>
                        <span>I understand this is a demo order: no payment will be taken and no goods will be shipped.</span>
                    </label>
                </div>

                <div class="checkout-submit">
                    <button type="submit" class="btn btn-primary btn-large btn-block" data-checkout-submit>Place demo order <span aria-hidden="true">→</span></button>
                    <p class="form-fineprint">By placing this demo order you agree to our <a href="<?= e(url('/terms')) ?>">Terms of Use</a> and <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a>. No real transaction occurs.</p>
                </div>
            </form>

            <aside class="order-summary checkout-summary" aria-label="Order summary">
                <h2 class="order-summary-title">Your order</h2>
                <div class="checkout-items" data-checkout-items>
                    <p class="summary-note">Loading your cart…</p>
                </div>
                <dl class="summary-rows">
                    <div><dt>Subtotal</dt><dd data-checkout-subtotal><?= e(money(0)) ?></dd></div>
                    <div><dt>Shipping (demo)</dt><dd data-checkout-shipping><?= e(money(0)) ?></dd></div>
                    <div class="summary-total"><dt>Total (not charged)</dt><dd data-checkout-total><?= e(money(0)) ?></dd></div>
                </dl>
                <p class="summary-note">Shipping is flat <?= e(money((float) setting('shipping_flat', '8.00'))) ?> and free over <?= e(money((float) setting('free_shipping_threshold', '75.00'))) ?>. Calculated on the server when you submit.</p>
                <a class="text-link" href="<?= e(url('/cart')) ?>"><span aria-hidden="true">←</span> Back to cart</a>
                <div class="checkout-empty-note" data-checkout-empty hidden>
                    <p>Your cart is empty. <a href="<?= e(url('/merch')) ?>">Add an item from the shop</a> to continue.</p>
                </div>
            </aside>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
