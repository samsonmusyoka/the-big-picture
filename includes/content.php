<?php
/**
 * Read-side data access for public pages. Every query uses prepared statements.
 */
declare(strict_types=1);

function social_links(): array
{
    static $links = null;
    if ($links === null) {
        $links = db()->query('SELECT * FROM social_links WHERE is_active = 1 ORDER BY display_order ASC, id ASC')->fetchAll();
    }
    return $links;
}

function get_categories(): array
{
    return db()->query('SELECT * FROM categories ORDER BY display_order ASC, name ASC')->fetchAll();
}

function get_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_article_categories(): array
{
    return db()->query('SELECT ac.*, (SELECT COUNT(*) FROM articles a WHERE a.article_category_id = ac.id AND a.status = "published") AS article_count FROM article_categories ac ORDER BY ac.display_order ASC, ac.name ASC')->fetchAll();
}

function get_article_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM article_categories WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* -------------------------------------------------------------------------
 * Episodes
 * ---------------------------------------------------------------------- */

/**
 * @return array{0:string,1:array<string,mixed>}
 */
function episode_filter_sql(array $filters): array
{
    $where = ["e.status = 'published'"];
    $params = [];
    $join = '';

    if (!empty($filters['category'])) {
        $join .= ' INNER JOIN categories fc ON fc.id = e.category_id AND fc.slug = :category';
        $params[':category'] = (string) $filters['category'];
    }
    if (!empty($filters['featured'])) {
        $where[] = 'e.featured = 1';
    }
    if (!empty($filters['exclude'])) {
        $where[] = 'e.id <> :exclude';
        $params[':exclude'] = (int) $filters['exclude'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(e.title LIKE :q1 OR e.short_description LIKE :q2 OR e.summary LIKE :q3)';
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']) . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    return [$join . ' WHERE ' . implode(' AND ', $where), $params];
}

function get_episodes(array $filters = [], int $limit = 12, int $offset = 0): array
{
    [$where, $params] = episode_filter_sql($filters);
    $sql = 'SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.accent_color
            FROM episodes e
            LEFT JOIN categories c ON c.id = e.category_id' . $where . '
            ORDER BY e.publish_date DESC, e.episode_number DESC
            LIMIT :limit OFFSET :offset';
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function count_episodes(array $filters = []): int
{
    [$where, $params] = episode_filter_sql($filters);
    $sql = 'SELECT COUNT(*) FROM episodes e' . $where;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function get_episode_by_slug(string $slug, bool $publishedOnly = true): ?array
{
    $sql = 'SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.accent_color
            FROM episodes e LEFT JOIN categories c ON c.id = e.category_id
            WHERE e.slug = :slug' . ($publishedOnly ? " AND e.status = 'published'" : '') . ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_episode_chapters(int $episodeId): array
{
    $stmt = db()->prepare('SELECT * FROM episode_chapters WHERE episode_id = :id ORDER BY sort_order ASC, start_seconds ASC, id ASC');
    $stmt->execute([':id' => $episodeId]);
    return $stmt->fetchAll();
}

function get_episode_sources(int $episodeId): array
{
    $stmt = db()->prepare('SELECT * FROM episode_sources WHERE episode_id = :id ORDER BY sort_order ASC, id ASC');
    $stmt->execute([':id' => $episodeId]);
    return $stmt->fetchAll();
}

function get_related_episodes(array $episode, int $limit = 3): array
{
    $sql = 'SELECT e.*, c.name AS category_name, c.slug AS category_slug, c.accent_color
            FROM episodes e LEFT JOIN categories c ON c.id = e.category_id
            WHERE e.status = "published" AND e.id <> :id
            ORDER BY (e.category_id <=> :category_id) DESC, e.publish_date DESC
            LIMIT :limit';
    $stmt = db()->prepare($sql);
    $stmt->bindValue(':id', (int) $episode['id'], PDO::PARAM_INT);
    $stmt->bindValue(':category_id', $episode['category_id'] !== null ? (int) $episode['category_id'] : null, $episode['category_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/* -------------------------------------------------------------------------
 * Articles
 * ---------------------------------------------------------------------- */

function article_filter_sql(array $filters): array
{
    $where = ["a.status = 'published'"];
    $params = [];
    $join = '';

    if (!empty($filters['type'])) {
        $join .= ' INNER JOIN article_categories fc ON fc.id = a.article_category_id AND fc.slug = :type';
        $params[':type'] = (string) $filters['type'];
    }
    if (!empty($filters['featured'])) {
        $where[] = 'a.is_featured = 1';
    }
    if (!empty($filters['exclude'])) {
        $where[] = 'a.id <> :exclude';
        $params[':exclude'] = (int) $filters['exclude'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(a.title LIKE :q1 OR a.excerpt LIKE :q2 OR a.content LIKE :q3)';
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']) . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }
    return [$join . ' WHERE ' . implode(' AND ', $where), $params];
}

function get_articles(array $filters = [], int $limit = 12, int $offset = 0): array
{
    [$where, $params] = article_filter_sql($filters);
    $sql = 'SELECT a.*, ac.name AS category_name, ac.slug AS category_slug
            FROM articles a LEFT JOIN article_categories ac ON ac.id = a.article_category_id' . $where . '
            ORDER BY a.is_featured DESC, a.publish_date DESC
            LIMIT :limit OFFSET :offset';
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function count_articles(array $filters = []): int
{
    [$where, $params] = article_filter_sql($filters);
    $stmt = db()->prepare('SELECT COUNT(*) FROM articles a' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function get_article_by_slug(string $slug, bool $publishedOnly = true): ?array
{
    $sql = 'SELECT a.*, ac.name AS category_name, ac.slug AS category_slug
            FROM articles a LEFT JOIN article_categories ac ON ac.id = a.article_category_id
            WHERE a.slug = :slug' . ($publishedOnly ? " AND a.status = 'published'" : '') . ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_related_articles(array $article, int $limit = 3): array
{
    $stmt = db()->prepare(
        'SELECT a.*, ac.name AS category_name, ac.slug AS category_slug
         FROM articles a LEFT JOIN article_categories ac ON ac.id = a.article_category_id
         WHERE a.status = "published" AND a.id <> :id
         ORDER BY (a.article_category_id <=> :category_id) DESC, a.publish_date DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':id', (int) $article['id'], PDO::PARAM_INT);
    $stmt->bindValue(':category_id', $article['article_category_id'] !== null ? (int) $article['article_category_id'] : null, $article['article_category_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/* -------------------------------------------------------------------------
 * Products
 * ---------------------------------------------------------------------- */

function product_filter_sql(array $filters): array
{
    $where = ["p.status = 'active'"];
    $params = [];
    if (!empty($filters['category'])) {
        $where[] = 'p.product_category = :category';
        $params[':category'] = (string) $filters['category'];
    }
    if (!empty($filters['featured'])) {
        $where[] = 'p.is_featured = 1';
    }
    if (!empty($filters['exclude'])) {
        $where[] = 'p.id <> :exclude';
        $params[':exclude'] = (int) $filters['exclude'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(p.name LIKE :q1 OR p.short_description LIKE :q2 OR p.description LIKE :q3)';
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']) . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }
    return [' WHERE ' . implode(' AND ', $where), $params];
}

function get_products(array $filters = [], int $limit = 24, int $offset = 0): array
{
    [$where, $params] = product_filter_sql($filters);
    $sql = 'SELECT p.* FROM products p' . $where . '
            ORDER BY p.is_featured DESC, p.id ASC
            LIMIT :limit OFFSET :offset';
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['images'] = get_product_images((int) $row['id']);
        $row['primary_image'] = $row['images'][0]['image_path'] ?? '';
    }
    unset($row);
    return $rows;
}

function count_products(array $filters = []): int
{
    [$where, $params] = product_filter_sql($filters);
    $stmt = db()->prepare('SELECT COUNT(*) FROM products p' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function get_product_categories(): array
{
    return db()->query("SELECT product_category, COUNT(*) AS product_count FROM products WHERE status = 'active' GROUP BY product_category ORDER BY product_category ASC")->fetchAll();
}

function get_product_images(int $productId): array
{
    $stmt = db()->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order ASC, id ASC');
    $stmt->execute([':id' => $productId]);
    return $stmt->fetchAll();
}

function get_product_by_slug(string $slug, bool $activeOnly = true): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE slug = :slug' . ($activeOnly ? " AND status = 'active'" : '') . ' LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['images'] = get_product_images((int) $row['id']);
    $row['primary_image'] = $row['images'][0]['image_path'] ?? '';
    return $row;
}

function get_related_products(array $product, int $limit = 4): array
{
    $stmt = db()->prepare(
        "SELECT p.* FROM products p
         WHERE p.status = 'active' AND p.id <> :id
         ORDER BY (p.product_category = :category) DESC, p.is_featured DESC, p.id ASC
         LIMIT :limit"
    );
    $stmt->bindValue(':id', (int) $product['id'], PDO::PARAM_INT);
    $stmt->bindValue(':category', (string) $product['product_category']);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $images = get_product_images((int) $row['id']);
        $row['images'] = $images;
        $row['primary_image'] = $images[0]['image_path'] ?? '';
    }
    unset($row);
    return $rows;
}

/** Human-friendly label for the product category. */
function product_category_label(string $category): string
{
    return $category;
}

/* -------------------------------------------------------------------------
 * Announcements (site-wide notices managed in Admin → Announcements)
 * ---------------------------------------------------------------------- */

/** @return array<string,string> category key => label */
function announcement_categories(): array
{
    return [
        'general' => 'General notice',
        'update' => 'Important update',
        'holiday' => 'Public holiday',
        'maintenance' => 'Scheduled maintenance',
        'outage' => 'Service interruption',
        'event' => 'Special event',
    ];
}

/** @return array<string,array{label:string,hint:string}> display key => copy */
function announcement_display_types(): array
{
    return [
        'bar' => ['label' => 'Notification bar', 'hint' => 'Slim strip pinned to the very top of every page.'],
        'banner' => ['label' => 'Banner', 'hint' => 'Wide card shown directly under the site header.'],
        'popup' => ['label' => 'Popup', 'hint' => 'Centred dialog shown until the visitor dismisses it.'],
    ];
}

/** @return array<string,string> tone key => label */
function announcement_tones(): array
{
    return [
        'gold' => 'Gold — brand highlight',
        'info' => 'Blue — information',
        'success' => 'Green — positive update',
        'warning' => 'Amber — caution',
        'danger' => 'Red — urgent',
    ];
}

/** Keep only allow-listed values, otherwise fall back. */
function announcement_clean(string $value, array $allowed, string $fallback): string
{
    return array_key_exists($value, $allowed) ? $value : $fallback;
}

/** Human label for an announcement category key. */
function announcement_category_label(string $category): string
{
    return announcement_categories()[$category] ?? 'General notice';
}

/**
 * Announcements that are published and inside their schedule window,
 * highest priority first (ties broken by the most recent start / creation).
 * Compared against PHP's clock so the admin form and the public site agree.
 */
function get_live_announcements(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    try {
        $stmt = db()->prepare(
            "SELECT * FROM announcements
              WHERE status = 'published'
                AND (starts_at IS NULL OR starts_at <= :now_start)
                AND (ends_at IS NULL OR ends_at >= :now_end)
              ORDER BY priority DESC, COALESCE(starts_at, created_at) DESC, id DESC"
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute([':now_start' => $now, ':now_end' => $now]);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        // Table missing on an un-migrated install: fail soft, show nothing.
        error_log('[TBP] Announcements unavailable: ' . $e->getMessage());
        $rows = [];
    }
    return $rows;
}

/** The highest-priority live announcement for one display slot (bar | banner | popup). */
function announcement_for_display(string $displayType): ?array
{
    foreach (get_live_announcements() as $row) {
        if ((string) $row['display_type'] === $displayType) {
            return $row;
        }
    }
    return null;
}

/** Lifecycle state for admin listings and dashboards: draft | scheduled | live | expired. */
function announcement_state(array $row): string
{
    if (($row['status'] ?? 'draft') !== 'published') {
        return 'draft';
    }
    $now = time();
    $starts = !empty($row['starts_at']) ? strtotime((string) $row['starts_at']) : false;
    $ends = !empty($row['ends_at']) ? strtotime((string) $row['ends_at']) : false;
    if ($starts !== false && $starts > $now) {
        return 'scheduled';
    }
    if ($ends !== false && $ends < $now) {
        return 'expired';
    }
    return 'live';
}

/** Resolved call-to-action for an announcement (empty strings when none is set). */
function announcement_cta(array $row): array
{
    $url = trim((string) ($row['link_url'] ?? ''));
    if ($url === '' || !valid_link($url)) {
        return ['url' => '', 'label' => '', 'external' => false];
    }
    $label = trim((string) ($row['link_label'] ?? ''));
    if ($label === '') {
        $label = 'Learn more';
    }
    $external = (bool) preg_match('#^https?://#i', $url);
    $href = str_starts_with($url, '#') ? $url : url($url);
    return ['url' => $href, 'label' => $label, 'external' => $external];
}

/** Cache-busting key: editing an announcement changes the key, so it shows again. */
function announcement_key(array $row): string
{
    $stamp = strtotime((string) ($row['updated_at'] ?? '')) ?: 0;
    return (int) ($row['id'] ?? 0) . '-' . $stamp;
}
