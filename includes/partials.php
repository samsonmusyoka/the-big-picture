<?php
/**
 * Reusable presentation components.
 */
declare(strict_types=1);

function render_breadcrumbs(array $items): void
{
    if (!$items) {
        return;
    }
    echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
    $last = count($items) - 1;
    foreach (array_values($items) as $i => $item) {
        if ($i === $last) {
            echo '<li aria-current="page">' . e($item['name']) . '</li>';
        } else {
            echo '<li><a href="' . e($item['url'] ?? url('/')) . '">' . e($item['name']) . '</a></li>';
        }
    }
    echo '</ol></nav>';
}

function render_episode_card(array $ep, array $options = []): void
{
    $headingTag = ($options['heading'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
    $showExcerpt = $options['excerpt'] ?? true;
    $watchLabel = $options['watch_label'] ?? 'Watch';
    $detailUrl = url('/documentary/' . $ep['slug']);
    $meta = [];
    if (!empty($ep['episode_number'])) {
        $meta[] = 'Episode ' . (int) $ep['episode_number'];
    }
    $meta[] = duration_label((int) ($ep['duration_seconds'] ?? 0));
    ?>
    <article class="episode-card" data-reveal>
        <a class="episode-thumb" href="<?= e($detailUrl) ?>" aria-label="Watch <?= e($ep['title']) ?>" tabindex="-1">
            <img src="<?= e(image_url($ep['thumbnail'] ?? '', 'assets/img/site/og-default.png')) ?>" alt="<?= e($ep['title']) ?> — documentary thumbnail" width="640" height="360" loading="lazy" decoding="async">
            <span class="thumb-shade" aria-hidden="true"></span>
            <?php if (!empty($ep['category_name'])): ?>
            <span class="chip chip-category" style="--chip-accent: <?= e($ep['accent_color'] ?? '#EEB945') ?>"><?= e($ep['category_name']) ?></span>
            <?php endif; ?>
            <span class="episode-number">EP <?= e(str_pad((string) ($ep['episode_number'] ?? 0), 2, '0', STR_PAD_LEFT)) ?></span>
            <span class="play-button" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg>
            </span>
            <span class="duration-pill"><?= e(format_duration((int) ($ep['duration_seconds'] ?? 0))) ?></span>
        </a>
        <div class="episode-body">
            <p class="episode-meta"><span><?= e(implode(' · ', $meta)) ?></span><span aria-hidden="true">·</span><time datetime="<?= e($ep['publish_date'] ?? '') ?>"><?= e(format_date($ep['publish_date'] ?? '')) ?></time></p>
            <<?= $headingTag ?> class="episode-title"><a href="<?= e($detailUrl) ?>"><?= e($ep['title']) ?></a></<?= $headingTag ?>>
            <?php if ($showExcerpt): ?>
            <p class="episode-excerpt"><?= e(excerpt_text((string) ($ep['short_description'] ?? ''), 135)) ?></p>
            <?php endif; ?>
            <div class="card-actions">
                <a class="btn btn-small btn-primary" href="<?= e($detailUrl) ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5Z"/></svg>
                    <?= e($watchLabel) ?>
                </a>
                <a class="text-link" href="<?= e($detailUrl) ?>#about">Read more <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </article>
    <?php
}

function render_article_card(array $article, array $options = []): void
{
    $headingTag = ($options['heading'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
    $detailUrl = url('/article/' . $article['slug']);
    $variant = $options['variant'] ?? '';
    ?>
    <article class="article-card<?= $variant ? ' article-card-' . e($variant) : '' ?>" data-reveal>
        <a class="article-thumb" href="<?= e($detailUrl) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(image_url($article['featured_image'] ?? '', 'assets/img/site/og-default.png')) ?>" alt="<?= e($article['title']) ?> — explainer illustration" width="640" height="400" loading="lazy" decoding="async">
        </a>
        <div class="article-body">
            <p class="article-meta">
                <?php if (!empty($article['category_name'])): ?><span class="eyebrow"><?= e($article['category_name']) ?></span><?php endif; ?>
                <span><?= (int) ($article['reading_minutes'] ?? 5) ?> min read</span>
            </p>
            <<?= $headingTag ?> class="article-title"><a href="<?= e($detailUrl) ?>"><?= e($article['title']) ?></a></<?= $headingTag ?>>
            <p class="article-excerpt"><?= e(excerpt_text((string) ($article['excerpt'] ?? ''), 150)) ?></p>
            <a class="text-link" href="<?= e($detailUrl) ?>">Read the explainer <span aria-hidden="true">→</span></a>
        </div>
    </article>
    <?php
}

function render_product_card(array $product, array $options = []): void
{
    $headingTag = ($options['heading'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
    $detailUrl = url('/product/' . $product['slug']);
    $image = $product['primary_image'] ?? ($product['images'][0]['image_path'] ?? '');
    $alt = $product['images'][0]['alt_text'] ?? ($product['name'] . ' product photo');
    ?>
    <article class="product-card" data-reveal>
        <a class="product-thumb" href="<?= e($detailUrl) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(image_url($image)) ?>" alt="<?= e($alt) ?>" width="640" height="640" loading="lazy" decoding="async">
            <?php if (!empty($product['badge'])): ?><span class="product-badge"><?= e($product['badge']) ?></span><?php endif; ?>
        </a>
        <div class="product-body">
            <p class="product-category"><?= e($product['product_category']) ?></p>
            <<?= $headingTag ?> class="product-title"><a href="<?= e($detailUrl) ?>"><?= e($product['name']) ?></a></<?= $headingTag ?>>
            <p class="product-price">
                <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?>
                <span class="price-now"><?= e(money((float) $product['price'])) ?></span>
                <span class="price-was"><?= e(money((float) $product['compare_at_price'])) ?></span>
                <?php else: ?>
                <span class="price-now"><?= e(money((float) $product['price'])) ?></span>
                <?php endif; ?>
            </p>
            <a class="btn btn-small btn-outline" href="<?= e($detailUrl) ?>">View product <span aria-hidden="true">→</span></a>
        </div>
    </article>
    <?php
}

function render_newsletter_form(string $source = 'website', string $variant = ''): void
{
    ?>
    <form class="newsletter-form<?= $variant ? ' newsletter-form-' . e($variant) : '' ?>" action="<?= e(url('/newsletter-subscribe')) ?>" method="post" data-newsletter-form>
        <?= csrf_field() ?>
        <input type="hidden" name="source" value="<?= e($source) ?>">
        <div class="hp-field" aria-hidden="true">
            <label for="nl-website-<?= e($source) ?>-<?= e($variant) ?>">Leave this field empty</label>
            <input type="text" id="nl-website-<?= e($source) ?>-<?= e($variant) ?>" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="newsletter-fields">
            <label class="sr-only" for="nl-email-<?= e($source) ?>-<?= e($variant) ?>">Email address</label>
            <input type="email" id="nl-email-<?= e($source) ?>-<?= e($variant) ?>" name="email" placeholder="you@example.com" maxlength="190" required autocomplete="email" inputmode="email">
            <button type="submit" class="btn btn-primary">Subscribe <span aria-hidden="true">→</span></button>
        </div>
        <p class="newsletter-consent">By subscribing you agree to our <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a>. One email a week. Unsubscribe in one click.</p>
    </form>
    <?php
}

function render_pagination(array $pager, string $basePath, array $query = []): void
{
    if (($pager['pages'] ?? 1) <= 1) {
        return;
    }
    $current = (int) $pager['current'];
    $pages = (int) $pager['pages'];
    $link = static function (int $page) use ($basePath, $query): string {
        $params = $query;
        if ($page > 1) {
            $params['page'] = $page;
        }
        $qs = http_build_query($params);
        return url($basePath) . ($qs !== '' ? '?' . $qs : '');
    };
    ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if ($current > 1): ?><a class="page-link" href="<?= e($link($current - 1)) ?>" rel="prev">← Previous</a><?php endif; ?>
        <span class="page-status">Page <?= $current ?> of <?= $pages ?></span>
        <?php if ($current < $pages): ?><a class="page-link" href="<?= e($link($current + 1)) ?>" rel="next">Next →</a><?php endif; ?>
    </nav>
    <?php
}

/** Shared layout for policy and legal pages. $sections = [[id, title, html], ...]. */
function render_legal_page(string $title, string $lede, string $updated, array $sections): void
{
    ?>
    <section class="page-hero page-hero-compact page-hero-map">
        <div class="container">
            <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => $title]]); ?>
            <p class="eyebrow eyebrow-gold">Trust &amp; legal</p>
            <h1 class="page-title"><?= e($title) ?></h1>
            <p class="page-lede"><?= e($lede) ?></p>
            <p class="legal-updated">Last updated: <time datetime="<?= e($updated) ?>"><?= e(format_date($updated, 'F j, Y')) ?></time></p>
        </div>
    </section>

    <section class="section section-tight-top">
        <div class="container legal-layout">
            <aside class="about-aside" aria-label="On this page">
                <p class="aside-title">On this page</p>
                <ul class="aside-nav">
                    <?php foreach ($sections as $section): ?>
                    <li><a href="#<?= e($section['id']) ?>"><?= e($section['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <div class="aside-card">
                    <p class="aside-title">Need clarity?</p>
                    <p class="aside-small">Email <a href="mailto:<?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?>"><?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?></a> and we will answer in plain language.</p>
                    <a class="btn btn-small btn-outline btn-block" href="<?= e(url('/contact')) ?>">Contact the desk</a>
                </div>
            </aside>
            <div class="prose legal-content">
                <?php foreach ($sections as $section): ?>
                <section id="<?= e($section['id']) ?>">
                    <h2><?= e($section['title']) ?></h2>
                    <?= $section['html'] ?>
                </section>
                <?php endforeach; ?>
                <p class="legal-back"><a class="text-link" href="<?= e(url('/')) ?>"><span aria-hidden="true">←</span> Back to The Big Picture</a></p>
            </div>
        </div>
    </section>
    <?php
}

/** FAQPage structured data from [question => answer] pairs. */
function faq_schema(array $faqs): array
{
    $entities = [];
    foreach ($faqs as $q => $a) {
        $entities[] = [
            '@type' => 'Question',
            'name' => $q,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
}

/** Accessible FAQ accordion from [question => answer] pairs. */
function render_faqs(array $faqs): void
{
    echo '<div class="faq-list">';
    foreach ($faqs as $q => $a) {
        echo '<details class="faq-item"><summary>' . e($q) . '</summary><div class="faq-answer"><p>' . e($a) . '</p></div></details>';
    }
    echo '</div>';
}
