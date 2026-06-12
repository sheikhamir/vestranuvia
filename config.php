<?php
// Load environment variables from .env file
function loadEnv($path) {
    if (!file_exists($path)) {
        throw new Exception('.env file not found');
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
    }
}

// Load .env
loadEnv(__DIR__ . '/.env');

// Database Configuration
define('DB_HOST', $_ENV['LIVE_DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['LIVE_DB_USER'] ?? '');
define('DB_PASS', $_ENV['LIVE_DB_PASSWORD'] ?? '');
define('DB_NAME', $_ENV['LIVE_DB_NAME'] ?? '');

// App Configuration
define('APP_NAME', $_ENV['APP_NAME'] ?? 'VestraNuvia');
define('APP_URL', $_ENV['APP_URL'] ?? '');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');

// OneSignal Configuration
define('ONESIGNAL_APP_ID', $_ENV['ONESIGNAL_APP_ID'] ?? '');
define('ONESIGNAL_REST_API_KEY', $_ENV['ONESIGNAL_REST_API_KEY'] ?? '');

// API Authentication
define('API_TOKEN', $_ENV['API_TOKEN'] ?? '');

// Session Configuration
// Configure session before it starts (must be called before session_start())
// Session lasts for 1 year - user stays logged in indefinitely
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 31536000); // 1 year in seconds
    ini_set('session.gc_maxlifetime', 31536000); // Keep session data for 1 year on server
    ini_set('session.gc_probability', 0); // Disable automatic garbage collection to prevent session deletion
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    // Only set secure flag if actually using HTTPS
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    ini_set('session.cookie_secure', $isSecure ? 1 : 0);
    
    // Start session once with proper configuration
    session_start();
}

// Database Connection Class
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            // Set MySQL timezone to UTC to match stored timestamps
            $this->conn->exec("SET time_zone = '+00:00'");
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserializing
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Helper Functions
function redirect($url) {
    // If URL ends with .php, convert to slug
    if (substr($url, -4) === '.php') {
        $url = substr($url, 0, -4);
    }
    
    // Ensure URL starts with /
    if (!empty($url) && $url[0] !== '/') {
        $url = '/' . $url;
    }
    
    header("Location: " . $url);
    exit();
}

function url($path = '') {
    // Remove .php extension if present
    if (substr($path, -4) === '.php') {
        $path = substr($path, 0, -4);
    }
    
    // Ensure path starts with /
    if (!empty($path) && $path[0] !== '/') {
        $path = '/' . $path;
    }
    
    return APP_URL . $path;
}

function currentUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login');
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
