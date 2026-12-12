<?php
/**
 * Login Page
 * Modern, Clean & Gen Z-friendly
 */
$allow_unauthenticated = true;
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header('Location: ' . base_url('dashboard/index.php'));
    exit;
}

$error = '';
$username_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = trim($_POST['username'] ?? '');
    $password_input = $_POST['password'] ?? '';

    if (empty($username_input) || empty($password_input)) {
        $error = 'Username/email dan password wajib diisi!';
    } else {
        $db = get_db();
        // Allow login using username OR email
        $stmt = $db->prepare("SELECT * FROM users WHERE username = :u OR email = :e LIMIT 1");
        $stmt->execute([':u' => $username_input, ':e' => $username_input]);
        $user = $stmt->fetch();

        if ($user && password_verify($password_input, $user['password'])) {
            // Password match! Setup session
            $_SESSION['user'] = [
                'id'       => $user['id'],
                'username' => $user['username'],
                'name'     => $user['name'],
                'email'    => $user['email'],
                'role'     => $user['role'],
                'avatar'   => $user['avatar']
            ];

            log_activity('Login', 'User ' . $user['name'] . ' berhasil login.', $user['id']);
            set_flash('success', 'Selamat datang kembali, ' . htmlspecialchars($user['name']) . '! 👋');
            header('Location: ' . base_url('dashboard/index.php'));
            exit;
        } else {
            $error = 'Username, email, atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - <?= APP_NAME ?></title>
  <meta name="description" content="Login ke Sistem Manajemen Arisan Gen Z">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="login-body">

  <!-- Soft Decorative Blobs -->
  <div class="login-blob-1"></div>
  <div class="login-blob-2"></div>

  <div class="login-card">
    <div class="login-brand">
      <div class="login-logo">
        <i class="fas fa-gift"></i>
      </div>
      <h1><?= APP_NAME ?></h1>
      <p>Welcome back! Let's keep the arisan going 💙</p>
    </div>

    <!-- Error / Flash Message -->
    <?php if ($error): ?>
      <div class="alert-genz alert-danger-genz">
        <i class="fas fa-exclamation-circle"></i>
        <div><?= htmlspecialchars($error) ?></div>
      </div>
    <?php endif; ?>

    <?php $flash = get_flash(); if ($flash): ?>
      <div class="alert-genz alert-<?= htmlspecialchars($flash['type']) ?>-genz">
        <i class="fas fa-info-circle"></i>
        <div><?= htmlspecialchars($flash['message']) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group-genz">
        <label class="form-label-genz" for="username">Username atau Email</label>
        <div class="input-with-icon">
          <i class="fas fa-user"></i>
          <input type="text" id="username" name="username" class="form-control-genz" placeholder="Masukkan username / email" value="<?= htmlspecialchars($username_input) ?>" required autofocus>
        </div>
      </div>

      <div class="form-group-genz">
        <label class="form-label-genz" for="password">Password</label>
        <div class="input-with-icon" style="position: relative;">
          <i class="fas fa-lock"></i>
          <input type="password" id="password" name="password" class="form-control-genz" placeholder="••••••••" style="padding-right: 44px;" required>
          <button type="button" class="toggle-password-btn" data-target="password" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--slate-light); cursor: pointer; padding: 4px;" title="Lihat Password">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; font-size: 13px;">
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--navy-muted);">
          <input type="checkbox" name="remember" style="accent-color: var(--baby-blue); width: 16px; height: 16px; cursor: pointer;">
          Ingat Saya
        </label>
        <a href="#" onclick="alert('Silakan hubungi administrator untuk mereset akun.'); return false;" style="font-size: 12.5px; color: var(--baby-blue-deep); font-weight: 600;">Lupa Password?</a>
      </div>

      <button type="submit" class="btn-genz btn-primary-genz" style="width: 100%; padding: 13px; font-size: 15px; border-radius: var(--radius-md);">
        <i class="fas fa-right-to-bracket"></i> Masuk Sekarang
      </button>
    </form>

    <!-- Quick Demo Access Helper -->
    <div style="margin-top: 26px; padding: 14px; background: var(--baby-blue-soft); border: 1px dashed var(--baby-blue-border); border-radius: var(--radius-md); font-size: 12px; text-align: center; color: var(--navy-muted);">
      <div style="font-weight: 700; color: var(--baby-blue-deep); margin-bottom: 4px;">⚡ Demo Login Akses:</div>
      <div>Username: <strong style="color: var(--dark-navy);">uza</strong> atau <strong style="color: var(--dark-navy);">admin</strong></div>
      <div>Password: <strong style="color: var(--dark-navy);">admin123</strong></div>
    </div>
  </div>

  <script src="<?= base_url('assets/js/main.js') ?>"></script>
</body>
</html>
