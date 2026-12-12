<?php
/**
 * Arisan Detail View
 */
$page_title = 'Detail Circle Arisan';
$current_page = 'arisan';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT a.*, 
    (SELECT COUNT(*) FROM arisan_members am WHERE am.arisan_id = a.id) as enrolled_count,
    (SELECT COUNT(*) FROM turns t WHERE t.arisan_id = a.id) as turns_drawn_count,
    (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.arisan_id = a.id AND p.status = 'Lunas') as total_collected
    FROM arisan a WHERE a.id = :id");
$stmt->execute([':id' => $id]);
$arisan = $stmt->fetch();

if (!$arisan) {
    set_flash('danger', 'Program arisan tidak ditemukan!');
    header('Location: ' . base_url('arisan/index.php'));
    exit;
}

// 1. Enrolled Members with their turn status
$stmt = $db->prepare("SELECT m.*, 
    t.id as turn_id, t.turn_number, t.win_date, t.prize_amount,
    (SELECT COUNT(*) FROM payments p WHERE p.arisan_id = :aid1 AND p.member_id = m.id AND p.status = 'Lunas') as total_lunas_count
    FROM arisan_members am
    JOIN members m ON am.member_id = m.id
    LEFT JOIN turns t ON t.arisan_id = :aid2 AND t.member_id = m.id
    WHERE am.arisan_id = :aid3
    ORDER BY t.turn_number ASC, m.full_name ASC");
$stmt->execute([':aid1' => $id, ':aid2' => $id, ':aid3' => $id]);
$members = $stmt->fetchAll();

// 2. Turns History
$stmt = $db->prepare("SELECT t.*, m.full_name, m.phone, m.member_code 
    FROM turns t 
    JOIN members m ON t.member_id = m.id 
    WHERE t.arisan_id = :aid 
    ORDER BY t.turn_number ASC");
$stmt->execute([':aid' => $id]);
$turns = $stmt->fetchAll();

// Calculations
$total_enrolled = count($members);
$pool_per_turn = $arisan['fee_amount'] * $total_enrolled;
$turns_done = count($turns);
$progress_pct = ($total_enrolled > 0) ? round(($turns_done / $total_enrolled) * 100) : 0;
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
  <a href="<?= base_url('arisan/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
    <i class="fas fa-arrow-left"></i> Kembali ke Daftar Arisan
  </a>

  <div style="display: flex; gap: 10px;">
    <?php if ($arisan['status'] === 'Aktif' && $turns_done < $total_enrolled): ?>
      <a href="<?= base_url('turns/index.php?arisan_id=' . $arisan['id']) ?>" class="btn-genz btn-primary-genz btn-sm-genz">
        <i class="fas fa-dice"></i> Undi Giliran Sekarang
      </a>
    <?php endif; ?>
    <a href="<?= base_url('payments/create.php?arisan_id=' . $arisan['id']) ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-plus"></i> Catat Pembayaran
    </a>
    <a href="<?= base_url('arisan/edit.php?id=' . $arisan['id']) ?>" class="btn-genz btn-soft-genz btn-sm-genz">
      <i class="fas fa-pen-to-square"></i> Edit Arisan
    </a>
  </div>
</div>

<!-- Arisan Spotlight Card -->
<div class="card-genz" style="margin-bottom: 24px; background: var(--baby-blue-card-grad); border-color: var(--baby-blue-border);">
  <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
    <div>
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
        <h2 style="font-size: 22px; font-weight: 800; color: var(--dark-navy);"><?= htmlspecialchars($arisan['name']) ?></h2>
        <?php if ($arisan['status'] === 'Aktif'): ?>
          <span class="badge-genz badge-success"><i class="fas fa-play"></i> Aktif</span>
        <?php else: ?>
          <span class="badge-genz badge-gray"><i class="fas fa-check-double"></i> Selesai</span>
        <?php endif; ?>
        <span class="badge-genz badge-baby-blue"><?= $arisan['period'] ?></span>
      </div>
      <p style="color: var(--navy-muted); font-size: 13.5px; max-width: 650px; margin-bottom: 12px;">
        <?= htmlspecialchars($arisan['description'] ?: 'Tidak ada keterangan khusus.') ?>
      </p>
      <div style="display: flex; gap: 16px; font-size: 12.5px; color: var(--slate-text); flex-wrap: wrap;">
        <div><i class="far fa-calendar-alt" style="color: var(--baby-blue-deep);"></i> Mulai: <?= format_date($arisan['start_date']) ?></div>
        <?php if (!empty($arisan['end_date'])): ?>
          <div><i class="far fa-calendar-check" style="color: var(--baby-blue-deep);"></i> Selesai: <?= format_date($arisan['end_date']) ?></div>
        <?php endif; ?>
        <div><i class="fas fa-users" style="color: var(--baby-blue-deep);"></i> <?= $total_enrolled ?> Anggota Terdaftar</div>
      </div>
    </div>

    <!-- Pool Amount Showcase -->
    <div style="background: white; padding: 18px 24px; border-radius: var(--radius-lg); border: 1px solid var(--baby-blue-border); text-align: right; box-shadow: var(--shadow-card);">
      <div style="font-size: 11.5px; font-weight: 700; color: var(--slate-text); text-transform: uppercase;">Pot / Hadiah per Putaran</div>
      <div style="font-size: 24px; font-weight: 800; color: var(--baby-blue-deep); margin: 2px 0;"><?= format_rupiah($pool_per_turn) ?></div>
      <div style="font-size: 11.5px; color: var(--slate-text);">Iuran: <?= format_rupiah($arisan['fee_amount']) ?> / anggota</div>
    </div>
  </div>

  <!-- Progress bar -->
  <div style="margin-top: 22px;">
    <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; color: var(--dark-navy); margin-bottom: 6px;">
      <span>Progres Putaran Arisan: <?= $turns_done ?> dari <?= $total_enrolled ?> Anggota Sudah Menang</span>
      <span><?= $progress_pct ?>% Selesai</span>
    </div>
    <div style="width: 100%; height: 9px; background: rgba(255,255,255,0.7); border-radius: var(--radius-full); overflow: hidden; border: 1px solid var(--baby-blue-border);">
      <div style="width: <?= $progress_pct ?>%; height: 100%; background: var(--baby-blue-gradient); border-radius: var(--radius-full); transition: width 0.5s ease;"></div>
    </div>
  </div>
</div>

<!-- Two Columns: Enrolled Members & Winner History -->
<div style="display: grid; grid-template-columns: 3fr 2fr; gap: 24px;">
  
  <!-- Left: Daftar Anggota Terdaftar & Status Giliran -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-users" style="color: var(--baby-blue-deep);"></i> Anggota & Status Giliran</div>
        <div class="card-genz-subtitle">Status undian tiap anggota pada arisan ini</div>
      </div>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz">
        <thead>
          <tr>
            <th>Anggota</th>
            <th>Kontak</th>
            <th>Status Undian</th>
            <th>Iuran Masuk</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($members)): ?>
            <tr><td colspan="4" style="text-align: center; color: var(--slate-light); padding: 24px;">Belum ada anggota terdaftar di arisan ini</td></tr>
          <?php else: ?>
            <?php foreach ($members as $m): ?>
              <tr>
                <td>
                  <div class="cell-member">
                    <div class="cell-avatar"><?= get_initials($m['full_name']) ?></div>
                    <div class="cell-member-info">
                      <a href="<?= base_url('members/detail.php?id=' . $m['id']) ?>" class="name">
                        <?= htmlspecialchars($m['full_name']) ?>
                      </a>
                      <div class="code"><?= htmlspecialchars($m['member_code']) ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-size: 12.5px;"><?= htmlspecialchars($m['phone']) ?></div>
                </td>
                <td>
                  <?php if (!empty($m['turn_number'])): ?>
                    <span class="badge-genz badge-warning">
                      <i class="fas fa-crown"></i> Putaran ke-<?= $m['turn_number'] ?>
                    </span>
                    <div style="font-size: 10.5px; color: var(--slate-light); margin-top: 2px;">
                      <?= format_date_short($m['win_date']) ?>
                    </div>
                  <?php else: ?>
                    <span class="badge-genz badge-baby-blue">
                      <i class="fas fa-hourglass-start"></i> Belum Dapat
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge-genz badge-gray"><?= $m['total_lunas_count'] ?>x Lunas</span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Right: Riwayat Pemenang Undian -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-trophy" style="color: #f59e0b;"></i> Urutan Pemenang</div>
        <div class="card-genz-subtitle">Riwayat giliran yang sudah diundi</div>
      </div>
      <span class="badge-genz badge-warning"><?= count($turns) ?> Putaran</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 12px;">
      <?php if (empty($turns)): ?>
        <div class="empty-state" style="padding: 24px 12px;">
          <div class="empty-icon"><i class="fas fa-dice"></i></div>
          <div class="empty-title">Belum Ada Giliran</div>
          <p class="empty-desc">Klik tombol di atas untuk mengundi giliran pertama!</p>
        </div>
      <?php else: ?>
        <?php foreach ($turns as $t): ?>
          <div style="padding: 14px; background: var(--baby-blue-soft); border: 1px solid var(--baby-blue-border); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 12px;">
              <div style="width: 38px; height: 38px; border-radius: 50%; background: var(--baby-blue-gradient); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px;">
                #<?= $t['turn_number'] ?>
              </div>
              <div>
                <div style="font-weight: 700; color: var(--dark-navy); font-size: 13.5px;"><?= htmlspecialchars($t['full_name']) ?></div>
                <div style="font-size: 11.5px; color: var(--slate-text);"><?= format_date($t['win_date']) ?></div>
              </div>
            </div>
            <div style="text-align: right;">
              <div style="font-weight: 800; color: var(--baby-blue-deep); font-size: 14px;"><?= format_rupiah($t['prize_amount']) ?></div>
              <span class="badge-genz badge-success" style="font-size: 10px;">Lunas / Cair</span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
@media (max-width: 900px) {
  div[style*="grid-template-columns: 3fr 2fr"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
