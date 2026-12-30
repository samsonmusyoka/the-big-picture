# Deployment Checklist — The Big Picture

Covers shared hosting (cPanel/Plesk), a VPS (Ubuntu + Nginx + PHP-FPM + MariaDB) and the local/development workflow. Pick the path that matches your host.

---

## 0. Before you deploy

- ☐ Code reviewed and tested on staging with production-like settings (`APP_DEBUG=false`).
- ☐ `database/schema.sql` and `database/seed.sql` imported into the production database (or a clean schema + your real content).
- ☐ `.env` (or `config.php`) prepared with production values; never committed to git.
- ☐ `APP_URL` matches the exact public URL (scheme + host, no trailing slash).
- ☐ `APP_KEY` generated for production (not reused from staging).
- ☐ All demo admin passwords changed or demo accounts removed; real admin account created.
- ☐ Real emails, video URLs, social links, Patreon/BMC URLs set in the admin panel, and **Admin → Announcements** reviewed (replace or unpublish the seeded demo notices; the old **Site settings → Announcement** field is only a fallback bar when no announcement is live).
- ☐ If you will self-host episode videos, raise PHP upload limits (`upload_max_filesize`, `post_max_size`, `max_execution_time`, `max_input_time`), the web-server body limit (Nginx `client_max_body_size` / Apache `LimitRequestBody`) and `upload_tmp_dir` disk space; the PHP defaults (2M/8M) reject video uploads.
- ☐ `robots.txt` sitemap host updated to the production domain.
- ☐ Legal/policy pages reviewed and dated.

---

## 1. Hosting requirements

