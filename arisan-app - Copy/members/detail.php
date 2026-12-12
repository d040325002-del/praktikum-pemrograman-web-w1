<?php
/**
 * Member Profile Details
 */
$page_title = 'Profil Detail Anggota';
$current_page = 'members';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM members WHERE id = :id");
$stmt->execute([':id' => $id]);
$member = $stmt->fetch();

if (!$member) {
    set_flash('danger', 'Data anggota tidak ditemukan!');
    header('Location: ' . base_url('members/index.php'));
    exit;
}

// 1. Arisans joined by this member
$stmt = $db->prepare("SELECT a.*, am.joined_at, 
    (SELECT COUNT(*) FROM turns t WHERE t.arisan_id = a.id AND t.member_id = :mid) as has_won
    FROM arisan_members am
    JOIN arisan a ON am.arisan_id = a.id
    WHERE am.member_id = :mid
    ORDER BY a.id DESC");
$stmt->execute([':mid' => $id]);
$arisans = $stmt->fetchAll();

// 2. Payments by this member
$stmt = $db->prepare("SELECT p.*, a.name as arisan_name 
    FROM payments p 
    JOIN arisan a ON p.arisan_id = a.id 
    WHERE p.member_id = :mid 
    ORDER BY p.payment_date DESC");
$stmt->execute([':mid' => $id]);
$payments = $stmt->fetchAll();

// 3. Wins by this member
$stmt = $db->prepare("SELECT t.*, a.name as arisan_name 
    FROM turns t 
    JOIN arisan a ON t.arisan_id = a.id 
    WHERE t.member_id = :mid 
    ORDER BY t.win_date DESC");
$stmt->execute([':mid' => $id]);
$wins = $stmt->fetchAll();

// Sums
$total_paid = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'Lunas') {
        $total_paid += (float)$p['amount'];
    }
}

$total_won = 0;
foreach ($wins as $w) {
    $total_won += (float)$w['prize_amount'];
}
?>

<div style="margin-bottom: 20px;">
  <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
    <i class="fas fa-arrow-left"></i> Kembali ke Daftar Anggota
  </a>
</div>

<!-- Profile Header Card -->
<div class="card-genz" style="margin-bottom: 24px; background: var(--baby-blue-card-grad); border-color: var(--baby-blue-border);">
  <div style="display: flex; gap: 24px; align-items: center; flex-wrap: wrap;">
    <div style="width: 88px; height: 88px; border-radius: 50%; background: var(--baby-blue-gradient); color: white; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 800; border: 4px solid white; box-shadow: 0 10px 25px -4px rgba(56, 189, 248, 0.45); flex-shrink: 0;">
      <?php if (!empty($member['photo'])): ?>
        <img src="<?= base_url('uploads/avatars/' . $member['photo']) ?>" alt="Foto" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
      <?php else: ?>
        <?= get_initials($member['full_name']) ?>
      <?php endif; ?>
    </div>

    <div style="flex: 1; min-width: 220px;">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
        <h2 style="font-size: 22px; font-weight: 800; color: var(--dark-navy);"><?= htmlspecialchars($member['full_name']) ?></h2>
        <?php if ($member['status'] === 'Aktif'): ?>
          <span class="badge-genz badge-success"><i class="fas fa-circle-check"></i> Aktif</span>
        <?php else: ?>
          <span class="badge-genz badge-danger"><i class="fas fa-circle-xmark"></i> Nonaktif</span>
        <?php endif; ?>
      </div>
      
      <div style="display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; color: var(--navy-muted); margin-bottom: 12px;">
        <div><i class="fas fa-hashtag" style="color: var(--baby-blue-deep);"></i> <?= htmlspecialchars($member['member_code']) ?></div>
        <div><i class="fas fa-at" style="color: var(--baby-blue-deep);"></i> @<?= htmlspecialchars($member['username'] ?: 'user') ?></div>
        <div><i class="fab fa-whatsapp" style="color: #22c55e;"></i> <?= htmlspecialchars($member['phone']) ?></div>
        <div><i class="far fa-envelope" style="color: var(--baby-blue-deep);"></i> <?= htmlspecialchars($member['email'] ?: '-') ?></div>
      </div>

      <div style="font-size: 12.5px; color: var(--slate-text);">
        <i class="fas fa-location-dot" style="color: var(--baby-blue-deep);"></i> <?= htmlspecialchars($member['address'] ?: 'Alamat belum diatur') ?> &bull; 
        <i class="far fa-calendar-check"></i> Gabung sejak <?= format_date($member['join_date']) ?>
      </div>
    </div>

    <div>
      <a href="<?= base_url('members/edit.php?id=' . $member['id']) ?>" class="btn-genz btn-primary-genz">
        <i class="fas fa-pen-to-square"></i> Edit Profil
      </a>
    </div>
  </div>
</div>

<!-- 3 Quick Stats of this member -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 28px;">
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Arisan Diikuti</div>
      <div class="stat-value"><?= count($arisans) ?> Circle</div>
    </div>
    <div class="stat-icon"><i class="fas fa-ribbon"></i></div>
  </div>

  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Iuran Lunas</div>
      <div class="stat-value" style="font-size: 20px; color: var(--success);"><?= format_rupiah($total_paid) ?></div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);"><i class="fas fa-wallet"></i></div>
  </div>

  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Hadiah Diterima</div>
      <div class="stat-value" style="font-size: 20px; color: #f59e0b;"><?= format_rupiah($total_won) ?></div>
    </div>
    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;"><i class="fas fa-crown"></i></div>
  </div>
