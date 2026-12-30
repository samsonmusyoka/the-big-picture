<?php
/**
 * Public site footer.
 */
declare(strict_types=1);
$footerYear = date('Y');
$footerSocials = social_links();
$footerEmail = (string) setting('contact_email', 'hello@thebigpicture.example');
$footerNote = (string) setting('footer_note', 'Geography • History • Science • People');
$footerScripts = (isset($meta) && is_array($meta) && !empty($meta['scripts']) && is_array($meta['scripts'])) ? $meta['scripts'] : [];
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-footer" href="<?= e(url('/')) ?>" aria-label="The Big Picture — home">
                <img src="<?= e(asset('assets/img/site/logo-mark.svg')) ?>" alt="" width="46" height="46" class="brand-mark" loading="lazy">
                <span class="brand-text">
                    <span class="brand-name">The Big Picture</span>
                    <span class="brand-sub">Explained</span>
                </span>
            </a>
            <p class="footer-tagline">See the connections behind the headlines.</p>
            <p class="footer-note"><?= e($footerNote) ?></p>
            <?php if ($footerSocials): ?>
            <ul class="social-row" aria-label="Follow The Big Picture">
                <?php foreach ($footerSocials as $social): ?>
                <li>
                    <a href="<?= e($social['url']) ?>" class="social-link" target="_blank" rel="noopener noreferrer me" aria-label="<?= e($social['label']) ?>">
                        <?= social_icon((string) $social['icon']) ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <nav class="footer-col" aria-label="Explore">
            <h2 class="footer-heading">Explore</h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('/documentaries')) ?>">Documentaries</a></li>
                <li><a href="<?= e(url('/explainers')) ?>">Explainers</a></li>
                <li><a href="<?= e(url('/community')) ?>">Community</a></li>
                <li><a href="<?= e(url('/about')) ?>">About &amp; standards</a></li>
                <li><a href="<?= e(url('/search')) ?>">Search</a></li>
            </ul>
        </nav>

        <nav class="footer-col" aria-label="Support and shop">
            <h2 class="footer-heading">Support &amp; shop</h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('/support')) ?>">Support the show</a></li>
                <li><a href="<?= e(url('/merch')) ?>">Merchandise</a></li>
                <li><a href="<?= e(url('/support#newsletter')) ?>">Newsletter</a></li>
                <li><a href="<?= e(url('/contact')) ?>">Contact</a></li>
                <li><a href="<?= e(url('/contact#business')) ?>">Business enquiries</a></li>
            </ul>
        </nav>

        <nav class="footer-col" aria-label="Legal and policies">
            <h2 class="footer-heading">Trust &amp; legal</h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('/editorial-policy')) ?>">Editorial policy</a></li>
                <li><a href="<?= e(url('/corrections-policy')) ?>">Corrections policy</a></li>
                <li><a href="<?= e(url('/ai-policy')) ?>">AI content policy</a></li>
                <li><a href="<?= e(url('/privacy')) ?>">Privacy policy</a></li>
                <li><a href="<?= e(url('/terms')) ?>">Terms of use</a></li>
                <li><a href="<?= e(url('/cookies')) ?>">Cookie policy</a></li>
                <li><a href="<?= e(url('/merchandise-policy')) ?>">Merchandise &amp; returns</a></li>
            </ul>
        </nav>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= e($footerYear) ?> The Big Picture. All rights reserved.</p>
        <p class="footer-bottom-meta">The Big Picture Explained · <a href="mailto:<?= e($footerEmail) ?>"><?= e($footerEmail) ?></a></p>
        <p class="footer-bottom-meta">Independent documentary &amp; education studio. No paywalled facts.</p>
    </div>
</footer>

<button type="button" class="back-to-top" aria-label="Back to top" data-back-to-top hidden>
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 15 7-7 7 7"/></svg>
</button>

<div class="toast-region" aria-live="polite" aria-atomic="true" data-toast-region></div>

<?php $announcementPopup = announcement_for_display('popup'); ?>
<?php if ($announcementPopup): ?>
<?php render_announcement_popup($announcementPopup); ?>
<?php endif; ?>

<script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/cart.js')) ?>" defer></script>
<?php foreach ($footerScripts as $script): ?>
<script src="<?= e(asset((string) $script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
