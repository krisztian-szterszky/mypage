<?php
/**
 * Quote Request API
 * Handles quote request submissions
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed'
    ]);
    exit;
}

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

    // Validate and sanitize input
    $package_id = isset($_POST['package_id']) ? intval($_POST['package_id']) : null;
    $package_name = isset($_POST['package_name']) ? trim($_POST['package_name']) : '';
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $company = isset($_POST['company']) ? trim($_POST['company']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // Validation
    if (empty($name)) {
        throw new Exception('A név megadása kötelező');
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Érvényes email cím megadása kötelező');
    }

    // Get client info
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    // Insert quote request
    $stmt = $conn->prepare("
        INSERT INTO quote_requests
        (package_id, package_name, name, email, phone, company, message, ip_address, user_agent, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')
    ");

    $stmt->bind_param(
        "issssssss",
        $package_id,
        $package_name,
        $name,
        $email,
        $phone,
        $company,
        $message,
        $ip_address,
        $user_agent
    );

    if (!$stmt->execute()) {
        throw new Exception('Hiba történt az adatok mentése során');
    }

    $quote_id = $conn->insert_id;
    $stmt->close();

    // Send notification email
    $to = env('CONTACT_EMAIL', 'info@szterszkykrisztian.hu');
    $subject = "Új ajánlatkérés: $package_name";

    $email_body = "Új ajánlatkérés érkezett a weboldalról.\n\n";
    $email_body .= "Csomag: $package_name\n";
    $email_body .= "Név: $name\n";
    $email_body .= "Email: $email\n";
    $email_body .= "Telefon: $phone\n";
    $email_body .= "Cég: $company\n";
    $email_body .= "Üzenet: $message\n\n";
    $email_body .= "Ajánlatkérés ID: #$quote_id\n";
    $email_body .= "Dátum: " . date('Y-m-d H:i:s') . "\n";

    $headers = "From: noreply@szterszkykrisztian.hu\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    @mail($to, $subject, $email_body, $headers);

    // Send confirmation email to client
    $client_subject = "Ajánlatkérés visszaigazolása - Szterszky Krisztián";

    $client_body = "Kedves $name!\n\n";
    $client_body .= "Köszönöm az ajánlatkérését! Hamarosan felveszem Önnel a kapcsolatot.\n\n";
    $client_body .= "Az Ön által kiválasztott csomag: $package_name\n\n";
    $client_body .= "Üdvözlettel,\n";
    $client_body .= "Szterszky Krisztián\n";
    $client_body .= "Virtuális Asszisztens & Webfejlesztő\n";
    $client_body .= "Tel: +36-20-971-2682\n";
    $client_body .= "Web: https://szterszkykrisztian.hu\n";

    $client_headers = "From: Szterszky Krisztián <info@szterszkykrisztian.hu>\r\n";
    $client_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    @mail($email, $client_subject, $client_body, $client_headers);

    $conn->close();

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Ajánlatkérését sikeresen elküldtük!',
        'quote_id' => $quote_id
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("Quote Request Error: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
