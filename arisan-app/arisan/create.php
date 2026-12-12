<?php
/**
 * Create New Arisan
 */
$page_title = 'Buat Arisan Baru';
$current_page = 'arisan';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Fetch all active members to choose from
$stmt = $db->query("SELECT id, member_code, full_name, phone FROM members WHERE status = 'Aktif' ORDER BY full_name ASC");
$all_members = $stmt->fetchAll();

$errors = [];
$name = '';
$fee_amount = '';
$period = 'Bulanan';
$start_date = date('Y-m-d');
$end_date = '';
$description = '';
$selected_members = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $fee_amount = (float)str_replace(['Rp', '.', ' ', ','], '', $_POST['fee_amount'] ?? '0');
    $period = in_array($_POST['period'] ?? '', ['Mingguan', 'Bulanan']) ? $_POST['period'] : 'Bulanan';
    $start_date = trim($_POST['start_date'] ?? date('Y-m-d'));
    $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
    $description = trim($_POST['description'] ?? '');
    $selected_members = isset($_POST['members']) && is_array($_POST['members']) ? array_map('intval', $_POST['members']) : [];

    if (empty($name)) {
        $errors[] = 'Nama arisan wajib diisi.';
    }
    if ($fee_amount <= 0) {
        $errors[] = 'Nominal iuran harus lebih besar dari 0.';
    }
    if (empty($selected_members)) {
        $errors[] = 'Pilih minimal 1 anggota untuk bergabung dalam arisan ini.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $total_members = count($selected_members);

            $stmt = $db->prepare("INSERT INTO arisan (name, fee_amount, period, start_date, end_date, total_members, status, description) 
                                  VALUES (:name, :fee, :period, :start_date, :end_date, :total, 'Aktif', :desc)");
            $stmt->execute([
                ':name'       => $name,
                ':fee'        => $fee_amount,
                ':period'     => $period,
                ':start_date' => $start_date,
                ':end_date'   => $end_date,
                ':total'      => $total_members,
                ':desc'       => $description ?: null
            ]);

            $arisan_id = $db->lastInsertId();

            // Insert enrolled members
            $stmt_am = $db->prepare("INSERT INTO arisan_members (arisan_id, member_id) VALUES (:aid, :mid)");
            foreach ($selected_members as $mid) {
                $stmt_am->execute([':aid' => $arisan_id, ':mid' => $mid]);
            }

            $db->commit();

            log_activity('Arisan Created', "Membuat program arisan baru: $name ($total_members anggota)");
            set_flash('success', "Program arisan '$name' berhasil dibuat! ✨");
            header('Location: ' . base_url('arisan/detail.php?id=' . $arisan_id));
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Gagal menyimpan arisan: ' . $e->getMessage();
        }
    }
}
?>

<div style="max-width: 860px; margin: 0 auto;">
  <div style="margin-bottom: 20px;">
    <a href="<?= base_url('arisan/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-arrow-left"></i> Kembali ke Daftar Arisan
    </a>
  </div>

  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-ribbon" style="color: var(--baby-blue-deep);"></i> Form Buat Circle Arisan Baru</div>
        <div class="card-genz-subtitle">Tentukan periode, nominal iuran, dan anggota grup arisan</div>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert-genz alert-danger-genz">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
          <ul style="margin: 0; padding-left: 18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
        <!-- Nama Arisan -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nama Arisan <span class="required">*</span></label>
          <input type="text" name="name" class="form-control-genz" placeholder="Contoh: Arisan Staycation Bali" value="<?= htmlspecialchars($name) ?>" required>
        </div>

        <!-- Periode Pembayaran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Periode Putaran <span class="required">*</span></label>
          <select name="period" class="form-control-genz">
            <option value="Bulanan" <?= $period === 'Bulanan' ? 'selected' : '' ?>>Bulanan</option>
            <option value="Mingguan" <?= $period === 'Mingguan' ? 'selected' : '' ?>>Mingguan</option>
          </select>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
        <!-- Nominal Iuran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nominal Iuran (Rp) <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fas fa-money-bill-wave"></i>
            <input type="number" name="fee_amount" class="form-control-genz" placeholder="500000" value="<?= htmlspecialchars($fee_amount) ?>" required min="1000">
          </div>
        </div>

        <!-- Tanggal Mulai -->
        <div class="form-group-genz">
          <label class="form-label-genz">Tanggal Mulai <span class="required">*</span></label>
          <input type="date" name="start_date" class="form-control-genz" value="<?= htmlspecialchars($start_date) ?>" required>
        </div>

        <!-- Tanggal Selesai -->
        <div class="form-group-genz">
          <label class="form-label-genz">Estimasi Selesai (Opsional)</label>
          <input type="date" name="end_date" class="form-control-genz" value="<?= htmlspecialchars($end_date) ?>">
        </div>
      </div>

      <!-- Keterangan -->
      <div class="form-group-genz">
        <label class="form-label-genz">Keterangan / Catatan Arisan</label>
        <textarea name="description" class="form-control-genz" placeholder="Tuliskan tujuan arisan, aturan khusus, atau catatan lain..."><?= htmlspecialchars($description) ?></textarea>
      </div>

      <!-- Pilih Anggota yang Ikut -->
      <div class="form-group-genz" style="margin-top: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
          <label class="form-label-genz" style="margin-bottom: 0;">
            Pilih Anggota yang Mengikuti Arisan Ini <span class="required">*</span>
          </label>
          <div style="font-size: 12px; display: flex; gap: 8px;">
            <a href="javascript:void(0)" onclick="toggleAllMembers(true)" style="color: var(--baby-blue-deep); font-weight: 600;">Pilih Semua</a> &bull; 
            <a href="javascript:void(0)" onclick="toggleAllMembers(false)" style="color: var(--slate-text);">Batal Semua</a>
          </div>
        </div>

        <div style="max-height: 250px; overflow-y: auto; border: 1.5px solid var(--border-subtle); border-radius: var(--radius-md); padding: 14px; background: var(--bg-white);">
          <?php if (empty($all_members)): ?>
            <p style="color: var(--slate-light); font-size: 13px;">Belum ada data anggota aktif. <a href="<?= base_url('members/create.php') ?>">Tambah Anggota</a></p>
          <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px;">
              <?php foreach ($all_members as $m): ?>
                <label style="display: flex; align-items: center; gap: 10px; padding: 8px 12px; background: var(--bg-page); border-radius: var(--radius-sm); cursor: pointer; transition: var(--transition);">
                  <input type="checkbox" name="members[]" value="<?= $m['id'] ?>" class="member-checkbox" <?= in_array($m['id'], $selected_members) ? 'checked' : '' ?> style="accent-color: var(--baby-blue); width: 17px; height: 17px;">
                  <div style="font-size: 13px;">
                    <strong style="color: var(--dark-navy);"><?= htmlspecialchars($m['full_name']) ?></strong>
                    <div style="font-size: 11px; color: var(--slate-text);"><?= htmlspecialchars($m['member_code']) ?> &bull; <?= htmlspecialchars($m['phone']) ?></div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('arisan/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-check"></i> Buat Program Arisan
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleAllMembers(checked) {
  const checkboxes = document.querySelectorAll('.member-checkbox');
  checkboxes.forEach(cb => cb.checked = checked);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
