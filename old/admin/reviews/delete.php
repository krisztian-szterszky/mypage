<?php
/**
 * Értékelés törlése
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once __DIR__ . '/../../config.php';

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$reviewId = (int)$_GET['id'];

try {
    $conn = new PDO(
        "mysql:host=" . env('DB_HOST', 'localhost') . ";dbname=" . env('DB_NAME', 'szterszky_website') . ";charset=utf8mb4",
        env('DB_USER', 'root'),
        env('DB_PASS', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$reviewId]);

    $_SESSION['success_message'] = 'Értékelés sikeresen törölve!';
} catch (PDOException $e) {
    $_SESSION['error_message'] = 'Hiba történt az értékelés törlése során: ' . $e->getMessage();
}

// Visszairányítás a listához
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'list.php';
header('Location: ' . $referer);
exit;
