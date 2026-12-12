<?php
/**
 * Shared Header Partial
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Ensure user is authenticated for app pages
if (!isset($allow_unauthenticated) || !$allow_unauthenticated) {
    require_login();
}

if (isset($_SESSION['user']['name'])) {
    $_SESSION['user']['name'] = trim(str_ireplace('Rafif', '', $_SESSION['user']['name'])) ?: 'Uza';
}
$current_user = current_user();
$page_title = $page_title ?? 'Dashboard';
$current_page = $current_page ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> - <?= APP_NAME ?></title>
  <meta name="description" content="Aplikasi Web Manajemen Arisan Modern, Simple, Clean dan Gen Z-Friendly">
  
  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome 6 Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <!-- Canvas Confetti CDN for Winner Reveal -->
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

  <!-- Main Custom Stylesheet -->
  <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
  <div class="app-container">
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay"></div>

    <!-- App Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="app-main">
      <!-- Top Navbar -->
      <?php include __DIR__ . '/navbar.php'; ?>

      <!-- App Body View -->
      <div class="app-content">
        <!-- Flash Alert Notification -->
        <?php $flash = get_flash(); if ($flash): ?>
          <div class="alert-genz alert-<?= htmlspecialchars($flash['type']) ?>-genz auto-dismiss-alert">
            <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'exclamation-circle' : 'info-circle') ?>"></i>
            <div><?= htmlspecialchars($flash['message']) ?></div>
          </div>
        <?php endif; ?>
