<?php
/**
 * Blog Keresési Oldal
 * Szterszky Krisztián - szterszkykrisztian.hu
 */

require_once 'db.php';
require_once 'functions.php';

// Adatbázis kapcsolat
$db = new BlogDB();

// Keresési lekérdezés
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Eredmények
$results = [];
$result_count = 0;

if (!empty($search_query)) {
    $results = $db->searchPosts($search_query, 20);
    $result_count = count($results);
}

// Kategóriák (sidebar)
$categories = $db->getCategories();
$popular_posts = $db->getPopularPosts(5);

?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Keresési eredmények: <?php echo e($search_query); ?>">
    <meta name="robots" content="noindex, follow">

    <title>Keresés: <?php echo e($search_query); ?> - Blog - Szterszky Krisztián</title>

    <!-- CSS -->
    <link rel="stylesheet" href="../style.css?v=1.5">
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
            <a href="../index.html#hero" class="logo-link">
                <span class="logo-text">Szterszky Krisztián</span>
            </a>
            <ul class="nav-menu">
                <li><a href="../index.html#hero" class="nav-link">Főoldal</a></li>
                <!-- <li><a href="../index.html#about" class="nav-link">Rólam</a></li>
                <li><a href="../index.html#services" class="nav-link">Szolgáltatások</a></li>
                <li><a href="../index.html#portfolio" class="nav-link">Portfólió</a></li>
                <li><a href="index.php" class="nav-link active">Blog</a></li>
                <li><a href="../index.html#contact" class="nav-link">Kapcsolat</a></li> -->
            </ul>
        </div>
    </nav>

    <!-- Search Header -->
    <section class="blog-header">
        <div class="container">
            <h1 class="blog-title">
                <i class="fas fa-search"></i> Keresési Eredmények
            </h1>
            <p class="blog-subtitle">
                <?php if (!empty($search_query)): ?>
                    <?php echo $result_count; ?> találat "<?php echo e($search_query); ?>" kulcsszóra
                <?php else: ?>
                    Adj meg egy keresési kulcsszót
                <?php endif; ?>
            </p>

            <!-- Breadcrumb -->
            <?php
            generateBreadcrumb([
                ['name' => 'Főoldal', 'url' => '../index.html'],
                ['name' => 'Blog', 'url' => 'index.php'],
                ['name' => 'Keresés', 'url' => '']
            ]);
            ?>
        </div>
    </section>

    <!-- Search Results -->
    <section class="blog-content">
        <div class="container">
            <div class="blog-layout">

                <!-- Main Content -->
                <main class="blog-main">

                    <!-- Search Form -->
                    <div style="background: white; padding: 25px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <form action="search.php" method="GET" class="search-form" style="max-width: 100%;">
                            <input type="text" name="q" placeholder="Keresés..." value="<?php echo e($search_query); ?>" required style="flex: 1; padding: 12px 20px; font-size: 1rem;">
                            <button type="submit" style="padding: 12px 30px; font-size: 1rem;">
                                <i class="fas fa-search"></i> Keresés
                            </button>
                        </form>
                    </div>

                    <?php if (empty($search_query)): ?>
                        <div class="no-posts">
                            <i class="fas fa-search"></i>
                            <h2>Kezdj el keresni!</h2>
                            <p>Add meg a keresési kulcsszót a fenti mezőben.</p>
                        </div>

                    <?php elseif (empty($results)): ?>
                        <div class="no-posts">
                            <i class="fas fa-inbox"></i>
                            <h2>Nincs találat</h2>
                            <p>Nem találtunk cikket "<?php echo e($search_query); ?>" kulcsszóra.</p>
                            <p>Próbálj meg más kulcsszavakat vagy <a href="index.php">böngéssz a kategóriák között</a>.</p>
                        </div>

                    <?php else: ?>

                        <!-- Results Grid -->
                        <div class="blog-grid">
                            <?php foreach ($results as $post): ?>
                                <article class="blog-card">
                                    <a href="post.php?slug=<?php echo e($post['slug']); ?>" class="blog-card-image-link">
                                        <img src="<?php echo e(getFeaturedImage($post)); ?>" alt="<?php echo e($post['title']); ?>" class="blog-card-image" loading="lazy">
                                    </a>

                                    <div class="blog-card-content">
                                        <?php if ($post['category_name']): ?>
                                            <a href="index.php?cat=<?php echo e($post['category_slug']); ?>" class="blog-card-category">
                                                <?php echo e($post['category_name']); ?>
                                            </a>
                                        <?php endif; ?>

                                        <h2 class="blog-card-title">
                                            <a href="post.php?slug=<?php echo e($post['slug']); ?>">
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
                                                <?php echo $post['reading_time']; ?> perc
                                            </span>
                                        </div>

                                        <a href="post.php?slug=<?php echo e($post['slug']); ?>" class="btn btn-secondary btn-small">
                                            Tovább olvasom <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>

                </main>

                <!-- Sidebar -->
                <aside class="blog-sidebar">

                    <!-- Categories -->
                    <div class="sidebar-widget">
                        <h3>Kategóriák</h3>
                        <ul class="category-list">
                            <li><a href="index.php">Összes cikk</a></li>
                            <?php foreach ($categories as $cat): ?>
                                <li>
                                    <a href="index.php?cat=<?php echo e($cat['slug']); ?>">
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
                                        <a href="post.php?slug=<?php echo e($popular_post['slug']); ?>">
                                            <?php echo e($popular_post['title']); ?>
                                        </a>
                                        <span class="post-date"><?php echo getRelativeTime($popular_post['published_at']); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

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
    <script src="../script.js?v=1.1"></script>

</body>
</html>
