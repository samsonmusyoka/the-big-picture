<?php
/**
 * Home page — The Big Picture.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$featuredList = get_episodes(['featured' => true], 1);
$featured = $featuredList[0] ?? (get_episodes([], 1)[0] ?? null);
$latest = get_episodes($featured ? ['exclude' => $featured['id']] : [], 3);
$explainers = get_articles(['featured' => true], 4);
if (count($explainers) < 4) {
    $explainers = get_articles([], 4);
}
$categories = get_categories();
$featuredProducts = get_products(['featured' => true], 4);
$socials = social_links();
$episodeCount = count_episodes();
$articleCount = count_articles();

$page = [
    'title' => 'The Big Picture | Geography, History & Global Stories Explained',
    'description' => 'Explore geography, history, politics, science, and global events through cinematic documentaries, original maps, and clear explainers from The Big Picture.',
    'canonical' => '/',
    'body_class' => 'page-home',
    'og_image' => 'assets/img/site/og-default.png',
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="hero" aria-labelledby="hero-title">
    <div class="hero-bg" aria-hidden="true">
        <div class="hero-map"></div>
        <div class="hero-grid"></div>
        <div class="hero-glow hero-glow-one"></div>
        <div class="hero-glow hero-glow-two"></div>
        <div class="hero-grain"></div>
    </div>
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="eyebrow eyebrow-gold" data-reveal><?= e((string) setting('hero_eyebrow', 'Documentary • Original maps • Clear explainers')) ?></p>
            <h1 id="hero-title" data-reveal>See the connections <span class="gold-underline">behind the headlines.</span></h1>
            <p class="hero-lede" data-reveal>The Big Picture makes cinematic documentaries and clear, original explainers about geography, history, power and the planet — so the world makes a little more sense.</p>
            <div class="hero-actions" data-reveal>
                <?php if ($featured): ?>
                <a class="btn btn-primary btn-large" href="<?= e(url('/documentary/' . $featured['slug'])) ?>">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5Z"/></svg>
                    Watch the latest film
                </a>
                <?php endif; ?>
                <a class="btn btn-ghost btn-large" href="<?= e(url('/explainers')) ?>">Explore explainers <span aria-hidden="true">→</span></a>
            </div>
            <dl class="hero-stats" data-reveal>
                <div><dt>Films &amp; episodes</dt><dd><?= (int) $episodeCount ?>+</dd></div>
                <div><dt>Original explainers</dt><dd><?= (int) $articleCount ?>+</dd></div>
                <div><dt>Sources cited</dt><dd>Every film</dd></div>
            </dl>
        </div>

        <div class="hero-feature" data-reveal>
            <?php if ($featured): ?>
            <article class="feature-frame">
                <a class="feature-media" href="<?= e(url('/documentary/' . $featured['slug'])) ?>" aria-label="Watch featured documentary: <?= e($featured['title']) ?>">
                    <img src="<?= e(image_url($featured['thumbnail'])) ?>" alt="<?= e($featured['title']) ?> — featured documentary key art" width="800" height="450" fetchpriority="high" decoding="async">
                    <span class="thumb-shade" aria-hidden="true"></span>
                    <span class="feature-label"><span class="live-dot" aria-hidden="true"></span> Featured documentary</span>
                    <span class="play-button play-button-large" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg>
                    </span>
                    <span class="feature-duration"><?= e(duration_label((int) $featured['duration_seconds'])) ?></span>
                </a>
                <div class="feature-body">
                    <p class="episode-meta">
                        <?php if (!empty($featured['category_name'])): ?><span class="text-gold"><?= e($featured['category_name']) ?></span><span aria-hidden="true">·</span><?php endif; ?>
                        <span>Episode <?= (int) $featured['episode_number'] ?></span>
                        <span aria-hidden="true">·</span>
                        <time datetime="<?= e($featured['publish_date']) ?>"><?= e(format_date($featured['publish_date'])) ?></time>
                    </p>
                    <h2 class="feature-title"><a href="<?= e(url('/documentary/' . $featured['slug'])) ?>"><?= e($featured['title']) ?></a></h2>
                    <p><?= e(excerpt_text((string) $featured['short_description'], 170)) ?></p>
                    <a class="btn btn-outline btn-small" href="<?= e(url('/documentary/' . $featured['slug'])) ?>">Watch &amp; explore sources <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-topics" aria-label="Topics we cover">
        <div class="container hero-topics-inner">
            <span class="hero-topics-label">We explain</span>
            <ul>
                <li>Geography</li><li>History</li><li>Politics</li><li>Science</li><li>Culture</li><li>Economics</li><li>Conflict &amp; diplomacy</li>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="latest" aria-labelledby="latest-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Now streaming</p>
                <h2 id="latest-title" class="section-title">Latest films</h2>
            </div>
            <a class="text-link" href="<?= e(url('/documentaries')) ?>">Browse the full library <span aria-hidden="true">→</span></a>
        </div>
        <div class="grid grid-3">
            <?php foreach ($latest as $ep): ?>
                <?php render_episode_card($ep); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="explainers" aria-labelledby="explainers-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Read &amp; understand</p>
                <h2 id="explainers-title" class="section-title">Popular explainers</h2>
                <p class="section-lede">Country guides, timelines, map stories and plain-language answers — researched, sourced and written for the curious.</p>
            </div>
            <a class="text-link" href="<?= e(url('/explainers')) ?>">All explainers <span aria-hidden="true">→</span></a>
        </div>
        <div class="explainer-grid">
            <?php foreach ($explainers as $i => $article): ?>
                <div class="<?= $i === 0 ? 'explainer-lead' : 'explainer-item' ?>">
                    <?php render_article_card($article, ['variant' => $i === 0 ? 'lead' : '']); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="categories" aria-labelledby="categories-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Find your thread</p>
                <h2 id="categories-title" class="section-title">Browse by category</h2>
            </div>
            <a class="text-link" href="<?= e(url('/documentaries')) ?>">See every episode <span aria-hidden="true">→</span></a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
            <a class="category-card" href="<?= e(url('/category/' . $cat['slug'])) ?>" style="--cat-accent: <?= e($cat['accent_color']) ?>" data-reveal>
                <span class="category-index"><?= e(str_pad((string) $cat['display_order'], 2, '0', STR_PAD_LEFT)) ?></span>
                <h3 class="category-name"><?= e($cat['name']) ?></h3>
                <p class="category-desc"><?= e($cat['description']) ?></p>
                <span class="category-link">Explore <span aria-hidden="true">→</span></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="newsletter-band" id="newsletter" aria-labelledby="newsletter-title">
    <div class="newsletter-map" aria-hidden="true"></div>
    <div class="container newsletter-inner">
        <div class="newsletter-copy" data-reveal>
            <p class="eyebrow eyebrow-gold">The Sunday Atlas</p>
            <h2 id="newsletter-title" class="section-title"><?= e((string) setting('newsletter_title', 'The Sunday Atlas')) ?></h2>
            <p><?= e((string) setting('newsletter_blurb')) ?></p>
        </div>
        <div class="newsletter-action" data-reveal>
            <?php render_newsletter_form('homepage', 'home'); ?>
        </div>
    </div>
</section>

<section class="section" id="shop" aria-labelledby="shop-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Wear the curiosity</p>
                <h2 id="shop-title" class="section-title">Featured merchandise</h2>
                <p class="section-lede">Small-batch pieces designed in-house. Every purchase helps fund independent research and original cartography.</p>
            </div>
            <a class="text-link" href="<?= e(url('/merch')) ?>">Visit the shop <span aria-hidden="true">→</span></a>
        </div>
        <div class="grid grid-4">
            <?php foreach ($featuredProducts as $product): ?>
                <?php render_product_card($product); ?>
            <?php endforeach; ?>
        </div>
        <p class="demo-note"><strong>Demo storefront:</strong> checkout is a working preview only. No payment is processed and no physical goods are shipped.</p>
    </div>
</section>

<section class="section section-alt" id="community" aria-labelledby="community-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Follow the story</p>
                <h2 id="community-title" class="section-title">Where the conversation continues</h2>
                <p class="section-lede">Short maps on TikTok, deeper cuts on YouTube, field notes on Instagram and weekly analysis on X. Same brand, same standards, wherever you follow us.</p>
            </div>
            <a class="text-link" href="<?= e(url('/community')) ?>">Community hub <span aria-hidden="true">→</span></a>
        </div>
        <div class="social-grid">
            <?php foreach ($socials as $social): ?>
            <a class="social-card" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" data-reveal>
                <span class="social-card-icon" aria-hidden="true"><?= social_icon((string) $social['icon']) ?></span>
                <span class="social-card-text">
                    <strong><?= e($social['label']) ?></strong>
                    <span><?= e($social['followers_label'] ?: $social['handle']) ?></span>
                </span>
                <span class="social-card-arrow" aria-hidden="true">↗</span>
            </a>
            <?php endforeach; ?>
        </div>
        <p class="demo-note demo-note-inline">Social profile links are placeholders in this launch build. Replace them in <strong>Admin → Social links</strong>.</p>
    </div>
</section>

<section class="section trust-section" aria-labelledby="trust-title">
    <div class="container">
        <div class="trust-head">
            <p class="eyebrow eyebrow-gold">Our promise</p>
            <h2 id="trust-title" class="section-title">Cinematic does not mean made up.</h2>
            <p class="section-lede">Beautiful films are only worth making if you can trust what is in them. Every Big Picture story is built on named sources, transparent methods and a correction process that never sleeps.</p>
        </div>
        <div class="trust-grid">
            <article class="trust-card" data-reveal>
                <span class="trust-number">01</span>
                <h3>Evidence before narrative</h3>
                <p>We research first, then find the story. Claims are checked against primary documents, peer-reviewed research and named experts — and the sources sit right under each film and article.</p>
            </article>
            <article class="trust-card" data-reveal>
                <span class="trust-number">02</span>
                <h3>Maps you can audit</h3>
                <p>Our maps cite their datasets and show their assumptions. When a border is contested or a figure is uncertain, we say so on the page and in the frame.</p>
            </article>
            <article class="trust-card" data-reveal>
                <span class="trust-number">03</span>
                <h3>Honest about AI</h3>
                <p>We use AI for transcription, subtitling and workflow support — never for fabricated footage or fake presenters. Each film and article discloses how AI was used.</p>
            </article>
            <article class="trust-card" data-reveal>
                <span class="trust-number">04</span>
                <h3>Corrections in public</h3>
                <p>When we get something wrong, we fix it quickly and say what changed. Corrections are logged with a date and linked from the original piece.</p>
            </article>
        </div>
        <div class="trust-actions">
            <a class="btn btn-outline" href="<?= e(url('/about')) ?>">Read our editorial standards</a>
            <a class="text-link" href="<?= e(url('/corrections-policy')) ?>">Corrections policy <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
