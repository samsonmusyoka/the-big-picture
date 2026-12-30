<?php
/**
 * Documentaries / episodes library with category filters.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$categories = get_categories();
$categorySlug = get_string('category', 90);
$q = get_string('q', 100);
$activeCategory = $categorySlug !== '' ? get_category_by_slug($categorySlug) : null;
if ($categorySlug !== '' && !$activeCategory) {
    http_response_code(404);
    require ROOT_PATH . '/404.php';
    exit;
}

$pageNum = get_int('page', 1, 1, 500);
$perPage = 9;
$filters = [];
if ($activeCategory) {
    $filters['category'] = $activeCategory['slug'];
}
if ($q !== '') {
    $filters['q'] = $q;
}
$total = count_episodes($filters);
$pager = paginate($total, $perPage, $pageNum);
$episodes = get_episodes($filters, $pager['per_page'], $pager['offset']);

if ($q !== '') {
    $title = 'Search documentaries: ' . $q . ' | The Big Picture';
    $description = 'Search results for “' . $q . '” across The Big Picture documentary library.';
    $canonical = '/documentaries?q=' . rawurlencode($q);
    $robots = 'noindex, follow';
} elseif ($activeCategory) {
    $title = $activeCategory['name'] . ' Documentaries & Films | The Big Picture';
    $description = 'Watch The Big Picture’s ' . strtolower($activeCategory['name']) . ' documentaries and explainers: ' . $activeCategory['description'];
    $canonical = '/category/' . $activeCategory['slug'];
    $robots = 'index, follow, max-image-preview:large';
} else {
    $title = 'Documentaries & Episodes | The Big Picture';
    $description = 'Browse every Big Picture documentary: geography, history, politics, science, culture, economics, conflict and diplomacy — explained with original maps and cited sources.';
    $canonical = '/documentaries';
    $robots = 'index, follow, max-image-preview:large';
}

$basePath = $activeCategory ? '/category/' . $activeCategory['slug'] : '/documentaries';
$extraQuery = $q !== '' ? ['q' => $q] : [];

$listItems = [];
foreach ($episodes as $i => $ep) {
    $listItems[] = [
        '@type' => 'ListItem',
        'position' => $pager['offset'] + $i + 1,
        'url' => url('/documentary/' . $ep['slug']),
        'name' => $ep['title'],
    ];
}
$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Documentaries', 'url' => url('/documentaries')],
];
if ($activeCategory) {
    $breadcrumbs[] = ['name' => $activeCategory['name'], 'url' => url('/category/' . $activeCategory['slug'])];
}

$schemas = [
    breadcrumb_schema($breadcrumbs),
    [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $title,
        'description' => $description,
        'url' => url($canonical),
        'isPartOf' => ['@id' => url('/#website')],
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
    'robots' => $robots,
    'body_class' => 'page-documentaries',
    'schemas' => $schemas,
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs($breadcrumbs); ?>
        <p class="eyebrow eyebrow-gold">The film library</p>
        <h1 class="page-title">Documentaries that connect the dots.</h1>
        <p class="page-lede">Every film is built from primary research, original cartography and named sources. Filter by theme, search the library, then go deeper with chapters and further reading.</p>
    </div>
</section>

<section class="section section-tight-top" aria-label="Documentary library">
    <div class="container">
        <div class="library-toolbar">
            <nav class="filter-pills" aria-label="Filter documentaries by category">
                <a class="filter-pill<?= $activeCategory ? '' : ' is-active' ?>" href="<?= e(url('/documentaries')) ?>"<?= $activeCategory ? '' : ' aria-current="page"' ?>>All films <span><?= (int) count_episodes() ?></span></a>
                <?php foreach ($categories as $cat): ?>
                <a class="filter-pill<?= $activeCategory && $activeCategory['id'] === $cat['id'] ? ' is-active' : '' ?>" href="<?= e(url('/category/' . $cat['slug'])) ?>"<?= $activeCategory && $activeCategory['id'] === $cat['id'] ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="library-search" action="<?= e(url('/documentaries')) ?>" method="get" role="search">
                <?php if ($activeCategory): ?><input type="hidden" name="category" value="<?= e($activeCategory['slug']) ?>"><?php endif; ?>
                <label class="sr-only" for="library-q">Search documentaries</label>
                <input type="search" id="library-q" name="q" value="<?= e($q) ?>" placeholder="Search films…" maxlength="100">
                <button type="submit" class="btn btn-small btn-outline">Search</button>
            </form>
        </div>

        <div class="library-summary">
            <p>
                <?php if ($activeCategory): ?>
                    <strong><?= e($activeCategory['name']) ?></strong> — <?= e($activeCategory['description']) ?>
                <?php elseif ($q !== ''): ?>
                    Showing <?= (int) $total ?> result<?= $total === 1 ? '' : 's' ?> for “<strong><?= e($q) ?></strong>”.
                <?php else: ?>
                    Showing all <strong><?= (int) $total ?></strong> published films and episodes.
                <?php endif; ?>
            </p>
            <?php if ($q !== '' || $activeCategory): ?><a class="text-link" href="<?= e(url('/documentaries')) ?>">Clear filters <span aria-hidden="true">×</span></a><?php endif; ?>
        </div>

        <?php if ($episodes): ?>
        <div class="grid grid-3 library-grid">
            <?php foreach ($episodes as $ep): ?>
                <?php render_episode_card($ep); ?>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p class="eyebrow eyebrow-gold">Nothing here yet</p>
            <h2>No films match that search.</h2>
            <p>Try a broader phrase, browse another category, or explore the written explainer library.</p>
            <div class="empty-actions">
                <a class="btn btn-primary" href="<?= e(url('/documentaries')) ?>">View all documentaries</a>
                <a class="btn btn-outline" href="<?= e(url('/explainers')) ?>">Browse explainers</a>
            </div>
        </div>
        <?php endif; ?>

        <?php render_pagination($pager, $basePath, $extraQuery); ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
