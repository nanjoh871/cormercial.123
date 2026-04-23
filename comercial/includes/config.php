<?php
// Secure configuration with environment fallback
session_start();
ini_set('display_errors', 0); // Disable in production
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

// Database credentials (USE ENV VARIABLES IN PRODUCTION)
define('DB_HOST', 'localhost');
define('DB_NAME', 'comercial');
define('DB_USER', 'root'); // CHANGE IN PRODUCTION
define('DB_PASS', '');     // CHANGE IN PRODUCTION
define('DB_CHARSET', 'utf8mb4');

// Application constants
define('APP_NAME', 'Comercial');
define('BASE_URL', 'http://localhost/comercial'); // Update for production
define('ASSETS_URL', BASE_URL . '/assets');
define('IMAGE_PATH', __DIR__ . '/../assets/images/products');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Timezone
date_default_timezone_set('America/Sao_Paulo'); // Adjust to your region

// Database connection with error handling
function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Service temporarily unavailable. Please try again later.");
        }
    }
    return $pdo;
}

// Security helpers
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// Redirect helper with exit
function redirect($path) {
    header("Location: " . BASE_URL . "/" . ltrim($path, '/'));
    exit();
}

// Check authentication
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('login.php');
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['user_role'] !== $role) {
        $_SESSION['error'] = "Access denied. Requires $role privileges.";
        redirect('index.php');
    }
}
?>