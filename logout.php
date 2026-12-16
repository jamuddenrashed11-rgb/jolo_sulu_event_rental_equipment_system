<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) log_activity('logout', 'User logged out');
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
session_regenerate_id(true);
flash_set('success', 'You have been logged out.');
redirect('auth/login.php');
