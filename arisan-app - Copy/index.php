<?php
/**
 * Main Application Entry Point
 * Redirects to Dashboard if logged in, or Login if not authenticated.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    header('Location: ' . base_url('dashboard/index.php'));
} else {
    header('Location: ' . base_url('auth/login.php'));
}
exit;
