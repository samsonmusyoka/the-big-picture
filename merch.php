<?php
/**
 * Merchandise storefront.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$productCategories = get_product_categories();
$categoryNames = array_column($productCategories, 'product_category');
$activeCategory = get_string('category', 60);
if ($activeCategory !== '' && !in_array($activeCategory, $categoryNames, true)) {
    $activeCategory = '';
}
$filters = $activeCategory !== '' ? ['category' => $activeCategory] : [];
$products = get_products($filters, 48);
$total = count_products($filters);

$title = ($activeCategory !== '' ? $activeCategory . ' — ' : '') . 'Merchandise | The Big Picture Shop';
$description = 'Official The Big Picture merchandise: organic cotton apparel, archival documentary posters, map-themed mugs, notebooks and sticker packs. Demo storefront with clear demo checkout.';
$canonical = '/merch' . ($activeCategory !== '' ? '?category=' . rawurlencode($activeCategory) : '');

$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Merchandise', 'url' => url('/merch')],
];
if ($activeCategory !== '') {
    $breadcrumbs[] = ['name' => $activeCategory, 'url' => url($canonical)];
}

$listItems = [];
foreach ($products as $i => $product) {
    $listItems[] = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'url' => url('/product/' . $product['slug']),
        'name' => $product['name'],
    ];
}

$schemas = [
    breadcrumb_schema($breadcrumbs),
    [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $title,
        'description' => $description,
        'url' => url($canonical),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => $total,
            'itemListElement' => $listItems,
        ],
    ],
];

$page = [
    'title' => $title,
    'description' => $description,
    'canonical' => $canonical,
    'body_class' => 'page-merch',
    'schemas' => $schemas,
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs($activeCategory !== '' ? $breadcrumbs : [['name' => 'Home', 'url' => url('/')], ['name' => 'Merchandise']]); ?>
        <p class="eyebrow eyebrow-gold">The Big Picture shop</p>
        <h1 class="page-title">Objects for the incurably curious.</h1>
        <p class="page-lede">Small-batch apparel, archival prints and map-inspired desk pieces, designed in-house. Every purchase helps fund independent research, original cartography and free explainers.</p>
    </div>
</section>

<section class="section section-tight-top" aria-label="Shop catalogue">
    <div class="container">
        <div class="demo-banner" role="note">
            <span class="demo-banner-tag">Demo storefront</span>
            <p><strong>No real payments are processed and no goods are shipped.</strong> Browsing, size selection, the cart and the checkout flow are fully functional as a preview. Connect a payment provider before taking live orders.</p>
        </div>

        <div class="shop-perks">
            <div class="shop-perk"><strong>Small-batch</strong><span>Printed and packed to order in limited runs.</span></div>
            <div class="shop-perk"><strong>Plastic-free</strong><span>Recycled paper, kraft mailers and no plastic filler.</span></div>
            <div class="shop-perk"><strong>Free shipping over <?= e(money((float) setting('free_shipping_threshold', '75.00'))) ?></strong><span>Flat <?= e(money((float) setting('shipping_flat', '8.00'))) ?> shipping below that (when live).</span></div>
            <div class="shop-perk"><strong>30-day returns</strong><span>Unworn, unwashed items can be returned. See our policy.</span></div>
        </div>

        <div class="library-toolbar shop-toolbar">
            <nav class="filter-pills" aria-label="Filter products by category">
                <a class="filter-pill<?= $activeCategory === '' ? ' is-active' : '' ?>" href="<?= e(url('/merch')) ?>"<?= $activeCategory === '' ? ' aria-current="page"' : '' ?>>All products <span><?= (int) count_products() ?></span></a>
                <?php foreach ($productCategories as $cat): ?>
                <a class="filter-pill<?= $activeCategory === $cat['product_category'] ? ' is-active' : '' ?>" href="<?= e(url('/merch?category=' . rawurlencode($cat['product_category']))) ?>"<?= $activeCategory === $cat['product_category'] ? ' aria-current="page"' : '' ?>><?= e($cat['product_category']) ?> <span><?= (int) $cat['product_count'] ?></span></a>
                <?php endforeach; ?>
            </nav>
            <p class="shop-count"><?= (int) $total ?> product<?= $total === 1 ? '' : 's' ?><?= $activeCategory !== '' ? ' in ' . e($activeCategory) : '' ?></p>
        </div>

        <div class="grid grid-3 product-grid">
            <?php foreach ($products as $product): ?>
                <?php render_product_card($product); ?>
            <?php endforeach; ?>
        </div>

        <div class="shop-help">
            <div>
                <p class="eyebrow eyebrow-gold">Sizing &amp; quality</p>
                <h2>Not sure which size to choose?</h2>
                <p>Our apparel runs in a relaxed unisex fit. If you are between sizes and prefer a closer fit, size down. Every product page lists fabric, measurements guidance and care instructions.</p>
            </div>
            <div>
                <p class="eyebrow eyebrow-gold">Questions about an order?</p>
                <h2>We can help.</h2>
                <p>Read the <a href="<?= e(url('/merchandise-policy')) ?>">Merchandise &amp; Returns Policy</a> or email <a href="mailto:<?= e((string) setting('support_email', 'support@thebigpicture.example')) ?>"><?= e((string) setting('support_email', 'support@thebigpicture.example')) ?></a>. During the demo launch, no live orders exist to query.</p>
            </div>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
