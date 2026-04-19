<?php
/**
 * AURELIA E-Commerce Configuration
 * Cosmetics, Undergarments & Baskets Store
 */

// Error Reporting (Disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Output Buffering - Prevent blank pages on back button
if (!ob_get_level()) {
    ob_start();
}

// Performance Optimization - Enable compression
if (!ini_get('zlib.output_compression')) {
    ini_set('zlib.output_compression', 'On');
    ini_set('zlib.output_compression_level', '6');
}

// Prevent caching issues on back button (admin pages only)
if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Sun, 01 Jan 2014 00:00:00 GMT');
} else {
    // Frontend pages can be cached for better performance
    header('Cache-Control: public, max-age=300'); // 5 minutes cache
}

// Set memory limit for better performance
ini_set('memory_limit', '256M');

// Increase max execution time
set_time_limit(60);

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'luxehome');

// Site Configuration
define('SITE_URL', 'http://localhost/luxehome');
define('ADMIN_URL', SITE_URL . '/admin');
define('SITE_TAGLINE', 'Cosmetics, Undergarments & Baskets');

// SITE_NAME will be loaded from database after DB connection
$GLOBALS['SITE_NAME_DYNAMIC'] = null;

// Paths
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('ASSETS_URL', SITE_URL . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('UPLOADS_URL', SITE_URL . '/uploads');

// Security
define('CSRF_TOKEN_NAME', 'luxehome_csrf_token');
define('SESSION_LIFETIME', 7200); // 2 hours

// Pagination
define('PRODUCTS_PER_PAGE', 12);
define('ADMIN_PER_PAGE', 20);

// Currency (Pakistani Rupees)
define('CURRENCY', 'PKR');
define('CURRENCY_SYMBOL', 'Rs.');

// Shipping (Pakistan)
define('FREE_SHIPPING_THRESHOLD', 3000);
define('FLAT_SHIPPING_RATE', 199);
define('TAX_RATE', 18.0);

// Image Settings
define('MAX_IMAGE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('PRODUCT_IMAGE_WIDTH', 800);
define('PRODUCT_IMAGE_HEIGHT', 800);
define('THUMBNAIL_WIDTH', 300);
define('THUMBNAIL_HEIGHT', 300);

// Time Zone (Pakistan)
date_default_timezone_set('Asia/Karachi');

// Database Connection Class
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $conn;
    private $stmt;
    private $error;

    public function __construct() {
        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];

        try {
            $this->conn = new PDO($dsn, $this->user, $this->pass, $options);
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            error_log("Database Connection Error: " . $this->error);
            throw new Exception("Database connection failed. Please try again later.");
        }
    }

    public function query($sql) {
        $this->stmt = $this->conn->prepare($sql);
        return $this;
    }

    public function bind($param, $value, $type = null) {
        if(is_null($type)) {
            switch(true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
        return $this;
    }

    public function execute($params = null) {
        if ($params !== null && !empty($params)) {
            return $this->stmt->execute($params);
        }
        return $this->stmt->execute();
    }

    public function resultSet($params = null) {
        if ($params !== null && !empty($params)) {
            $this->execute($params);
        } else {
            $this->execute();
        }
        return $this->stmt->fetchAll();
    }

    public function single($params = null) {
        if ($params !== null && !empty($params)) {
            $this->execute($params);
        } else {
            $this->execute();
        }
        return $this->stmt->fetch();
    }

    public function rowCount() {
        return $this->stmt->rowCount();
    }

    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }

    public function beginTransaction() {
        return $this->conn->beginTransaction();
    }

    public function commit() {
        return $this->conn->commit();
    }

    public function getConnection() {
        return $this->conn;
    }

    public function rollBack() {
        return $this->conn->rollBack();
    }

    public function errorInfo() {
        if ($this->stmt) {
            return $this->stmt->errorInfo();
        }
        return $this->conn->errorInfo();
    }
}

// Initialize Database
$db = new Database();
$pdo = $db->getConnection(); // Backwards compatibility

// Helper Functions
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function formatPrice($price) {
    return CURRENCY_SYMBOL . number_format($price, 2);
}

function generateSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

function generateOrderNumber() {
    return 'LH-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function generateCSRFToken() {
    if(!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    // Try PHP redirect first
    if (!headers_sent()) {
        header("Location: " . $url);
        exit();
    }
    // Fallback to JavaScript redirect if headers already sent
    echo "<script>window.location.href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
    echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "'></noscript>";
    exit();
}

function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if(isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

function displayFlashMessage() {
    $flash = getFlashMessage();
    if($flash) {
        $class = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'error' ? 'alert-danger' : 'alert-info');
        echo '<div class="alert ' . $class . ' alert-dismissible fade show" role="alert">';
        echo $flash['message'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
}

function getCartCount() {
    if(isLoggedIn()) {
        global $db;
        $db->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = :user_id");
        $db->bind(':user_id', $_SESSION['user_id']);
        $result = $db->single();
        return $result['count'] ?? 0;
    }
    return isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
}

function getWishlistCount() {
    if(isLoggedIn()) {
        global $db;
        $db->query("SELECT COUNT(*) as count FROM wishlist WHERE user_id = :user_id");
        $db->bind(':user_id', $_SESSION['user_id']);
        $result = $db->single();
        return $result['count'] ?? 0;
    }
    return 0;
}

function truncateText($text, $length = 100) {
    if(strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

function ensureInstagramFeedTable() {
    global $db;
    $db->query("CREATE TABLE IF NOT EXISTS instagram_feed (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(255) NOT NULL,
        link VARCHAR(255) DEFAULT NULL,
        caption VARCHAR(255) DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $db->execute();
}

function getStarRating($rating) {
    $stars = '';
    for($i = 1; $i <= 5; $i++) {
        if($i <= $rating) {
            $stars .= '<i class="fas fa-star"></i>';
        } elseif($i - 0.5 <= $rating) {
            $stars .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $stars .= '<i class="far fa-star"></i>';
        }
    }
    return $stars;
}

function getProductImageUrl($image) {
    if (empty($image)) {
        return UPLOADS_URL . '/products/product-default.jpg';
    }

    $image = trim($image);
    $image = str_replace('\\', '/', $image); // normalize windows paths
    $image = preg_replace('#^\.{1,2}/+#', '', $image); // remove ./ or ../ prefix
    $image = preg_replace('#/+#', '/', $image); // collapse multiple slashes

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    if (strpos($image, '/') === 0) {
        return SITE_URL . $image;
    }

    if (strpos($image, 'uploads/') === 0) {
        // input like uploads/products/foo.jpg
        return SITE_URL . '/' . ltrim($image, '/');
    }

    if (strpos($image, 'products/') === 0) {
        // input like products/foo.jpg
        return UPLOADS_URL . '/' . ltrim($image, '/');
    }

    // Fallback: assume inside uploads/products
    return UPLOADS_URL . '/products/' . ltrim($image, '/');
}

/**
 * Get product page URL
 * @param string $slug Product slug
 * @param array $params Optional query parameters
 * @return string Product URL
 */
function getProductUrl($slug, $params = []) {
    $url = SITE_URL . '/product.php?slug=' . urlencode($slug);
    
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $url .= '&' . urlencode($key) . '=' . urlencode($value);
        }
    }
    
    return $url;
}

/**
 * Get category page URL
 * @param string $slug Category slug
 * @return string Category URL
 */
function getCategoryUrl($slug) {
    return SITE_URL . '/category.php?slug=' . urlencode($slug);
}

/**
 * Get shop page URL with optional filters
 * @param array $params Optional query parameters (category, sort, etc)
 * @return string Shop URL
 */
function getShopUrl($params = []) {
    $url = SITE_URL . '/shop.php';
    
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    
    return $url;
}

function getCategoryImageUrl($image) {
    if (empty($image)) {
        return ASSETS_URL . '/images/category-default.jpg';
    }

    $image = trim($image);

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    if (strpos($image, '/') === 0) {
        return SITE_URL . $image;
    }

    if (strpos($image, 'uploads/') === 0) {
        return SITE_URL . '/' . ltrim($image, '/');
    }

    if (strpos($image, 'categories/') === 0) {
        // If stored as categories/filename.jpg, treat as uploads/categories
        return UPLOADS_URL . '/' . ltrim($image, '/');
    }

    // Prefer uploads/categories for dynamic categories, then assets/images
    if (file_exists(UPLOADS_PATH . '/categories/' . $image)) {
        return UPLOADS_URL . '/categories/' . $image;
    }

    if (file_exists(ROOT_PATH . '/assets/images/' . $image)) {
        return ASSETS_URL . '/images/' . $image;
    }

    return ASSETS_URL . '/images/category-default.jpg';
}

function getBannerImageUrl($image) {
    if (empty($image)) {
        return ASSETS_URL . '/images/banner-1.jpg';
    }

    $image = trim($image);

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    if (strpos($image, '/') === 0) {
        return SITE_URL . $image;
    }

    if (strpos($image, 'uploads/') === 0 || strpos($image, 'banners/') === 0) {
        return SITE_URL . '/' . ltrim($image, '/');
    }

    // prefer upload banner path
    if (file_exists(UPLOADS_PATH . '/banners/' . $image)) {
        return UPLOADS_URL . '/banners/' . $image;
    }

    if (file_exists(ROOT_PATH . '/assets/images/' . $image)) {
        return ASSETS_URL . '/images/' . $image;
    }

    return ASSETS_URL . '/images/banner-1.jpg';
}

function getSetting($key) {
    global $db;
    
    // Initialize settings cache in session if not exists
    if (!isset($_SESSION['settings_cache'])) {
        $_SESSION['settings_cache'] = [];
    }
    
    // Check if setting is already cached (cache for 5 minutes)
    $cache_key = $key;
    if (isset($_SESSION['settings_cache'][$cache_key]) && 
        isset($_SESSION['settings_cache'][$cache_key]['expires']) &&
        $_SESSION['settings_cache'][$cache_key]['expires'] > time()) {
        return $_SESSION['settings_cache'][$cache_key]['value'];
    }
    
    try {
        $db->query("SELECT setting_value FROM settings WHERE setting_key = :key");
        $db->bind(':key', $key);
        $result = $db->single();
        $value = $result ? $result['setting_value'] : '';
        
        // Cache the result for 5 minutes
        $_SESSION['settings_cache'][$cache_key] = [
            'value' => $value,
            'expires' => time() + 300 // 5 minutes cache
        ];
        
        return $value;
    } catch (Exception $e) {
        return '';
    }
}

// Get site name from database (with fallback)
function getSiteName() {
    if ($GLOBALS['SITE_NAME_DYNAMIC'] === null) {
        $name = getSetting('site_name');
        $GLOBALS['SITE_NAME_DYNAMIC'] = $name ?: 'Aurelia';
    }
    return $GLOBALS['SITE_NAME_DYNAMIC'];
}

// Define SITE_NAME constant from database if not already defined
if (!defined('SITE_NAME')) {
    $dbTemp = new Database();
    try {
        $dbTemp->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
        $result = $dbTemp->single();
        $siteName = $result ? $result['setting_value'] : 'Aurelia';
    } catch (Exception $e) {
        $siteName = 'Aurelia';
    }
    define('SITE_NAME', $siteName);
}

function uploadImage($file, $directory = 'products') {
    $uploadDir = UPLOADS_PATH . '/' . $directory . '/';
    
    if(!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Validate file
    if($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed'];
    }

    if($file['size'] > MAX_IMAGE_SIZE) {
        return ['success' => false, 'message' => 'File too large'];
    }

    if(!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;

    if(move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename];
    }

    return ['success' => false, 'message' => 'Failed to move file'];
}

function logActivity($action, $description = '') {
    global $db;
    $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $db->query("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (:user_id, :action, :description, :ip, :user_agent)");
    $db->bind(':user_id', $userId);
    $db->bind(':action', $action);
    $db->bind(':description', $description);
    $db->bind(':ip', $ip);
    $db->bind(':user_agent', $userAgent);
    $db->execute();
}

// Include helper functions
require_once __DIR__ . '/functions.php';

