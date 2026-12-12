<?php
/**
 * Laporan Arisan Lengkap
 * Print, Export Excel, and Export Word
 */
$page_title = 'Laporan Arisan';
$current_page = 'reports';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Filter parameters
$arisan_id = (int)($_GET['arisan_id'] ?? 0);
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

// Fetch all arisans for filter dropdown
$all_arisans = $db->query("SELECT id, name FROM arisan ORDER BY name ASC")->fetchAll();

// Base query for payments
$pay_sql = "SELECT p.*, m.full_name, m.member_code, a.name as arisan_name 
            FROM payments p 
            JOIN members m ON p.member_id = m.id 
            JOIN arisan a ON p.arisan_id = a.id 
            WHERE 1=1";
$pay_params = [];

if ($arisan_id > 0) {
    $pay_sql .= " AND p.arisan_id = :aid";
    $pay_params[':aid'] = $arisan_id;
}
if ($start_date !== '') {
    $pay_sql .= " AND p.payment_date >= :sdate";
    $pay_params[':sdate'] = $start_date;
}
if ($end_date !== '') {
    $pay_sql .= " AND p.payment_date <= :edate";
    $pay_params[':edate'] = $end_date;
}

$pay_sql .= " ORDER BY p.payment_date DESC";
$stmt = $db->prepare($pay_sql);
$stmt->execute($pay_params);
$payments = $stmt->fetchAll();

// Metrics calculations
$total_tx = count($payments);
$total_collected = 0;
$count_lunas = 0;
$amount_lunas = 0;
$count_belum = 0;
$amount_belum = 0;

foreach ($payments as $p) {
    if ($p['status'] === 'Lunas') {
        $count_lunas++;
        $amount_lunas += (float)$p['amount'];
        $total_collected += (float)$p['amount'];
    } else {
        $count_belum++;
        $amount_belum += (float)$p['amount'];
    }
}

// Members turn lottery status
if ($arisan_id > 0) {
    $mem_sql = "SELECT m.*, t.turn_number, t.win_date, t.prize_amount, a.name as arisan_name
                FROM arisan_members am
                JOIN members m ON am.member_id = m.id
                JOIN arisan a ON am.arisan_id = a.id
                LEFT JOIN turns t ON t.arisan_id = am.arisan_id AND t.member_id = m.id
                WHERE am.arisan_id = :aid
                ORDER BY (t.turn_number IS NULL) ASC, t.turn_number ASC, m.full_name ASC";
    $stmt_mem = $db->prepare($mem_sql);
    $stmt_mem->execute([':aid' => $arisan_id]);
    $report_members = $stmt_mem->fetchAll();
} else {
    // All members across system
    $mem_sql = "SELECT m.*, 
                (SELECT COUNT(*) FROM turns t WHERE t.member_id = m.id) as turns_count,
                (SELECT COUNT(*) FROM arisan_members am WHERE am.member_id = m.id) as arisan_count
                FROM members m 
                ORDER BY m.full_name ASC";
    $report_members = $db->query($mem_sql)->fetchAll();
}

$total_members_count = count($report_members);
$won_members = [];
$pending_members = [];

foreach ($report_members as $rm) {
    if ($arisan_id > 0) {
        if (!empty($rm['turn_number'])) {
            $won_members[] = $rm;
        } else {
            $pending_members[] = $rm;
        }
    } else {
        if ($rm['turns_count'] > 0) {
            $won_members[] = $rm;
        } else {
            $pending_members[] = $rm;
        }
    }
}
?>

