<?php
/**
 * Logout Handler - Niken Store
 */
require_once __DIR__ . '/config/functions.php';

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start new session just to show flash message
session_start();
set_flash('info', 'Anda telah berhasil keluar dari akun.');
redirect('login.php');
