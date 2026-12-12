<?php
/**
 * Payments Management - List Payments
 */
$page_title = 'Pembayaran Iuran';
$current_page = 'payments';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Filter parameters
$search = trim($_GET['search'] ?? '');
$arisan_filter = (int)($_GET['arisan_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');

// Fetch all arisan for dropdown filter
$stmt = $db->query("SELECT id, name FROM arisan ORDER BY name ASC");
$arisan_list = $stmt->fetchAll();

$sql = "SELECT p.*, m.full_name, m.member_code, m.phone, a.name as arisan_name, a.period 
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

if ($status_filter !== '' && in_array($status_filter, ['Lunas', 'Belum Lunas'])) {
    $sql .= " AND p.status = :st";
    $params[':st'] = $status_filter;
}

$sql .= " ORDER BY p.payment_date DESC, p.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Calculate totals from filtered list
$total_amount_lunas = 0;
$total_count_lunas = 0;
$total_count_pending = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'Lunas') {
        $total_amount_lunas += (float)$p['amount'];
        $total_count_lunas++;
    } else {
        $total_count_pending++;
    }
}
?>

<!-- Toolbar -->
<div class="toolbar-genz">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" class="live-table-search" data-table="paymentsTable" placeholder="Cari invoice, nama, catatan..." value="<?= htmlspecialchars($search) ?>">
  </div>

  <div class="filter-group">
    <!-- Filter Arisan Dropdown -->
    <form method="GET" action="" style="display: flex; gap: 8px; align-items: center; margin: 0;">
      <select name="arisan_id" class="form-control-genz" style="padding: 7px 12px; font-size: 12.5px; width: auto;" onchange="this.form.submit()">
        <option value="">Semua Arisan</option>
        <?php foreach ($arisan_list as $al): ?>
          <option value="<?= $al['id'] ?>" <?= $arisan_filter == $al['id'] ? 'selected' : '' ?>><?= htmlspecialchars($al['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="status" class="form-control-genz" style="padding: 7px 12px; font-size: 12.5px; width: auto;" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="Lunas" <?= $status_filter === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
        <option value="Belum Lunas" <?= $status_filter === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
      </select>
    </form>

    <!-- Export & Import -->
    <a href="<?= base_url('export/excel.php?type=payments' . ($arisan_filter ? '&arisan_id='.$arisan_filter : '')) ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Export Excel">
      <i class="fas fa-file-excel" style="color: #10b981;"></i> Export
    </a>
    <a href="<?= base_url('import/excel.php?target=payments') ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Import Excel">
      <i class="fas fa-file-import" style="color: var(--baby-blue-deep);"></i> Import
    </a>
    <a href="<?= base_url('payments/create.php') ?>" class="btn-genz btn-primary-genz btn-sm-genz">
      <i class="fas fa-plus"></i> Catat Pembayaran
    </a>
  </div>
</div>

<!-- Summary Metrics Bar -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
  <div class="stat-card" style="padding: 16px 20px;">
    <div class="stat-info">
      <div class="stat-label">Total Transaksi</div>
      <div class="stat-value" style="font-size: 20px;"><?= count($payments) ?></div>
    </div>
    <div class="stat-icon" style="width: 44px; height: 44px; font-size: 18px;"><i class="fas fa-receipt"></i></div>
  </div>

  <div class="stat-card" style="padding: 16px 20px;">
    <div class="stat-info">
      <div class="stat-label">Total Uang Lunas</div>
      <div class="stat-value" style="font-size: 20px; color: var(--success);"><?= format_rupiah($total_amount_lunas) ?></div>
    </div>
    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success); width: 44px; height: 44px; font-size: 18px;"><i class="fas fa-check-circle"></i></div>
  </div>

  <div class="stat-card" style="padding: 16px 20px;">
    <div class="stat-info">
      <div class="stat-label">Perlu Follow-up</div>
      <div class="stat-value" style="font-size: 20px; color: var(--danger);"><?= $total_count_pending ?> Tertunda</div>
    </div>
    <div class="stat-icon" style="background: rgba(244, 63, 94, 0.12); color: var(--danger); width: 44px; height: 44px; font-size: 18px;"><i class="fas fa-clock"></i></div>
  </div>
</div>

<!-- Payments Table Card -->
<div class="card-genz">
  <div class="card-genz-header">
    <div>
      <div class="card-genz-title"><i class="fas fa-file-invoice-dollar" style="color: var(--baby-blue-deep);"></i> Riwayat Pembayaran Iuran</div>
      <div class="card-genz-subtitle">Daftar transaksi pembayaran masuk</div>
    </div>
  </div>

  <div class="table-responsive-genz">
    <table class="table-genz" id="paymentsTable">
      <thead>
        <tr>
          <th>Invoice</th>
          <th>Anggota</th>
          <th>Arisan & Periode</th>
          <th>Nominal</th>
          <th>Tanggal Bayar</th>
          <th>Status</th>
          <th>Catatan</th>
          <th style="text-align: right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr class="empty-row">
            <td colspan="8">
              <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-receipt"></i></div>
                <div class="empty-title">Belum Ada Transaksi Pembayaran</div>
                <p class="empty-desc">Catat pembayaran iuran anggota arisan sekarang juga.</p>
                <a href="<?= base_url('payments/create.php') ?>" class="btn-genz btn-primary-genz">
                  <i class="fas fa-plus"></i> Catat Pembayaran
                </a>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td>
                <span class="badge-genz badge-baby-blue" style="font-family: monospace; font-size: 11px;">
                  <?= htmlspecialchars($p['invoice_no']) ?>
                </span>
              </td>
              <td>
                <div class="cell-member">
                  <div class="cell-avatar"><?= get_initials($p['full_name']) ?></div>
                  <div class="cell-member-info">
                    <a href="<?= base_url('members/detail.php?id=' . $p['member_id']) ?>" class="name">
                      <?= htmlspecialchars($p['full_name']) ?>
                    </a>
                    <div class="code"><?= htmlspecialchars($p['member_code']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-weight: 700; color: var(--dark-navy);"><?= htmlspecialchars($p['arisan_name']) ?></div>
                <div style="font-size: 11px; color: var(--slate-text);">Putaran ke-<?= $p['period_number'] ?> &bull; <?= $p['period'] ?></div>
              </td>
              <td>
                <span style="font-weight: 800; font-size: 14px;"><?= format_rupiah($p['amount']) ?></span>
              </td>
              <td>
                <span style="font-size: 12.5px;"><?= format_date_short($p['payment_date']) ?></span>
              </td>
              <td>
                <?php if ($p['status'] === 'Lunas'): ?>
                  <span class="badge-genz badge-success"><i class="fas fa-check"></i> Lunas</span>
                <?php else: ?>
                  <span class="badge-genz badge-warning"><i class="fas fa-clock"></i> Belum Lunas</span>
                <?php endif; ?>
              </td>
              <td>
                <span style="font-size: 12px; color: var(--slate-text);"><?= htmlspecialchars($p['notes'] ?: '-') ?></span>
              </td>
              <td>
                <div class="action-buttons" style="justify-content: flex-end;">
                  <a href="<?= base_url('payments/edit.php?id=' . $p['id']) ?>" class="btn-action" title="Edit Pembayaran">
                    <i class="fas fa-pen-to-square"></i>
                  </a>
                  <button type="button" class="btn-action btn-action-delete" title="Hapus Pembayaran" onclick="confirmDelete('<?= base_url('payments/delete.php?id=' . $p['id']) ?>', 'transaksi invoice <?= addslashes(htmlspecialchars($p['invoice_no'])) ?>')">
                    <i class="fas fa-trash-can"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
