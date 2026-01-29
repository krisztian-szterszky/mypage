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

$conn = getDatabase();

$message = '';
$error = '';

// Helper function to get setting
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

// Helper function to update setting
function updateSetting($conn, $key, $value, $description = null) {
    $stmt = $conn->prepare("INSERT INTO appointment_settings (setting_key, setting_value, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, description = ?");
    $stmt->bind_param("sssss", $key, $value, $description, $value, $description);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_working_hours') {
        $working_hours = [
            'monday' => [
                'enabled' => isset($_POST['monday_enabled']),
                'start' => $_POST['monday_start'] ?? '09:00',
                'end' => $_POST['monday_end'] ?? '17:00'
            ],
            'tuesday' => [
                'enabled' => isset($_POST['tuesday_enabled']),
                'start' => $_POST['tuesday_start'] ?? '09:00',
                'end' => $_POST['tuesday_end'] ?? '17:00'
            ],
            'wednesday' => [
                'enabled' => isset($_POST['wednesday_enabled']),
                'start' => $_POST['wednesday_start'] ?? '09:00',
                'end' => $_POST['wednesday_end'] ?? '17:00'
            ],
            'thursday' => [
                'enabled' => isset($_POST['thursday_enabled']),
                'start' => $_POST['thursday_start'] ?? '09:00',
                'end' => $_POST['thursday_end'] ?? '17:00'
            ],
            'friday' => [
                'enabled' => isset($_POST['friday_enabled']),
                'start' => $_POST['friday_start'] ?? '09:00',
                'end' => $_POST['friday_end'] ?? '17:00'
            ],
            'saturday' => [
                'enabled' => isset($_POST['saturday_enabled']),
                'start' => $_POST['saturday_start'] ?? '10:00',
                'end' => $_POST['saturday_end'] ?? '14:00'
            ],
            'sunday' => [
                'enabled' => isset($_POST['sunday_enabled']),
                'start' => $_POST['sunday_start'] ?? '10:00',
                'end' => $_POST['sunday_end'] ?? '14:00'
            ]
        ];

        if (updateSetting($conn, 'working_hours', json_encode($working_hours), 'Heti munkaidő beállítások')) {
            $message = "Munkaidő beállítások mentve!";
        } else {
            $error = "Hiba történt a mentés során.";
        }
    } elseif ($action === 'update_general_settings') {
        $settings = [
            'booking_buffer' => (int)$_POST['booking_buffer'],
            'advance_booking_days' => (int)$_POST['advance_booking_days'],
            'min_booking_notice' => (int)$_POST['min_booking_notice'],
            'slot_interval' => (int)$_POST['slot_interval'],
            'admin_email' => $_POST['admin_email'],
            'confirmation_required' => isset($_POST['confirmation_required']) ? '1' : '0'
        ];

        $success = true;
        foreach ($settings as $key => $value) {
            if (!updateSetting($conn, $key, (string)$value)) {
                $success = false;
            }
        }

        if ($success) {
            $message = "Általános beállítások mentve!";
        } else {
            $error = "Hiba történt a mentés során.";
        }
    } elseif ($action === 'add_blocked_date') {
        $date = $_POST['blocked_date'];
        $reason = trim($_POST['blocked_reason']);
        $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;

        $stmt = $conn->prepare("INSERT INTO appointment_blocked_dates (date, reason, is_recurring) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $date, $reason, $is_recurring);

        if ($stmt->execute()) {
            $message = "Szabadnap hozzáadva!";
        } else {
            $error = "Hiba: " . $stmt->error;
        }
        $stmt->close();
    } elseif ($action === 'delete_blocked_date') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM appointment_blocked_dates WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $message = "Szabadnap törölve!";
    }
}

// Load current settings
$working_hours_json = getSetting($conn, 'working_hours', '{}');
$working_hours = json_decode($working_hours_json, true);

$booking_buffer = getSetting($conn, 'booking_buffer', '15');
$advance_booking_days = getSetting($conn, 'advance_booking_days', '30');
$min_booking_notice = getSetting($conn, 'min_booking_notice', '24');
$slot_interval = getSetting($conn, 'slot_interval', '30');
$admin_email = getSetting($conn, 'admin_email', env('ADMIN_EMAIL', 'info@szterszkykrisztian.hu'));
$confirmation_required = getSetting($conn, 'confirmation_required', '1') === '1';

