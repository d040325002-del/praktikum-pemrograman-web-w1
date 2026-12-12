<?php
/**
 * Helper Functions
 * Aplikasi Manajemen Arisan
 */

require_once __DIR__ . '/../config/database.php';

// Flash Messages
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Authentication Helpers
function is_logged_in() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        header('Location: ' . base_url('auth/login.php'));
        exit;
    }
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

// Input Sanitization
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

// Format Currency Rupiah
function format_rupiah($number, $with_prefix = true) {
    $formatted = number_format((float)$number, 0, ',', '.');
    return $with_prefix ? 'Rp ' . $formatted : $formatted;
}

// Format Indonesian Date
function format_date($date_str, $with_time = false) {
    if (!$date_str || $date_str == '0000-00-00') {
        return '-';
    }
    
    $timestamp = strtotime($date_str);
    if (!$timestamp) return '-';

    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $d = date('d', $timestamp);
    $m = $months[(int)date('m', $timestamp)];
    $y = date('Y', $timestamp);

    $result = "$d $m $y";
    if ($with_time) {
        $result .= ' ' . date('H:i', $timestamp) . ' WIB';
    }
    return $result;
}

// Format Short Date (e.g. 23 Okt 2026)
function format_date_short($date_str) {
    if (!$date_str || $date_str == '0000-00-00') return '-';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return '-';

    $short_months = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    return date('d', $timestamp) . ' ' . $short_months[(int)date('m', $timestamp)] . ' ' . date('Y', $timestamp);
}

// Generate Unique Invoice Number
function generate_invoice_no() {
    $db = get_db();
    $prefix = 'INV-' . date('Ym') . '-';
    $stmt = $db->prepare("SELECT invoice_no FROM payments WHERE invoice_no LIKE :prefix ORDER BY id DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetch();

    if ($last) {
        $last_num = (int)substr($last['invoice_no'], strlen($prefix));
        $new_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_num = '001';
    }
    return $prefix . $new_num;
}

// Generate Unique Member Code
function generate_member_code() {
    $db = get_db();
    $prefix = 'MBR-';
    $stmt = $db->query("SELECT member_code FROM members WHERE member_code LIKE 'MBR-%' ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch();

    if ($last) {
        $last_num = (int)str_replace('MBR-', '', $last['member_code']);
        $new_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_num = '001';
    }
    return $prefix . $new_num;
}

// Log Activity
function log_activity($activity, $description, $user_id = null) {
    try {
        $db = get_db();
        if ($user_id === null && isset($_SESSION['user']['id'])) {
            $user_id = $_SESSION['user']['id'];
        }
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, activity, description) VALUES (:uid, :act, :desc)");
        $stmt->execute([
            ':uid' => $user_id,
            ':act' => $activity,
            ':desc' => $description
        ]);
    } catch (Exception $e) {
        // Silently fail logging rather than breaking main transaction
    }
}

// CSRF Protection
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Get initials for avatar fallback
function get_initials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach ($words as $w) {
        if (!empty($w)) {
            $initials .= strtoupper($w[0]);
            if (strlen($initials) >= 2) break;
        }
    }
    return $initials ?: 'AR';
}
