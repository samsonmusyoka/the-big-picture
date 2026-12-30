<?php
/**
 * Shopping cart (client-side, localStorage-backed; no payment).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$page = [
    'title' => 'Your Cart | The Big Picture Shop',
    'description' => 'Review the items in your Big Picture merchandise cart before continuing to the demo checkout.',
    'canonical' => '/cart',
    'robots' => 'noindex, follow',
    'body_class' => 'page-cart',
    'schemas' => [
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Merchandise', 'url' => url('/merch')],
            ['name' => 'Cart', 'url' => url('/cart')],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Merchandise', 'url' => url('/merch')], ['name' => 'Cart']]); ?>
        <p class="eyebrow eyebrow-gold">Demo storefront</p>
        <h1 class="page-title">Your cart</h1>
        <p class="page-lede">Review your items below. Nothing is charged and nothing is shipped — this cart feeds a demonstration checkout only.</p>
    </div>
</section>

<section class="section section-tight-top">
    <div class="container">
        <noscript>
            <div class="alert alert-info">The demo cart needs JavaScript to remember items in your browser. You can still browse the <a href="<?= e(url('/merch')) ?>">merchandise catalogue</a>.</div>
        </noscript>

        <div class="cart-layout" data-cart-page
             data-currency="<?= e(strtoupper((string) setting('currency', 'USD'))) ?>"
             data-flat-shipping="<?= e(price_plain((float) setting('shipping_flat', '8.00'))) ?>"
             data-free-shipping="<?= e(price_plain((float) setting('free_shipping_threshold', '75.00'))) ?>">

            <div class="cart-main">
                <div class="cart-loading" data-cart-loading>
                    <span class="spinner" aria-hidden="true"></span> Loading your cart…
                </div>

                <div class="cart-empty" data-cart-empty hidden>
                    <div class="empty-state">
                        <p class="eyebrow eyebrow-gold">Nothing here yet</p>
                        <h2>Your cart is empty.</h2>
                        <p>Start with a map-themed mug, an archival poster or the “See the Connections” hoodie.</p>
                        <div class="empty-actions">
                            <a class="btn btn-primary" href="<?= e(url('/merch')) ?>">Browse merchandise</a>
                            <a class="btn btn-outline" href="<?= e(url('/documentaries')) ?>">Watch a documentary</a>
                        </div>
                    </div>
                </div>

                <div class="cart-items" data-cart-items hidden></div>

                <div class="cart-continue" data-cart-continue hidden>
                    <a class="text-link" href="<?= e(url('/merch')) ?>"><span aria-hidden="true">←</span> Continue shopping</a>
                    <button type="button" class="text-link text-link-muted" data-cart-clear>Clear cart</button>
                </div>
            </div>

            <aside class="order-summary" data-cart-summary hidden aria-label="Order summary">
                <h2 class="order-summary-title">Order summary</h2>
                <dl class="summary-rows">
                    <div><dt>Subtotal</dt><dd data-cart-subtotal><?= e(money(0)) ?></dd></div>
                    <div><dt>Shipping</dt><dd data-cart-shipping><?= e(money(0)) ?></dd></div>
                    <div class="summary-total"><dt>Total</dt><dd data-cart-total><?= e(money(0)) ?></dd></div>
                </dl>
                <p class="summary-note" data-cart-shipping-note></p>
                <a class="btn btn-primary btn-large btn-block" href="<?= e(url('/checkout')) ?>">Proceed to demo checkout <span aria-hidden="true">→</span></a>
                <div class="demo-payment-box">
                    <p><strong>Demo checkout.</strong> No payment details are requested, no money is taken and no goods are shipped. Shipping is shown for demonstration only.</p>
                </div>
                <ul class="summary-points">
                    <li>30-day returns on unworn, unwashed items.</li>
                    <li>Plastic-free packing on live orders.</li>
                    <li>Every purchase would fund independent research.</li>
                </ul>
            </aside>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
