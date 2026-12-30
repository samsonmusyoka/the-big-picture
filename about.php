<?php
/**
 * About page — mission, name, standards, policies.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$faqs = [
    'Is The Big Picture politically biased?' => 'We are independent and non-partisan. We do not endorse parties or candidates. Our explainers present evidence from multiple sides, distinguish fact from opinion, and disclose uncertainty. If you believe a piece is unbalanced, send the details to corrections@thebigpicture.example and we will review it.',
    'Who funds The Big Picture?' => 'The studio is funded by advertising-free editorial work, merchandise, audience memberships and clearly labelled sponsorships. Sponsors have no role in choosing topics, writing scripts, drawing maps or approving final cuts.',
    'Can I use your maps or videos in my classroom?' => 'Yes, for non-commercial teaching and private study with attribution. Republishing, broadcasting, monetising or using our footage or maps inside another product requires written permission. Email hello@thebigpicture.example with the specific asset and how you plan to use it.',
    'How do you use artificial intelligence?' => 'AI tools assist with transcription, subtitle timing, translation drafts and internal workflow. We do not use synthetic presenters, cloned voices or generated footage of real events. Any use of AI in a published piece is disclosed on the episode or article page.',
];

$page = [
    'title' => 'About The Big Picture | Mission, Editorial Standards & Ethics',
    'description' => 'Why we are called The Big Picture, what The Big Picture Explained means, and how we research, fact-check, use AI, correct errors and license our work.',
    'canonical' => '/about',
    'body_class' => 'page-about',
    'schemas' => [
        faq_schema($faqs),
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'About', 'url' => url('/about')],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'About']]); ?>
        <p class="eyebrow eyebrow-gold">About the studio</p>
        <h1 class="page-title">We make the world easier to read.</h1>
        <p class="page-lede">The Big Picture is an independent documentary and educational studio. We explain geography, history, science, politics, culture and global events through cinematic storytelling, original maps, data visualisation and clear narratives.</p>
    </div>
</section>

<section class="section">
    <div class="container about-layout">
        <aside class="about-aside" aria-label="On this page">
            <p class="aside-title">On this page</p>
            <ul class="aside-nav">
                <li><a href="#mission">Our mission</a></li>
                <li><a href="#name">Why “The Big Picture”</a></li>
                <li><a href="#explained">What “Explained” means</a></li>
                <li><a href="#values">Editorial values</a></li>
                <li><a href="#process">Research &amp; fact-checking</a></li>
                <li><a href="#ai">AI-use disclosure</a></li>
                <li><a href="#corrections">Corrections</a></li>
                <li><a href="#licensing">Content licensing</a></li>
                <li><a href="#faq">Common questions</a></li>
            </ul>
            <div class="aside-card">
                <p class="eyebrow eyebrow-gold">Spot something wrong?</p>
                <p>We publish every verified correction. Tell us what needs fixing.</p>
                <a class="btn btn-small btn-outline" href="<?= e(url('/contact#corrections')) ?>">Submit a correction</a>
            </div>
        </aside>

        <div class="prose about-content">
            <section id="mission" aria-labelledby="mission-title">
                <p class="eyebrow eyebrow-gold">01 — Mission</p>
                <h2 id="mission-title">Help curious people understand how the world fits together.</h2>
                <p>News tells you what happened. It rarely has time to explain why it happened <em>there</em>, who drew the line on the map, which river or pipeline or treaty connects one headline to the next. That gap is where The Big Picture works.</p>
                <p>We take a place, an event or an idea and ask the questions a thoughtful friend would ask: Where is it? How did it get that way? Who benefits? What is uncertain? Then we answer them with film, cartography and carefully sourced writing — without shouting, dumbing down or pretending the answers are simpler than they are.</p>
                <div class="pull-quote">
                    <p>“See the connections behind the headlines.”</p>
                    <cite>The Big Picture</cite>
                </div>
                <p>Our audience includes students, teachers, travellers, policymakers, diaspora communities and people who simply like a good map. We make one product for all of them: work that is accurate enough for a classroom and cinematic enough to hold your attention on a Friday night.</p>
            </section>

            <section id="name" aria-labelledby="name-title">
                <p class="eyebrow eyebrow-gold">02 — The name</p>
                <h2 id="name-title">Why are we called The Big Picture?</h2>
                <p>Because almost every story we cover is misread in isolation. A border looks like a line until you know the railway it followed. A drought looks like weather until you see the reservoir, the export crop and the debt behind it. A war looks sudden until you trace the decade of stalled negotiations that came before.</p>
                <p>“The big picture” is a phrase people use when they step back. We took it as a daily instruction: zoom out far enough to see the system, then zoom back in far enough to see the people inside it. It also describes what we make — wide, visual, connected explanations, not fragments.</p>
            </section>

            <section id="explained" aria-labelledby="explained-title">
                <p class="eyebrow eyebrow-gold">03 — The subtitle</p>
                <h2 id="explained-title">What does “The Big Picture Explained” mean?</h2>
                <p><strong>The Big Picture</strong> is the brand, the films and the point of view. <strong>The Big Picture Explained</strong> is our promise of clarity. It is the label we use for the written explainer library, the map-led series and the teaching resources that accompany our documentaries.</p>
                <p>You will see both names together — in our logo lock-up, our social banners, our video end cards and our newsletter. “Explained” is never a separate channel or a different set of standards. It simply names the part of our work that slows down and shows its reasoning step by step.</p>
            </section>

            <section id="values" aria-labelledby="values-title">
                <p class="eyebrow eyebrow-gold">04 — Editorial values</p>
                <h2 id="values-title">Six rules we do not bend</h2>
                <div class="values-grid">
                    <article class="value-card"><h3>Accuracy over speed</h3><p>We would rather publish a day later than explain a claim we cannot stand behind. Fast is not a value if the map is wrong.</p></article>
                    <article class="value-card"><h3>Clarity without condescension</h3><p>We define jargon, show the evidence and trust readers to follow a complex idea when it is explained well.</p></article>
                    <article class="value-card"><h3>Context over sensation</h3><p>No doom-scrolling titles, no decontextualised clips, no invented conflict. If a situation is uncertain, we say it is uncertain.</p></article>
                    <article class="value-card"><h3>Independence</h3><p>We accept no payment for coverage. Sponsors and donors have no vote on topics, scripts, maps or conclusions.</p></article>
                    <article class="value-card"><h3>Visible sourcing</h3><p>Every documentary and explainer lists the reports, datasets and experts behind it, with links wherever licensing allows.</p></article>
                    <article class="value-card"><h3>Accountability</h3><p>We publish our mistakes, correct them openly and keep a dated record. Trust is earned in public, one correction at a time.</p></article>
                </div>
            </section>

            <section id="process" aria-labelledby="process-title">
                <p class="eyebrow eyebrow-gold">05 — How we work</p>
                <h2 id="process-title">Research and fact-checking process</h2>
                <p>Every film and article moves through the same seven-stage editorial pipeline. A story is not published until every stage is signed off by a named editor.</p>
                <ol class="process-list">
                    <li><strong>Pitch and scope.</strong> We define the central question, the geographic and historical boundaries, and what we will not claim.</li>
                    <li><strong>Desk research.</strong> Researchers gather primary documents, peer-reviewed literature, official statistics and at least two independent lines of evidence for contested claims.</li>
                    <li><strong>Expert review.</strong> Subject specialists review the outline, maps and draft script. Where an expert declines or disagrees, we note it and seek a second opinion.</li>
                    <li><strong>Script and copy edit.</strong> A separate editor checks every factual assertion against the research file and flags anything that needs a qualifier.</li>
                    <li><strong>Data and map verification.</strong> Our cartography desk confirms boundaries, projections, dates, units and source attribution for every visual.</li>
                    <li><strong>Independent fact-check.</strong> A fact-checker who did not work on the piece verifies names, dates, numbers, quotations and translations. Any claim that cannot be verified is cut or explicitly labelled as disputed.</li>
                    <li><strong>Final legal and editorial sign-off.</strong> The executive producer approves the final cut and published sources. Forums, comment sections and social copy are checked for consistency with the film.</li>
                </ol>
                <p>Sources are listed on each episode and article page. When we use anonymous sources — rare, and only for safety — the reason is explained on the page and the source is verified by at least two editors.</p>
            </section>

            <section id="ai" aria-labelledby="ai-title">
                <p class="eyebrow eyebrow-gold">06 — Technology</p>
                <h2 id="ai-title">AI-use disclosure policy</h2>
                <p>We use artificial intelligence where it makes our team faster and more accurate, and we tell you where that happens. Our full <a href="<?= e(url('/ai-policy')) ?>">AI Content Policy</a> is published separately; the short version is this:</p>
                <ul class="check-list">
                    <li><strong>We do use AI for:</strong> audio transcription, subtitle timing drafts, translation drafts for research, accessibility checks, metadata suggestions and internal workflow automation.</li>
                    <li><strong>We do not use AI for:</strong> synthetic presenters, cloned voices, generated footage or photographs of real people and events, fabricated quotations, or final factual decisions.</li>
                    <li><strong>Human review is mandatory.</strong> A named editor checks every AI-assisted output before publication and remains fully responsible for it.</li>
                    <li><strong>Disclosure sits on the page.</strong> When AI meaningfully assisted a published film or article, the disclosure appears on that page in plain language.</li>
                </ul>
            </section>

            <section id="corrections" aria-labelledby="corrections-title">
                <p class="eyebrow eyebrow-gold">07 — Accountability</p>
                <h2 id="corrections-title">Corrections policy</h2>
                <p>We correct errors of fact promptly and visibly. Typos and formatting fixes are updated quietly; anything that changes the meaning of a sentence, number, date, name or conclusion receives a dated correction note at the end of the piece and, for video, a pinned note and an updated description.</p>
                <ul class="check-list">
                    <li>Email <a href="mailto:<?= e((string) setting('corrections_email', 'corrections@thebigpicture.example')) ?>"><?= e((string) setting('corrections_email', 'corrections@thebigpicture.example')) ?></a> or use the <a href="<?= e(url('/contact#corrections')) ?>">corrections form</a>.</li>
                    <li>Include the page or video, the exact claim, what you believe is wrong and a source if you have one.</li>
                    <li>We aim to acknowledge reports within two working days and publish a decision within ten working days.</li>
                    <li>We never remove a correction simply because it is embarrassing. Read the full <a href="<?= e(url('/corrections-policy')) ?>">Corrections Policy</a>.</li>
                </ul>
            </section>

            <section id="licensing" aria-labelledby="licensing-title">
                <p class="eyebrow eyebrow-gold">08 — Using our work</p>
                <h2 id="licensing-title">Content licensing policy</h2>
                <p>All films, articles, maps, illustrations, photographs and graphics on this site are © The Big Picture unless stated otherwise. Our work is original and costs money to make, so we ask that it is not republished without permission.</p>
                <h3>What you may do without asking</h3>
                <ul class="check-list">
                    <li>Share links to our pages and videos on social media, in newsletters or in reading lists.</li>
                    <li>Quote up to 150 words of an article, or a single still frame, with clear attribution to “The Big Picture” and a link to the original.</li>
                    <li>Embed videos using the official YouTube or Vimeo embed player, without removing branding or overlays.</li>
                    <li>Use our materials in non-commercial classroom teaching, with attribution and no copies uploaded to open file-sharing sites.</li>
                </ul>
                <h3>What requires written permission</h3>
                <ul class="check-list">
                    <li>Republishing an article in full, or translating or adapting it.</li>
                    <li>Re-uploading video or audio to another platform, or using it in a monetised product, course or broadcast.</li>
                    <li>Commercial use of our maps, graphics or photography, including inside presentations, textbooks or software.</li>
                    <li>Using “The Big Picture”, “The Big Picture Explained”, our logo or our key art in a way that suggests endorsement.</li>
                </ul>
                <p>For licensing and syndication, email <a href="mailto:<?= e((string) setting('business_email', 'partnerships@thebigpicture.example')) ?>"><?= e((string) setting('business_email', 'partnerships@thebigpicture.example')) ?></a>. We usually reply within three working days.</p>
            </section>

            <section id="faq" aria-labelledby="faq-title">
                <p class="eyebrow eyebrow-gold">09 — Questions</p>
                <h2 id="faq-title">Common questions</h2>
                <?php render_faqs($faqs); ?>
            </section>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-band-inner">
        <div>
            <p class="eyebrow eyebrow-gold">Independent by design</p>
            <h2 class="section-title">Good explanations take time. You make them possible.</h2>
            <p>Support the research behind the next film, or start with the free Sunday Atlas newsletter.</p>
        </div>
        <div class="cta-band-actions">
            <a class="btn btn-primary btn-large" href="<?= e(url('/support')) ?>">Support The Big Picture</a>
            <a class="btn btn-ghost btn-large" href="<?= e(url('/support#newsletter')) ?>">Get the newsletter</a>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
