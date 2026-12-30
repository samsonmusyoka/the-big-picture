<?php
/**
 * Social / community hub.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$socials = social_links();
$latestVideos = get_episodes([], 3);
$featured = get_episodes(['featured' => true], 1)[0] ?? ($latestVideos[0] ?? null);
$byPlatform = [];
foreach ($socials as $social) {
    $byPlatform[strtolower((string) $social['platform'])] = $social;
}
$embedPlatforms = ['x', 'instagram', 'tiktok'];

$guidelines = [
    ['title' => 'Be curious, not certain', 'text' => 'Ask questions before reaching for a verdict. “How does this work?” gets a better conversation than “this is obviously wrong”.'],
    ['title' => 'Argue with evidence, not people', 'text' => 'Disagree with a claim and bring a source. No insults, slurs, harassment, dog-whistles or pile-ons — not about our team and not about other commenters.'],
    ['title' => 'No hate, no incitement', 'text' => 'We remove content that dehumanises people on the basis of ethnicity, religion, nationality, sex, gender identity, disability or sexuality, and we report credible threats.'],
    ['title' => 'Keep it on topic', 'text' => 'Spam, repetitive self-promotion, referral links, crypto pitches and unrelated fundraising are removed. Sharing your own relevant work is fine in moderation.'],
    ['title' => 'Protect people’s privacy', 'text' => 'Do not post private addresses, phone numbers, workplace details or identifying information about private individuals. Public figures are fair game for scrutiny; private citizens are not.'],
    ['title' => 'Corrections are welcome', 'text' => 'If we get something wrong, say so clearly and, if you can, share a source. We would rather look corrected than stay wrong.'],
];

$page = [
    'title' => 'Community & Social Channels | The Big Picture Explained',
    'description' => 'Follow The Big Picture on YouTube, TikTok, Instagram, X, Facebook, Threads and Patreon. Watch the latest films, find our community guidelines and join the conversation.',
    'canonical' => '/community',
    'body_class' => 'page-community',
    'schemas' => [
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Community', 'url' => url('/community')],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Community']]); ?>
        <p class="eyebrow eyebrow-gold">The Big Picture community</p>
        <h1 class="page-title">The map is better with company.</h1>
        <p class="page-lede">Different platforms, same standards. Follow for shorter map stories, longer conversations and the occasional strongly held opinion about projection choices.</p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-large" href="<?= e($byPlatform['youtube']['url'] ?? '#channels') ?>" target="_blank" rel="noopener noreferrer"><?= social_icon('youtube') ?> Subscribe on YouTube</a>
            <a class="btn btn-ghost btn-large" href="#guidelines">Read community guidelines <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="section section-tight-top" aria-labelledby="latest-videos-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Latest films</p>
                <h2 id="latest-videos-title" class="section-title">Watch the newest documentaries</h2>
            </div>
            <a class="text-link" href="<?= e(url('/documentaries')) ?>">All documentaries <span aria-hidden="true">→</span></a>
        </div>

        <?php if ($featured): ?>
        <div class="channel-spotlight" data-reveal>
            <a class="channel-spotlight-media" href="<?= e(url('/documentary/' . $featured['slug'])) ?>">
                <img src="<?= e(image_url($featured['thumbnail'])) ?>" alt="<?= e($featured['title']) ?> — latest documentary" width="960" height="540" loading="lazy" decoding="async">
                <span class="thumb-shade" aria-hidden="true"></span>
                <span class="feature-label"><span class="live-dot" aria-hidden="true"></span> Latest on YouTube</span>
                <span class="play-button play-button-large" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
                <span class="feature-duration"><?= e(duration_label((int) $featured['duration_seconds'])) ?></span>
            </a>
            <div class="channel-spotlight-body">
                <p class="episode-meta"><span class="text-gold"><?= e($featured['category_name'] ?? 'Documentary') ?></span><span aria-hidden="true">·</span><span>Episode <?= (int) $featured['episode_number'] ?></span></p>
                <h3><a href="<?= e(url('/documentary/' . $featured['slug'])) ?>"><?= e($featured['title']) ?></a></h3>
                <p><?= e($featured['short_description']) ?></p>
                <div class="card-actions">
                    <a class="btn btn-primary" href="<?= e(url('/documentary/' . $featured['slug'])) ?>">Watch now</a>
                    <a class="btn btn-outline" href="<?= e(url('/documentaries')) ?>">Browse the library</a>
                </div>
                <p class="embed-note">Video embeds are placeholders in this launch build. Add your official YouTube or Vimeo URLs in the admin panel to stream films directly on the site.</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-3 community-videos">
            <?php foreach ($latestVideos as $ep): ?>
                <?php render_episode_card($ep); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="channels" aria-labelledby="channels-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Find us everywhere</p>
                <h2 id="channels-title" class="section-title">Follow The Big Picture</h2>
                <p class="section-lede">Same midnight navy, same gold mark, same tagline. Our handle is <strong>@TheBigPictureExplained</strong> wherever the platform allows it.</p>
            </div>
        </div>
        <div class="channel-grid">
            <?php foreach ($socials as $social): ?>
            <article class="channel-card" data-reveal>
                <div class="channel-head">
                    <span class="channel-icon" aria-hidden="true"><?= social_icon((string) $social['icon']) ?></span>
                    <div>
                        <h3 class="channel-name"><?= e($social['label']) ?></h3>
                        <p class="channel-handle"><?= e($social['handle']) ?></p>
                    </div>
                </div>
                <p class="channel-desc"><?= e($social['followers_label']) ?></p>
                <a class="btn btn-outline btn-block" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer">Follow on <?= e($social['label']) ?> <span aria-hidden="true">↗</span></a>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="demo-note">All social profile URLs are placeholders in this launch build. Update or deactivate each one in <strong>Admin → Social links</strong>.</p>
    </div>
</section>

<section class="section" aria-labelledby="embeds-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">On the feed</p>
                <h2 id="embeds-title" class="section-title">Latest from our channels</h2>
                <p class="section-lede">Social embeds load from each platform only after the official account is connected. Until then, these clearly labelled cards hold their place without tracking scripts.</p>
            </div>
        </div>
        <div class="embed-grid">
            <?php foreach ($embedPlatforms as $platform): ?>
                <?php if (!isset($byPlatform[$platform])) { continue; } $social = $byPlatform[$platform]; ?>
                <article class="embed-placeholder" data-reveal>
                    <div class="embed-placeholder-head">
                        <span class="embed-platform-icon" aria-hidden="true"><?= social_icon((string) $social['icon']) ?></span>
                        <div><strong><?= e($social['label']) ?></strong><span><?= e($social['handle']) ?></span></div>
                    </div>
                    <div class="embed-placeholder-body">
                        <span class="embed-tag">Embed placeholder</span>
                        <p>Official <?= e($social['label']) ?> posts will appear here once the account is verified and an embed script or oEmbed endpoint is connected.</p>
                    </div>
                    <a class="text-link" href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer">Open profile on <?= e($social['label']) ?> <span aria-hidden="true">↗</span></a>
                </article>
            <?php endforeach; ?>
            <?php if (isset($byPlatform['youtube'])): ?>
            <article class="embed-placeholder embed-placeholder-wide" data-reveal>
                <div class="embed-placeholder-head">
                    <span class="embed-platform-icon" aria-hidden="true"><?= social_icon('youtube') ?></span>
                    <div><strong>YouTube</strong><span><?= e($byPlatform['youtube']['handle']) ?></span></div>
                </div>
                <div class="embed-placeholder-body">
                    <span class="embed-tag">Player embed placeholder</span>
                    <p>Our YouTube player will load here using the privacy-enhanced <code>youtube-nocookie.com</code> domain. On documentary pages, each film has its own player slot driven by the URL in the admin panel.</p>
                </div>
                <a class="text-link" href="<?= e($byPlatform['youtube']['url']) ?>" target="_blank" rel="noopener noreferrer">Open YouTube channel <span aria-hidden="true">↗</span></a>
            </article>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="guidelines" aria-labelledby="guidelines-title">
    <div class="container">
        <div class="guidelines-layout">
            <div class="guidelines-intro">
                <p class="eyebrow eyebrow-gold">Community guidelines</p>
                <h2 id="guidelines-title" class="section-title">How we treat each other here.</h2>
                <p>Our comment sections and social channels are for people who want to understand the world a little better. These six rules keep the conversation useful. They apply across every platform where The Big Picture is active.</p>
                <p>Moderation decisions are made by humans. We may hide, remove or restrict accounts that break these rules, and we do not debate moderation decisions in public threads. If you think we got a moderation call wrong, email <a href="mailto:<?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?>"><?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?></a>.</p>
                <div class="guidelines-callout">
                    <strong>In an emergency</strong>
                    <p>If someone is in immediate danger, contact local emergency services first. We are a small editorial team, not a crisis service.</p>
                </div>
            </div>
            <ol class="guideline-list">
                <?php foreach ($guidelines as $i => $rule): ?>
                <li data-reveal>
                    <span class="guideline-number"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <div>
                        <h3><?= e($rule['title']) ?></h3>
                        <p><?= e($rule['text']) ?></p>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-band-inner">
        <div>
            <p class="eyebrow eyebrow-gold">Go deeper than the feed</p>
            <h2 class="section-title">Full films, maps and sources — free.</h2>
            <p>Social clips are the trailer. The full documentaries, chapter guides and further reading live on this site.</p>
        </div>
        <div class="cta-band-actions">
            <a class="btn btn-primary btn-large" href="<?= e(url('/documentaries')) ?>">Explore documentaries</a>
            <a class="btn btn-ghost btn-large" href="<?= e(url('/explainers')) ?>">Read explainers</a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
