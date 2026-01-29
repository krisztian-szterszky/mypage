<?php
/**
 * Egyedi Blog Bejegyzés Oldal
 * SEO-optimalizált, Article Schema-val
 */

require_once 'db.php';
require_once 'functions.php';

// Adatbázis kapcsolat
$db = new BlogDB();

// Slug lekérése URL-ből
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';
$lang = (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : 'hu';

if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// Blog bejegyzés lekérése
$post = $db->getPostBySlug($slug, $lang);

if (!$post) {
    http_response_code(404);
    echo "404 - A keresett cikk nem található.";
    exit;
}

// Címkék lekérése
$tags = $db->getPostTags($post['id']);

// Kapcsolódó cikkek
$related_posts = $db->getRelatedPosts($post['category_id'], $post['id'], 3, $lang);

// SEO meta adatok
$page_title = !empty($post['meta_title']) ? $post['meta_title'] : $post['title'] . ' - Szterszky Krisztián Blog';
$page_description = !empty($post['meta_description']) ? $post['meta_description'] : generateMetaDescription($post['excerpt'], $post['content']);
$canonical_url = !empty($post['canonical_url']) ? $post['canonical_url'] : 'https://szterszkykrisztian.hu/blog/post.php?slug=' . urlencode($post['slug']) . ($lang !== 'hu' ? '&lang=' . $lang : '');
$og_title = !empty($post['og_title']) ? $post['og_title'] : $post['title'];
$og_description = !empty($post['og_description']) ? $post['og_description'] : $page_description;
$og_image = !empty($post['og_image']) ? $post['og_image'] : getFeaturedImage($post, 'https://szterszkykrisztian.hu/images/og-image.jpg');

// Article Schema structured data
$schema_data = [
    "@context" => "https://schema.org",
    "@type" => "Article",
    "headline" => $post['title'],
    "description" => $page_description,
    "image" => $og_image,
    "author" => [
        "@type" => "Person",
        "name" => $post['author'],
        "url" => "https://szterszkykrisztian.hu"
    ],
    "publisher" => [
        "@type" => "Person",
        "name" => "Szterszky Krisztián",
        "logo" => [
            "@type" => "ImageObject",
            "url" => "https://szterszkykrisztian.hu/logo.svg"
        ]
    ],
    "datePublished" => date('c', strtotime($post['published_at'])),
    "dateModified" => !empty($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : date('c', strtotime($post['published_at'])),
    "mainEntityOfPage" => [
        "@type" => "WebPage",
        "@id" => $canonical_url
    ]
];

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo e($page_description); ?>">
    <meta name="author" content="<?php echo e($post['author']); ?>">
    <?php if (!empty($post['meta_keywords'])): ?>
    <meta name="keywords" content="<?php echo e($post['meta_keywords']); ?>">
    <?php endif; ?>

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?php echo e($canonical_url); ?>">
    <meta property="og:title" content="<?php echo e($og_title); ?>">
    <meta property="og:description" content="<?php echo e($og_description); ?>">
    <meta property="og:image" content="<?php echo e($og_image); ?>">
    <meta property="article:published_time" content="<?php echo date('c', strtotime($post['published_at'])); ?>">
    <meta property="article:author" content="<?php echo e($post['author']); ?>">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo e($canonical_url); ?>">
    <meta property="twitter:title" content="<?php echo e($og_title); ?>">
    <meta property="twitter:description" content="<?php echo e($og_description); ?>">
    <meta property="twitter:image" content="<?php echo e($og_image); ?>">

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

    <!-- Structured Data (Article Schema) -->
    <script type="application/ld+json">
    <?php echo json_encode($schema_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
    </script>
</head>

<body class="blog-page blog-single">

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

    <!-- Blog Post Content -->
    <article class="blog-post-container">
        <div class="container">

            <!-- Breadcrumb -->
            <?php
            generateBreadcrumb([
                ['name' => 'Főoldal', 'url' => '../index.html'],
                ['name' => 'Blog', 'url' => 'index.php' . ($lang === 'en' ? '?lang=en' : '')],
                ['name' => $post['category_name'], 'url' => 'index.php?cat=' . $post['category_slug'] . ($lang === 'en' ? '&lang=en' : '')],
                ['name' => truncateText($post['title'], 50, '...'), 'url' => '']
            ]);
            ?>

            <!-- Post Header -->
            <header class="post-header">
                <?php if ($post['category_name']): ?>
                    <a href="index.php?cat=<?php echo e($post['category_slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>" class="post-category">
                        <?php echo e($post['category_name']); ?>
                    </a>
                <?php endif; ?>

                <h1 class="post-title"><?php echo e($post['title']); ?></h1>

                <div class="post-meta">
                    <span class="meta-item">
                        <i class="far fa-user"></i>
                        <strong><?php echo e($post['author']); ?></strong>
                    </span>
                    <span class="meta-item">
                        <i class="far fa-calendar"></i>
                        <?php echo formatDateHu($post['published_at']); ?>
                    </span>
                    <span class="meta-item">
                        <i class="far fa-clock"></i>
                        <?php echo $post['reading_time']; ?> perc olvasás
                    </span>
                    <span class="meta-item">
                        <i class="far fa-eye"></i>
                        <?php echo $post['views']; ?> megtekintés
                    </span>
                </div>

                <?php if (!empty($post['featured_image'])): ?>
                    <div class="post-featured-image">
                        <img src="<?php echo e($post['featured_image']); ?>" alt="<?php echo e($post['title']); ?>" loading="eager">
                    </div>
                <?php endif; ?>
            </header>

            <!-- Post Content -->
            <div class="post-content-wrapper">
                <div class="post-content">
                    <?php echo $post['content']; // Ez már HTML formátumban van az adatbázisban ?>
                </div>

                <!-- Tags -->
                <?php if (!empty($tags)): ?>
                    <div class="post-tags">
                        <h4><i class="fas fa-tags"></i> Címkék:</h4>
                        <?php foreach ($tags as $tag): ?>
                            <a href="search.php?tag=<?php echo e($tag['slug']); ?>" class="tag">
                                #<?php echo e($tag['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Share Buttons -->
                <?php generateSocialShareButtons($post['title'], $canonical_url); ?>

                <!-- Author Bio -->
                <div class="author-bio">
                    <img src="../Szterszkyabout.png" alt="<?php echo e($post['author']); ?>" class="author-photo">
                    <div class="author-info">
                        <h4><?php echo e($post['author']); ?></h4>
                        <p>Virtuális asszisztens és webfejlesztő, aki segít vállalkozásoknak az adminisztratív feladatok automatizálásában és online jelenlétük kiépítésében.</p>
                        <div class="author-social">
                            <a href="https://www.linkedin.com/in/krisztianszterszky/" target="_blank" rel="noopener"><i class="fab fa-linkedin"></i></a>
                            <a href="https://www.facebook.com/profile.php?id=61581389955121" target="_blank" rel="noopener"><i class="fab fa-facebook"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Related Posts -->
                <?php if (!empty($related_posts)): ?>
                    <div class="related-posts">
                        <h3>Kapcsolódó cikkek</h3>
                        <div class="related-posts-grid">
                            <?php foreach ($related_posts as $related): ?>
                                <article class="related-post-card">
                                    <a href="post.php?slug=<?php echo e($related['slug']); ?><?php echo $lang === 'en' ? '&lang=en' : ''; ?>">
                                        <img src="<?php echo e(getFeaturedImage($related)); ?>" alt="<?php echo e($related['title']); ?>" loading="lazy">
                                        <h4><?php echo e(truncateText($related['title'], 60)); ?></h4>
                                        <p class="related-meta">
                                            <i class="far fa-calendar"></i> <?php echo formatDateHu($related['published_at']); ?>
                                        </p>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- CTA Section -->
                <div class="post-cta">
                    <h3>Tetszett a cikk?</h3>
                    <p>Ha szeretnél még több hasznos tippet és információt, iratkozz fel a hírlevelemre!</p>
                    <a href="../index.html#contact" class="btn btn-primary">Feliratkozás</a>
                    <a href="index.php<?php echo $lang === 'en' ? '?lang=en' : ''; ?>" class="btn btn-secondary">Vissza a bloghoz</a>
                </div>

            </div>

        </div>
    </article>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Szterszky Krisztián. Minden jog fenntartva.</p>
            <div class="footer-links">
                <a href="<?php echo $lang === 'en' ? '../en/index.html' : '../index.html'; ?>"><?php echo $lang === 'en' ? 'Home' : 'Főoldal'; ?></a>
                <a href="<?php echo $lang === 'en' ? '../en/index.html#about' : '../index.html#about'; ?>"><?php echo $lang === 'en' ? 'About' : 'Rólam'; ?></a>
                <a href="<?php echo $lang === 'en' ? '../en/index.html#services' : '../index.html#services'; ?>"><?php echo $lang === 'en' ? 'Services' : 'Szolgáltatások'; ?></a>
                <a href="index.php<?php echo $lang === 'en' ? '?lang=en' : ''; ?>">Blog</a>
                <a href="<?php echo $lang === 'en' ? '../impresszum.html' : '../impresszum.html'; ?>"><?php echo $lang === 'en' ? 'Imprint' : 'Impresszum'; ?></a>
                <a href="<?php echo $lang === 'en' ? '../adatkezelesi-tajekoztato.html' : '../adatkezelesi-tajekoztato.html'; ?>"><?php echo $lang === 'en' ? 'Privacy' : 'Adatkezelés'; ?></a>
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
