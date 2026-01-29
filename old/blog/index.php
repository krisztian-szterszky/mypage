<?php
/**
 * Blog Főoldal - Lista nézet
 * Szterszky Krisztián - szterszkykrisztian.hu
 */

require_once 'db.php';
require_once 'functions.php';

// Adatbázis kapcsolat
$db = new BlogDB();

// Nyelv
$lang = (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : 'hu';

// Lapozás beállítása
$posts_per_page = 9;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($current_page - 1) * $posts_per_page;

// Kategória szűrés
$category_slug = isset($_GET['cat']) ? $_GET['cat'] : null;
$category = null;
$category_id = null;

if ($category_slug) {
    $category = $db->getCategoryBySlug($category_slug, $lang);
    $category_id = $category ? $category['id'] : null;
}

$posts = $db->getPosts($posts_per_page, $offset, $category_id, $lang);
$total_posts = $db->getPostCount($category_id, $lang);
$total_pages = ceil($total_posts / $posts_per_page);

// Kategóriák lekérése (oldalsáv)
$categories = $db->getCategories($lang);

// Népszerű cikkek (oldalsáv)
$popular_posts = $db->getPopularPosts(5, $lang);

// Legfrissebb cikkek (oldalsáv)
$recent_posts = $db->getRecentPosts(5, $lang);

// SEO meta adatok
$page_title = $category ? $category['meta_title'] : 'Blog - Szterszky Krisztián';
$page_description = $category ? $category['meta_description'] : 'Szakmai cikkek virtuális asszisztenciáról, webfejlesztésről és vállalkozásról.';
$canonical_url = 'https://szterszkykrisztian.hu/blog/' . ($category_slug ? '?cat=' . $category_slug : '');
if ($lang === 'en') {
    $canonical_url .= ($category_slug ? '&' : '?') . 'lang=en';
}

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo e($page_description); ?>">
    <meta name="author" content="Szterszky Krisztián">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo e($canonical_url); ?>">
    <meta property="og:title" content="<?php echo e($page_title); ?>">
    <meta property="og:description" content="<?php echo e($page_description); ?>">
    <meta property="og:image" content="https://szterszkykrisztian.hu/images/og-image.jpg">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo e($canonical_url); ?>">
    <meta property="twitter:title" content="<?php echo e($page_title); ?>">
    <meta property="twitter:description" content="<?php echo e($page_description); ?>">
    <meta property="twitter:image" content="https://szterszkykrisztian.hu/images/twitter-image.jpg">

    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo e($canonical_url); ?>">

    <title><?php echo e($page_title); ?></title>

    <!-- CSS -->
    <link rel="stylesheet" href="../style.css?v=1.8">
    <link rel="stylesheet" href="blog-style.css?v=1.0">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="../favicon-32x32.png">
</head>

<body class="blog-page">

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <ul class="nav-menu">
                <li><a href="<?php echo $lang === 'en' ? '../en/index.html#hero' : '../index.html#hero'; ?>" class="nav-link"><?php echo $lang === 'en' ? 'Home' : 'Főoldal'; ?></a></li>
                <!-- <li><a href="<?php echo $lang === 'en' ? '../en/index.html#about' : '../index.html#about'; ?>" class="nav-link"><?php echo $lang === 'en' ? 'About' : 'Rólam'; ?></a></li>
                <li><a href="<?php echo $lang === 'en' ? '../en/index.html#services' : '../index.html#services'; ?>" class="nav-link"><?php echo $lang === 'en' ? 'Services' : 'Szolgáltatások'; ?></a></li>
                <li><a href="<?php echo $lang === 'en' ? '../en/index.html#portfolio' : '../index.html#portfolio'; ?>" class="nav-link"><?php echo $lang === 'en' ? 'Portfolio' : 'Portfólió'; ?></a></li>
                <li><a href="index.php<?php echo $lang === 'en' ? '?lang=en' : ''; ?>" class="nav-link active">Blog</a></li>
                <li><a href="<?php echo $lang === 'en' ? '../en/index.html#contact' : '../index.html#contact'; ?>" class="nav-link"><?php echo $lang === 'en' ? 'Contact' : 'Kapcsolat'; ?></a></li> -->
            </ul>
        </div>
    </nav>

    <!-- Blog Header -->
    <section class="blog-header">
        <div class="container">
            <h1 class="blog-title">
                <?php echo $category ? e($category['name']) : 'Blog'; ?>
            </h1>
            <p class="blog-subtitle">
                <?php echo $category ? e($category['description']) : 'Szakmai cikkek, tippek és útmutatók virtuális asszisztenciáról, webfejlesztésről és vállalkozásról.'; ?>
            </p>

            <!-- Breadcrumb -->
            <?php
            $breadcrumb_items = [
                ['name' => 'Főoldal', 'url' => $lang === 'en' ? '../en/index.html' : '../index.html'],
                ['name' => 'Blog', 'url' => 'index.php' . ($lang === 'en' ? '?lang=en' : '')]
            ];

            if ($category) {
                $breadcrumb_items[] = ['name' => $category['name'], 'url' => ''];
            }

            generateBreadcrumb($breadcrumb_items);
            ?>
        </div>
    </section>

    <!-- Blog Content -->
    <section class="blog-content">
        <div class="container">
            <div class="blog-layout">

                <!-- Main Content -->
                <main class="blog-main">

                    <?php if (empty($posts)): ?>
                        <div class="no-posts">
                            <i class="fas fa-inbox"></i>
                            <h2>Még nincsenek cikkek ebben a kategóriában</h2>
                            <p>Hamarosan új tartalmakkal jelentkezünk!</p>
                            <a href="index.php" class="btn btn-primary">Vissza a blog főoldalra</a>
                        </div>
                    <?php else: ?>

                        <!-- Blog Posts Grid -->
                        <div class="blog-grid">
                            <?php foreach ($posts as $post): ?>
                                <article class="blog-card">
                                    <a href="post.php?slug=<?php echo e($post['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>" class="blog-card-image-link">
                                        <img src="<?php echo e(getFeaturedImage($post)); ?>" alt="<?php echo e($post['title']); ?>" class="blog-card-image" loading="lazy">
                                    </a>

                                    <div class="blog-card-content">
                                        <?php if ($post['category_name']): ?>
                                            <a href="index.php?cat=<?php echo e($post['category_slug']); ?>" class="blog-card-category">
                                                <?php echo e($post['category_name']); ?>
                                            </a>
                                        <?php endif; ?>

                                        <h2 class="blog-card-title">
                                            <a href="post.php?slug=<?php echo e($post['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>">
                                                <?php echo e($post['title']); ?>
                                            </a>
                                        </h2>

                                        <p class="blog-card-excerpt">
                                            <?php echo e(truncateText($post['excerpt'], 150)); ?>
                                        </p>

                                        <div class="blog-card-meta">
                                            <span class="blog-meta-item">
                                                <i class="far fa-calendar"></i>
                                                <?php echo formatDateHu($post['published_at']); ?>
                                            </span>
                                            <span class="blog-meta-item">
                                                <i class="far fa-clock"></i>
                                                <?php echo $post['reading_time']; ?> perc olvasás
                                            </span>
                                            <?php if ($post['views'] > 0): ?>
                                                <span class="blog-meta-item">
                                                    <i class="far fa-eye"></i>
                                                    <?php echo $post['views']; ?> megtekintés
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <a href="post.php?slug=<?php echo e($post['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>" class="btn btn-secondary btn-small">
                                            Tovább olvasom <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav class="pagination" aria-label="Blog lapozás">
                                <?php if ($current_page > 1): ?>
                                    <a href="?page=<?php echo $current_page - 1; ?><?php echo $category_slug ? '&cat=' . $category_slug : ''; ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>" class="pagination-btn">
                                        <i class="fas fa-chevron-left"></i> Előző
                                    </a>
                                <?php endif; ?>

                                <span class="pagination-info">
                                    <?php echo $current_page; ?> / <?php echo $total_pages; ?> oldal
                                </span>

                                <?php if ($current_page < $total_pages): ?>
                                    <a href="?page=<?php echo $current_page + 1; ?><?php echo $category_slug ? '&cat=' . $category_slug : ''; ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>" class="pagination-btn">
                                        Következő <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>

                    <?php endif; ?>

                </main>

                <!-- Sidebar -->
                <aside class="blog-sidebar">

                    <!-- Search -->
                    <div class="sidebar-widget">
                        <h3>Keresés</h3>
                        <form action="search.php" method="GET" class="search-form">
                            <input type="text" name="q" placeholder="Keresés..." required>
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>

                    <!-- Categories -->
                    <div class="sidebar-widget">
                        <h3>Kategóriák</h3>
                        <ul class="category-list">
                            <li>
                                <a href="index.php" class="<?php echo !$category_slug ? 'active' : ''; ?>">
                                    Összes cikk
                                </a>
                            </li>
                            <?php foreach ($categories as $cat): ?>
                                <li>
                                    <a href="index.php?cat=<?php echo e($cat['slug']); ?>" class="<?php echo $category_slug === $cat['slug'] ? 'active' : ''; ?>">
                                        <?php echo e($cat['name']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Popular Posts -->
                    <?php if (!empty($popular_posts)): ?>
                        <div class="sidebar-widget">
                            <h3>Népszerű cikkek</h3>
                            <ul class="post-list">
                                <?php foreach ($popular_posts as $popular_post): ?>
                                    <li>
                                        <a href="post.php?slug=<?php echo e($popular_post['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>">
                                            <?php echo e($popular_post['title']); ?>
                                        </a>
                                        <span class="post-date"><?php echo getRelativeTime($popular_post['published_at']); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Posts -->
                    <?php if (!empty($recent_posts)): ?>
                        <div class="sidebar-widget">
                            <h3>Legfrissebb cikkek</h3>
                            <ul class="post-list">
                                <?php foreach ($recent_posts as $recent_post): ?>
                                    <li>
                                        <a href="post.php?slug=<?php echo e($recent_post['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>">
                                            <?php echo e($recent_post['title']); ?>
                                        </a>
                                        <span class="post-date"><?php echo getRelativeTime($recent_post['published_at']); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Newsletter CTA -->
                    <div class="sidebar-widget sidebar-newsletter">
                        <h3>Iratkozz fel!</h3>
                        <p>Értesítést kaphatsz friss cikkekről és hasznos tippekről.</p>
                        <a href="../index.html#contact" class="btn btn-primary btn-block">Feliratkozás</a>
                    </div>

                </aside>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Szterszky Krisztián. Minden jog fenntartva.</p>
            <div class="footer-links">
                <a href="../index.html">Főoldal</a>
                <a href="../index.html#about">Rólam</a>
                <a href="../index.html#services">Szolgáltatások</a>
                <a href="index.php">Blog</a>
                <a href="../impresszum.html">Impresszum</a>
                <a href="../adatkezelesi-tajekoztato.html">Adatkezelés</a>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <button id="scrollToTop" class="scroll-to-top" aria-label="Vissza a tetejére">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- JavaScript -->
    <script src="../script.js?v=1.6"></script>

</body>
</html>
