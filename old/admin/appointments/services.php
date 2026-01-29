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
$edit_service = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $duration = (int)$_POST['duration_minutes'];
        $price = !empty($_POST['price']) ? (float)$_POST['price'] : null;
        $color = $_POST['color'] ?? '#3498db';
        $display_order = (int)$_POST['display_order'];

        if (empty($name)) {
            $error = "A szolgáltatás neve kötelező!";
        } else {
            $stmt = $conn->prepare("INSERT INTO appointment_services (name, description, duration_minutes, price, color, display_order) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssidsi", $name, $description, $duration, $price, $color, $display_order);

            if ($stmt->execute()) {
                $message = "Szolgáltatás sikeresen létrehozva!";
            } else {
                $error = "Hiba történt: " . $stmt->error;
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $duration = (int)$_POST['duration_minutes'];
        $price = !empty($_POST['price']) ? (float)$_POST['price'] : null;
        $color = $_POST['color'] ?? '#3498db';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $display_order = (int)$_POST['display_order'];

        if (empty($name)) {
            $error = "A szolgáltatás neve kötelező!";
        } else {
            $stmt = $conn->prepare("UPDATE appointment_services SET name = ?, description = ?, duration_minutes = ?, price = ?, color = ?, is_active = ?, display_order = ? WHERE id = ?");
            $stmt->bind_param("ssidsiii", $name, $description, $duration, $price, $color, $is_active, $display_order, $id);

            if ($stmt->execute()) {
                $message = "Szolgáltatás sikeresen frissítve!";
            } else {
                $error = "Hiba történt: " . $stmt->error;
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];

        // Check if service has appointments
        $check = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE service_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $result = $check->get_result();
        $count = $result->fetch_assoc()['count'];
        $check->close();

        if ($count > 0) {
            $error = "Nem törölhető! Ehhez a szolgáltatáshoz $count időpont tartozik.";
        } else {
            $stmt = $conn->prepare("DELETE FROM appointment_services WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $message = "Szolgáltatás törölve!";
            } else {
                $error = "Hiba történt a törlés során.";
            }
            $stmt->close();
        }
    } elseif ($action === 'toggle_active') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE appointment_services SET is_active = NOT is_active WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $message = "Státusz megváltoztatva!";
    }
}

// Check if editing
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM appointment_services WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_service = $result->fetch_assoc();
    $stmt->close();
}

