<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (ict_is_logged_in()) {
    ict_redirect('app/index.php');
}

$settings = ict_get_settings();
$error = '';
$identifier = '';

$maxAttempts = 5;
$lockoutSeconds = 180;
$lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);
if ($lockUntil > time() + $lockoutSeconds) {
    $lockUntil = time() + $lockoutSeconds;
    $_SESSION['login_lock_until'] = $lockUntil;
}
$rateLimited = $lockUntil > time();
if ($rateLimited) {
    $mins = (int) ceil(($lockUntil - time()) / 60);
    $error = "Terlalu banyak percobaan login. Coba lagi dalam {$mins} menit.";
}

if (!$rateLimited && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;

    if (!ict_verify_csrf($csrf)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Email/username dan kata sandi wajib diisi.';
    } else {
        $pdo = ict_db();

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT * FROM users WHERE email = :id1 OR username = :id2 LIMIT 1'
                );
                $stmt->execute([':id1' => $identifier, ':id2' => $identifier]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if (!empty($user['is_banned'])) {
                        $error = 'Akun ini sedang dibatasi sementara. Silakan hubungi pengurus inti.';
                    } else {
                        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until'], $user['password_hash']);
                        session_regenerate_id(true);
                        $user['role'] = ict_normalize_role($user['role'] ?? 'member');
                        try {
                            $upd = $pdo->prepare('UPDATE users SET last_activity = NOW() WHERE id = :id');
                            $upd->execute([':id' => $user['id']]);
                        } catch (Throwable $e) {
                            // Lewati jika kolom belum tersedia
                        }
                        ict_login_user($user);
                        ict_log_activity((int) $user['id'], 'auth_login', 'user', (int) $user['id'], 'Login berhasil: ' . $user['full_name']);
                        ict_flash_set('success', 'Selamat datang kembali, ' . $user['full_name'] . '!');
                        ict_redirect('app/index.php');
                    }
                } else {
                    $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
                    $_SESSION['login_attempts'] = $attempts;
                    if ($attempts >= $maxAttempts) {
                        $_SESSION['login_lock_until'] = time() + $lockoutSeconds;
                        $error = 'Terlalu banyak percobaan gagal. Silakan coba lagi dalam 3 menit.';
                    } else {
                        $error = 'Email/username atau kata sandi tidak sesuai.';
                    }
                }
            } catch (Throwable $e) {
                error_log('ICT MANZA login error: ' . $e->getMessage());
                $error = 'Terjadi kendala saat masuk. Silakan coba beberapa saat lagi.';
            }
        } else {
            // Mode pratinjau tanpa MySQL agar antarmuka tetap dapat diuji langsung
            $demoAccounts = [
                'admin@ictmanza.sch.id' => ['id' => 1, 'full_name' => 'Pengurus ICT MANZA', 'username' => 'admin', 'email' => 'admin@ictmanza.sch.id', 'kelas' => 'Pengurus', 'role' => 'admin', 'avatar_initials' => 'AD', 'pass' => 'AdminManza2026!'],
                'admin'                 => ['id' => 1, 'full_name' => 'Pengurus ICT MANZA', 'username' => 'admin', 'email' => 'admin@ictmanza.sch.id', 'kelas' => 'Pengurus', 'role' => 'admin', 'avatar_initials' => 'AD', 'pass' => 'AdminManza2026!'],
                'siswa@ictmanza.sch.id' => ['id' => 2, 'full_name' => 'Siswa Anggota', 'username' => 'siswa', 'email' => 'siswa@ictmanza.sch.id', 'kelas' => 'XI IPA 1', 'role' => 'member', 'avatar_initials' => 'SA', 'pass' => 'SiswaManza2026!'],
                'siswa'                 => ['id' => 2, 'full_name' => 'Siswa Anggota', 'username' => 'siswa', 'email' => 'siswa@ictmanza.sch.id', 'kelas' => 'XI IPA 1', 'role' => 'member', 'avatar_initials' => 'SA', 'pass' => 'SiswaManza2026!'],
            ];

            $key = strtolower($identifier);
            if (isset($demoAccounts[$key]) && hash_equals($demoAccounts[$key]['pass'], $password)) {
                $demoUser = $demoAccounts[$key];
                unset($demoUser['pass']);
                ict_login_user($demoUser);
                ict_flash_set('info', 'Mode pratinjau aktif (database MySQL belum terhubung).');
                ict_redirect('app/index.php');
            } else {
                $error = 'Email/username atau kata sandi tidak sesuai (mode pratinjau tanpa DB).';
            }
        }
    }
}

$flash = ict_flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($settings['site_name']) ?> | Login</title>
  <link rel="icon" type="image/png" href="assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
  <canvas id="hero3dCanvas" aria-hidden="true" style="opacity:0.35;"></canvas>

  <div class="auth-wrapper">
    <a href="index.php" class="auth-back-link">
      ← Kembali ke Beranda
    </a>

    <div class="auth-card">
      <div class="auth-header">
        <img src="assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img lg">
        <h1>Masuk ke <?= e($settings['site_name']) ?></h1>
        <p>Lanjutkan belajar AI, Coding, dan Microsoft App bersama teman-teman MAN 1 Banyumas.</p>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')) ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" autocomplete="on" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">

        <div class="form-group">
          <label class="form-label" for="identifier">Email atau Username</label>
          <input
            type="text"
            id="identifier"
            name="identifier"
            class="form-control"
            placeholder="contoh: siswa@ictmanza.sch.id"
            value="<?= e($identifier) ?>"
            required
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Kata Sandi</label>
          <div class="input-icon-wrap">
            <input
              type="password"
              id="password"
              name="password"
              class="form-control has-right-btn"
              placeholder="Masukkan kata sandi"
              required
            >
            <button
              type="button"
              class="input-eye-btn"
              id="togglePassword"
              aria-label="Tampilkan password"
              aria-pressed="false"
            >
              <i class="bx bx-show" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
          Masuk Sekarang
        </button>
      </form>

      <div class="auth-footer">
        Belum memiliki akun anggota? <a href="register.php">Daftar Sekarang</a>
      </div>

      <div class="auth-demo-box">
        <strong>Akun Default:</strong><br>
        Admin: <code>admin@ictmanza.sch.id</code> / <code>AdminManza2026!</code><br>
        Siswa: <code>siswa@ictmanza.sch.id</code> / <code>SiswaManza2026!</code>
      </div>
    </div>
  </div>

  <script src="assets/js/hero3d.js"></script>
  <script>
    (function () {
      const btn = document.getElementById('togglePassword');
      const input = document.getElementById('password');
      if (!btn || !input) return;
      btn.addEventListener('click', () => {
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        btn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
        btn.setAttribute('aria-label', isPass ? 'Sembunyikan password' : 'Tampilkan password');
        const icon = btn.querySelector('i');
        if (icon) {
          icon.className = isPass ? 'bx bx-hide' : 'bx bx-show';
        }
      });
    })();
  </script>
</body>
</html>
