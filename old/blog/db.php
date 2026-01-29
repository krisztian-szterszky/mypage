<?php
/**
 * Blog Database Helper
 * Kezeli az adatbázis kapcsolatot és blog lekérdezéseket
 */

require_once __DIR__ . '/../config.php';

class BlogDB {
    private $conn;

    public function __construct() {
        $this->connect();
    }

    /**
     * Adatbázis kapcsolat létrehozása
     */
    private function connect() {
        // Load database credentials from .env file
        $host = env('DB_HOST');
        $dbname = env('DB_NAME');
        $username = env('DB_USER');
        $password = env('DB_PASS');

        // Validate required environment variables
        if (!$host || !$dbname || !$username || !$password) {
            error_log('CRITICAL: Database credentials missing in .env file');
            die('Configuration error. Please contact administrator.');
        }

        try {
            $this->conn = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            error_log("Blog DB Connection Error: " . $e->getMessage());
            die("Adatbázis kapcsolódási hiba. Kérjük, próbálja újra később.");
        }
    }

    /**
     * Összes publikált blog bejegyzés lekérése (lapozással)
     */
    private function hasLangColumn() {
        static $exists = null;
        if ($exists !== null) return $exists;
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM blog_posts LIKE 'lang'");
            $exists = $stmt && $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            error_log('BlogDB lang column check failed: '.$e->getMessage());
            $exists = false;
        }
        return $exists;
    }

    public function getPosts($limit = 10, $offset = 0, $category_id = null, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.excerpt,
                    bp.featured_image,
                    bp.published_at,
                    bp.reading_time,
                    bp.views,
                    bp.author,
                    bc.name AS category_name,
                    bc.slug AS category_slug
                FROM blog_posts bp
                LEFT JOIN blog_categories bc ON bp.category_id = bc.id
                WHERE bp.status = 'published'";

        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND bp.lang = :lang";
        }

        if ($category_id) {
            $sql .= " AND bp.category_id = :category_id";
        }

        $sql .= " ORDER BY bp.published_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        if ($category_id) {
            $stmt->bindValue(':category_id', (int)$category_id, PDO::PARAM_INT);
        }
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Egy blog bejegyzés lekérése slug alapján
     */
    public function getPostBySlug($slug, $lang = null) {
        $sql = "SELECT
                    bp.*,
                    bc.name AS category_name,
                    bc.slug AS category_slug
                FROM blog_posts bp
                LEFT JOIN blog_categories bc ON bp.category_id = bc.id
                WHERE bp.slug = :slug AND bp.status = 'published'
                " . ($lang && $this->hasLangColumn() ? " AND bp.lang = :lang" : "") . "
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        $post = $stmt->fetch();

        // Megtekintések számának növelése
        if ($post) {
            $this->incrementViews($post['id']);
        }

        return $post;
    }

    /**
     * Megtekintések számának növelése
     */
    private function incrementViews($post_id) {
        $sql = "UPDATE blog_posts SET views = views + 1 WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $post_id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * Blog bejegyzéshez kapcsolódó címkék lekérése
     */
    public function getPostTags($post_id) {
        $sql = "SELECT bt.id, bt.name, bt.slug
                FROM blog_tags bt
                INNER JOIN blog_post_tags bpt ON bt.id = bpt.tag_id
                WHERE bpt.post_id = :post_id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':post_id', $post_id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Kapcsolódó cikkek lekérése (azonos kategória alapján)
     */
    public function getRelatedPosts($category_id, $current_post_id, $limit = 3, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.excerpt,
                    bp.featured_image,
                    bp.published_at,
                    bp.reading_time
                FROM blog_posts bp
                WHERE bp.category_id = :category_id
                AND bp.id != :current_id
                AND bp.status = 'published' ";

        if ($lang && $this->hasLangColumn()) {
            $sql .= "AND bp.lang = :lang ";
        }

        $sql .= "ORDER BY bp.published_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':current_id', $current_post_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Összes aktív kategória lekérése
     */
    public function getCategories($lang = null) {
        $sql = "SELECT * FROM blog_categories
                WHERE is_active = 1";

        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND lang = :lang";
        }

        $sql .= " ORDER BY display_order ASC, name ASC";

        $stmt = $this->conn->prepare($sql);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Kategória lekérése slug alapján
     */
    public function getCategoryBySlug($slug, $lang = null) {
        $sql = "SELECT * FROM blog_categories WHERE slug = :slug";
        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND lang = :lang";
        }
        $sql .= " LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Publikált bejegyzések számának lekérése
     */
    public function getPostCount($category_id = null, $lang = null) {
        $sql = "SELECT COUNT(*) FROM blog_posts WHERE status = 'published'";
        $hasLang = $lang && $this->hasLangColumn();

        if ($hasLang) {
            $sql .= " AND lang = :lang";
        }
        if ($category_id) {
            $sql .= " AND category_id = :category_id";
        }

        $stmt = $this->conn->prepare($sql);
        if ($hasLang) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        if ($category_id) {
            $stmt->bindValue(':category_id', (int)$category_id, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchColumn();
    }

    /**
     * Keresés blog bejegyzésekben
     */
    public function searchPosts($query, $limit = 10, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.excerpt,
                    bp.featured_image,
                    bp.published_at,
                    bp.reading_time,
                    bc.name AS category_name,
                    bc.slug AS category_slug
                FROM blog_posts bp
                LEFT JOIN blog_categories bc ON bp.category_id = bc.id
                WHERE bp.status = 'published'
                " . ($lang && $this->hasLangColumn() ? " AND bp.lang = :lang" : "") . "
                AND (bp.title LIKE :query OR bp.excerpt LIKE :query OR bp.content LIKE :query)
                ORDER BY bp.published_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $searchTerm = "%{$query}%";
        $stmt->bindValue(':query', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Legfrissebb publikált cikkek
     */
    public function getLatestPosts($limit = 2, $lang = null) {
        return $this->getPosts($limit, 0, null, $lang);
    }

    /**
     * Legolvasottabb (views) publikált cikkek
     */
    public function getTopViewedPosts($limit = 2, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.excerpt,
                    bp.featured_image,
                    bp.published_at,
                    bp.reading_time,
                    bp.views,
                    bp.author
                FROM blog_posts bp
                WHERE bp.status = 'published'";

        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND bp.lang = :lang";
        }

        $sql .= " ORDER BY bp.views DESC, bp.published_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Népszerű cikkek (legtöbb megtekintés)
     */
    public function getPopularPosts($limit = 5, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.views,
                    bp.published_at
                FROM blog_posts bp
                WHERE bp.status = 'published'";

        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND bp.lang = :lang";
        }

        $sql .= " ORDER BY bp.views DESC, bp.published_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Legfrissebb cikkek
     */
    public function getRecentPosts($limit = 5, $lang = null) {
        $sql = "SELECT
                    bp.id,
                    bp.title,
                    bp.slug,
                    bp.published_at
                FROM blog_posts bp
                WHERE bp.status = 'published'";

        if ($lang && $this->hasLangColumn()) {
            $sql .= " AND bp.lang = :lang";
        }

        $sql .= " ORDER BY bp.published_at DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        if ($lang && $this->hasLangColumn()) {
            $stmt->bindValue(':lang', $lang, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
