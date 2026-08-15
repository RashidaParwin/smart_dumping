<?php
// config/config.php
// Global configuration constants

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('SITE_NAME', 'Smart Dumping Spot Reporter');
define('BASE_URL', '/smart_dumping/');

// Directory Paths
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB

// Environmental Priority Weights
define('WEIGHT_SCHOOL', 2.0);
define('WEIGHT_HOSPITAL', 3.0);
define('WEIGHT_RELIGIOUS', 1.5);

// Default coordinates (Sri Lanka / Colombo)
define('DEFAULT_LAT', 6.927179);
define('DEFAULT_LNG', 79.861244);
define('DEFAULT_ZOOM', 12);

// Handle Localization Switcher
if (isset($_GET['lang'])) {
    $selectedLang = trim($_GET['lang']);
    if (in_array($selectedLang, ['en', 'si', 'ta'], true)) {
        $_SESSION['lang'] = $selectedLang;
    }
}
if (empty($_SESSION['lang'])) {
    $_SESSION['lang'] = 'en';
}

$langPath = __DIR__ . '/../languages/';
switch ($_SESSION['lang']) {
    case 'si':
        require_once $langPath . 'sinhala.php';
        break;
    case 'ta':
        require_once $langPath . 'tamil.php';
        break;
    default:
        require_once $langPath . 'english.php';
}
?>