</div>

<!-- Two Column Layout: Arisan Enrolled & Wins/Payments -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
  
  <!-- Left: Circle Arisan Diikuti -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div class="card-genz-title"><i class="fas fa-users-viewfinder" style="color: var(--baby-blue-deep);"></i> Arisan yang Diikuti</div>
      <span class="badge-genz badge-baby-blue"><?= count($arisans) ?> Grup</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px;">
      <?php if (empty($arisans)): ?>
        <p style="color: var(--slate-light); text-align: center; padding: 20px;">Belum bergabung dengan arisan manapun.</p>
      <?php else: ?>
        <?php foreach ($arisans as $a): ?>
          <div style="padding: 14px; background: var(--bg-page); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center;">
            <div>
              <strong style="color: var(--dark-navy);"><?= htmlspecialchars($a['name']) ?></strong>
              <div style="font-size: 11.5px; color: var(--slate-text); margin-top: 2px;">
                Iuran: <?= format_rupiah($a['fee_amount']) ?> / <?= $a['period'] ?>
              </div>
            </div>
            <div>
              <?php if ($a['has_won'] > 0): ?>
                <span class="badge-genz badge-warning"><i class="fas fa-crown"></i> Sudah Menang</span>
              <?php else: ?>
                <span class="badge-genz badge-baby-blue"><i class="fas fa-hourglass-half"></i> Menunggu Giliran</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: Hadiah / Kemenangan Giliran -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div class="card-genz-title"><i class="fas fa-award" style="color: #f59e0b;"></i> Riwayat Kemenangan Undian</div>
      <span class="badge-genz badge-warning"><?= count($wins) ?>x Menang</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px;">
      <?php if (empty($wins)): ?>
        <p style="color: var(--slate-light); text-align: center; padding: 20px;">Belum pernah memenangkan giliran arisan.</p>
      <?php else: ?>
        <?php foreach ($wins as $w): ?>
          <div style="padding: 14px; background: var(--baby-blue-soft); border: 1px solid var(--baby-blue-border); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center;">
            <div>
              <div style="font-weight: 700; color: var(--dark-navy);"><?= htmlspecialchars($w['arisan_name']) ?></div>
              <div style="font-size: 11.5px; color: var(--slate-text); margin-top: 2px;">
                Putaran ke-<?= $w['turn_number'] ?> &bull; <?= format_date($w['win_date']) ?>
              </div>
            </div>
            <div style="font-size: 16px; font-weight: 800; color: var(--baby-blue-deep);">
              <?= format_rupiah($w['prize_amount']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Full Row: Riwayat Pembayaran Anggota -->
<div class="card-genz">
  <div class="card-genz-header">
    <div class="card-genz-title"><i class="fas fa-receipt" style="color: var(--baby-blue-deep);"></i> Riwayat Pembayaran Iuran</div>
    <a href="<?= base_url('payments/create.php?member_id=' . $member['id']) ?>" class="btn-genz btn-primary-genz btn-sm-genz">
      <i class="fas fa-plus"></i> Catat Pembayaran Baru
    </a>
  </div>

  <div class="table-responsive-genz">
    <table class="table-genz">
      <thead>
        <tr>
          <th>Invoice</th>
          <th>Arisan</th>
          <th>Nominal</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="6" style="text-align: center; color: var(--slate-light); padding: 24px;">Belum ada riwayat pembayaran untuk anggota ini</td></tr>
        <?php else: ?>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><code style="font-size: 11.5px; color: var(--baby-blue-deep); font-weight: 700;"><?= htmlspecialchars($p['invoice_no']) ?></code></td>
              <td><?= htmlspecialchars($p['arisan_name']) ?></td>
              <td style="font-weight: 700;"><?= format_rupiah($p['amount']) ?></td>
              <td><?= format_date_short($p['payment_date']) ?></td>
              <td>
                <?php if ($p['status'] === 'Lunas'): ?>
                  <span class="badge-genz badge-success"><i class="fas fa-check"></i> Lunas</span>
                <?php else: ?>
                  <span class="badge-genz badge-warning"><i class="fas fa-clock"></i> Belum Lunas</span>
                <?php endif; ?>
              </td>
              <td><small style="color: var(--slate-text);"><?= htmlspecialchars($p['notes'] ?: '-') ?></small></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
@media (max-width: 900px) {
  div[style*="grid-template-columns: 1fr 1fr"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
