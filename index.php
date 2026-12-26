<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$settings = ict_get_settings();
$developers = ict_get_developers();
$faqs = array_slice(ict_get_faqs(), 0, 4); // Cukup 4 FAQ saja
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

// Hitung koordinat dinamis jalan raya berkelok untuk Roadmap Developer
// (otomatis memanjang jika admin menambahkan developer baru seperti 2027, 2028, dst.)
$devCount = max(1, count($developers));
$segW = $devCount <= 3 ? 340 : 320;
$padX = 170;
$svgW = max(1080, ($devCount - 1) * $segW + $padX * 2);
$svgH = 260;

$roadPoints = [];
foreach ($developers as $i => $d) {
    $x = $devCount === 1
        ? ($svgW / 2)
        : ($padX + ($i * (($svgW - $padX * 2) / max(1, $devCount - 1))));
    // Pola belok-belok naik turun (S-curve): 2024 bawah-kiri, 2025 atas-tengah, 2026 bawah-kanan, dst.
    $y = ($i % 2 === 0) ? 182 : 108;
    $roadPoints[] = ['x' => round($x, 1), 'y' => $y, 'dev' => $d];
}

$roadPath = '';
if (count($roadPoints) === 1) {
    $p = $roadPoints[0];
    $roadPath = sprintf('M 0 %.1f L %.1f %.1f', $p['y'], $svgW, $p['y']);
} else {
    $first = $roadPoints[0];
    $roadPath = sprintf('M 0 %.1f C %.1f %.1f, %.1f %.1f, %.1f %.1f',
        $first['y'] - 24,
        $first['x'] * 0.35, $first['y'] - 24,
        $first['x'] * 0.65, $first['y'],
        $first['x'], $first['y']
    );
    for ($i = 1; $i < count($roadPoints); $i++) {
        $prev = $roadPoints[$i - 1];
        $curr = $roadPoints[$i];
        $midX = ($prev['x'] + $curr['x']) / 2;
        $roadPath .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f',
            $midX, $prev['y'],
            $midX, $curr['y'],
            $curr['x'], $curr['y']
        );
    }
    $last = $roadPoints[count($roadPoints) - 1];
    $roadPath .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f',
        $last['x'] + 60, $last['y'],
        $svgW - 50, $last['y'] - 28,
        $svgW, $last['y'] - 28
    );
}

