<?php
/**
 * Single explainer / article page.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$slug = get_string('slug', 210);
$article = $slug !== '' ? get_article_by_slug($slug) : null;
if (!$article) {
    http_response_code(404);
    require ROOT_PATH . '/404.php';
    exit;
}

$related = get_related_articles($article, 3);
$shareUrl = url('/article/' . $article['slug']);
$shareTitle = $article['title'] . ' — The Big Picture';
$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Explainers', 'url' => url('/explainers')],
];
if (!empty($article['category_slug'])) {
    $breadcrumbs[] = ['name' => $article['category_name'], 'url' => url('/explainers/category/' . $article['category_slug'])];
}
$breadcrumbs[] = ['name' => $article['title'], 'url' => $shareUrl];

/* Sanitize stored HTML, then add stable IDs to H2 headings and build a table of contents. */
$content = sanitize_editor_html((string) $article['content']);
$toc = [];
$seen = [];
$content = preg_replace_callback('#<h2>(.*?)</h2>#is', static function (array $m) use (&$toc, &$seen): string {
    $plain = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $base = slugify($plain);
    $id = $base;
    $n = 2;
    while (isset($seen[$id])) {
        $id = $base . '-' . $n;
        $n++;
    }
    $seen[$id] = true;
    $toc[] = ['id' => $id, 'title' => $plain];
    return '<h2 id="' . e($id) . '">' . $m[1] . '</h2>';
}, $content) ?? $content;

$wordCount = str_word_count(strip_tags($content));
$pageTitle = $article['seo_title'] ?: ($article['title'] . ' | The Big Picture Explained');
$pageDescription = $article['seo_description'] ?: excerpt_text((string) $article['excerpt'], 155);
$publishedIso = $article['publish_date'] . 'T08:00:00+03:00';

$articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $article['title'],
    'description' => (string) $article['excerpt'],
    'image' => [image_url($article['featured_image'])],
    'datePublished' => $publishedIso,
    'dateModified' => date('c', strtotime((string) $article['updated_at'])),
    'inLanguage' => 'en',
    'articleSection' => $article['category_name'] ?? 'Explainers',
    'wordCount' => $wordCount,
    'author' => [
        '@type' => 'Person',
        'name' => $article['author_name'],
        'url' => url('/about#process'),
    ],
    'publisher' => ['@id' => url('/#organization')],
    'mainEntityOfPage' => [
        '@type' => 'WebPage',
        '@id' => $shareUrl,
    ],
    'isPartOf' => ['@id' => url('/#website')],
];

