<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Beranda';
$activeMenu = 'beranda';

$materiCount = count(ict_get_materi((int) $currentUser['id']));
$tugasList = ict_get_tugas((int) $currentUser['id']);
$tugasCount = count($tugasList);
$doneCount = 0;
foreach ($tugasList as $t) {
    if (!empty($t['submission'])) {
        $doneCount++;
    }
}
$recentTugas = $tugasList;
usort($recentTugas, static function (array $a, array $b): int {
    $aDone = !empty($a['submission']) ? 1 : 0;
    $bDone = !empty($b['submission']) ? 1 : 0;
    if ($aDone !== $bDone) {
        return $aDone <=> $bDone; // yang belum selesai tampil lebih dulu
    }
    return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
});
$recentTugas = array_slice($recentTugas, 0, 6);
$allTugasDone = ($tugasCount > 0 && $doneCount >= $tugasCount);

$announcements = ict_get_announcements((string) ($currentUser['role'] ?? 'member'), 5, true);
$myIzinList = [];
$myKonsulList = [];
$pdo = ict_db();
if ($pdo) {
    try {
        $stIzin = $pdo->prepare('SELECT * FROM perizinan WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5');
        $stIzin->execute([':uid' => $currentUser['id']]);
        $myIzinList = $stIzin->fetchAll() ?: [];

        $stKon = $pdo->prepare('SELECT * FROM konsultasi WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5');
        $stKon->execute([':uid' => $currentUser['id']]);
        $myKonsulList = $stKon->fetchAll() ?: [];
    } catch (Throwable $e) {
        // Abaikan jika belum tersedia
    }
}

$initialDate = ict_format_date_id(date('Y-m-d'));
$initialTime = date('H:i:s');

require __DIR__ . '/includes/header.php';
?>

<!-- 1. Modern Bento Hero Banner: Mau Belajar Apa Hari Ini? + Realtime Clock + Stats -->
<section class="bento-hero-card" aria-label="Sambutan dan Jam Realtime">
  <div
    class="bento-hero-bg"
    style="background-image: url('../assets/img/app-hero-desk.jpg');"
    aria-hidden="true"
  ></div>
  <div class="bento-hero-overlay" aria-hidden="true"></div>

  <div class="bento-hero-inner">
    <div>
      <div class="bento-hero-greeting"><?= e($settings['app_hero_greeting']) ?></div>
      <h1 class="bento-hero-title"><?= e($settings['app_hero_title']) ?></h1>
      <p style="color:#CBD5E1;max-width:440px;font-size:0.95rem;margin-bottom:1.35rem;">
        Selamat datang kembali, <strong><?= e($currentUser['full_name']) ?></strong>. Pilih materi, pantau tugas, atau hubungi pengurus dengan cepat dari sini.
      </p>

      <div class="social-circles" aria-label="Media Sosial ICT MANZA">
        <a href="<?= e(ict_safe_url($settings['social_youtube'])) ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" aria-label="YouTube" title="YouTube">
          <?= ict_icon('youtube', 20) ?>
        </a>
        <a href="<?= e(ict_safe_url($settings['social_instagram'])) ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" aria-label="Instagram" title="Instagram">
          <?= ict_icon('instagram', 20) ?>
        </a>
        <a href="<?= e(ict_safe_url($settings['social_tiktok'])) ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" aria-label="TikTok" title="TikTok">
          <?= ict_icon('tiktok', 19) ?>
        </a>
      </div>
    </div>

    <div class="bento-hero-right">
      <div class="realtime-clock-card" role="timer" aria-live="off">
        <div class="clock-date-line" id="realtimeDate"><?= e($initialDate) ?></div>
        <div class="clock-time-line" id="realtimeTime"><?= e($initialTime) ?></div>
        <div class="clock-tz-label">
          <span id="realtimeTimezone">Waktu Indonesia Barat</span>
        </div>
      </div>

      <div class="hero-stats-row">
        <div class="hero-stat-pill">
          <strong><?= $materiCount ?></strong>
          <span>Materi</span>
        </div>
        <div class="hero-stat-pill">
          <strong><?= $doneCount ?>/<?= $tugasCount ?></strong>
          <span>Tugas</span>
        </div>
        <div class="hero-stat-pill">
          <strong>Rabu</strong>
          <span>14.40 WIB</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 2. Bento 2-Kolom Layanan Utama (Bingung & Butuh Bantuan | Sakit & Ada Acara) -->
