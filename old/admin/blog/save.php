<?php
/**
 * Admin - Blog Bejegyzés Mentése
 * Új bejegyzés létrehozása vagy meglévő frissítése
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../blog/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

// Adatbázis kapcsolat
$conn = new PDO(
    "mysql:host=" . env('DB_HOST', 'localhost') . ";dbname=" . env('DB_NAME', 'szterszky_website') . ";charset=utf8mb4",
    env('DB_USER', 'root'),
    env('DB_PASS', ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

try {
    // POST adatok
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = $_POST['content'] ?? '';
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $featured_image = trim($_POST['featured_image'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $scheduled_for = !empty($_POST['scheduled_for']) ? $_POST['scheduled_for'] : null;

    // SEO mezők
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');

    // Ha üres, generáljuk
    if (empty($meta_title)) {
        $meta_title = $title;
    }
    if (empty($meta_description)) {
        $meta_description = strip_tags($excerpt);
    }

    // Validálás
    if (empty($title) || empty($slug) || empty($content)) {
        $_SESSION['error'] = 'Kérjük, töltsd ki a kötelező mezőket (Cím, Slug, Tartalom)!';
        header('Location: new.php');
        exit;
    }

    // Slug ellenőrzés (egyedi-e)
    $slug_check = $conn->prepare("SELECT id FROM blog_posts WHERE slug = :slug");
    $slug_check->execute([':slug' => $slug]);
    if ($slug_check->fetch()) {
        $_SESSION['error'] = 'Ez az URL slug már használatban van! Kérjük, válassz másikat.';
        header('Location: new.php');
        exit;
    }

    // Olvasási idő számítása
    $reading_time = calculateReadingTime($content);

    // Publikálási dátum
    $published_at = null;
    if ($status === 'published') {
        $published_at = date('Y-m-d H:i:s');
    } elseif ($status === 'scheduled' && $scheduled_for) {
        $published_at = date('Y-m-d H:i:s', strtotime($scheduled_for));
    }

    // INSERT művelet
    $sql = "INSERT INTO blog_posts (
                title, slug, excerpt, content, featured_image, category_id,
                meta_title, meta_description, status, published_at, scheduled_for, reading_time, author
            ) VALUES (
                :title, :slug, :excerpt, :content, :featured_image, :category_id,
                :meta_title, :meta_description, :status, :published_at, :scheduled_for, :reading_time, :author
            )";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':title' => $title,
        ':slug' => $slug,
        ':excerpt' => $excerpt,
        ':content' => $content,
        ':featured_image' => $featured_image ?: null,
        ':category_id' => $category_id,
        ':meta_title' => $meta_title,
        ':meta_description' => $meta_description,
        ':status' => $status,
        ':published_at' => $published_at,
        ':scheduled_for' => $scheduled_for,
        ':reading_time' => $reading_time,
        ':author' => 'Szterszky Krisztián'
    ]);

    $post_id = $conn->lastInsertId();

    // Címkék mentése
    if (!empty($_POST['tags']) && is_array($_POST['tags'])) {
        $tag_insert = $conn->prepare("INSERT INTO blog_post_tags (post_id, tag_id) VALUES (:post_id, :tag_id)");
        foreach ($_POST['tags'] as $tag_id) {
            $tag_insert->execute([
                ':post_id' => $post_id,
                ':tag_id' => (int)$tag_id
            ]);
        }
    }

    $_SESSION['success'] = 'Blog bejegyzés sikeresen létrehozva!';

    // Átirányítás
    if ($status === 'published') {
        header('Location: edit.php?id=' . $post_id . '&success=published');
    } else {
        header('Location: edit.php?id=' . $post_id . '&success=saved');
    }
    exit;

} catch (PDOException $e) {
    error_log("Blog save error: " . $e->getMessage());
    $_SESSION['error'] = 'Hiba történt a mentés során: ' . $e->getMessage();
    header('Location: new.php');
    exit;
}
