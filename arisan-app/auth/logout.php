<?php
/**
 * Logout Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user']['id'])) {
    log_activity('Logout', 'User ' . ($_SESSION['user']['name'] ?? '') . ' logout.', $_SESSION['user']['id']);
}

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if exists
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start fresh session to pass flash message
session_start();
set_flash('info', 'Kamu telah berhasil logout. Sampai jumpa lagi! 👋');

header('Location: ' . base_url('auth/login.php'));
exit;