$mobileRoadH = max(480, count($developers) * 340);
$mobileRoadPts = [];
foreach ($developers as $i => $d) {
    $mx = ($i % 2 === 0) ? 95 : 265;
    $my = 170 + ($i * 340);
    $mobileRoadPts[] = ['x' => $mx, 'y' => $my];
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
  <title><?= e($settings['site_name']) ?> | Komunitas Teknologi MAN 1 Banyumas</title>
  <meta name="description" content="<?= e($settings['hero_subtitle']) ?>">
  <link rel="icon" type="image/png" href="assets/img/logo-ict.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <!-- Adaptive Performance Splash Loader (Sesuai Gambar 1: Hitam + Spotlight Ungu/Biru Atas + Teks ICT MANZA) -->
  <div class="adaptive-loader" id="adaptiveLoader" role="status" aria-live="polite" aria-label="Memeriksa performa perangkat">
    <div class="adaptive-loader-glow" aria-hidden="true"></div>
    <span class="adaptive-loader-text">ICT MANZA</span>
  </div>

  <!-- Header Floating Pill (Logo kiri, Navbar digeser ke kanan, tanpa tombol Admin) -->
  <header class="landing-header" id="siteHeader">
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
    <!-- 1. Hero Section — Karakter TANPA background & TANPA container -->
    <section class="hero-split-section" id="home">
      <canvas id="hero3dCanvas" aria-hidden="true"></canvas>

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
          <div class="mascot-aura" aria-hidden="true"></div>
          <img
            src="assets/img/hero-owl-nobg.png"
            alt="Maskot burung hantu ICT MANZA"
            class="hero-owl-cutout"
          >
        </div>
      </div>
    </section>

    <!-- 2. Tentang Kami — Color-Graded Lab Komputer (Seamless Blend, Tanpa Duplikasi) -->
    <section class="about-parallax-section" id="tentang">
      <div
        class="parallax-bg lab-graded"
        id="labParallaxBg"
        style="background-image: url('<?= e(ict_safe_url($settings['profile_lab_image'], 'assets/img/lab-komputer.jpg')) ?>');"
        aria-hidden="true"
      ></div>
      <div class="parallax-overlay" aria-hidden="true"></div>

      <div class="container about-grid about-grid-right">
        <div class="about-stack-cards">
          <article class="about-glass-card reveal-from-right">
            <div class="section-eyebrow">ABOUT <?= e($settings['site_name']) ?></div>
            <h2>Membangun Generasi Digital MAN 1 Banyumas</h2>
            <p><?= e($settings['profile_description']) ?></p>
          </article>

          <article class="about-glass-card reveal-from-right reveal-delay-1">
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

    <!-- 3. Program Kami — Fokus & Program Unggulan -->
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

    <!-- 4. Pengenalan Pengurus — PC AIO Putih 3D Berisi (Belakang → Depan saat Scroll) + YouTube Embed -->
    <section class="section-pad pengurus-section" id="pengurus">
      <div class="container pengurus-grid">
        <div>
          <div class="section-eyebrow">PROFIL PENGURUS</div>
          <h2 class="section-heading">Pengenalan Pengurus ICT MANZA</h2>
          <p class="section-subtitle">
            Kenali lebih dekat pengurus dan pembina ICT MANZA MAN 1 Banyumas yang mendampingi setiap kegiatan praktik, diskusi, dan eksplorasi teknologi setiap hari Rabu.
          </p>
        </div>

        <div class="aio-scroll-stage" id="aioScrollStage">
          <div class="aio-flip-rig" id="aioFlipRig">
            <div class="aio-flip-inner" id="aioFlipInner">
              <!-- SISI DEPAN: PC AIO Putih Tanpa Merk/Seri + YouTube Embed -->
              <div class="aio-face aio-front">
                <div class="aio-unit">
                  <div class="ic-popup-cam" aria-hidden="true">
                    <span></span>
                  </div>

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
                    <div class="ic-metal-arm">
                      <span class="ic-cable-clip"></span>
                    </div>
                    <div class="ic-flat-base">
                      <span class="ic-base-groove"></span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- DINDING SAMPING 3D AGAR PC TERLIHAT BERISI (TIDAK TIPIS SEPERTI TISU) -->
              <div class="aio-edge aio-edge-left" aria-hidden="true"></div>
              <div class="aio-edge aio-edge-right" aria-hidden="true"></div>
              <div class="aio-edge aio-edge-top" aria-hidden="true"></div>
              <div class="aio-edge aio-edge-bottom" aria-hidden="true"></div>

              <!-- SISI BELAKANG: Cangkang Putih Bersih Tanpa Merk/Seri -->
              <div class="aio-face aio-back" aria-hidden="true">
                <div class="aio-unit">
                  <div class="ic-popup-cam rear"></div>
                  <div class="aio-back-shell">
                    <div class="aio-back-top-vent"></div>
                    <div class="aio-back-accent-line"></div>
                    <div class="aio-back-hub">
                      <div class="aio-port-row">
                        <span></span><span></span><span></span><span></span>
                      </div>
                    </div>
                    <div class="aio-back-emblem">
                      <img src="assets/img/logo-ict.png" alt="" width="44" height="44">
                    </div>
                  </div>
                  <div class="ic-stand-assembly rear">
                    <div class="ic-metal-arm rear">
                      <span class="ic-cable-clip"></span>
                    </div>
                    <div class="ic-flat-base rear">
                      <span class="ic-base-groove"></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="aio-pedestal-glow" aria-hidden="true"></div>
        </div>
      </div>
    </section>

    <!-- 5. Roadmap Perjalanan Developer — Jalan Raya Berkelok + Siluet + Karakter Setengah Badan -->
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
          <!-- Siluet kota, pepohonan & jalan raya belok-belok (Horizontal Desktop) -->
          <svg
            class="road-svg road-svg-desktop"
            viewBox="0 0 <?= (int) $svgW ?> <?= (int) $svgH ?>"
            preserveAspectRatio="none"
            aria-hidden="true"
          >
            <defs>
              <linearGradient id="roadGlowLine" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#38BDF8"/>
                <stop offset="50%" stop-color="#6366F1"/>
                <stop offset="100%" stop-color="#38BDF8"/>
              </linearGradient>
              <linearGradient id="silhouetteGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#1E293B" stop-opacity="0.72"/>
                <stop offset="100%" stop-color="#060B18" stop-opacity="0.95"/>
              </linearGradient>
            </defs>

            <!-- Siluet Bukit & Kota di belakang jalan -->
            <path
              d="M0 175 Q140 120 290 165 T610 148 T920 168 T<?= (int) $svgW ?> 140 L<?= (int) $svgW ?> <?= (int) $svgH ?> L0 <?= (int) $svgH ?> Z"
              fill="url(#silhouetteGrad)"
            />

            <!-- Siluet Gedung & Pohon di samping jalan -->
            <g fill="#0F1B33" opacity="0.9">
              <?php for ($sx = 40; $sx < $svgW - 40; $sx += 195): ?>
                <rect x="<?= $sx ?>" y="108" width="26" height="58" rx="3"/>
                <rect x="<?= $sx + 30 ?>" y="88" width="32" height="78" rx="3"/>
                <rect x="<?= $sx + 66 ?>" y="122" width="22" height="44" rx="2"/>
                <rect x="<?= $sx + 38 ?>" y="98" width="4" height="4" fill="#38BDF8" opacity="0.4"/>
                <rect x="<?= $sx + 48 ?>" y="98" width="4" height="4" fill="#38BDF8" opacity="0.35"/>
                <rect x="<?= $sx + 38 ?>" y="110" width="4" height="4" fill="#6366F1" opacity="0.45"/>
                <rect x="<?= $sx + 132 ?>" y="142" width="5" height="26" fill="#0B1326"/>
                <circle cx="<?= $sx + 134.5 ?>" cy="134" r="14" fill="#0E1C36"/>
                <circle cx="<?= $sx + 123 ?>" cy="141" r="9" fill="#0E1C36"/>
                <circle cx="<?= $sx + 146 ?>" cy="141" r="9" fill="#0E1C36"/>
              <?php endfor; ?>
            </g>

            <!-- Jalan Raya Berkelok -->
            <path d="<?= $roadPath ?>" fill="none" stroke="rgba(56,189,248,0.28)" stroke-width="58" stroke-linecap="round"/>
            <path d="<?= $roadPath ?>" fill="none" stroke="#111827" stroke-width="50" stroke-linecap="round"/>
            <path d="<?= $roadPath ?>" fill="none" stroke="#1E293B" stroke-width="46" stroke-linecap="round"/>
            <path class="road-dash-anim" d="<?= $roadPath ?>" fill="none" stroke="url(#roadGlowLine)" stroke-width="4" stroke-dasharray="16 14" stroke-linecap="round"/>

            <?php foreach ($roadPoints as $pt): ?>
              <circle cx="<?= $pt['x'] ?>" cy="<?= $pt['y'] ?>" r="14" fill="rgba(56,189,248,0.2)"/>
              <circle cx="<?= $pt['x'] ?>" cy="<?= $pt['y'] ?>" r="8" fill="#38BDF8" stroke="#060B18" stroke-width="3"/>
            <?php endforeach; ?>
          </svg>

          <!-- Jalan Raya Berkelok Vertikal Meliuk-liuk untuk Mobile & Tablet (Tanpa Scrollbar!) -->
          <svg
            class="road-svg-mobile"
            viewBox="0 0 360 <?= (int) $mobileRoadH ?>"
            preserveAspectRatio="none"
            aria-hidden="true"
          >
            <defs>
              <linearGradient id="roadGlowLineVert" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#38BDF8"/>
                <stop offset="50%" stop-color="#6366F1"/>
                <stop offset="100%" stop-color="#38BDF8"/>
              </linearGradient>
            </defs>
            <!-- Siluet pohon & gedung kecil di sisi jalur meliuk -->
            <g fill="#0F1B33" opacity="0.85">
              <?php foreach ($mobileRoadPts as $idx => $mp): ?>
                <?php $sx = ($idx % 2 === 0) ? 286 : 36; ?>
                <rect x="<?= $sx ?>" y="<?= $mp['y'] - 48 ?>" width="22" height="50" rx="3"/>
                <rect x="<?= $sx + 26 ?>" y="<?= $mp['y'] - 30 ?>" width="18" height="32" rx="2"/>
                <rect x="<?= $sx + 8 ?>" y="<?= $mp['y'] - 38 ?>" width="4" height="4" fill="#38BDF8" opacity="0.45"/>
                <circle cx="<?= ($idx % 2 === 0) ? 26 : 326 ?>" cy="<?= $mp['y'] + 28 ?>" r="14" fill="#0E1C36"/>
                <rect x="<?= ($idx % 2 === 0) ? 24 : 324 ?>" y="<?= $mp['y'] + 38 ?>" width="4" height="18" fill="#091224"/>
              <?php endforeach; ?>
            </g>
            <path d="<?= $mobileRoadPath ?>" fill="none" stroke="rgba(56,189,248,0.28)" stroke-width="50" stroke-linecap="round"/>
            <path d="<?= $mobileRoadPath ?>" fill="none" stroke="#111827" stroke-width="42" stroke-linecap="round"/>
            <path d="<?= $mobileRoadPath ?>" fill="none" stroke="#1E293B" stroke-width="38" stroke-linecap="round"/>
            <path class="road-dash-anim" d="<?= $mobileRoadPath ?>" fill="none" stroke="url(#roadGlowLineVert)" stroke-width="4" stroke-dasharray="16 14" stroke-linecap="round"/>
            <?php foreach ($mobileRoadPts as $mp): ?>
              <circle cx="<?= $mp['x'] ?>" cy="<?= $mp['y'] ?>" r="13" fill="rgba(56,189,248,0.22)"/>
              <circle cx="<?= $mp['x'] ?>" cy="<?= $mp['y'] ?>" r="7" fill="#38BDF8" stroke="#060B18" stroke-width="3"/>
            <?php endforeach; ?>
          </svg>

          <!-- Karakter Setengah Badan & Label Info di Tiap Titik Tahun -->
          <div class="road-nodes-grid <?= $devCount > 3 ? 'road-wrap-extra' : '' ?>" style="--dev-count: <?= $devCount ?>;">
            <?php foreach ($roadPoints as $i => $pt): ?>
              <?php $dev = $pt['dev']; ?>
              <article class="road-dev-item <?= ($i % 2 === 1) ? 'pos-up' : 'pos-down' ?>">
                <div class="dev-halfbody-wrap">
                  <img
                    src="<?= e(ict_safe_url($dev['photo_url'] ?? '', 'assets/img/dev-2025.png')) ?>"
                    alt="<?= e($dev['name']) ?> <?= e($dev['year']) ?>"
                    class="dev-halfbody-img"
                    loading="lazy"
                  >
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

    <!-- 6. Galeri Kegiatan — 3×2 Card Grid + Pagination Kapsul -->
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
              <img
                src="<?= e(ict_safe_url($activity['image_url'] ?? '', 'assets/img/activity-ai.svg')) ?>"
                alt="<?= e($activity['title']) ?>"
                loading="lazy"
              >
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
              <a
                href="?page=<?= $p ?>#galeri"
                class="page-pill <?= $p === $currentPage ? 'active' : '' ?>"
                <?= $p === $currentPage ? 'aria-current="page"' : '' ?>
              ><?= $p ?></a>
            <?php endfor; ?>
            <a href="?page=<?= min($totalPages, $currentPage + 1) ?>#galeri" class="page-pill <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">Berikutnya</a>
          </nav>
        <?php endif; ?>
      </div>
    </section>

    <!-- 7. FAQ — 4 Baris, Masing-Masing 1 Akordeon dengan Simbol v (Boxicons) -->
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
                <span class="faq-chevron" aria-hidden="true">
                  <?= ict_icon('chevron-down', 22) ?>
                </span>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <?= nl2br(e($faq['answer'])) ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer (Tanpa logo mitra & tanpa rill_hv) -->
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
          <a href="<?= e(ict_safe_url($settings['social_instagram'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Instagram">
            <?= ict_icon('instagram', 19) ?>
          </a>
          <a href="<?= e(ict_safe_url($settings['social_youtube'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="YouTube">
            <?= ict_icon('youtube', 19) ?>
          </a>
          <a href="<?= e(ict_safe_url($settings['social_tiktok'])) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="TikTok">
            <?= ict_icon('tiktok', 18) ?>
          </a>
        </div>
      </div>

      <div class="footer-bottom">
        <div style="display:flex;align-items:center;gap:0.9rem;flex-wrap:wrap;">
          <span><?= e($settings['footer_copyright']) ?></span>
          <a href="landing-statis.php" class="mode-switch-link">Mode Ringan</a>
        </div>
        <div class="footer-legal-links">
          <button type="button" data-open-modal="modalTerms">Syarat &amp; Ketentuan</button>
          <button type="button" data-open-modal="modalPrivacy">Kebijakan Privasi</button>
        </div>
      </div>
    </div>
  </footer>

  <?php require __DIR__ . '/includes/legal_modals.php'; ?>

  <script src="assets/js/adaptive-perf.js"></script>
  <script src="assets/js/hero3d.js"></script>
  <script src="assets/js/main.js"></script>
</body>
</html>
