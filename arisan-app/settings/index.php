<?php
/**
 * Settings & Account Management
 */
$page_title = 'Pengaturan Akun';
$current_page = 'settings';

require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$user_id = current_user()['id'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

$errors_profile = [];
$errors_password = [];

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($name)) $errors_profile[] = 'Nama lengkap wajib diisi.';
    if (empty($username)) $errors_profile[] = 'Username wajib diisi.';
    if (empty($email)) $errors_profile[] = 'Email wajib diisi.';

    // Check duplicate username or email
    if (empty($errors_profile)) {
        $stmt_check = $db->prepare("SELECT id FROM users WHERE (username = :u OR email = :e) AND id != :id");
        $stmt_check->execute([':u' => $username, ':e' => $email, ':id' => $user_id]);
        if ($stmt_check->fetch()) {
            $errors_profile[] = 'Username atau email sudah digunakan oleh akun lain.';
        }
    }

    if (empty($errors_profile)) {
        try {
            $stmt_up = $db->prepare("UPDATE users SET name = :name, username = :uname, email = :email WHERE id = :id");
            $stmt_up->execute([':name' => $name, ':uname' => $username, ':email' => $email, ':id' => $user_id]);

            // Update session
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['username'] = $username;
            $_SESSION['user']['email'] = $email;

            log_activity('Profile Updated', "User $name memperbarui profil.");
            set_flash('success', 'Profil berhasil diperbarui! ✨');
            header('Location: ' . base_url('settings/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors_profile[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($old_password) || empty($new_password)) {
        $errors_password[] = 'Semua kolom password wajib diisi.';
    } elseif (!password_verify($old_password, $user['password'])) {
        $errors_password[] = 'Password saat ini salah.';
    } elseif (strlen($new_password) < 6) {
        $errors_password[] = 'Password baru minimal 6 karakter.';
    } elseif ($new_password !== $confirm_password) {
        $errors_password[] = 'Konfirmasi password baru tidak cocok.';
    }

    if (empty($errors_password)) {
        try {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt_pw = $db->prepare("UPDATE users SET password = :p WHERE id = :id");
            $stmt_pw->execute([':p' => $hashed, ':id' => $user_id]);

            log_activity('Password Changed', "User {$user['name']} mengubah password akun.");
            set_flash('success', 'Password berhasil diubah! Gunakan password baru saat login berikutnya.');
            header('Location: ' . base_url('settings/index.php'));
            exit;
        } catch (PDOException $e) {
            $errors_password[] = 'Gagal memperbarui password: ' . $e->getMessage();
        }
    }
}
?>

<div style="max-width: 900px; margin: 0 auto;">
  
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
    
    <!-- Profil Pengguna -->
    <div class="card-genz">
      <div class="card-genz-header">
        <div>
          <div class="card-genz-title"><i class="fas fa-user-gear" style="color: var(--baby-blue-deep);"></i> Profil Akun</div>
          <div class="card-genz-subtitle">Informasi profil administrator</div>
        </div>
      </div>

      <?php if (!empty($errors_profile)): ?>
        <div class="alert-genz alert-danger-genz">
          <i class="fas fa-exclamation-triangle"></i>
          <div><?= implode('<br>', array_map('htmlspecialchars', $errors_profile)) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="action" value="update_profile">
        
        <div class="form-group-genz">
          <label class="form-label-genz">Nama Lengkap</label>
          <input type="text" name="name" class="form-control-genz" value="<?= htmlspecialchars($user['name']) ?>" required>
        </div>

        <div class="form-group-genz">
          <label class="form-label-genz">Username</label>
          <div class="input-with-icon">
            <i class="fas fa-at"></i>
            <input type="text" name="username" class="form-control-genz" value="<?= htmlspecialchars($user['username']) ?>" required>
          </div>
        </div>

        <div class="form-group-genz">
          <label class="form-label-genz">Email</label>
          <div class="input-with-icon">
            <i class="far fa-envelope"></i>
            <input type="email" name="email" class="form-control-genz" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
        </div>

        <div class="form-group-genz">
          <label class="form-label-genz">Hak Akses</label>
          <input type="text" class="form-control-genz" value="<?= ucfirst(htmlspecialchars($user['role'])) ?>" readonly style="background: var(--bg-page);">
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
          <button type="submit" class="btn-genz btn-primary-genz">
            <i class="fas fa-save"></i> Simpan Profil
          </button>
        </div>
      </form>
    </div>

    <!-- Ubah Password -->
    <div class="card-genz">
      <div class="card-genz-header">
        <div>
          <div class="card-genz-title"><i class="fas fa-key" style="color: #f59e0b;"></i> Keamanan & Password</div>
          <div class="card-genz-subtitle">Perbarui password akun kamu</div>
        </div>
      </div>

      <?php if (!empty($errors_password)): ?>
        <div class="alert-genz alert-danger-genz">
          <i class="fas fa-exclamation-triangle"></i>
          <div><?= implode('<br>', array_map('htmlspecialchars', $errors_password)) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="action" value="change_password">

        <div class="form-group-genz">
          <label class="form-label-genz">Password Saat Ini</label>
          <div class="input-with-icon" style="position: relative;">
            <i class="fas fa-lock"></i>
            <input type="password" id="old_pw" name="old_password" class="form-control-genz" placeholder="••••••••" required>
            <button type="button" class="toggle-password-btn" data-target="old_pw" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--slate-light); cursor: pointer;" title="Lihat Password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <div class="form-group-genz">
          <label class="form-label-genz">Password Baru</label>
          <div class="input-with-icon" style="position: relative;">
            <i class="fas fa-lock"></i>
            <input type="password" id="new_pw" name="new_password" class="form-control-genz" placeholder="Minimal 6 karakter" required>
            <button type="button" class="toggle-password-btn" data-target="new_pw" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--slate-light); cursor: pointer;" title="Lihat Password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <div class="form-group-genz">
          <label class="form-label-genz">Konfirmasi Password Baru</label>
          <div class="input-with-icon" style="position: relative;">
            <i class="fas fa-lock"></i>
            <input type="password" id="conf_pw" name="confirm_password" class="form-control-genz" placeholder="Ulangi password baru" required>
            <button type="button" class="toggle-password-btn" data-target="conf_pw" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--slate-light); cursor: pointer;" title="Lihat Password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
          <button type="submit" class="btn-genz btn-primary-genz">
            <i class="fas fa-shield-halved"></i> Perbarui Password
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- System Information Card -->
  <div class="card-genz" style="background: var(--baby-blue-soft); border-color: var(--baby-blue-border);">
    <div class="card-genz-header" style="margin-bottom: 12px;">
      <div class="card-genz-title"><i class="fas fa-circle-info" style="color: var(--baby-blue-deep);"></i> Informasi Lingkungan & Sistem</div>
      <span class="badge-genz badge-baby-blue"><?= APP_VERSION ?></span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; font-size: 13px;">
      <div>
        <span style="color: var(--slate-text);">Versi PHP:</span>
        <div style="font-weight: 700; color: var(--dark-navy);"><?= phpversion() ?> (Native PDO)</div>
      </div>
      <div>
        <span style="color: var(--slate-text);">Database Driver:</span>
        <div style="font-weight: 700; color: var(--dark-navy);">MySQL / MariaDB (db_arisan)</div>
      </div>
      <div>
        <span style="color: var(--slate-text);">Konsep Desain:</span>
        <div style="font-weight: 700; color: var(--baby-blue-deep);">Gen Z Modern (White + Baby Blue)</div>
      </div>
      <div>
        <span style="color: var(--slate-text);">Base URL Sistem:</span>
        <div style="font-weight: 700; color: var(--dark-navy); word-break: break-all;"><?= base_url() ?></div>
      </div>
    </div>
  </div>

</div>

<style>
@media (max-width: 800px) {
  div[style*="grid-template-columns: 1fr 1fr"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
