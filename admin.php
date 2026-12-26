<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser) {
    ict_flash_set('info', 'Silakan login sebagai Admin untuk membuka Panel Admin.');
    ict_redirect('login.php');
}
if (!ict_has_full_access($currentUser)) {
    ict_flash_set('error', 'Panel Admin hanya dapat diakses oleh Ketua, Wakil, Admin, atau Alumni.');
    ict_redirect('app/index.php');
}

$tab = (string) ($_GET['tab'] ?? 'hero');
$allowedTabs = ['hero', 'profil', 'developers', 'activities', 'faqs', 'pengumuman', 'pengguna', 'layanan', 'akses', 'sampah', 'aktivitas'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'hero';
}

$pdo = ict_db();

// Proses aksi POST Panel Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ict_verify_csrf($_POST['csrf_token'] ?? null)) {
        ict_flash_set('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        ict_redirect('admin.php?tab=' . $tab);
    }

    if (!$pdo) {
        ict_flash_set('info', 'Perubahan belum dapat disimpan sementara ini. Silakan coba kembali nanti.');
        ict_redirect('admin.php?tab=' . $tab);
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save_hero') {
            $keys = ['hero_badge', 'hero_title', 'hero_highlight', 'hero_subtitle'];
            $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach ($keys as $k) {
                $stmt->execute([':k' => $k, ':v' => trim((string) ($_POST[$k] ?? ''))]);
            }
            ict_flash_set('success', 'Pengaturan bagian utama berhasil diperbarui.');
        } elseif ($action === 'save_profil') {
            $keys = ['profile_eyebrow', 'profile_title', 'profile_description', 'profile_schedule', 'profile_location', 'profile_focus', 'profile_lab_image'];
            $uploaded = isset($_FILES['lab_image_file']) ? ict_handle_image_upload($_FILES['lab_image_file'], 'lab') : null;
            if ($uploaded) {
                $_POST['profile_lab_image'] = $uploaded;
            }
            $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach ($keys as $k) {
                $stmt->execute([':k' => $k, ':v' => trim((string) ($_POST[$k] ?? ''))]);
            }
            ict_flash_set('success', 'Profil & gambar laboratorium berhasil diperbarui.');
        } elseif ($action === 'save_developer') {
            $id = (int) ($_POST['id'] ?? 0);
            $year = trim((string) ($_POST['year'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));
            $roleLabel = trim((string) ($_POST['role_label'] ?? 'Pengembang'));
            $bio = trim((string) ($_POST['bio'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $photoUrl = trim((string) ($_POST['photo_url'] ?? 'assets/img/dev-2025.png'));

            $uploaded = isset($_FILES['photo_file']) ? ict_handle_image_upload($_FILES['photo_file'], 'dev') : null;
            if ($uploaded) {
                $photoUrl = $uploaded;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE developers SET year=:y, name=:n, role_label=:r, bio=:b, photo_url=:p, sort_order=:s WHERE id=:id');
                $stmt->execute([':y' => $year, ':n' => $name, ':r' => $roleLabel, ':b' => $bio, ':p' => $photoUrl, ':s' => $sortOrder, ':id' => $id]);
                ict_flash_set('success', 'Data roadmap developer berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO developers (year, name, role_label, bio, photo_url, sort_order) VALUES (:y, :n, :r, :b, :p, :s)');
                $stmt->execute([':y' => $year, ':n' => $name, ':r' => $roleLabel, ':b' => $bio, ':p' => $photoUrl, ':s' => $sortOrder]);
                ict_flash_set('success', 'Developer baru berhasil ditambahkan ke roadmap.');
            }
        } elseif ($action === 'save_activity') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'AI'));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $date = trim((string) ($_POST['event_date'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $imageUrl = trim((string) ($_POST['image_url'] ?? 'assets/img/activity-ai.svg'));

            $uploaded = isset($_FILES['image_file']) ? ict_handle_image_upload($_FILES['image_file'], 'keg') : null;
            if ($uploaded) {
                $imageUrl = $uploaded;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE activities SET title=:t, category=:c, description=:d, event_date=:ed, image_url=:img, sort_order=:s WHERE id=:id');
                $stmt->execute([':t' => $title, ':c' => $category, ':d' => $desc, ':ed' => $date, ':img' => $imageUrl, ':s' => $sortOrder, ':id' => $id]);
                ict_flash_set('success', 'Dokumentasi kegiatan berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO activities (title, category, description, event_date, image_url, sort_order) VALUES (:t, :c, :d, :ed, :img, :s)');
                $stmt->execute([':t' => $title, ':c' => $category, ':d' => $desc, ':ed' => $date, ':img' => $imageUrl, ':s' => $sortOrder]);
                ict_flash_set('success', 'Dokumentasi kegiatan baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_activity') {
            $stmt = $pdo->prepare('DELETE FROM activities WHERE id = :id');
            $stmt->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            ict_flash_set('success', 'Dokumentasi kegiatan berhasil dihapus.');
        } elseif ($action === 'save_faq') {
            $id = (int) ($_POST['id'] ?? 0);
            $q = trim((string) ($_POST['question'] ?? ''));
            $a = trim((string) ($_POST['answer'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE faqs SET question=:q, answer=:a, sort_order=:s WHERE id=:id');
                $stmt->execute([':q' => $q, ':a' => $a, ':s' => $sortOrder, ':id' => $id]);
                ict_flash_set('success', 'Pertanyaan umum berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO faqs (question, answer, sort_order) VALUES (:q, :a, :s)');
                $stmt->execute([':q' => $q, ':a' => $a, ':s' => $sortOrder]);
                ict_flash_set('success', 'Pertanyaan umum baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete_faq') {
            $stmt = $pdo->prepare('DELETE FROM faqs WHERE id = :id');
            $stmt->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            ict_flash_set('success', 'Pertanyaan umum berhasil dihapus.');
        } elseif ($action === 'save_announcement') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $body = trim((string) ($_POST['body'] ?? ''));
            $target = trim((string) ($_POST['target_roles'] ?? 'all'));
            $isPinned = !empty($_POST['is_pinned']) ? 1 : 0;
            if ($title === '' || $body === '') {
                ict_flash_set('error', 'Judul dan isi pengumuman wajib diisi.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO announcements (title, body, target_roles, is_pinned, is_active, created_by) VALUES (:t, :b, :tr, :p, 1, :cb)');
                $stmt->execute([':t' => $title, ':b' => $body, ':tr' => $target, ':p' => $isPinned, ':cb' => $currentUser['id']]);
                ict_log_activity((int) $currentUser['id'], 'announcement_create', 'announcements', (int) $pdo->lastInsertId(), 'Membuat pengumuman: ' . $title);
                ict_flash_set('success', 'Pengumuman berhasil dipublikasikan.');
            }
        } elseif ($action === 'toggle_announcement') {
            $id = (int) ($_POST['id'] ?? 0);
            $active = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE announcements SET is_active = :a, updated_at = NOW() WHERE id = :id')->execute([':a' => $active, ':id' => $id]);
            ict_flash_set('success', $active ? 'Pengumuman diaktifkan kembali.' : 'Pengumuman diarsipkan.');
        } elseif ($action === 'delete_announcement') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM announcements WHERE id = :id')->execute([':id' => $id]);
            ict_flash_set('success', 'Pengumuman dihapus.');
        } elseif ($action === 'create_user') {
            $name = trim((string) ($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $kelas = trim((string) ($_POST['kelas'] ?? 'X-1'));
            $nohp = preg_replace('/[^0-9+]/', '', trim((string) ($_POST['nohp'] ?? ''))) ?? '';
            $role = ict_normalize_role($_POST['role'] ?? 'member');
            $pass = (string) ($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                ict_flash_set('error', 'Lengkapi nama, email valid, dan kata sandi minimal 6 karakter.');
            } else {
                $unameBase = preg_replace('/[^a-z0-9]/', '', strtolower(explode('@', $email)[0])) ?: 'user';
                $uname = $unameBase . random_int(100, 999);
                $stmt = $pdo->prepare('INSERT INTO users (full_name, username, email, nohp, kelas, password_hash, role, avatar_initials) VALUES (:n, :u, :e, :hp, :k, :p, :r, :init)');
                $stmt->execute([
                    ':n' => $name, ':u' => $uname, ':e' => $email, ':hp' => $nohp !== '' ? $nohp : null,
                    ':k' => $kelas, ':p' => password_hash($pass, PASSWORD_DEFAULT), ':r' => $role, ':init' => ict_initials($name),
                ]);
                ict_log_activity((int) $currentUser['id'], 'user_create', 'users', (int) $pdo->lastInsertId(), 'Menambahkan akun: ' . $name . ' (' . $role . ')');
                ict_flash_set('success', 'Akun pengguna baru berhasil dibuat.');
            }
        } elseif ($action === 'update_user_role') {
            $id = (int) ($_POST['user_id'] ?? 0);
            $role = ict_normalize_role($_POST['role'] ?? 'member');
            $kelas = trim((string) ($_POST['kelas'] ?? ''));
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE users SET role = :r, kelas = COALESCE(NULLIF(:k, ""), kelas) WHERE id = :id');
                $stmt->execute([':r' => $role, ':k' => $kelas, ':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'user_role', 'users', $id, 'Mengubah role user #' . $id . ' menjadi ' . $role);
                ict_flash_set('success', 'Peran pengguna berhasil diperbarui.');
            }
        } elseif ($action === 'toggle_ban_user') {
            $id = (int) ($_POST['user_id'] ?? 0);
            $ban = (int) ($_POST['is_banned'] ?? 0) === 1 ? 1 : 0;
            if ($id === (int) $currentUser['id']) {
                ict_flash_set('error', 'Anda tidak dapat membatasi akun sendiri.');
            } elseif ($id > 0) {
                $pdo->prepare('UPDATE users SET is_banned = :b WHERE id = :id')->execute([':b' => $ban, ':id' => $id]);
                if ($ban) {
                    $pdo->prepare('DELETE FROM user_tokens WHERE user_id = :id')->execute([':id' => $id]);
                }
                ict_log_activity((int) $currentUser['id'], $ban ? 'user_ban' : 'user_unban', 'users', $id, ($ban ? 'Membatasi' : 'Memulihkan') . ' akun #' . $id);
                ict_flash_set('success', $ban ? 'Akun pengguna telah dibatasi.' : 'Pembatasan akun telah dibuka.');
            }
        } elseif ($action === 'reset_user_password') {
            $id = (int) ($_POST['user_id'] ?? 0);
            $newPass = (string) ($_POST['new_password'] ?? '');
            if ($id > 0 && strlen($newPass) >= 6) {
                $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => password_hash($newPass, PASSWORD_DEFAULT), ':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'user_reset_pass', 'users', $id, 'Reset kata sandi user #' . $id);
                ict_flash_set('success', 'Kata sandi pengguna berhasil direset.');
            } else {
                ict_flash_set('error', 'Kata sandi baru minimal 6 karakter.');
            }
        } elseif ($action === 'review_izin') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Disetujui', 'Ditolak'], true) ? $_POST['status'] : 'Disetujui';
            $note = trim((string) ($_POST['reply_note'] ?? ''));
            if ($id > 0) {
                $pdo->prepare('UPDATE perizinan SET status = :s, reply_note = :n, reviewed_by = :rb, reviewed_at = NOW() WHERE id = :id')->execute([
                    ':s' => $status, ':n' => $note !== '' ? $note : null, ':rb' => $currentUser['id'], ':id' => $id,
                ]);
                ict_log_activity((int) $currentUser['id'], 'izin_review', 'perizinan', $id, 'Menandai izin #' . $id . ' menjadi ' . $status);
                ict_flash_set('success', 'Status perizinan diperbarui menjadi ' . $status . '.');
            }
        } elseif ($action === 'reply_konsultasi') {
            $id = (int) ($_POST['id'] ?? 0);
            $reply = trim((string) ($_POST['reply_text'] ?? ''));
            if ($id > 0 && $reply !== '') {
                $pdo->prepare('UPDATE konsultasi SET reply_text = :r, status = "Dibalas", replied_by = :rb, replied_at = NOW() WHERE id = :id')->execute([
                    ':r' => $reply, ':rb' => $currentUser['id'], ':id' => $id,
                ]);
                ict_log_activity((int) $currentUser['id'], 'konsultasi_reply', 'konsultasi', $id, 'Membalas konsultasi #' . $id);
                ict_flash_set('success', 'Balasan konsultasi berhasil disimpan.');
            }
        } elseif ($action === 'close_page') {
            $slug = trim((string) ($_POST['page_slug'] ?? ''));
            $catalog = ict_access_page_catalog();
            $roles = $_POST['blocked_roles'] ?? [];
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if (!isset($catalog[$slug]) || empty($roles)) {
                ict_flash_set('error', 'Pilih halaman dan minimal satu peran yang dibatasi.');
            } else {
                $allowedBlock = ['member', 'pengurus'];
                $cleanRoles = array_values(array_intersect($allowedBlock, array_map('strtolower', (array) $roles)));
                if (empty($cleanRoles)) {
                    ict_flash_set('error', 'Hanya peran Member atau Pengurus yang dapat dibatasi.');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO page_access_control (page_slug, page_label, blocked_roles, reason, closed_by) VALUES (:s, :l, :br, :r, :cb) ON DUPLICATE KEY UPDATE blocked_roles = VALUES(blocked_roles), reason = VALUES(reason), closed_by = VALUES(closed_by), closed_at = NOW()');
                    $stmt->execute([':s' => $slug, ':l' => $catalog[$slug], ':br' => implode(',', $cleanRoles), ':r' => $reason !== '' ? $reason : null, ':cb' => $currentUser['id']]);
                    ict_log_activity((int) $currentUser['id'], 'access_close', 'page_access_control', null, 'Menutup halaman ' . $catalog[$slug] . ' untuk ' . implode(',', $cleanRoles));
                    ict_flash_set('success', 'Akses halaman ' . $catalog[$slug] . ' berhasil dibatasi.');
                }
            }
        } elseif ($action === 'open_page') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM page_access_control WHERE id = :id')->execute([':id' => $id]);
            ict_flash_set('success', 'Akses halaman berhasil dibuka kembali.');
        } elseif ($action === 'restore_trash') {
            $type = ($_POST['item_type'] ?? '') === 'tugas' ? 'tugas' : 'materi';
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE `{$type}` SET deleted_at = NULL WHERE id = :id")->execute([':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'trash_restore', $type, $id, 'Memulihkan ' . $type . ' #' . $id . ' dari Sampah');
                ict_flash_set('success', ucfirst($type) . ' berhasil dipulihkan.');
            }
        } elseif ($action === 'purge_trash') {
            $type = ($_POST['item_type'] ?? '') === 'tugas' ? 'tugas' : 'materi';
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM `{$type}` WHERE id = :id AND deleted_at IS NOT NULL")->execute([':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'trash_purge', $type, $id, 'Menghapus permanen ' . $type . ' #' . $id);
                ict_flash_set('success', ucfirst($type) . ' dihapus secara permanen.');
            }
        }
    } catch (Throwable $e) {
        ict_flash_set('error', 'Terjadi kendala saat menyimpan perubahan. Silakan coba lagi.');
    }

    ict_redirect('admin.php?tab=' . $tab);
}

$settings = ict_get_settings();
$developers = ict_get_developers();
$activities = ict_get_activities();
$faqs = ict_get_faqs();

$flash = ict_flash_get();
$csrf = ict_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($settings['site_name']) ?> | Panel Admin</title>
  <link rel="icon" type="image/png" href="assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
  <div class="admin-layout">
    <!-- Sidebar Admin -->
    <aside class="admin-sidebar" aria-label="Menu Panel Admin">
      <div class="admin-brand">
        <img src="assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img">
        <div>
          <strong><?= e($settings['site_name']) ?></strong>
          <small>Panel Admin</small>
        </div>
      </div>

      <div class="admin-section-label">1. Pengaturan Web</div>
      <ul class="admin-nav-list">
        <li><a href="admin.php?tab=hero" class="admin-nav-link <?= $tab === 'hero' ? 'active' : '' ?>"><?= ict_icon('sparkles', 18) ?><span>Hero Section</span></a></li>
        <li><a href="admin.php?tab=profil" class="admin-nav-link <?= $tab === 'profil' ? 'active' : '' ?>"><?= ict_icon('map-pin', 18) ?><span>Profil &amp; Lab</span></a></li>
        <li><a href="admin.php?tab=developers" class="admin-nav-link <?= $tab === 'developers' ? 'active' : '' ?>"><?= ict_icon('user', 18) ?><span>Roadmap Developer</span></a></li>
        <li><a href="admin.php?tab=activities" class="admin-nav-link <?= $tab === 'activities' ? 'active' : '' ?>"><?= ict_icon('calendar', 18) ?><span>Dokumentasi Kegiatan</span></a></li>
        <li><a href="admin.php?tab=faqs" class="admin-nav-link <?= $tab === 'faqs' ? 'active' : '' ?>"><?= ict_icon('message', 18) ?><span>Kelola FAQ</span></a></li>
      </ul>

      <div class="admin-section-label secondary">2. Ruang Kontrol</div>
      <ul class="admin-nav-list">
        <li><a href="admin.php?tab=pengumuman" class="admin-nav-link <?= $tab === 'pengumuman' ? 'active' : '' ?>"><?= ict_icon('bell', 18) ?><span>Pengumuman</span></a></li>
        <li><a href="admin.php?tab=pengguna" class="admin-nav-link <?= $tab === 'pengguna' ? 'active' : '' ?>"><?= ict_icon('group', 18) ?><span>Kelola Pengguna</span></a></li>
        <li><a href="admin.php?tab=layanan" class="admin-nav-link <?= $tab === 'layanan' ? 'active' : '' ?>"><?= ict_icon('inbox', 18) ?><span>Izin &amp; Konsultasi</span></a></li>
        <li><a href="admin.php?tab=akses" class="admin-nav-link <?= $tab === 'akses' ? 'active' : '' ?>"><?= ict_icon('lock', 18) ?><span>Akses Halaman</span></a></li>
        <li><a href="admin.php?tab=sampah" class="admin-nav-link <?= $tab === 'sampah' ? 'active' : '' ?>"><?= ict_icon('trash', 18) ?><span>Sampah</span></a></li>
        <li><a href="admin.php?tab=aktivitas" class="admin-nav-link <?= $tab === 'aktivitas' ? 'active' : '' ?>"><?= ict_icon('history', 18) ?><span>Log Aktivitas</span></a></li>
      </ul>

      <div style="margin-top:auto;padding-top:1.25rem;border-top:1px solid var(--border-subtle);display:flex;flex-direction:column;gap:0.35rem;">
        <a href="app/index.php" class="admin-nav-link"><?= ict_icon('home', 18) ?><span>Buka Aplikasi</span></a>
        <a href="index.php" class="admin-nav-link"><?= ict_icon('arrow-right', 18) ?><span>Lihat Beranda Web</span></a>
        <a href="logout.php" class="admin-nav-link" style="color:#FDA4AF;"><?= ict_icon('logout', 18) ?><span>Logout</span></a>
      </div>
    </aside>

    <main class="admin-main">
      <div class="admin-topbar">
        <div>
          <h1>
            <?php
            $titles = [
                'hero'       => 'Edit Hero Section',
                'profil'     => 'Edit Profil & Laboratorium',
                'developers' => 'Kelola Roadmap Developer',
                'activities' => 'Kelola Dokumentasi Kegiatan',
                'faqs'       => 'Kelola FAQ',
                'pengumuman' => 'Kelola Pengumuman',
                'pengguna'   => 'Kelola Pengguna & Peran',
                'layanan'    => 'Kotak Masuk Izin & Konsultasi',
                'akses'      => 'Kontrol Akses Halaman',
                'sampah'     => 'Sampah (Pulihkan Data)',
                'aktivitas'  => 'Log Aktivitas',
            ];
            echo e($titles[$tab]);
            ?>
          </h1>
          <p>Masuk sebagai <strong><?= e($currentUser['full_name']) ?></strong></p>
        </div>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')) ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($tab === 'hero'): ?>
        <section class="admin-panel-card">
          <h2>Konten Utama Hero Section</h2>
          <form method="post" action="admin.php?tab=hero">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_hero">

            <div class="form-group">
              <label class="form-label" for="hero_badge">Label Atas</label>
              <input type="text" id="hero_badge" name="hero_badge" class="form-control" value="<?= e($settings['hero_badge']) ?>">
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="hero_title">Judul Utama</label>
                <input type="text" id="hero_title" name="hero_title" class="form-control" value="<?= e($settings['hero_title']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="hero_highlight">Teks Sorotan</label>
                <input type="text" id="hero_highlight" name="hero_highlight" class="form-control" value="<?= e($settings['hero_highlight']) ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="hero_subtitle">Subjudul</label>
              <textarea id="hero_subtitle" name="hero_subtitle" class="form-control"><?= e($settings['hero_subtitle']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </form>
        </section>

      <?php elseif ($tab === 'profil'): ?>
        <section class="admin-panel-card">
          <h2>Informasi Profil &amp; Gambar Laboratorium</h2>
          <form method="post" action="admin.php?tab=profil" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_profil">

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="profile_eyebrow">Label Bagian</label>
                <input type="text" id="profile_eyebrow" name="profile_eyebrow" class="form-control" value="<?= e($settings['profile_eyebrow']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="profile_title">Judul Profil</label>
                <input type="text" id="profile_title" name="profile_title" class="form-control" value="<?= e($settings['profile_title']) ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="profile_description">Deskripsi Profil</label>
              <textarea id="profile_description" name="profile_description" class="form-control"><?= e($settings['profile_description']) ?></textarea>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="profile_schedule">Jadwal Kegiatan</label>
                <input type="text" id="profile_schedule" name="profile_schedule" class="form-control" value="<?= e($settings['profile_schedule']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="profile_location">Lokasi</label>
                <input type="text" id="profile_location" name="profile_location" class="form-control" value="<?= e($settings['profile_location']) ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="profile_focus">Fokus Kegiatan</label>
              <input type="text" id="profile_focus" name="profile_focus" class="form-control" value="<?= e($settings['profile_focus']) ?>">
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="profile_lab_image">Tautan / Lokasi Gambar Lab</label>
                <input type="text" id="profile_lab_image" name="profile_lab_image" class="form-control" value="<?= e($settings['profile_lab_image']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="lab_image_file">Unggah Gambar Lab Baru</label>
                <input type="file" id="lab_image_file" name="lab_image_file" class="form-control" accept="image/*">
              </div>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Profil &amp; Lab</button>
          </form>
        </section>

      <?php elseif ($tab === 'developers'): ?>
        <!-- Daftar Roadmap + Tombol Tambah Developer di Bawah 2026 (Popup Modal) -->
        <section class="admin-panel-card">
          <h2>Daftar Roadmap Developer</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr><th>Foto</th><th>Tahun</th><th>Nama</th><th>Peran</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($developers as $d): ?>
                  <tr>
                    <td><img src="<?= e(ict_safe_url($d['photo_url'], 'assets/img/dev-2025.png')) ?>" alt="<?= e($d['name']) ?>" class="admin-thumb round"></td>
                    <td><span class="chip chip-secondary"><?= e($d['year']) ?></span></td>
                    <td><strong><?= e($d['name']) ?></strong></td>
                    <td><?= e($d['role_label'] ?? '-') ?></td>
                    <td>
                      <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        data-open-dev-modal
                        data-id="<?= (int) $d['id'] ?>"
                        data-year="<?= e($d['year']) ?>"
                        data-name="<?= e($d['name']) ?>"
                        data-role="<?= e($d['role_label'] ?? '') ?>"
                        data-bio="<?= e($d['bio'] ?? '') ?>"
                        data-photo="<?= e($d['photo_url'] ?? 'assets/img/dev-2025.png') ?>"
                        data-sort="<?= (int) ($d['sort_order'] ?? 0) ?>"
                      >
                        <i class="bx bx-edit-alt" aria-hidden="true"></i>
                        <span>Edit</span>
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div style="margin-top:1.35rem;display:flex;justify-content:flex-start;">
            <button
              type="button"
              class="btn btn-primary"
              data-open-dev-modal
              data-id="0"
              data-year=""
              data-name=""
              data-role=""
              data-bio=""
              data-photo="assets/img/dev-2025.png"
              data-sort="<?= count($developers) + 1 ?>"
            >
              <i class="bx bx-plus" aria-hidden="true"></i>
              <span>Tambah Developer</span>
            </button>
          </div>
        </section>

        <!-- Popup Modal Tambah / Edit Developer -->
        <div class="modal-backdrop" id="modalDevForm" role="dialog" aria-modal="true">
          <div class="modal-card">
            <div class="modal-header">
              <h3 id="devModalTitle">Tambah Developer</h3>
              <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
                <?= ict_icon('close', 20) ?>
              </button>
            </div>
            <form method="post" action="admin.php?tab=developers" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="save_developer">
              <input type="hidden" name="id" id="dev_id" value="0">

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="dev_year">Tahun</label>
                  <input type="text" id="dev_year" name="year" class="form-control" placeholder="contoh: 2027" required>
                </div>
                <div class="form-group">
                  <label class="form-label" for="dev_name">Nama</label>
                  <input type="text" id="dev_name" name="name" class="form-control" placeholder="Nama developer" required>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="dev_role">Peran Generasi</label>
                  <input type="text" id="dev_role" name="role_label" class="form-control" placeholder="Pengembang Generasi">
                </div>
                <div class="form-group">
                  <label class="form-label" for="dev_sort">Urutan</label>
                  <input type="number" id="dev_sort" name="sort_order" class="form-control" value="1">
                </div>
              </div>

              <div class="form-group">
                <label class="form-label" for="dev_bio">Deskripsi Singkat</label>
                <input type="text" id="dev_bio" name="bio" class="form-control" placeholder="Kontribusi singkat generasi ini">
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="dev_photo_url">Tautan / Lokasi Foto</label>
                  <input type="text" id="dev_photo_url" name="photo_url" class="form-control" value="assets/img/dev-2025.png">
                </div>
                <div class="form-group">
                  <label class="form-label" for="dev_photo_file">Unggah Foto Baru</label>
                  <input type="file" id="dev_photo_file" name="photo_file" class="form-control" accept="image/*">
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-block" id="devModalSubmit">Simpan Developer</button>
            </form>
          </div>
        </div>

      <?php elseif ($tab === 'activities'): ?>
        <section class="admin-panel-card">
          <h2>Tambah Dokumentasi Kegiatan</h2>
          <p style="color:var(--text-secondary);font-size:0.88rem;margin-bottom:1rem;">
            Atur dokumentasi kegiatan yang tampil pada galeri halaman utama.
          </p>
          <form method="post" action="admin.php?tab=activities" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_activity">
            <input type="hidden" name="id" value="0">

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="act_title">Judul Kegiatan</label>
                <input type="text" id="act_title" name="title" class="form-control" placeholder="contoh: Belajar Aplikasi AI" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="act_cat">Kategori</label>
                <select id="act_cat" name="category" class="form-control">
                  <option value="AI">AI</option>
                  <option value="Coding">Coding</option>
                  <option value="Microsoft App">Microsoft App</option>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="act_date">Waktu / Bulan</label>
                <input type="text" id="act_date" name="event_date" class="form-control" placeholder="contoh: Oktober 2026" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="act_sort">Urutan</label>
                <input type="number" id="act_sort" name="sort_order" class="form-control" value="<?= count($activities) + 1 ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="act_desc">Deskripsi Kegiatan</label>
              <textarea id="act_desc" name="description" class="form-control" placeholder="Jelaskan kegiatan secara singkat." required></textarea>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="act_img_url">Tautan / Lokasi Gambar</label>
                <input type="text" id="act_img_url" name="image_url" class="form-control" value="assets/img/activity-ai.svg">
              </div>
              <div class="form-group">
                <label class="form-label" for="act_img_file">Unggah Foto</label>
                <input type="file" id="act_img_file" name="image_file" class="form-control" accept="image/*">
              </div>
            </div>

            <button type="submit" class="btn btn-primary">Tambah Dokumentasi</button>
          </form>
        </section>

        <section class="admin-panel-card">
          <h2>Daftar Dokumentasi Kegiatan (<?= count($activities) ?>)</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr><th>Foto</th><th>Judul</th><th>Kategori</th><th>Waktu</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($activities as $a): ?>
                  <tr>
                    <td><img src="<?= e(ict_safe_url($a['image_url'], 'assets/img/activity-ai.svg')) ?>" alt="<?= e($a['title']) ?>" class="admin-thumb"></td>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td><span class="chip chip-primary"><?= e($a['category']) ?></span></td>
                    <td><?= e($a['event_date']) ?></td>
                    <td>
                      <form method="post" action="admin.php?tab=activities" onsubmit="return confirm('Hapus dokumentasi ini?');">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete_activity">
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php elseif ($tab === 'faqs'): ?>
        <section class="admin-panel-card">
          <h2>Tambah Pertanyaan FAQ</h2>
          <form method="post" action="admin.php?tab=faqs">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_faq">
            <input type="hidden" name="id" value="0">

            <div class="form-group">
              <label class="form-label" for="faq_q">Pertanyaan</label>
              <input type="text" id="faq_q" name="question" class="form-control" placeholder="contoh: Kapan pendaftaran anggota baru dibuka?" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="faq_a">Jawaban</label>
              <textarea id="faq_a" name="answer" class="form-control" required></textarea>
            </div>

            <div class="form-group" style="max-width:180px;">
              <label class="form-label" for="faq_sort">Urutan</label>
              <input type="number" id="faq_sort" name="sort_order" class="form-control" value="<?= count($faqs) + 1 ?>">
            </div>

            <button type="submit" class="btn btn-primary">Tambah FAQ</button>
          </form>
        </section>

        <section class="admin-panel-card">
          <h2>Daftar FAQ Aktif</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr><th>Pertanyaan</th><th>Jawaban</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($faqs as $f): ?>
                  <tr>
                    <td style="max-width:260px;"><strong><?= e($f['question']) ?></strong></td>
                    <td style="color:var(--text-secondary);"><?= e($f['answer']) ?></td>
                    <td>
                      <form method="post" action="admin.php?tab=faqs" onsubmit="return confirm('Hapus FAQ ini?');">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete_faq">
                        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php elseif ($tab === 'pengumuman'): ?>
        <?php $annList = ict_get_announcements('admin', 30, false); ?>
        <section class="admin-panel-card">
          <h2>Buat Pengumuman Baru</h2>
          <form method="post" action="admin.php?tab=pengumuman">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save_announcement">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="ann_title">Judul</label>
                <input type="text" id="ann_title" name="title" class="form-control" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="ann_target">Target Pembaca</label>
                <select id="ann_target" name="target_roles" class="form-control">
                  <option value="all">Semua Pengguna</option>
                  <option value="member">Member</option>
                  <option value="pengurus">Pengurus</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="ann_body">Isi Pengumuman</label>
              <textarea id="ann_body" name="body" class="form-control" rows="3" required></textarea>
            </div>
            <label style="display:flex;align-items:center;gap:0.5rem;margin-bottom:1rem;font-size:0.9rem;">
              <input type="checkbox" name="is_pinned" value="1">
              <span>Sematkan di bagian atas Beranda</span>
            </label>
            <button type="submit" class="btn btn-primary">Publikasikan Pengumuman</button>
          </form>
        </section>
        <section class="admin-panel-card">
          <h2>Daftar Pengumuman</h2>
          <?php if (empty($annList)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Belum ada pengumuman.</div>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Judul</th><th>Target</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                  <?php foreach ($annList as $a): ?>
                    <tr>
                      <td><strong><?= e($a['title']) ?></strong><div style="font-size:0.82rem;color:var(--text-secondary);"><?= e(mb_strimwidth((string) $a['body'], 0, 80, '...')) ?></div></td>
                      <td><span class="chip chip-primary"><?= e($a['target_roles']) ?></span></td>
                      <td><span class="chip <?= !empty($a['is_active']) ? 'chip-success' : 'chip-secondary' ?>"><?= !empty($a['is_active']) ? 'Aktif' : 'Arsip' ?></span></td>
                      <td style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                        <form method="post" action="admin.php?tab=pengumuman">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="toggle_announcement">
                          <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <input type="hidden" name="is_active" value="<?= !empty($a['is_active']) ? '0' : '1' ?>">
                          <button type="submit" class="btn btn-outline btn-sm"><?= !empty($a['is_active']) ? 'Arsipkan' : 'Aktifkan' ?></button>
                        </form>
                        <form method="post" action="admin.php?tab=pengumuman" onsubmit="return confirm('Hapus pengumuman ini?');">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="delete_announcement">
                          <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

      <?php elseif ($tab === 'pengguna'): ?>
        <?php
        $userList = [];
        if ($pdo) {
            try {
                $userList = $pdo->query('SELECT id, full_name, email, nohp, kelas, role, is_banned, created_at FROM users ORDER BY FIELD(role,"ketua","wakil","admin","alumni","pengurus","member"), full_name ASC')->fetchAll() ?: [];
            } catch (Throwable $e) {
                $userList = [];
            }
        }
        ?>
        <section class="admin-panel-card">
          <h2>Tambah Akun Pengguna Baru</h2>
          <form method="post" action="admin.php?tab=pengguna">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="create_user">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="full_name" class="form-control" required>
              </div>
              <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Kelas</label>
                <input type="text" name="kelas" class="form-control" value="X-1" required>
              </div>
              <div class="form-group">
                <label class="form-label">Peran</label>
                <select name="role" class="form-control">
                  <?php foreach (ict_all_roles() as $r): ?>
                    <option value="<?= e($r) ?>"><?= e(ict_role_name($r)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Kata Sandi Awal</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Tambah Pengguna</button>
          </form>
        </section>

        <section class="admin-panel-card">
          <h2>Daftar Pengguna (<?= count($userList) ?>)</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Nama</th><th>Email</th><th>Peran &amp; Kelas</th><th>Status</th><th>Aksi</th></tr></thead>
              <tbody>
                <?php foreach ($userList as $u): ?>
                  <tr>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td style="font-size:0.84rem;color:var(--text-secondary);"><?= e($u['email']) ?></td>
                    <td>
                      <form method="post" action="admin.php?tab=pengguna" style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="update_user_role">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <select name="role" class="form-control" style="padding:0.35rem 0.5rem;font-size:0.82rem;width:auto;">
                          <?php foreach (ict_all_roles() as $r): ?>
                            <option value="<?= e($r) ?>" <?= ict_normalize_role($u['role']) === $r ? 'selected' : '' ?>><?= e(ict_role_name($r)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <input type="text" name="kelas" class="form-control" value="<?= e($u['kelas'] ?? '') ?>" style="padding:0.35rem 0.5rem;font-size:0.82rem;width:85px;">
                        <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                      </form>
                    </td>
                    <td><span class="chip <?= !empty($u['is_banned']) ? 'chip-secondary' : 'chip-success' ?>"><?= !empty($u['is_banned']) ? 'Dibatasi' : 'Aktif' ?></span></td>
                    <td style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                      <form method="post" action="admin.php?tab=pengguna" style="display:flex;gap:0.25rem;">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="reset_user_password">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <input type="password" name="new_password" class="form-control" placeholder="Sandi baru" minlength="6" style="padding:0.32rem 0.45rem;font-size:0.78rem;width:105px;" required>
                        <button type="submit" class="btn btn-outline btn-sm">Reset</button>
                      </form>
                      <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                        <form method="post" action="admin.php?tab=pengguna">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="toggle_ban_user">
                          <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                          <input type="hidden" name="is_banned" value="<?= !empty($u['is_banned']) ? '0' : '1' ?>">
                          <button type="submit" class="btn btn-sm <?= !empty($u['is_banned']) ? 'btn-outline' : 'btn-danger-soft' ?>"><?= !empty($u['is_banned']) ? 'Buka' : 'Batasi' ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php elseif ($tab === 'layanan'): ?>
        <?php
        $izinRows = [];
        $konsulRows = [];
        if ($pdo) {
            try {
                $izinRows = $pdo->query('SELECT * FROM perizinan ORDER BY (status = "Menunggu") DESC, created_at DESC LIMIT 60')->fetchAll() ?: [];
                $konsulRows = $pdo->query('SELECT * FROM konsultasi ORDER BY (status = "Menunggu Balasan") DESC, created_at DESC LIMIT 60')->fetchAll() ?: [];
            } catch (Throwable $e) {
                $izinRows = [];
                $konsulRows = [];
            }
        }
        ?>
        <section class="admin-panel-card">
          <h2>Formulir Perizinan (<?= count($izinRows) ?>)</h2>
          <?php if (empty($izinRows)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Belum ada pengajuan izin masuk.</div>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Siswa</th><th>Tanggal &amp; Jenis</th><th>Keterangan</th><th>Status</th><th>Tindak Lanjut</th></tr></thead>
                <tbody>
                  <?php foreach ($izinRows as $iz): ?>
                    <tr>
                      <td><strong><?= e($iz['student_name']) ?></strong><div style="font-size:0.78rem;color:var(--text-muted);"><?= e($iz['kelas']) ?></div></td>
                      <td><?= e($iz['izin_date']) ?><div style="font-size:0.8rem;"><?= e($iz['reason_type']) ?></div></td>
                      <td style="font-size:0.86rem;max-width:240px;"><?= e($iz['reason_detail']) ?></td>
                      <td><span class="chip <?= $iz['status'] === 'Disetujui' ? 'chip-success' : ($iz['status'] === 'Ditolak' ? 'chip-secondary' : 'chip-warning') ?>"><?= e($iz['status']) ?></span></td>
                      <td>
                        <form method="post" action="admin.php?tab=layanan" style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="review_izin">
                          <input type="hidden" name="id" value="<?= (int) $iz['id'] ?>">
                          <input type="text" name="reply_note" class="form-control" value="<?= e((string) ($iz['reply_note'] ?? '')) ?>" placeholder="Catatan" style="padding:0.32rem 0.5rem;font-size:0.8rem;width:130px;">
                          <button type="submit" name="status" value="Disetujui" class="btn btn-primary btn-sm">Setujui</button>
                          <button type="submit" name="status" value="Ditolak" class="btn btn-sm btn-danger-soft">Tolak</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="admin-panel-card">
          <h2>Kotak Masuk Konsultasi (<?= count($konsulRows) ?>)</h2>
          <?php if (empty($konsulRows)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Belum ada pertanyaan konsultasi masuk.</div>
          <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:0.85rem;">
              <?php foreach ($konsulRows as $k): ?>
                <div style="padding:1rem;border-radius:12px;background:rgba(15,23,42,0.55);border:1px solid var(--border-subtle);">
                  <div style="display:flex;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.35rem;">
                    <strong><?= e($k['topic']) ?> — <?= e($k['student_name']) ?> (<?= e($k['email']) ?>)</strong>
                    <span class="chip <?= $k['status'] === 'Dibalas' ? 'chip-success' : 'chip-warning' ?>"><?= e($k['status']) ?></span>
                  </div>
                  <p style="font-size:0.9rem;color:var(--text-secondary);margin-bottom:0.65rem;"><?= e($k['question']) ?></p>
                  <form method="post" action="admin.php?tab=layanan" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="reply_konsultasi">
                    <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                    <input type="text" name="reply_text" class="form-control" value="<?= e((string) ($k['reply_text'] ?? '')) ?>" placeholder="Tulis balasan singkat untuk siswa..." style="flex:1;min-width:200px;" required>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Balasan</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

      <?php elseif ($tab === 'akses'): ?>
        <?php
        $closedPages = [];
        if ($pdo) {
            try {
                $closedPages = $pdo->query('SELECT * FROM page_access_control ORDER BY closed_at DESC')->fetchAll() ?: [];
            } catch (Throwable $e) {
                $closedPages = [];
            }
        }
        ?>
        <section class="admin-panel-card">
          <h2>Batasi Akses Halaman</h2>
          <form method="post" action="admin.php?tab=akses">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="close_page">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Pilih Halaman</label>
                <select name="page_slug" class="form-control">
                  <?php foreach (ict_access_page_catalog() as $slug => $label): ?>
                    <option value="<?= e($slug) ?>"><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Alasan (Opsional)</label>
                <input type="text" name="reason" class="form-control" placeholder="contoh: Sedang diperbarui">
              </div>
            </div>
            <div style="display:flex;gap:1.25rem;margin-bottom:1rem;">
              <label style="display:flex;align-items:center;gap:0.4rem;"><input type="checkbox" name="blocked_roles[]" value="member" checked> Member</label>
              <label style="display:flex;align-items:center;gap:0.4rem;"><input type="checkbox" name="blocked_roles[]" value="pengurus"> Pengurus</label>
            </div>
            <button type="submit" class="btn btn-primary">Terapkan Pembatasan</button>
          </form>
        </section>
        <section class="admin-panel-card">
          <h2>Halaman yang Sedang Dibatasi</h2>
          <?php if (empty($closedPages)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Semua halaman saat ini terbuka.</div>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Halaman</th><th>Peran Dibatasi</th><th>Alasan</th><th>Aksi</th></tr></thead>
                <tbody>
                  <?php foreach ($closedPages as $cp): ?>
                    <tr>
                      <td><strong><?= e($cp['page_label']) ?></strong></td>
                      <td><span class="chip chip-warning"><?= e($cp['blocked_roles']) ?></span></td>
                      <td><?= e($cp['reason'] ?: '-') ?></td>
                      <td>
                        <form method="post" action="admin.php?tab=akses">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="open_page">
                          <input type="hidden" name="id" value="<?= (int) $cp['id'] ?>">
                          <button type="submit" class="btn btn-outline btn-sm">Buka Akses</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

      <?php elseif ($tab === 'sampah'): ?>
        <?php
        $trashedMateri = [];
        $trashedTugas = [];
        if ($pdo) {
            try {
                $trashedMateri = $pdo->query('SELECT id, title, category, deleted_at FROM materi WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll() ?: [];
                $trashedTugas = $pdo->query('SELECT id, title, category, deleted_at FROM tugas WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll() ?: [];
            } catch (Throwable $e) {
                $trashedMateri = [];
                $trashedTugas = [];
            }
        }
        ?>
        <section class="admin-panel-card">
          <h2>Sampah Materi &amp; Tugas</h2>
          <?php if (empty($trashedMateri) && empty($trashedTugas)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Sampah kosong.</div>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Jenis</th><th>Judul</th><th>Dihapus</th><th>Aksi</th></tr></thead>
                <tbody>
                  <?php foreach ($trashedMateri as $tm): ?>
                    <tr>
                      <td><span class="chip chip-primary">Materi</span></td>
                      <td><strong><?= e($tm['title']) ?></strong></td>
                      <td><?= e($tm['deleted_at']) ?></td>
                      <td style="display:flex;gap:0.4rem;">
                        <form method="post" action="admin.php?tab=sampah">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="restore_trash">
                          <input type="hidden" name="item_type" value="materi">
                          <input type="hidden" name="id" value="<?= (int) $tm['id'] ?>">
                          <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                        </form>
                        <form method="post" action="admin.php?tab=sampah" onsubmit="return confirm('Hapus permanen materi ini?');">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="purge_trash">
                          <input type="hidden" name="item_type" value="materi">
                          <input type="hidden" name="id" value="<?= (int) $tm['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-danger-soft">Hapus Permanen</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php foreach ($trashedTugas as $tt): ?>
                    <tr>
                      <td><span class="chip chip-secondary">Tugas</span></td>
                      <td><strong><?= e($tt['title']) ?></strong></td>
                      <td><?= e($tt['deleted_at']) ?></td>
                      <td style="display:flex;gap:0.4rem;">
                        <form method="post" action="admin.php?tab=sampah">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="restore_trash">
                          <input type="hidden" name="item_type" value="tugas">
                          <input type="hidden" name="id" value="<?= (int) $tt['id'] ?>">
                          <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                        </form>
                        <form method="post" action="admin.php?tab=sampah" onsubmit="return confirm('Hapus permanen tugas ini?');">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="purge_trash">
                          <input type="hidden" name="item_type" value="tugas">
                          <input type="hidden" name="id" value="<?= (int) $tt['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-danger-soft">Hapus Permanen</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

      <?php elseif ($tab === 'aktivitas'): ?>
        <?php
        $logs = [];
        if ($pdo) {
            try {
                $logs = $pdo->query('SELECT al.*, u.full_name AS actor_name FROM activity_logs al LEFT JOIN users u ON u.id = al.actor_id ORDER BY al.created_at DESC LIMIT 80')->fetchAll() ?: [];
            } catch (Throwable $e) {
                $logs = [];
            }
        }
        ?>
        <section class="admin-panel-card">
          <h2>Log Aktivitas Terbaru</h2>
          <?php if (empty($logs)): ?>
            <div class="alert alert-info" style="margin-bottom:0;">Belum ada aktivitas tercatat.</div>
          <?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead>
                <tbody>
                  <?php foreach ($logs as $l): ?>
                    <tr>
                      <td style="font-size:0.82rem;white-space:nowrap;color:var(--text-muted);"><?= e($l['created_at']) ?></td>
                      <td><strong><?= e($l['actor_name'] ?: 'Sistem') ?></strong></td>
                      <td><?= e($l['description']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </main>
  </div>

  <script>
  (function () {
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', () => btn.closest('.modal-backdrop')?.classList.remove('open'));
    });
    document.querySelectorAll('.modal-backdrop').forEach((bg) => {
      bg.addEventListener('click', (e) => { if (e.target === bg) bg.classList.remove('open'); });
    });
    const devModal = document.getElementById('modalDevForm');
    document.querySelectorAll('[data-open-dev-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!devModal) return;
        const isEdit = Number(btn.getAttribute('data-id') || 0) > 0;
        document.getElementById('devModalTitle').textContent = isEdit ? 'Edit Developer' : 'Tambah Developer';
        document.getElementById('devModalSubmit').textContent = isEdit ? 'Simpan Perubahan' : 'Tambah Developer';
        document.getElementById('dev_id').value = btn.getAttribute('data-id') || '0';
        document.getElementById('dev_year').value = btn.getAttribute('data-year') || '';
        document.getElementById('dev_name').value = btn.getAttribute('data-name') || '';
        document.getElementById('dev_role').value = btn.getAttribute('data-role') || '';
        document.getElementById('dev_bio').value = btn.getAttribute('data-bio') || '';
        document.getElementById('dev_photo_url').value = btn.getAttribute('data-photo') || 'assets/img/dev-2025.png';
        document.getElementById('dev_sort').value = btn.getAttribute('data-sort') || '1';
        devModal.classList.add('open');
      });
    });
  })();
  </script>
  <script src="assets/js/custom-select.js"></script>
</body>
</html>
