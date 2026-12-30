<?php
/**
 * Support page — memberships, donations (demo), sharing and feedback.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$supportUrl = url('/support');
$shareText = 'I support The Big Picture — cinematic documentaries and clear explainers that show the connections behind the headlines.';
$patreonUrl = (string) setting('patreon_url', 'https://www.patreon.com/TheBigPictureExplained');
$bmcUrl = (string) setting('buymeacoffee_url', 'https://www.buymeacoffee.com/TheBigPictureExplained');

$faqs = [
    'Is my donation tax-deductible?' => 'No. The Big Picture is an independent documentary studio, not a registered charity, so donations are not tax-deductible. You will receive a plain receipt by email for your records.',
    'What does a monthly membership include?' => 'Members get our Sunday Atlas newsletter, early access to new films, full source dossiers for each documentary, monthly behind-the-scenes map notes and the ability to vote on future explainer topics. There are no paywalled facts: every film and article stays free to read or watch.',
    'Can I cancel a monthly membership?' => 'Yes, at any time. Memberships are handled through Patreon, where you can cancel or change your tier in a couple of clicks. Cancellation stops the next payment and you keep access until the end of the period you have paid for.',
    'How else can I help if I cannot donate?' => 'Share a film with someone who would enjoy it, follow us on your favourite platform, suggest a topic we should explain, or tell us when we get something wrong. All four are genuinely useful.',
    'What happens to donations during the demo launch?' => 'During the demo launch, the donation form records a clearly labelled demo pledge and does not connect to a payment provider. No money is taken and no card details are collected. Live payment links will replace it before public fundraising begins.',
];

$page = [
    'title' => 'Support The Big Picture | Memberships, Donations & Sharing',
    'description' => 'Fund independent documentaries, original maps and free explainers. Explore monthly memberships, one-time support, Patreon, Buy Me a Coffee and ways to share The Big Picture.',
    'canonical' => '/support',
    'body_class' => 'page-support',
    'schemas' => [
        faq_schema($faqs),
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Support', 'url' => $supportUrl],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Support']]); ?>
        <p class="eyebrow eyebrow-gold">Support the studio</p>
        <h1 class="page-title">Independent explanations, funded by people who value them.</h1>
        <p class="page-lede">We do not chase clicks or sell our editorial choices. The Big Picture is funded by readers and viewers who want careful, cinematic storytelling to keep existing — and to stay free for anyone who needs it.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Where your support goes</p>
                <h2 class="section-title">What it actually pays for</h2>
                <p class="section-lede">Not overheads dressed up as impact. These are the real, unglamorous costs behind every film and explainer.</p>
            </div>
        </div>
        <div class="impact-grid">
            <article class="impact-card" data-reveal><span class="impact-figure">01</span><h3>Research &amp; field work</h3><p>Local reporters, translators, fixers and archive fees. Good context costs money, and cutting corners costs accuracy.</p></article>
            <article class="impact-card" data-reveal><span class="impact-figure">02</span><h3>Original cartography</h3><p>Every map is drawn from source data by a human designer, then independently checked before it reaches a frame.</p></article>
            <article class="impact-card" data-reveal><span class="impact-figure">03</span><h3>Independent fact-checking</h3><p>A checker who did not write the piece verifies every date, figure, name and translation before publication.</p></article>
            <article class="impact-card" data-reveal><span class="impact-figure">04</span><h3>Free access for all</h3><p>No paywall on any film or explainer. Teachers and students can use our classroom materials at no cost.</p></article>
        </div>
    </div>
</section>

<section class="section section-alt" id="memberships" aria-labelledby="memberships-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Monthly memberships</p>
                <h2 id="memberships-title" class="section-title">Become a regular.</h2>
                <p class="section-lede">Predictable support lets us plan films months ahead instead of chasing the next viral clip. Pick a tier below, then confirm it in the demo form.</p>
            </div>
        </div>
        <div class="tier-grid">
            <article class="tier-card" data-reveal>
                <p class="tier-name">Cartographer</p>
                <p class="tier-price">$5<span>/month</span></p>
                <p class="tier-desc">For the map-curious. A small, steady contribution that adds up.</p>
                <ul class="check-list">
                    <li>The Sunday Atlas newsletter</li>
                    <li>Early access to new films</li>
                    <li>Name in the credits of one annual film (optional)</li>
                </ul>
                <button type="button" class="btn btn-outline btn-block" data-support-preset data-amount="5" data-frequency="monthly">Choose Cartographer</button>
            </article>
            <article class="tier-card tier-card-featured" data-reveal>
                <span class="tier-badge">Most popular</span>
                <p class="tier-name">Correspondent</p>
                <p class="tier-price">$12<span>/month</span></p>
                <p class="tier-desc">For viewers who want to see how the story is built.</p>
                <ul class="check-list">
                    <li>Everything in Cartographer</li>
                    <li>Full source dossiers for every documentary</li>
                    <li>Monthly behind-the-scenes map notes</li>
                    <li>Vote on future explainer topics</li>
                </ul>
                <button type="button" class="btn btn-primary btn-block" data-support-preset data-amount="12" data-frequency="monthly">Choose Correspondent</button>
            </article>
            <article class="tier-card" data-reveal>
                <p class="tier-name">Producer’s Circle</p>
                <p class="tier-price">$25<span>/month</span></p>
                <p class="tier-desc">For those who can help underwrite a film’s research phase.</p>
                <ul class="check-list">
                    <li>Everything in Correspondent</li>
                    <li>Quarterly live Q&amp;A with the editorial team</li>
                    <li>Early preview of one unfinished map sequence per quarter</li>
                    <li>Annual impact report by email</li>
                </ul>
                <button type="button" class="btn btn-outline btn-block" data-support-preset data-amount="25" data-frequency="monthly">Choose Producer’s Circle</button>
            </article>
        </div>
        <p class="demo-note">Membership perks are processed through Patreon once live payments are connected. During this demo launch, choosing a tier only pre-fills the demo pledge form below — no payment is taken.</p>
    </div>
</section>

<section class="section" id="donate" aria-labelledby="donate-title">
    <div class="container support-grid">
        <div class="support-copy">
            <p class="eyebrow eyebrow-gold">One-time or monthly</p>
            <h2 id="donate-title" class="section-title">Make a contribution.</h2>
            <p>Every amount is useful. A $10 gift covers a month of archive access for a researcher; $50 funds a custom map revision; $100 helps pay a local fixer for a day of field interviews.</p>
            <div class="support-alt">
                <h3>Prefer a platform?</h3>
                <p>Monthly memberships and one-off tips can also be handled on Patreon or Buy Me a Coffee. These external profile links are placeholders until the accounts are verified.</p>
                <div class="support-alt-links">
                    <a class="btn btn-outline" href="<?= e($patreonUrl) ?>" target="_blank" rel="noopener noreferrer"><?= social_icon('patreon') ?> Patreon <span aria-hidden="true">↗</span></a>
                    <a class="btn btn-outline" href="<?= e($bmcUrl) ?>" target="_blank" rel="noopener noreferrer">Buy Me a Coffee <span aria-hidden="true">↗</span></a>
                </div>
            </div>
            <div class="support-security">
                <h3>How we handle your data</h3>
                <ul class="check-list">
                    <li>This demo form never asks for card or bank details.</li>
                    <li>When live payments launch, checkout will be hosted by a PCI-compliant provider; card data will never touch our servers.</li>
                    <li>Your email is used only for your receipt and, if you opt in, the newsletter.</li>
                </ul>
            </div>
        </div>

        <div class="donation-card" data-reveal>
            <div class="demo-ribbon">Demo form — no real payment</div>
            <h3 class="donation-title">Support The Big Picture</h3>
            <p class="donation-sub">Records a demo pledge in our local database. No money changes hands.</p>
            <form action="<?= e(url('/support-donation.php')) ?>" method="post" class="form" data-support-form>
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label for="don-website">Leave this field empty</label>
                    <input type="text" id="don-website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <fieldset class="form-fieldset">
                    <legend>Choose an amount (USD)</legend>
                    <div class="amount-grid">
                        <label class="amount-option"><input type="radio" name="amount_choice" value="10"><span>$10</span></label>
                        <label class="amount-option"><input type="radio" name="amount_choice" value="25" checked><span>$25</span></label>
                        <label class="amount-option"><input type="radio" name="amount_choice" value="50"><span>$50</span></label>
                        <label class="amount-option"><input type="radio" name="amount_choice" value="100"><span>$100</span></label>
                        <label class="amount-option"><input type="radio" name="amount_choice" value="custom"><span>Custom</span></label>
                    </div>
                    <div class="form-row">
                        <label for="don-custom">Custom amount (USD, 1–5,000)</label>
                        <input type="number" id="don-custom" name="custom_amount" min="1" max="5000" step="1" placeholder="e.g. 35" inputmode="decimal" data-support-custom>
                    </div>
                </fieldset>

                <fieldset class="form-fieldset">
                    <legend>Frequency</legend>
                    <div class="radio-row">
                        <label class="radio-option"><input type="radio" name="frequency" value="one_time" checked><span>One-time</span></label>
                        <label class="radio-option"><input type="radio" name="frequency" value="monthly"><span>Monthly</span></label>
                    </div>
                </fieldset>

                <div class="form-row">
                    <label for="don-name">Name <span class="label-optional">(optional, or “Anonymous”)</span></label>
                    <input type="text" id="don-name" name="name" maxlength="100" autocomplete="name" placeholder="Your name">
                </div>
                <div class="form-row">
                    <label for="don-email">Email <span class="label-optional">(optional, for a demo receipt)</span></label>
                    <input type="email" id="don-email" name="email" maxlength="190" autocomplete="email" placeholder="you@example.com">
                </div>
                <div class="form-row">
                    <label for="don-message">Message <span class="label-optional">(optional)</span></label>
                    <textarea id="don-message" name="message" rows="3" maxlength="400" placeholder="What would you like to see us explain next?"></textarea>
                </div>

                <div class="demo-payment-box">
                    <p><strong>Payment gateway placeholder.</strong> Connect Stripe, PayPal or your donation platform here before going live. No card fields are shown or stored in this demo.</p>
                </div>

                <button type="submit" class="btn btn-primary btn-large btn-block">Record demo pledge <span aria-hidden="true">→</span></button>
                <p class="form-fineprint">By submitting you confirm this is a demo pledge and no payment is due. Read our <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a>.</p>
            </form>
        </div>
    </div>
</section>

<section class="section section-alt" id="share" aria-labelledby="share-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Free ways to help</p>
                <h2 id="share-title" class="section-title">Share the channel. It matters more than an algorithm.</h2>
                <p class="section-lede">Word of mouth is how independent studios survive. Send one film to one curious person today.</p>
            </div>
        </div>
        <div class="share-toolkit">
            <a class="share-tile share-tile-x" href="https://x.com/intent/post?text=<?= rawurlencode($shareText) ?>&amp;url=<?= rawurlencode($supportUrl) ?>" target="_blank" rel="noopener noreferrer">
                <span class="share-tile-icon"><?= social_icon('x') ?></span><span><strong>Post on X</strong><small>Tell your followers why you support us</small></span>
            </a>
            <a class="share-tile" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($supportUrl) ?>" target="_blank" rel="noopener noreferrer">
                <span class="share-tile-icon"><?= social_icon('facebook') ?></span><span><strong>Share on Facebook</strong><small>Start a conversation on your timeline</small></span>
            </a>
            <a class="share-tile" href="https://wa.me/?text=<?= rawurlencode($shareText . ' ' . $supportUrl) ?>" target="_blank" rel="noopener noreferrer">
                <span class="share-tile-icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 11.6a8.4 8.4 0 0 1-12.4 7.4L3.5 20.5l1.5-4.4a8.4 8.4 0 1 1 15.5-4.5Z"/><path d="M8.8 8.4c.3 3 2.2 5.2 5.2 6l1.3-1.4 2 .9c-.3 1.5-1.3 2.2-2.8 2.1-3.8-.3-7-3.5-7.3-7.3-.1-1.4.6-2.4 2.1-2.7l.9 1.9Z"/></svg></span><span><strong>Send on WhatsApp</strong><small>Share with a group or a friend</small></span>
            </a>
            <a class="share-tile" href="mailto:?subject=<?= rawurlencode('The Big Picture — worth a look') ?>&amp;body=<?= rawurlencode($shareText . "\n\n" . $supportUrl) ?>">
                <span class="share-tile-icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3.5 7 8.5 6 8.5-6"/></svg></span><span><strong>Send an email</strong><small>Recommend a film to a colleague</small></span>
            </a>
            <button type="button" class="share-tile" data-copy-url="<?= e($supportUrl) ?>">
                <span class="share-tile-icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1 0l2-2A5 5 0 0 0 12 4l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1 0l-2 2A5 5 0 0 0 12 20l1.1-1.1"/></svg></span><span><strong>Copy the link</strong><small>Paste it in a group chat or forum</small></span>
            </button>
            <a class="share-tile" href="<?= e(url('/community')) ?>">
                <span class="share-tile-icon"><?= social_icon('youtube') ?></span><span><strong>Follow &amp; share a film</strong><small>Find every channel on our community hub</small></span>
            </a>
        </div>
    </div>
</section>

<section class="section" id="feedback" aria-labelledby="feedback-title">
    <div class="container">
        <div class="feedback-panel">
            <div>
                <p class="eyebrow eyebrow-gold">Your turn</p>
                <h2 id="feedback-title" class="section-title">Tell us what to explain next.</h2>
                <p>What have you always wondered about a place, a border, a river or an institution? What did we miss? We read every suggestion, even when we cannot reply to each one.</p>
            </div>
            <div class="feedback-actions">
                <a class="btn btn-primary btn-large" href="<?= e(url('/contact?topic=general')) ?>">Send feedback or a topic idea</a>
                <a class="btn btn-outline btn-large" href="<?= e(url('/contact?topic=corrections')) ?>">Report a correction</a>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt" id="support-faq" aria-labelledby="support-faq-title">
    <div class="container narrow">
        <div class="section-head section-head-center">
            <div>
                <p class="eyebrow eyebrow-gold">Good questions</p>
                <h2 id="support-faq-title" class="section-title">Support, explained.</h2>
            </div>
        </div>
        <?php render_faqs($faqs); ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
