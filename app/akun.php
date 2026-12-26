<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Akun';
$activeMenu = 'akun';
$initials = $currentUser['avatar_initials'] ?: ict_initials($currentUser['full_name']);
$bannerColor = (string) ($currentUser['banner_color'] ?? 'ocean');
$bannerThemes = ict_banner_themes();
if (!isset($bannerThemes[$bannerColor])) {
    $bannerColor = 'ocean';
}
$bannerStyle = ict_banner_style($currentUser, '../');
$roleBadge = ict_role_label($currentUser);

$minatList = array_filter(array_map('trim', explode(',', (string) ($currentUser['minat'] ?? ''))));

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Profil &amp; Akun</h1>
    <p>Atur tampilan profil, foto banner, foto profil, informasi diri, serta keamanan akunmu.</p>
  </div>
</div>

<!-- Kartu Pratinjau Profil Lengkap (Banner + Foto Profil + Identitas + Bio) -->
<section class="profile-showcase-card" aria-label="Pratinjau Kartu Profil">
  <div class="profile-banner" id="bannerPreview" style="<?= $bannerStyle ?>">
    <label for="acc_banner_file" class="profile-banner-edit-btn" title="Ganti foto banner">
      <i class="bx bx-image-add" aria-hidden="true"></i>
      <span>Ganti Banner</span>
    </label>
  </div>

  <div class="profile-showcase-body">
    <div class="profile-avatar-row">
      <div class="profile-avatar-overlap" id="profileAvatarPreview">
        <?php if (!empty($currentUser['avatar_url'])): ?>
          <img src="../<?= e(ict_safe_url($currentUser['avatar_url'])) ?>" alt="<?= e($currentUser['full_name']) ?>" class="avatar-img-fit">
        <?php else: ?>
          <span><?= e($initials) ?></span>
        <?php endif; ?>
        <label for="acc_avatar_file" class="profile-avatar-edit-btn" title="Ganti foto profil" aria-label="Ganti foto profil">
          <i class="bx bx-camera" aria-hidden="true"></i>
        </label>
      </div>

      <div class="profile-role-badges">
        <span class="chip <?= ict_has_full_access($currentUser) ? 'chip-secondary' : 'chip-primary' ?>">
          <?= e($roleBadge) ?>
        </span>
      </div>
    </div>

    <div class="profile-identity-block">
      <h2><?= e($currentUser['full_name']) ?></h2>
      <p class="profile-bio-text">
        <?= !empty($currentUser['bio']) ? e($currentUser['bio']) : 'Belum ada bio singkat. Tambahkan bio melalui formulir di bawah agar profilmu lebih menarik.' ?>
      </p>
      <?php if (!empty($minatList)): ?>
        <div class="profile-minat-tags">
          <?php foreach ($minatList as $m): ?>
            <span class="chip chip-primary"><?= e($m) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="two-col-grid">
  <!-- Editor Profil, Foto Profil, & Foto Banner -->
  <section class="app-card">
    <h2 style="font-size:1.2rem;margin-bottom:1.15rem;">Edit Profil &amp; Tampilan</h2>
    <form method="post" action="actions/submit_action.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
      <input type="hidden" name="action" value="update_profile">
      <input type="hidden" name="redirect" value="../akun.php">

      <input type="file" id="acc_avatar_file" name="avatar_file" accept="image/*" style="display:none;">
      <input type="file" id="acc_banner_file" name="banner_file" accept="image/*" style="display:none;">

      <div class="form-group">
        <label class="form-label">Warna Latar Banner</label>
        <div class="banner-color-swatches" role="radiogroup" aria-label="Pilih warna banner">
          <?php foreach ($bannerThemes as $key => $grad): ?>
            <label class="banner-swatch <?= $bannerColor === $key ? 'active' : '' ?>" title="<?= e(ucfirst($key)) ?>">
              <input type="radio" name="banner_color" value="<?= e($key) ?>" data-gradient="<?= e($grad) ?>" <?= $bannerColor === $key ? 'checked' : '' ?>>
              <span style="background: <?= $grad ?>;"></span>
            </label>
          <?php endforeach; ?>
        </div>
        <small style="color:var(--text-muted);font-size:0.78rem;display:block;margin-top:0.35rem;">Pilih warna atau klik tombol <strong>Ganti Banner</strong> di atas untuk mengunggah gambar sendiri.</small>
      </div>

      <div class="form-group">
        <label class="form-label" for="acc_name">Nama Lengkap</label>
        <input type="text" id="acc_name" name="full_name" class="form-control" value="<?= e($currentUser['full_name']) ?>" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="acc_kelas">Kelas</label>
          <input type="text" id="acc_kelas" name="kelas" class="form-control" value="<?= e($currentUser['kelas'] ?? '') ?>" placeholder="contoh: XI-1" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="acc_nohp">No HP</label>
          <input type="tel" id="acc_nohp" name="nohp" class="form-control" value="<?= e($currentUser['nohp'] ?? '') ?>" placeholder="081234567890">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="acc_bio">Bio Singkat</label>
        <textarea id="acc_bio" name="bio" class="form-control" rows="3" maxlength="250" placeholder="Ceritakan sedikit tentang minat belajarmu..."><?= e($currentUser['bio'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="acc_email">Email Akun</label>
        <input type="email" id="acc_email" class="form-control" value="<?= e($currentUser['email']) ?>" disabled>
      </div>

      <div class="form-row" style="margin-bottom:1.15rem;">
        <label for="acc_avatar_file" class="btn btn-outline btn-sm" style="cursor:pointer;">
          <i class="bx bx-camera"></i>
          <span>Unggah Foto Profil</span>
        </label>
        <label for="acc_banner_file" class="btn btn-outline btn-sm" style="cursor:pointer;">
          <i class="bx bx-image-add"></i>
          <span>Unggah Foto Banner</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Simpan Perubahan Profil</button>
    </form>
  </section>

  <!-- Keamanan Kata Sandi -->
  <section class="app-card">
    <h2 style="font-size:1.2rem;margin-bottom:1.15rem;">Ganti Kata Sandi</h2>
    <form method="post" action="actions/submit_action.php">
      <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
      <input type="hidden" name="action" value="change_password">
      <input type="hidden" name="redirect" value="../akun.php">

      <div class="form-group">
        <label class="form-label" for="old_pass">Kata Sandi Lama</label>
        <div class="input-icon-wrap">
          <input type="password" id="old_pass" name="old_password" class="form-control has-right-btn" placeholder="Masukkan kata sandi saat ini" required>
          <button type="button" class="input-eye-btn" data-toggle-pass="old_pass" aria-label="Tampilkan kata sandi"><i class="bx bx-show"></i></button>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="new_pass">Kata Sandi Baru</label>
        <div class="input-icon-wrap">
          <input type="password" id="new_pass" name="new_password" class="form-control has-right-btn" placeholder="Minimal 6 karakter" required>
          <button type="button" class="input-eye-btn" data-toggle-pass="new_pass" aria-label="Tampilkan kata sandi"><i class="bx bx-show"></i></button>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm_pass">Ulangi Kata Sandi Baru</label>
        <div class="input-icon-wrap">
          <input type="password" id="confirm_pass" name="confirm_password" class="form-control has-right-btn" placeholder="Konfirmasi kata sandi baru" required>
          <button type="button" class="input-eye-btn" data-toggle-pass="confirm_pass" aria-label="Tampilkan kata sandi"><i class="bx bx-show"></i></button>
        </div>
      </div>

      <button type="submit" class="btn btn-outline btn-block">Perbarui Kata Sandi</button>
    </form>

    <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
      <span style="font-size:0.86rem;color:var(--text-secondary);">Akhiri sesi di perangkat ini?</span>
      <a href="../logout.php" class="btn btn-sm" style="background:rgba(244,63,94,0.16);color:#FDA4AF;border:1px solid rgba(244,63,94,0.35);">
        <?= ict_icon('logout', 16) ?>
        <span>Logout</span>
      </a>
    </div>
  </section>
</div>

<script>
(function () {
  // Live preview warna banner
  const banner = document.getElementById('bannerPreview');
  document.querySelectorAll('.banner-swatch input').forEach((radio) => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('.banner-swatch').forEach((s) => s.classList.remove('active'));
      radio.closest('.banner-swatch')?.classList.add('active');
      if (banner && radio.checked) {
        banner.style.backgroundImage = '';
        banner.style.background = radio.getAttribute('data-gradient') || '';
      }
    });
  });

  // Live preview upload foto profil
  const avInput = document.getElementById('acc_avatar_file');
  const avPrev = document.getElementById('profileAvatarPreview');
  if (avInput && avPrev) {
    avInput.addEventListener('change', () => {
      const f = avInput.files && avInput.files[0];
      if (!f) return;
      const r = new FileReader();
      r.onload = (e) => {
        let img = avPrev.querySelector('img');
        if (!img) {
          const span = avPrev.querySelector('span');
          if (span) span.remove();
          img = document.createElement('img');
          img.className = 'avatar-img-fit';
          avPrev.prepend(img);
        }
        img.src = e.target.result;
      };
      r.readAsDataURL(f);
    });
  }

  // Live preview upload foto banner
  const bnInput = document.getElementById('acc_banner_file');
  if (bnInput && banner) {
    bnInput.addEventListener('change', () => {
      const f = bnInput.files && bnInput.files[0];
      if (!f) return;
      const r = new FileReader();
      r.onload = (e) => {
        banner.style.backgroundImage = 'url(' + e.target.result + ')';
        banner.style.backgroundSize = 'cover';
        banner.style.backgroundPosition = 'center';
      };
      r.readAsDataURL(f);
    });
  }

  // Toggle lihat/sembunyikan kata sandi
  document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.getAttribute('data-toggle-pass'));
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const icon = btn.querySelector('i');
      if (icon) icon.className = show ? 'bx bx-hide' : 'bx bx-show';
    });
  });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
