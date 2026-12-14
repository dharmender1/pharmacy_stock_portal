<?php
declare(strict_types=1);

define('APP_NAME', 'Pharmacy Stock Portal');
define('APP_URL', 'http://localhost/projects/pharmacy-stock-portal'); // Local XAMPP URL; no trailing slash
define('APP_ENV', 'development'); // production on live server
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pharmacy_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

date_default_timezone_set('Asia/Kolkata');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('pharmacy_portal_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax'
    ]);
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/storage/uploads');
