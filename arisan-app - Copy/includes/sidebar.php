<?php
/**
 * Sidebar Navigation
 */
?>
<aside class="app-sidebar">
  <div class="sidebar-header">
    <div class="logo-badge">
      <i class="fas fa-gift"></i>
    </div>
    <div class="brand-text">
      <h2><?= APP_NAME ?></h2>
      <span>Gen Z Edition 💙</span>
    </div>
  </div>

  <nav class="sidebar-menu">
    <div class="menu-label">Menu Utama</div>
    
    <a href="<?= base_url('dashboard/index.php') ?>" class="menu-item <?= ($current_page === 'dashboard') ? 'active' : '' ?>">
      <i class="fas fa-home"></i>
      <span>Dashboard</span>
    </a>

    <a href="<?= base_url('members/index.php') ?>" class="menu-item <?= ($current_page === 'members') ? 'active' : '' ?>">
      <i class="fas fa-user-group"></i>
      <span>Anggota</span>
    </a>

    <a href="<?= base_url('arisan/index.php') ?>" class="menu-item <?= ($current_page === 'arisan') ? 'active' : '' ?>">
      <i class="fas fa-ribbon"></i>
      <span>Arisan</span>
    </a>

    <a href="<?= base_url('payments/index.php') ?>" class="menu-item <?= ($current_page === 'payments') ? 'active' : '' ?>">
      <i class="fas fa-wallet"></i>
      <span>Pembayaran</span>
    </a>

    <a href="<?= base_url('turns/index.php') ?>" class="menu-item <?= ($current_page === 'turns') ? 'active' : '' ?>">
      <i class="fas fa-dice"></i>
      <span>Giliran Arisan</span>
    </a>

    <div class="menu-label">Analisis & Data</div>

    <a href="<?= base_url('history/index.php') ?>" class="menu-item <?= ($current_page === 'history') ? 'active' : '' ?>">
      <i class="fas fa-clock-rotate-left"></i>
      <span>Riwayat</span>
    </a>

    <a href="<?= base_url('reports/index.php') ?>" class="menu-item <?= ($current_page === 'reports') ? 'active' : '' ?>">
      <i class="fas fa-chart-pie"></i>
      <span>Laporan</span>
    </a>

    <div class="menu-label">Sistem</div>

    <a href="<?= base_url('settings/index.php') ?>" class="menu-item <?= ($current_page === 'settings') ? 'active' : '' ?>">
      <i class="fas fa-gear"></i>
      <span>Pengaturan</span>
    </a>

    <a href="<?= base_url('auth/logout.php') ?>" class="menu-item" style="color: var(--danger);" onclick="return confirm('Apakah kamu yakin ingin logout?')">
      <i class="fas fa-arrow-right-from-bracket" style="color: var(--danger);"></i>
      <span>Logout</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-snippet">
      <div class="user-avatar">
        <?php if (!empty($current_user['avatar'])): ?>
          <img src="<?= base_url('uploads/avatars/' . $current_user['avatar']) ?>" alt="Avatar">
        <?php else: ?>
          <?= get_initials($current_user['name'] ?? 'User') ?>
        <?php endif; ?>
      </div>
      <div class="user-info-text">
        <div class="name"><?= htmlspecialchars($current_user['name'] ?? 'Uza') ?></div>
        <div class="role"><?= ucfirst(htmlspecialchars($current_user['role'] ?? 'Admin')) ?> ⚡</div>
      </div>
    </div>
  </div>
</aside>
