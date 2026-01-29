<?php
/**
 * Admin Értékelések Lista
 * Összes értékelés listázása jóváhagyási/törlési lehetőséggel
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../reviews/db.php';

// Adatbázis kapcsolat
$reviewsDB = new ReviewsDB();

// Státusz szűrés
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Lapozás
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Közvetlen PDO kapcsolat az összes értékelés lekéréséhez
require_once __DIR__ . '/../../config.php';

$conn = new PDO(
    "mysql:host=" . env('DB_HOST', 'localhost') . ";dbname=" . env('DB_NAME', 'szterszky_website') . ";charset=utf8mb4",
    env('DB_USER', 'root'),
    env('DB_PASS', ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// Query építése státusz alapján
$where = "";
if ($status_filter !== 'all') {
    $where = "WHERE status = :status";
}

$sql = "SELECT *
        FROM reviews
        $where
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $conn->prepare($sql);
if ($status_filter !== 'all') {
    $stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$reviews = $stmt->fetchAll();

// Összes értékelés száma
$count_sql = "SELECT COUNT(*) FROM reviews" . ($status_filter !== 'all' ? " WHERE status = :status" : "");
$count_stmt = $conn->prepare($count_sql);
if ($status_filter !== 'all') {
    $count_stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
}
$count_stmt->execute();
$total_reviews = $count_stmt->fetchColumn();
$total_pages = ceil($total_reviews / $per_page);

// Statisztikák
$stats_sql = "SELECT
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
                COUNT(*) as total_count,
                AVG(rating) as average_rating
              FROM reviews";
$stats = $conn->query($stats_sql)->fetch();

function formatTimeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $current = time();
    $diff = $current - $timestamp;

    if ($diff < 60) return 'Most';
    if ($diff < 3600) return floor($diff / 60) . ' perce';
    if ($diff < 86400) return floor($diff / 3600) . ' órája';
    if ($diff < 604800) return floor($diff / 86400) . ' napja';
    return date('Y.m.d H:i', $timestamp);
}

?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Értékelések - Admin</title>
    <link rel="stylesheet" href="../admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-approved { background: #27ae60; color: white; }
        .status-pending { background: #f39c12; color: white; }
        .status-rejected { background: #e74c3c; color: white; }

        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 10px;
        }

        .filter-tab {
            padding: 8px 16px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            color: #7f8c8d;
            text-decoration: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .filter-tab:hover {
            color: #2c3e50;
        }

        .filter-tab.active {
            color: #3498db;
            border-bottom-color: #3498db;
            font-weight: 600;
        }

        .review-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .review-table th {
            background: #2c3e50;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .review-table td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .review-table tr:hover {
            background: #f8f9fa;
        }

        .review-text {
            max-width: 400px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #7f8c8d;
        }

        .rating-stars {
            color: #f39c12;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-approve {
            background: #27ae60;
            color: white;
        }

        .btn-approve:hover {
            background: #229954;
        }

        .btn-reject {
            background: #e74c3c;
            color: white;
        }

        .btn-reject:hover {
            background: #c0392b;
        }

        .btn-delete {
            background: #95a5a6;
            color: white;
        }

        .btn-delete:hover {
            background: #7f8c8d;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }

        .pagination a, .pagination span {
            padding: 8px 12px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #2c3e50;
        }

        .pagination a:hover {
            background: #3498db;
            color: white;
        }

        .pagination .current {
            background: #3498db;
            color: white;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2>Admin Panel</h2>
            </div>
            <nav class="admin-nav">
                <a href="../dashboard.php"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="../blog/list.php"><i class="fas fa-newspaper"></i> Blog Bejegyzések</a>
                <a href="list.php" class="active"><i class="fas fa-star"></i> Értékelések</a>
                <a href="../../index.html" target="_blank"><i class="fas fa-external-link-alt"></i> Oldal Megtekintése</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Kijelentkezés</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-star"></i> Értékelések Kezelése</h1>
            </div>

            <!-- Statisztikák -->
            <div class="stats-cards">
                <div class="stat-card">
                    <h3>Összes Értékelés</h3>
                    <div class="number"><?php echo $stats['total_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Jóváhagyott</h3>
                    <div class="number" style="color: #27ae60;"><?php echo $stats['approved_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Jóváhagyásra vár</h3>
                    <div class="number" style="color: #f39c12;"><?php echo $stats['pending_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Elutasított</h3>
                    <div class="number" style="color: #e74c3c;"><?php echo $stats['rejected_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Átlag Értékelés</h3>
                    <div class="number" style="color: #f39c12;">
                        <?php echo number_format($stats['average_rating'] ?? 0, 1); ?>
                        <i class="fas fa-star" style="font-size: 1.2rem;"></i>
                    </div>
                </div>
            </div>

            <!-- Szűrő Tabok -->
            <div class="filter-tabs">
                <a href="list.php?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                    Összes (<?php echo $stats['total_count']; ?>)
                </a>
                <a href="list.php?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                    Jóváhagyásra vár (<?php echo $stats['pending_count']; ?>)
                </a>
                <a href="list.php?status=approved" class="filter-tab <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">
                    Jóváhagyott (<?php echo $stats['approved_count']; ?>)
                </a>
                <a href="list.php?status=rejected" class="filter-tab <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">
                    Elutasított (<?php echo $stats['rejected_count']; ?>)
                </a>
            </div>

            <!-- Értékelések Táblázat -->
            <?php if (empty($reviews)): ?>
                <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 8px;">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #bdc3c7; margin-bottom: 20px;"></i>
                    <h2 style="color: #7f8c8d;">Még nincsenek értékelések</h2>
                    <p style="color: #95a5a6;">Az értékelések itt jelennek majd meg.</p>
                </div>
            <?php else: ?>
                <table class="review-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Név</th>
                            <th style="width: 120px;">Értékelés</th>
                            <th>Vélemény</th>
                            <th>Státusz</th>
                            <th style="width: 150px;">Dátum</th>
                            <th style="width: 250px;">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td><?php echo $review['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($review['name']); ?></strong>
                                </td>
                                <td>
                                    <span class="rating-stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="<?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                                        <?php endfor; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="review-text" title="<?php echo htmlspecialchars($review['review_text']); ?>">
                                        <?php echo htmlspecialchars($review['review_text']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $review['status']; ?>">
                                        <?php
                                        $status_labels = [
                                            'approved' => 'Jóváhagyva',
                                            'pending' => 'Jóváhagyásra vár',
                                            'rejected' => 'Elutasítva'
                                        ];
                                        echo $status_labels[$review['status']] ?? $review['status'];
                                        ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.85rem; color: #7f8c8d;">
                                    <?php echo formatTimeAgo($review['created_at']); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($review['status'] !== 'approved'): ?>
                                            <a href="approve.php?id=<?php echo $review['id']; ?>"
                                               class="btn-small btn-approve"
                                               title="Jóváhagy"
                                               onclick="return confirm('Biztosan jóváhagyod ezt az értékelést?')">
                                                <i class="fas fa-check"></i> Jóváhagy
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($review['status'] !== 'rejected'): ?>
                                            <a href="reject.php?id=<?php echo $review['id']; ?>"
                                               class="btn-small btn-reject"
                                               title="Elutasít"
                                               onclick="return confirm('Biztosan elutasítod ezt az értékelést?')">
                                                <i class="fas fa-times"></i> Elutasít
                                            </a>
                                        <?php endif; ?>

                                        <a href="delete.php?id=<?php echo $review['id']; ?>"
                                           class="btn-small btn-delete"
                                           title="Töröl"
                                           onclick="return confirm('Biztosan törölni szeretnéd ezt az értékelést? Ez a művelet nem vonható vissza!')">
                                            <i class="fas fa-trash"></i> Töröl
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Lapozás -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page - 1; ?>">
                                <i class="fas fa-chevron-left"></i> Előző
                            </a>
                        <?php endif; ?>

                        <span class="current">
                            <?php echo $page; ?> / <?php echo $total_pages; ?>
                        </span>

                        <?php if ($page < $total_pages): ?>
                            <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page + 1; ?>">
                                Következő <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
