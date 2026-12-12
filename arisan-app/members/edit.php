<?php
/**
 * Edit Member
 */
$page_title = 'Edit Data Anggota';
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

$errors = [];
$full_name = $member['full_name'];
$username = $member['username'];
$phone = $member['phone'];
$email = $member['email'];
$address = $member['address'];
$join_date = $member['join_date'];
$status = $member['status'];
$current_photo = $member['photo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $join_date = trim($_POST['join_date'] ?? $member['join_date']);
    $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif']) ? $_POST['status'] : 'Aktif';

    if (empty($full_name)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (empty($phone)) {
        $errors[] = 'Nomor HP/WhatsApp wajib diisi.';
    }

    // Photo upload check
    $photo_filename = $current_photo;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['photo']['name'];
        $file_tmp = $_FILES['photo']['tmp_name'];
        $file_size = $_FILES['photo']['size'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_exts)) {
            $errors[] = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        } elseif ($file_size > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2 MB.';
        } else {
            $upload_dir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_filename = 'mbr_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                // Delete old photo if existed
                if ($current_photo && file_exists($upload_dir . $current_photo)) {
                    @unlink($upload_dir . $current_photo);
                }
                $photo_filename = $new_filename;
            } else {
                $errors[] = 'Gagal memperbarui foto profil.';
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("UPDATE members SET 
                                  full_name = :name, 
                                  username = :uname, 
                                  phone = :phone, 
                                  email = :email, 
                                  address = :addr, 
                                  join_date = :join_date, 
                                  status = :st, 
                                  photo = :photo 
                                  WHERE id = :id");
            $stmt->execute([
                ':name'      => $full_name,
                ':uname'     => $username ?: null,
                ':phone'     => $phone,
                ':email'     => $email ?: null,
                ':addr'      => $address ?: null,
                ':join_date' => $join_date,
                ':st'        => $status,
                ':photo'     => $photo_filename,
                ':id'        => $id
            ]);

            log_activity('Member Updated', "Memperbarui profil anggota: $full_name ({$member['member_code']})");
            set_flash('success', "Data anggota $full_name berhasil diperbarui! ✨");
            header('Location: ' . base_url('members/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
        }
    }
}
?>

<div style="max-width: 800px; margin: 0 auto;">
  <div style="margin-bottom: 20px;">
    <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-arrow-left"></i> Kembali ke Daftar Anggota
    </a>
  </div>

  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-user-pen" style="color: var(--baby-blue-deep);"></i> Edit Anggota: <?= htmlspecialchars($member['full_name']) ?></div>
        <div class="card-genz-subtitle">Perbarui informasi data anggota</div>
      </div>
      <span class="badge-genz badge-baby-blue"><?= htmlspecialchars($member['member_code']) ?></span>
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

    <form method="POST" action="" enctype="multipart/form-data">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Kode Anggota -->
        <div class="form-group-genz">
          <label class="form-label-genz">Kode Anggota</label>
          <input type="text" class="form-control-genz" value="<?= htmlspecialchars($member['member_code']) ?>" readonly style="background: var(--bg-page); font-weight: 700; color: var(--baby-blue-deep);">
        </div>

        <!-- Nama Lengkap -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nama Lengkap <span class="required">*</span></label>
          <input type="text" name="full_name" class="form-control-genz" value="<?= htmlspecialchars($full_name) ?>" required>
        </div>

        <!-- Username -->
        <div class="form-group-genz">
          <label class="form-label-genz">Username / Panggilan</label>
          <div class="input-with-icon">
            <i class="fas fa-at"></i>
            <input type="text" name="username" class="form-control-genz" value="<?= htmlspecialchars($username) ?>">
          </div>
        </div>

        <!-- Nomor HP -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nomor WhatsApp/HP <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fab fa-whatsapp"></i>
            <input type="text" name="phone" class="form-control-genz" value="<?= htmlspecialchars($phone) ?>" required>
          </div>
        </div>

        <!-- Email -->
        <div class="form-group-genz">
          <label class="form-label-genz">Alamat Email</label>
          <div class="input-with-icon">
            <i class="far fa-envelope"></i>
            <input type="email" name="email" class="form-control-genz" value="<?= htmlspecialchars($email) ?>">
          </div>
        </div>

        <!-- Tanggal Bergabung -->
        <div class="form-group-genz">
          <label class="form-label-genz">Tanggal Bergabung <span class="required">*</span></label>
          <input type="date" name="join_date" class="form-control-genz" value="<?= htmlspecialchars($join_date) ?>" required>
        </div>

        <!-- Status -->
        <div class="form-group-genz">
          <label class="form-label-genz">Status Anggota</label>
          <select name="status" class="form-control-genz">
            <option value="Aktif" <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Nonaktif" <?= $status === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
        </div>

        <!-- Foto Profil -->
        <div class="form-group-genz">
          <label class="form-label-genz">Ganti Foto Profil (Opsional)</label>
          <input type="file" name="photo" class="form-control-genz" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($current_photo)): ?>
            <div style="margin-top: 6px; font-size: 11px; color: var(--baby-blue-deep);">
              <i class="fas fa-image"></i> Foto saat ini tersimpan: <?= htmlspecialchars($current_photo) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Alamat -->
      <div class="form-group-genz">
        <label class="form-label-genz">Alamat Domisili</label>
        <textarea name="address" class="form-control-genz"><?= htmlspecialchars($address) ?></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-save"></i> Perbarui Anggota
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
