<?php
// Load configuration
require_once __DIR__ . '/../config.php';

// Database configuration - Load from .env file
$db_host = env('DB_HOST');
$db_user = env('DB_USER');
$db_pass = env('DB_PASS');
$db_name = env('DB_NAME');

// Validate required environment variables
if (!$db_host || !$db_user || !$db_pass || !$db_name) {
    error_log('CRITICAL: Database credentials missing in .env file');
    die('Configuration error. Please contact administrator.');
}

function loginAdmin($user, $pass) {
    global $db_host, $db_user, $db_pass, $db_name;

    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

        if ($conn->connect_error) {
            error_log("Admin login - Database connection failed: " . $conn->connect_error);
            return false;
        }

        $conn->set_charset("utf8mb4");

        $stmt = $conn->prepare("SELECT id, username, password_hash, full_name FROM admin_users WHERE username = ? AND is_active = 1");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($pass, $admin['password_hash'])) {
                // Update last login
                $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                $updateStmt->bind_param("i", $admin['id']);
                $updateStmt->execute();
                $updateStmt->close();

                // Store admin info in session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_full_name'] = $admin['full_name'];

                $stmt->close();
                $conn->close();
                return true;
            }
        }

        $stmt->close();
        $conn->close();
        return false;

    } catch (Exception $e) {
        error_log("Admin login error: " . $e->getMessage());
        return false;
    }
}

function checkAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: index.php');
        exit;
    }
}

function getDatabase() {
    global $db_host, $db_user, $db_pass, $db_name;

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}
?>
