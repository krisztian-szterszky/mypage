<?php
/**
 * Dinamikus Sitemap Generátor
 * Automatikusan tartalmazza az összes statikus oldalt és blog bejegyzést
 */

header('Content-Type: application/xml; charset=utf-8');

require_once __DIR__ . '/blog/db.php';

// Automatikus domain detektálás
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$domain = $protocol . '://' . $host;

// XML header
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9
        http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">

    <!-- Főoldal -->
    <url>
        <loc><?php echo $domain; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>

    <!-- Hero Section -->
    <url>
        <loc><?php echo $domain; ?>/#hero</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.9</priority>
    </url>

    <!-- About Section -->
    <url>
        <loc><?php echo $domain; ?>/#about</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>

    <!-- Services Section -->
    <url>
        <loc><?php echo $domain; ?>/#services</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.9</priority>
    </url>

    <!-- Portfolio Section -->
    <url>
        <loc><?php echo $domain; ?>/#portfolio</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <!-- Contact Section -->
    <url>
        <loc><?php echo $domain; ?>/#contact</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>

    <!-- Reviews Section -->
    <url>
        <loc><?php echo $domain; ?>/#reviews</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>

    <!-- Impresszum -->
    <url>
        <loc><?php echo $domain; ?>/impresszum.html</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    <!-- Adatkezelési Tájékoztató -->
    <url>
        <loc><?php echo $domain; ?>/adatkezelesi-tajekoztato.html</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    <!-- Blog Főoldal -->
    <url>
        <loc><?php echo $domain; ?>/blog/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    <?php
    // Blog bejegyzések dinamikus lekérdezése
    try {
        $blogDB = new BlogDB();

        // Összes publikált bejegyzés lekérdezése (nincs limit)
        $posts = $blogDB->getPosts(1000, 0);

        foreach ($posts as $post) {
            $url = $domain . '/blog/post.php?slug=' . urlencode($post['slug']);
            $lastmod = date('Y-m-d', strtotime($post['published_at']));
            ?>
    <url>
        <loc><?php echo htmlspecialchars($url); ?></loc>
        <lastmod><?php echo $lastmod; ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
            <?php
        }

        // Blog kategóriák
        $categories = $blogDB->getCategories();
        foreach ($categories as $category) {
            $url = $domain . '/blog/index.php?category=' . urlencode($category['slug']);
            ?>
    <url>
        <loc><?php echo htmlspecialchars($url); ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.5</priority>
    </url>
            <?php
        }

    } catch (Exception $e) {
        // Hibakezelés - naplózás éles környezetben
        error_log("Sitemap generation error: " . $e->getMessage());
    }
    ?>

</urlset>
