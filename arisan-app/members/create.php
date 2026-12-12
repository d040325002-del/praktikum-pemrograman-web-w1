<?php
/**
 * Create New Member
 */
$page_title = 'Tambah Anggota Baru';
$current_page = 'members';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$generated_code = generate_member_code();

$errors = [];
$full_name = '';
$username = '';
$phone = '';
$email = '';
$address = '';
$join_date = date('Y-m-d');
$status = 'Aktif';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $join_date = trim($_POST['join_date'] ?? date('Y-m-d'));
    $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif']) ? $_POST['status'] : 'Aktif';

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (empty($phone)) {
        $errors[] = 'Nomor HP/WhatsApp wajib diisi.';
    }

    // Handle Photo Upload
    $photo_filename = null;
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
            $photo_filename = 'mbr_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($file_tmp, $upload_dir . $photo_filename)) {
                $errors[] = 'Gagal mengunggah foto profil.';
                $photo_filename = null;
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("INSERT INTO members (member_code, full_name, username, phone, email, address, join_date, status, photo) 
                                  VALUES (:code, :name, :uname, :phone, :email, :addr, :join_date, :st, :photo)");
            $stmt->execute([
                ':code'      => $generated_code,
                ':name'      => $full_name,
                ':uname'     => $username ?: null,
                ':phone'     => $phone,
                ':email'     => $email ?: null,
                ':addr'      => $address ?: null,
                ':join_date' => $join_date,
                ':st'        => $status,
                ':photo'     => $photo_filename
            ]);

            log_activity('Member Created', "Menambahkan anggota baru: $full_name ($generated_code)");
            set_flash('success', "Anggota $full_name berhasil ditambahkan! 🎉");
            header('Location: ' . base_url('members/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}
?>

<div style="max-width: 800px; margin: 0 auto;">
  <!-- Breadcrumb & Back -->
  <div style="margin-bottom: 20px;">
    <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-outline-genz btn-sm-genz">
      <i class="fas fa-arrow-left"></i> Kembali ke Daftar Anggota
    </a>
  </div>

  <div class="card-genz">
    <div class="card-genz-header">
      <div>
        <div class="card-genz-title"><i class="fas fa-user-plus" style="color: var(--baby-blue-deep);"></i> Form Tambah Anggota</div>
        <div class="card-genz-subtitle">Isi data lengkap anggota baru arisan</div>
      </div>
      <span class="badge-genz badge-baby-blue"><?= $generated_code ?></span>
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
        <!-- Kode Anggota (Readonly) -->
        <div class="form-group-genz">
          <label class="form-label-genz">Kode Anggota</label>
          <input type="text" class="form-control-genz" value="<?= $generated_code ?>" readonly style="background: var(--bg-page); font-weight: 700; color: var(--baby-blue-deep);">
        </div>

        <!-- Nama Lengkap -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nama Lengkap <span class="required">*</span></label>
          <input type="text" name="full_name" class="form-control-genz" placeholder="Contoh: Salsa Amanda" value="<?= htmlspecialchars($full_name) ?>" required>
        </div>

        <!-- Username -->
        <div class="form-group-genz">
          <label class="form-label-genz">Username / Panggilan</label>
          <div class="input-with-icon">
            <i class="fas fa-at"></i>
            <input type="text" name="username" class="form-control-genz" placeholder="salsa_m" value="<?= htmlspecialchars($username) ?>">
          </div>
        </div>

        <!-- Nomor HP / WhatsApp -->
        <div class="form-group-genz">
          <label class="form-label-genz">Nomor WhatsApp/HP <span class="required">*</span></label>
          <div class="input-with-icon">
            <i class="fab fa-whatsapp"></i>
            <input type="text" name="phone" class="form-control-genz" placeholder="081234567890" value="<?= htmlspecialchars($phone) ?>" required>
          </div>
        </div>

        <!-- Email -->
        <div class="form-group-genz">
          <label class="form-label-genz">Alamat Email</label>
          <div class="input-with-icon">
            <i class="far fa-envelope"></i>
            <input type="email" name="email" class="form-control-genz" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>">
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
          <label class="form-label-genz">Foto Profil (Opsional)</label>
          <input type="file" name="photo" class="form-control-genz" accept="image/jpeg,image/png,image/webp">
          <small style="color: var(--slate-light); font-size: 11px;">Maksimal 2 MB (JPG, PNG, WEBP)</small>
        </div>
      </div>

      <!-- Alamat Lengkap -->
      <div class="form-group-genz">
        <label class="form-label-genz">Alamat Domisili</label>
        <textarea name="address" class="form-control-genz" placeholder="Alamat lengkap tempat tinggal..."><?= htmlspecialchars($address) ?></textarea>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; border-top: 1px solid var(--border-soft); padding-top: 20px;">
        <a href="<?= base_url('members/index.php') ?>" class="btn-genz btn-outline-genz">Batal</a>
        <button type="submit" class="btn-genz btn-primary-genz">
          <i class="fas fa-save"></i> Simpan Anggota
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
