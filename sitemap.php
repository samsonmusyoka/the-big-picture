<?php
/**
 * XML sitemap. Served at /sitemap.xml via .htaccess (or /sitemap.php directly).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex');

$x = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
};

$today = date('Y-m-d');
$urls = [];

$add = static function (string $path, string $lastmod = '', string $changefreq = 'weekly', string $priority = '0.5') use (&$urls, $x): void {
    $urls[] = [
        'loc' => $x(url($path)),
        'lastmod' => $x($lastmod !== '' ? $lastmod : date('Y-m-d')),
        'changefreq' => $x($changefreq),
        'priority' => $x($priority),
    ];
};

/* Core pages */
$core = [
    ['/', 'daily', '1.0'],
    ['/documentaries', 'daily', '0.9'],
    ['/explainers', 'daily', '0.9'],
    ['/merch', 'weekly', '0.8'],
    ['/community', 'weekly', '0.7'],
    ['/support', 'monthly', '0.7'],
    ['/about', 'monthly', '0.6'],
    ['/contact', 'monthly', '0.5'],
    ['/editorial-policy', 'yearly', '0.3'],
    ['/corrections-policy', 'yearly', '0.3'],
    ['/ai-policy', 'yearly', '0.3'],
    ['/privacy', 'yearly', '0.3'],
    ['/terms', 'yearly', '0.3'],
    ['/cookies', 'yearly', '0.3'],
    ['/merchandise-policy', 'yearly', '0.3'],
];
foreach ($core as [$path, $freq, $prio]) {
    $add($path, $today, $freq, $prio);
}

/* Database-driven URLs */
try {
    foreach (get_categories() as $cat) {
        $add('/category/' . $cat['slug'], $today, 'weekly', '0.7');
    }
    foreach (get_article_categories() as $type) {
        $add('/explainers/category/' . $type['slug'], $today, 'weekly', '0.7');
    }
    foreach (get_episodes([], 500) as $ep) {
        $lastmod = !empty($ep['updated_at']) ? date('Y-m-d', strtotime((string) $ep['updated_at'])) : (string) $ep['publish_date'];
        $add('/documentary/' . $ep['slug'], $lastmod, 'monthly', '0.8');
    }
    foreach (get_articles([], 500) as $article) {
        $lastmod = !empty($article['updated_at']) ? date('Y-m-d', strtotime((string) $article['updated_at'])) : (string) $article['publish_date'];
        $add('/article/' . $article['slug'], $lastmod, 'monthly', '0.8');
    }
    foreach (get_products([], 200) as $product) {
        $lastmod = !empty($product['updated_at']) ? date('Y-m-d', strtotime((string) $product['updated_at'])) : $today;
        $add('/product/' . $product['slug'], $lastmod, 'weekly', '0.6');
    }
} catch (Throwable $e) {
    error_log('[TBP] Sitemap database query failed: ' . $e->getMessage());
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $entry): ?>
  <url>
    <loc><?= $entry['loc'] ?></loc>
    <lastmod><?= $entry['lastmod'] ?></lastmod>
    <changefreq><?= $entry['changefreq'] ?></changefreq>
    <priority><?= $entry['priority'] ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