<!-- Filter and Action Bar -->
<div class="card-genz" style="margin-bottom: 24px; padding: 20px 24px;">
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
    <div>
      <div class="card-genz-title"><i class="fas fa-chart-pie" style="color: var(--baby-blue-deep);"></i> Laporan & Rekapitulasi Arisan</div>
      <div class="card-genz-subtitle">Filter berdasarkan arisan dan rentang tanggal transaksi</div>
    </div>

    <!-- Action Export Buttons -->
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
      <button type="button" onclick="window.print()" class="btn-genz btn-outline-genz btn-sm-genz">
        <i class="fas fa-print"></i> Cetak / Print
      </button>

      <?php 
        $export_query = http_build_query([
            'type'       => 'report',
            'arisan_id'  => $arisan_id,
            'start_date' => $start_date,
            'end_date'   => $end_date
        ]);
      ?>
      <a href="<?= base_url('export/excel.php?' . $export_query) ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Export Excel">
        <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
      </a>

      <a href="<?= base_url('export/word.php?' . $export_query) ?>" class="btn-genz btn-primary-genz btn-sm-genz" title="Export Word">
        <i class="fas fa-file-word"></i> Export Word
      </a>
    </div>
  </div>

  <!-- Filter Form -->
  <form method="GET" action="" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--border-soft);">
    <div style="min-width: 200px;">
      <label class="form-label-genz" style="font-size: 11.5px; margin-bottom: 4px;">Pilih Circle Arisan</label>
      <select name="arisan_id" class="form-control-genz" style="padding: 8px 12px; font-size: 13px;">
        <option value="0">Semua Program Arisan</option>
        <?php foreach ($all_arisans as $al): ?>
          <option value="<?= $al['id'] ?>" <?= $arisan_id == $al['id'] ? 'selected' : '' ?>><?= htmlspecialchars($al['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="form-label-genz" style="font-size: 11.5px; margin-bottom: 4px;">Dari Tanggal</label>
      <input type="date" name="start_date" class="form-control-genz" style="padding: 8px 12px; font-size: 13px;" value="<?= htmlspecialchars($start_date) ?>">
    </div>

    <div>
      <label class="form-label-genz" style="font-size: 11.5px; margin-bottom: 4px;">Sampai Tanggal</label>
      <input type="date" name="end_date" class="form-control-genz" style="padding: 8px 12px; font-size: 13px;" value="<?= htmlspecialchars($end_date) ?>">
    </div>

    <div>
      <button type="submit" class="btn-genz btn-primary-genz" style="padding: 8px 18px; font-size: 13px;">
        <i class="fas fa-filter"></i> Terapkan Filter
      </button>
      <a href="<?= base_url('reports/index.php') ?>" class="btn-genz btn-outline-genz" style="padding: 8px 14px; font-size: 13px;">
        Reset
      </a>
    </div>
  </form>
</div>

<!-- Printable Header (Visible only on print or clean preview) -->
<div class="print-header" style="display: none; margin-bottom: 24px; text-align: center;">
  <h2>LAPORAN KEUANGAN & GILIRAN ARISAN</h2>
  <p><?= APP_NAME ?> &bull; Tanggal Cetak: <?= date('d F Y, H:i') ?> WIB</p>
  <hr style="border: 1px solid #ccc; margin: 12px 0;">
</div>

<style>
@media print {
  .print-header { display: block !important; }
}
</style>

<!-- 5 Statistics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <!-- Total Anggota -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Anggota</div>
      <div class="stat-value"><?= $total_members_count ?></div>
      <div class="stat-desc">Dalam cakupan laporan</div>
    </div>
    <div class="stat-icon"><i class="fas fa-users"></i></div>
  </div>

  <!-- Total Uang Terkumpul -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Uang Terkumpul</div>
      <div class="stat-value" style="font-size: 19px; color: var(--success);"><?= format_rupiah($total_collected) ?></div>
      <div class="stat-desc"><?= $count_lunas ?> iuran lunas</div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);"><i class="fas fa-wallet"></i></div>
  </div>

  <!-- Pembayaran Lunas -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Pembayaran Lunas</div>
      <div class="stat-value" style="font-size: 18px; color: var(--success);"><?= format_rupiah($amount_lunas) ?></div>
      <div class="stat-desc"><?= $count_lunas ?> Transaksi</div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);"><i class="fas fa-check-circle"></i></div>
  </div>

  <!-- Pembayaran Belum Lunas -->
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Belum Lunas</div>
      <div class="stat-value" style="font-size: 18px; color: var(--danger);"><?= format_rupiah($amount_belum) ?></div>
      <div class="stat-desc"><?= $count_belum ?> Tagihan tertunda</div>
    </div>
    <div class="stat-icon" style="background: rgba(244, 63, 94, 0.12); color: var(--danger);"><i class="fas fa-clock"></i></div>
  </div>
</div>

