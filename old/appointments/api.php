<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';

// Database connection
function getDB() {
    $db_host = env('DB_HOST', 'localhost');
    $db_user = env('DB_USER', 'root');
    $db_pass = env('DB_PASS', '');
    $db_name = env('DB_NAME', 'szterszky_website');

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}

function getSetting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT setting_value FROM appointment_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $value = $result->fetch_assoc()['setting_value'];
        $stmt->close();
        return $value;
    }

    $stmt->close();
    return $default;
}

$conn = getDB();
$action = $_GET['action'] ?? '';

// ==========================================
// GET SERVICES
// ==========================================
if ($action === 'get_services') {
    $stmt = $conn->query("SELECT id, name, description, duration_minutes, price, color FROM appointment_services WHERE is_active = 1 ORDER BY display_order ASC, name ASC");
    $services = [];

    while ($row = $stmt->fetch_assoc()) {
        $services[] = $row;
    }

    echo json_encode(['success' => true, 'services' => $services]);
    exit;
}

// ==========================================
// GET AVAILABLE SLOTS
// ==========================================
else if ($action === 'get_available_slots') {
    $service_id = (int)($_GET['service_id'] ?? 0);
    $date = $_GET['date'] ?? '';

    if (!$service_id || !$date) {
        echo json_encode(['success' => false, 'error' => 'Service ID and date required']);
        exit;
    }

    // Get service
    $stmt = $conn->prepare("SELECT duration_minutes FROM appointment_services WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Service not found']);
        exit;
    }

    $service = $result->fetch_assoc();
    $duration = $service['duration_minutes'];
    $stmt->close();

    // Get settings
    $working_hours_json = getSetting($conn, 'working_hours', '{}');
    $working_hours = json_decode($working_hours_json, true);
    $slot_interval = (int)getSetting($conn, 'slot_interval', '30');
    $buffer = (int)getSetting($conn, 'booking_buffer', '15');
    $min_notice = (int)getSetting($conn, 'min_booking_notice', '24');

    // Check if date is valid
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$date_obj) {
        echo json_encode(['success' => false, 'error' => 'Invalid date']);
        exit;
    }

    // Check if too early
    $now = new DateTime();
    $min_booking_time = clone $now;
    $min_booking_time->modify("+$min_notice hours");

    if ($date_obj < $min_booking_time) {
        echo json_encode(['success' => false, 'error' => 'Date too soon', 'slots' => []]);
        exit;
    }

    // Get day of week
    $day_of_week = strtolower($date_obj->format('l'));
    $day_schedule = $working_hours[$day_of_week] ?? null;

    if (!$day_schedule || !($day_schedule['enabled'] ?? false)) {
        echo json_encode(['success' => true, 'slots' => [], 'message' => 'Closed on this day']);
        exit;
    }

    // Check if date is blocked
    $stmt = $conn->prepare("SELECT * FROM appointment_blocked_dates WHERE (date = ? OR (is_recurring = 1 AND DATE_FORMAT(date, '%m-%d') = DATE_FORMAT(?, '%m-%d')))");
    $stmt->bind_param("ss", $date, $date);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['success' => true, 'slots' => [], 'message' => 'Blocked date']);
        exit;
    }
    $stmt->close();

    // Generate time slots
    $start_time = $day_schedule['start'];
    $end_time = $day_schedule['end'];

    $slots = [];
    $current_time = DateTime::createFromFormat('H:i', $start_time);
    $end_time_obj = DateTime::createFromFormat('H:i', $end_time);

    while ($current_time < $end_time_obj) {
        $slot_start = $current_time->format('H:i');
        $slot_end = clone $current_time;
        $slot_end->modify("+{$duration} minutes");

        // Check if slot end is within working hours
        if ($slot_end > $end_time_obj) {
            break;
        }

        // Check if slot is in the future (if today)
        $slot_datetime = DateTime::createFromFormat('Y-m-d H:i', "$date $slot_start");
        if ($slot_datetime < $min_booking_time) {
            $current_time->modify("+{$slot_interval} minutes");
            continue;
        }

        // Check if slot is available (no conflicts)
        $slot_end_str = $slot_end->format('H:i');

        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM appointments
            WHERE appointment_date = ?
            AND status NOT IN ('cancelled')
            AND (
                (appointment_time < ? AND DATE_ADD(CONCAT(appointment_date, ' ', appointment_time), INTERVAL (duration_minutes + ?) MINUTE) > ?)
                OR (appointment_time >= ? AND appointment_time < ?)
            )
        ");
        $stmt->bind_param("ssiiss", $date, $slot_end_str, $buffer, $slot_start, $slot_start, $slot_end_str);
        $stmt->execute();
        $result = $stmt->get_result();
        $conflict_count = $result->fetch_assoc()['count'];
        $stmt->close();

        if ($conflict_count === 0) {
            $slots[] = [
                'time' => $slot_start,
                'display' => $slot_start
            ];
        }

        $current_time->modify("+{$slot_interval} minutes");
    }

    echo json_encode(['success' => true, 'slots' => $slots]);
    exit;
}

