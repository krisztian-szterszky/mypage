<?php
/**
 * Reviews API
 * REST API végpontok az értékelések kezeléséhez
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS request kezelése (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// API akció meghatározása
$action = $_GET['action'] ?? '';

$reviewsDB = new ReviewsDB();

try {
    switch ($action) {
        case 'get_reviews':
            // Értékelések lekérése
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

            $reviews = $reviewsDB->getApprovedReviews($limit, $offset);
            $total = $reviewsDB->getApprovedReviewsCount();

            echo json_encode([
                'success' => true,
                'reviews' => $reviews,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_stats':
            // Statisztikák lekérése
            $stats = $reviewsDB->getReviewStats();

            echo json_encode([
                'success' => true,
                'stats' => $stats
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'submit_review':
            // Új értékelés beküldése
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Csak POST kérés engedélyezett.');
            }

            // POST adatok beolvasása
            $input = json_decode(file_get_contents('php://input'), true);

            // Validáció
            $name = sanitizeInput($input['name'] ?? '');
            $rating = (int)($input['rating'] ?? 0);
            $review_text = sanitizeInput($input['review_text'] ?? '');

            if (empty($name)) {
                throw new Exception('A név megadása kötelező.');
            }

            if (strlen($name) < 2 || strlen($name) > 100) {
                throw new Exception('A név hossza 2 és 100 karakter között kell legyen.');
            }

            if ($rating < 1 || $rating > 5) {
                throw new Exception('Az értékelés 1 és 5 között kell legyen.');
            }

            if (empty($review_text)) {
                throw new Exception('Az értékelő szöveg megadása kötelező.');
            }

            if (strlen($review_text) < 10) {
                throw new Exception('Az értékelő szöveg legalább 10 karakter hosszú kell legyen.');
            }

            if (strlen($review_text) > 1000) {
                throw new Exception('Az értékelő szöveg maximum 1000 karakter hosszú lehet.');
            }

            // IP cím és user agent rögzítése
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

            // Rate limiting ellenőrzés (opcionális)
            // checkRateLimit($ip_address);

            // Értékelés mentése
            $result = $reviewsDB->createReview($name, $rating, $review_text, $ip_address, $user_agent);

            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            break;

        default:
            throw new Exception('Érvénytelen akció.');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
