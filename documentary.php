<?php
/**
 * Single documentary page.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$slug = get_string('slug', 200);
$episode = $slug !== '' ? get_episode_by_slug($slug) : null;
if (!$episode) {
    http_response_code(404);
    require ROOT_PATH . '/404.php';
    exit;
}

$chapters = get_episode_chapters((int) $episode['id']);
$sources = get_episode_sources((int) $episode['id']);
$related = get_related_episodes($episode, 3);
$shareUrl = url('/documentary/' . $episode['slug']);
$shareTitle = $episode['title'] . ' — The Big Picture';

/* Build the player source according to the configured provider/URL. */
$embedUrl = '';
$directVideo = '';
$videoMime = '';
$videoContentUrl = '';
$videoUrl = trim((string) ($episode['video_url'] ?? ''));
if ($videoUrl !== '') {
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})#i', $videoUrl, $m)) {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1';
        $videoContentUrl = $videoUrl;
    } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#i', $videoUrl, $m)) {
        $embedUrl = 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
        $videoContentUrl = $videoUrl;
    } elseif (is_local_video_path($videoUrl)) {
        // Uploaded through Admin → Episodes and stored under assets/uploads/videos/.
        $directVideo = url('/' . ltrim($videoUrl, '/'));
        $videoMime = video_mime_for_path($videoUrl);
        $videoContentUrl = $directVideo;
    } elseif (preg_match('#\.(mp4|m4v|webm|ogv|ogg|mov)(\?.*)?$#i', $videoUrl)) {
        $directVideo = $videoUrl;
        $videoMime = video_mime_for_path($videoUrl);
        $videoContentUrl = $videoUrl;
    }
}

$pageTitle = $episode['seo_title'] ?: ($episode['title'] . ' | The Big Picture');
$pageDescription = $episode['seo_description'] ?: excerpt_text((string) $episode['short_description'], 155);
$breadcrumbs = [
    ['name' => 'Home', 'url' => url('/')],
    ['name' => 'Documentaries', 'url' => url('/documentaries')],
];
if (!empty($episode['category_slug'])) {
    $breadcrumbs[] = ['name' => $episode['category_name'], 'url' => url('/category/' . $episode['category_slug'])];
}
$breadcrumbs[] = ['name' => $episode['title'], 'url' => $shareUrl];

$durationIso = 'PT' . max(1, (int) $episode['duration_seconds']) . 'S';
$videoObject = [
    '@context' => 'https://schema.org',
    '@type' => 'VideoObject',
    'name' => $episode['title'],
    'description' => (string) ($episode['summary'] ?: $episode['short_description']),
    'thumbnailUrl' => [image_url($episode['thumbnail'])],
    'uploadDate' => $episode['publish_date'] . 'T09:00:00+03:00',
    'duration' => $durationIso,
    'inLanguage' => 'en',
    'isFamilyFriendly' => true,
    'publisher' => ['@id' => url('/#organization')],
    'partOfSeries' => [
        '@type' => 'CreativeWorkSeries',
        'name' => 'The Big Picture Documentaries',
        'url' => url('/documentaries'),
    ],
];
if ($embedUrl !== '') {
    $videoObject['embedUrl'] = $embedUrl;
}
if ($videoContentUrl !== '') {
    $videoObject['contentUrl'] = $videoContentUrl;
}
if (!empty($episode['category_name'])) {
    $videoObject['genre'] = $episode['category_name'];
}

$schemas = [breadcrumb_schema($breadcrumbs), $videoObject];

