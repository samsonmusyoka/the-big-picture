<?php
/**
 * Site-wide search across episodes, explainers, products and static pages.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$q = get_string('q', 100);
$episodes = [];
$articles = [];
$products = [];
$pagesFound = [];
$total = 0;

$sitePages = [
    ['title' => 'Home', 'url' => '/', 'desc' => 'Cinematic documentaries, original maps and clear explainers from The Big Picture.', 'keywords' => 'home start featured latest documentary map newsletter'],
    ['title' => 'About & Editorial Standards', 'url' => '/about', 'desc' => 'Our mission, why we are called The Big Picture, editorial values, research process, AI disclosure, corrections and licensing.', 'keywords' => 'about mission values standards research fact checking process licensing ai corrections'],
    ['title' => 'Documentaries & Episodes', 'url' => '/documentaries', 'desc' => 'Browse the full film library by geography, history, politics, science, culture, economics, conflict and diplomacy.', 'keywords' => 'documentaries episodes films library watch video'],
    ['title' => 'Explainers', 'url' => '/explainers', 'desc' => 'Country explainers, historical timelines, maps and data stories, glossary terms and how-does-this-work guides.', 'keywords' => 'explainers articles country timeline maps data glossary how does'],
    ['title' => 'Support The Big Picture', 'url' => '/support', 'desc' => 'Fund independent documentaries through a membership, a one-time contribution, Patreon, Buy Me a Coffee or by sharing.', 'keywords' => 'support donate donation membership patreon sponsor contribute fund'],
    ['title' => 'Merchandise', 'url' => '/merch', 'desc' => 'The Big Picture T-shirt, cap, documentary poster, hoodie, map mug, notebook and sticker pack.', 'keywords' => 'merch merchandise shop store t-shirt cap poster hoodie mug notebook stickers gifts'],
    ['title' => 'Community & Social Channels', 'url' => '/community', 'desc' => 'Follow The Big Picture on YouTube, TikTok, Instagram, X, Facebook, Threads and Patreon, and read our community guidelines.', 'keywords' => 'community social youtube tiktok instagram x facebook threads patreon guidelines follow'],
    ['title' => 'Contact', 'url' => '/contact', 'desc' => 'General enquiries, business and sponsorship, corrections, press requests and topic suggestions.', 'keywords' => 'contact email business sponsorship press corrections feedback suggestions'],
    ['title' => 'Editorial Policy', 'url' => '/editorial-policy', 'desc' => 'How The Big Picture selects stories, sources evidence, checks facts and maintains independence.', 'keywords' => 'editorial policy independence standards accuracy corrections sponsors'],
    ['title' => 'Corrections Policy', 'url' => '/corrections-policy', 'desc' => 'How to report an error and how we review, publish and log corrections.', 'keywords' => 'corrections errors fix mistake update'],
    ['title' => 'AI Content Policy', 'url' => '/ai-policy', 'desc' => 'Where artificial intelligence is used in our production process and where it is never used.', 'keywords' => 'ai artificial intelligence disclosure policy synthetic voice video'],
    ['title' => 'Merchandise & Returns Policy', 'url' => '/merchandise-policy', 'desc' => 'Shipping, returns, sizing, print quality and demo storefront terms for The Big Picture shop.', 'keywords' => 'shipping returns refund merchandise size poster print order'],
    ['title' => 'Privacy Policy', 'url' => '/privacy', 'desc' => 'What personal data we collect, why we collect it, how long we keep it and your rights.', 'keywords' => 'privacy data gdpr cookies email rights'],
    ['title' => 'Terms of Use', 'url' => '/terms', 'desc' => 'The rules for using this website, our content and our community features.', 'keywords' => 'terms use legal conditions'],
    ['title' => 'Cookie Policy', 'url' => '/cookies', 'desc' => 'How this site uses cookies and browser storage, including the demo cart and essential session cookies.', 'keywords' => 'cookies local storage tracking analytics'],
    ['title' => 'Search', 'url' => '/search', 'desc' => 'Search documentaries, explainers, merchandise and site pages.', 'keywords' => 'search find look up'],
];

if ($q !== '') {
    $episodes = get_episodes(['q' => $q], 24);
    $articles = get_articles(['q' => $q], 24);
    $products = get_products(['q' => $q], 24);
    $needle = mb_strtolower($q);
    foreach ($sitePages as $sp) {
        $haystack = mb_strtolower($sp['title'] . ' ' . $sp['desc'] . ' ' . $sp['keywords']);
        if (mb_strpos($haystack, $needle) !== false) {
            $pagesFound[] = $sp;
        }
    }
    $total = count($episodes) + count($articles) + count($products) + count($pagesFound);
}

$page = [
    'title' => $q !== '' ? ('Search: ' . $q . ' | The Big Picture') : 'Search | The Big Picture',
    'description' => 'Search The Big Picture across documentaries, explainers, merchandise and site pages.',
    'canonical' => $q !== '' ? '/search?q=' . rawurlencode($q) : '/search',
    'robots' => 'noindex, follow',
    'body_class' => 'page-search',
    'schemas' => [
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Search', 'url' => url('/search')],
        ]),
        [
            '@context' => 'https://schema.org',
            '@type' => 'SearchResultsPage',
            'name' => $q !== '' ? 'Search results for ' . $q : 'Search The Big Picture',
            'url' => url('/search' . ($q !== '' ? '?q=' . rawurlencode($q) : '')),
        ],
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Search']]); ?>
        <p class="eyebrow eyebrow-gold">Search The Big Picture</p>
        <h1 class="page-title">What would you like to understand?</h1>
        <form class="search-hero-form" action="<?= e(url('/search')) ?>" method="get" role="search">
            <label class="sr-only" for="site-search-q">Search documentaries, explainers, products and pages</label>
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
            <input type="search" id="site-search-q" name="q" value="<?= e($q) ?>" placeholder="Try “South Sudan”, “Nile”, “time zones” or “hoodie”…" maxlength="100" autofocus>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <div class="search-suggestions">
            <span>Popular:</span>
            <a href="<?= e(url('/search?q=South+Sudan')) ?>">South Sudan</a>
            <a href="<?= e(url('/search?q=Nile')) ?>">Nile</a>
            <a href="<?= e(url('/search?q=Kenya')) ?>">Kenya</a>
            <a href="<?= e(url('/search?q=chokepoint')) ?>">chokepoint</a>
            <a href="<?= e(url('/search?q=time+zones')) ?>">time zones</a>
            <a href="<?= e(url('/search?q=hoodie')) ?>">hoodie</a>
        </div>
    </div>
</section>

<section class="section section-tight-top">
    <div class="container">
        <?php if ($q === ''): ?>
        <div class="search-empty-grid">
            <div class="search-start">
                <p class="eyebrow eyebrow-gold">Start exploring</p>
                <h2 class="section-title">Four libraries, one search box.</h2>
                <p>Search across full documentaries, written explainers, the merchandise shop and every page on this site. Results are grouped by type so you can go straight to what you need.</p>
                <div class="search-destinations">
                    <a href="<?= e(url('/documentaries')) ?>" class="search-destination"><strong>Documentaries</strong><span>12 films across 7 categories</span></a>
                    <a href="<?= e(url('/explainers')) ?>" class="search-destination"><strong>Explainers</strong><span>Country guides, timelines, maps and glossary</span></a>
                    <a href="<?= e(url('/merch')) ?>" class="search-destination"><strong>Merchandise</strong><span>Apparel, prints and desk pieces</span></a>
                    <a href="<?= e(url('/about')) ?>" class="search-destination"><strong>About &amp; policies</strong><span>How we work and what we stand for</span></a>
                </div>
            </div>
        </div>
        <?php elseif ($total === 0): ?>
        <div class="empty-state">
            <p class="eyebrow eyebrow-gold">No matches</p>
            <h2>Nothing found for “<?= e($q) ?>”.</h2>
            <p>Check the spelling, try a shorter phrase, or explore one of the libraries directly. If this is a topic we should cover, tell us.</p>
            <div class="empty-actions">
                <a class="btn btn-primary" href="<?= e(url('/documentaries')) ?>">Browse documentaries</a>
                <a class="btn btn-outline" href="<?= e(url('/explainers')) ?>">Browse explainers</a>
                <a class="btn btn-outline" href="<?= e(url('/contact?topic=general')) ?>">Suggest a topic</a>
            </div>
        </div>
        <?php else: ?>
        <div class="search-results-head">
            <p><strong><?= (int) $total ?></strong> result<?= $total === 1 ? '' : 's' ?> for “<strong><?= e($q) ?></strong>”</p>
            <p class="search-results-breakdown"><?= count($episodes) ?> films · <?= count($articles) ?> explainers · <?= count($products) ?> products · <?= count($pagesFound) ?> pages</p>
        </div>

        <?php if ($episodes): ?>
        <section class="search-group" aria-labelledby="sr-episodes">
            <div class="search-group-head"><h2 id="sr-episodes">Documentaries</h2><span><?= count($episodes) ?></span></div>
            <div class="grid grid-3">
                <?php foreach ($episodes as $ep): ?><?php render_episode_card($ep); ?><?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($articles): ?>
        <section class="search-group" aria-labelledby="sr-articles">
            <div class="search-group-head"><h2 id="sr-articles">Explainers</h2><span><?= count($articles) ?></span></div>
            <div class="grid grid-3">
                <?php foreach ($articles as $article): ?><?php render_article_card($article); ?><?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($products): ?>
        <section class="search-group" aria-labelledby="sr-products">
            <div class="search-group-head"><h2 id="sr-products">Merchandise</h2><span><?= count($products) ?></span></div>
            <div class="grid grid-4">
                <?php foreach ($products as $product): ?><?php render_product_card($product); ?><?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pagesFound): ?>
        <section class="search-group" aria-labelledby="sr-pages">
            <div class="search-group-head"><h2 id="sr-pages">Site pages</h2><span><?= count($pagesFound) ?></span></div>
            <ul class="page-results">
                <?php foreach ($pagesFound as $sp): ?>
                <li>
                    <a href="<?= e(url($sp['url'])) ?>">
                        <strong><?= e($sp['title']) ?></strong>
                        <span><?= e($sp['desc']) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
