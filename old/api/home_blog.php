<?php
// Blog teaser API a főoldalhoz
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../blog/db.php';
require_once __DIR__ . '/../blog/functions.php';

$response = [
    'latest' => [],
    'popular' => []
];

try {
    $db = new BlogDB();
    $lang = isset($_GET['lang']) ? $_GET['lang'] : null;

    // Legfrissebb cikkek
    $response['latest'] = $db->getLatestPosts(2, $lang);

    // Legolvasottabb cikkek (views szerint)
    $response['popular'] = $db->getTopViewedPosts(2, $lang);

    // Fallback kép hozzárendelése
    $defaultImage = 'portfolio-images/portfolio-main.jpg';
    $mapImage = function($posts) use ($defaultImage) {
        return array_map(function($p) use ($defaultImage) {
            $p['featured_image'] = !empty($p['featured_image']) ? $p['featured_image'] : $defaultImage;
            return $p;
        }, $posts);
    };

    $response['latest'] = $mapImage($response['latest']);
    $response['popular'] = $mapImage($response['popular']);

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Blog teasers fetch failed']);
}