$page = [
    'title' => $pageTitle,
    'description' => $pageDescription,
    'canonical' => '/article/' . $article['slug'],
    'og_type' => 'article',
    'og_image' => $article['featured_image'],
    'og_image_alt' => $article['title'] . ' — explainer illustration',
    'body_class' => 'page-article',
    'schemas' => [breadcrumb_schema($breadcrumbs), $articleSchema],
    'article' => [
        'published_time' => $publishedIso,
        'modified_time' => date('c', strtotime((string) $article['updated_at'])),
        'section' => $article['category_name'] ?? 'Explainers',
        'tags' => array_values(array_filter([$article['category_name'] ?? '', 'Explainer', 'The Big Picture Explained'])),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<article class="explainer">
    <header class="article-header">
        <div class="container article-header-inner">
            <?php render_breadcrumbs($breadcrumbs); ?>
            <?php if (!empty($article['category_name'])): ?>
            <a class="eyebrow eyebrow-gold" href="<?= e(url('/explainers/category/' . $article['category_slug'])) ?>"><?= e($article['category_name']) ?></a>
            <?php endif; ?>
            <h1 class="article-headline"><?= e($article['title']) ?></h1>
            <p class="page-lede"><?= e($article['excerpt']) ?></p>
            <div class="byline">
                <span class="byline-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr((string) $article['author_name'], 0, 1))) ?></span>
                <div>
                    <p class="byline-name">By <?= e($article['author_name']) ?></p>
                    <p class="byline-meta">
                        <time datetime="<?= e($article['publish_date']) ?>"><?= e(format_date($article['publish_date'], 'F j, Y')) ?></time>
                        <span aria-hidden="true">·</span>
                        <span><?= (int) $article['reading_minutes'] ?> min read</span>
                        <span aria-hidden="true">·</span>
                        <span>Reviewed by the editorial desk</span>
                    </p>
                </div>
            </div>
        </div>
    </header>

    <div class="container article-hero-image">
        <figure>
            <img src="<?= e(image_url($article['featured_image'])) ?>" alt="<?= e($article['title']) ?> — original illustration by The Big Picture" width="1280" height="720" loading="eager" fetchpriority="high" decoding="async">
            <figcaption>Original illustration: The Big Picture Cartography &amp; Design Desk.</figcaption>
        </figure>
    </div>

    <div class="section section-tight-top">
        <div class="container article-layout">
            <div class="article-main">
                <div class="prose article-content">
                    <?= $content ?>
                </div>

                <div class="article-editorial-note">
                    <p class="eyebrow eyebrow-gold">Editorial note</p>
                    <p>This explainer was researched and written by <strong><?= e($article['author_name']) ?></strong> and checked against the primary sources and data available at the time of publication. Figures may be revised as new data is released. Spotted an error? <a href="<?= e(url('/contact#corrections')) ?>">Submit a correction</a>.</p>
                </div>

                <div class="article-share">
                    <p class="aside-title">Share this explainer</p>
                    <div class="share-buttons">
                        <a class="share-btn share-x" href="https://x.com/intent/post?text=<?= rawurlencode($shareTitle) ?>&amp;url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><?= social_icon('x') ?><span>X</span></a>
                        <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><?= social_icon('facebook') ?><span>Facebook</span></a>
                        <a class="share-btn" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5A2.5 2.5 0 1 0 5 8.5a2.5 2.5 0 0 0 0-5ZM3 9.5h4V21H3Zm7 0h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21h-4Z"/></svg><span>LinkedIn</span></a>
                        <button type="button" class="share-btn" data-copy-url="<?= e($shareUrl) ?>" aria-label="Copy link to this explainer"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1 0l2-2A5 5 0 0 0 12 4l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1 0l-2 2A5 5 0 0 0 12 20l1.1-1.1"/></svg><span>Copy link</span></button>
                    </div>
                </div>
            </div>

            <aside class="article-aside" aria-label="Article contents">
                <div class="aside-card aside-card-sticky">
                    <?php if ($toc): ?>
                    <p class="aside-title">In this explainer</p>
                    <ol class="toc-list">
                        <?php foreach ($toc as $item): ?>
                        <li><a href="#<?= e($item['id']) ?>"><?= e($item['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ol>
                    <hr class="aside-rule">
                    <?php endif; ?>
                    <p class="eyebrow eyebrow-gold">The Sunday Atlas</p>
                    <p class="aside-small">One original map, one clear explainer. Every Sunday.</p>
                    <a class="btn btn-small btn-primary btn-block" href="<?= e(url('/support#newsletter')) ?>">Join free</a>
                </div>
            </aside>
        </div>
    </div>

    <?php if ($related): ?>
    <section class="section section-alt" aria-labelledby="related-articles-title">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow eyebrow-gold">Go deeper</p>
                    <h2 id="related-articles-title" class="section-title">Related explainers</h2>
                </div>
                <a class="text-link" href="<?= e(url('/explainers')) ?>">All explainers <span aria-hidden="true">→</span></a>
            </div>
            <div class="grid grid-3">
                <?php foreach ($related as $rel): ?>
                    <?php render_article_card($rel); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</article>

<section class="newsletter-band" aria-labelledby="article-newsletter-title">
    <div class="newsletter-map" aria-hidden="true"></div>
    <div class="container newsletter-inner">
        <div class="newsletter-copy">
            <p class="eyebrow eyebrow-gold">The Sunday Atlas</p>
            <h2 id="article-newsletter-title" class="section-title">Understand more of the map.</h2>
            <p>Join readers in more than 90 countries who get one original map and one clear explainer every Sunday.</p>
        </div>
        <div class="newsletter-action">
            <?php render_newsletter_form('article', 'article'); ?>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
