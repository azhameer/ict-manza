<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$settings = ict_get_settings();
$developers = ict_get_developers();
$faqs = array_slice(ict_get_faqs(), 0, 4);
$currentUser = ict_current_user();
$isLoggedIn = $currentUser !== null;

$requestedPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$activityData = ict_get_activities($requestedPage, ICT_ACTIVITIES_PER_PAGE);
$activities = $activityData['items'];
$currentPage = $activityData['page'];
$totalPages = $activityData['total_pages'];

$programs = [
    [
        'icon'  => 'brain',
        'title' => 'AI & Data Science',
        'desc'  => 'Mempelajari dasar kecerdasan buatan, pemanfaatan aplikasi AI modern, serta pengolahan informasi secara kreatif dan etis.',
        'tag'   => 'AI & ML',
    ],
    [
        'icon'  => 'code',
        'title' => 'Coding & Web Development',
        'desc'  => 'Pengembangan website, logika pemrograman, serta latihan pemecahan masalah digital secara bertahap dan menyenangkan.',
        'tag'   => 'Web Dev',
    ],
    [
        'icon'  => 'desktop',
        'title' => 'Microsoft App & IT',
        'desc'  => 'Penguasaan Microsoft Word, Excel, PowerPoint, dan literasi teknologi informasi untuk menunjang prestasi sekolah.',
        'tag'   => 'IT & Office',
    ],
];

// Roadmap Statis (SVG tanpa animasi)
$devCount = max(1, count($developers));
$segW = $devCount <= 3 ? 340 : 320;
$padX = 170;
$svgW = max(1080, ($devCount - 1) * $segW + $padX * 2);
$svgH = 260;

$roadPoints = [];
foreach ($developers as $i => $d) {
    $x = $devCount === 1 ? ($svgW / 2) : ($padX + ($i * (($svgW - $padX * 2) / max(1, $devCount - 1))));
    $y = ($i % 2 === 0) ? 182 : 108;
    $roadPoints[] = ['x' => round($x, 1), 'y' => $y, 'dev' => $d];
}

$roadPath = '';
if (count($roadPoints) === 1) {
    $roadPath = sprintf('M 0 %.1f L %.1f %.1f', $roadPoints[0]['y'], $svgW, $roadPoints[0]['y']);
} else {
    $first = $roadPoints[0];
    $roadPath = sprintf('M 0 %.1f C %.1f %.1f, %.1f %.1f, %.1f %.1f',
        $first['y'] - 24, $first['x'] * 0.35, $first['y'] - 24, $first['x'] * 0.65, $first['y'], $first['x'], $first['y']
    );
    for ($i = 1; $i < count($roadPoints); $i++) {
        $prev = $roadPoints[$i - 1];
        $curr = $roadPoints[$i];
        $midX = ($prev['x'] + $curr['x']) / 2;
        $roadPath .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f', $midX, $prev['y'], $midX, $curr['y'], $curr['x'], $curr['y']);
    }
    $last = $roadPoints[count($roadPoints) - 1];
    $roadPath .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f', $last['x'] + 60, $last['y'], $svgW - 50, $last['y'] - 28, $svgW, $last['y'] - 28);
}

