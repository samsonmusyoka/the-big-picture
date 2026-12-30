<?php
/**
 * Explainers / articles library with search and type filters.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$articleCategories = get_article_categories();
$typeSlug = get_string('type', 90);
$q = get_string('q', 100);
$activeType = $typeSlug !== '' ? get_article_category_by_slug($typeSlug) : null;
if ($typeSlug !== '' && !$activeType) {
    http_response_code(404);
    require ROOT_PATH . '/404.php';
    exit;
}

$pageNum = get_int('page', 1, 1, 500);
$filters = [];
if ($activeType) {
    $filters['type'] = $activeType['slug'];
}
if ($q !== '') {
    $filters['q'] = $q;
}
$total = count_articles($filters);
$pager = paginate($total, 9, $pageNum);
$articles = get_articles($filters, $pager['per_page'], $pager['offset']);

if ($q !== '') {
    $title = 'Search explainers: ' . $q . ' | The Big Picture';
    $description = 'Search results for “' . $q . '” across The Big Picture explainer library.';
    $canonical = '/explainers?q=' . rawurlencode($q);
    $robots = 'noindex, follow';
} elseif ($activeType) {
    $title = $activeType['name'] . ' | The Big Picture Explained';
    $description = $activeType['description'] . ' Clear, sourced explanations from The Big Picture Explained.';
    $canonical = '/explainers/category/' . $activeType['slug'];
    $robots = 'index, follow, max-image-preview:large';
} else {
    $title = 'Explainers: Country Guides, Timelines & Map Stories | The Big Picture';
    $description = 'Search clear, sourced explainers from The Big Picture: country guides, historical timelines, maps and data stories, glossary terms and “how does this work?” answers.';
    $canonical = '/explainers';
    $robots = 'index, follow, max-image-preview:large';
}

$basePath = $activeType ? '/explainers/category/' . $activeType['slug'] : '/explainers';
$extraQuery = $q !== '' ? ['q' => $q] : [];
$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Explainers', 'url' => url('/explainers')],
];
if ($activeType) {
    $breadcrumbs[] = ['name' => $activeType['name'], 'url' => url($basePath)];
}

$listItems = [];
foreach ($articles as $i => $article) {
    $listItems[] = [
        '@type' => 'ListItem',
        'position' => $pager['offset'] + $i + 1,
        'url' => url('/article/' . $article['slug']),
        'name' => $article['title'],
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
    'body_class' => 'page-explainers',
    'schemas' => $schemas,
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs($breadcrumbs); ?>
        <p class="eyebrow eyebrow-gold">The Big Picture Explained</p>
        <h1 class="page-title">Clear answers to complicated questions.</h1>
        <p class="page-lede">Country guides, historical timelines, original map stories, glossary terms and “how does this work?” explainers. Every piece is sourced, dated and written in plain English.</p>
    </div>
</section>

<section class="section section-tight-top" aria-label="Explainer library">
    <div class="container">
        <div class="library-toolbar">
            <nav class="filter-pills" aria-label="Filter explainers by type">
                <a class="filter-pill<?= $activeType ? '' : ' is-active' ?>" href="<?= e(url('/explainers')) ?>"<?= $activeType ? '' : ' aria-current="page"' ?>>All explainers <span><?= (int) count_articles() ?></span></a>
                <?php foreach ($articleCategories as $type): ?>
                <a class="filter-pill<?= $activeType && $activeType['id'] === $type['id'] ? ' is-active' : '' ?>" href="<?= e(url('/explainers/category/' . $type['slug'])) ?>"<?= $activeType && $activeType['id'] === $type['id'] ? ' aria-current="page"' : '' ?>><?= e($type['name']) ?> <span><?= (int) $type['article_count'] ?></span></a>
                <?php endforeach; ?>
            </nav>
            <form class="library-search" action="<?= e(url('/explainers')) ?>" method="get" role="search">
                <?php if ($activeType): ?><input type="hidden" name="type" value="<?= e($activeType['slug']) ?>"><?php endif; ?>
                <label class="sr-only" for="explainer-q">Search explainers</label>
                <input type="search" id="explainer-q" name="q" value="<?= e($q) ?>" placeholder="Search explainers…" maxlength="100">
                <button type="submit" class="btn btn-small btn-outline">Search</button>
            </form>
        </div>

        <div class="library-summary">
            <p>
                <?php if ($activeType): ?>
                    <strong><?= e($activeType['name']) ?></strong> — <?= e($activeType['description']) ?>
                <?php elseif ($q !== ''): ?>
                    Showing <?= (int) $total ?> result<?= $total === 1 ? '' : 's' ?> for “<strong><?= e($q) ?></strong>”.
                <?php else: ?>
                    Showing all <strong><?= (int) $total ?></strong> explainers, newest first. Use the filters or search to narrow the library.
                <?php endif; ?>
            </p>
            <?php if ($q !== '' || $activeType): ?><a class="text-link" href="<?= e(url('/explainers')) ?>">Clear filters <span aria-hidden="true">×</span></a><?php endif; ?>
        </div>

        <?php if ($articles): ?>
        <div class="grid grid-3 explainer-library">
            <?php foreach ($articles as $article): ?>
                <?php render_article_card($article); ?>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p class="eyebrow eyebrow-gold">No matches</p>
            <h2>We have not explained that yet.</h2>
            <p>Try a different phrase or browse all explainers. If you have a question we should answer, send it to us.</p>
            <div class="empty-actions">
                <a class="btn btn-primary" href="<?= e(url('/explainers')) ?>">Browse all explainers</a>
                <a class="btn btn-outline" href="<?= e(url('/contact')) ?>">Suggest a topic</a>
            </div>
        </div>
        <?php endif; ?>

        <?php render_pagination($pager, $basePath, $extraQuery); ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
