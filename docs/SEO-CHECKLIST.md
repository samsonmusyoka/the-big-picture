# SEO Launch Checklist — The Big Picture

Everything marked **✅ built in** ships with the code. Items marked **☐ you** must be done on the live domain.

---

## 1. Domain, HTTPS & canonical host

- ☐ Choose one canonical host (`https://thebigpicture.example` or `https://www.…`) and set `APP_URL` to it with no trailing slash.
- ☐ Enforce HTTPS and the canonical host with 301 redirects in `.htaccess` (uncomment and edit the host rules at the top of section 1).
- ☐ Update every occurrence of the placeholder domain `thebigpicture.example`:
  - `Sitemap:` line in [robots.txt](../robots.txt)
  - `APP_URL`, `MAIL_FROM_EMAIL`, `MAIL_REPLY_TO` in `.env`
  - **Admin → Site settings** (contact/business/corrections/press/support emails, Patreon and Buy Me a Coffee URLs, default OG image)
- ☐ Confirm `http://` → `https://` responds with a single 301 hop (no redirect chains).
- ☐ Confirm `www` → non-`www` (or the reverse) is a single 301.

## 2. Indexing & crawler access

- ✅ `robots.txt` allows public pages and disallows `/admin/`, `/cart`, `/checkout`, `/search`, `/api/` and `?q=` result pages.
- ✅ `/sitemap.xml` is generated dynamically from the database (`sitemap.php`) with core pages, category archives, published episodes, explainers and active products, including `lastmod` dates.
- ✅ Search, cart, checkout and 404 pages send `noindex`.
- ✅ Admin pages send `noindex, nofollow`.
- ☐ Open `https://YOUR-DOMAIN/sitemap.xml` and confirm URLs use the live domain and return 200.
- ☐ Submit the sitemap in **Google Search Console** and **Bing Webmaster Tools**; verify the property.
- ☐ Set `google_site_verification` in **Admin → Site settings** if you use the HTML-tag verification method.
- ☐ Check **Pages → Not indexed** in Search Console after 1–2 weeks and fix any crawl anomalies.
- ☐ Check for accidental `noindex` in production (view source on Home, a documentary, an explainer and a product).

## 3. Metadata & social sharing

- ✅ Unique `<title>` and meta description per page (episodes, explainers and products have dedicated SEO fields with sensible fallbacks).
- ✅ Canonical URL on every page; Open Graph (`og:title`, `og:description`, `og:url`, `og:image`, `og:image:alt`, `og:type`, `og:site_name`, `og:locale`; article timestamps/section/tags on content) and Twitter `summary_large_image` cards.
- ✅ Theme colour, favicons (SVG + PNG), Apple touch icon, web manifest.
- ✅ Default OG image `assets/img/site/og-default.png` (1200×630) drawn from the brand system.
- ☐ Set a custom `default_og_image` in **Admin → Site settings** if you prefer a different share image (1200×630 PNG/JPG recommended; it must be publicly reachable).
- ☐ Per-episode / per-article / per-product OG images use their artwork; if you upload real photos, use at least 1200×630 and keep file sizes reasonable.
- ☐ Test three URLs (home, one documentary, one article) in the X Card Validator, Facebook Sharing Debugger and LinkedIn Post Inspector after launch.
- ☐ Confirm `og:image` URLs are absolute (`https://…`) and return 200 without a login.

## 4. Structured data (JSON-LD)

Built into the templates (rendered server-side with a CSP nonce):

| Schema | Where |
| --- | --- |
| `Organization` (`@id /#organization`) | Every public page |
| `WebSite` (`@id /#website`, SearchAction) | Every public page |
| `BreadcrumbList` | Documentaries, explainers, products, cart, checkout, search, contact, legal pages, community |
| `CollectionPage` + `ItemList` | Documentaries library, Explainers library |
| `VideoObject` | Every documentary (`/documentary/{slug}`) |
| `Article` (headline, author, dates, publisher, mainEntityOfPage) | Every explainer (`/article/{slug}`) |
| `Product` + `Offer` (price, currency, availability, SKU, brand, shipping and return policy) | Every product (`/product/{slug}`) |
| `FAQPage` | About, Support, Contact |
| `SearchResultsPage` | Search |

