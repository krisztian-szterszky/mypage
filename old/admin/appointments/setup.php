<?php
// Secure session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../config.php';

// Database connection
$db_host = env('DB_HOST', 'localhost');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');
$db_name = env('DB_NAME', 'szterszky_website');

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Kapcsolódási hiba: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$message = '';
$error = '';

// Check if tables already exist
$tables_exist = [];
$tables_to_check = [
    'appointment_services',
    'appointment_settings',
    'appointment_blocked_dates',
    'appointments',
    'appointment_email_templates'
];

foreach ($tables_to_check as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    $tables_exist[$table] = ($result && $result->num_rows > 0);
}

$all_exist = !in_array(false, $tables_exist);

// Handle installation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    $sql_file = '../../database_appointments.sql';

    if (!file_exists($sql_file)) {
        $error = "SQL fájl nem található!";
    } else {
        $sql_content = file_get_contents($sql_file);

        // Remove comments and split by semicolon
        $sql_content = preg_replace('/--.*$/m', '', $sql_content);
        $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);

        // Split statements
        $statements = array_filter(
            array_map('trim', preg_split('/;(?=(?:[^"\'`]*["\'][^"\'`]*["\'])*[^"\'`]*$)/m', $sql_content)),
            function($stmt) {
                return !empty($stmt) &&
                       stripos($stmt, 'DELIMITER') === false &&
                       stripos($stmt, 'CREATE TRIGGER') === false; // Skip triggers for now
            }
        );

        $success_count = 0;
        $errors = [];

        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (empty($statement)) continue;

            if ($conn->query($statement)) {
                $success_count++;
            } else {
                // Ignore "already exists" errors
                if (strpos($conn->error, 'already exists') === false &&
                    strpos($conn->error, 'Duplicate') === false) {
                    $errors[] = substr($statement, 0, 50) . '... : ' . $conn->error;
                } else {
                    $success_count++;
                }
            }
        }

        if (empty($errors)) {
            $message = "✓ Sikeres telepítés! $success_count SQL utasítás végrehajtva.";

            // Refresh table status
            foreach ($tables_to_check as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                $tables_exist[$table] = ($result && $result->num_rows > 0);
            }
            $all_exist = !in_array(false, $tables_exist);
        } else {
            $error = "Telepítés során hibák történtek:<br>" . implode('<br>', array_slice($errors, 0, 5));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Időpontfoglalás Telepítése - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .setup-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .setup-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .setup-header i {
            font-size: 4rem;
            color: #3498db;
            margin-bottom: 20px;
        }
        .status-grid {
            display: grid;
            gap: 10px;
            margin: 30px 0;
        }
        .status-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #ddd;
        }
        .status-item.success {
            border-left-color: #2ecc71;
            background: #d5f4e6;
        }
        .status-item.pending {
            border-left-color: #e74c3c;
            background: #fadbd8;
        }
        .status-item i {
            font-size: 1.5rem;
            margin-right: 15px;
        }
        .status-item.success i {
            color: #2ecc71;
        }
        .status-item.pending i {
            color: #e74c3c;
        }
        .install-btn {
            width: 100%;
            padding: 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .install-btn:hover {
            background: #2980b9;
        }
        .install-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .alert-success {
            background: #d5f4e6;
            color: #27ae60;
            border-left: 4px solid #2ecc71;
        }
        .alert-error {
            background: #fadbd8;
            color: #c0392b;
            border-left: 4px solid #e74c3c;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #3498db;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <i class="fas fa-calendar-check"></i>
            <h1>Időpontfoglalási Rendszer Telepítése</h1>
            <p>Adatbázis táblák és alapértelmezett adatok telepítése</p>
        </div>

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

        <h3>Adatbázis táblák állapota:</h3>
        <div class="status-grid">
            <?php foreach ($tables_exist as $table => $exists): ?>
            <div class="status-item <?php echo $exists ? 'success' : 'pending'; ?>">
                <i class="fas fa-<?php echo $exists ? 'check-circle' : 'times-circle'; ?>"></i>
                <div>
                    <strong><?php echo $table; ?></strong>
                    <br>
                    <small><?php echo $exists ? 'Telepítve' : 'Még nincs telepítve'; ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($all_exist): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <strong>Az időpontfoglalási rendszer már telepítve van!</strong>
            <br>Minden szükséges tábla létezik az adatbázisban.
        </div>
        <a href="list.php" class="install-btn" style="display: inline-block; text-align: center; text-decoration: none;">
            <i class="fas fa-arrow-right"></i> Ugrás az időpontok kezeléséhez
        a>
        <?php else: ?>
        <form method="POST">
            <button type="submit" name="install" class="install-btn">
                <i class="fas fa-download"></i> Telepítés indítása
            </button>
        </form>

        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h4><i class="fas fa-info-circle"></i> Mit fog telepíteni a rendszer?</h4>
            <ul style="margin: 15px 0; padding-left: 20px;">
                <li><strong>appointment_services</strong> - Szolgáltatások (konzultációk típusai)</li>
                <li><strong>appointment_settings</strong> - Munkaidő beállítások</li>
                <li><strong>appointment_blocked_dates</strong> - Szabadnapok, blokkolások</li>
                <li><strong>appointments</strong> - Időpontfoglalások</li>
                <li><strong>appointment_email_templates</strong> - Email sablonok</li>
            </ul>
            <p><i class="fas fa-lightbulb"></i> A rendszer 3 példa szolgáltatást és alapértelmezett beállításokat is telepít.</p>
        </div>
        <?php endif; ?>

        <a href="../dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Vissza a dashboardra
        </a>
    </div>
</body>
</html>
<?php $conn->close(); ?>