<section class="bento-services-grid" aria-label="Layanan Anggota">
  <article class="bento-service-card">
    <div class="bento-service-media">
      <img src="../assets/img/mascot-owl.jpg" alt="Maskot burung hantu ICT MANZA">
    </div>
    <div class="bento-service-body">
      <div class="section-eyebrow">KONSULTASI ONLINE</div>
      <h2>Bingung Dan<br>Butuh Bantuan?</h2>
      <p>
        Kami menyediakan layanan konsultasi online agar Anda mendapatkan solusi atas pertanyaan seputar materi, catatan, atau hal lainnya melalui email secara efisien.
      </p>
      <button type="button" class="btn btn-sky btn-sm" data-open-modal="modalKonsultasi">
        <span>Tanya Sekarang</span>
        <?= ict_icon('arrow-right', 16) ?>
      </button>
    </div>
  </article>

  <article class="bento-service-card indigo tugas-terbaru-card">
    <div class="bento-service-body" style="width:100%;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.35rem;">
        <div class="section-eyebrow" style="color:#A5B4FC;margin-bottom:0;">TUGAS TERBARU</div>
        <span class="chip chip-secondary"><?= $doneCount ?>/<?= $tugasCount ?> Selesai</span>
      </div>

      <?php if (empty($recentTugas)): ?>
        <div style="padding:1.15rem 0;">
          <h2 style="margin-bottom:0.35rem;">Tidak Ada Tugas Tersisa!</h2>
          <p style="margin-bottom:1rem;">
            Mantap! Jika tidak ada tugas di sini, berarti kamu termasuk anak yang rajin dan disiplin. Pertahankan semangat belajarmu!
          </p>
        </div>
      <?php else: ?>
        <?php if ($allTugasDone): ?>
          <div class="tugas-all-done-note">
            <i class="bx bx-badge-check" aria-hidden="true"></i>
            <span>Mantap! Jika tidak ada tugas tersisa di sini, kamu termasuk anak rajin!</span>
          </div>
        <?php endif; ?>

        <ul class="home-tugas-list" aria-label="Daftar Tugas Terbaru">
          <?php foreach ($recentTugas as $rt): ?>
            <?php
            $isSub = !empty($rt['submission']);
            $subStatus = $isSub ? (string) ($rt['submission']['status'] ?? 'Selesai') : '';
            ?>
            <li>
              <a href="tugas.php" class="home-tugas-item <?= $isSub ? 'is-done' : '' ?>">
                <span class="home-tugas-check" aria-hidden="true">
                  <i class="bx <?= $isSub ? 'bx-check' : 'bx-time-five' ?>"></i>
                </span>
                <span class="home-tugas-text">
                  <strong><?= e($rt['title']) ?></strong>
                  <small>
                    <?= e($rt['category'] ?? '') ?>
                    <?php if (!empty($rt['due_date'])): ?>
                      • Batas <?= e(ict_format_date_id($rt['due_date'])) ?>
                    <?php endif; ?>
                  </small>
                </span>
                <span class="home-tugas-status"><?= $isSub ? e($subStatus) : 'Belum' ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <a href="tugas.php" class="btn btn-primary btn-sm" style="margin-top:0.9rem;">
        <span>Lihat Semua Tugas</span>
        <?= ict_icon('arrow-right', 16) ?>
      </a>
    </div>
  </article>
</section>

<!-- 3. Quote Sanctuary Card — Q.S Al-Mujadalah : 11 -->
<section class="quote-banner-card" aria-label="Motivasi Ilmu">
  <div class="quote-source"><?= e($settings['app_quote_source']) ?></div>
  <p class="quote-arabic" lang="ar"><?= e($settings['app_quote_arabic']) ?></p>
  <p class="quote-translation">"<?= e($settings['app_quote_translation']) ?>"</p>
</section>

<?php if (!empty($announcements)): ?>
<!-- 4. Pengumuman Aktif -->
<section class="app-card" id="pengumuman" style="margin-top:1.35rem;" aria-label="Pengumuman">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem;">
    <h2 style="font-size:1.15rem;display:flex;align-items:center;gap:0.5rem;">
      <?= ict_icon('bell', 20) ?>
      <span>Pengumuman</span>
    </h2>
    <?php if (ict_has_full_access($currentUser)): ?>
      <a href="../admin.php?tab=pengumuman" class="btn btn-outline btn-sm">Kelola Pengumuman</a>
    <?php endif; ?>
  </div>
  <div class="history-list">
    <?php foreach ($announcements as $ann): ?>
      <article class="history-item">
        <div class="history-item-head">
          <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
            <?php if (!empty($ann['is_pinned'])): ?>
              <span class="chip chip-warning"><?= ict_icon('pin', 13) ?> Disematkan</span>
            <?php endif; ?>
            <strong><?= e($ann['title']) ?></strong>
          </div>
          <small><?= e(substr((string) ($ann['created_at'] ?? ''), 0, 10)) ?></small>
        </div>
        <p style="margin-top:0.35rem;"><?= nl2br(e($ann['body'])) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($myIzinList) || !empty($myKonsulList)): ?>