- ☐ Validate representative URLs in the [Schema Markup Validator](https://validator.schema.org/) and Google’s **Rich Results Test**.
- ☐ After going live with real video URLs, request indexing for documentaries and confirm the **Video** enhancement is detected in Search Console.
- ☐ For products, ensure `price`, currency and availability in the database match what you will actually sell (Rich Results for merchants depends on accurate offer data).
- ☐ If you add review/rating data later, add `AggregateRating` only when genuine reviews exist — never invent ratings.

## 5. Content & on-page SEO

- ✅ Clean, hyphenated, lowercase slugs stored in the database; unique across episodes, articles and products.
- ✅ One `h1` per page; logical `h2`/`h3` hierarchy in content, cards and asides.
- ✅ Descriptive `alt` text on thumbnails, product images, illustrations and OG images; decorative images use empty `alt`.
- ✅ Descriptive internal links (cards, related content, breadcrumbs, category pages, cross-links inside articles).
- ✅ Realistic content in the seed: 12 documentaries, 16 explainers, 7 products, 7 legal/policy pages, FAQ sections.
- ☐ Write unique titles (≤ ~60 characters) and descriptions (~150–160 characters) for your live content; the seeded copy is realistic but should be reviewed by the editor.
- ☐ Keep episode/explainer publish dates accurate; `article:published_time` and `lastmod` derive from them.
- ☐ Add internal links from each new explainer to at least two related explainers, one documentary and one category page.
- ☐ Prefer specific anchor text (“the Suez Canal timeline”), not “click here”.
- ☐ Refresh flagship explainers annually; update the **Updated** date and `lastmod` follows automatically.

## 6. Images & performance

- ✅ SVG artwork (vector) for all key art, explainer illustrations, product art, logo and hero map; PNG only for favicons, PWA icons and the OG image.
- ✅ Explicit `width`/`height` on content images to prevent layout shift; `loading="lazy" decoding="async"` below the fold; `fetchpriority="high"` on the hero image.
- ✅ Fonts loaded with `display=swap` and `preconnect`.
- ✅ CSS and JS are small, hand-written, cache-busted via `?v=<mtime>` and cached long-term by `.htaccess`; gzip/deflate enabled.
- ☐ Measure Core Web Vitals with PageSpeed Insights on mobile for home, a documentary and an article; aim for LCP < 2.5 s, CLS < 0.1, INP < 200 ms.
- ☐ If you upload real photos, export them at the display size (e.g. 1280×720 for key art, 1000×1000 for products), as JPEG/WebP under 300 KB. The admin accepts JPEG/PNG/WebP up to 3 MB (JPG/WebP preferred for photos; SVG uploads are intentionally not allowed).
- ☐ Serve static assets through a CDN if your audience is global; keep HTML origin-rendered.
- ☐ Review whether Google Fonts adds latency in your key markets; self-hosting the two font families is a valid optimisation.

## 7. Clean URLs & 301 redirect examples

`.htaccess` rewrites:

| Request | Served by |
| --- | --- |
| `/documentary/{slug}` | `documentary.php?slug={slug}` |
| `/article/{slug}` | `article.php?slug={slug}` |
| `/product/{slug}` | `product.php?slug={slug}` |
| `/category/{slug}` | `documentaries.php?category={slug}` |
| `/explainers/category/{slug}` | `explainers.php?type={slug}` |
| `/sitemap.xml` | `sitemap.php` |
| `/about`, `/documentaries`, `/explainers`, `/support`, `/merch`, `/community`, `/search`, `/contact`, legal pages | `{name}.php` |
| `/admin` | `admin/index.php` |

Commented 301 templates are waiting in `.htaccess` (section 1). Uncomment and adapt the ones you need. Common patterns:

```apache
# Force HTTPS
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]

# Strip www (or invert to force www)
RewriteCond %{HTTP_HOST} ^www\.(.+)$ [NC]
RewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]

# Old flat .php URLs → clean URLs
RewriteRule ^index\.php$ / [R=301,L]
RewriteRule ^episodes/?$ /documentaries [R=301,L,NC]
RewriteRule ^documentaries\.php$ /documentaries [R=301,L,NC]
RewriteRule ^about\.php$ /about [R=301,L,NC]
RewriteRule ^contact\.php$ /contact [R=301,L,NC]

# Old site structures → new content types
RewriteRule ^videos/([A-Za-z0-9-]+)/?$ /documentary/$1 [R=301,L,NC]
RewriteRule ^blog/([A-Za-z0-9-]+)/?$ /article/$1 [R=301,L,NC]
RewriteRule ^shop/([A-Za-z0-9-]+)/?$ /product/$1 [R=301,L,NC]

# Retired explainer → closest live page
RewriteRule ^article/old-slug$ /explainers [R=301,L,NC]
```

**Rules of thumb**

- One hop only: redirect straight to the final URL, never chain redirects.
- Keep old slugs redirecting for at least a year after a rename; add a rule whenever you change a slug in the admin.
- Never redirect to a 404 or to the home page for unrelated content — map to the closest equivalent or return a real 404.
- Use 302 only for temporary moves (maintenance, campaign URLs); everything structural is 301.
- Verify after deploy: `curl -sI https://YOUR-DOMAIN/OLD-PATH | head -n 5`.

Also listed for removal or replacement:
- The seeded demo entries in **Admin → Announcements** (the bar, scheduled popup and draft banner) and the legacy `announcement` fallback text in **Admin → Site settings** — publish only real notices, and set an end date so temporary messages expire on their own.
- Placeholder social URLs, Patreon and Buy Me a Coffee links.

## 8. Post-launch monitoring

- ☐ Search Console: Coverage, Enhancements (Video, Breadcrumbs, FAQ, Product), Core Web Vitals, Sitemaps.
- ☐ Bing Webmaster Tools: sitemap submission and crawl errors.
- ☐ Weekly spot check that `/sitemap.xml` includes newly published episodes/explainers (it is generated on request from published rows only).
- ☐ After renaming any slug, add the 301 rule and update internal links.
- ☐ Track 404s in server logs (Googlebot hitting old URLs is the usual source) and redirect the valuable ones.
- ☐ Keep an editorial log of major corrections; link corrected pieces from the corrections policy note where relevant.
- ☐ Re-run a PageSpeed/Lighthouse audit after large content or design changes.
