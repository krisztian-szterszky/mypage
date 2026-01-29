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

// Handle test email
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_type = $_POST['test_type'] ?? '';
    $test_email = trim($_POST['test_email'] ?? '');

    if (empty($test_email) || !filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Érvényes email címet adj meg!";
    } else {
        require_once '../../appointments/email_smtp.php';
        $emailer = new SMTPEmailer($conn);

        if ($test_type === 'simple') {
            // Simple SMTP email test
            $subject = "Teszt Email - Időpontfoglalási Rendszer";
            $body = "<html><body>";
            $body .= "<h2>Teszt Email</h2>";
            $body .= "<p>Ha ezt az emailt látod, az SMTP email rendszer működik!</p>";
            $body .= "<p><strong>Teszt időpont:</strong> " . date('Y-m-d H:i:s') . "</p>";
            $body .= "<p><strong>SMTP Host:</strong> " . env('SMTP_HOST', 'Nincs beállítva') . "</p>";
            $body .= "<p><strong>SMTP Port:</strong> " . env('SMTP_PORT', 'Nincs beállítva') . "</p>";
            $body .= "<p>Szterszky Krisztián - Időpontfoglalási Rendszer</p>";
            $body .= "</body></html>";

            if ($emailer->sendEmail($test_email, $subject, $body)) {
                $message = "✓ Teszt email sikeresen elküldve a következő címre: $test_email<br>";
                $message .= "<small>Ellenőrizd az inbox és spam mappát is!</small>";
            } else {
                $error = "✗ Email küldése sikertelen! Ellenőrizd az SMTP beállításokat a .env fájlban.";
            }

        } elseif ($test_type === 'booking_confirmation') {
            // Test with real appointment (create a fake one)

            // Get first active service
            $service_result = $conn->query("SELECT id FROM appointment_services WHERE is_active = 1 LIMIT 1");
            if ($service_result->num_rows === 0) {
                $error = "Nincs aktív szolgáltatás! Hozz létre egyet először.";
            } else {
                $service = $service_result->fetch_assoc();
                $service_id = $service['id'];

                // Create test appointment
                $test_date = date('Y-m-d', strtotime('+7 days'));
                $test_time = '10:00:00';
                $duration = 60;
                $status = 'confirmed';

                $stmt = $conn->prepare("
                    INSERT INTO appointments
                    (service_id, appointment_date, appointment_time, duration_minutes, client_name, client_email, client_phone, client_message, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $test_name = "Teszt Felhasználó";
                $test_phone = "+36 20 123 4567";
                $test_message = "Ez egy teszt foglalás az email rendszer teszteléséhez.";

                $stmt->bind_param("issississs", $service_id, $test_date, $test_time, $duration, $test_name, $test_email, $test_phone, $test_message, $status);

                if ($stmt->execute()) {
                    $test_appointment_id = $stmt->insert_id;
                    $stmt->close();

                    // Send test emails
                    $client_sent = $emailer->sendClientConfirmation($test_appointment_id);
                    $admin_sent = $emailer->sendAdminNotification($test_appointment_id);

                    // Delete test appointment
                    $conn->query("DELETE FROM appointments WHERE id = $test_appointment_id");

                    if ($client_sent && $admin_sent) {
                        $message = "✓ Teszt emailek sikeresen elküldve!<br>";
                        $message .= "- Ügyfél email: $test_email ✓<br>";
                        $message .= "- Admin email: " . env('ADMIN_EMAIL') . " ✓";
                    } elseif ($client_sent) {
                        $message = "⚠ Ügyfél email elküldve, de admin email sikertelen!";
                    } elseif ($admin_sent) {
                        $error = "⚠ Admin email elküldve, de ügyfél email sikertelen!";
                    } else {
                        $error = "✗ Mindkét email küldése sikertelen! Ellenőrizd az error log-ot.";
                    }
                } else {
                    $error = "Teszt foglalás létrehozása sikertelen!";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Rendszer Tesztelése - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .test-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .test-option {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        .test-option h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .test-option p {
            color: #7f8c8d;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
        }
        .btn-test {
            padding: 12px 30px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-test:hover {
            background: #2980b9;
        }
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
        }
        .info-box h4 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        .info-box ul {
            margin-left: 20px;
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
            <a href="create.php" class="nav-item">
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
            <a href="test_email.php" class="nav-item active">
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
                <i class="fas fa-envelope-open-text"></i>
                Email Rendszer Tesztelése
            </h1>
            <p>Ellenőrizd, hogy az email értesítések működnek-e</p>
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

        <div class="test-container">
            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> Fontos információk:</h4>
                <ul>
                    <li><strong>Admin email:</strong> <?php echo htmlspecialchars(env('ADMIN_EMAIL', 'Nincs beállítva')); ?></li>
                    <li>Az emailek a <strong>spam mappába</strong> is kerülhetnek!</li>
                    <li>Ellenőrizd a PHP error log-ot részletes információkért</li>
                    <li>Production szerveren SMTP használata javasolt</li>
                </ul>
            </div>

            <!-- Test Option 1: Simple Email -->
            <div class="test-option">
                <h3><i class="fas fa-paper-plane"></i> Egyszerű Teszt Email</h3>
                <p>Egyszerű teszt email küldése PHP mail() funkcióval</p>

                <form method="POST">
                    <input type="hidden" name="test_type" value="simple">
                    <div class="form-group">
                        <label for="test_email_1">Email cím:</label>
                        <input type="email" id="test_email_1" name="test_email" required placeholder="pelda@email.com">
                    </div>
                    <button type="submit" class="btn-test">
                        <i class="fas fa-envelope"></i> Teszt Email Küldése
                    </button>
                </form>
            </div>

            <!-- Test Option 2: Booking Confirmation -->
            <div class="test-option">
                <h3><i class="fas fa-calendar-check"></i> Foglalás Visszaigazolás Teszt</h3>
                <p>Teljes email rendszer tesztelése (ügyfél + admin email sablonokkal)</p>

                <form method="POST">
                    <input type="hidden" name="test_type" value="booking_confirmation">
                    <div class="form-group">
                        <label for="test_email_2">Teszt email cím:</label>
                        <input type="email" id="test_email_2" name="test_email" required placeholder="pelda@email.com">
                        <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                            Erre a címre fog érkezni a teszt visszaigazolás
                        </small>
                    </div>
                    <button type="submit" class="btn-test">
                        <i class="fas fa-vial"></i> Teljes Rendszer Tesztelése
                    </button>
                </form>
            </div>

            <div style="margin-top: 40px; padding: 20px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                <h4 style="color: #856404; margin-bottom: 10px;">
                    <i class="fas fa-exclamation-triangle"></i> Hibaelhárítás
                </h4>
                <p style="color: #856404; margin: 0;">
                    Ha nem érkezik email, ellenőrizd:
                </p>
                <ol style="color: #856404; margin: 10px 0 0 20px;">
                    <li>Spam/levélszemét mappát</li>
                    <li>PHP error log-ot: <code>/var/log/apache2/error.log</code></li>
                    <li>Szerver email beállításokat (sendmail, SMTP)</li>
                    <li>Olvass el: <a href="../../EMAIL_ERTESITESEK_UTMUTATO.md" target="_blank">EMAIL_ERTESITESEK_UTMUTATO.md</a></li>
                </ol>
            </div>

            <a href="list.php" style="display: inline-block; margin-top: 30px; color: #3498db; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Vissza az időpontokhoz
            </a>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
