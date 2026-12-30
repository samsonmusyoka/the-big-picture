<?php
/**
 * Contact page — routes general, business, corrections, sponsorship and press enquiries.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$topics = [
    'general' => ['label' => 'General enquiry or feedback', 'email_setting' => 'contact_email', 'desc' => 'Questions, topic suggestions, feedback on a film or article.'],
    'business' => ['label' => 'Business & partnerships', 'email_setting' => 'business_email', 'desc' => 'Licensing, syndication, education partnerships and media production.'],
    'corrections' => ['label' => 'Corrections', 'email_setting' => 'corrections_email', 'desc' => 'Report a factual error in a film, map or article.'],
    'sponsorship' => ['label' => 'Sponsorship', 'email_setting' => 'business_email', 'desc' => 'Discuss a clearly labelled sponsorship of a series or map.'],
    'press' => ['label' => 'Press & interviews', 'email_setting' => 'press_email', 'desc' => 'Interview requests, expert comment, review copies and press assets.'],
];

$errors = [];
$form = [
    'name' => '',
    'email' => '',
    'topic' => get_string('topic', 30),
    'subject' => '',
    'message' => '',
];
if (!array_key_exists($form['topic'], $topics)) {
    $form['topic'] = 'general';
}

if (is_post()) {
    $form = [
        'name' => post_string('name', 140),
        'email' => strtolower(post_string('email', 190)),
        'topic' => post_string('topic', 30),
        'subject' => post_string('subject', 180),
        'message' => post_string('message', 5000),
    ];
    if (!array_key_exists($form['topic'], $topics)) {
        $form['topic'] = 'general';
    }

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the message could be sent. Please submit the form again.';
    }
    if (post_string('website', 100) !== '') {
        $errors[] = 'The message could not be validated. Please try again.';
    }
    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Please tell us your name.';
    }
    if (!valid_email($form['email'])) {
        $errors[] = 'Please enter a valid email address so we can reply.';
    }
    if (mb_strlen($form['subject']) < 3) {
        $errors[] = 'Please add a short subject line.';
    }
    if (mb_strlen($form['message']) < 20) {
        $errors[] = 'Please add a little more detail (at least 20 characters).';
    }
    $lastSent = (int) ($_SESSION['tbp_last_contact'] ?? 0);
    if ($lastSent > 0 && (time() - $lastSent) < 20) {
        $errors[] = 'You just sent a message. Please wait a few seconds before sending another.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO contact_messages (name, email, topic, subject, message, status, ip_hash)
                 VALUES (:name, :email, :topic, :subject, :message, "new", :ip)'
            );
            $stmt->execute([
                ':name' => $form['name'],
                ':email' => $form['email'],
                ':topic' => $form['topic'],
                ':subject' => $form['subject'],
                ':message' => $form['message'],
                ':ip' => client_ip_hash(),
            ]);
            $_SESSION['tbp_last_contact'] = time();
            flash('success', 'Thank you — your message is with the editorial desk. We aim to reply within three working days.');
            redirect('/contact?sent=1#contact-form');
        } catch (Throwable $e) {
            error_log('[TBP] Contact form failed: ' . $e->getMessage());
            $errors[] = 'We could not save your message just now. Please try again in a moment or email us directly.';
        }
    }
}

$faqs = [
    'How quickly do you reply?' => 'We aim to reply within three working days for general and business enquiries, and within two working days for corrections and press requests. Topic suggestions are read but may not receive an individual reply.',
    'How do I report an error in a film or article?' => 'Use the corrections topic in the form, include a link or the exact title, quote the claim you believe is wrong and, if possible, point us to a source. We review every report and publish verified corrections with a date.',
    'Do you accept sponsored content?' => 'We accept clearly labelled sponsorships of series, map features or newsletter editions when the sponsor fits our editorial standards. Sponsors never see scripts, maps or conclusions before publication and never choose topics. Email the business address with your brief.',
    'Can I republish an article or map?' => 'Short quotations with attribution and a link are fine. Full republishing, commercial use, translation or broadcast requires written permission. See our content licensing policy on the About page.',
];

$page = [
    'title' => 'Contact The Big Picture | Enquiries, Corrections, Press & Sponsorship',
    'description' => 'Contact The Big Picture for general enquiries, business and sponsorship proposals, corrections, press requests or topic suggestions. We aim to reply within three working days.',
    'canonical' => '/contact',
    'body_class' => 'page-contact',
    'schemas' => [
        faq_schema($faqs),
        breadcrumb_schema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Contact', 'url' => url('/contact')],
        ]),
    ],
];
require ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero page-hero-compact page-hero-map">
    <div class="container">
        <?php render_breadcrumbs([['name' => 'Home', 'url' => url('/')], ['name' => 'Contact']]); ?>
        <p class="eyebrow eyebrow-gold">Contact the desk</p>
        <h1 class="page-title">Talk to the people behind the maps.</h1>
        <p class="page-lede">Whether you have spotted an error, want to license a film, propose a partnership or suggest the next explainer, it lands with a human on our editorial desk.</p>
    </div>
</section>

<section class="section section-tight-top" id="channels-contact" aria-labelledby="contact-channels-title">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow eyebrow-gold">Choose a route</p>
                <h2 id="contact-channels-title" class="section-title">What can we help with?</h2>
            </div>
        </div>
        <div class="contact-channel-grid">
            <article class="contact-channel" id="general" data-reveal>
                <span class="contact-channel-num">01</span>
                <h3>General &amp; feedback</h3>
                <p>Questions, topic ideas, kind words or constructive criticism about a film or explainer.</p>
                <a href="mailto:<?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?>"><?= e((string) setting('contact_email', 'hello@thebigpicture.example')) ?></a>
                <span class="contact-sla">Reply aim: 3 working days</span>
            </article>
            <article class="contact-channel" id="business" data-reveal>
                <span class="contact-channel-num">02</span>
                <h3>Business &amp; sponsorship</h3>
                <p>Licensing, syndication, education partnerships, media production and clearly labelled sponsorships.</p>
                <a href="mailto:<?= e((string) setting('business_email', 'partnerships@thebigpicture.example')) ?>"><?= e((string) setting('business_email', 'partnerships@thebigpicture.example')) ?></a>
                <span class="contact-sla">Reply aim: 3 working days</span>
            </article>
            <article class="contact-channel" id="corrections" data-reveal>
                <span class="contact-channel-num">03</span>
                <h3>Corrections</h3>
                <p>Found something wrong? Tell us the exact claim, where it appears and what the evidence says.</p>
                <a href="mailto:<?= e((string) setting('corrections_email', 'corrections@thebigpicture.example')) ?>"><?= e((string) setting('corrections_email', 'corrections@thebigpicture.example')) ?></a>
                <span class="contact-sla">Reply aim: 2 working days · <a href="<?= e(url('/corrections-policy')) ?>">Policy</a></span>
            </article>
            <article class="contact-channel" id="press" data-reveal>
                <span class="contact-channel-num">04</span>
                <h3>Press &amp; interviews</h3>
                <p>Interview requests, expert comment, review access and press assets for our documentaries.</p>
                <a href="mailto:<?= e((string) setting('press_email', 'press@thebigpicture.example')) ?>"><?= e((string) setting('press_email', 'press@thebigpicture.example')) ?></a>
                <span class="contact-sla">Reply aim: 2 working days</span>
            </article>
        </div>
    </div>
</section>

<section class="section section-alt" id="contact-form" aria-labelledby="contact-form-title">
    <div class="container contact-layout">
        <div class="contact-form-wrap" data-reveal>
            <p class="eyebrow eyebrow-gold">Send a message</p>
            <h2 id="contact-form-title" class="section-title">Write to the desk.</h2>
            <p class="contact-form-lede">Fields marked required are needed so we can respond. We use your details only to handle this enquiry — never for unsolicited marketing.</p>

            <?php if ($errors): ?>
            <div class="alert alert-error alert-block" role="alert">
                <strong>Your message was not sent yet:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form class="form contact-form" action="<?= e(url('/contact')) ?>#contact-form" method="post" data-contact-form>
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true">
                    <label for="contact-website">Leave this field empty</label>
                    <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-grid">
                    <div class="form-row">
                        <label for="contact-name">Your name <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" id="contact-name" name="name" value="<?= e($form['name']) ?>" maxlength="140" required autocomplete="name">
                    </div>
                    <div class="form-row">
                        <label for="contact-email">Email address <span class="req" aria-hidden="true">*</span></label>
                        <input type="email" id="contact-email" name="email" value="<?= e($form['email']) ?>" maxlength="190" required autocomplete="email">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-row">
                        <label for="contact-topic">What is this about? <span class="req" aria-hidden="true">*</span></label>
                        <select id="contact-topic" name="topic" required>
                            <?php foreach ($topics as $key => $topic): ?>
                            <option value="<?= e($key) ?>"<?= $form['topic'] === $key ? ' selected' : '' ?>><?= e($topic['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="contact-subject">Subject <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" id="contact-subject" name="subject" value="<?= e($form['subject']) ?>" maxlength="180" required placeholder="A short summary of your message">
                    </div>
                </div>

                <div class="form-row">
                    <label for="contact-message">Message <span class="req" aria-hidden="true">*</span></label>
                    <textarea id="contact-message" name="message" rows="7" maxlength="5000" required placeholder="Tell us what you need. For corrections, include the exact claim, the page or film, and a source if you have one."><?= e($form['message']) ?></textarea>
                    <p class="field-hint">Minimum 20 characters. Maximum 5,000. Do not include passwords, card numbers or other sensitive data.</p>
                </div>

                <button type="submit" class="btn btn-primary btn-large">Send message <span aria-hidden="true">→</span></button>
                <p class="form-fineprint">By sending this form you agree to our <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a>. We store your message securely and share it only with the team members who need to handle it.</p>
            </form>
        </div>

        <aside class="contact-aside" aria-label="Contact information">
            <div class="aside-card">
                <p class="aside-title">Before you write</p>
                <ul class="contact-tips">
                    <li><strong>Reporting a correction?</strong> Include the film or article title, the exact wording, what is wrong and a reliable source. <a href="<?= e(url('/corrections-policy')) ?>">Read the policy</a>.</li>
                    <li><strong>Pitching a sponsorship?</strong> Tell us the brand, budget range, target series and timing. Sponsors have no editorial control.</li>
                    <li><strong>Press on deadline?</strong> Put “PRESS” and your deadline in the subject line so it is triaged first.</li>
                    <li><strong>Suggesting a topic?</strong> One clear question is more useful than a broad theme. “Why does X happen in Y?” is perfect.</li>
                </ul>
            </div>
            <div class="aside-card">
                <p class="aside-title">Direct email addresses</p>
                <ul class="contact-direct">
                    <li><span>General</span><a href="mailto:<?= e((string) setting('contact_email')) ?>"><?= e((string) setting('contact_email')) ?></a></li>
                    <li><span>Business &amp; sponsorship</span><a href="mailto:<?= e((string) setting('business_email')) ?>"><?= e((string) setting('business_email')) ?></a></li>
                    <li><span>Corrections</span><a href="mailto:<?= e((string) setting('corrections_email')) ?>"><?= e((string) setting('corrections_email')) ?></a></li>
                    <li><span>Press</span><a href="mailto:<?= e((string) setting('press_email')) ?>"><?= e((string) setting('press_email')) ?></a></li>
                    <li><span>Shop support</span><a href="mailto:<?= e((string) setting('support_email')) ?>"><?= e((string) setting('support_email')) ?></a></li>
                </ul>
                <p class="aside-small">Email addresses use the <code>.example</code> domain in this launch build. Replace them in <strong>Admin → Settings</strong>.</p>
            </div>
        </aside>
    </div>
</section>

<section class="section" aria-labelledby="contact-faq-title">
    <div class="container narrow">
        <div class="section-head section-head-center">
            <div>
                <p class="eyebrow eyebrow-gold">Before you send</p>
                <h2 id="contact-faq-title" class="section-title">Contact questions, answered.</h2>
            </div>
        </div>
        <?php render_faqs($faqs); ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
