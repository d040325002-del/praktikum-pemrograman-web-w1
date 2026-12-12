<?php
/**
 * Member Management - List Members
 */
$page_title = 'Manajemen Anggota';
$current_page = 'members';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Search & Filter parameters
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$sql = "SELECT m.*, 
        (SELECT COUNT(*) FROM arisan_members am WHERE am.member_id = m.id) AS total_arisan,
        (SELECT COUNT(*) FROM turns t WHERE t.member_id = m.id) AS total_wins
        FROM members m WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (m.full_name LIKE :s OR m.member_code LIKE :s OR m.phone LIKE :s OR m.email LIKE :s OR m.username LIKE :s)";
    $params[':s'] = "%$search%";
}

if ($status_filter !== '' && in_array($status_filter, ['Aktif', 'Nonaktif'])) {
    $sql .= " AND m.status = :st";
    $params[':st'] = $status_filter;
}

$sql .= " ORDER BY m.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();
?>

<!-- Action Bar & Filter Toolbar -->
<div class="toolbar-genz">
  <div class="search-box">
    <i class="fas fa-search"></i>
    <input type="text" class="live-table-search" data-table="membersTable" placeholder="Cari nama, kode, nomor HP..." value="<?= htmlspecialchars($search) ?>">
  </div>

  <div class="filter-group">
    <!-- Filter status -->
    <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === '' && $search === '') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Semua
    </a>
    <a href="<?= base_url('members/index.php?status=Aktif') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === 'Aktif') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Aktif
    </a>
    <a href="<?= base_url('members/index.php?status=Nonaktif') ?>" class="btn-genz btn-sm-genz <?= ($status_filter === 'Nonaktif') ? 'btn-primary-genz' : 'btn-outline-genz' ?>">
      Nonaktif
    </a>

    <!-- Import / Export Actions -->
    <a href="<?= base_url('export/excel.php?type=members') ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Export Excel">
      <i class="fas fa-file-excel" style="color: #10b981;"></i> Export
    </a>
    <a href="<?= base_url('import/excel.php?target=members') ?>" class="btn-genz btn-outline-genz btn-sm-genz" title="Import Excel">
      <i class="fas fa-file-import" style="color: var(--baby-blue-deep);"></i> Import
    </a>
    <a href="<?= base_url('members/create.php') ?>" class="btn-genz btn-primary-genz btn-sm-genz">
      <i class="fas fa-user-plus"></i> Tambah Anggota
    </a>
  </div>
</div>

<!-- Main Table Card -->
<div class="card-genz">
  <div class="card-genz-header">
    <div>
      <div class="card-genz-title"><i class="fas fa-users" style="color: var(--baby-blue-deep);"></i> Daftar Anggota Arisan</div>
      <div class="card-genz-subtitle">Total: <?= count($members) ?> anggota terdaftar</div>
    </div>
  </div>

  <div class="table-responsive-genz">
    <table class="table-genz" id="membersTable">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama & Info</th>
          <th>Kontak</th>
          <th>Arisan Diikuti</th>
          <th>Menang</th>
          <th>Tgl Gabung</th>
          <th>Status</th>
          <th style="text-align: right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
          <tr class="empty-row">
            <td colspan="8">
              <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
                <div class="empty-title">Tidak Ada Data Anggota</div>
                <p class="empty-desc">Belum ada anggota yang cocok dengan filter pencarianmu.</p>
                <a href="<?= base_url('members/create.php') ?>" class="btn-genz btn-primary-genz">
                  <i class="fas fa-plus"></i> Tambah Anggota Baru
                </a>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($members as $m): ?>
            <tr>
              <td>
                <span class="badge-genz badge-baby-blue" style="font-family: monospace; font-size: 11px;">
                  <?= htmlspecialchars($m['member_code']) ?>
                </span>
              </td>
              <td>
                <div class="cell-member">
                  <div class="cell-avatar">
                    <?php if (!empty($m['photo'])): ?>
                      <img src="<?= base_url('uploads/avatars/' . $m['photo']) ?>" alt="Foto">
                    <?php else: ?>
                      <?= get_initials($m['full_name']) ?>
                    <?php endif; ?>
                  </div>
                  <div class="cell-member-info">
                    <a href="<?= base_url('members/detail.php?id=' . $m['id']) ?>" class="name" style="color: var(--dark-navy);">
                      <?= htmlspecialchars($m['full_name']) ?>
                    </a>
                    <div class="code">@<?= htmlspecialchars($m['username'] ?: 'user') ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-weight: 600; font-size: 13px;"><i class="fab fa-whatsapp" style="color: #22c55e;"></i> <?= htmlspecialchars($m['phone']) ?></div>
                <div style="font-size: 11.5px; color: var(--slate-light);"><?= htmlspecialchars($m['email'] ?: '-') ?></div>
              </td>
              <td>
                <span class="badge-genz badge-gray">
                  <i class="fas fa-layer-group"></i> <?= $m['total_arisan'] ?> Grup
                </span>
              </td>
              <td>
                <?php if ($m['total_wins'] > 0): ?>
                  <span class="badge-genz badge-warning"><i class="fas fa-crown"></i> <?= $m['total_wins'] ?>x</span>
                <?php else: ?>
                  <span style="font-size: 12px; color: var(--slate-light);">-</span>
                <?php endif; ?>
              </td>
              <td>
                <span style="font-size: 12.5px;"><?= format_date_short($m['join_date']) ?></span>
              </td>
              <td>
                <?php if ($m['status'] === 'Aktif'): ?>
                  <span class="badge-genz badge-success"><i class="fas fa-circle-check"></i> Aktif</span>
                <?php else: ?>
                  <span class="badge-genz badge-danger"><i class="fas fa-circle-xmark"></i> Nonaktif</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-buttons" style="justify-content: flex-end;">
                  <a href="<?= base_url('members/detail.php?id=' . $m['id']) ?>" class="btn-action" title="Lihat Profil Detail">
                    <i class="fas fa-eye"></i>
                  </a>
                  <a href="<?= base_url('members/edit.php?id=' . $m['id']) ?>" class="btn-action" title="Edit Anggota">
                    <i class="fas fa-pen-to-square"></i>
                  </a>
                  <button type="button" class="btn-action btn-action-delete" title="Hapus Anggota" onclick="confirmDelete('<?= base_url('members/delete.php?id=' . $m['id']) ?>', '<?= addslashes(htmlspecialchars($m['full_name'])) ?>')">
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
