<?php
/**
 * Admin - Blog Bejegyzés Frissítése
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../blog/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: list.php');
    exit;
}

// Post ID
$post_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if (!$post_id) {
    $_SESSION['error'] = 'Érvénytelen bejegyzés azonosító!';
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
        $_SESSION['error'] = 'Kérjük, töltsd ki a kötelező mezőket!';
        header('Location: edit.php?id=' . $post_id);
        exit;
    }

    // Slug ellenőrzés (egyedi-e, kivéve az aktuális bejegyzést)
    $slug_check = $conn->prepare("SELECT id FROM blog_posts WHERE slug = :slug AND id != :id");
    $slug_check->execute([':slug' => $slug, ':id' => $post_id]);
    if ($slug_check->fetch()) {
        $_SESSION['error'] = 'Ez az URL slug már használatban van másik bejegyzésnél!';
        header('Location: edit.php?id=' . $post_id);
        exit;
    }

    // Olvasási idő számítása
    $reading_time = calculateReadingTime($content);

    // Publikálási dátum
    // Csak akkor állítjuk be, ha még nincs, és most publikáljuk
    $published_at_sql = "published_at";
    $published_at_value = null;

    // Ha még nincs published_at, és most publikálunk
    $current_post = $conn->prepare("SELECT published_at, status FROM blog_posts WHERE id = :id");
    $current_post->execute([':id' => $post_id]);
    $current_data = $current_post->fetch(PDO::FETCH_ASSOC);

    if ($status === 'published' && empty($current_data['published_at'])) {
        $published_at_value = date('Y-m-d H:i:s');
    } elseif ($status === 'scheduled' && $scheduled_for) {
        $published_at_value = date('Y-m-d H:i:s', strtotime($scheduled_for));
    } else {
        // Megtartjuk a meglévő értéket
        $published_at_value = $current_data['published_at'];
    }

    // UPDATE művelet
    $sql = "UPDATE blog_posts SET
                title = :title,
                slug = :slug,
                excerpt = :excerpt,
                content = :content,
                featured_image = :featured_image,
                category_id = :category_id,
                meta_title = :meta_title,
                meta_description = :meta_description,
                status = :status,
                published_at = :published_at,
                scheduled_for = :scheduled_for,
                reading_time = :reading_time,
                updated_at = NOW()
            WHERE id = :id";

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
        ':published_at' => $published_at_value,
        ':scheduled_for' => $scheduled_for,
        ':reading_time' => $reading_time,
        ':id' => $post_id
    ]);

    // Címkék frissítése (töröljük a régieket és beszúrjuk az újakat)
    $conn->prepare("DELETE FROM blog_post_tags WHERE post_id = :post_id")->execute([':post_id' => $post_id]);

    if (!empty($_POST['tags']) && is_array($_POST['tags'])) {
        $tag_insert = $conn->prepare("INSERT INTO blog_post_tags (post_id, tag_id) VALUES (:post_id, :tag_id)");
        foreach ($_POST['tags'] as $tag_id) {
            $tag_insert->execute([
                ':post_id' => $post_id,
                ':tag_id' => (int)$tag_id
            ]);
        }
    }

    $_SESSION['success'] = 'Blog bejegyzés sikeresen frissítve!';
    header('Location: edit.php?id=' . $post_id . '&success=updated');
    exit;

} catch (PDOException $e) {
    error_log("Blog update error: " . $e->getMessage());
    $_SESSION['error'] = 'Hiba történt a frissítés során: ' . $e->getMessage();
    header('Location: edit.php?id=' . $post_id);
    exit;
}
