<?php
/**
 * Admin Blog Lista
 * Összes blog bejegyzés listázása szerkesztési lehetőséggel
 */

session_start();
require_once '../auth.php';
checkAdminAuth();

require_once '../../blog/db.php';
require_once '../../blog/functions.php';

// Adatbázis kapcsolat
$db = new BlogDB();

// Státusz szűrés
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Lapozás
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Bejegyzések lekérése (minden státusszal az adminban)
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

$sql = "SELECT
            bp.id,
            bp.title,
            bp.slug,
            bp.status,
            bp.published_at,
            bp.views,
            bp.created_at,
            bc.name as category_name
        FROM blog_posts bp
        LEFT JOIN blog_categories bc ON bp.category_id = bc.id
        $where
        ORDER BY bp.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $conn->prepare($sql);
if ($status_filter !== 'all') {
    $stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

// Összes bejegyzés száma
$count_sql = "SELECT COUNT(*) FROM blog_posts" . ($status_filter !== 'all' ? " WHERE status = :status" : "");
$count_stmt = $conn->prepare($count_sql);
if ($status_filter !== 'all') {
    $count_stmt->bindValue(':status', $status_filter, PDO::PARAM_STR);
}
$count_stmt->execute();
$total_posts = $count_stmt->fetchColumn();
$total_pages = ceil($total_posts / $per_page);

// Statisztikák
$stats_sql = "SELECT
                COUNT(CASE WHEN status = 'published' THEN 1 END) as published_count,
                COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_count,
                COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_count,
                COUNT(*) as total_count
              FROM blog_posts";
$stats = $conn->query($stats_sql)->fetch();

?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Bejegyzések - Admin</title>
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

        .status-published { background: #27ae60; color: white; }
        .status-draft { background: #95a5a6; color: white; }
        .status-scheduled { background: #f39c12; color: white; }
        .status-archived { background: #7f8c8d; color: white; }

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

        .post-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .post-table th {
            background: #2c3e50;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .post-table td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .post-table tr:hover {
            background: #f8f9fa;
        }

        .post-title-link {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
        }

        .post-title-link:hover {
            color: #3498db;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-view {
            background: #27ae60;
            color: white;
        }

        .btn-view:hover {
            background: #229954;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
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
                <a href="list.php" class="active"><i class="fas fa-newspaper"></i> Blog Bejegyzések</a>
                <a href="../../blog/index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Blog Megtekintése</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Kijelentkezés</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-newspaper"></i> Blog Bejegyzések</h1>
                <a href="new.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Új Bejegyzés
                </a>
            </div>

            <!-- Statisztikák -->
            <div class="stats-cards">
                <div class="stat-card">
                    <h3>Összes Bejegyzés</h3>
                    <div class="number"><?php echo $stats['total_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Publikált</h3>
                    <div class="number" style="color: #27ae60;"><?php echo $stats['published_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Vázlatok</h3>
                    <div class="number" style="color: #95a5a6;"><?php echo $stats['draft_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Ütemezett</h3>
                    <div class="number" style="color: #f39c12;"><?php echo $stats['scheduled_count']; ?></div>
                </div>
            </div>

            <!-- Szűrő Tabok -->
            <div class="filter-tabs">
                <a href="list.php?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                    Összes (<?php echo $stats['total_count']; ?>)
                </a>
                <a href="list.php?status=published" class="filter-tab <?php echo $status_filter === 'published' ? 'active' : ''; ?>">
                    Publikált (<?php echo $stats['published_count']; ?>)
                </a>
                <a href="list.php?status=draft" class="filter-tab <?php echo $status_filter === 'draft' ? 'active' : ''; ?>">
                    Vázlatok (<?php echo $stats['draft_count']; ?>)
                </a>
                <a href="list.php?status=scheduled" class="filter-tab <?php echo $status_filter === 'scheduled' ? 'active' : ''; ?>">
                    Ütemezett (<?php echo $stats['scheduled_count']; ?>)
                </a>
            </div>

            <!-- Blog Táblázat -->
            <?php if (empty($posts)): ?>
                <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 8px;">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #bdc3c7; margin-bottom: 20px;"></i>
                    <h2 style="color: #7f8c8d;">Még nincsenek bejegyzések</h2>
                    <p style="color: #95a5a6; margin-bottom: 20px;">Kezdd el az első cikk megírását!</p>
                    <a href="new.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Új Bejegyzés Létrehozása
                    </a>
                </div>
            <?php else: ?>
                <table class="post-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Cím</th>
                            <th>Kategória</th>
                            <th>Státusz</th>
                            <th style="width: 120px;">Megtekintések</th>
                            <th style="width: 150px;">Dátum</th>
                            <th style="width: 200px;">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td><?php echo $post['id']; ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $post['id']; ?>" class="post-title-link">
                                        <?php echo e($post['title']); ?>
                                    </a>
                                    <br>
                                    <small style="color: #95a5a6;">/<?php echo e($post['slug']); ?></small>
                                </td>
                                <td><?php echo $post['category_name'] ? e($post['category_name']) : '<span style="color: #95a5a6;">-</span>'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $post['status']; ?>">
                                        <?php
                                        $status_labels = [
                                            'published' => 'Publikált',
                                            'draft' => 'Vázlat',
                                            'scheduled' => 'Ütemezett',
                                            'archived' => 'Archivált'
                                        ];
                                        echo $status_labels[$post['status']] ?? $post['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="far fa-eye"></i> <?php echo number_format($post['views']); ?>
                                </td>
                                <td style="font-size: 0.85rem; color: #7f8c8d;">
                                    <?php echo $post['published_at'] ? formatDateHu($post['published_at']) : formatDateHu($post['created_at']); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn-small btn-edit" title="Szerkesztés">
                                            <i class="fas fa-edit"></i> Szerkeszt
                                        </a>
                                        <?php if ($post['status'] === 'published'): ?>
                                            <a href="../../blog/post.php?slug=<?php echo e($post['slug']); ?>" class="btn-small btn-view" target="_blank" title="Megtekintés">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button onclick="deletePost(<?php echo $post['id']; ?>, '<?php echo e($post['title']); ?>')" class="btn-small btn-delete" title="Törlés">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

    <script>
        function deletePost(id, title) {
            if (confirm('Biztosan törölni szeretnéd ezt a bejegyzést?\n\n"' + title + '"')) {
                window.location.href = 'delete.php?id=' + id;
            }
        }
    </script>
</body>
</html>
