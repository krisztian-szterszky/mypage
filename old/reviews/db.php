<?php
/**
 * Reviews Database Helper
 * Kezeli az adatbázis kapcsolatot és értékelés lekérdezéseket
 */

require_once __DIR__ . '/../config.php';

class ReviewsDB {
    private $conn;

    public function __construct() {
        $this->connect();
    }

    /**
     * Adatbázis kapcsolat létrehozása
     */
    private function connect() {
        $host = env('DB_HOST');
        $dbname = env('DB_NAME');
        $username = env('DB_USER');
        $password = env('DB_PASS');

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
            error_log("Reviews DB Connection Error: " . $e->getMessage());
            die("Adatbázis kapcsolódási hiba. Kérjük, próbálja újra később.");
        }
    }

    /**
     * Új értékelés létrehozása
     */
    public function createReview($name, $rating, $review_text, $ip_address = null, $user_agent = null) {
        $sql = "INSERT INTO reviews (name, rating, review_text, status, ip_address, user_agent)
                VALUES (:name, :rating, :review_text, 'pending', :ip_address, :user_agent)";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':name', $name, PDO::PARAM_STR);
            $stmt->bindValue(':rating', (int)$rating, PDO::PARAM_INT);
            $stmt->bindValue(':review_text', $review_text, PDO::PARAM_STR);
            $stmt->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
            $stmt->bindValue(':user_agent', $user_agent, PDO::PARAM_STR);
            $stmt->execute();

            return [
                'success' => true,
                'id' => $this->conn->lastInsertId(),
                'message' => 'Köszönjük az értékelést! Hamarosan megjelenik az oldalon.'
            ];
        } catch (PDOException $e) {
            error_log("Create review error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Hiba történt az értékelés mentése során.'
            ];
        }
    }

    /**
     * Jóváhagyott értékelések lekérése
     */
    public function getApprovedReviews($limit = 10, $offset = 0) {
        $sql = "SELECT id, name, rating, review_text, created_at
                FROM reviews
                WHERE status = 'approved'
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Értékelések statisztikáinak lekérése
     */
    public function getReviewStats() {
        $sql = "SELECT
                    COUNT(*) as total_reviews,
                    AVG(rating) as average_rating,
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                    SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                    SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                    SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                    SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
                FROM reviews
                WHERE status = 'approved'";

        $stmt = $this->conn->query($sql);
        $stats = $stmt->fetch();

        // Átlag kerekítése két tizedesre
        if ($stats['average_rating']) {
            $stats['average_rating'] = round($stats['average_rating'], 1);
        } else {
            $stats['average_rating'] = 0;
        }

        return $stats;
    }

    /**
     * Értékelés lekérése ID alapján
     */
    public function getReviewById($id) {
        $sql = "SELECT * FROM reviews WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Értékelés státuszának frissítése (admin funkcionalitáshoz)
     */
    public function updateReviewStatus($id, $status) {
        $valid_statuses = ['pending', 'approved', 'rejected'];

        if (!in_array($status, $valid_statuses)) {
            return false;
        }

        $sql = "UPDATE reviews SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Jóváhagyott értékelések számának lekérése
     */
    public function getApprovedReviewsCount() {
        $sql = "SELECT COUNT(*) FROM reviews WHERE status = 'approved'";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchColumn();
    }
}
