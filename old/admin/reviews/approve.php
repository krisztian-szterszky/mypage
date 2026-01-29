<?php
/**
 * Értékelés jóváhagyása
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../reviews/db.php';

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$reviewId = (int)$_GET['id'];
$reviewsDB = new ReviewsDB();

// Státusz frissítése approved-ra
if ($reviewsDB->updateReviewStatus($reviewId, 'approved')) {
    $_SESSION['success_message'] = 'Értékelés sikeresen jóváhagyva!';
} else {
    $_SESSION['error_message'] = 'Hiba történt az értékelés jóváhagyása során.';
}

// Visszairányítás a listához
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'list.php';
header('Location: ' . $referer);
exit;