<!-- Section 1: Laporan Pembayaran Iuran -->
<div class="card-genz" style="margin-bottom: 24px;">
  <div class="card-genz-header">
    <div>
      <div class="card-genz-title"><i class="fas fa-file-invoice-dollar" style="color: var(--baby-blue-deep);"></i> Rincian Pembayaran Iuran</div>
      <div class="card-genz-subtitle">Status pembayaran lunas dan belum lunas</div>
    </div>
    <span class="badge-genz badge-baby-blue"><?= count($payments) ?> Data</span>
  </div>

  <div class="table-responsive-genz">
    <table class="table-genz">
      <thead>
        <tr>
          <th>Invoice</th>
          <th>Nama Anggota</th>
          <th>Arisan</th>
          <th>Nominal</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" style="text-align: center; color: var(--slate-light); padding: 24px;">Tidak ada transaksi pembayaran pada periode ini</td></tr>
        <?php else: ?>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><code style="font-size: 11px; font-weight: 700; color: var(--baby-blue-deep);"><?= htmlspecialchars($p['invoice_no']) ?></code></td>
              <td style="font-weight: 700;"><?= htmlspecialchars($p['full_name']) ?></td>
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

<!-- Section 2: Anggota Sudah vs Belum Mendapat Giliran -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
  
  <!-- Left: Anggota Sudah Mendapat Giliran -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-crown" style="color: #f59e0b;"></i> Sudah Mendapat Giliran</div>
        <div class="card-genz-subtitle">Anggota yang telah memenangkan putaran arisan</div>
      </div>
      <span class="badge-genz badge-warning"><?= count($won_members) ?> Orang</span>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz">
        <thead>
          <tr>
            <th>Anggota</th>
            <th>Kontak</th>
            <th>Detail Giliran</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($won_members)): ?>
            <tr><td colspan="3" style="text-align: center; color: var(--slate-light); padding: 20px;">Belum ada anggota yang mendapat giliran</td></tr>
          <?php else: ?>
            <?php foreach ($won_members as $wm): ?>
              <tr>
                <td>
                  <strong style="color: var(--dark-navy);"><?= htmlspecialchars($wm['full_name']) ?></strong>
                  <div style="font-size: 11px; color: var(--slate-text);"><?= htmlspecialchars($wm['member_code']) ?></div>
                </td>
                <td><small><?= htmlspecialchars($wm['phone']) ?></small></td>
                <td>
                  <?php if (isset($wm['turn_number'])): ?>
                    <span class="badge-genz badge-warning">Putaran #<?= $wm['turn_number'] ?></span>
                    <div style="font-size: 11px; color: var(--slate-text); margin-top: 2px;">
                      <?= format_date_short($wm['win_date']) ?> &bull; <?= format_rupiah($wm['prize_amount']) ?>
                    </div>
                  <?php else: ?>
                    <span class="badge-genz badge-success"><?= $wm['turns_count'] ?>x Menang</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Right: Anggota Belum Mendapat Giliran -->
  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-hourglass-start" style="color: var(--baby-blue-deep);"></i> Belum Mendapat Giliran</div>
        <div class="card-genz-subtitle">Kandidat penerima putaran berikutnya</div>
      </div>
      <span class="badge-genz badge-baby-blue"><?= count($pending_members) ?> Orang</span>
    </div>

    <div class="table-responsive-genz">
      <table class="table-genz">
        <thead>
          <tr>
            <th>Anggota</th>
            <th>Kontak</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pending_members)): ?>
            <tr><td colspan="3" style="text-align: center; color: var(--slate-light); padding: 20px;">Semua anggota telah menerima giliran</td></tr>
          <?php else: ?>
            <?php foreach ($pending_members as $pm): ?>
              <tr>
                <td>
                  <strong style="color: var(--dark-navy);"><?= htmlspecialchars($pm['full_name']) ?></strong>
                  <div style="font-size: 11px; color: var(--slate-text);"><?= htmlspecialchars($pm['member_code']) ?></div>
                </td>
                <td><small><?= htmlspecialchars($pm['phone']) ?></small></td>
                <td>
                  <span class="badge-genz badge-baby-blue"><i class="fas fa-clock"></i> Menunggu Undian</span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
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
