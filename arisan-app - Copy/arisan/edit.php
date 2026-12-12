<?php
/**
 * Edit Arisan
 */
$page_title = 'Edit Circle Arisan';
$current_page = 'arisan';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM arisan WHERE id = :id");
$stmt->execute([':id' => $id]);
$arisan = $stmt->fetch();

if (!$arisan) {
    set_flash('danger', 'Program arisan tidak ditemukan!');
    header('Location: ' . base_url('arisan/index.php'));
    exit;
}

// Fetch currently enrolled member IDs
$stmt = $db->prepare("SELECT member_id FROM arisan_members WHERE arisan_id = :aid");
$stmt->execute([':aid' => $id]);
$currently_enrolled = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch all active members
$stmt = $db->query("SELECT id, member_code, full_name, phone FROM members WHERE status = 'Aktif' ORDER BY full_name ASC");
$all_members = $stmt->fetchAll();

$errors = [];
$name = $arisan['name'];
$fee_amount = $arisan['fee_amount'];
$period = $arisan['period'];
$start_date = $arisan['start_date'];
$end_date = $arisan['end_date'];
$status = $arisan['status'];
$description = $arisan['description'];
$selected_members = $currently_enrolled;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $fee_amount = (float)str_replace(['Rp', '.', ' ', ','], '', $_POST['fee_amount'] ?? '0');
    $period = in_array($_POST['period'] ?? '', ['Mingguan', 'Bulanan']) ? $_POST['period'] : 'Bulanan';
    $start_date = trim($_POST['start_date'] ?? $arisan['start_date']);
    $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
    $status = in_array($_POST['status'] ?? '', ['Aktif', 'Selesai']) ? $_POST['status'] : 'Aktif';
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

            $stmt = $db->prepare("UPDATE arisan SET 
                                  name = :name, 
                                  fee_amount = :fee, 
                                  period = :period, 
                                  start_date = :start_date, 
                                  end_date = :end_date, 
                                  total_members = :total, 
                                  status = :st, 
                                  description = :desc 
                                  WHERE id = :id");
            $stmt->execute([
                ':name'       => $name,
                ':fee'        => $fee_amount,
                ':period'     => $period,
                ':start_date' => $start_date,
                ':end_date'   => $end_date,
                ':total'      => $total_members,
                ':st'         => $status,
                ':desc'       => $description ?: null,
                ':id'         => $id
            ]);

            // Sync enrolled members: delete removed ones (check if not won to prevent cascade error or handle safely)
            $stmt_del = $db->prepare("DELETE FROM arisan_members WHERE arisan_id = :aid AND member_id NOT IN (" . implode(',', array_map('intval', $selected_members)) . ")");
            $stmt_del->execute([':aid' => $id]);

            // Add newly selected ones
            $stmt_ins = $db->prepare("INSERT IGNORE INTO arisan_members (arisan_id, member_id) VALUES (:aid, :mid)");
            foreach ($selected_members as $mid) {
                $stmt_ins->execute([':aid' => $id, ':mid' => $mid]);
            }

            $db->commit();

            log_activity('Arisan Updated', "Memperbarui program arisan: $name");
            set_flash('success', "Program arisan '$name' berhasil diperbarui! ✨");
            header('Location: ' . base_url('arisan/detail.php?id=' . $id));
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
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
        <div class="card-genz-title"><i class="fas fa-pen-to-square" style="color: var(--baby-blue-deep);"></i> Edit Circle Arisan: <?= htmlspecialchars($arisan['name']) ?></div>
        <div class="card-genz-subtitle">Perbarui data, periode, atau anggota arisan</div>
      </div>
      <span class="badge-genz badge-<?= $arisan['status'] === 'Aktif' ? 'success' : 'gray' ?>"><?= $arisan['status'] ?></span>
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
      <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px;">
        <!-- Nama Arisan -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nama Arisan <span class="required">*</span></label>
          <input type="text" name="name" class="form-control-genz" value="<?= htmlspecialchars($name) ?>" required>
        </div>

        <!-- Periode Pembayaran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Periode Putaran <span class="required">*</span></label>
          <select name="period" class="form-control-genz">
            <option value="Bulanan" <?= $period === 'Bulanan' ? 'selected' : '' ?>>Bulanan</option>
            <option value="Mingguan" <?= $period === 'Mingguan' ? 'selected' : '' ?>>Mingguan</option>
          </select>
        </div>

        <!-- Status Arisan -->
        <div class="form-group-genz">
          <label class="form-label-genz">Status Program <span class="required">*</span></label>
          <select name="status" class="form-control-genz">
            <option value="Aktif" <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
          </select>
        </div>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
        <!-- Nominal Iuran -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nominal Iuran (Rp) <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fas fa-money-bill-wave"></i>
            <input type="number" name="fee_amount" class="form-control-genz" value="<?= (int)$fee_amount ?>" required min="1000">
          </div>
        </div>

        <!-- Tanggal Mulai -->
        <div class="form-group-genz">
          <label class="form-label-genz">Tanggal Mulai <span class="required">*</span></label>
          <input type="date" name="start_date" class="form-control-genz" value="<?= htmlspecialchars($start_date) ?>" required>
        </div>

        <!-- Tanggal Selesai -->
        <div class="form-group-genz">
          <label class="form-label-genz">Estimasi Selesai</label>
          <input type="date" name="end_date" class="form-control-genz" value="<?= htmlspecialchars($end_date ?? '') ?>">
        </div>
      </div>

      <!-- Keterangan -->
      <div class="form-group-genz">
        <label class="form-label-genz">Keterangan / Catatan Arisan</label>
        <textarea name="description" class="form-control-genz"><?= htmlspecialchars($description ?? '') ?></textarea>
      </div>

      <!-- Pilih Anggota yang Ikut -->
      <div class="form-group-genz" style="margin-top: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
          <label class="form-label-genz" style="margin-bottom: 0;">
            Kelola Anggota Arisan Ini <span class="required">*</span>
          </label>
          <div style="font-size: 12px; display: flex; gap: 8px;">
            <a href="javascript:void(0)" onclick="toggleAllMembers(true)" style="color: var(--baby-blue-deep); font-weight: 600;">Pilih Semua</a> &bull; 
            <a href="javascript:void(0)" onclick="toggleAllMembers(false)" style="color: var(--slate-text);">Batal Semua</a>
          </div>
        </div>

        <div style="max-height: 250px; overflow-y: auto; border: 1.5px solid var(--border-subtle); border-radius: var(--radius-md); padding: 14px; background: var(--bg-white);">
          <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px;">
            <?php foreach ($all_members as $m): ?>
              <label style="display: flex; align-items: center; gap: 10px; padding: 8px 12px; background: var(--bg-page); border-radius: var(--radius-sm); cursor: pointer;">
                <input type="checkbox" name="members[]" value="<?= $m['id'] ?>" class="member-checkbox" <?= in_array($m['id'], $selected_members) ? 'checked' : '' ?> style="accent-color: var(--baby-blue); width: 17px; height: 17px;">
                <div style="font-size: 13px;">
                  <strong style="color: var(--dark-navy);"><?= htmlspecialchars($m['full_name']) ?></strong>
                  <div style="font-size: 11px; color: var(--slate-text);"><?= htmlspecialchars($m['member_code']) ?> &bull; <?= htmlspecialchars($m['phone']) ?></div>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('arisan/detail.php?id=' . $id) ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-save"></i> Perbarui Arisan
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
