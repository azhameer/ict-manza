<?php
/**
 * Shared HTML Head, Desktop/Tablet Clean Topbar (TANPA hamburger),
 * dan Mobile Hamburger Topbar (hanya tampil <= 767px)
 */
$pageTitle = $pageTitle ?? 'Beranda';
$activeMenu = $activeMenu ?? 'beranda';
$blockedPageInfo = ict_get_blocked_page($activeMenu, (string) ($currentUser['role'] ?? 'member'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($settings['site_name']) ?> | <?= e($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="../assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="app-body">
  <!-- Mobile Topbar dengan Hamburger Menu (strictly hanya mobile <= 767px) -->
  <header class="mobile-topbar">
    <a href="index.php" class="mobile-topbar-brand">
      <img src="../assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img sm">
      <span><?= e($settings['site_name']) ?></span>
    </a>
    <button
      type="button"
      class="hamburger-btn"
      id="mobileHamburgerBtn"
      aria-label="Buka menu navigasi"
      aria-expanded="false"
      aria-controls="appSidebar"
    >
      <?= ict_icon('menu', 22) ?>
    </button>
  </header>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
      <!-- Desktop & Tablet Clean Topbar (TANPA Hamburger Bar) -->
      <header class="app-topbar">
        <div class="app-topbar-left">
          <span><?= e($settings['site_name']) ?></span>
          <span>/</span>
          <strong><?= e($pageTitle) ?></strong>
        </div>
        <div class="app-topbar-right">
          <div class="topbar-search-wrap" id="globalSearchWrap">
            <i class="bx bx-search topbar-search-icon" aria-hidden="true"></i>
            <input type="search" id="globalSearchInput" class="topbar-search-input" placeholder="Cari materi, tugas, anggota..." autocomplete="off" aria-label="Pencarian cepat">
            <div class="topbar-search-results" id="globalSearchResults" hidden></div>
          </div>
          <span class="topbar-status-pill">
            <span>Halo, <?= e($currentUser['full_name']) ?></span>
          </span>
        </div>
      </header>

      <main class="app-content">
        <?php if (!empty($flash)): ?>
          <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success')) ?>">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($blockedPageInfo)): ?>
          <section class="app-card" style="text-align:center;padding:3rem 1.5rem;margin-top:1rem;">
            <div style="color:#FBBF24;margin-bottom:0.75rem;"><?= ict_icon('lock', 46) ?></div>
            <h1 style="font-size:1.35rem;margin-bottom:0.45rem;">Halaman <?= e($blockedPageInfo['page_label'] ?? $pageTitle) ?> Sedang Ditutup</h1>
            <p style="color:var(--text-secondary);max-width:460px;margin:0 auto 1.25rem;font-size:0.93rem;">
              <?= !empty($blockedPageInfo['reason']) ? e($blockedPageInfo['reason']) : 'Akses halaman ini sedang dibatasi sementara oleh pengurus inti.' ?>
            </p>
            <a href="index.php" class="btn btn-primary btn-sm">Kembali ke Beranda</a>
          </section>
          <?php require __DIR__ . '/footer.php'; exit; ?>
        <?php endif; ?>
