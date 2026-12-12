<?php
/**
 * Riwayat Arisan Lengkap
 * Tab: Pembayaran, Pemenang / Giliran, Arisan Selesai
 */
$page_title = 'Riwayat Arisan';
$current_page = 'history';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

$tab = $_GET['tab'] ?? 'payments';
if (!in_array($tab, ['payments', 'winners', 'completed'])) {
    $tab = 'payments';
}

// Filter parameters
$search = trim($_GET['search'] ?? '');
$arisan_filter = (int)($_GET['arisan_id'] ?? 0);
$member_filter = (int)($_GET['member_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');

// Fetch dropdown data
$all_arisans = $db->query("SELECT id, name FROM arisan ORDER BY name ASC")->fetchAll();
$all_members = $db->query("SELECT id, full_name, member_code FROM members ORDER BY full_name ASC")->fetchAll();

// Top Summary Metrics
$stmt = $db->query("SELECT 
    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Lunas') as total_collected,
    (SELECT COUNT(*) FROM payments WHERE status = 'Lunas') as total_paid_tx,
    (SELECT COUNT(*) FROM turns) as total_turns_drawn,
    (SELECT COUNT(*) FROM arisan WHERE status = 'Selesai') as total_completed_arisan");
$summary = $stmt->fetch();

// TAB 1: PAYMENTS HISTORY
$payments = [];
if ($tab === 'payments') {
    $sql = "SELECT p.*, m.full_name, m.member_code, a.name as arisan_name 
            FROM payments p 
            JOIN members m ON p.member_id = m.id 
            JOIN arisan a ON p.arisan_id = a.id 
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (p.invoice_no LIKE :s OR m.full_name LIKE :s OR p.notes LIKE :s)";
        $params[':s'] = "%$search%";
    }
    if ($arisan_filter > 0) {
        $sql .= " AND p.arisan_id = :aid";
        $params[':aid'] = $arisan_filter;
    }
    if ($member_filter > 0) {
        $sql .= " AND p.member_id = :mid";
        $params[':mid'] = $member_filter;
    }
    if ($status_filter !== '' && in_array($status_filter, ['Lunas', 'Belum Lunas'])) {
        $sql .= " AND p.status = :st";
        $params[':st'] = $status_filter;
    }

    $sql .= " ORDER BY p.payment_date DESC, p.id DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
}

// TAB 2: WINNERS HISTORY
$winners = [];
if ($tab === 'winners') {
    $sql = "SELECT t.*, m.full_name, m.member_code, m.phone, a.name as arisan_name, a.period 
            FROM turns t 
            JOIN members m ON t.member_id = m.id 
            JOIN arisan a ON t.arisan_id = a.id 
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (m.full_name LIKE :s OR a.name LIKE :s OR t.notes LIKE :s)";
        $params[':s'] = "%$search%";
    }
    if ($arisan_filter > 0) {
        $sql .= " AND t.arisan_id = :aid";
        $params[':aid'] = $arisan_filter;
    }
    if ($member_filter > 0) {
        $sql .= " AND t.member_id = :mid";
        $params[':mid'] = $member_filter;
    }

    $sql .= " ORDER BY t.win_date DESC, t.id DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $winners = $stmt->fetchAll();
}

// TAB 3: COMPLETED ARISAN
$completed_arisans = [];
if ($tab === 'completed') {
    $sql = "SELECT a.*, 
            (SELECT COUNT(*) FROM arisan_members am WHERE am.arisan_id = a.id) as enrolled_count,
            (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.arisan_id = a.id AND p.status = 'Lunas') as total_collected
            FROM arisan a 
            WHERE a.status = 'Selesai'";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (a.name LIKE :s OR a.description LIKE :s)";
        $params[':s'] = "%$search%";
    }

    $sql .= " ORDER BY a.end_date DESC, a.id DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $completed_arisans = $stmt->fetchAll();
}
?>

<!-- 4 Key Lifetime Summary Stats -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 24px;">
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Uang Terkumpul</div>
      <div class="stat-value" style="font-size: 20px; color: var(--success);"><?= format_rupiah($summary['total_collected']) ?></div>
      <div class="stat-desc"><?= $summary['total_paid_tx'] ?> transaksi lunas</div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);"><i class="fas fa-wallet"></i></div>
  </div>

  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Putaran Terundi</div>
      <div class="stat-value"><?= $summary['total_turns_drawn'] ?> Putaran</div>
      <div class="stat-desc">Hadiah telah cair</div>
    </div>
    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;"><i class="fas fa-crown"></i></div>
  </div>

  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Arisan Selesai</div>
      <div class="stat-value"><?= $summary['total_completed_arisan'] ?> Circle</div>
      <div class="stat-desc">Program rampung sukses</div>
    </div>
    <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
  </div>
