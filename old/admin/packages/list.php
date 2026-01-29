<?php
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../auth.php';

checkAdminAuth();

$conn = getDatabase();

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM service_packages WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();

    header('Location: list.php?deleted=1');
    exit;
}

// Handle toggle active
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = intval($_GET['toggle']);
    $stmt = $conn->prepare("UPDATE service_packages SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $toggle_id);
    $stmt->execute();
    $stmt->close();

    header('Location: list.php?toggled=1');
    exit;
}

// Get filter
$filter_category = isset($_GET['category']) ? $_GET['category'] : 'all';

// Build query
$query = "SELECT * FROM service_packages";
$params = [];
$types = "";

if ($filter_category !== 'all') {
    $query .= " WHERE category = ?";
    $params[] = $filter_category;
    $types .= "s";
}

$query .= " ORDER BY category, sort_order ASC, id ASC";

// Execute query
if ($filter_category !== 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

$packages = [];
while ($row = $result->fetch_assoc()) {
    $packages[] = $row;
}

if (isset($stmt)) {
    $stmt->close();
}

// Get statistics
$stats = $conn->query("
    SELECT
        category,
        COUNT(*) as count,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count
    FROM service_packages
    GROUP BY category
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Szolgáltatási Csomagok - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .packages-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            background: #f5f5f5;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-tab:hover {
            background: #e0e0e0;
        }

        .filter-tab.active {
            background: #28313A;
            color: #F4D740;
            border-color: #28313A;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #28313A 0%, #51636D 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            font-size: 0.9rem;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #F4D740;
        }

        .packages-table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .packages-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .packages-table th {
            background: #28313A;
            color: #F4D740;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .packages-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .packages-table tr:hover {
            background: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge.active {
            background: #27ae60;
            color: white;
        }

        .badge.inactive {
            background: #e74c3c;
            color: white;
        }

        .badge.featured {
            background: #F4D740;
            color: #28313A;
        }

        .tier-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .tier-light {
            background: #3498db;
            color: white;
        }

        .tier-medium {
            background: #9b59b6;
            color: white;
        }

        .tier-premium {
            background: #e67e22;
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 0.85rem;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-toggle {
            background: #95a5a6;
            color: white;
        }

        .btn-toggle:hover {
            background: #7f8c8d;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-boxes"></i> Szolgáltatási Csomagok</h1>
            <a href="../dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Vissza</a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Csomag sikeresen törölve!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['toggled'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Csomag státusz frissítve!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Csomag sikeresen mentve!
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <?php foreach ($stats as $stat): ?>
                <div class="stat-card">
                    <h3><?= htmlspecialchars($stat['category']) ?></h3>
                    <div class="stat-number"><?= $stat['active_count'] ?> / <?= $stat['count'] ?></div>
                    <small>Aktív / Összes</small>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Header with filters and add button -->
        <div class="packages-header">
            <div class="filter-tabs">
                <a href="?category=all" class="filter-tab <?= $filter_category === 'all' ? 'active' : '' ?>">
                    <i class="fas fa-th"></i> Minden
                </a>
                <a href="?category=VA" class="filter-tab <?= $filter_category === 'VA' ? 'active' : '' ?>">
                    <i class="fas fa-user-tie"></i> VA
                </a>
                <a href="?category=WordPress_Website" class="filter-tab <?= $filter_category === 'WordPress_Website' ? 'active' : '' ?>">
                    <i class="fas fa-laptop-code"></i> WordPress Web
                </a>
                <a href="?category=WordPress_Webshop" class="filter-tab <?= $filter_category === 'WordPress_Webshop' ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart"></i> Webshop
                </a>
                <a href="?category=Landing_Page" class="filter-tab <?= $filter_category === 'Landing_Page' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i> Landing
                </a>
                <a href="?category=Custom_Website" class="filter-tab <?= $filter_category === 'Custom_Website' ? 'active' : '' ?>">
                    <i class="fas fa-code"></i> Egyedi
                </a>
            </div>

            <a href="edit.php" class="btn-primary">
                <i class="fas fa-plus"></i> Új Csomag
            </a>
        </div>

        <!-- Packages Table -->
        <div class="packages-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kategória</th>
                        <th>Szint</th>
                        <th>Cím</th>
                        <th>Ár</th>
                        <th>Státusz</th>
                        <th>Sorrend</th>
                        <th>Műveletek</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($packages)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>
                                <p style="color: #999;">Nincsenek csomagok ebben a kategóriában.</p>
                                <a href="edit.php" class="btn-primary" style="margin-top: 15px; display: inline-block;">
                                    <i class="fas fa-plus"></i> Új Csomag Létrehozása
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($packages as $pkg): ?>
                            <tr>
                                <td><strong>#<?= $pkg['id'] ?></strong></td>
                                <td><?= htmlspecialchars($pkg['category']) ?></td>
                                <td>
                                    <span class="tier-badge tier-<?= strtolower($pkg['tier']) ?>">
                                        <?= htmlspecialchars($pkg['tier']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($pkg['title']) ?></strong>
                                    <?php if ($pkg['is_featured']): ?>
                                        <span class="badge featured">Kiemelt</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= number_format($pkg['price'], 0, ',', ' ') ?></strong> <?= htmlspecialchars($pkg['price_unit']) ?></td>
                                <td>
                                    <?php if ($pkg['is_active']): ?>
                                        <span class="badge active">Aktív</span>
                                    <?php else: ?>
                                        <span class="badge inactive">Inaktív</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $pkg['sort_order'] ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?= $pkg['id'] ?>" class="btn-small btn-edit">
                                            <i class="fas fa-edit"></i> Szerkeszt
                                        </a>
                                        <a href="?toggle=<?= $pkg['id'] ?>&category=<?= $filter_category ?>"
                                           class="btn-small btn-toggle"
                                           onclick="return confirm('Biztosan megváltoztatod a státuszt?')">
                                            <i class="fas fa-toggle-on"></i>
                                        </a>
                                        <a href="?delete=<?= $pkg['id'] ?>&category=<?= $filter_category ?>"
                                           class="btn-small btn-delete"
                                           onclick="return confirm('Biztosan törlöd ezt a csomagot? Ez a művelet nem visszavonható!')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
