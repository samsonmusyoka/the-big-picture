<?php
/**
 * Admin: edit site settings (super admin only).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_admin(['super_admin']);

/** Whitelisted settings: key => [group, type, max length]. */
$schema = [
    'site_name' => ['general', 'text', 80],
    'site_subtitle' => ['general', 'text', 100],
    'site_tagline' => ['general', 'text', 180],
    'site_description' => ['general', 'textarea', 400],
    'default_meta_title' => ['seo', 'text', 180],
    'hero_eyebrow' => ['general', 'text', 160],
    'announcement' => ['general', 'text', 180],
    'footer_note' => ['general', 'text', 180],
    'contact_email' => ['contact', 'email', 190],
    'business_email' => ['contact', 'email', 190],
    'corrections_email' => ['contact', 'email', 190],
    'press_email' => ['contact', 'email', 190],
    'support_email' => ['contact', 'email', 190],
    'newsletter_title' => ['newsletter', 'text', 100],
    'newsletter_blurb' => ['newsletter', 'textarea', 500],
    'patreon_url' => ['support', 'url', 500],
    'buymeacoffee_url' => ['support', 'url', 500],
    'currency' => ['shop', 'currency', 3],
    'shipping_flat' => ['shop', 'decimal', 12],
    'free_shipping_threshold' => ['shop', 'decimal', 12],
    'demo_mode' => ['shop', 'bool', 1],
    'twitter_handle' => ['seo', 'text', 50],
    'default_og_image' => ['seo', 'media', 255],
    'google_site_verification' => ['seo', 'text', 120],
];

$settings = settings_all();
$errors = [];

if (is_post()) {
    require_csrf();
    $new = $settings;
    foreach ($schema as $key => [$group, $type, $max]) {
        if ($type === 'bool') {
            $new[$key] = isset($_POST[$key]) ? '1' : '0';
            continue;
        }
        $raw = $_POST[$key] ?? '';
        $value = is_string($raw) ? trim($raw) : '';
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = mb_substr($value, 0, $max);

        switch ($type) {
            case 'email':
                if (!valid_email($value)) {
                    $errors[] = 'Please enter a valid email address for “' . $key . '”.';
                }
                break;
            case 'url':
                if ($value !== '' && !valid_url($value)) {
                    $errors[] = 'Please enter a full http(s) URL for “' . $key . '”.';
                }
                break;
            case 'currency':
                if (!in_array($value, ['USD', 'GBP', 'EUR', 'KES'], true)) {
                    $errors[] = 'Currency must be one of USD, GBP, EUR or KES.';
                }
                break;
            case 'decimal':
                if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100000) {
                    $errors[] = '“' . $key . '” must be a positive number.';
                } else {
                    $value = number_format((float) $value, 2, '.', '');
                }
                break;
            case 'media':
                $clean = clean_media_path($value);
                $value = $clean !== '' ? $clean : (string) ($settings['default_og_image'] ?? 'assets/img/site/og-default.png');
                break;
            default:
                if ($value === '' && in_array($key, ['site_name', 'site_tagline', 'site_description', 'default_meta_title', 'newsletter_title'], true)) {
                    $errors[] = '“' . $key . '” cannot be empty.';
                }
        }
        $new[$key] = $value;
    }

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (:k, :v, :g)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_at = CURRENT_TIMESTAMP');
            foreach ($schema as $key => [$group, $type, $max]) {
                $stmt->execute([':k' => $key, ':v' => (string) $new[$key], ':g' => $group]);
            }
            $pdo->commit();
            flash('success', 'Site settings saved. Public pages now use the new values.');
            admin_redirect('settings.php');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[TBP] Settings save failed: ' . $e->getMessage());
            $errors[] = 'Settings could not be saved because of a database error.';
        }
    }
    $settings = $new;
}

$adminTitle = 'Site settings';
$adminActive = 'settings';
require __DIR__ . '/includes/header.php';
?>

