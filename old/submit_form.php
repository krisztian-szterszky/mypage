<?php
// ==========================================
// Contact Form & Newsletter Handler
// ==========================================

// Load configuration
require_once __DIR__ . '/config.php';

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set content type to JSON
header('Content-Type: application/json');

// CORS Configuration - Restrict to specific origins
$allowed_origins = array_filter(array_map('trim', explode(',', env('ALLOWED_ORIGINS', 'https://szterszkykrisztian.hu'))));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Configuration from environment variables
// Load API keys from .env file
define('MAILERLITE_API_KEY', env('MAILERLITE_API_KEY'));

// Response array
$response = [
    'success' => false,
    'message' => ''
];

try {
    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // ==========================================
    // Validate and Sanitize Input
    // ==========================================

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // Validate required fields
    if (empty($name)) {
        throw new Exception('A név mező kötelező');
    }

    if (empty($email)) {
        throw new Exception('Az email cím kötelező');
    }

    if (empty($subject)) {
        throw new Exception('A tárgy mező kötelező');
    }

    if (empty($message)) {
        throw new Exception('Az üzenet mező kötelező');
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Érvénytelen email cím formátum');
    }

    // Sanitize inputs
    $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    // Additional validation
    if (strlen($name) < 2 || strlen($name) > 100) {
        throw new Exception('A név hossza 2-100 karakter között kell legyen');
    }

    if (strlen($subject) < 3 || strlen($subject) > 200) {
        throw new Exception('A tárgy hossza 3-200 karakter között kell legyen');
    }

    if (strlen($message) < 10 || strlen($message) > 2000) {
        throw new Exception('Az üzenet hossza 10-2000 karakter között kell legyen');
    }

    // ==========================================
    // Database Connection
    // ==========================================

    $servername = env('DB_HOST', 'localhost');
    $username = env('DB_USER');
    $password = env('DB_PASS');
    $dbname = env('DB_NAME');

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        error_log("Database connection failed: " . $conn->connect_error);
        throw new Exception('Adatbázis kapcsolódási hiba történt');
    }

    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");

    // ==========================================
    // Insert into Database
    // ==========================================

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");

    if (!$stmt) {
        error_log("Prepare statement failed: " . $conn->error);
        throw new Exception('Adatbázis hiba történt');
    }

    $stmt->bind_param("ssss", $name, $email, $subject, $message);

    if (!$stmt->execute()) {
        error_log("Execute statement failed: " . $stmt->error);
        throw new Exception('Az üzenet mentése sikertelen volt');
    }

    $stmt->close();

    // ==========================================
    // Send Email Notification
    // ==========================================

    $to = env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu');
    $email_subject = "Új kapcsolatfelvételi üzenet: " . $subject;

    $email_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #28313A; color: #F4D740; padding: 20px; text-align: center; }
            .content { background: #f4f4f4; padding: 20px; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #28313A; }
            .value { color: #51636D; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Új Kapcsolatfelvételi Üzenet</h2>
            </div>
            <div class='content'>
                <div class='field'>
                    <span class='label'>Név:</span><br>
                    <span class='value'>" . $name . "</span>
                </div>
                <div class='field'>
                    <span class='label'>Email:</span><br>
                    <span class='value'>" . $email . "</span>
                </div>
                <div class='field'>
                    <span class='label'>Tárgy:</span><br>
                    <span class='value'>" . $subject . "</span>
                </div>
                <div class='field'>
                    <span class='label'>Üzenet:</span><br>
                    <span class='value'>" . nl2br($message) . "</span>
                </div>
                <div class='field'>
                    <span class='label'>Dátum:</span><br>
                    <span class='value'>" . date('Y-m-d H:i:s') . "</span>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";

    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: no-reply@szterszkykrisztian.hu\r\n";
    $headers .= "Reply-To: " . $email . "\r\n";

    // Send email
    $email_sent = @mail($to, $email_subject, $email_body, $headers);

    if (!$email_sent) {
        error_log("Email sending failed for: " . $email);
        // Don't throw exception, message was saved to database
    }

    // ==========================================
    // Send Auto-Reply to User
    // ==========================================

    $auto_reply_subject = "Köszönjük az üzenetet - Szterszky Krisztián";
    $auto_reply_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #28313A; color: #F4D740; padding: 20px; text-align: center; }
            .content { padding: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Köszönjük az üzenetet!</h2>
            </div>
            <div class='content'>
                <p>Kedves " . $name . "!</p>
                <p>Köszönjük, hogy kapcsolatba lépett velünk. Üzenetét megkaptuk és hamarosan válaszolunk rá.</p>
                <p>Az Ön üzenete:</p>
                <p style='background: #f4f4f4; padding: 15px; border-left: 4px solid #F4D740;'>" . nl2br($message) . "</p>
                <p>Üdvözlettel,<br><strong>Szterszky Krisztián</strong><br>Virtuális Asszisztens & Webfejlesztő</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $auto_reply_headers = "MIME-Version: 1.0" . "\r\n";
    $auto_reply_headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $auto_reply_headers .= "From: info@szterszkykrisztian.hu" . "\r\n";

    @mail($email, $auto_reply_subject, $auto_reply_body, $auto_reply_headers);

    // ==========================================
    // Close Database Connection
    // ==========================================

    $conn->close();

    // ==========================================
    // Success Response
    // ==========================================

    $response['success'] = true;
    $response['message'] = 'Köszönjük az üzenetet! Hamarosan felvesszük Önnel a kapcsolatot.';

} catch (Exception $e) {
    // Error response
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    error_log("Contact form error: " . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>
