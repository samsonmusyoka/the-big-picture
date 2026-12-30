<?php
/**
 * Cookie Policy.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$email = (string) setting('contact_email', 'hello@thebigpicture.example');
$sections = [
    ['id' => 'overview', 'title' => '1. Cookies and similar technologies', 'html' => '<p>Cookies are small text files stored by your browser when you visit a website. Similar technologies include <code>localStorage</code>, which stores data in your browser without sending it with every request, and service-worker caches used for offline access.</p><p>The Big Picture uses as few of these as possible. We do not run advertising networks, cross-site tracking pixels or behavioural profiling on this site.</p>'],
    ['id' => 'essential', 'title' => '2. Essential cookies and session data', 'html' => '<h3><code>tbp_session</code></h3><p><strong>Type:</strong> strictly necessary, first-party session cookie.<br><strong>Purpose:</strong> keeps you signed in to the admin panel, stores CSRF tokens for forms and carries one-time flash messages.<br><strong>Duration:</strong> until you close your browser (the admin idle timeout may end the session earlier).<br><strong>Set by:</strong> this website.</p><p>Because this cookie is essential for security and basic operation, it cannot be switched off through a consent banner. You can block it in your browser, but forms and the admin panel will stop working.</p>'],
    ['id' => 'local-storage', 'title' => '3. Browser storage we use', 'html' => '<h3><code>tbp_cart_v1</code> (localStorage)</h3><p><strong>Purpose:</strong> remembers the products, sizes and quantities in your demo shopping cart between page loads.<br><strong>Data:</strong> product IDs, names, prices, image URLs, sizes and quantities. It contains no personal details unless you type them into a field.<br><strong>Duration:</strong> until you clear your cart, clear site data, or your browser evicts it.<br><strong>Sent to us?</strong> Only when you submit the demo checkout, where the cart contents are validated and stored with the demo order.</p><h3>PWA cache (<code>tbp-static-v1</code>)</h3><p>A service worker caches core pages and static assets so the site can load faster and show a basic offline page. The cache can be cleared from your browser settings at any time.</p>'],
    ['id' => 'third-party', 'title' => '4. Third-party services', 'html' => '<h3>Google Fonts</h3><p>We load the Manrope and Inter typefaces from Google Fonts. Your browser connects to <code>fonts.googleapis.com</code> and <code>fonts.gstatic.com</code>, which means Google receives your IP address and basic browser information. See Google’s privacy policy for details. If you prefer to avoid this, self-host the font files and update the stylesheet links.</p><h3>Video embeds</h3><p>On documentary pages, video players are only loaded when a film URL is configured. YouTube embeds use the privacy-enhanced <code>youtube-nocookie.com</code> domain; Vimeo embeds use the privacy-friendly <code>dnt=1</code> parameter. When a player loads, the platform may set its own cookies or storage under its own policies.</p><h3>Social links</h3><p>Our social channel cards are ordinary links, not embedded tracking widgets. Clicking them takes you to the platform, where that platform’s cookie policy applies.</p><h3>Analytics</h3><p>This build ships without an analytics tracker. If a privacy-friendly analytics tool is added later, this policy will be updated before it is enabled.</p>'],
    ['id' => 'managing', 'title' => '5. Managing cookies and storage', 'html' => '<p>You can control cookies and site data through your browser settings. Common options include blocking third-party cookies, deleting stored data when you close the browser, or clearing data for this site only. Blocking essential cookies will break forms and the admin panel; clearing localStorage will empty your demo cart.</p><ul><li><strong>Chrome / Edge:</strong> Settings → Privacy and security → Third-party cookies / Site data.</li><li><strong>Firefox:</strong> Settings → Privacy &amp; Security → Cookies and Site Data.</li><li><strong>Safari:</strong> Settings → Privacy → Manage Website Data.</li></ul>'],
    ['id' => 'changes', 'title' => '6. Changes and contact', 'html' => '<p>We will update this Cookie Policy whenever we add or remove a cookie, storage key or third-party service. The “last updated” date shows the latest revision.</p><p>Questions: <a href="mailto:' . e($email) . '">' . e($email) . '</a>.</p>'],
];

$page = [
    'title' => 'Cookie Policy | The Big Picture',
    'description' => 'How The Big Picture uses essential cookies, browser storage for the demo cart, service-worker caching, Google Fonts and privacy-enhanced video embeds.',
    'canonical' => '/cookies',
    'body_class' => 'page-legal',
    'schemas' => [breadcrumb_schema([['name' => 'Home', 'url' => url('/')], ['name' => 'Cookie Policy', 'url' => url('/cookies')]])],
];
require ROOT_PATH . '/includes/header.php';
render_legal_page('Cookie Policy', 'A short, honest list of every cookie and browser storage key this site uses — and what each one is for.', '2026-12-30', $sections);
require ROOT_PATH . '/includes/footer.php';
