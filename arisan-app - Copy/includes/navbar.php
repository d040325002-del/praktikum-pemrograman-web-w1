<?php
/**
 * Top Navbar Partial
 */
?>
<header class="app-navbar">
  <div class="nav-left">
    <button type="button" class="sidebar-toggle-btn" aria-label="Toggle Navigation">
      <i class="fas fa-bars"></i>
    </button>
    <div class="nav-title">
      <h1><?= htmlspecialchars($page_title ?? 'Dashboard') ?></h1>
      <p>Aplikasi Arisan Modern & Clean</p>
    </div>
  </div>

  <div class="nav-right">
    <div class="badge-genz badge-baby-blue" style="padding: 6px 14px; font-size: 12px;">
      <i class="far fa-calendar-alt"></i>
      <span><?= date('d M Y') ?></span>
    </div>
    
    <a href="<?= base_url('settings/index.php') ?>" class="btn-action" title="Pengaturan Akun">
      <i class="fas fa-user-gear"></i>
    </a>
  </div>
</header>
