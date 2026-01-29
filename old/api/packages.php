<?php
/**
 * Packages API
 * Returns service packages by category
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config.php';

// Database connection
$db_host = env('DB_HOST', 'localhost');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');
$db_name = env('DB_NAME', 'krisztian_db');

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }

    $conn->set_charset("utf8mb4");

    // Get category from query string
    $category = isset($_GET['category']) ? $_GET['category'] : 'VA';

    // Sanitize category
    $allowed_categories = ['VA', 'WordPress_Website', 'WordPress_Webshop', 'Landing_Page', 'Custom_Website'];
    if (!in_array($category, $allowed_categories)) {
        $category = 'VA';
    }

    $lang = isset($_GET['lang']) ? $_GET['lang'] : 'hu';

    $hasLang = false;
    $colRes = $conn->query("SHOW COLUMNS FROM service_packages LIKE 'lang'");
    if ($colRes && $colRes->num_rows > 0) {
        $hasLang = true;
    }

    $sql = "
        SELECT
            id, category, tier, title, subtitle, price, price_unit, price_period,
            hours_included, project_duration, description, highlight_badge,
            is_featured, sort_order
        FROM service_packages
        WHERE category = ? AND is_active = 1";

    if ($hasLang && $lang) {
        $sql .= " AND lang = ?";
    }

    $sql .= " ORDER BY sort_order ASC, id ASC";

    if ($hasLang && $lang) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $category, $lang);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $category);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $packages = [];

    while ($row = $result->fetch_assoc()) {
        $package_id = $row['id'];

        // Fetch features for this package
        $features_stmt = $conn->prepare("
            SELECT
                section_name, feature_name, feature_value, is_included, sort_order
            FROM service_features
            WHERE package_id = ?
            ORDER BY sort_order ASC, id ASC
        ");

        $features_stmt->bind_param("i", $package_id);
        $features_stmt->execute();
        $features_result = $features_stmt->get_result();

        $features = [];
        while ($feature = $features_result->fetch_assoc()) {
            $features[] = $feature;
        }

        $features_stmt->close();

        // Add features to package
        if ($row['highlight_badge'] === '0' || $row['highlight_badge'] === null) {
            $row['highlight_badge'] = '';
        }
        $row['features'] = $features;
        $packages[] = $row;
    }

    $stmt->close();
    $conn->close();

    // Return success response
    echo json_encode([
        'success' => true,
        'category' => $category,
        'count' => count($packages),
        'packages' => $packages
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    error_log("Packages API Error: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Hiba történt a csomagok betöltésekor',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