<!-- 5. Status Perizinan & Konsultasi Saya -->
<section class="two-col-grid" style="margin-top:1.35rem;" aria-label="Riwayat Layanan Saya">
  <?php if (!empty($myKonsulList)): ?>
  <article class="app-card">
    <h2 style="font-size:1.05rem;margin-bottom:0.85rem;">Status Konsultasimu</h2>
    <div class="history-list">
      <?php foreach ($myKonsulList as $k): ?>
        <div class="history-item">
          <div class="history-item-head">
            <strong><?= e($k['topic']) ?></strong>
            <span class="chip <?= ($k['status'] ?? '') === 'Dibalas' ? 'chip-success' : 'chip-warning' ?>"><?= e($k['status']) ?></span>
          </div>
          <p><?= e($k['question']) ?></p>
          <?php if (!empty($k['reply_text'])): ?>
            <small style="display:block;margin-top:0.4rem;color:#7DD3FC;">Balasan: <?= e($k['reply_text']) ?></small>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </article>
  <?php endif; ?>

  <?php if (!empty($myIzinList)): ?>
  <article class="app-card">
    <h2 style="font-size:1.05rem;margin-bottom:0.85rem;">Status Perizinanmu</h2>
    <div class="history-list">
      <?php foreach ($myIzinList as $iz): ?>
        <?php
        $izCls = 'chip-warning';
        if (($iz['status'] ?? '') === 'Disetujui') $izCls = 'chip-success';
        elseif (($iz['status'] ?? '') === 'Ditolak') $izCls = 'chip-secondary';
        ?>
        <div class="history-item">
          <div class="history-item-head">
            <strong><?= e($iz['reason_type']) ?> • <?= e($iz['izin_date']) ?></strong>
            <span class="chip <?= $izCls ?>"><?= e($iz['status']) ?></span>
          </div>
          <p><?= e($iz['reason_detail']) ?></p>
          <?php if (!empty($iz['reply_note'])): ?>
            <small style="display:block;margin-top:0.4rem;color:#7DD3FC;">Catatan: <?= e($iz['reply_note']) ?></small>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </article>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- Modal Tanya Sekarang (Konsultasi) -->
<div class="modal-backdrop" id="modalKonsultasi" role="dialog" aria-modal="true" aria-labelledby="modalKonsultasiTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="modalKonsultasiTitle">Konsultasi &amp; Tanya Materi</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
        <?= ict_icon('close', 18) ?>
      </button>
    </div>
    <form method="post" action="actions/submit_action.php">
      <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
      <input type="hidden" name="action" value="konsultasi">
      <input type="hidden" name="redirect" value="../index.php">

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="k_name">Nama Lengkap</label>
          <input type="text" id="k_name" name="student_name" class="form-control" value="<?= e($currentUser['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="k_email">Email Tujuan Balasan</label>
          <input type="email" id="k_email" name="email" class="form-control" value="<?= e($currentUser['email']) ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="k_topic">Topik Pertanyaan</label>
        <input type="text" id="k_topic" name="topic" class="form-control" placeholder="contoh: Kesulitan rumus Excel atau materi AI" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="k_question">Pertanyaan Lengkap</label>
        <textarea id="k_question" name="question" class="form-control" placeholder="Tuliskan pertanyaanmu secara jelas..." required></textarea>
      </div>

      <button type="submit" class="btn btn-sky btn-block">Kirim Pertanyaan</button>
    </form>
  </div>
</div>

<!-- Modal Izin Sekarang (Perizinan) -->
<div class="modal-backdrop" id="modalIzin" role="dialog" aria-modal="true" aria-labelledby="modalIzinTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="modalIzinTitle">Formulir Perizinan Kehadiran</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
        <?= ict_icon('close', 18) ?>
      </button>
    </div>
    <form method="post" action="actions/submit_action.php">
      <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
      <input type="hidden" name="action" value="izin">
      <input type="hidden" name="redirect" value="../index.php">

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="i_name">Nama Lengkap</label>
          <input type="text" id="i_name" name="student_name" class="form-control" value="<?= e($currentUser['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="i_kelas">Kelas</label>
          <input type="text" id="i_kelas" name="kelas" class="form-control" value="<?= e($currentUser['kelas'] ?? '') ?>" placeholder="contoh: XI IPA 1" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="i_date">Tanggal Pertemuan</label>
          <input type="date" id="i_date" name="izin_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="i_type">Jenis Izin</label>
          <select id="i_type" name="reason_type" class="form-control" required>
            <option value="Sakit">Sakit</option>
            <option value="Ada Acara">Ada Acara</option>
            <option value="Keperluan Sekolah">Keperluan Sekolah</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="i_detail">Keterangan Izin</label>
        <textarea id="i_detail" name="reason_detail" class="form-control" placeholder="Tuliskan keterangan singkat alasan berhalangan hadir..." required></textarea>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Kirim Formulir Izin</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