<?php if ($errors): ?>
<div class="alert alert-error alert-block" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form class="admin-form" action="<?= e(admin_url('settings.php')) ?>" method="post">
    <?= csrf_field() ?>
    <div class="admin-form-grid">
        <div class="admin-form-main">
            <section class="admin-card">
                <h2 class="admin-card-title">Brand &amp; homepage</h2>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="set-site-name">Site name</label>
                        <input type="text" id="set-site-name" name="site_name" value="<?= e($settings['site_name'] ?? '') ?>" maxlength="80" required>
                    </div>
                    <div class="form-row">
                        <label for="set-site-subtitle">Descriptive subtitle</label>
                        <input type="text" id="set-site-subtitle" name="site_subtitle" value="<?= e($settings['site_subtitle'] ?? '') ?>" maxlength="100">
                    </div>
                </div>
                <div class="form-row">
                    <label for="set-tagline">Tagline</label>
                    <input type="text" id="set-tagline" name="site_tagline" value="<?= e($settings['site_tagline'] ?? '') ?>" maxlength="180" required>
                </div>
                <div class="form-row">
                    <label for="set-description">Site description <span class="label-optional">(default meta description)</span></label>
                    <textarea id="set-description" name="site_description" rows="3" maxlength="400" required><?= e($settings['site_description'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <label for="set-default-meta-title">Default homepage SEO title</label>
                    <input type="text" id="set-default-meta-title" name="default_meta_title" value="<?= e($settings['default_meta_title'] ?? '') ?>" maxlength="180" required>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="set-hero-eyebrow">Homepage hero eyebrow</label>
                        <input type="text" id="set-hero-eyebrow" name="hero_eyebrow" value="<?= e($settings['hero_eyebrow'] ?? '') ?>" maxlength="160">
                    </div>
                    <div class="form-row">
                        <label for="set-footer-note">Footer note</label>
                        <input type="text" id="set-footer-note" name="footer_note" value="<?= e($settings['footer_note'] ?? '') ?>" maxlength="180">
                    </div>
                </div>
                <div class="form-row">
                    <label for="set-announcement">Fallback announcement bar <span class="label-optional">(leave blank to hide)</span></label>
                    <input type="text" id="set-announcement" name="announcement" value="<?= e($settings['announcement'] ?? '') ?>" maxlength="180" placeholder="New documentary: …">
                    <p class="field-hint">Legacy one-line bar, shown only when no published “Notification bar” announcement is live. For scheduled notices, banners and popups use <a href="<?= e(admin_url('announcements.php')) ?>">Announcements</a>.</p>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Newsletter</h2>
                <div class="form-row">
                    <label for="set-nl-title">Newsletter name</label>
                    <input type="text" id="set-nl-title" name="newsletter_title" value="<?= e($settings['newsletter_title'] ?? '') ?>" maxlength="100" required>
                </div>
                <div class="form-row">
                    <label for="set-nl-blurb">Newsletter description</label>
                    <textarea id="set-nl-blurb" name="newsletter_blurb" rows="3" maxlength="500"><?= e($settings['newsletter_blurb'] ?? '') ?></textarea>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Contact &amp; support addresses</h2>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="set-contact-email">General contact email</label>
                        <input type="email" id="set-contact-email" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>" maxlength="190" required>
                    </div>
                    <div class="form-row">
                        <label for="set-business-email">Business &amp; partnerships email</label>
                        <input type="email" id="set-business-email" name="business_email" value="<?= e($settings['business_email'] ?? '') ?>" maxlength="190" required>
                    </div>
                    <div class="form-row">
                        <label for="set-corrections-email">Corrections email</label>
                        <input type="email" id="set-corrections-email" name="corrections_email" value="<?= e($settings['corrections_email'] ?? '') ?>" maxlength="190" required>
                    </div>
                    <div class="form-row">
                        <label for="set-press-email">Press email</label>
                        <input type="email" id="set-press-email" name="press_email" value="<?= e($settings['press_email'] ?? '') ?>" maxlength="190" required>
                    </div>
                </div>
                <div class="form-row">
                    <label for="set-support-email">Shop support email</label>
                    <input type="email" id="set-support-email" name="support_email" value="<?= e($settings['support_email'] ?? '') ?>" maxlength="190" required>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="set-patreon">Patreon URL</label>
                        <input type="url" id="set-patreon" name="patreon_url" value="<?= e($settings['patreon_url'] ?? '') ?>" maxlength="500">
                    </div>
                    <div class="form-row">
                        <label for="set-bmc">Buy Me a Coffee URL</label>
                        <input type="url" id="set-bmc" name="buymeacoffee_url" value="<?= e($settings['buymeacoffee_url'] ?? '') ?>" maxlength="500">
                    </div>
                </div>
            </section>
        </div>

        <aside class="admin-form-side">
            <section class="admin-card">
                <h2 class="admin-card-title">Shop configuration</h2>
                <div class="form-row">
                    <label for="set-currency">Currency</label>
                    <select id="set-currency" name="currency">
                        <?php foreach (['USD' => 'USD — US dollar ($)', 'GBP' => 'GBP — British pound (£)', 'EUR' => 'EUR — Euro (€)', 'KES' => 'KES — Kenyan shilling (KSh)'] as $code => $label): ?>
                        <option value="<?= e($code) ?>"<?= strtoupper((string) ($settings['currency'] ?? 'USD')) === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="set-flat">Flat shipping</label>
                        <input type="number" id="set-flat" name="shipping_flat" value="<?= e($settings['shipping_flat'] ?? '8.00') ?>" min="0" max="100000" step="0.01">
                    </div>
                    <div class="form-row">
                        <label for="set-threshold">Free shipping from</label>
                        <input type="number" id="set-threshold" name="free_shipping_threshold" value="<?= e($settings['free_shipping_threshold'] ?? '75.00') ?>" min="0" max="100000" step="0.01">
                    </div>
                </div>
                <label class="checkbox-option">
                    <input type="checkbox" name="demo_mode" value="1"<?= filter_var($settings['demo_mode'] ?? '1', FILTER_VALIDATE_BOOLEAN) ? ' checked' : '' ?>>
                    <span>Demo mode — clearly label checkout and donations as demos</span>
                </label>
                <p class="field-hint">Do not uncheck until a real, tested payment provider is connected and the demo notices have been replaced in the templates.</p>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">SEO &amp; social metadata</h2>
                <div class="form-row">
                    <label for="set-twitter">X / Twitter handle</label>
                    <input type="text" id="set-twitter" name="twitter_handle" value="<?= e($settings['twitter_handle'] ?? '') ?>" maxlength="50" placeholder="@BigPictureExp">
                </div>
                <div class="form-row">
                    <label for="set-og-image">Default social share image path</label>
                    <input type="text" id="set-og-image" name="default_og_image" value="<?= e($settings['default_og_image'] ?? '') ?>" maxlength="255" placeholder="assets/img/site/og-default.png">
                    <p class="field-hint">Recommended 1200 × 630 PNG/JPG. Must start with <code>assets/img/</code> or <code>assets/uploads/</code>.</p>
                </div>
                <div class="form-row">
                    <label for="set-google">Google Search Console verification token</label>
                    <input type="text" id="set-google" name="google_site_verification" value="<?= e($settings['google_site_verification'] ?? '') ?>" maxlength="120" placeholder="Optional meta tag content value">
                </div>
            </section>

            <section class="admin-card admin-card-gold">
                <p class="eyebrow eyebrow-gold">Environment settings</p>
                <h2>Not editable here — by design</h2>
                <p>Database credentials, <code>APP_URL</code>, <code>APP_KEY</code>, <code>APP_DEBUG</code> and HTTPS enforcement live in your <code>.env</code> file (or <code>config.php</code>), never in the database.</p>
                <ul class="status-list">
                    <li><span>Public URL</span><strong><?= e((string) config('app.url')) ?></strong></li>
                    <li><span>Environment</span><strong><?= e((string) config('app.env')) ?></strong></li>
                    <li><span>Debug</span><strong class="<?= config('app.debug') ? 'status-bad' : 'status-ok' ?>"><?= config('app.debug') ? 'On' : 'Off' ?></strong></li>
                    <li><span>Force HTTPS</span><strong><?= config('app.force_https') ? 'On' : 'Off' ?></strong></li>
                </ul>
            </section>
        </aside>
    </div>

    <div class="admin-save-bar">
        <a class="btn btn-outline" href="<?= e(admin_url('index.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn-primary btn-large">Save settings</button>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
