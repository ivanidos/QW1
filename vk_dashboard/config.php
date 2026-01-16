<?php
// VK Dashboard Configuration

// VK API Settings
define('VK_APP_ID', getenv('VK_APP_ID') ?: 'YOUR_VK_APP_ID');
define('VK_APP_SECRET', getenv('VK_APP_SECRET') ?: 'YOUR_VK_APP_SECRET');
define('VK_REDIRECT_URI', getenv('VK_REDIRECT_URI') ?: 'http://localhost:8000/callback');

// Dashboard Settings
define('DASHBOARD_NAME', 'VK Dashboard');
define('DASHBOARD_VERSION', '1.0.0');
define('PLUGIN_DIR', __DIR__ . '/plugins');

// Database settings (if needed)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'vk_dashboard');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Security settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('BLOCK_TIME', 900); // 15 minutes

// Paths
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));
define('ASSETS_PATH', BASE_URL . '/assets');
define('PLUGINS_PATH', BASE_URL . '/plugins');

// Error reporting
if (getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Initialize session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
    
    // Set session timeout
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['vk_user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function sanitizeOutput($buffer) {
    $search = array(
        '/\>[^\S ]+/s',     // strip whitespaces after tags, except space
        '/[^\S ]+\</s',     // strip whitespaces before tags, except space
        '/(\s)+/s'          // shorten multiple whitespace sequences
    );
    
    $replace = array(
        '>',
        '<',
        '\\1'
    );
    
    $buffer = preg_replace($search, $replace, $buffer);
    return $buffer;
}
?>