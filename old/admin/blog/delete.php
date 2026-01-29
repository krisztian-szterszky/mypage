<?php
/**
 * Admin - Blog Bejegyzés Törlése
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

// Post ID
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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
    // Bejegyzés lekérése (ellenőrzés, hogy létezik-e)
    $stmt = $conn->prepare("SELECT id, title FROM blog_posts WHERE id = :id");
    $stmt->execute([':id' => $post_id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        $_SESSION['error'] = 'A törlendő bejegyzés nem található!';
        header('Location: list.php');
        exit;
    }

    // Címkék törlése (kapcsolótábla - CASCADE által automatikus, de explicit is törölhetjük)
    $conn->prepare("DELETE FROM blog_post_tags WHERE post_id = :post_id")->execute([':post_id' => $post_id]);

    // Bejegyzés törlése
    $delete_stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = :id");
    $delete_stmt->execute([':id' => $post_id]);

    $_SESSION['success'] = 'Blog bejegyzés sikeresen törölve: "' . $post['title'] . '"';
    header('Location: list.php');
    exit;

} catch (PDOException $e) {
    error_log("Blog delete error: " . $e->getMessage());
    $_SESSION['error'] = 'Hiba történt a törlés során: ' . $e->getMessage();
    header('Location: list.php');
    exit;
}
