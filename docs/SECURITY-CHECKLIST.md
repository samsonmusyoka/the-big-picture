# Security Checklist — The Big Picture

Use this checklist before launch, after any infrastructure change, and at least quarterly. Items marked **✅ built in** are implemented in the codebase; items marked **☐ you** require action on your server or in your processes.

---

## 1. Configuration & secrets

- ☐ `APP_ENV=production`, `APP_DEBUG=false` — verify no stack traces or PHP notices appear on errors.
- ☐ `APP_KEY` set to a unique 64-character random value (`php -r "echo bin2hex(random_bytes(32));"`). It feeds the HMAC used for IP hashing and must not be the default.
- ☐ `APP_FORCE_HTTPS=true` and a valid TLS certificate (Let's Encrypt or host-managed). HSTS is sent automatically on HTTPS.
- ☐ `.env` (or `config.php` if using the array style) contains real credentials, is excluded from git, and is not readable through the web (`/.env` and `/config.php` return 403/404 — test this).
- ☐ Database user is least-privilege (`SELECT, INSERT, UPDATE, DELETE` on the application schema only), not `root`, and reachable only from the app server.
- ☐ Database password is long and unique; stored in a password manager.
- ☐ `TRUSTED_PROXIES` is set **only** if the app runs behind a known reverse proxy/load balancer; otherwise leave empty so `X-Forwarded-For` cannot be spoofed.
- ☐ Staging uses completely separate credentials and data from production.

## 2. Admin accounts & authentication

- ✅ Passwords stored with `password_hash(PASSWORD_DEFAULT)`; verified with `password_verify`; rehashed on login when needed.
- ✅ Login throttling by hashed IP + username; lockout after `LOGIN_MAX_ATTEMPTS` within `LOGIN_LOCKOUT_MINUTES`.
- ✅ Session hardened: HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode, cookies only, regenerated on login and password change.
- ✅ Idle timeout (`ADMIN_IDLE_MINUTES`); logout is POST + CSRF.
- ✅ Password change requires the current password and enforces minimum length/variety.
- ✅ Role-based access checks on every admin page (`super_admin`, `editor`, `shop_manager`).
- ☐ **Change all three seeded demo passwords** (`admin`, `editor`, `shop`) or delete the demo accounts you do not need.
- ☐ Replace the seeded `.example` email addresses with real mailboxes you control.
- ☐ Create a personal super-admin account, then remove or rename the default `admin` username.
- ☐ Enable MFA at the hosting/reverse-proxy level if available (e.g. Cloudflare Access, HTTP Basic gate on `/admin/`); the app itself has no TOTP layer.
- ☐ Restrict `/admin/` by IP or VPN where practical, or add an extra web-server gate.
- ☐ Review `admin_users` and `admin_login_attempts` periodically for unexpected accounts or brute-force patterns.

## 3. Request forgery & input handling

- ✅ CSRF token on every state-changing form (`csrf_field()` + `verify_csrf()` with `hash_equals`); tokens rotate after login and password change.
- ✅ All output escaped with `e()`; JSON-LD encoded with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
- ✅ All queries use PDO prepared statements with native prepares (`ATTR_EMULATE_PREPARES=false`).
- ✅ Admin rich-text content sanitized through a DOM allowlist before storage.
- ✅ Image uploads restricted to JPEG/PNG/WebP, verified by `finfo` + `getimagesize`, 3 MB cap, random names, stored under `assets/uploads/YYYY/MM/`.
- ✅ Episode video uploads restricted to MP4/M4V/WebM/OGV/MOV: extension allowlist, MIME verified with `finfo` (client-supplied type ignored, stored extension comes from the detected MIME), size capped by config and PHP limits, random names, stored under `assets/uploads/videos/YYYY/MM/` where `.htaccess` denies script execution.
- ✅ Honeypot fields on contact, newsletter, support and checkout forms; contact form has a 20-second rate limit per session.
- ✅ CSV export neutralises cells beginning with `=`, `+`, `-`, `@`, tab or carriage return.
- ☐ Test the contact and newsletter forms from a phone/incognito window on the live domain.
- ☐ Consider a web-server or CDN rate limit on `/contact`, `/newsletter-subscribe`, `/support-donation.php`, `/checkout` and `/admin/login.php` (e.g. `limit_req` in Nginx, mod_evasive, Cloudflare WAF).

## 4. Headers, CSP & transport

- ✅ `Content-Security-Policy` with nonce for JSON-LD (`script-src 'self' 'nonce-…'`), `object-src 'none'`, `frame-ancestors 'self'`, `base-uri 'self'`, `form-action 'self'`.
- ✅ `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` disabling camera/mic/geolocation/payment/USB, `Cross-Origin-Opener-Policy: same-origin`.
- ✅ HSTS sent when HTTPS is detected.
- ✅ `frame-src` limited to `youtube-nocookie.com` and `player.vimeo.com`.
- ☐ After connecting any new third-party service (analytics, embeds, payments, fonts), update the CSP deliberately — never add `unsafe-inline` or `*`.
- ☐ Verify headers on the live server: `curl -I https://your-domain/` and check with <https://securityheaders.com>.
- ☐ Confirm `/.env`, `/config.php`, `/router.php`, `/database/schema.sql`, `/includes/functions.php`, `/storage/logs/php-error.log`, `/README.md` all return 403 or 404 (not file contents).
- ☐ Confirm `assets/uploads/` does not execute PHP (upload a `.php` file attempt through admin should be rejected for both images and videos; direct access to any `.php` under uploads must be denied, and `assets/uploads/.htaccess` must be present on the server).

## 5. Server & filesystem

- ✅ Private folders (`includes/`, `database/`, `storage/`, `docs/`) contain deny-all `.htaccess`; root `.htaccess` blocks them via rewrite too.
- ✅ `Options -Indexes`; directory listing off.
- ☐ On Nginx, replicate the deny rules and clean-URL rewrites (see [DEPLOYMENT-CHECKLIST.md](DEPLOYMENT-CHECKLIST.md)).
- ☐ File permissions: directories `755`, files `644`, `storage/logs` and `assets/uploads` writable by the PHP user only. Never `777`.
- ☐ Disable PHP execution in any other upload/cache directories at the server level.
- ☐ Disable unused PHP functions if your host allows (`exec`, `shell_exec`, `proc_open`, `popen`, `dl`, `show_source`) and turn off `allow_url_fopen`/`allow_url_include` if nothing needs them.
- ☐ Set `expose_php = Off`, `display_errors = Off`, `log_errors = On` in `php.ini`.
- ☐ Set `upload_max_filesize` ≥ 4M and `post_max_size` ≥ 5M so admin image uploads work; raise both (plus `max_execution_time`/`max_input_time` and the web-server body limit) only as far as needed for episode videos, and keep `upload_tmp_dir` on a disk with enough space.

## 6. Data protection & privacy

- ✅ No card data is ever collected, transmitted or stored. Checkout and donation forms explicitly state this and contain no card fields.
- ✅ Newsletter and contact tables store an HMAC hash of the IP (not the raw IP) for abuse handling.
- ✅ Order confirmations expose only the order number in the URL; order lookup requires the exact `TBP-YYYY-XXXXXX` number.
- ✅ No third-party analytics, trackers or ad pixels. Only Google Fonts and the external links you choose to include.
- ☐ Have privacy, cookie, terms and merchandise policies reviewed for your jurisdiction (GDPR/UK GDPR, CCPA/CPRA, Kenya DPA, etc.).
- ☐ Document a data-retention schedule: how long contact messages, demo orders, subscribers and login attempts are kept, and a process to erase a person's data on request.
- ☐ If you add email delivery or payments, update the privacy policy with the processors you use and sign their data-processing agreements.
- ☐ Add a data export/erasure procedure: e.g. `DELETE FROM newsletter_subscribers WHERE email = ?`, `DELETE FROM contact_messages WHERE email = ?`.

## 7. Backups & recovery

- ☐ Automated daily database dumps (`mysqldump --single-transaction`), retained off-server for at least 14–30 days.
- ☐ Weekly (or continuous) backup of `assets/uploads/` and any `.env` copy stored securely offline.
- ☐ Test a restore into a staging database at least once; document the steps.
- ☐ Store backups encrypted; never inside the web root.
- ☐ Keep at least one backup outside your hosting provider's account.

## 8. Monitoring & incident response

- ☐ Uptime monitor on `/` and `/admin/login.php` (expect 200).
- ☐ Alerting on `storage/logs/php-error.log` growth and on HTTP 5xx rates.
- ☐ Review failed-login spikes in `admin_login_attempts` (`WHERE success = 0 AND attempted_at >= NOW() - INTERVAL 1 DAY`).
- ☐ Written incident steps: rotate DB password and `APP_KEY`, force logout all admin sessions (`TRUNCATE TABLE admin_login_attempts` is not enough — sessions live server-side; delete session files or change `SESSION_NAME`), review admin activity, notify affected users where required.
- ☐ Keep PHP, MySQL/MariaDB, the web server and OS patched monthly; subscribe to security advisories for PHP and MariaDB.
- ☐ Review this checklist after every deployment and at least quarterly.

## 9. Pre-launch quick test script

Run these on the live host before announcing the site:

```bash
# 1. Secrets & private files must not be served
for p in /.env /config.php /router.php /README.md /database/seed.sql /includes/functions.php /storage/logs/php-error.log; do
  printf "%-36s %s\n" "$p" "$(curl -s -o /dev/null -w '%{http_code}' "https://YOUR-DOMAIN$p")"
done
# Expected: 403 or 404 for every path above

# 2. 404 handling
curl -s -o /dev/null -w '%{http_code}\n' https://YOUR-DOMAIN/this-page-does-not-exist   # 404

# 3. Security headers
curl -sI https://YOUR-DOMAIN/ | grep -iE 'content-security-policy|x-content-type|x-frame|referrer-policy|permissions-policy|strict-transport'

# 4. HTTP → HTTPS + canonical host redirects
curl -sI http://YOUR-DOMAIN/ | head -n 3   # 301 → https
curl -sI https://www.YOUR-DOMAIN/ | head -n 3   # 301 → apex (if that is your choice)

# 5. Admin requires authentication
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' https://YOUR-DOMAIN/admin/
# Expected: 302 to /admin/login.php
```

Also click through manually: sign in with a wrong password five times (lockout message appears), submit contact and newsletter forms, place a demo order, and export subscribers as CSV.
