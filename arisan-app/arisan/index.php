<?php
/**
 * Arisan Management - List Arisan
 */
$page_title = 'Manajemen Arisan';
$current_page = 'arisan';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Search & Filter
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$sql = "SELECT a.*, 
        (SELECT COUNT(*) FROM arisan_members am WHERE am.arisan_id = a.id) as enrolled_count,
        (SELECT COUNT(*) FROM turns t WHERE t.arisan_id = a.id) as turns_drawn_count,
        (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.arisan_id = a.id AND p.status = 'Lunas') as total_collected
        FROM arisan a WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (a.name LIKE :s OR a.description LIKE :s)";
    $params[':s'] = "%$search%";
}

if ($status_filter !== '' && in_array($status_filter, ['Aktif', 'Selesai'])) {
    $sql .= " AND a.status = :st";
    $params[':st'] = $status_filter;
}

$sql .= " ORDER BY a.status ASC, a.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$arisans = $stmt->fetchAll();
?>

<!-- Toolbar -->
<div class="toolbar-genz">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" class="live-table-search" data-table="arisanTable" placeholder="Cari nama arisan..." value="<?= htmlspecialchars($search) ?>">
  </div>

  <div class="filter-group">
    <a href="<?= base_url('arisan/index.php') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === '' && $search === '') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Semua
    </a>
    <a href="<?= base_url('arisan/index.php?status=Aktif') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === 'Aktif') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Aktif
    </a>
    <a href="<?= base_url('arisan/index.php?status=Selesai') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === 'Selesai') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Selesai
    </a>

    <a href="<?= base_url('export/excel.php?type=arisan') ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Export Excel">
      <i class="fas fa-file-excel" style="color: #10b981;"></i> Export
    </a>
    <a href="<?= base_url('arisan/create.php') ?>" class="btn-genz btn-primary-genz btn-sm-genz">
      <i class="fas fa-plus"></i> Buat Arisan Baru
    </a>
  </div>
</div>

<!-- Arisan Table Card -->
<div class="card-genz">
  <div class="card-genz-header">
    <div>
      <div class="card-genz-title"><i class="fas fa-ribbon" style="color: var(--baby-blue-deep);"></i> Daftar Circle Arisan</div>
      <div class="card-genz-subtitle">Total: <?= count($arisans) ?> grup arisan</div>
    </div>
  </div>

  <div class="table-responsive-genz">
    <table class="table-genz" id="arisanTable">
      <thead>
        <tr>
          <th>Nama Arisan</th>
          <th>Iuran / Periode</th>
          <th>Total Anggota</th>
          <th>Progres Putaran</th>
          <th>Terkumpul</th>
          <th>Periode Waktu</th>
          <th>Status</th>
          <th style="text-align: right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($arisans)): ?>
          <tr class="empty-row">
            <td colspan="8">
              <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-gift"></i></div>
                <div class="empty-title">Belum Ada Program Arisan</div>
                <p class="empty-desc">Buat circle arisan pertamamu sekarang juga!</p>
                <a href="<?= base_url('arisan/create.php') ?>" class="btn-genz btn-primary-genz">
                  <i class="fas fa-plus"></i> Buat Arisan Baru
                </a>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($arisans as $a): 
            $total_ang = max($a['total_members'], $a['enrolled_count']);
            $percent = ($total_ang > 0) ? round(($a['turns_drawn_count'] / $total_ang) * 100) : 0;
            $pool_amount = $a['fee_amount'] * $total_ang;
          ?>
            <tr>
              <td>
                <div style="font-weight: 800; font-size: 14px; color: var(--dark-navy);">
                  <a href="<?= base_url('arisan/detail.php?id=' . $a['id']) ?>">
                    <?= htmlspecialchars($a['name']) ?>
                  </a>
                </div>
                <div style="font-size: 11.5px; color: var(--slate-text); max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                  <?= htmlspecialchars($a['description'] ?: 'Tidak ada deskripsi') ?>
                </div>
              </td>
              <td>
                <div style="font-weight: 700; color: var(--baby-blue-deep);"><?= format_rupiah($a['fee_amount']) ?></div>
                <span class="badge-genz badge-baby-blue" style="font-size: 10.5px;"><?= htmlspecialchars($a['period']) ?></span>
              </td>
              <td>
                <span class="badge-genz badge-gray">
                  <i class="fas fa-users"></i> <?= $total_ang ?> Orang
                </span>
                <div style="font-size: 11px; color: var(--slate-light); margin-top: 2px;">
                  Pool: <?= format_rupiah($pool_amount) ?>
                </div>
              </td>
              <td style="min-width: 140px;">
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 4px; font-weight: 600;">
                  <span><?= $a['turns_drawn_count'] ?> / <?= $total_ang ?> Giliran</span>
                  <span><?= $percent ?>%</span>
                </div>
                <div style="width: 100%; height: 6px; background: var(--border-soft); border-radius: var(--radius-full); overflow: hidden;">
                  <div style="width: <?= $percent ?>%; height: 100%; background: var(--baby-blue-gradient); border-radius: var(--radius-full);"></div>
                </div>
              </td>
              <td>
                <span style="font-weight: 700; color: var(--success);"><?= format_rupiah($a['total_collected']) ?></span>
              </td>
              <td>
                <div style="font-size: 12px;"><?= format_date_short($a['start_date']) ?></div>
                <div style="font-size: 11px; color: var(--slate-light);">s/d <?= format_date_short($a['end_date']) ?></div>
              </td>
              <td>
                <?php if ($a['status'] === 'Aktif'): ?>
                  <span class="badge-genz badge-success"><i class="fas fa-play"></i> Aktif</span>
                <?php else: ?>
                  <span class="badge-genz badge-gray"><i class="fas fa-check-double"></i> Selesai</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-buttons" style="justify-content: flex-end;">
                  <a href="<?= base_url('turns/index.php?arisan_id=' . $a['id']) ?>" class="btn-action" title="Undi Giliran Arisan" style="color: var(--baby-blue-deep);">
                    <i class="fas fa-dice"></i>
                  </a>
                  <a href="<?= base_url('arisan/detail.php?id=' . $a['id']) ?>" class="btn-action" title="Detail Arisan">
                    <i class="fas fa-eye"></i>
                  </a>
                  <a href="<?= base_url('arisan/edit.php?id=' . $a['id']) ?>" class="btn-action" title="Edit Arisan">
                    <i class="fas fa-pen-to-square"></i>
                  </a>
                  <button type="button" class="btn-action btn-action-delete" title="Hapus Arisan" onclick="confirmDelete('<?= base_url('arisan/delete.php?id=' . $a['id']) ?>', '<?= addslashes(htmlspecialchars($a['name'])) ?>')">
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