$mobileRoadH = max(480, count($developers) * 340);
$mobileRoadPts = [];
foreach ($developers as $i => $d) {
    $mobileRoadPts[] = ['x' => ($i % 2 === 0) ? 95 : 265, 'y' => 170 + ($i * 340)];
}
$mobileRoadPath = '';
if (count($mobileRoadPts) === 1) {
    $mobileRoadPath = sprintf('M %.1f 0 L %.1f %d', $mobileRoadPts[0]['x'], $mobileRoadPts[0]['x'], $mobileRoadH);
} else {
    $f = $mobileRoadPts[0];
    $mobileRoadPath = sprintf('M 180 0 C 180 65, %.1f %.1f, %.1f %.1f', $f['x'], max(40, $f['y'] - 80), $f['x'], $f['y']);
    for ($i = 1; $i < count($mobileRoadPts); $i++) {
        $prev = $mobileRoadPts[$i - 1];
        $curr = $mobileRoadPts[$i];
        $midY = ($prev['y'] + $curr['y']) / 2;
        $mobileRoadPath .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f', $prev['x'], $midY, $curr['x'], $midY, $curr['x'], $curr['y']);
    }
    $l = $mobileRoadPts[count($mobileRoadPts) - 1];
    $mobileRoadPath .= sprintf(' C %.1f %.1f, 180 %d, 180 %d', $l['x'], $l['y'] + 90, $mobileRoadH - 40, $mobileRoadH);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($settings['site_name']) ?> | Mode Ringan</title>
  <meta name="description" content="<?= e($settings['hero_subtitle']) ?>">
  <link rel="icon" type="image/png" href="assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/static.css">
</head>
<body class="static-mode">
  <!-- Header Ringan (Tanpa blur berat, navbar di kanan, tanpa Admin) -->
  <header class="landing-header scrolled" id="siteHeader">
    <div class="container landing-header-inner">
      <a href="#home" class="brand-mark">
        <img src="assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img">
        <span><?= e($settings['site_name']) ?></span>
      </a>

      <nav class="pill-nav" id="pillNav" aria-label="Navigasi Utama">
        <ul class="nav-links" id="navLinks">
          <li><a href="#home" class="active">Home</a></li>
          <li><a href="#tentang">Tentang</a></li>
          <li><a href="#program">Program</a></li>
          <li><a href="#pengurus">Pengurus</a></li>
          <li><a href="#tim">Tim</a></li>
          <li><a href="#galeri">Galeri</a></li>
          <li><a href="#faq">FAQ</a></li>
        </ul>
      </nav>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="pillNav">
        <?= ict_icon('menu', 24) ?>
      </button>
    </div>
  </header>

  <main>
    <!-- 1. Hero Section Statis (Tanpa Canvas 3D) -->
    <section class="hero-split-section" id="home">
      <div class="container hero-split-grid">
        <div>
          <div class="section-eyebrow pill">
            <span>Komunitas Teknologi MAN 1 Banyumas</span>
          </div>

          <h1 class="hero-title">
            Hello, <span class="text-gradient">World.</span>
          </h1>

          <p class="hero-subtitle">
            <?= e($settings['hero_subtitle']) ?>
          </p>

          <div class="hero-actions">
            <?php if ($isLoggedIn): ?>
              <a href="app/index.php" class="btn btn-sky">
                <span><?= e($settings['hero_btn_app']) ?></span>
                <?= ict_icon('arrow-right', 20) ?>
              </a>
              <a href="#tentang" class="btn btn-outline">Pelajari Lebih Lanjut</a>
            <?php else: ?>
              <a href="register.php" class="btn btn-sky">
                <span><?= e($settings['hero_btn_register']) ?></span>
              </a>
              <a href="login.php" class="btn btn-outline">
                <span><?= e($settings['hero_btn_login']) ?></span>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="hero-mascot-free">
          <img
            src="assets/img/hero-owl-nobg.png"
            alt="Maskot burung hantu ICT MANZA"
            class="hero-owl-cutout"
          >
        </div>
      </div>
    </section>

    <!-- 2. Tentang Kami Statis (Tanpa Parallax JS & Tanpa Duplikasi) -->
    <section class="about-parallax-section" id="tentang">
      <div
        class="parallax-bg lab-graded"
        style="background-image: url('<?= e(ict_safe_url($settings['profile_lab_image'], 'assets/img/lab-komputer.jpg')) ?>');"
        aria-hidden="true"
      ></div>
      <div class="parallax-overlay" aria-hidden="true"></div>

      <div class="container about-grid about-grid-right">
        <div class="about-stack-cards">
          <article class="about-glass-card">
            <div class="section-eyebrow">ABOUT <?= e($settings['site_name']) ?></div>
            <h2>Membangun Generasi Digital MAN 1 Banyumas</h2>
            <p><?= e($settings['profile_description']) ?></p>
          </article>

          <article class="about-glass-card">
            <div class="section-eyebrow" style="color:#A5B4FC;">JADWAL &amp; LOKASI</div>
            <div class="about-compact-info">
              <div class="about-compact-row">
                <?= ict_icon('clock', 18) ?>
                <span><?= e($settings['profile_schedule']) ?> WIB</span>
              </div>
              <div class="about-compact-row">
                <?= ict_icon('map-pin', 18) ?>
                <span><?= e($settings['profile_location']) ?></span>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- 3. Program Kami -->
    <section class="section-pad programs-section" id="program">
      <div class="container">
        <div class="section-header-center">
          <div class="section-eyebrow">PROGRAM KAMI</div>
          <h2 class="section-heading">Fokus &amp; Program Unggulan</h2>
          <p class="section-subtitle single-line">Membangun kompetensi masa depan melalui 3 pilar pembelajaran utama ICT MANZA.</p>
        </div>

        <div class="programs-grid">
          <?php foreach ($programs as $prog): ?>
            <article class="program-card">
              <div class="program-icon-box">
                <?= ict_icon($prog['icon'], 26) ?>
              </div>
              <h3><?= e($prog['title']) ?></h3>
              <p><?= e($prog['desc']) ?></p>
              <span class="program-tag"><?= e($prog['tag']) ?></span>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 4. Pengenalan Pengurus Statis (Frame AIO 2D Datar + Embed YouTube Aman) -->
    <section class="section-pad pengurus-section" id="pengurus">
      <div class="container pengurus-grid">
        <div>
          <div class="section-eyebrow">PROFIL PENGURUS</div>
          <h2 class="section-heading">Pengenalan Pengurus ICT MANZA</h2>
          <p class="section-subtitle">
            Kenali lebih dekat pengurus dan pembina ICT MANZA MAN 1 Banyumas yang mendampingi setiap kegiatan praktik, diskusi, dan eksplorasi teknologi setiap hari Rabu.
          </p>
        </div>

        <div class="aio-scroll-stage">
          <div class="aio-flip-rig">
            <div class="aio-flip-inner">
              <div class="aio-face aio-front">
                <div class="aio-unit">
                  <div class="ic-popup-cam" aria-hidden="true"><span></span></div>
                  <div class="ic-screen-frame">
                    <div class="aio-screen">
                      <iframe
                        src="https://www.youtube.com/embed/P1WLOSGBnPQ?si=HRPM5f-2JaC8u9ti&amp;rel=0&amp;playsinline=1"
                        title="Video Pengenalan Pengurus ICT MANZA"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                      ></iframe>
                    </div>
                    <div class="ic-chin-strip" aria-hidden="true"></div>
                  </div>
                  <div class="ic-stand-assembly" aria-hidden="true">
                    <div class="ic-metal-arm"><span class="ic-cable-clip"></span></div>
                    <div class="ic-flat-base"><span class="ic-base-groove"></span></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. Roadmap Statis (Tanpa animasi berjalan) -->
    <section class="section-pad roadmap-section" id="tim">
      <div class="container">
        <div class="section-header-center">
          <div class="section-eyebrow">DEVELOPER TIMELINE ROADMAP</div>
          <h2 class="section-heading">Roadmap Perjalanan <span class="text-gradient">Developer</span></h2>
          <p class="section-subtitle single-line">Estafet kreativitas dari generasi ke generasi dalam membangun ekosistem digital ICT MANZA.</p>
        </div>
      </div>

      <div class="container road-container-flex">
        <div class="road-scene">
          <svg class="road-svg road-svg-desktop" viewBox="0 0 <?= (int) $svgW ?> <?= (int) $svgH ?>" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 175 Q140 120 290 165 T610 148 T920 168 T<?= (int) $svgW ?> 140 L<?= (int) $svgW ?> <?= (int) $svgH ?> L0 <?= (int) $svgH ?> Z" fill="#0D162C"/>
            <path d="<?= $roadPath ?>" fill="none" stroke="#1E293B" stroke-width="50" stroke-linecap="round"/>
            <path d="<?= $roadPath ?>" fill="none" stroke="#38BDF8" stroke-width="3.5" stroke-dasharray="16 14" stroke-linecap="round"/>
            <?php foreach ($roadPoints as $pt): ?>
              <circle cx="<?= $pt['x'] ?>" cy="<?= $pt['y'] ?>" r="8" fill="#38BDF8" stroke="#060B18" stroke-width="3"/>
            <?php endforeach; ?>
          </svg>

          <svg class="road-svg-mobile" viewBox="0 0 360 <?= (int) $mobileRoadH ?>" preserveAspectRatio="none" aria-hidden="true">
            <path d="<?= $mobileRoadPath ?>" fill="none" stroke="#1E293B" stroke-width="40" stroke-linecap="round"/>
            <path d="<?= $mobileRoadPath ?>" fill="none" stroke="#38BDF8" stroke-width="3.5" stroke-dasharray="16 14" stroke-linecap="round"/>
            <?php foreach ($mobileRoadPts as $mp): ?>
              <circle cx="<?= $mp['x'] ?>" cy="<?= $mp['y'] ?>" r="7" fill="#38BDF8" stroke="#060B18" stroke-width="3"/>
            <?php endforeach; ?>
          </svg>

          <div class="road-nodes-grid <?= $devCount > 3 ? 'road-wrap-extra' : '' ?>" style="--dev-count: <?= $devCount ?>;">
            <?php foreach ($roadPoints as $i => $pt): ?>
              <?php $dev = $pt['dev']; ?>
              <article class="road-dev-item <?= ($i % 2 === 1) ? 'pos-up' : 'pos-down' ?>">
                <div class="dev-halfbody-wrap">
                  <img src="<?= e(ict_safe_url($dev['photo_url'] ?? '', 'assets/img/dev-2025.png')) ?>" alt="<?= e($dev['name']) ?> <?= e($dev['year']) ?>" class="dev-halfbody-img" loading="lazy">
                </div>
                <div class="road-dev-meta">
                  <span class="roadmap-year-pill"><?= e($dev['year']) ?></span>
                  <h3 class="dev-name"><?= e($dev['name']) ?></h3>
                  <div class="dev-role"><?= e($dev['role_label'] ?? 'Pengembang') ?></div>
                  <?php if (!empty($dev['bio'])): ?>
                    <p class="dev-bio"><?= e($dev['bio']) ?></p>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. Galeri Kegiatan -->
    <section class="section-pad" id="galeri">
      <div class="container">
        <div class="section-header-center">
          <div class="section-eyebrow">GALERI KEGIATAN</div>
          <h2 class="section-heading">Aktivitas &amp; Kegiatan Kami</h2>
          <p class="section-subtitle single-line">Dokumentasi kegiatan rutin belajar aplikasi AI, coding, dan Microsoft App di MAN 1 Banyumas.</p>
        </div>

        <div class="gallery-grid">
          <?php foreach ($activities as $activity): ?>
            <article class="gallery-card">
              <img src="<?= e(ict_safe_url($activity['image_url'] ?? '', 'assets/img/activity-ai.svg')) ?>" alt="<?= e($activity['title']) ?>" loading="lazy">
              <span class="gallery-badge"><?= e($activity['category']) ?></span>
              <div class="gallery-scrim">
                <h3 class="gallery-title"><?= e($activity['title']) ?></h3>
                <div class="gallery-meta"><?= e($activity['event_date']) ?></div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination-wrap" aria-label="Navigasi halaman galeri">
            <a href="?page=<?= max(1, $currentPage - 1) ?>#galeri" class="page-pill <?= $currentPage <= 1 ? 'disabled' : '' ?>">Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="?page=<?= $p ?>#galeri" class="page-pill <?= $p === $currentPage ? 'active' : '' ?>" <?= $p === $currentPage ? 'aria-current="page"' : '' ?>><?= $p ?></a>
            <?php endfor; ?>
            <a href="?page=<?= min($totalPages, $currentPage + 1) ?>#galeri" class="page-pill <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">Berikutnya</a>
          </nav>
        <?php endif; ?>
      </div>
    </section>

    <!-- 7. FAQ 4 Baris -->
    <section class="section-pad faq-section" id="faq">
      <div class="container">
        <div class="section-header-center">
          <h2 class="section-heading">Pertanyaan Umum (FAQ)</h2>
          <p class="section-subtitle single-line">Jawaban cepat seputar pendaftaran, jadwal, fasilitas, dan kegiatan rutin ICT MANZA.</p>
        </div>

        <div class="faq-list-single">
          <?php foreach ($faqs as $faq): ?>
            <div class="faq-item">
              <button type="button" class="faq-question" aria-expanded="false">
                <span><?= e($faq['question']) ?></span>
                <span class="faq-chevron" aria-hidden="true"><?= ict_icon('chevron-down', 22) ?></span>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner"><?= nl2br(e($faq['answer'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-row-main">
        <div class="footer-brand-block">
          <a href="#home" class="brand-mark">
            <img src="assets/img/logo-ict.png" alt="Logo <?= e($settings['site_name']) ?>" class="brand-logo-img">
            <span><?= e($settings['site_name']) ?></span>
          </a>
          <p>Membangun Masa Depan Dengan Teknologi • MAN 1 Banyumas</p>
        </div>

        <nav class="footer-quick-links" aria-label="Tautan Footer">
          <a href="#tentang">Tentang</a>
          <a href="#program">Program</a>
          <a href="#pengurus">Pengurus</a>
          <a href="#galeri">Galeri</a>
          <a href="#faq">FAQ</a>
        </nav>

        <div class="footer-social-row">
          <a href="<?= e(ict_safe_url($settings['social_instagram'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Instagram"><?= ict_icon('instagram', 19) ?></a>
          <a href="<?= e(ict_safe_url($settings['social_youtube'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="YouTube"><?= ict_icon('youtube', 19) ?></a>
          <a href="<?= e(ict_safe_url($settings['social_tiktok'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="TikTok"><?= ict_icon('tiktok', 18) ?></a>
        </div>
      </div>

      <div class="footer-bottom">
        <div style="display:flex;align-items:center;gap:0.85rem;flex-wrap:wrap;">
          <span><?= e($settings['footer_copyright']) ?></span>
          <span class="static-mode-pill">Mode Ringan</span>
          <a href="index.php?mode=full" class="mode-switch-link">Aktifkan Animasi Penuh</a>
        </div>
        <div class="footer-legal-links">
          <button type="button" data-open-modal="modalTerms">Syarat &amp; Ketentuan</button>
          <button type="button" data-open-modal="modalPrivacy">Kebijakan Privasi</button>
        </div>
      </div>
    </div>
  </footer>

  <?php require __DIR__ . '/includes/legal_modals.php'; ?>

  <!-- JS Minimal hanya untuk mobile nav, FAQ accordion, dan modal legal -->
  <script>
  (function () {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('pillNav');
    if (toggle && nav) {
      toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      nav.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => nav.classList.remove('open')));
    }
    document.querySelectorAll('.faq-item').forEach((item) => {
      const btn = item.querySelector('.faq-question');
      const ans = item.querySelector('.faq-answer');
      if (!btn || !ans) return;
      btn.addEventListener('click', () => {
        const open = item.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        ans.style.maxHeight = open ? ans.scrollHeight + 'px' : null;
      });
    });
    document.querySelectorAll('[data-open-modal]').forEach((b) => {
      b.addEventListener('click', () => document.getElementById(b.getAttribute('data-open-modal'))?.classList.add('open'));
    });
    document.querySelectorAll('[data-close-modal]').forEach((b) => {
      b.addEventListener('click', () => b.closest('.modal-backdrop')?.classList.remove('open'));
    });
    document.querySelectorAll('.modal-backdrop').forEach((m) => {
      m.addEventListener('click', (e) => { if (e.target === m) m.classList.remove('open'); });
    });
  })();
  </script>
</body>
</html>