// Get all services
$services = $conn->query("SELECT * FROM appointment_services ORDER BY display_order ASC, name ASC");
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Szolgáltatások Kezelése - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .services-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 30px;
        }
        .service-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            border-left: 4px solid #3498db;
            display: flex;
            justify-content: space-between;
            align-items: start;
            transition: all 0.3s;
        }
        .service-card.inactive {
            opacity: 0.6;
            border-left-color: #95a5a6;
        }
        .service-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .service-info h3 {
            margin: 0 0 10px 0;
            color: #2c3e50;
        }
        .service-info p {
            margin: 5px 0;
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        .service-meta {
            display: flex;
            gap: 15px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .service-meta span {
            background: #ecf0f1;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #2c3e50;
        }
        .service-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        .btn-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-edit {
            background: #3498db;
            color: white;
        }
        .btn-edit:hover {
            background: #2980b9;
        }
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        .btn-delete:hover {
            background: #c0392b;
        }
        .btn-toggle {
            background: #95a5a6;
            color: white;
        }
        .btn-toggle:hover {
            background: #7f8c8d;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-grid.full {
            grid-template-columns: 1fr;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-group small {
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 6px;
            border: 2px solid #ddd;
            cursor: pointer;
        }
        .color-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .btn-submit {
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
        .btn-submit:hover {
            background: #27ae60;
        }
        .btn-cancel {
            padding: 12px 30px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
        }
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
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
            <a href="services.php" class="nav-item active">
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
                <i class="fas fa-briefcase"></i>
                Szolgáltatások Kezelése
            </h1>
            <p>Időpontfoglaláshoz elérhető szolgáltatások szerkesztése</p>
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

        <!-- Service Form -->
        <div class="form-container">
            <h2>
                <?php if ($edit_service): ?>
                    <i class="fas fa-edit"></i> Szolgáltatás Szerkesztése
                <?php else: ?>
                    <i class="fas fa-plus-circle"></i> Új Szolgáltatás
                <?php endif; ?>
            </h2>

            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_service ? 'update' : 'create'; ?>">
                <?php if ($edit_service): ?>
                <input type="hidden" name="id" value="<?php echo $edit_service['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Szolgáltatás neve *</label>
                        <input type="text" id="name" name="name" required
                               value="<?php echo htmlspecialchars($edit_service['name'] ?? ''); ?>"
                               placeholder="pl. Online Konzultáció">
                        <small>Rövid, beszédes név</small>
                    </div>

                    <div class="form-group">
                        <label for="duration_minutes">Időtartam (perc) *</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" required min="15" step="15"
                               value="<?php echo $edit_service['duration_minutes'] ?? 60; ?>">
                        <small>15 perces lépésekben</small>
                    </div>
                </div>

                <div class="form-grid full">
                    <div class="form-group">
                        <label for="description">Leírás</label>
                        <textarea id="description" name="description" placeholder="Részletes leírás a szolgáltatásról..."><?php echo htmlspecialchars($edit_service['description'] ?? ''); ?></textarea>
                        <small>Ez jelenik meg a foglalási felületen</small>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="price">Ár (Ft)</label>
                        <input type="number" id="price" name="price" min="0" step="100"
                               value="<?php echo $edit_service['price'] ?? ''; ?>"
                               placeholder="pl. 15000">
                        <small>Opcionális, hagyd üresen ha nem szeretnéd megjeleníteni</small>
                    </div>

                    <div class="form-group">
                        <label for="display_order">Megjelenítési sorrend</label>
                        <input type="number" id="display_order" name="display_order" min="0"
                               value="<?php echo $edit_service['display_order'] ?? 0; ?>">
                        <small>Kisebb szám = előrébb jelenik meg</small>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="color">Szín (naptárban)</label>
                        <div class="color-input-group">
                            <input type="color" id="color" name="color"
                                   value="<?php echo $edit_service['color'] ?? '#3498db'; ?>">
                            <span>Válassz színt a naptári megjelenítéshez</span>
                        </div>
                    </div>

                    <?php if ($edit_service): ?>
                    <div class="form-group">
                        <label>Státusz</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active"
                                   <?php echo ($edit_service['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            <label for="is_active" style="margin: 0; font-weight: normal;">Aktív (foglalható)</label>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i>
                        <?php echo $edit_service ? 'Mentés' : 'Létrehozás'; ?>
                    </button>
                    <?php if ($edit_service): ?>
                    <a href="services.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Mégse
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Services List -->
        <div class="content-section">
            <h2><i class="fas fa-list"></i> Meglévő Szolgáltatások</h2>

            <?php if ($services && $services->num_rows > 0): ?>
            <div class="services-grid">
                <?php while ($service = $services->fetch_assoc()): ?>
                <div class="service-card <?php echo !$service['is_active'] ? 'inactive' : ''; ?>"
                     style="border-left-color: <?php echo htmlspecialchars($service['color']); ?>">
                    <div class="service-info">
                        <h3>
                            <?php echo htmlspecialchars($service['name']); ?>
                            <?php if (!$service['is_active']): ?>
                            <span style="color: #95a5a6; font-size: 0.85rem;">(Inaktív)</span>
                            <?php endif; ?>
                        </h3>
                        <p><?php echo htmlspecialchars($service['description'] ?: 'Nincs leírás'); ?></p>

                        <div class="service-meta">
                            <span><i class="fas fa-clock"></i> <?php echo $service['duration_minutes']; ?> perc</span>
                            <?php if ($service['price']): ?>
                            <span><i class="fas fa-tag"></i> <?php echo number_format($service['price'], 0, ',', ' '); ?> Ft</span>
                            <?php endif; ?>
                            <span><i class="fas fa-sort"></i> Sorrend: <?php echo $service['display_order']; ?></span>
                        </div>
                    </div>

                    <div class="service-actions">
                        <a href="?edit=<?php echo $service['id']; ?>" class="btn-icon btn-edit" title="Szerkesztés">
                            <i class="fas fa-edit"></i>
                        </a>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                            <button type="submit" class="btn-icon btn-toggle" title="<?php echo $service['is_active'] ? 'Inaktiválás' : 'Aktiválás'; ?>">
                                <i class="fas fa-<?php echo $service['is_active'] ? 'toggle-on' : 'toggle-off'; ?>"></i>
                            </button>
                        </form>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                            <button type="submit" class="btn-icon btn-delete" title="Törlés"
                                    onclick="return confirm('Biztosan törölni szeretnéd ezt a szolgáltatást?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-briefcase"></i>
                <h3>Még nincsenek szolgáltatások</h3>
                <p>Hozd létre az első szolgáltatásodat a fenti űrlap segítségével!</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