| Requirement | Minimum |
| --- | --- |
| PHP | 8.1+ (8.2/8.3/8.4 recommended) with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `dom`, `session` |
| Database | MySQL 8.0+ or MariaDB 10.6+ |
| Web server | Apache 2.4 / LiteSpeed with `mod_rewrite` (`.htaccess` bundled) **or** Nginx 1.18+ |
| TLS | Valid certificate (Let's Encrypt or host-managed) with auto-renewal |
| Disk | < 100 MB for the code and seed assets; allow room for uploads |

Not supported as-is: hosts that disable `.htaccess` **and** do not let you edit the Nginx config (clean URLs will 404), or hosts still on PHP 7.x.

---

## 2. Option A — Shared hosting / cPanel

1. **Upload files.** Zip the project locally (exclude `.env` if present) and upload/extract into `public_html` (or a subfolder).
2. **Create the database.** In cPanel → *MySQL Databases*: create a database and a user, add the user to the database with *All Privileges* (for import; tighten later if you wish).
3. **Import.** phpMyAdmin → select the database → *Import* `database/schema.sql`, then `database/seed.sql` (charset `utf-8`).
4. **Configure.** Create `.env` in the project root (File Manager → New File) with production values, or copy `config.example.php` over `config.php` and edit it.
   - If the site is in a subfolder, set `RewriteBase /subfolder/` in `.htaccess` and include the subfolder in `APP_URL`.
5. **Set permissions.** Files `644`, folders `755`; make `storage/logs/`, `storage/cache/` and `assets/uploads/` writable (`755` is usually enough on suPHP/PHP-FPM; `775` if needed — never `777`).
6. **PHP version & extensions.** In *MultiPHP Manager* select PHP 8.2+; in *MultiPHP INI Editor* enable `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`; set `display_errors = Off`, `upload_max_filesize = 2G`, `post_max_size = 2G`, `max_execution_time = 600`, `max_input_time = 600` (drop the size limits to `4M`/`5M` if you will only upload images).
7. **SSL.** Run *AutoSSL* / Let's Encrypt; enable *Force HTTPS Redirect* (or uncomment the HTTPS rules in `.htaccess`).
8. **Clean URLs check.** Visit `/about` (not `/about.php`), `/documentary/south-sudan-independent-but-at-peace`, `/admin/` and a bad URL (expect the styled 404).
9. **Cron (optional).** Schedule a daily DB backup script via cPanel Cron if your host does not include backups.

---

## 3. Option B — VPS (Ubuntu 22.04/24.04 + Nginx + PHP-FPM + MariaDB)

### 3.1 Packages

```bash
sudo apt update
sudo apt install -y nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-intl unzip
sudo mysql_secure_installation
```

(On 22.04, `php8.3` packages come from the ondrej/php PPA; Ubuntu's default PHP 8.1 also works.)

### 3.2 Database

```bash
sudo mysql -u root
```

```sql
CREATE DATABASE the_big_picture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tbp_user'@'localhost' IDENTIFIED BY 'long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON the_big_picture.* TO 'tbp_user'@'localhost';
-- Grant temporarily for the import, or import as root:
-- GRANT CREATE, ALTER, DROP, INDEX, REFERENCES ON the_big_picture.* TO 'tbp_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

```bash
sudo mysql the_big_picture < database/schema.sql
sudo mysql the_big_picture < database/seed.sql
```

### 3.3 Code & permissions

```bash
sudo mkdir -p /var/www/thebigpicture
sudo rsync -a --exclude .env --exclude .git ./ /var/www/thebigpicture/
cd /var/www/thebigpicture
sudo cp .env.example .env
sudo nano .env          # set APP_ENV=production, APP_DEBUG=false, APP_URL, APP_KEY, DB_*, APP_FORCE_HTTPS=true
sudo chown -R www-data:www-data /var/www/thebigpicture
sudo find /var/www/thebigpicture -type f -not -path "*/.git/*" -exec chmod 644 {} \;
sudo find /var/www/thebigpicture -type d -exec chmod 755 {} \;
sudo chmod -R 775 storage/logs storage/cache assets/uploads
sudo chmod 640 .env
```

### 3.4 Nginx server block

`.htaccess` is ignored by Nginx, so replicate the rewrites, denies and 404 handling:

```nginx
server {
    listen 80;
    server_name thebigpicture.example www.thebigpicture.example;
    return 301 https://thebigpicture.example$request_uri;
}

server {
    listen 443 ssl http2;
    server_name thebigpicture.example www.thebigpicture.example;

    root /var/www/thebigpicture;
    index index.php;
    charset utf-8;
    client_max_body_size 2g;          # episode video uploads; lower to 5m if images only

    ssl_certificate     /etc/letsencrypt/live/thebigpicture.example/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/thebigpicture.example/privkey.pem;

    # Security headers (PHP also sends these; harmless duplication)
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()" always;

    # Never serve private folders/files
    location ~ ^/(includes|database|storage|docs|api)(/|$) { return 404; }
    location ~ /\.(?!well-known) { return 404; }
    location = /config.php { return 404; }
    location = /router.php { return 404; }
    location = /README.md { return 404; }
    location ~ ^/assets/uploads/.*\.(php|phtml|phar|cgi|pl|py|sh)$ { return 404; }

    # Static assets: long cache (asset() adds ?v=mtime)
    location ~* \.(css|js|svg|png|jpe?g|webp|woff2)$ {
        expires 30d;
        add_header Cache-Control "public, max-age=2592000";
        access_log off;
        try_files $uri =404;
    }
    # Uploaded videos: served directly by Nginx with native HTTP range support.
    location ~* \.(mp4|m4v|webm|ogv|ogg|mov)$ {
        expires 30d;
        add_header Cache-Control "public, max-age=2592000";
        add_header X-Content-Type-Options "nosniff";
        try_files $uri =404;
    }
    location = /sw.js { add_header Cache-Control "no-cache, max-age=0, must-revalidate"; }
    location = /manifest.webmanifest { add_header Cache-Control "no-cache, max-age=0, must-revalidate"; }

    # Clean URLs
    location = /sitemap.xml { try_files /sitemap.php =404; }
    rewrite ^/documentary/([A-Za-z0-9-]+)/?$ /documentary.php?slug=$1 last;
    rewrite ^/article/([A-Za-z0-9-]+)/?$     /article.php?slug=$1 last;
    rewrite ^/product/([A-Za-z0-9-]+)/?$     /product.php?slug=$1 last;
    rewrite ^/category/([A-Za-z0-9-]+)/?$    /documentaries.php?category=$1 last;
    rewrite ^/explainers/category/([A-Za-z0-9-]+)/?$ /explainers.php?type=$1 last;
    rewrite ^/admin$ /admin/index.php last;
    rewrite ^/([A-Za-z0-9-]+)/?$ /$1.php last;

    error_page 404 /404.php;

    location / { try_files $uri $uri/ =404; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        # If sitemap.xml is rewritten to sitemap.php:
        # fastcgi_param SCRIPT_FILENAME $document_root/sitemap.php;  (handled by try_files above)
    }

    location ~ /\.ht { deny all; }
}
```

Notes:
- The generic `rewrite ^/([A-Za-z0-9-]+)/?$ /$1.php last;` maps `/about` → `about.php`. Make sure it does not rewrite `/sitemap.xml` (it contains a dot, so it is excluded) or real files (`try_files $uri $uri/ =404` runs first in `location /`, and rewrites at server level only apply if no location matches the original URI; test `/about`, `/documentaries`, `/documentary/{slug}`, `/admin/`, `/assets/css/style.css`, `/robots.txt`, `/sitemap.xml`, `/offline.html`, `/sw.js` after reload).
- If `/sitemap.xml` returns 404, replace the `location = /sitemap.xml` line with `rewrite ^/sitemap\.xml$ /sitemap.php last;` placed before the generic rewrite.
- If you prefer, you can use the bundled `router.php` as a fallback `try_files $uri /router.php?$query_string` — but the explicit rules above are faster.

Enable and reload:

```bash
sudo ln -s /etc/nginx/sites-available/thebigpicture /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### 3.5 TLS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d thebigpicture.example -d www.thebigpicture.example
```

Certbot installs a renewal timer automatically; verify with `sudo certbot renew --dry-run`.

### 3.6 Firewall & PHP tuning

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

`/etc/php/8.3/fpm/php.ini`: `expose_php = Off`, `display_errors = Off`, `log_errors = On`, `upload_max_filesize = 2G`, `post_max_size = 2G`, `max_execution_time = 600`, `max_input_time = 600`, `opcache.enable = 1`, `opcache.validate_timestamps = 1` (or 0 + reload FPM on deploy). Make sure `upload_tmp_dir` (often `/tmp`) has room for the largest video you expect — PHP buffers the whole upload there before the app moves it. Lower the size limits to `4M`/`5M` if the site only uploads images.

### 3.7 Backups (cron)

```bash
# /usr/local/bin/tbp-backup.sh
#!/usr/bin/env bash
set -euo pipefail
STAMP=$(date +%F-%H%M)
mkdir -p /var/backups/tbp
mysqldump --single-transaction --routines --triggers the_big_picture | gzip > "/var/backups/tbp/db-$STAMP.sql.gz"
tar -czf "/var/backups/tbp/uploads-$STAMP.tar.gz" -C /var/www/thebigpicture assets/uploads
find /var/backups/tbp -type f -mtime +21 -delete
```

```cron
15 3 * * * root /usr/local/bin/tbp-backup.sh
```

Copy backups off-server (object storage, rsync to another host) and test a restore.

---

## 4. Local / development workflow

```bash
cp .env.example .env            # APP_ENV=development, APP_DEBUG=true, APP_URL=http://localhost:8000, APP_FORCE_HTTPS=false
mysql -u root -e "CREATE DATABASE IF NOT EXISTS the_big_picture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root the_big_picture < database/schema.sql
mysql -u root the_big_picture < database/seed.sql
php -d upload_max_filesize=2G -d post_max_size=2G -S 127.0.0.1:8000 router.php
```

- `router.php` mirrors the `.htaccess` routes and blocks private folders on the built-in server.
- `router.php` also streams uploaded videos from `assets/uploads/videos/` through `includes/stream.php` so seeking works (PHP's built-in server ignores `Range` for static files). Apache/Nginx serve those files directly with range support.
- The service worker and clipboard features need a secure context: `http://localhost` and `http://127.0.0.1` qualify; other hosts need HTTPS.
- When pulling schema changes, re-run `schema.sql` (destructive) followed by `seed.sql` in development only.

---

## 5. Post-deployment verification

- ☐ Home page loads over HTTPS with no mixed-content warnings (browser console clean).
- ☐ `/about`, `/documentaries`, `/explainers`, `/support`, `/merch`, `/community`, `/search`, `/contact` return 200 and render correctly on mobile and desktop.
- ☐ A documentary URL (`/documentary/south-sudan-independent-but-at-peace`), an explainer (`/article/south-sudan-explained`) and a product (`/product/the-big-picture-t-shirt`) return 200 with correct meta and JSON-LD.
- ☐ Unknown URL shows the styled 404 with HTTP status 404.
- ☐ `/sitemap.xml` returns valid XML with the live domain; `/robots.txt` returns 200.
- ☐ `/manifest.webmanifest` and `/sw.js` return 200 with correct content types; the app is installable (Chrome DevTools → Application → Manifest/Service Workers).
- ☐ All seven legal pages load and their tables of contents work.
- ☐ Newsletter signup (AJAX inline message) creates a row in `newsletter_subscribers`.
- ☐ Contact form creates a row in `contact_messages` and shows the flash message.
- ☐ Demo pledge creates a `support_donations` row with status `demo_recorded`.
- ☐ Cart → checkout creates a demo order (`orders`, `order_items`), decrements stock, shows confirmation, and clears the cart badge.
- ☐ Admin login works for each role; unauthorised pages return 403; logout works; lockout appears after repeated wrong passwords.
- ☐ Admin CRUD: create/edit/delete an episode with chapter + source + thumbnail upload; create an explainer; edit a product with image; update order status; read and delete a message; export subscribers CSV; update settings.
- ☐ Uploaded images display and live under `assets/uploads/YYYY/MM/`.
- ☐ Episode video upload: upload an MP4 in **Admin → Episodes → Video source**, save, open the public episode page and confirm the film plays and seeks in the built-in player; the file lives under `assets/uploads/videos/YYYY/MM/`. If the upload fails with a size message, raise the PHP/web-server limits above.
- ☐ `storage/logs/php-error.log` has no new warnings/notices after the click-through.
- ☐ Security headers present and private paths return 403/404 (run the script in [SECURITY-CHECKLIST.md](SECURITY-CHECKLIST.md) §9).
- ☐ PageSpeed Insights mobile check on home, a documentary and an explainer.
- ☐ Uptime monitor and backup schedule confirmed.

---

## 6. Rollback plan

1. Keep the previous release in a timestamped folder (or tag in git) alongside the new one; switch the web root symlink or copy back.
2. Database: restore from the latest verified dump (`gunzip < db-YYYY-MM-DD.sql.gz | mysql the_big_picture`). Avoid schema-destructive changes in the same release as content changes.
3. Uploads: restore from the uploads archive if the release changed or removed files.
4. After rollback, purge the service-worker cache by bumping `CACHE_VERSION` (or leaving the previous `sw.js` in place) and inform the editor if content was lost.
