<?php
/**
 * Database & App Configuration
 * Aplikasi Manajemen Arisan Modern & Gen Z-friendly
 */

// Start session if not started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_arisan');
define('DB_PORT', '3306');

// App Info
define('APP_NAME', 'Arisan Gen Z');
define('APP_TAGLINE', 'Modern Arisan Management System');
define('APP_VERSION', '1.0.0');

// Database Connection Singleton (PDO)
function get_db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("<div style='font-family: sans-serif; padding: 30px; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 12px; max-width: 600px; margin: 40px auto; color: #9f1239;'>
                <h3 style='margin-top: 0;'>⚠️ Gagal Menghubungkan ke Database</h3>
                <p>Pastikan MySQL di XAMPP / Laragon sudah aktif dan database <code>db_arisan</code> sudah diimpor.</p>
                <p><small>Error: " . htmlspecialchars($e->getMessage()) . "</small></p>
            </div>");
        }
    }
    return $pdo;
}

// Detect Dynamic Base URL
function base_url($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Get document root and script directory to find relative path to arisan-app
    $script_dir = str_replace('\\', '/', dirname(__DIR__));
    $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    
    $relative_path = '';
    if (!empty($doc_root) && strpos($script_dir, $doc_root) === 0) {
        $relative_path = substr($script_dir, strlen($doc_root));
    } else {
        // Fallback for custom dev servers or subfolder setups
        $current_script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $pos = strpos($current_script, '/arisan-app');
        if ($pos !== false) {
            $relative_path = substr($current_script, 0, $pos + 11);
        }
    }

    $base = rtrim($protocol . $host . $relative_path, '/');
    if ($path) {
        $base .= '/' . ltrim($path, '/');
    }
    return $base;
}