// ==========================================
// CREATE BOOKING
// ==========================================
else if ($action === 'create_booking') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'POST required']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $service_id = (int)($data['service_id'] ?? 0);
    $date = $data['date'] ?? '';
    $time = $data['time'] ?? '';
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $message = trim($data['message'] ?? '');

    // Validation
    if (!$service_id || !$date || !$time || !$name || !$email) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid email']);
        exit;
    }

    // Get service
    $stmt = $conn->prepare("SELECT duration_minutes, name FROM appointment_services WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Service not found']);
        exit;
    }

    $service = $result->fetch_assoc();
    $duration = $service['duration_minutes'];
    $service_name = $service['name'];
    $stmt->close();

    // Check for conflicts again
    $time_end = date('H:i', strtotime($time) + ($duration * 60));
    $buffer = (int)getSetting($conn, 'booking_buffer', '15');

    $stmt = $conn->prepare("
        SELECT COUNT(*) as count
        FROM appointments
        WHERE appointment_date = ?
        AND status NOT IN ('cancelled')
        AND (
            (appointment_time < ? AND DATE_ADD(CONCAT(appointment_date, ' ', appointment_time), INTERVAL (duration_minutes + ?) MINUTE) > ?)
            OR (appointment_time >= ? AND appointment_time < ?)
        )
    ");
    $stmt->bind_param("ssiiss", $date, $time_end, $buffer, $time, $time, $time_end);
    $stmt->execute();
    $result = $stmt->get_result();
    $conflict_count = $result->fetch_assoc()['count'];
    $stmt->close();

    if ($conflict_count > 0) {
        echo json_encode(['success' => false, 'error' => 'Time slot no longer available']);
        exit;
    }

    // Generate confirmation token
    $token = bin2hex(random_bytes(32));

    // Get IP address
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    // Check if admin confirmation is required
    $confirmation_required = getSetting($conn, 'confirmation_required', '1') === '1';
    $initial_status = $confirmation_required ? 'pending' : 'confirmed';

    // Insert appointment
    $stmt = $conn->prepare("
        INSERT INTO appointments
        (service_id, appointment_date, appointment_time, duration_minutes, client_name, client_email, client_phone, client_message, status, confirmation_token, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issississss", $service_id, $date, $time, $duration, $name, $email, $phone, $message, $initial_status, $token, $ip);

    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to create appointment']);
        exit;
    }

    $appointment_id = $stmt->insert_id;
    $stmt->close();

    // Send email notifications (SMTP version for tarhely.hu)
    require_once __DIR__ . '/email_smtp.php';
    $emailer = new SMTPEmailer($conn);

    // Send confirmation to client
    $client_email_sent = $emailer->sendClientConfirmation($appointment_id);

    // Send notification to admin
    $admin_email_sent = $emailer->sendAdminNotification($appointment_id);

    // Log email results
    error_log("Appointment $appointment_id created. Client email: " . ($client_email_sent ? 'sent' : 'failed') . ", Admin email: " . ($admin_email_sent ? 'sent' : 'failed'));

    echo json_encode([
        'success' => true,
        'appointment_id' => $appointment_id,
        'message' => $confirmation_required ?
            'Foglalásod rögzítve! Hamarosan email értesítést kapsz a jóváhagyásról.' :
            'Foglalásod megerősítve! Email értesítést küldtünk.'
    ]);
    exit;
}

else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

$conn->close();
?>
