# The Big Picture — Explained

**“See the connections behind the headlines.”**

A complete, production-minded full-stack website for **The Big Picture** (*The Big Picture Explained*): a dark, cinematic documentary and explainer studio about geography, history, politics, science, culture and economics. Built with semantic HTML5, modern CSS3, dependency-free JavaScript, PHP 8 with PDO prepared statements, and MySQL/MariaDB — no frameworks, no build step, no tracking scripts.

**Repository:** [github.com/samsonmusyoka/the-big-picture](https://github.com/samsonmusyoka/the-big-picture) · **Stack:** PHP 8 · MySQL/MariaDB · vanilla JS · no build step · **Status:** complete and ready to deploy — see [section 10](#10-demo-features-and-placeholders-read-before-launch) for what is intentionally demo-only.

### Table of contents

1. [What is in this project](#1-what-is-in-this-project) — every page, the admin panel and the deliverables checklist
2. [Tech stack](#2-tech-stack)
3. [Folder structure](#3-folder-structure)
4. [Quick start (local)](#4-quick-start-local) — clone, database, config, run, sign in
5. [Environment variables](#5-environment-variables)
6. [Database overview](#6-database-overview)
7. [Admin panel guide](#7-admin-panel-guide)
8. [Design system](#8-design-system)
9. [SEO implementation](#9-seo-implementation)
10. [Demo features and placeholders (read before launch)](#10-demo-features-and-placeholders-read-before-launch)
11. [Connecting real services](#11-connecting-real-services) — payments, donations, newsletter, email, video
12. [Security summary](#12-security-summary)
13. [Launch checklist (summary)](#13-launch-checklist-summary)
14. [Maintenance notes](#14-maintenance-notes)
15. [Credits & licensing](#15-credits--licensing)

---

## 1. What is in this project

### Public website

| Page | URL | Source |
| --- | --- | --- |
| Home (hero, featured film, latest films, explainers, categories, newsletter, merch, social, trust) | `/` | [index.php](index.php) |
| About & editorial standards (+ FAQ schema) | `/about` | [about.php](about.php) |
| Documentaries library (category filter, search, pagination) | `/documentaries`, `/category/{slug}` | [documentaries.php](documentaries.php) |
| Single documentary (player, chapters, AI disclosure, sources, credits, share, related, newsletter) | `/documentary/{slug}` | [documentary.php](documentary.php) |
| Explainers library (type filter, search, pagination) | `/explainers`, `/explainers/category/{slug}` | [explainers.php](explainers.php) |
| Single explainer (TOC, editorial note, share, related, newsletter) | `/article/{slug}` | [article.php](article.php) |
| Support (impact, membership tiers, demo pledge form, Patreon/BMC, share toolkit, feedback, FAQ) | `/support` | [support.php](support.php) |
| Merchandise storefront (categories, perks, product cards) | `/merch` | [merch.php](merch.php) |
| Product detail (gallery, sizes, quantity, add to cart, accordions, Product schema) | `/product/{slug}` | [product.php](product.php) |
| Cart (localStorage demo cart) | `/cart` | [cart.php](cart.php) |
| Checkout (server-validated **demo** order — no payment) | `/checkout` | [checkout.php](checkout.php) |
| Community / social hub (latest films, channels, embed placeholders, guidelines) | `/community` | [community.php](community.php) |
| Site search (episodes, explainers, products, pages) | `/search?q=` | [search.php](search.php) |
| Contact (general, business, corrections, sponsorship, press) | `/contact` | [contact.php](contact.php) |
| Privacy · Terms · Cookies · Editorial · Corrections · AI content · Merchandise & returns | `/privacy`, `/terms`, `/cookies`, `/editorial-policy`, `/corrections-policy`, `/ai-policy`, `/merchandise-policy` | `privacy.php`, `terms.php`, `cookies.php`, `editorial-policy.php`, `corrections-policy.php`, `ai-policy.php`, `merchandise-policy.php` |
| 404 page (styled, searchable, helpful links) | any unknown URL | [404.php](404.php) |
| XML sitemap | `/sitemap.xml` | [sitemap.php](sitemap.php) |
| `robots.txt` | `/robots.txt` | [robots.txt](robots.txt) |
| PWA manifest, service worker, offline page | `/manifest.webmanifest`, `/sw.js`, `/offline.html` | [manifest.webmanifest](manifest.webmanifest), [sw.js](sw.js), [offline.html](offline.html) |

### Admin panel (`/admin/`)

Login/logout with throttling, password hashing, CSRF on every form, role-based access control, and management for:

- Dashboard (content stats, recent episodes, demo orders, messages, system status)
- Episodes (all fields, slug helper, duration parser, thumbnail upload, **video upload from your computer** or YouTube/Vimeo/MP4 URL, AI disclosure, credits, SEO) + **chapters** and **sources**
- Explainers/articles (sanitized HTML body, featured image upload, SEO)
- Categories (episode categories + explainer types, accent colours, order)
- Announcements (site-wide notices as a notification bar, banner or popup — categories, colour tones, optional link, start/end schedule, priority, dismissible toggle, draft/published, automatic live/expired states, live preview)
- Products (pricing, compare-at price, SKU, stock, sizes, badge, primary image upload, extra images, status)
- Orders (demo orders, status/payment status updates, view)
- Messages (contact inbox, status, view, delete, reply link)
- Newsletter subscribers (filters, search, CSV export with formula-injection protection)
- Social links (platforms, handles, icons, placeholder warning)
- Site settings (brand, homepage copy, newsletter copy, emails, currency, shipping, social URLs, SEO image, verification) — super admin only
- My account (profile, password change with current-password verification)

### Deliverables checklist

1. ✅ Full folder structure and every public page — see sections 1 and 4
2. ✅ `index.php` + all pages, header/footer, reusable components — `includes/`
3. ✅ Design system and responsive styling — [assets/css/style.css](assets/css/style.css)
4. ✅ Vanilla JS (nav, reveal, copy, toasts, presets, cart, admin) — `assets/js/`
5. ✅ Original SVG + PNG artwork (logo, favicons, PWA icons, OG image, 12 episode key arts, 16 explainer illustrations, 7 product illustrations, hero map)
6. ✅ MySQL/MariaDB schema + seed data — `database/schema.sql`, `database/seed.sql`
7. ✅ Secure admin panel — `admin/`
8. ✅ SEO: per-page meta, canonical, Open Graph, Twitter cards, JSON-LD, sitemap, robots, slugs, breadcrumbs, 404
9. ✅ PWA: manifest, service worker, offline page, icons
10. ✅ `robots.txt`, `sitemap.php`, `.htaccess` (clean URLs + 301 examples), `router.php` (local dev)
11. ✅ `config.example.php`, `.env.example`, `.gitignore`
12. ✅ README (this file) with install, environment and import instructions
13. ✅ [docs/SECURITY-CHECKLIST.md](docs/SECURITY-CHECKLIST.md)
14. ✅ [docs/SEO-CHECKLIST.md](docs/SEO-CHECKLIST.md)
15. ✅ [docs/DEPLOYMENT-CHECKLIST.md](docs/DEPLOYMENT-CHECKLIST.md)
16. ✅ Realistic seeded content — no “Lorem ipsum” anywhere
17. ✅ Demo payments/forms and placeholder video embeds are clearly labelled throughout the UI
18. ✅ Featured content: “South Sudan: Independent, But at Peace?” (Episode 12, `/documentary/south-sudan-independent-but-at-peace`), related “Why Kenya Looks Like This” (Episode 11), future / upcoming episodes in the seed (see `episodes` table — drafts and the editorial calendar note below)

> **Upcoming episodes in the seed:** all 12 seeded films are published so every template has real content. Add upcoming films as `status = 'draft'` in **Admin → Episodes** (they are hidden from the public library but listed in the admin). Episode 12 is the featured film; Episode 11 is its sibling explainer film.

---

## 2. Tech stack

- **PHP 8.1+** (built and tested on PHP 8.4) with `declare(strict_types=1)`, PDO MySQL, native prepared statements (`ATTR_EMULATE_PREPARES = false`)
- **MySQL 8.0+ / MariaDB 10.6+**, InnoDB, `utf8mb4`
- **Apache 2.4 / LiteSpeed** (`.htaccess`) or **Nginx** (equivalent `try_files` snippets in [docs/DEPLOYMENT-CHECKLIST.md](docs/DEPLOYMENT-CHECKLIST.md)); PHP's built-in server via `router.php` for local development
- **No frameworks, no Composer, no npm** — CSS and vanilla JS are hand-written and served as static files

Required PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `dom`, `session`. Recommended: `intl`, `gd` or `imagick` (not required).

---

## 3. Folder structure

```text
/
├── index.php                     Home
├── about.php … merchandise-policy.php   Public pages
├── documentary.php               Single documentary (/documentary/{slug})
├── article.php                   Single explainer (/article/{slug})
├── product.php                   Single product (/product/{slug})
├── cart.php, checkout.php        Demo cart + demo checkout
├── search.php, 404.php, contact.php, community.php, support.php, merch.php
├── newsletter-subscribe.php      POST endpoint (JSON for fetch, flash+redirect otherwise)
├── support-donation.php          POST endpoint for the demo pledge form
├── sitemap.php                   XML sitemap (/sitemap.xml)
├── robots.txt                    Crawl rules (update sitemap host before launch)
├── manifest.webmanifest, sw.js, offline.html   PWA layer
├── .htaccess                     Clean URLs, 301 examples, hardening, caching, gzip
├── router.php                    Local dev router for `php -S`
├── config.php                    Environment-driven config (default)
├── config.example.php            Documented array-style alternative
├── .env.example                  Environment template — copy to .env
├── includes/
│   ├── bootstrap.php             Config, error handling, session, security headers + CSP
│   ├── db.php                    PDO singleton
│   ├── env.php                   .env loader
│   ├── functions.php             Escaping, URLs, settings, formatting, sanitizer, schema helpers
│   ├── csrf.php                  CSRF tokens + 419 page
│   ├── auth.php                  Admin auth, RBAC matrix, login throttling
│   ├── upload.php                Image + video upload validation (finfo, size limits, random names)
│   ├── stream.php                Range streaming for uploaded videos (used by router.php in dev)
│   ├── content.php               Read queries for episodes, articles, products, categories, announcements
│   ├── partials.php              Cards, breadcrumbs, newsletter form, pagination, FAQ, legal layout
│   ├── header.php, footer.php    Public layout (meta, OG, JSON-LD, nav, footer)
│   └── .htaccess                 Deny all
├── admin/
│   ├── login.php, logout.php, index.php, account.php
│   ├── episodes.php, episode-edit.php, episode-content.php
│   ├── articles.php, article-edit.php, categories.php
│   ├── announcements.php, announcement-edit.php
│   ├── products.php, product-edit.php
│   ├── orders.php, order-view.php
│   ├── messages.php, subscribers.php, subscribers-export.php
│   ├── social-links.php, settings.php
│   └── includes/ (init.php, helpers.php, header.php, footer.php, .htaccess)
├── api/                          Reserved for future JSON endpoints (not used by this build)
├── assets/
│   ├── css/style.css, css/admin.css
│   ├── js/main.js, js/cart.js, js/admin.js
│   ├── img/site/                 Logo, favicon, PWA icons, OG image, hero map, placeholder
│   ├── img/episodes/             12 episode key-art SVGs
│   ├── img/articles/             16 explainer illustration SVGs
│   ├── img/products/             7 product illustration SVGs
│   └── uploads/                  Admin uploads — images in YYYY/MM/, videos in videos/YYYY/MM/ (writable, PHP execution disabled)
├── database/
│   ├── schema.sql                Tables, indexes, foreign keys
│   └── seed.sql                  Categories, 12 episodes, chapters, sources, 16 articles, products, demo orders, subscribers, messages, donations, social links, announcements, settings, demo admins
├── docs/
│   ├── SECURITY-CHECKLIST.md
│   ├── SEO-CHECKLIST.md
│   └── DEPLOYMENT-CHECKLIST.md
└── storage/
    ├── logs/                     PHP error log (writable)
    ├── cache/                    Writable cache directory
    └── uploads/                  Writable scratch space
```

---

## 4. Quick start (local)

```bash
git clone https://github.com/samsonmusyoka/the-big-picture.git
cd the-big-picture
```

### 4.1 Requirements

- PHP 8.1+ with the extensions listed above (`php -m` to check)
- MySQL 8 or MariaDB 10.6+ (XAMPP, Laragon, MAMP, Docker, or a native install)

### 4.2 Create the database and user

```sql
CREATE DATABASE the_big_picture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tbp_user'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON the_big_picture.* TO 'tbp_user'@'localhost';
FLUSH PRIVILEGES;
```

`GRANT` needs no `CREATE`/`ALTER`/`DROP` for day-to-day use; grant `CREATE`, `ALTER`, `DROP`, `INDEX`, `REFERENCES` only while importing or migrating.

### 4.3 Import schema and seed data

```bash
mysql -u tbp_user -p the_big_picture < database/schema.sql
mysql -u tbp_user -p the_big_picture < database/seed.sql
```

- `schema.sql` creates all tables (it drops and recreates them — **never run it against a database with real content**).
- `seed.sql` inserts realistic launch content and demo data and ends with `SET FOREIGN_KEY_CHECKS = 1`.
- Import order matters: **schema first, seed second**.

### 4.4 Configure

**Option A — `.env` (recommended).** Copy `.env.example` to `.env` and fill in values:

```bash
cp .env.example .env
```

```dotenv
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Africa/Nairobi
APP_KEY=<64 random hex characters>
APP_FORCE_HTTPS=false

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=the_big_picture
DB_USER=tbp_user
DB_PASS=choose-a-strong-password
```

Generate `APP_KEY` with `php -r "echo bin2hex(random_bytes(32));"`.

**Option B — array config.** If your host has no environment variables, copy `config.example.php` over `config.php` and edit the values directly. Keep real credentials out of version control either way.

`APP_URL` must match the address in your browser exactly (scheme, host, port, and subfolder if any) — canonical URLs, assets and redirects are generated from it.

### 4.5 Run it

**With PHP's built-in server (clean URLs supported through `router.php`):**

```bash
php -d upload_max_filesize=2G -d post_max_size=2G -S 127.0.0.1:8000 router.php
```

Open <http://localhost:8000>.

The `-d` flags raise PHP's default 2 MB upload ceiling so episode videos can be uploaded locally; omit them if you only work with images. On Apache/LiteSpeed/Nginx the web server serves uploaded videos directly with native HTTP range support, so seeking works without PHP.

**With Apache/XAMPP/Laragon:** point the document root at the project folder (or a subfolder with `RewriteBase /subfolder/` set in `.htaccess`, and `APP_URL` matching). `mod_rewrite` must be enabled. The bundled `.htaccess` handles clean URLs, the 404 page, caching and compression.

### 4.6 Sign in to the admin panel

Open <http://localhost:8000/admin/login.php>.

| Role | Username | Password (seeded demo) | Can manage |
| --- | --- | --- | --- |
| Super Admin | `admin` | `BigPicture#Admin2026!` | Everything, including settings and user access |
| Editor | `editor` | `BigPicture#Editor2026!` | Episodes, chapters, sources, explainers, categories, announcements, social links, messages, subscribers |
| Shop Manager | `shop` | `BigPicture#Shop2026!` | Products, orders (demo) |

> **Change every seeded password before the site is reachable from the internet.** Sign in → **My account** → Password. Emails and usernames are also demo values (the seeded email addresses use reserved `.example` domains).

You can also generate a fresh hash from the CLI:

```bash
php -r "echo password_hash('Your New Strong Passphrase', PASSWORD_DEFAULT), PHP_EOL;"
```

**Locking down a live install:** after creating your real super-admin account, delete the demo accounts from `admin_users` (`DELETE FROM admin_users WHERE username IN ('editor','shop');` and update `admin`), or simply change their passwords and emails.

---

## 5. Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `production` | `production`, `staging` or `development` |
| `APP_DEBUG` | `false` | Show PHP errors and details (never `true` in production) |
| `APP_URL` | `http://localhost:8000` | Base URL without trailing slash; used for canonicals, assets, emails, redirects |
| `APP_TIMEZONE` | `Africa/Nairobi` | PHP timezone |
| `APP_KEY` | dev placeholder | Application key (generate a 64-char random value) |
| `APP_FORCE_HTTPS` | `false` | 301 redirect HTTP → HTTPS when not localhost |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | local defaults | Database connection |
| `MAIL_FROM_EMAIL`, `MAIL_FROM_NAME`, `MAIL_REPLY_TO` | `.example` values | Reserved for transactional email |
| `SESSION_NAME` | `tbp_session` | Session cookie name |
| `LOGIN_MAX_ATTEMPTS` | `5` | Failed logins per IP/username before lockout |
| `LOGIN_LOCKOUT_MINUTES` | `15` | Lockout window |
| `ADMIN_IDLE_MINUTES` | `120` | Admin session inactivity timeout |
| `TRUSTED_PROXIES` | empty | Comma-separated proxy IPs when behind Cloudflare/load balancer |

Real environment variables take precedence over `.env`; `.env` takes precedence over the built-in defaults.

---

## 6. Database overview

| Table | Purpose |
| --- | --- |
| `users` | Reserved for future public accounts (not used in this build) |
| `admin_users` | Admin accounts: username, email, `password_hash` (bcrypt/Argon2), name, role, last_login |
| `admin_login_attempts` | Login throttling log (IP hash, username, success flag, timestamp) |
| `categories` | Episode categories (name, slug, description, accent colour, order) |
| `episodes` | Documentaries: number, title, slug, descriptions, summary, body, duration, publish date, video URL/provider (`youtube`, `vimeo`, `self` — including uploaded files under `assets/uploads/videos/`), thumbnail, featured flag, status, AI disclosure, credits, SEO fields |
| `episode_chapters` | Chapters per episode (start seconds, title, summary) |
| `episode_sources` | Numbered sources per episode (title, publisher, URL, order) |
| `article_categories` | Explainer types (Country Guides, Timelines, Maps & Data, Glossary, How It Works) |
| `articles` | Explainers: author, title, slug, excerpt, sanitized HTML content, reading time, featured image, publish date, status, is_featured, SEO fields |
| `products` | Merchandise: category, name, slug, descriptions, price, compare-at price, SKU, sizes, badge, featured, stock, status, SEO fields |
| `product_images` | Gallery images per product (path, alt text, order) |
| `orders` + `order_items` | Demo orders created by checkout (prices re-computed server-side, stock decremented in a transaction) |
| `newsletter_subscribers` | Email, source, status (`subscribed`/`unsubscribed`), IP hash |
| `contact_messages` | Contact form inbox with topic, subject, message, status, IP hash |
| `support_donations` | Demo pledge records (status `demo_recorded`, no payment data) |
| `social_links` | Platform, label, handle, URL, icon key, followers label, order, active |
| `announcements` | Site-wide notices: title, message, category, display type (`bar`/`banner`/`popup`), tone, optional link, start/end window, priority, dismissible flag, status (`draft`/`published`), creator |
| `site_settings` | Key/value editable settings (brand, hero copy, emails, currency, shipping, social URLs, OG image, verification) |

All tables use `utf8mb4`, InnoDB and foreign keys where relevant. Unique slugs prevent duplicate URLs.

---

## 7. Admin panel guide

- **Access control:** each page calls `require_admin([...roles])` or checks `admin_can($capability)`. The capability matrix lives in `includes/auth.php` and mirrors the sidebar in `admin/includes/header.php`.
- **Passwords:** stored with `password_hash(PASSWORD_DEFAULT)`; verified with `password_verify`; rehashed on login when the cost changes; password change requires the current password and rotates the session + CSRF token.
- **Login throttling:** failed attempts are recorded in `admin_login_attempts` keyed by HMAC-SHA256 of the client IP (using `APP_KEY`) and the submitted username; lockout after `LOGIN_MAX_ATTEMPTS` within `LOGIN_LOCKOUT_MINUTES`.
- **Sessions:** HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, `session_regenerate_id` on login, idle timeout.
- **CSRF:** every state-changing form carries `csrf_field()` and is verified with `hash_equals`. Expired tokens produce a styled 419 page (or an inline error for handlers that redirect).
- **Uploads:** images are JPEG/PNG/WebP only, verified with `finfo` + `getimagesize`, 3 MB limit, stored under `assets/uploads/YYYY/MM/`. Episode videos are MP4/M4V/WebM/OGV/MOV, verified with `finfo` (the client-supplied type is never trusted; the stored extension comes from the detected MIME), random filenames, stored under `assets/uploads/videos/YYYY/MM/`, capped by `uploads.video_max_bytes` (1 GB default, `UPLOAD_VIDEO_MAX_MB`) and by PHP's `upload_max_filesize` / `post_max_size`. PHP execution is disabled in `assets/uploads/` by `.htaccess`, and the dev router streams video with HTTP range support.
- **Episode video uploads:** in **Admin → Episodes → Video source**, pick a file with *Upload a video from your computer* and save — the episode page plays it in the built-in HTML5 player with your thumbnail as poster, and `VideoObject` structured data points at the uploaded file. Uploading a new file replaces (and deletes) the previous upload; ticking *Remove uploaded video* reverts to the URL field or the placeholder player. A YouTube/Vimeo/direct URL still works as before and is used whenever no file is uploaded. When a video file is selected the form posts over XHR: a floating progress panel shows percentage, transferred size and speed with a processing state while the server saves, Save buttons are disabled during the upload, and validation errors return inline as JSON without losing the form (without JavaScript the form still submits normally, just without the progress bar).
- **Slug helper:** typing a title fills the slug until you edit the slug manually; duplicates are resolved automatically.
- **HTML body fields:** run through a DOM allowlist sanitizer (headings, paragraphs, lists, links with safe schemes, quotes, emphasis, tables, code, images) before saving.
- **CSV export:** BOM + escaped fields, and cells beginning with `=`, `+`, `-`, `@`, tab or carriage return are neutralised to prevent spreadsheet formula injection.

To add a new admin user, insert a row via your database client or a one-off PHP script using `password_hash()` — there is intentionally no self-service user creation screen in this build.

---

## 8. Design system

- **Palette:** midnight navy `#091219` (surfaces `#0B1620`–`#132838`), gold `#EEB945` (bright `#F6CF74`, deep `#C8952B`), white `#F5F7F6`, slate `#9DB1B6`.
- **Type:** Manrope (700–800) for headlines, Inter (400–600) for body, loaded from Google Fonts with `display=swap` and preconnect.
- **Texture:** original contour-map SVG (`assets/img/site/hero-map.svg`) reused in the hero, page headers, newsletter band and footer; animated drift and soft gold glows in the hero; subtle grid and grain overlays.
- **Components:** buttons, pills, chips, cards (episode, article, product, category, trust, tier, channel), accordions, FAQ `<details>`, forms, alerts, toasts, pagination, breadcrumbs, prose styles.
- **Motion:** scroll reveals via `IntersectionObserver` with staggered delays, hover lifts, animated hero map, live dot, toast enter/exit. Everything respects `prefers-reduced-motion`; content is still visible if JavaScript is disabled.
- **Accessibility:** skip link, semantic landmarks, one `h1` per page, visible focus styles, `aria-expanded`/`aria-controls` on the nav toggle, labels on every field, `aria-live` regions for flash messages and toasts, minimum 4.5:1 text contrast for body copy.
- **No intrusive popups:** the only overlays are toasts, the mobile nav sheet, the admin drawer and an optional announcement popup that an admin explicitly publishes. Announcements are managed in **Admin → Announcements** and shown one per slot (notification bar, banner, popup) — the highest-priority live one wins. The bar and banner are dismissible and stay hidden for that visitor; the popup can be dismissed (unless marked non-dismissible, in which case it returns on the next page view), closes on Escape or backdrop click, traps focus while open, and is never auto-played. The old **Site settings → Announcement** field remains only as a fallback bar when no announcement is live.

---

## 9. SEO implementation

- Server-rendered HTML with unique `<title>`, meta description, canonical URL, robots directive, Open Graph and Twitter card tags per page (see `includes/header.php` and each page’s `$page` array).
- **Structured data (JSON-LD):** `Organization` + `WebSite` site-wide; `BreadcrumbList` on inner pages; `CollectionPage` + `ItemList` on libraries; `VideoObject` on documentaries; `Article` on explainers; `Product` + `Offer` (with shipping and return policy) on products; `FAQPage` on About, Support and Contact; `SearchResultsPage` on search.
- **Titles/descriptions** for episodes, articles and products use per-record SEO fields, falling back to the content fields when blank.
- **Sitemap:** `/sitemap.xml` (via `sitemap.php`) lists core pages, category archives, published episodes, explainers and active products with `lastmod`.
- **robots.txt:** blocks `/admin/`, `/cart`, `/checkout`, `/search`, `?q=` and `/api/`; references the sitemap (update the host).
- **Clean URLs + 301s:** `.htaccess` includes commented, ready-to-adapt redirect rules (HTTPS, www, legacy paths, `.php` → clean URL). Details and more examples are in [docs/SEO-CHECKLIST.md](docs/SEO-CHECKLIST.md).
- **404:** real 404 status with `noindex`, search form and helpful links.
- **Images:** SVG artwork scales to any size; PNG/OG images are optimised; every content image has descriptive `alt` text; above-the-fold images use `fetchpriority="high"`; everything else is `loading="lazy" decoding="async"` with explicit dimensions.
- **Semantics:** header/nav/main/article/section/aside/footer landmarks, ordered heading hierarchy, descriptive internal links, breadcrumbs.

---

## 10. Demo features and placeholders (read before launch)

Everything below is intentionally a working preview and is labelled in the interface:

| Feature | Current behaviour | To go live |
| --- | --- | --- |
| **Donation form** (`/support`) | Validates and stores a `demo_recorded` pledge in `support_donations`; shows a success flash; no money moves | Connect Stripe Payment Links / Checkout, PayPal or a donation platform; keep card data off your server |
| **Memberships** | Tier cards pre-fill the demo form via JS | Replace buttons with real membership URLs or checkout sessions |
| **Merch checkout** (`/cart`, `/checkout`) | Cart lives in `localStorage`; checkout re-validates products, sizes, stock and prices server-side, creates a demo order (`payment_status = demo_unpaid`), decrements stock, shows a confirmation | Integrate a PCI-compliant provider (Stripe Checkout, PayPal, Shopify Buy Button) and mark orders paid via webhook |
| **Patreon / Buy Me a Coffee** | Placeholder links from settings | Set the real URLs in **Admin → Site settings** |
| **Newsletter** | Stores subscribers in `newsletter_subscribers`; AJAX feedback inline | Connect an ESP (Mailchimp, Buttondown, ConvertKit, Brevo) or send via SMTP cron |
| **Video embeds** | Documentaries show a labelled poster with “Video embed placeholder” | Add a YouTube (converted to `youtube-nocookie.com`), Vimeo or MP4 URL in **Admin → Episodes → Video source** |
| **Social links** | Placeholder profile URLs | Replace in **Admin → Social links** |
| **Social embeds** | Labelled placeholder cards on `/community` (no third-party scripts) | Add official platform embeds/scripts and update the CSP in `includes/bootstrap.php` |
| **About / legal / policy pages** | Detailed, realistic policies written for a launch build | Have counsel review before publishing; update contact addresses |
| **Email addresses** | `.example` domains | Update in **Admin → Site settings** |
| **robots.txt sitemap host** | `https://thebigpicture.example/sitemap.xml` | Replace with your live domain |
| **Contact form** | Stores in `contact_messages` + shows confirmation; no email is sent | Add SMTP/`mail()` notification to the editorial inbox or an external form service |
| **Images** | Original generated SVG/PNG illustrations | Swap in real film stills/product photos via admin uploads |

---

## 11. Connecting real services

### Payments (merchandise)

1. Create products in your payment provider (e.g. Stripe Products/Prices) and map them by SKU to `products.sku`.
2. Replace the demo “Place demo order” step in `checkout.php` with a redirect to your provider’s hosted checkout (pass line items created **server-side** from the validated cart, never from client prices).
3. Add a webhook endpoint (e.g. `api/stripe-webhook.php`) that verifies the signature and updates `orders.status` / `orders.payment_status`.
4. Keep the demo cart UI — it already posts `product_id`, `quantity`, `size` only; prices are always recalculated on the server.

### Donations & memberships

- Replace the demo form action in `support.php` with hosted payment links, or create a Checkout Session on the server and redirect. Keep recording a row in `support_donations` only after the provider confirms payment.
- Store provider references in your own table or extend `support_donations` with a payment reference column.

### Newsletter

- Keep `newsletter_subscribe` as the single entry point. Inside `newsletter-subscribe.php`, after the database upsert, forward the email to your ESP API (store the API key in `.env`, never in the database or code).
- Add double opt-in if your jurisdiction requires it, and a one-click unsubscribe endpoint that sets `status = 'unsubscribed'`.

### Transactional email

- `config('mail')` already holds from/reply-to values. Wire PHPMailer (via Composer) or your host’s SMTP into `contact.php` and `checkout.php` confirmations, or use a relay (Postmark, SES, Brevo).
- Until then, the admin **Messages** screen is the inbox.

### Video

- Paste a YouTube or Vimeo page URL into **Admin → Episodes → Video source**. YouTube watch/short links are converted to `https://www.youtube-nocookie.com/embed/{id}`; Vimeo to `https://player.vimeo.com/video/{id}`. Direct `.mp4/.webm/.m3u8` URLs render a native `<video>` element with the episode poster.
- If you embed other domains, extend `frame-src` in the CSP in `includes/bootstrap.php` and `media-src` for self-hosted video/CDN.

### Search

- Current search is a grouped `LIKE` query over episodes, explainers and products plus a static page index. For larger libraries, add FULLTEXT indexes (InnoDB supports them in MySQL 5.7+/MariaDB 10.0+) and switch `episode_filter_sql`/`article_filter_sql`/`product_filter_sql`, or connect an external search service.

### Analytics & consent

- No analytics or tracking is installed. If you add privacy-friendly analytics (e.g. Plausible, Matomo, Umami), add its script/domain to the CSP, disclose it in the privacy and cookie policies, and use a consent mechanism if required in your market.

### PWA

- `manifest.webmanifest` and `sw.js` are registered automatically by `main.js` on secure contexts (`https://` or `localhost`).
- The service worker never caches admin, cart, checkout, search or API traffic and uses network-first for HTML, so content stays fresh.
- Bump `CACHE_VERSION` in `sw.js` when you change the precache list.

---

## 12. Security summary

- PDO with native prepared statements everywhere; `ATTR_EMULATE_PREPARES = false`; `ERRMODE_EXCEPTION`.
- Output escaped with `e()` (`htmlspecialchars` with `ENT_QUOTES`) at every echo; JSON-LD encoded with safe flags.
- CSRF tokens (`random_bytes` + `hash_equals`) on all POST forms; session-bound.
- Password hashing (`password_hash`/`password_verify`), login throttling, idle timeout, session hardening, session regeneration on login and password change.
- Role-based access control on every admin page; 403 page for unauthorised roles.
- Content-Security-Policy with per-request nonce for JSON-LD, plus `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy` and HSTS on HTTPS.
- Safe uploads (images and videos validated server-side with `finfo`, random names, size caps, `nosniff`), private directory `.htaccess` denies, PHP execution disabled in `assets/uploads/`.
- Honeypot fields on public forms, plus a 20-second rate limit on the contact form.
- HTML body sanitizer for admin-entered rich text (DOM allowlist; strips scripts, event handlers and unsafe URLs).
- CSV export formula-injection protection.
- Checkout totals and stock are computed server-side inside a transaction with row locks (`SELECT … FOR UPDATE`).
- Error details are logged to `storage/logs/php-error.log`, never displayed when `APP_DEBUG=false`.

Full checklist: [docs/SECURITY-CHECKLIST.md](docs/SECURITY-CHECKLIST.md).

---

## 13. Launch checklist (summary)

1. Replace `APP_URL`, `APP_KEY`, database credentials and email addresses; `APP_DEBUG=false`, `APP_ENV=production`, `APP_FORCE_HTTPS=true`.
2. Import `schema.sql` + `seed.sql`; change all demo admin passwords; delete unused demo accounts.
3. Update **Admin → Site settings** (emails, social URLs, Patreon/BMC, currency, shipping) and review the seeded **Admin → Announcements** entries (publish, schedule or delete them).
4. Update **Admin → Social links** with real profiles; add real video URLs to episodes.
5. Replace `https://thebigpicture.example` in `robots.txt`, verify `/sitemap.xml` shows your domain.
6. Enforce HTTPS + canonical host in `.htaccess`; submit the sitemap to Google Search Console and Bing Webmaster Tools.
7. Test the contact form, newsletter, demo checkout, admin CRUD and CSV export on the live server.
8. Review privacy/terms/cookie policies with counsel; replace demo content with final editorial.
9. Set up backups (database + `assets/uploads/`) and uptime monitoring.
10. Work through [docs/SEO-CHECKLIST.md](docs/SEO-CHECKLIST.md) and [docs/SECURITY-CHECKLIST.md](docs/SECURITY-CHECKLIST.md).

---

## 14. Maintenance notes

- **Logs:** `storage/logs/php-error.log` (make the folder writable by PHP; never inside the web root if you can avoid it, or rely on the included `.htaccess` deny).
- **Uploads:** back up `assets/uploads/` (including `assets/uploads/videos/`) and `database/` on the same schedule. Uploaded files are not stored in the database. Video uploads need generous PHP limits (`upload_max_filesize`, `post_max_size`, `max_execution_time`, `max_input_time`) and, on Nginx, `client_max_body_size` — see [docs/DEPLOYMENT-CHECKLIST.md](docs/DEPLOYMENT-CHECKLIST.md).
- **Updates:** keep PHP, MySQL/MariaDB and the OS patched; review admin accounts quarterly.
- **Migrations:** schema changes should be applied to staging first; `schema.sql` is destructive by design.
- **Cache busting:** `asset()` appends `?v=<mtime>` automatically, so browsers pick up CSS/JS/image changes on the next request. Bump `CACHE_VERSION` in `sw.js` for the service-worker precache.
- **Adding pages:** create `page.php` at the root using the `$page` array + `includes/header.php` / `includes/footer.php` pattern, then add the slug to the whitelist in `router.php`, to the `.htaccess` pretty-URL rule (it is automatic for top-level names), to `sitemap.php` core pages and to `search.php` static pages if it should be searchable.

---

## 15. Credits & licensing

- Design, code, copy and all original SVG/PNG artwork were produced for this project. Product visuals and film key art are original illustrations, not photographs.
- Fonts: Manrope and Inter via Google Fonts (SIL Open Font License).
- Social icons are inline SVG paths drawn for this project.
- Replace the seeded brand copy with your own final editorial, and have legal policies reviewed before publication.
