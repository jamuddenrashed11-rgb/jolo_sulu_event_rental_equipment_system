<?php
/**
 * Global configuration + bootstrap
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

define('BASE_URL', '/sulu_event_rental');
define('UPLOAD_DIR', dirname(__DIR__) . '/assets/uploads');
define('UPLOAD_URL', BASE_URL . '/assets/uploads');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // 3MB
define('ALLOWED_IMG_EXT', ['jpg', 'jpeg', 'png', 'webp']);

date_default_timezone_set('Asia/Manila');
mb_internal_encoding('UTF-8');

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

// System / brand name are editable in Admin > System Settings (stored in the `settings` table).
// The values below are only the fallback if the setting does not exist yet.
try {
    define('APP_NAME', get_setting('system_name', 'SULU EVENT EQUIPMENT RENTAL MANAGEMENT SYSTEM'));
    define('BRAND_NAME', get_setting('brand_name', 'SULU EVENT RENTAL'));
} catch (Throwable $e) {
    define('APP_NAME', 'SULU EVENT EQUIPMENT RENTAL MANAGEMENT SYSTEM');
    define('BRAND_NAME', 'SULU EVENT RENTAL');
}
