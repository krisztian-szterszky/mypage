<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Secure session configuration
ini_set('session.cookie_httponly', 1);
// Only set secure cookie on HTTPS
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
require_once '../auth.php';
checkAdminAuth();

$conn = getDatabase();

// Check if appointments table exists
$table_check = $conn->query("SHOW TABLES LIKE 'appointments'");
$appointments_installed = ($table_check && $table_check->num_rows > 0);

if (!$appointments_installed) {
    header('Location: setup.php');
    exit;
}

// Handle actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = isset($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($appointment_id > 0) {
        // Load email system (SMTP version for tarhely.hu)
        require_once '../../appointments/email_smtp.php';
        $emailer = new SMTPEmailer($conn);

        if ($action === 'confirm') {
            $stmt = $conn->prepare("UPDATE appointments SET status = 'confirmed', confirmed_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $appointment_id);
            if ($stmt->execute()) {
                // Send confirmation email to client
                $email_sent = $emailer->sendBookingConfirmed($appointment_id);

                if ($email_sent) {
                    $message = "Időpont jóváhagyva és email értesítés elküldve!";
                    error_log("Admin confirmed appointment $appointment_id - Email sent successfully");
                } else {
                    $message = "Időpont jóváhagyva, de az email küldése sikertelen. Ellenőrizd az error log-ot!";
                    error_log("Admin confirmed appointment $appointment_id - Email sending FAILED");
                }
            } else {
                $error = "Hiba történt a jóváhagyás során.";
            }
        } elseif ($action === 'cancel') {
            $cancellation_reason = $_POST['reason'] ?? 'Az időpont lemondásra került.';
            $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled', cancelled_at = NOW(), cancellation_reason = ? WHERE id = ?");
            $stmt->bind_param("si", $cancellation_reason, $appointment_id);
            if ($stmt->execute()) {
                // Send cancellation email to client
                $email_sent = $emailer->sendBookingCancelled($appointment_id, $cancellation_reason);

                if ($email_sent) {
                    $message = "Időpont lemondva és email értesítés elküldve.";
                    error_log("Admin cancelled appointment $appointment_id - Email sent successfully");
                } else {
                    $message = "Időpont lemondva, de az email küldése sikertelen. Ellenőrizd az error log-ot!";
                    error_log("Admin cancelled appointment $appointment_id - Email sending FAILED");
                }
            } else {
                $error = "Hiba történt a lemondás során.";
            }
        } elseif ($action === 'complete') {
            $stmt = $conn->prepare("UPDATE appointments SET status = 'completed', completed_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $appointment_id);
            if ($stmt->execute()) {
                $message = "Időpont lezártként jelölve.";
            } else {
                $error = "Hiba történt.";
            }
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
            $stmt->bind_param("i", $appointment_id);
            if ($stmt->execute()) {
                $message = "Időpont törölve.";
            } else {
                $error = "Hiba történt a törlés során.";
            }
        }
    }
}

// Filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_date = $_GET['date'] ?? '';

// Build query
$where_clauses = [];
$params = [];
$types = '';