</div>

<!-- Tabs Navigation -->
<div style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 2px solid var(--border-soft); padding-bottom: 4px; overflow-x: auto;">
  <a href="<?= base_url('history/index.php?tab=payments') ?>" class="btn-genz <?= $tab === 'payments' ? 'btn-primary-genz' : 'btn-outline-genz' ?>" style="border-radius: var(--radius-full); padding: 8px 18px;">
    <i class="fas fa-file-invoice-dollar"></i> Riwayat Pembayaran
  </a>
  <a href="<?= base_url('history/index.php?tab=winners') ?>" class="btn-genz <?= $tab === 'winners' ? 'btn-primary-genz' : 'btn-outline-genz' ?>" style="border-radius: var(--radius-full); padding: 8px 18px;">
    <i class="fas fa-trophy"></i> Riwayat Pemenang / Giliran
  </a>
  <a href="<?= base_url('history/index.php?tab=completed') ?>" class="btn-genz <?= $tab === 'completed' ? 'btn-primary-genz' : 'btn-outline-genz' ?>" style="border-radius: var(--radius-full); padding: 8px 18px;">
    <i class="fas fa-box-archive"></i> Arisan yang Selesai
  </a>
</div>

<!-- Filter Toolbar -->
<div class="toolbar-genz">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" class="live-table-search" data-table="historyTable" placeholder="Cari data riwayat..." value="<?= htmlspecialchars($search) ?>">
  </div>

  <form method="GET" action="" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
    
    <?php if ($tab !== 'completed'): ?>
      <select name="arisan_id" class="form-control-genz" style="padding: 7px 12px; font-size: 12.5px; width: auto;" onchange="this.form.submit()">
        <option value="">Semua Arisan</option>
        <?php foreach ($all_arisans as $al): ?>
          <option value="<?= $al['id'] ?>" <?= $arisan_filter == $al['id'] ? 'selected' : '' ?>><?= htmlspecialchars($al['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="member_id" class="form-control-genz" style="padding: 7px 12px; font-size: 12.5px; width: auto;" onchange="this.form.submit()">
        <option value="">Semua Anggota</option>
        <?php foreach ($all_members as $ml): ?>
          <option value="<?= $ml['id'] ?>" <?= $member_filter == $ml['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ml['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>

    <?php if ($tab === 'payments'): ?>
      <select name="status" class="form-control-genz" style="padding: 7px 12px; font-size: 12.5px; width: auto;" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="Lunas" <?= $status_filter === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
        <option value="Belum Lunas" <?= $status_filter === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
      </select>
    <?php endif; ?>

    <a href="<?= base_url('export/excel.php?type=' . $tab) ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Export Excel">
      <i class="fas fa-file-excel" style="color: #10b981;"></i> Export
    </a>
  </form>
</div>

<!-- Main Table Content According to Tab -->
<div class="card-genz">
  
  <?php if ($tab === 'payments'): ?>
    <!-- TAB 1: PAYMENTS TABLE -->
    <div class="card-genz-header">
      <div class="card-genz-title"><i class="fas fa-receipt" style="color: var(--baby-blue-deep);"></i> Log Riwayat Seluruh Pembayaran</div>
      <span class="badge-genz badge-baby-blue"><?= count($payments) ?> Transaksi</span>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz" id="historyTable">
        <thead>
          <tr>
            <th>Invoice</th>
            <th>Anggota</th>
            <th>Arisan</th>
            <th>Putaran</th>
            <th>Nominal</th>
            <th>Tanggal Bayar</th>
            <th>Status</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($payments)): ?>
            <tr><td colspan="8" style="text-align: center; color: var(--slate-light); padding: 24px;">Tidak ada riwayat pembayaran yang cocok</td></tr>
          <?php else: ?>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><code style="font-size: 11px; color: var(--baby-blue-deep); font-weight: 700;"><?= htmlspecialchars($p['invoice_no']) ?></code></td>
                <td>
                  <div class="cell-member">
                    <div class="cell-avatar"><?= get_initials($p['full_name']) ?></div>
                    <div class="cell-member-info">
                      <div class="name"><?= htmlspecialchars($p['full_name']) ?></div>
                      <div class="code"><?= htmlspecialchars($p['member_code']) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= htmlspecialchars($p['arisan_name']) ?></td>
                <td>Putaran ke-<?= $p['period_number'] ?></td>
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

  <?php elseif ($tab === 'winners'): ?>
    <!-- TAB 2: WINNERS TABLE -->
    <div class="card-genz-header">
      <div class="card-genz-title"><i class="fas fa-trophy" style="color: #f59e0b;"></i> Log Pemenang Putaran Arisan</div>
      <span class="badge-genz badge-warning"><?= count($winners) ?> Pemenang</span>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz" id="historyTable">
        <thead>
          <tr>
            <th>Putaran</th>
            <th>Pemenang</th>
            <th>Program Arisan</th>
            <th>Nominal Cair</th>
            <th>Tanggal Menang</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($winners)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--slate-light); padding: 24px;">Belum ada data pemenang undian</td></tr>
          <?php else: ?>
            <?php foreach ($winners as $w): ?>
              <tr>
                <td>
                  <span class="badge-genz badge-warning" style="font-size: 12px; font-weight: 800;">
                    Putaran #<?= $w['turn_number'] ?>
                  </span>
                </td>
                <td>
                  <div class="cell-member">
                    <div class="cell-avatar"><?= get_initials($w['full_name']) ?></div>
                    <div class="cell-member-info">
                      <div class="name"><?= htmlspecialchars($w['full_name']) ?></div>
                      <div class="code"><?= htmlspecialchars($w['member_code']) ?> &bull; <?= htmlspecialchars($w['phone']) ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-weight: 700; color: var(--dark-navy);"><?= htmlspecialchars($w['arisan_name']) ?></div>
                  <div style="font-size: 11px; color: var(--slate-text);"><?= $w['period'] ?></div>
                </td>
                <td style="font-weight: 800; font-size: 14.5px; color: var(--baby-blue-deep);">
                  <?= format_rupiah($w['prize_amount']) ?>
                </td>
                <td><?= format_date($w['win_date']) ?></td>
                <td><small style="color: var(--slate-text);"><?= htmlspecialchars($w['notes'] ?: '-') ?></small></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  <?php elseif ($tab === 'completed'): ?>
    <!-- TAB 3: COMPLETED ARISAN TABLE -->
    <div class="card-genz-header">
      <div class="card-genz-title"><i class="fas fa-box-archive" style="color: var(--slate-text);"></i> Arsip Program Arisan yang Telah Selesai</div>
      <span class="badge-genz badge-gray"><?= count($completed_arisans) ?> Program</span>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz" id="historyTable">
        <thead>
          <tr>
            <th>Nama Arisan</th>
            <th>Iuran / Periode</th>
            <th>Total Anggota</th>
            <th>Total Uang Terkumpul</th>
            <th>Periode Pelaksanaan</th>
            <th>Status</th>
            <th style="text-align: right;">Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($completed_arisans)): ?>
            <tr><td colspan="7" style="text-align: center; color: var(--slate-light); padding: 24px;">Belum ada arisan yang berstatus selesai</td></tr>
          <?php else: ?>
            <?php foreach ($completed_arisans as $ca): ?>
              <tr>
                <td>
                  <div style="font-weight: 800; color: var(--dark-navy);"><?= htmlspecialchars($ca['name']) ?></div>
                  <small style="color: var(--slate-text);"><?= htmlspecialchars($ca['description'] ?: '-') ?></small>
                </td>
                <td>
                  <div style="font-weight: 700;"><?= format_rupiah($ca['fee_amount']) ?></div>
                  <span class="badge-genz badge-baby-blue" style="font-size: 10px;"><?= $ca['period'] ?></span>
                </td>
                <td><?= $ca['enrolled_count'] ?> Anggota</td>
                <td style="font-weight: 800; color: var(--success);"><?= format_rupiah($ca['total_collected']) ?></td>
                <td>
                  <div style="font-size: 12px;"><?= format_date_short($ca['start_date']) ?> s/d <?= format_date_short($ca['end_date']) ?></div>
                </td>
                <td>
                  <span class="badge-genz badge-gray"><i class="fas fa-check-double"></i> Selesai Penuh</span>
                </td>
                <td style="text-align: right;">
                  <a href="<?= base_url('arisan/detail.php?id=' . $ca['id']) ?>" class="btn-action" title="Lihat Rekap">
                    <i class="fas fa-eye"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
