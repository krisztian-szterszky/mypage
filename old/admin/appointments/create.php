<?php
// Secure session configuration
ini_set('session.cookie_httponly', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../config.php';
$conn = getDatabase();

$message = '';
$error = '';

// Get settings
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = (int)$_POST['service_id'];
    $date = trim($_POST['date']);
    $time = trim($_POST['time']);
    $client_name = trim($_POST['client_name']);
    $client_email = trim($_POST['client_email']);
    $client_phone = trim($_POST['client_phone'] ?? '');
    $client_message = trim($_POST['client_message'] ?? '');
    $status = $_POST['status'] ?? 'confirmed'; // Admin can set initial status
    $send_email = isset($_POST['send_email']);

    // Validation
    if (empty($service_id) || empty($date) || empty($time) || empty($client_name) || empty($client_email)) {
        $error = "Kötelező mezők hiányoznak!";
    } elseif (!filter_var($client_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Érvénytelen email cím!";
    } else {
        // Get service details
        $stmt = $conn->prepare("SELECT duration_minutes, name FROM appointment_services WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $service_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $error = "Szolgáltatás nem található!";
        } else {
            $service = $result->fetch_assoc();
            $duration = $service['duration_minutes'];
            $service_name = $service['name'];
            $stmt->close();

            // Check for conflicts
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
                $error = "Az időpont már foglalt! Válassz másik időpontot.";
            } else {
                // Create appointment
                $token = bin2hex(random_bytes(32));
                $ip = $_SERVER['REMOTE_ADDR'] ?? '';

                $stmt = $conn->prepare("
                    INSERT INTO appointments
                    (service_id, appointment_date, appointment_time, duration_minutes, client_name, client_email, client_phone, client_message, status, confirmation_token, ip_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("issississss", $service_id, $date, $time, $duration, $client_name, $client_email, $client_phone, $client_message, $status, $token, $ip);

                if ($stmt->execute()) {
                    $appointment_id = $stmt->insert_id;
                    $stmt->close();

                    $message = "Foglalás sikeresen létrehozva! (ID: $appointment_id)";

                    // Send emails if requested
                    if ($send_email) {
                        require_once '../../appointments/email_smtp.php';
                        $emailer = new SMTPEmailer($conn);

                        $client_email_sent = $emailer->sendClientConfirmation($appointment_id);
                        $admin_email_sent = $emailer->sendAdminNotification($appointment_id);

                        if ($client_email_sent && $admin_email_sent) {
                            $message .= "<br>Email értesítések elküldve (ügyfél + admin).";
                        } elseif ($client_email_sent) {
                            $message .= "<br>Ügyfél email elküldve, de admin email sikertelen.";
                        } elseif ($admin_email_sent) {
                            $message .= "<br>Admin email elküldve, de ügyfél email sikertelen.";
                        } else {
                            $message .= "<br>Email értesítések küldése sikertelen!";
                        }
                    }
                } else {
                    $error = "Hiba történt a foglalás létrehozása során: " . $stmt->error;
                }
            }
        }
    }
}

// Get services for dropdown
$services = [];
$services_result = $conn->query("SELECT id, name, duration_minutes, price FROM appointment_services WHERE is_active = 1 ORDER BY display_order ASC, name ASC");
while ($row = $services_result->fetch_assoc()) {
    $services[] = $row;
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Új Foglalás - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 30px auto;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        .form-group-full {
            grid-column: 1 / -1;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-group label .required {
            color: #e74c3c;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="tel"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3498db;
            outline: none;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .info-box.warning {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .checkbox-group label {
            margin: 0;
            font-weight: normal;
            cursor: pointer;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #27ae60;
            color: white;
        }
        .btn-primary:hover {
            background: #229954;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        .service-info {
            display: none;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .service-info.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-user-shield"></i>
            <h2>Admin Panel</h2>
        </div>

        <nav class="sidebar-nav">
            <a href="../dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            <a href="list.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                Időpontfoglalások
            </a>
            <a href="create.php" class="nav-item active">
                <i class="fas fa-plus-circle"></i>
                Új Foglalás
            </a>
            <a href="services.php" class="nav-item">
                <i class="fas fa-briefcase"></i>
                Szolgáltatások
            </a>
            <a href="settings.php" class="nav-item">
                <i class="fas fa-cog"></i>
                Beállítások
            </a>
            <a href="email_templates.php" class="nav-item">
                <i class="fas fa-envelope"></i>
                Email Sablonok
            </a>
            <a href="test_email.php" class="nav-item">
                <i class="fas fa-envelope-open-text"></i>
                Email Teszt
            </a>
            <a href="../logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i>
                Kijelentkezés
            </a>
        </nav>

        <div class="sidebar-footer">
            <p>Bejelentkezve mint:</p>
            <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header class="content-header">
            <h1>
                <i class="fas fa-plus-circle"></i>
                Új Foglalás Létrehozása
            </h1>
            <p>Manuális foglalás rögzítése (pl. telefonos megrendelés)</p>
        </header>

        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <div class="form-container">
            <div class="info-box">
                <strong><i class="fas fa-info-circle"></i> Ütközés védelem:</strong>
                A rendszer automatikusan ellenőrzi, hogy az időpont elérhető-e. Ha már foglalt, hibaüzenetet kapsz.
            </div>

            <form method="POST" id="bookingForm">
                <div class="form-grid">
                    <!-- Service Selection -->
                    <div class="form-group form-group-full">
                        <label for="service_id">
                            <i class="fas fa-briefcase"></i> Szolgáltatás <span class="required">*</span>
                        </label>
                        <select id="service_id" name="service_id" required onchange="showServiceInfo()">
                            <option value="">-- Válassz szolgáltatást --</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['id']; ?>"
                                    data-duration="<?php echo $service['duration_minutes']; ?>"
                                    data-price="<?php echo $service['price']; ?>">
                                <?php echo htmlspecialchars($service['name']); ?>
                                (<?php echo $service['duration_minutes']; ?> perc)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="serviceInfo" class="service-info">
                            <strong>Időtartam:</strong> <span id="serviceDuration"></span> perc<br>
                            <strong>Díj:</strong> <span id="servicePrice"></span> Ft
                        </div>
                    </div>

                    <!-- Date & Time -->
                    <div class="form-group">
                        <label for="date">
                            <i class="fas fa-calendar"></i> Dátum <span class="required">*</span>
                        </label>
                        <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="time">
                            <i class="fas fa-clock"></i> Időpont <span class="required">*</span>
                        </label>
                        <input type="time" id="time" name="time" required>
                        <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                            Ellenőrizd, hogy az időpont elérhető-e!
                        </small>
                    </div>

                    <!-- Client Info -->
                    <div class="form-group">
                        <label for="client_name">
                            <i class="fas fa-user"></i> Ügyfél neve <span class="required">*</span>
                        </label>
                        <input type="text" id="client_name" name="client_name" required placeholder="Teljes név">
                    </div>

                    <div class="form-group">
                        <label for="client_email">
                            <i class="fas fa-envelope"></i> Email cím <span class="required">*</span>
                        </label>
                        <input type="email" id="client_email" name="client_email" required placeholder="email@example.com">
                    </div>

                    <div class="form-group">
                        <label for="client_phone">
                            <i class="fas fa-phone"></i> Telefonszám
                        </label>
                        <input type="tel" id="client_phone" name="client_phone" placeholder="+36 20 123 4567">
                    </div>

                    <div class="form-group">
                        <label for="status">
                            <i class="fas fa-flag"></i> Kezdeti státusz
                        </label>
                        <select id="status" name="status">
                            <option value="confirmed">Megerősített</option>
                            <option value="pending">Függőben</option>
                        </select>
                    </div>

                    <!-- Message -->
                    <div class="form-group form-group-full">
                        <label for="client_message">
                            <i class="fas fa-comment"></i> Megjegyzés / Üzenet
                        </label>
                        <textarea id="client_message" name="client_message" placeholder="Opcionális üzenet vagy belső megjegyzés..."></textarea>
                    </div>
                </div>

                <!-- Email Option -->
                <div class="checkbox-group">
                    <input type="checkbox" id="send_email" name="send_email" checked>
                    <label for="send_email">
                        <i class="fas fa-envelope"></i> Email értesítések küldése (ügyfél + admin)
                    </label>
                </div>

                <div class="info-box warning">
                    <strong><i class="fas fa-exclamation-triangle"></i> Figyelem:</strong>
                    Ellenőrizd, hogy a dátum és időpont valóban elérhető-e! A rendszer megakadályozza az ütközéseket, de előtte nézd meg a foglalásokat.
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Foglalás Létrehozása
                    </button>
                    <a href="list.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Vissza
                    </a>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Show service info when service is selected
        function showServiceInfo() {
            const select = document.getElementById('service_id');
            const option = select.options[select.selectedIndex];
            const infoBox = document.getElementById('serviceInfo');

            if (option.value) {
                const duration = option.getAttribute('data-duration');
                const price = option.getAttribute('data-price');

                document.getElementById('serviceDuration').textContent = duration;
                document.getElementById('servicePrice').textContent = parseInt(price).toLocaleString('hu-HU');

                infoBox.classList.add('active');
            } else {
                infoBox.classList.remove('active');
            }
        }

        // Form validation before submit
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const serviceId = document.getElementById('service_id').value;
            const date = document.getElementById('date').value;
            const time = document.getElementById('time').value;

            if (!serviceId || !date || !time) {
                e.preventDefault();
                alert('Kérlek töltsd ki az összes kötelező mezőt!');
                return false;
            }

            // Confirm submission
            if (!confirm('Biztosan létrehozod ezt a foglalást?')) {
                e.preventDefault();
                return false;
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