$page = [
    'title' => $pageTitle,
    'description' => $pageDescription,
    'canonical' => '/documentary/' . $episode['slug'],
    'og_type' => 'video.other',
    'og_image' => $episode['thumbnail'],
    'og_image_alt' => $episode['title'] . ' — documentary key art',
    'body_class' => 'page-documentary',
    'schemas' => $schemas,
    'article' => [
        'published_time' => $episode['publish_date'] . 'T09:00:00+03:00',
        'modified_time' => date('c', strtotime((string) $episode['updated_at'])),
        'section' => $episode['category_name'] ?? 'Documentaries',
        'tags' => array_values(array_filter([$episode['category_name'] ?? '', 'Documentary', 'Explainer'])),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<article class="documentary">
    <header class="page-hero page-hero-compact page-hero-map">
        <div class="container">
            <?php render_breadcrumbs($breadcrumbs); ?>
            <div class="doc-kicker">
                <?php if (!empty($episode['category_name'])): ?>
                <a class="chip chip-category" style="--chip-accent: <?= e($episode['accent_color'] ?? '#EEB945') ?>" href="<?= e(url('/category/' . $episode['category_slug'])) ?>"><?= e($episode['category_name']) ?></a>
                <?php endif; ?>
                <span class="doc-kicker-meta">Episode <?= (int) $episode['episode_number'] ?> · <?= e(duration_label((int) $episode['duration_seconds'])) ?> · <time datetime="<?= e($episode['publish_date']) ?>"><?= e(format_date($episode['publish_date'])) ?></time></span>
            </div>
            <h1 class="page-title doc-title"><?= e($episode['title']) ?></h1>
            <p class="page-lede"><?= e($episode['short_description']) ?></p>
        </div>
    </header>

    <section class="section section-tight-top" aria-label="Video player">
        <div class="container">
            <div class="video-frame" data-video-frame>
                <?php if ($embedUrl !== ''): ?>
                <iframe src="<?= e($embedUrl) ?>" title="<?= e($episode['title']) ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <?php elseif ($directVideo !== ''): ?>
                <video controls preload="metadata" poster="<?= e(image_url($episode['thumbnail'])) ?>" playsinline>
                    <source src="<?= e($directVideo) ?>" type="<?= e($videoMime !== '' ? $videoMime : 'video/mp4') ?>">
                    Your browser does not support embedded video. <a href="<?= e($directVideo) ?>">Download or open the film</a>.
                </video>
                <?php else: ?>
                <div class="video-placeholder">
                    <img src="<?= e(image_url($episode['thumbnail'])) ?>" alt="<?= e($episode['title']) ?> — video poster placeholder" width="1280" height="720" loading="eager" decoding="async">
                    <div class="video-placeholder-overlay">
                        <span class="play-button play-button-large" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg>
                        </span>
                        <p class="video-placeholder-label">Video embed placeholder</p>
                        <p class="video-placeholder-text">This launch build ships without a hosted film file. Upload a video file or paste the official YouTube, Vimeo or MP4 URL in <strong>Admin → Episodes</strong> to activate the player.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="video-caption">
                <p><strong><?= e($episode['title']) ?></strong> — Episode <?= (int) $episode['episode_number'] ?> of The Big Picture.</p>
                <p><?= e(duration_label((int) $episode['duration_seconds'])) ?> · Published <?= e(format_date($episode['publish_date'], 'F j, Y')) ?></p>
            </div>
        </div>
    </section>

    <div class="section section-tight-top">
        <div class="container doc-layout">
            <div class="doc-main">
                <section id="about" class="doc-block" aria-labelledby="about-title">
                    <p class="eyebrow eyebrow-gold">About this film</p>
                    <h2 id="about-title" class="doc-heading">The story behind the story</h2>
                    <p class="doc-summary"><?= e($episode['summary']) ?></p>
                    <?php if (!empty($episode['body'])): ?>
                    <div class="prose">
                        <?php render_content((string) $episode['body']); ?>
                    </div>
                    <?php endif; ?>
                </section>

                <?php if ($chapters): ?>
                <section id="chapters" class="doc-block" aria-labelledby="chapters-title">
                    <p class="eyebrow eyebrow-gold">Jump to a moment</p>
                    <h2 id="chapters-title" class="doc-heading">Chapters</h2>
                    <ol class="chapter-list">
                        <?php foreach ($chapters as $i => $chapter): ?>
                        <li id="chapter-<?= $i + 1 ?>">
                            <span class="chapter-time"><?= e(format_duration((int) $chapter['start_seconds'])) ?></span>
                            <div class="chapter-text">
                                <h3><?= e($chapter['title']) ?></h3>
                                <?php if (!empty($chapter['summary'])): ?><p><?= e($chapter['summary']) ?></p><?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
                <?php endif; ?>

                <?php if (!empty($episode['ai_disclosure'])): ?>
                <section id="ai-disclosure" class="doc-block disclosure-block" aria-labelledby="ai-title">
                    <p class="eyebrow eyebrow-gold">Transparency</p>
                    <h2 id="ai-title" class="doc-heading">AI-content disclosure</h2>
                    <p><?= e($episode['ai_disclosure']) ?></p>
                    <a class="text-link" href="<?= e(url('/ai-policy')) ?>">Read our full AI Content Policy <span aria-hidden="true">→</span></a>
                </section>
                <?php endif; ?>

                <section id="sources" class="doc-block" aria-labelledby="sources-title">
                    <p class="eyebrow eyebrow-gold">Evidence</p>
                    <h2 id="sources-title" class="doc-heading">Sources &amp; further reading</h2>
                    <?php if ($sources): ?>
                    <ul class="source-list">
                        <?php foreach ($sources as $i => $source): ?>
                        <li>
                            <span class="source-index"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                            <div>
                                <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($source['title']) ?> <span aria-hidden="true">↗</span></a>
                                <?php if (!empty($source['publisher'])): ?><span class="source-publisher"><?= e($source['publisher']) ?></span><?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p>This film’s research file is being prepared for publication. Primary documents and expert interviews are listed here once verified by the editorial desk.</p>
                    <?php endif; ?>
                    <p class="sources-note">External links open in a new tab. Source inclusion does not imply endorsement of every view expressed by the publisher.</p>
                </section>

                <?php if (!empty($episode['credits'])): ?>
                <section id="credits" class="doc-block" aria-labelledby="credits-title">
                    <p class="eyebrow eyebrow-gold">The team</p>
                    <h2 id="credits-title" class="doc-heading">Credits</h2>
                    <p class="credits-text"><?= nl2br(e($episode['credits'])) ?></p>
                </section>
                <?php endif; ?>
            </div>

            <aside class="doc-aside" aria-label="Episode extras">
                <div class="aside-card aside-card-sticky">
                    <p class="aside-title">Share this film</p>
                    <div class="share-buttons">
                        <a class="share-btn share-x" href="https://x.com/intent/post?text=<?= rawurlencode($shareTitle) ?>&amp;url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><?= social_icon('x') ?><span>X</span></a>
                        <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><?= social_icon('facebook') ?><span>Facebook</span></a>
                        <a class="share-btn" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5A2.5 2.5 0 1 0 5 8.5a2.5 2.5 0 0 0 0-5ZM3 9.5h4V21H3Zm7 0h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21h-4Z"/></svg><span>LinkedIn</span></a>
                        <a class="share-btn" href="https://wa.me/?text=<?= rawurlencode($shareTitle . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 11.6a8.4 8.4 0 0 1-12.4 7.4L3.5 20.5l1.5-4.4a8.4 8.4 0 1 1 15.5-4.5Z"/><path d="M8.8 8.4c.3 3 2.2 5.2 5.2 6l1.3-1.4 2 .9c-.3 1.5-1.3 2.2-2.8 2.1-3.8-.3-7-3.5-7.3-7.3-.1-1.4.6-2.4 2.1-2.7l.9 1.9Z"/></svg><span>WhatsApp</span></a>
                        <a class="share-btn" href="mailto:?subject=<?= rawurlencode($shareTitle) ?>&amp;body=<?= rawurlencode('I thought you would find this documentary useful: ' . $shareUrl) ?>" aria-label="Share by email"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg><span>Email</span></a>
                        <button type="button" class="share-btn" data-copy-url="<?= e($shareUrl) ?>" aria-label="Copy link to this film"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1 0l2-2A5 5 0 0 0 12 4l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1 0l-2 2A5 5 0 0 0 12 20l1.1-1.1"/></svg><span>Copy link</span></button>
                    </div>
                    <hr class="aside-rule">
                    <p class="aside-title">In this film</p>
                    <ul class="aside-nav">
                        <li><a href="#about">About this film</a></li>
                        <?php if ($chapters): ?><li><a href="#chapters">Chapters (<?= count($chapters) ?>)</a></li><?php endif; ?>
                        <?php if (!empty($episode['ai_disclosure'])): ?><li><a href="#ai-disclosure">AI-content disclosure</a></li><?php endif; ?>
                        <li><a href="#sources">Sources (<?= count($sources) ?>)</a></li>
                        <?php if (!empty($episode['credits'])): ?><li><a href="#credits">Credits</a></li><?php endif; ?>
                    </ul>
                    <hr class="aside-rule">
                    <p class="eyebrow eyebrow-gold">The Sunday Atlas</p>
                    <p class="aside-small">One original map and one clear explainer in your inbox every Sunday.</p>
                    <a class="btn btn-small btn-primary btn-block" href="<?= e(url('/support#newsletter')) ?>">Join the newsletter</a>
                </div>
            </aside>
        </div>
    </div>

    <?php if ($related): ?>
    <section class="section section-alt" aria-labelledby="related-title">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow eyebrow-gold">Keep exploring</p>
                    <h2 id="related-title" class="section-title">Related films</h2>
                </div>
                <a class="text-link" href="<?= e(url('/documentaries')) ?>">All documentaries <span aria-hidden="true">→</span></a>
            </div>
            <div class="grid grid-3">
                <?php foreach ($related as $ep): ?>
                    <?php render_episode_card($ep); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</article>

<section class="newsletter-band" aria-labelledby="doc-newsletter-title">
    <div class="newsletter-map" aria-hidden="true"></div>
    <div class="container newsletter-inner">
        <div class="newsletter-copy">
            <p class="eyebrow eyebrow-gold">Stay curious</p>
            <h2 id="doc-newsletter-title" class="section-title">The next film starts with a question.</h2>
            <p>Get the story behind our next documentary, plus one original map, every Sunday.</p>
        </div>
        <div class="newsletter-action">
            <?php render_newsletter_form('documentary', 'doc'); ?>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
