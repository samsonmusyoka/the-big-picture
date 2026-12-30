<?php
/**
 * Single product detail page.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$slug = get_string('slug', 200);
$product = $slug !== '' ? get_product_by_slug($slug) : null;
if (!$product) {
    http_response_code(404);
    require ROOT_PATH . '/404.php';
    exit;
}

$related = get_related_products($product, 4);
$images = $product['images'] ?? [];
$primaryImage = $images[0] ?? ['image_path' => '', 'alt_text' => $product['name']];
$sizes = array_values(array_filter(array_map('trim', explode(',', (string) $product['sizes']))));
if (!$sizes) {
    $sizes = ['One Size'];
}
$selectableSizes = count($sizes) > 1 || strtolower($sizes[0]) !== 'one size';
$inStock = (int) $product['stock_quantity'] > 0;
$productUrl = url('/product/' . $product['slug']);
$categoryUrl = url('/merch?category=' . rawurlencode((string) $product['product_category']));

$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Merchandise', 'url' => url('/merch')],
    ['name' => $product['product_category'], 'url' => $categoryUrl],
    ['name' => $product['name'], 'url' => $productUrl],
];

$schemaImages = [];
foreach ($images as $img) {
    $schemaImages[] = image_url($img['image_path']);
}
if (!$schemaImages) {
    $schemaImages[] = image_url('');
}

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'description' => excerpt_text((string) $product['description'], 400),
    'image' => $schemaImages,
    'sku' => $product['sku'],
    'mpn' => $product['sku'],
    'category' => $product['product_category'],
    'brand' => ['@type' => 'Brand', 'name' => 'The Big Picture'],
    'url' => $productUrl,
    'offers' => [
        '@type' => 'Offer',
        'url' => $productUrl,
        'priceCurrency' => strtoupper((string) setting('currency', 'USD')),
        'price' => price_plain((float) $product['price']),
        'itemCondition' => 'https://schema.org/NewCondition',
        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'seller' => ['@id' => url('/#organization')],
        'shippingDetails' => [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => [
                '@type' => 'MonetaryAmount',
                'value' => price_plain(shipping_cost((float) $product['price'])),
                'currency' => strtoupper((string) setting('currency', 'USD')),
            ],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'Worldwide'],
        ],
        'hasMerchantReturnPolicy' => [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'Worldwide',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 30,
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/ReturnShippingFees',
        ],
    ],
];

$page = [
    'title' => $product['seo_title'] ?: ($product['name'] . ' | The Big Picture Shop'),
    'description' => $product['seo_description'] ?: excerpt_text((string) $product['short_description'], 155),
    'canonical' => '/product/' . $product['slug'],
    'og_type' => 'product',
    'og_image' => $primaryImage['image_path'],
    'og_image_alt' => $primaryImage['alt_text'] ?: $product['name'],
    'body_class' => 'page-product',
    'schemas' => [breadcrumb_schema($breadcrumbs), $productSchema],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="section product-section">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Merchandise', 'url' => url('/merch')], ['name' => $product['product_category'], 'url' => $categoryUrl], ['name' => $product['name']]]); ?>

        <div class="product-layout">
            <div class="product-gallery" data-reveal>
                <figure class="product-main-image">
                    <img src="<?= e(image_url($primaryImage['image_path'])) ?>" alt="<?= e($primaryImage['alt_text'] ?: $product['name']) ?>" width="800" height="800" loading="eager" fetchpriority="high" decoding="async" data-product-main-image>
                    <?php if (!empty($product['badge'])): ?><span class="product-badge"><?= e($product['badge']) ?></span><?php endif; ?>
                </figure>
                <?php if (count($images) > 1): ?>
                <div class="product-thumbs" role="list" aria-label="Product images">
                    <?php foreach ($images as $i => $img): ?>
                    <button type="button" class="product-thumb-btn<?= $i === 0 ? ' is-active' : '' ?>" data-product-thumb data-image-src="<?= e(image_url($img['image_path'])) ?>" data-image-alt="<?= e($img['alt_text']) ?>" role="listitem" aria-label="View image <?= $i + 1 ?>: <?= e($img['alt_text'] ?: $product['name']) ?>">
                        <img src="<?= e(image_url($img['image_path'])) ?>" alt="" width="120" height="120" loading="lazy">
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <p class="product-art-note">Product visual is an original digital illustration. Final physical finish may vary slightly.</p>
            </div>

            <div class="product-info" data-reveal>
                <p class="product-category"><a href="<?= e($categoryUrl) ?>"><?= e($product['product_category']) ?></a></p>
                <h1 class="product-name"><?= e($product['name']) ?></h1>
                <p class="product-price product-price-large">
                    <span class="price-now"><?= e(money((float) $product['price'])) ?></span>
                    <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?>
                    <span class="price-was"><?= e(money((float) $product['compare_at_price'])) ?></span>
                    <span class="price-save">Save <?= e(money((float) $product['compare_at_price'] - (float) $product['price'])) ?></span>
                    <?php endif; ?>
                </p>
                <p class="product-short"><?= e($product['short_description']) ?></p>

                <div class="demo-banner demo-banner-compact" role="note">
                    <span class="demo-banner-tag">Demo checkout</span>
                    <p>This is a preview storefront. Adding to cart works, but checkout is a demo and no payment will be taken.</p>
                </div>

                <form class="add-to-cart" data-add-to-cart-form action="<?= e(url('/cart')) ?>" method="get">
                    <?php if ($selectableSizes): ?>
                    <div class="form-row">
                        <label for="product-size">Size</label>
                        <select id="product-size" name="size" data-cart-size required>
                            <?php foreach ($sizes as $size): ?>
                            <option value="<?= e($size) ?>"><?= e($size) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-hint">Relaxed unisex fit. See the size notes below the description.</p>
                    </div>
                    <?php else: ?>
                    <div class="form-row">
                        <span class="form-label">Size / format</span>
                        <p class="static-value"><?= e($sizes[0]) ?></p>
                        <input type="hidden" name="size" value="<?= e($sizes[0]) ?>" data-cart-size>
                    </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <label for="product-quantity">Quantity</label>
                        <div class="qty-control">
                            <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Decrease quantity">−</button>
                            <input type="number" id="product-quantity" name="quantity" value="1" min="1" max="<?= e((string) max(1, min(20, (int) $product['stock_quantity']))) ?>" inputmode="numeric" data-cart-qty>
                            <button type="button" class="qty-btn" data-qty-step="1" aria-label="Increase quantity">+</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-large btn-block" data-add-to-cart
                        data-product-id="<?= (int) $product['id'] ?>"
                        data-product-slug="<?= e($product['slug']) ?>"
                        data-product-name="<?= e($product['name']) ?>"
                        data-product-price="<?= e(price_plain((float) $product['price'])) ?>"
                        data-product-image="<?= e(image_url($primaryImage['image_path'])) ?>"
                        data-product-url="<?= e($productUrl) ?>"
                        <?= $inStock ? '' : 'disabled' ?>>
                        <?= $inStock ? 'Add to cart' : 'Currently sold out' ?>
                        <span aria-hidden="true">→</span>
                    </button>
                    <p class="field-hint field-hint-center"><?= $inStock ? 'In stock — ' . (int) $product['stock_quantity'] . ' available in this demo run.' : 'This item is out of stock in the demo catalogue.' ?></p>
                </form>

                <ul class="product-points">
                    <li><strong>Free shipping</strong> on orders over <?= e(money((float) setting('free_shipping_threshold', '75.00'))) ?> (when live).</li>
                    <li><strong>30-day returns</strong> on unworn, unwashed items. <a href="<?= e(url('/merchandise-policy')) ?>">Read the policy</a>.</li>
                    <li><strong>Secure checkout</strong> through a PCI-compliant provider once live. No card data touches our servers.</li>
                </ul>
            </div>
        </div>

        <div class="product-details">
            <details class="product-accordion" open>
                <summary>Description &amp; details</summary>
                <div class="prose">
                    <?php render_content((string) $product['description']); ?>
                </div>
            </details>
            <details class="product-accordion">
                <summary>Shipping &amp; returns</summary>
                <div class="prose">
                    <p>Live orders will be dispatched within 3–5 working days from our print partner. Flat shipping is <?= e(money((float) setting('shipping_flat', '8.00'))) ?>, and orders over <?= e(money((float) setting('free_shipping_threshold', '75.00'))) ?> ship free. Delivery times vary by destination.</p>
                    <p>Unworn, unwashed items can be returned within 30 days of delivery. Posters and sticker packs must be returned unopened unless they arrive damaged. See the full <a href="<?= e(url('/merchandise-policy')) ?>">Merchandise &amp; Returns Policy</a>.</p>
                    <p><strong>Demo note:</strong> no physical goods are shipped and no live orders are fulfilled from this preview.</p>
                </div>
            </details>
            <details class="product-accordion">
                <summary>Care &amp; sizing</summary>
                <div class="prose">
                    <ul>
                        <li><strong>Apparel:</strong> relaxed unisex sizing. Chest measurements (cm): S 96–101, M 101–106, L 106–111, XL 111–117, XXL 117–122.</li>
                        <li><strong>Prints:</strong> A2 is 42 × 59.4 cm; A1 is 59.4 × 84.1 cm. Supplied rolled in a recycled kraft tube.</li>
                        <li><strong>Care:</strong> wash apparel cold inside out and dry flat where possible. Mugs are dishwasher and microwave safe. Stickers are weatherproof but not dishwasher-safe.</li>
                    </ul>
                </div>
            </details>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section section-alt" aria-labelledby="related-products-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Complete the set</p>
                <h2 id="related-products-title" class="section-title">You might also like</h2>
            </div>
            <a class="text-link" href="<?= e(url('/merch')) ?>">Back to the shop <span aria-hidden="true">→</span></a>
        </div>
        <div class="grid grid-4">
            <?php foreach ($related as $rel): ?>
                <?php render_product_card($rel); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
