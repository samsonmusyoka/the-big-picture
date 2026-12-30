<?php
/**
 * 404 — Page not found.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
http_response_code(404);

$page = [
    'title' => 'Page Not Found (404) | The Big Picture',
    'description' => 'The page you were looking for could not be found. Explore The Big Picture documentaries, explainers, merchandise or search the site.',
    'canonical' => '/404',
    'robots' => 'noindex, follow',
    'body_class' => 'page-404',
    'hide_announcement' => true,
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="not-found">
    <div class="hero-bg" aria-hidden="true">
        <div class="hero-map"></div>
        <div class="hero-grid"></div>
        <div class="hero-glow hero-glow-one"></div>
        <div class="hero-grain"></div>
    </div>
    <div class="container not-found-inner">
        <p class="not-found-code" aria-hidden="true">4<span>0</span>4</p>
        <p class="eyebrow eyebrow-gold">Off the edge of the map</p>
        <h1 class="page-title">This page has not been charted.</h1>
        <p class="page-lede">The link may be old, mistyped or moved. The rest of the atlas is still here — start with one of these routes.</p>
        <div class="hero-actions not-found-actions">
            <a class="btn btn-primary btn-large" href="<?= e(url('/')) ?>">Return home</a>
            <a class="btn btn-ghost btn-large" href="<?= e(url('/documentaries')) ?>">Browse documentaries</a>
            <a class="btn btn-ghost btn-large" href="<?= e(url('/explainers')) ?>">Read explainers</a>
        </div>
        <form class="search-hero-form not-found-search" action="<?= e(url('/search')) ?>" method="get" role="search">
            <label class="sr-only" for="notfound-q">Search The Big Picture</label>
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
            <input type="search" id="notfound-q" name="q" placeholder="Search films, explainers and products…" maxlength="100">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <div class="not-found-links">
            <p>Popular right now</p>
            <ul>
                <li><a href="<?= e(url('/documentary/south-sudan-independent-but-at-peace')) ?>">South Sudan: Independent, But at Peace?</a></li>
                <li><a href="<?= e(url('/article/africa-time-zones-map')) ?>">Why Africa has so many time zones</a></li>
                <li><a href="<?= e(url('/article/how-a-city-becomes-a-capital')) ?>">How a city becomes a capital</a></li>
                <li><a href="<?= e(url('/merch')) ?>">The Big Picture shop</a></li>
                <li><a href="<?= e(url('/contact')) ?>">Contact the editorial desk</a></li>
            </ul>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
