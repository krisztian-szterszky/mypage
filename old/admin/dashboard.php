<?php
// Secure session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
require_once 'auth.php';
checkAdminAuth();

$conn = getDatabase();

// Get statistics
$stats = [];

// Total messages
$result = $conn->query("SELECT COUNT(*) as total FROM contact_messages");
$stats['total_messages'] = $result->fetch_assoc()['total'];

// New messages
$result = $conn->query("SELECT COUNT(*) as total FROM contact_messages WHERE status = 'new'");
$stats['new_messages'] = $result->fetch_assoc()['total'];

// Newsletter subscribers
$result = $conn->query("SELECT COUNT(*) as total FROM newsletter_subscribers WHERE status = 'active'");
$stats['newsletter_subscribers'] = $result->fetch_assoc()['total'];

// Reviews statistics
$result = $conn->query("SELECT COUNT(*) as total FROM reviews");
$stats['total_reviews'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM reviews WHERE status = 'pending'");
$stats['pending_reviews'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT AVG(rating) as avg FROM reviews WHERE status = 'approved'");
$stats['average_rating'] = $result->fetch_assoc()['avg'];

// Appointments statistics (only if table exists)
$table_check = $conn->query("SHOW TABLES LIKE 'appointments'");
if ($table_check && $table_check->num_rows > 0) {
    $result = $conn->query("SELECT COUNT(*) as total FROM appointments");
    $stats['total_appointments'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE status = 'pending'");
    $stats['pending_appointments'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('pending', 'confirmed')");
    $stats['upcoming_appointments'] = $result->fetch_assoc()['total'];
} else {
    $stats['total_appointments'] = 0;
    $stats['pending_appointments'] = 0;
    $stats['upcoming_appointments'] = 0;
}

// Service packages statistics (only if table exists)
$packages_check = $conn->query("SHOW TABLES LIKE 'service_packages'");
if ($packages_check && $packages_check->num_rows > 0) {
    $result = $conn->query("SELECT COUNT(*) as total FROM service_packages");
    $stats['total_packages'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM service_packages WHERE is_active = 1");
    $stats['active_packages'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM quote_requests WHERE status = 'new'");
    $stats['new_quotes'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM quote_requests");
    $stats['total_quotes'] = $result->fetch_assoc()['total'];
} else {
    $stats['total_packages'] = 0;
    $stats['active_packages'] = 0;
    $stats['new_quotes'] = 0;
    $stats['total_quotes'] = 0;
}

// Handle message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['message_id'])) {
        $messageId = (int)$_POST['message_id'];
        $action = $_POST['action'];

        if ($action === 'mark_read') {
            $stmt = $conn->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
            $stmt->bind_param("i", $messageId);
            $stmt->execute();
        } elseif ($action === 'mark_replied') {
            $stmt = $conn->prepare("UPDATE contact_messages SET status = 'replied', replied_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $messageId);
            $stmt->execute();
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->bind_param("i", $messageId);
            $stmt->execute();
        }

        header('Location: dashboard.php');
        exit;
    }
}

// Get recent messages
$messages = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Szterszky Krisztián</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-user-shield"></i>
            <h2>Admin Panel</h2>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            <a href="blog/list.php" class="nav-item">
                <i class="fas fa-newspaper"></i>
                Blog Bejegyzések
            </a>
            <a href="reviews/list.php" class="nav-item">
                <i class="fas fa-star"></i>
                Értékelések
                <?php if ($stats['pending_reviews'] > 0): ?>
                    <span style="background: #e74c3c; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.75rem; margin-left: 5px;">
                        <?php echo $stats['pending_reviews']; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="appointments/list.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                Időpontfoglalások
                <?php if (isset($stats['pending_appointments']) && $stats['pending_appointments'] > 0): ?>
                    <span style="background: #f39c12; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.75rem; margin-left: 5px;">
                        <?php echo $stats['pending_appointments']; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="packages/list.php" class="nav-item">
                <i class="fas fa-boxes"></i>
                Szolgáltatási Csomagok
            </a>
            <a href="packages/quotes.php" class="nav-item">
                <i class="fas fa-file-invoice"></i>
                Ajánlatkérések
                <?php if (isset($stats['new_quotes']) && $stats['new_quotes'] > 0): ?>
                    <span style="background: #e74c3c; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.75rem; margin-left: 5px;">
                        <?php echo $stats['new_quotes']; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="../blog/index.php" class="nav-item" target="_blank">
                <i class="fas fa-blog"></i>
                Blog Megtekintése
            </a>
            <a href="../index.html" class="nav-item" target="_blank">
                <i class="fas fa-globe"></i>
                Weboldal megtekintése
            </a>
            <a href="logout.php" class="nav-item">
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
                <i class="fas fa-chart-line"></i>
                Dashboard
            </h1>
            <p>Üdvözlünk az admin felületen, <?php echo htmlspecialchars($_SESSION['admin_full_name'] ?? $_SESSION['admin_username']); ?>!</p>
        </header>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_messages']; ?></h3>
                    <p>Összes üzenet</p>
                </div>
            </div>

            <div class="stat-card highlight">
                <div class="stat-icon">
                    <i class="fas fa-envelope-open-text"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['new_messages']; ?></h3>
                    <p>Új üzenet</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['newsletter_subscribers']; ?></h3>
                    <p>Hírlevél feliratkozók</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_reviews']; ?></h3>
                    <p>Összes értékelés</p>
                </div>
            </div>

            <div class="stat-card <?php echo $stats['pending_reviews'] > 0 ? 'highlight' : ''; ?>">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_reviews']; ?></h3>
                    <p>Jóváhagyásra vár</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star-half-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['average_rating'] ?? 0, 1); ?> <i class="fas fa-star" style="font-size: 0.8rem; color: #f39c12;"></i></h3>
                    <p>Átlag értékelés</p>
                </div>
            </div>

            <?php if ($stats['total_appointments'] > 0 || $table_check->num_rows > 0): ?>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_appointments']; ?></h3>
                    <p>Összes időpont</p>
                </div>
            </div>

            <div class="stat-card <?php echo $stats['pending_appointments'] > 0 ? 'highlight' : ''; ?>">
                <div class="stat-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_appointments']; ?></h3>
                    <p>Jóváhagyásra vár</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['upcoming_appointments']; ?></h3>
                    <p>Közelgő időpontok</p>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($stats['total_packages'] > 0 || $packages_check->num_rows > 0): ?>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_packages']; ?> / <?php echo $stats['total_packages']; ?></h3>
                    <p>Aktív Csomagok</p>
                </div>
            </div>

            <div class="stat-card <?php echo $stats['new_quotes'] > 0 ? 'highlight' : ''; ?>">
                <div class="stat-icon">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['new_quotes']; ?></h3>
                    <p>Új Ajánlatkérés</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_quotes']; ?></h3>
                    <p>Összes Ajánlatkérés</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Messages Table -->
        <div class="content-section">
            <div class="section-header">
                <h2>
                    <i class="fas fa-inbox"></i>
                    Beérkezett üzenetek
                </h2>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dátum</th>
                            <th>Név</th>
                            <th>Email</th>
                            <th>Tárgy</th>
                            <th>Üzenet</th>
                            <th>Státusz</th>
                            <th>Műveletek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($message = $messages->fetch_assoc()): ?>
                        <tr class="<?php echo $message['status'] === 'new' ? 'unread' : ''; ?>">
                            <td><?php echo date('Y-m-d H:i', strtotime($message['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($message['name']); ?></td>
                            <td>
                                <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>">
                                    <?php echo htmlspecialchars($message['email']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($message['subject']); ?></td>
                            <td class="message-preview">
                                <?php echo htmlspecialchars(substr($message['message'], 0, 100)); ?>...
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $message['status']; ?>">
                                    <?php
                                    $statusLabels = [
                                        'new' => 'Új',
                                        'read' => 'Olvasott',
                                        'replied' => 'Válaszolt',
                                        'archived' => 'Archivált'
                                    ];
                                    echo $statusLabels[$message['status']] ?? $message['status'];
                                    ?>
                                </span>
                            </td>
                            <td class="actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">

                                    <?php if ($message['status'] === 'new'): ?>
                                    <button type="submit" name="action" value="mark_read" class="btn-small btn-info" title="Olvasottnak jelölés">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <?php endif; ?>

                                    <button type="submit" name="action" value="mark_replied" class="btn-small btn-success" title="Válaszoltnak jelölés">
                                        <i class="fas fa-reply"></i>
                                    </button>

                                    <button type="submit" name="action" value="delete" class="btn-small btn-danger" title="Törlés" onclick="return confirm('Biztosan törölni szeretnéd ezt az üzenetet?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>

                        <?php if ($messages->num_rows === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center">Még nincsenek üzenetek.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