if ($filter_status !== 'all') {
    $where_clauses[] = "a.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_date) {
    $where_clauses[] = "a.appointment_date = ?";
    $params[] = $filter_date;
    $types .= 's';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get appointments with service details
$sql = "SELECT a.*, s.name as service_name, s.color as service_color
        FROM appointments a
        LEFT JOIN appointment_services s ON a.service_id = s.id
        $where_sql
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

// Get statistics for badges
$stats = [];
$stats['pending'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'];
$stats['confirmed'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")->fetch_assoc()['count'];
$stats['completed'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch_assoc()['count'];
$stats['cancelled'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['count'];
$stats['upcoming'] = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('pending', 'confirmed')")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Időpontfoglalások - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-bar select,
        .filter-bar input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .filter-bar button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .filter-bar button:hover {
            background: #2980b9;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
        .status-no_show {
            background: #e2e3e5;
            color: #383d41;
        }
        .service-tag {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            color: white;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .btn-icon {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            background: #ecf0f1;
            color: #34495e;
        }
        .btn-icon:hover {
            opacity: 0.8;
            transform: translateY(-1px);
        }
        .btn-confirm {
            background: #2ecc71;
            color: white;
        }
        .btn-cancel {
            background: #e74c3c;
            color: white;
        }
        .btn-complete {
            background: #3498db;
            color: white;
        }
        .btn-delete {
            background: #95a5a6;
            color: white;
        }
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .quick-stat {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #3498db;
        }
        .quick-stat h4 {
            font-size: 1.8rem;
            margin: 0 0 5px 0;
            color: #2c3e50;
        }
        .quick-stat p {
            margin: 0;
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        .quick-stat.pending { border-left-color: #f39c12; }
        .quick-stat.confirmed { border-left-color: #2ecc71; }
        .quick-stat.upcoming { border-left-color: #3498db; }
        .appointment-date {
            font-weight: 600;
            color: #2c3e50;
        }
        .appointment-time {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .client-info {
            line-height: 1.6;
        }
        .client-info strong {
            color: #2c3e50;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
        }
        .empty-state i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        .empty-state h3 {
            color: #7f8c8d;
            margin-bottom: 10px;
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
            <a href="../blog/list.php" class="nav-item">
                <i class="fas fa-newspaper"></i>
                Blog Bejegyzések
            </a>
            <a href="../reviews/list.php" class="nav-item">
                <i class="fas fa-star"></i>
                Értékelések
            </a>
            <a href="list.php" class="nav-item active">
                <i class="fas fa-calendar-alt"></i>
                Időpontfoglalások
                <?php if ($stats['pending'] > 0): ?>
                    <span style="background: #f39c12; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.75rem; margin-left: 5px;">
                        <?php echo $stats['pending']; ?>
                    </span>
                <?php endif; ?>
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
                <i class="fas fa-calendar-check"></i>
                Időpontfoglalások
            </h1>
            <p>Időpontok kezelése és áttekintése</p>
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

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="quick-stat upcoming">
                <h4><?php echo $stats['upcoming']; ?></h4>
                <p><i class="fas fa-calendar-day"></i> Közelgő</p>
            </div>
            <div class="quick-stat pending">
                <h4><?php echo $stats['pending']; ?></h4>
                <p><i class="fas fa-hourglass-half"></i> Jóváhagyásra vár</p>
            </div>
            <div class="quick-stat confirmed">
                <h4><?php echo $stats['confirmed']; ?></h4>
                <p><i class="fas fa-check"></i> Jóváhagyott</p>
            </div>
            <div class="quick-stat">
                <h4><?php echo $stats['completed']; ?></h4>
                <p><i class="fas fa-check-double"></i> Lezárt</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-bar">
            <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%;">
                <select name="status" id="status">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Minden státusz</option>
                    <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Jóváhagyásra vár (<?php echo $stats['pending']; ?>)</option>
                    <option value="confirmed" <?php echo $filter_status === 'confirmed' ? 'selected' : ''; ?>>Jóváhagyott (<?php echo $stats['confirmed']; ?>)</option>
                    <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Lezárt (<?php echo $stats['completed']; ?>)</option>
                    <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Lemondott (<?php echo $stats['cancelled']; ?>)</option>
                </select>

                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" placeholder="Dátum">

                <button type="submit">
                    <i class="fas fa-filter"></i> Szűrés
                </button>

                <?php if ($filter_status !== 'all' || $filter_date): ?>
                <a href="list.php" style="padding: 10px 20px; background: #95a5a6; color: white; border-radius: 6px; text-decoration: none;">
                    <i class="fas fa-times"></i> Szűrők törlése
                </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Appointments Table -->
        <div class="content-section">
            <div class="table-responsive">
                <?php if ($result && $result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dátum & Idő</th>
                            <th>Szolgáltatás</th>
                            <th>Ügyfél</th>
                            <th>Elérhetőség</th>
                            <th>Üzenet</th>
                            <th>Státusz</th>
                            <th>Műveletek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($appointment = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="appointment-date">
                                    <?php echo date('Y. m. d.', strtotime($appointment['appointment_date'])); ?>
                                </div>
                                <div class="appointment-time">
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                    (<?php echo $appointment['duration_minutes']; ?> perc)
                                </div>
                            </td>
                            <td>
                                <span class="service-tag" style="background: <?php echo htmlspecialchars($appointment['service_color'] ?? '#3498db'); ?>">
                                    <?php echo htmlspecialchars($appointment['service_name'] ?? 'Ismeretlen'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="client-info">
                                    <strong><?php echo htmlspecialchars($appointment['client_name']); ?></strong>
                                </div>
                            </td>
                            <td>
                                <div class="client-info" style="font-size: 0.9rem;">
                                    <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($appointment['client_email']); ?></div>
                                    <?php if ($appointment['client_phone']): ?>
                                    <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($appointment['client_phone']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($appointment['client_message']): ?>
                                <span title="<?php echo htmlspecialchars($appointment['client_message']); ?>">
                                    <?php echo htmlspecialchars(substr($appointment['client_message'], 0, 50)) . (strlen($appointment['client_message']) > 50 ? '...' : ''); ?>
                                </span>
                                <?php else: ?>
                                <span style="color: #95a5a6;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                    <?php
                                    $status_labels = [
                                        'pending' => 'Jóváhagyásra vár',
                                        'confirmed' => 'Jóváhagyott',
                                        'cancelled' => 'Lemondott',
                                        'completed' => 'Lezárt',
                                        'no_show' => 'Nem jelent meg'
                                    ];
                                    echo $status_labels[$appointment['status']] ?? $appointment['status'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">

                                        <?php if ($appointment['status'] === 'pending'): ?>
                                        <button type="submit" name="action" value="confirm" class="btn-icon btn-confirm" title="Jóváhagyás">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <?php endif; ?>

                                        <?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
                                        <button type="submit" name="action" value="cancel" class="btn-icon btn-cancel" title="Lemondás" onclick="return confirm('Biztosan lemondod ezt az időpontot?')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>

                                        <?php if ($appointment['status'] === 'confirmed'): ?>
                                        <button type="submit" name="action" value="complete" class="btn-icon btn-complete" title="Lezárás">
                                            <i class="fas fa-check-double"></i>
                                        </button>
                                        <?php endif; ?>

                                        <button type="submit" name="action" value="delete" class="btn-icon btn-delete" title="Törlés" onclick="return confirm('Biztosan törölni szeretnéd ezt az időpontot?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>Nincs megjeleníthető időpont</h3>
                    <p>Még nem érkeztek időpontfoglalások, vagy a szűrőknek nem felel meg egyik sem.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
