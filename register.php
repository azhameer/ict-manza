<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (ict_is_logged_in()) {
    ict_redirect('app/index.php');
}

$settings = ict_get_settings();
$error = '';

// Daftar 42 kelas resmi sesuai format https://app.ictmanza.my.id/registrasi
$kelasOptions = [];
foreach (['X', 'XI', 'XII'] as $tingkat) {
    for ($n = 1; $n <= 14; $n++) {
        $kelasOptions[] = $tingkat . '-' . $n;
    }
}

$minatOptions = [
    ['value' => 'Aplikasi AI',   'icon' => 'bx-brain',    'desc' => 'Eksplorasi AI, prompting, & produktivitas'],
    ['value' => 'Coding',        'icon' => 'bx-code-alt', 'desc' => 'Web development, logika, & algoritma'],
    ['value' => 'Microsoft App', 'icon' => 'bx-desktop',  'desc' => 'Word, Excel, & PowerPoint kreatif'],
    ['value' => 'Multimedia',    'icon' => 'bx-palette',  'desc' => 'Desain grafis, foto, & editing video'],
];

$form = [
    'nama'        => '',
    'kelas'       => '',
    'email'       => '',
    'nohp'        => '',
    'minat'       => [],
    'alasan_join' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $form['kelas'] = trim((string) ($_POST['kelas'] ?? ''));
    $form['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $form['nohp'] = preg_replace('/[^0-9+]/', '', trim((string) ($_POST['nohp'] ?? ''))) ?? '';
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirmPassword'] ?? '');
    $rawMinat = $_POST['minat'] ?? [];
    $form['minat'] = is_array($rawMinat) ? array_values(array_filter(array_map('trim', $rawMinat))) : [];
    $form['alasan_join'] = trim((string) ($_POST['alasan_join'] ?? ''));
    $csrf = $_POST['csrf_token'] ?? null;

    if (!ict_verify_csrf($csrf)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif ($form['nama'] === '' || $form['kelas'] === '' || $form['email'] === '' || $form['nohp'] === '') {
        $error = 'Nama Lengkap, Kelas, Gmail, dan No HP wajib dilengkapi.';
    } elseif (!in_array($form['kelas'], $kelasOptions, true)) {
        $error = 'Silakan pilih kelas yang tersedia (X-1 sampai XII-14).';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format Gmail tidak valid.';
    } elseif (strlen(preg_replace('/\D/', '', $form['nohp']) ?? '') < 9) {
        $error = 'Nomor HP tidak valid (minimal 9 digit).';
    } elseif ($password === '') {
        $error = 'Password wajib diisi.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak sama dengan password.';
    } else {
        // Buat username unik otomatis dari email atau nama
        $baseUser = strtolower(preg_replace('/[^a-z0-9]/', '', explode('@', $form['email'])[0]) ?? 'anggota');
        if (strlen($baseUser) < 3) {
            $baseUser = 'ict' . $baseUser;
        }
        $username = substr($baseUser, 0, 24);
        $initials = ict_initials($form['nama']);
        $minatText = implode(', ', $form['minat']);
        $avatarUrl = null;

        if (!empty($_FILES['profile_photo']['tmp_name'])) {
            $avatarUrl = ict_handle_image_upload($_FILES['profile_photo'], 'avatar');
        }

        $pdo = ict_db();
        if ($pdo) {
            try {
                $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $check->execute([':email' => $form['email']]);
                if ($check->fetch()) {
                    $error = 'Gmail ini sudah terdaftar. Silakan login atau gunakan akun lain.';
                } else {
                    // Pastikan username unik
                    $uCheck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
                    $suffix = 0;
                    $candidate = $username;
                    do {
                        $uCheck->execute([':u' => $candidate]);
                        if ((int) $uCheck->fetchColumn() > 0) {
                            $suffix++;
                            $candidate = substr($username, 0, 20) . $suffix;
                        } else {
                            break;
                        }
                    } while ($suffix < 99);
                    $username = $candidate;

                    $stmt = $pdo->prepare(
                        'INSERT INTO users (full_name, username, email, nohp, kelas, minat, alasan_join, avatar_url, password_hash, role, avatar_initials)
                         VALUES (:full_name, :username, :email, :nohp, :kelas, :minat, :alasan, :avatar, :password_hash, "member", :initials)'
                    );
                    $stmt->execute([
                        ':full_name'     => $form['nama'],
                        ':username'      => $username,
                        ':email'         => $form['email'],
                        ':nohp'          => $form['nohp'],
                        ':kelas'         => $form['kelas'],
                        ':minat'         => $minatText !== '' ? $minatText : null,
                        ':alasan'        => $form['alasan_join'] !== '' ? $form['alasan_join'] : null,
                        ':avatar'        => $avatarUrl,
                        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        ':initials'      => $initials,
                    ]);

                    $newUser = [
                        'id'              => (int) $pdo->lastInsertId(),
                        'full_name'       => $form['nama'],
                        'username'        => $username,
                        'email'           => $form['email'],
                        'nohp'            => $form['nohp'],
                        'kelas'           => $form['kelas'],
                        'role'            => 'member',
                        'avatar_initials' => $initials,
                    ];

                    ict_login_user($newUser);
                    ict_flash_set('success', 'Pendaftaran berhasil! Selamat bergabung di ICT MANZA.');
                    ict_redirect('app/index.php');
                }
            } catch (Throwable $e) {
                $error = 'Gagal menyimpan pendaftaran. Pastikan skema database/database.sql terbaru sudah diimpor.';
            }
        } else {
            // Mode pratinjau tanpa MySQL
            $demoUser = [
                'id'              => random_int(100, 999),
                'full_name'       => $form['nama'],
                'username'        => $username,
                'email'           => $form['email'],
                'nohp'            => $form['nohp'],
                'kelas'           => $form['kelas'],
                'minat'           => $minatText,
                'alasan_join'     => $form['alasan_join'],
                'role'            => 'member',
                'avatar_initials' => $initials,
            ];
            ict_login_user($demoUser);
            ict_flash_set('info', 'Akun dibuat pada mode pratinjau (hubungkan MySQL untuk penyimpanan permanen).');
            ict_redirect('app/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($settings['site_name']) ?> | Registrasi Anggota</title>
  <link rel="icon" type="image/png" href="assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page reg-page">
  <canvas id="hero3dCanvas" aria-hidden="true" style="opacity:0.3;"></canvas>

  <div class="reg-shell">
    <!-- Topbar Registrasi (sesuai format ictmanza.my.id) -->
    <div class="reg-topbar">
      <a href="index.php" class="brand-mark" aria-label="Kembali ke website utama ICT MANZA">
        <img src="assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img sm">
        <span class="reg-brand-text">
          <strong><?= e($settings['site_name']) ?></strong>
          <small>Registrasi Anggota</small>
        </span>
      </a>

      <a href="login.php" class="btn btn-outline btn-sm" aria-label="Login dengan akun yang sudah ada">
        Sudah punya akun
      </a>
    </div>

    <div class="auth-card reg-card">
      <div class="reg-head-row">
        <div>
          <div class="section-eyebrow" style="margin-bottom:0.4rem;">MULAI JADI BAGIAN ICT</div>
          <h1 class="reg-title">Buat akunmu.</h1>
          <p class="reg-subtitle">Selesaikan 5 langkah singkat. Foto profil bisa dilewati dan ditambahkan nanti.</p>
        </div>
        <span class="reg-step-pill" id="stepCounterPill">Langkah 1 dari 5</span>
      </div>

      <div class="reg-guide-box">
        <div class="reg-guide-title">
          <i class="bx bx-compass" aria-hidden="true"></i>
          <span>Panduan singkat</span>
        </div>
        <p>Buat akun, cek grup WhatsApp, pilih minat, lalu ceritakan alasan kamu join ICT.</p>
      </div>

      <!-- Progress Bar 5 Segmen -->
      <div class="reg-progress-bars" aria-hidden="true">
        <span class="reg-bar active" data-bar="0"></span>
        <span class="reg-bar" data-bar="1"></span>
        <span class="reg-bar" data-bar="2"></span>
        <span class="reg-bar" data-bar="3"></span>
        <span class="reg-bar" data-bar="4"></span>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" id="serverError"><?= e($error) ?></div>
      <?php endif; ?>
      <div class="alert alert-error" id="wizardError" style="display:none;"></div>

      <form id="register-wizard" method="post" action="register.php" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
        <input type="hidden" name="register" value="1">
        <input type="hidden" name="profile_skipped" id="profile-skipped" value="0">

        <!-- LANGKAH 1: Buat akun kamu -->
        <section class="reg-step-pane active" data-step="0">
          <div class="reg-step-banner">
            <span class="reg-step-label">LANGKAH 1</span>
            <h2>Buat akun kamu</h2>
            <p>Password bebas, yang penting kamu ingat dan konfirmasinya sama.</p>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="nama">Nama Lengkap</label>
              <div class="input-icon-wrap">
                <input
                  type="text"
                  id="nama"
                  name="nama"
                  class="form-control has-right-btn"
                  placeholder="Anton Wibowo"
                  autocomplete="name"
                  value="<?= e($form['nama']) ?>"
                  required
                >
                <span class="input-badge-icon" aria-hidden="true"><i class="bx bx-user"></i></span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="kelas">Kelas</label>
              <div class="input-icon-wrap">
                <span class="input-left-icon" aria-hidden="true"><i class="bx bx-id-card"></i></span>
                <select id="kelas" name="kelas" class="form-control has-left-icon" required>
                  <option value="">Pilih kelas</option>
                  <?php foreach ($kelasOptions as $k): ?>
                    <option value="<?= e($k) ?>" <?= $form['kelas'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="email">Gmail</label>
              <div class="input-icon-wrap">
                <input
                  type="email"
                  id="email"
                  name="email"
                  class="form-control has-right-btn"
                  placeholder="nama@gmail.com"
                  autocomplete="email"
                  autocapitalize="none"
                  spellcheck="false"
                  value="<?= e($form['email']) ?>"
                  required
                >
                <span class="input-badge-icon cyan" aria-hidden="true"><i class="bx bx-envelope"></i></span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="nohp">No HP</label>
              <div class="input-icon-wrap">
                <input
                  type="tel"
                  id="nohp"
                  name="nohp"
                  class="form-control has-right-btn"
                  placeholder="081234567890"
                  autocomplete="tel"
                  inputmode="numeric"
                  value="<?= e($form['nohp']) ?>"
                  required
                >
                <span class="input-badge-icon green" aria-hidden="true"><i class="bx bx-phone-call"></i></span>
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="password">Password</label>
              <div class="input-icon-wrap">
                <input
                  type="password"
                  id="password"
                  name="password"
                  class="form-control has-right-btn"
                  placeholder="Masukkan password"
                  autocomplete="new-password"
                  required
                >
                <button
                  type="button"
                  class="input-eye-btn"
                  data-toggle-password="password"
                  aria-label="Tampilkan password"
                >
                  <i class="bx bx-show" aria-hidden="true"></i>
                </button>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="confirmPassword">Konfirmasi Password</label>
              <div class="input-icon-wrap">
                <input
                  type="password"
                  id="confirmPassword"
                  name="confirmPassword"
                  class="form-control has-right-btn"
                  placeholder="Ulangi password"
                  autocomplete="new-password"
                  required
                >
                <button
                  type="button"
                  class="input-eye-btn"
                  data-toggle-password="confirmPassword"
                  aria-label="Tampilkan konfirmasi password"
                >
                  <i class="bx bx-show" aria-hidden="true"></i>
                </button>
              </div>
            </div>
          </div>
        </section>

        <!-- LANGKAH 2: Foto Profil (Opsional / Bisa Dilewati) -->
        <section class="reg-step-pane" data-step="1">
          <div class="reg-step-banner">
            <span class="reg-step-label">LANGKAH 2</span>
            <h2>Foto profil (opsional)</h2>
            <p>Kamu boleh melewati langkah ini dan menambahkan foto profil nanti di menu Akun.</p>
          </div>

          <div class="reg-avatar-upload">
            <div class="reg-avatar-preview" id="avatarPreview">
              <i class="bx bx-user" aria-hidden="true"></i>
            </div>
            <div>
              <label for="profile_photo" class="btn btn-outline btn-sm" style="cursor:pointer;">
                <i class="bx bx-upload"></i>
                <span>Pilih Foto</span>
              </label>
              <input type="file" id="profile_photo" name="profile_photo" accept="image/*" style="display:none;">
              <p style="font-size:0.8rem;color:var(--text-muted);margin-top:0.5rem;">Format JPG, PNG, atau WEBP. Maksimal 4 MB.</p>
            </div>
          </div>
        </section>

        <!-- LANGKAH 3: Cek Grup WhatsApp -->
        <section class="reg-step-pane" data-step="2">
          <div class="reg-step-banner">
            <span class="reg-step-label">LANGKAH 3</span>
            <h2>Grup WhatsApp Anggota</h2>
            <p>Informasi jadwal pertemuan, materi, dan pengumuman rutin dibagikan melalui grup WhatsApp resmi ICT MANZA.</p>
          </div>

          <label class="reg-wa-card">
            <input type="checkbox" id="waConfirm" checked>
            <div>
              <strong><i class="bx bxl-whatsapp" style="color:#22C55E;"></i> Saya siap bergabung di Grup WhatsApp ICT MANZA</strong>
              <p>Tautan grup WhatsApp akan diberikan oleh pengurus setelah pendaftaran selesai.</p>
            </div>
          </label>
        </section>

        <!-- LANGKAH 4: Pilih Minat -->
        <section class="reg-step-pane" data-step="3">
          <div class="reg-step-banner">
            <span class="reg-step-label">LANGKAH 4</span>
            <h2>Pilih minat belajarmu</h2>
            <p>Pilih satu atau lebih bidang teknologi yang paling ingin kamu pelajari.</p>
          </div>

          <div class="reg-minat-grid">
            <?php foreach ($minatOptions as $opt): ?>
              <?php $checked = in_array($opt['value'], $form['minat'], true); ?>
              <label class="reg-minat-card <?= $checked ? 'selected' : '' ?>">
                <input type="checkbox" name="minat[]" value="<?= e($opt['value']) ?>" <?= $checked ? 'checked' : '' ?>>
                <span class="reg-minat-icon"><i class="bx <?= e($opt['icon']) ?>" aria-hidden="true"></i></span>
                <strong><?= e($opt['value']) ?></strong>
                <small><?= e($opt['desc']) ?></small>
              </label>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- LANGKAH 5: Alasan Bergabung -->
        <section class="reg-step-pane" data-step="4">
          <div class="reg-step-banner">
            <span class="reg-step-label">LANGKAH 5</span>
            <h2>Ceritakan alasan kamu join ICT</h2>
            <p>Tuliskan secara singkat harapan atau hal yang ingin kamu kembangkan bersama ICT MANZA.</p>
          </div>

          <div class="form-group">
            <label class="form-label" for="alasan_join">Alasan Bergabung</label>
            <textarea
              id="alasan_join"
              name="alasan_join"
              class="form-control"
              placeholder="Contoh: Saya ingin belajar membuat website, memanfaatkan AI untuk belajar, dan menambah teman baru..."
              rows="4"
            ><?= e($form['alasan_join']) ?></textarea>
          </div>
        </section>

        <!-- Tombol Navigasi Wizard -->
        <div class="reg-nav-actions">
          <button type="button" class="btn btn-outline" id="reg-prev" style="display:none;">
            <i class="bx bx-left-arrow-alt"></i>
            <span>Kembali</span>
          </button>
          <button type="button" class="btn btn-outline" id="reg-skip" style="display:none;">
            Lewati
          </button>
          <button type="button" class="btn btn-primary reg-next-btn" id="reg-next">
            Lanjut
          </button>
          <button type="submit" class="btn btn-primary reg-next-btn" id="reg-submit" style="display:none;">
            Selesaikan Pendaftaran
          </button>
        </div>
      </form>

      <div class="auth-footer">
        Sudah punya akun? <a href="login.php">Login</a>
      </div>
    </div>
  </div>

  <script src="assets/js/hero3d.js"></script>
  <script src="assets/js/custom-select.js"></script>
  <script>
    (function () {
      // Toggle lihat/sembunyikan password
      document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-toggle-password');
          const input = document.getElementById(id);
          if (!input) return;
          const show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          const icon = btn.querySelector('i');
          if (icon) icon.className = show ? 'bx bx-hide' : 'bx bx-show';
          btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
      });

      // Preview foto profil opsional
      const photoInput = document.getElementById('profile_photo');
      const preview = document.getElementById('avatarPreview');
      if (photoInput && preview) {
        photoInput.addEventListener('change', () => {
          const file = photoInput.files && photoInput.files[0];
          if (!file) return;
          const reader = new FileReader();
          reader.onload = (e) => {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Pratinjau foto">';
            document.getElementById('profile-skipped').value = '0';
          };
          reader.readAsDataURL(file);
        });
      }

      // Highlight kartu minat
      document.querySelectorAll('.reg-minat-card input').forEach((cb) => {
        cb.addEventListener('change', () => {
          cb.closest('.reg-minat-card')?.classList.toggle('selected', cb.checked);
        });
      });

      // Navigasi 5 Langkah Wizard
      const panes = Array.from(document.querySelectorAll('.reg-step-pane'));
      const bars = Array.from(document.querySelectorAll('.reg-bar'));
      const pill = document.getElementById('stepCounterPill');
      const prevBtn = document.getElementById('reg-prev');
      const skipBtn = document.getElementById('reg-skip');
      const nextBtn = document.getElementById('reg-next');
      const submitBtn = document.getElementById('reg-submit');
      const errBox = document.getElementById('wizardError');
      let current = 0;

      function showError(msg) {
        if (!errBox) return;
        if (!msg) {
          errBox.style.display = 'none';
          errBox.textContent = '';
          return;
        }
        errBox.textContent = msg;
        errBox.style.display = 'block';
      }

      function renderStep(idx) {
        current = idx;
        panes.forEach((p, i) => p.classList.toggle('active', i === current));
        bars.forEach((b, i) => b.classList.toggle('active', i <= current));
        if (pill) pill.textContent = 'Langkah ' + (current + 1) + ' dari ' + panes.length;
        prevBtn.style.display = current > 0 ? 'inline-flex' : 'none';
        skipBtn.style.display = current === 1 ? 'inline-flex' : 'none';
        nextBtn.style.display = current < panes.length - 1 ? 'inline-flex' : 'none';
        submitBtn.style.display = current === panes.length - 1 ? 'inline-flex' : 'none';
        showError('');
      }

      function validateStep(idx) {
        if (idx === 0) {
          const nama = document.getElementById('nama').value.trim();
          const kelas = document.getElementById('kelas').value.trim();
          const email = document.getElementById('email').value.trim();
          const nohp = document.getElementById('nohp').value.replace(/\D/g, '');
          const pass = document.getElementById('password').value;
          const conf = document.getElementById('confirmPassword').value;

          if (!nama || !kelas || !email || !nohp) {
            showError('Lengkapi Nama Lengkap, Kelas, Gmail, dan No HP terlebih dahulu.');
            return false;
          }
          if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showError('Format Gmail tidak valid.');
            return false;
          }
          if (nohp.length < 9) {
            showError('Nomor HP minimal 9 digit.');
            return false;
          }
          if (!pass) {
            showError('Password wajib diisi.');
            return false;
          }
          if (pass !== conf) {
            showError('Konfirmasi password tidak sama dengan password.');
            return false;
          }
        }
        return true;
      }

      nextBtn.addEventListener('click', () => {
        if (!validateStep(current)) return;
        if (current < panes.length - 1) renderStep(current + 1);
      });

      prevBtn.addEventListener('click', () => {
        if (current > 0) renderStep(current - 1);
      });

      skipBtn.addEventListener('click', () => {
        document.getElementById('profile-skipped').value = '1';
        renderStep(2);
      });

      renderStep(0);
    })();
  </script>
</body>
</html>