// Get blocked dates
$blocked_dates = $conn->query("SELECT * FROM appointment_blocked_dates ORDER BY date DESC");

$days_hu = [
    'monday' => 'Hétfő',
    'tuesday' => 'Kedd',
    'wednesday' => 'Szerda',
    'thursday' => 'Csütörtök',
    'friday' => 'Péntek',
    'saturday' => 'Szombat',
    'sunday' => 'Vasárnap'
];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Időpontfoglalás Beállítások - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-grid {
            display: grid;
            gap: 30px;
        }
        .setting-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
        }
        .setting-section h2 {
            margin: 0 0 20px 0;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            color: #2c3e50;
        }
        .day-setting {
            display: grid;
            grid-template-columns: 120px 1fr 100px 100px;
            gap: 15px;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            margin-bottom: 10px;
        }
        .day-setting.disabled {
            opacity: 0.5;
        }
        .day-name {
            font-weight: 600;
            color: #2c3e50;
        }
        .day-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .day-toggle input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .time-input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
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
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .btn-save {
            padding: 12px 30px;
            background: #2ecc71;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-save:hover {
            background: #27ae60;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        .checkbox-label input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .blocked-dates-list {
            display: grid;
            gap: 10px;
        }
        .blocked-date-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .blocked-date-item.recurring {
            border-left: 4px solid #f39c12;
        }
        .btn-delete-small {
            padding: 8px 16px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .btn-delete-small:hover {
            background: #c0392b;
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
            <a href="settings.php" class="nav-item active">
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
                <i class="fas fa-cog"></i>
                Időpontfoglalás Beállítások
            </h1>
            <p>Munkaidő, foglalási szabályok és egyéb beállítások</p>
        </header>

        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Working Hours -->
            <div class="setting-section">
                <h2><i class="fas fa-clock"></i> Heti Munkaidő</h2>

                <form method="POST" id="workingHoursForm">
                    <input type="hidden" name="action" value="update_working_hours">

                    <?php foreach ($days_hu as $day_key => $day_name): ?>
                    <?php
                    $day_data = $working_hours[$day_key] ?? ['enabled' => false, 'start' => '09:00', 'end' => '17:00'];
                    $enabled = $day_data['enabled'] ?? false;
                    ?>
                    <div class="day-setting <?php echo !$enabled ? 'disabled' : ''; ?>">
                        <div class="day-name"><?php echo $day_name; ?></div>
                        <div class="day-toggle">
                            <input type="checkbox"
                                   name="<?php echo $day_key; ?>_enabled"
                                   id="<?php echo $day_key; ?>_enabled"
                                   <?php echo $enabled ? 'checked' : ''; ?>
                                   onchange="toggleDay('<?php echo $day_key; ?>')">
                            <label for="<?php echo $day_key; ?>_enabled">Nyitva</label>
                        </div>
                        <input type="time"
                               name="<?php echo $day_key; ?>_start"
                               id="<?php echo $day_key; ?>_start"
                               class="time-input"
                               value="<?php echo $day_data['start']; ?>"
                               <?php echo !$enabled ? 'disabled' : ''; ?>>
                        <input type="time"
                               name="<?php echo $day_key; ?>_end"
                               id="<?php echo $day_key; ?>_end"
                               class="time-input"
                               value="<?php echo $day_data['end']; ?>"
                               <?php echo !$enabled ? 'disabled' : ''; ?>>
                    </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn-save" style="margin-top: 20px;">
                        <i class="fas fa-save"></i> Munkaidő Mentése
                    </button>
                </form>
            </div>

            <!-- General Settings -->
            <div class="setting-section">
                <h2><i class="fas fa-sliders-h"></i> Általános Beállítások</h2>

                <form method="POST">
                    <input type="hidden" name="action" value="update_general_settings">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="slot_interval">Időköz (perc)</label>
                            <input type="number" id="slot_interval" name="slot_interval" min="15" step="15"
                                   value="<?php echo htmlspecialchars($slot_interval); ?>">
                            <small>Hány percenként lehessen foglalni (pl. 30 perc)</small>
                        </div>

                        <div class="form-group">
                            <label for="booking_buffer">Szünet időpontok között (perc)</label>
                            <input type="number" id="booking_buffer" name="booking_buffer" min="0" step="5"
                                   value="<?php echo htmlspecialchars($booking_buffer); ?>">
                            <small>Pihenőidő két időpont között</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="advance_booking_days">Előre foglalható napok</label>
                            <input type="number" id="advance_booking_days" name="advance_booking_days" min="1"
                                   value="<?php echo htmlspecialchars($advance_booking_days); ?>">
                            <small>Hány nappal előre lehet foglalni maximum</small>
                        </div>

                        <div class="form-group">
                            <label for="min_booking_notice">Minimális előzetes idő (óra)</label>
                            <input type="number" id="min_booking_notice" name="min_booking_notice" min="1"
                                   value="<?php echo htmlspecialchars($min_booking_notice); ?>">
                            <small>Minimum hány órával előre kell foglalni</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Admin Email (értesítésekhez)</label>
                        <input type="email" id="admin_email" name="admin_email"
                               value="<?php echo htmlspecialchars($admin_email); ?>">
                        <small>Erre az emailre érkeznek az új foglalások</small>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="confirmation_required"
                                   <?php echo $confirmation_required ? 'checked' : ''; ?>>
                            Admin jóváhagyás szükséges foglalásokhoz
                        </label>
                        <small>Ha be van kapcsolva, a foglalások 'Pending' státusszal jönnek létre</small>
                    </div>

                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Beállítások Mentése
                    </button>
                </form>
            </div>

            <!-- Blocked Dates -->
            <div class="setting-section">
                <h2><i class="fas fa-calendar-times"></i> Szabadnapok / Blokkolások</h2>

                <form method="POST" style="margin-bottom: 30px;">
                    <input type="hidden" name="action" value="add_blocked_date">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="blocked_date">Dátum</label>
                            <input type="date" id="blocked_date" name="blocked_date" required>
                        </div>

                        <div class="form-group">
                            <label for="blocked_reason">Indok</label>
                            <input type="text" id="blocked_reason" name="blocked_reason"
                                   placeholder="pl. Szabadság, Ünnepnap" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_recurring">
                            Évente ismétlődik (pl. ünnepnap)
                        </label>
                    </div>

                    <button type="submit" class="btn-save">
                        <i class="fas fa-plus"></i> Szabadnap Hozzáadása
                    </button>
                </form>

                <h3 style="margin-bottom: 15px;">Blokolt Dátumok:</h3>
                <?php if ($blocked_dates && $blocked_dates->num_rows > 0): ?>
                <div class="blocked-dates-list">
                    <?php while ($blocked = $blocked_dates->fetch_assoc()): ?>
                    <div class="blocked-date-item <?php echo $blocked['is_recurring'] ? 'recurring' : ''; ?>">
                        <div>
                            <strong><?php echo date('Y. m. d.', strtotime($blocked['date'])); ?></strong>
                            - <?php echo htmlspecialchars($blocked['reason']); ?>
                            <?php if ($blocked['is_recurring']): ?>
                            <span style="color: #f39c12; margin-left: 10px;">
                                <i class="fas fa-redo"></i> Ismétlődik
                            </span>
                            <?php endif; ?>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete_blocked_date">
                            <input type="hidden" name="id" value="<?php echo $blocked['id']; ?>">
                            <button type="submit" class="btn-delete-small"
                                    onclick="return confirm('Biztosan törlöd ezt a blokkolást?')">
                                <i class="fas fa-trash"></i> Törlés
                            </button>
                        </form>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p style="color: #7f8c8d;">Nincsenek blokolt dátumok.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
    function toggleDay(day) {
        const checkbox = document.getElementById(day + '_enabled');
        const startInput = document.getElementById(day + '_start');
        const endInput = document.getElementById(day + '_end');
        const dayDiv = checkbox.closest('.day-setting');

        if (checkbox.checked) {
            startInput.disabled = false;
            endInput.disabled = false;
            dayDiv.classList.remove('disabled');
        } else {
            startInput.disabled = true;
            endInput.disabled = true;
            dayDiv.classList.add('disabled');
        }
    }
    </script>
</body>
</html>
<?php $conn->close(); ?>
