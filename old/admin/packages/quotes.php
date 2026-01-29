<?php
session_start();
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../auth.php';

checkAdminAuth();

$conn = getDatabase();

// Handle status update
if (isset($_GET['update_status']) && isset($_GET['status'])) {
    $quote_id = intval($_GET['update_status']);
    $status = $_GET['status'];

    $allowed_statuses = ['new', 'contacted', 'converted', 'closed'];
    if (in_array($status, $allowed_statuses)) {
        $stmt = $conn->prepare("UPDATE quote_requests SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status, $quote_id);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: quotes.php?updated=1');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $quote_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM quote_requests WHERE id = ?");
    $stmt->bind_param("i", $quote_id);
    $stmt->execute();
    $stmt->close();

    header('Location: quotes.php?deleted=1');
    exit;
}

// Get filter
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$query = "SELECT * FROM quote_requests";
$params = [];
$types = "";

if ($filter_status !== 'all') {
    $query .= " WHERE status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

// Execute query
if ($filter_status !== 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

$quotes = [];
while ($row = $result->fetch_assoc()) {
    $quotes[] = $row;
}

if (isset($stmt)) {
    $stmt->close();
}

// Get statistics
$stats = $conn->query("
    SELECT
        status,
        COUNT(*) as count
    FROM quote_requests
    GROUP BY status
")->fetch_all(MYSQLI_ASSOC);

$total_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests")->fetch_assoc()['count'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajánlatkérések - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .quotes-header {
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
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #28313A 0%, #51636D 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 0.9rem;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #F4D740;
        }

        .quotes-grid {
            display: grid;
            gap: 20px;
        }

        .quote-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .quote-card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .quote-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .quote-header-left h3 {
            color: #28313A;
            margin-bottom: 5px;
        }

        .quote-meta {
            font-size: 0.85rem;
            color: #666;
        }

        .quote-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .quote-badge.new {
            background: #3498db;
            color: white;
        }

        .quote-badge.contacted {
            background: #f39c12;
            color: white;
        }

        .quote-badge.converted {
            background: #27ae60;
            color: white;
        }

        .quote-badge.closed {
            background: #95a5a6;
            color: white;
        }

        .quote-body {
            margin-bottom: 20px;
        }

        .quote-field {
            margin-bottom: 12px;
            display: flex;
            gap: 10px;
        }

        .quote-field-label {
            font-weight: 600;
            color: #28313A;
            min-width: 100px;
        }

        .quote-field-value {
            color: #666;
        }

        .quote-message {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #F4D740;
            margin-top: 15px;
        }

        .quote-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 0.85rem;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-status {
            background: #3498db;
            color: white;
        }

        .btn-status:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        .no-quotes {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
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
            <h1><i class="fas fa-envelope"></i> Ajánlatkérések</h1>
            <a href="../dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Vissza</a>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Ajánlatkérés státusza frissítve!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Ajánlatkérés törölve!
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Összes</h3>
                <div class="stat-number"><?= $total_quotes ?></div>
            </div>
            <?php
            $status_labels = ['new' => 'Új', 'contacted' => 'Kapcsolat', 'converted' => 'Konvertált', 'closed' => 'Lezárt'];
            foreach ($stats as $stat):
            ?>
                <div class="stat-card">
                    <h3><?= $status_labels[$stat['status']] ?? $stat['status'] ?></h3>
                    <div class="stat-number"><?= $stat['count'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Filters -->
        <div class="quotes-header">
            <div class="filter-tabs">
                <a href="?status=all" class="filter-tab <?= $filter_status === 'all' ? 'active' : '' ?>">
                    <i class="fas fa-th"></i> Minden
                </a>
                <a href="?status=new" class="filter-tab <?= $filter_status === 'new' ? 'active' : '' ?>">
                    <i class="fas fa-star"></i> Új
                </a>
                <a href="?status=contacted" class="filter-tab <?= $filter_status === 'contacted' ? 'active' : '' ?>">
                    <i class="fas fa-phone"></i> Kapcsolatfelvéve
                </a>
                <a href="?status=converted" class="filter-tab <?= $filter_status === 'converted' ? 'active' : '' ?>">
                    <i class="fas fa-check"></i> Konvertált
                </a>
                <a href="?status=closed" class="filter-tab <?= $filter_status === 'closed' ? 'active' : '' ?>">
                    <i class="fas fa-times"></i> Lezárt
                </a>
            </div>

            <a href="list.php" class="btn-primary">
                <i class="fas fa-boxes"></i> Csomagok Kezelése
            </a>
        </div>

        <!-- Quotes List -->
        <div class="quotes-grid">
            <?php if (empty($quotes)): ?>
                <div class="no-quotes">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #ccc; margin-bottom: 20px;"></i>
                    <p style="font-size: 1.2rem; color: #999;">Nincs megjeleníthető ajánlatkérés.</p>
                </div>
            <?php else: ?>
                <?php foreach ($quotes as $quote): ?>
                    <div class="quote-card">
                        <div class="quote-header">
                            <div class="quote-header-left">
                                <h3><?= htmlspecialchars($quote['name']) ?></h3>
                                <div class="quote-meta">
                                    <i class="fas fa-clock"></i> <?= date('Y-m-d H:i', strtotime($quote['created_at'])) ?>
                                    | <i class="fas fa-hashtag"></i><?= $quote['id'] ?>
                                </div>
                            </div>
                            <span class="quote-badge <?= $quote['status'] ?>">
                                <?= $status_labels[$quote['status']] ?? $quote['status'] ?>
                            </span>
                        </div>

                        <div class="quote-body">
                            <?php if ($quote['package_name']): ?>
                                <div class="quote-field">
                                    <div class="quote-field-label"><i class="fas fa-box"></i> Csomag:</div>
                                    <div class="quote-field-value"><strong><?= htmlspecialchars($quote['package_name']) ?></strong></div>
                                </div>
                            <?php endif; ?>

                            <div class="quote-field">
                                <div class="quote-field-label"><i class="fas fa-envelope"></i> Email:</div>
                                <div class="quote-field-value">
                                    <a href="mailto:<?= htmlspecialchars($quote['email']) ?>"><?= htmlspecialchars($quote['email']) ?></a>
                                </div>
                            </div>

                            <?php if ($quote['phone']): ?>
                                <div class="quote-field">
                                    <div class="quote-field-label"><i class="fas fa-phone"></i> Telefon:</div>
                                    <div class="quote-field-value">
                                        <a href="tel:<?= htmlspecialchars($quote['phone']) ?>"><?= htmlspecialchars($quote['phone']) ?></a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($quote['company']): ?>
                                <div class="quote-field">
                                    <div class="quote-field-label"><i class="fas fa-building"></i> Cég:</div>
                                    <div class="quote-field-value"><?= htmlspecialchars($quote['company']) ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if ($quote['message']): ?>
                                <div class="quote-message">
                                    <strong><i class="fas fa-comment"></i> Üzenet:</strong><br>
                                    <?= nl2br(htmlspecialchars($quote['message'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="quote-actions">
                            <select onchange="if(this.value) window.location.href='?update_status=<?= $quote['id'] ?>&status=' + this.value;" class="btn-small btn-status">
                                <option value="">Státusz váltás...</option>
                                <option value="new" <?= $quote['status'] === 'new' ? 'disabled' : '' ?>>Új</option>
                                <option value="contacted" <?= $quote['status'] === 'contacted' ? 'disabled' : '' ?>>Kapcsolatfelvéve</option>
                                <option value="converted" <?= $quote['status'] === 'converted' ? 'disabled' : '' ?>>Konvertált</option>
                                <option value="closed" <?= $quote['status'] === 'closed' ? 'disabled' : '' ?>>Lezárt</option>
                            </select>

                            <a href="?delete=<?= $quote['id'] ?>&status=<?= $filter_status ?>"
                               class="btn-small btn-delete"
                               onclick="return confirm('Biztosan törlöd ezt az ajánlatkérést?')">
                                <i class="fas fa-trash"></i> Törlés
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
