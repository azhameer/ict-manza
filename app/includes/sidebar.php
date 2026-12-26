<?php
/**
 * Sidebar Responsif Modular — ICT MANZA App
 * - Desktop (>= 1025px)   : Lebar penuh (264px)
 * - Tablet (768px-1024px) : Bar kecil (76px) + tooltip + tombol expand
 * - Mobile (<= 767px)     : Off-canvas drawer dari hamburger bar
 * Menu: Beranda, Materi, Tugas, Kritik & Saran, Akun, Logout (+ Panel Admin untuk admin)
 */
$initials = $currentUser['avatar_initials'] ?: ict_initials($currentUser['full_name'] ?? 'IM');
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Menu Aplikasi">
  <div class="sidebar-brand-row">
    <a href="../index.php" class="sidebar-brand" title="Kembali ke Landing Page">
      <img src="../assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img">
      <div class="sidebar-brand-text">
        <strong><?= e($settings['site_name']) ?></strong>
        <small>Berdedikasi Genggam Dunia<br>dengan Teknologi</small>
      </div>
    </a>
    <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Tutup menu">
      <?= ict_icon('close', 18) ?>
    </button>
  </div>

  <?php $sidebarBannerStyle = ict_banner_style($currentUser, '../'); ?>
  <div class="sidebar-user-card has-banner" style="<?= $sidebarBannerStyle ?>">
    <div class="sidebar-user-scrim" aria-hidden="true"></div>
    <button
      type="button"
      class="user-avatar-circle avatar-round-btn"
      data-open-modal="modalSidebarAvatar"
      aria-label="Lihat foto profil"
      title="Lihat foto profil"
    >
      <?php if (!empty($currentUser['avatar_url'])): ?>
        <img src="../<?= e(ict_safe_url($currentUser['avatar_url'])) ?>" alt="<?= e($currentUser['full_name']) ?>" class="avatar-img-fit">
      <?php else: ?>
        <?= e($initials) ?>
      <?php endif; ?>
    </button>
    <div class="sidebar-user-meta">
      <strong><?= e($currentUser['full_name']) ?></strong>
      <span><?= e(ict_role_label($currentUser)) ?></span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($appMenu as $group): ?>
      <div>
        <div class="sidebar-group-label"><?= e($group['group']) ?></div>
        <ul class="sidebar-menu-list">
          <?php foreach ($group['items'] as $item): ?>
            <?php $isActive = ($activeMenu === $item['key']); ?>
            <li>
              <a
                href="<?= e($item['href']) ?>"
                class="sidebar-link <?= $isActive ? 'active' : '' ?>"
                data-tooltip="<?= e($item['label']) ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
              >
                <?= ict_icon($item['icon'], 20) ?>
                <span class="sidebar-link-text"><?= e($item['label']) ?></span>
                <?php if (!empty($item['badge'])): ?>
                  <span class="sidebar-link-badge"><?= e($item['badge']) ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>

    <?php if (ict_has_full_access($currentUser)): ?>
      <div>
        <div class="sidebar-group-label">Administrasi</div>
        <ul class="sidebar-menu-list">
          <li>
            <a href="../admin.php" class="sidebar-link" data-tooltip="Panel Admin">
              <?= ict_icon('shield', 20) ?>
              <span class="sidebar-link-text">Panel Admin</span>
            </a>
          </li>
        </ul>
      </div>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="../logout.php" class="sidebar-link logout-link" data-tooltip="Logout">
      <?= ict_icon('logout', 20) ?>
      <span class="sidebar-link-text">Logout</span>
    </a>
    <button type="button" class="sidebar-rail-toggle" id="tabletRailToggle" aria-label="Perluas bar samping" title="Perluas / perkecil bar samping">
      <?= ict_icon('panel', 18) ?>
    </button>
  </div>
</aside>
