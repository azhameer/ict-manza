<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Absensi';
$activeMenu = 'absensi';
$isAdmin = ict_has_full_access($currentUser);
$today = date('Y-m-d');
$pdo = ict_db();

$activeSession = null;
$closedSessions = [];
$activeAttendees = [];
$attendeesBySession = [];
$myHistory = [];
$myActiveEntry = null;

if ($pdo) {
    try {
        $sessRows = $pdo->query('SELECT * FROM absensi_sessions ORDER BY id DESC')->fetchAll();
        foreach ($sessRows as $s) {
            if (($s['status'] ?? '') === 'aktif' && $activeSession === null) {
                $activeSession = $s;
            } else {
                $closedSessions[] = $s;
            }
        }

        if ($isAdmin) {
            $allAbs = $pdo->query('SELECT * FROM absensi ORDER BY absen_date DESC, absen_time DESC')->fetchAll();
            foreach ($allAbs as $a) {
                $sid = (int) ($a['session_id'] ?? 0);
                if ($activeSession && $sid === (int) $activeSession['id']) {
                    $activeAttendees[] = $a;
                }
                $attendeesBySession[$sid][] = $a;
            }
        } else {
            $stmt = $pdo->prepare(
                'SELECT a.*, s.title AS session_title
                 FROM absensi a
                 LEFT JOIN absensi_sessions s ON s.id = a.session_id
                 WHERE a.user_id = :uid
                 ORDER BY a.absen_date DESC, a.absen_time DESC
                 LIMIT 20'
            );
            $stmt->execute([':uid' => $currentUser['id']]);
            $myHistory = $stmt->fetchAll();

            if ($activeSession) {
                foreach ($myHistory as $h) {
                    if ((int) ($h['session_id'] ?? 0) === (int) $activeSession['id']) {
                        $myActiveEntry = $h;
                        break;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Lewati jika belum ada data
    }
} else {
    $demoSessions = $_SESSION['demo_absensi_sessions'] ?? [];
    foreach ($demoSessions as $s) {
        if (($s['status'] ?? '') === 'aktif' && $activeSession === null) {
            $activeSession = $s;
        } else {
            $closedSessions[] = $s;
        }
    }
    $demoRows = $_SESSION['demo_absensi'] ?? [];
    foreach ($demoRows as $r) {
        $sid = (int) ($r['session_id'] ?? 0);
        if ($isAdmin) {
            if ($activeSession && $sid === (int) $activeSession['id']) {
                $activeAttendees[] = $r;
            }
            $attendeesBySession[$sid][] = $r;
        } elseif (($r['user_id'] ?? 0) === $currentUser['id']) {
            $myHistory[] = $r;
            if ($activeSession && $sid === (int) $activeSession['id']) {
                $myActiveEntry = $r;
            }
        }
    }
}

$nextSessionNumber = ($activeSession ? 1 : 0) + count($closedSessions) + 1;
$activeSid = $activeSession ? (int) $activeSession['id'] : 0;
$csrf = ict_csrf_token();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Absensi Kehadiran</h1>
    <p><?= $isAdmin ? 'Kelola sesi absensi dan pantau tanda tangan kehadiran anggota di setiap sesi.' : 'Bubuhkan tanda tangan digital untuk mencatat kehadiranmu pada sesi yang sedang dibuka.' ?></p>
  </div>
  <div style="display:flex;gap:0.55rem;flex-wrap:wrap;align-items:center;">
    <?php if ($isAdmin): ?>
      <a href="actions/export_action.php?type=absensi" class="btn btn-outline btn-sm">
        <?= ict_icon('download', 16) ?>
        <span>Export Semua CSV</span>
      </a>
    <?php endif; ?>
    <span class="chip chip-primary"><?= e(ict_format_date_id($today)) ?></span>
  </div>
</div>

<?php if ($isAdmin): ?>
  <?php if (!$activeSession): ?>
    <section class="app-card" style="margin-bottom:1.5rem;">
      <h2 style="font-size:1.2rem;margin-bottom:0.45rem;">Buat Sesi Absensi Baru</h2>
      <p style="color:var(--text-secondary);font-size:0.9rem;margin-bottom:1.15rem;">
        Saat ini tidak ada sesi absensi yang sedang berjalan. Buat sesi baru untuk membuka presensi tanda tangan.
      </p>

      <form method="post" action="actions/absensi_action.php" style="display:flex;gap:0.85rem;flex-wrap:wrap;align-items:flex-end;">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="session_op" value="create">
        <div class="form-group" style="flex:1;min-width:240px;margin-bottom:0;">
          <label class="form-label" for="session_title">Nama Sesi</label>
          <input type="text" id="session_title" name="title" class="form-control" value="Sesi <?= $nextSessionNumber ?>" placeholder="contoh: Sesi 1" required>
        </div>
        <button type="submit" class="btn btn-primary">
          <?= ict_icon('pen', 18) ?>
          <span>Mulai Sesi Absen</span>
        </button>
      </form>
    </section>
  <?php else: ?>
    <div class="app-card" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1.35rem;border-color:rgba(16,185,129,0.38);">
      <div>
        <span class="chip chip-success" style="margin-bottom:0.35rem;">Sesi Berlangsung</span>
        <h2 style="font-size:1.28rem;"><?= e($activeSession['title']) ?></h2>
        <small style="color:var(--text-secondary);">Dibuka pukul <?= e(substr((string) ($activeSession['started_at'] ?? ''), 11, 5)) ?> • <?= count($activeAttendees) ?> Hadir</small>
      </div>
      <form method="post" action="actions/absensi_action.php" onsubmit="return confirm('Tutup sesi absensi ini? Riwayat dan tanda tangan akan tersimpan.');">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="session_op" value="close">
        <input type="hidden" name="session_id" value="<?= $activeSid ?>">
        <button type="submit" class="btn btn-sm" style="background:rgba(244,63,94,0.18);color:#FDA4AF;border:1px solid rgba(244,63,94,0.4);">
          Akhiri &amp; Tutup Sesi
        </button>
      </form>
    </div>

    <section class="app-card" style="margin-bottom:1.5rem;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;margin-bottom:1.1rem;">
        <h2 style="font-size:1.15rem;">Daftar Hadir &amp; Tanda Tangan — <?= e($activeSession['title']) ?></h2>
        <span class="chip chip-success"><?= count($activeAttendees) ?> Hadir</span>
      </div>

      <?php if (empty($activeAttendees)): ?>
        <div class="alert alert-info" style="margin-bottom:0;">
          Belum ada anggota yang mengisi tanda tangan pada sesi ini.
        </div>
      <?php else: ?>
        <div class="signature-grid">
          <?php foreach ($activeAttendees as $row): ?>
            <article class="signature-thumb-card">
              <div class="signature-thumb-box">
                <?php if (!empty($row['signature_url'])): ?>
                  <img src="../<?= e(ict_safe_url($row['signature_url'])) ?>" alt="Tanda tangan <?= e($row['student_name']) ?>">
                <?php else: ?>
                  <span style="color:#64748B;font-size:0.8rem;">Tidak ada tanda tangan</span>
                <?php endif; ?>
              </div>
              <div class="signature-thumb-meta">
                <strong><?= e($row['student_name']) ?></strong>
                <small><?= e($row['kelas'] ?: '-') ?> • <?= e($row['status'] ?? 'Hadir') ?> • <?= e(substr((string) ($row['absen_time'] ?? ''), 0, 5)) ?></small>
                <?php if (!empty($row['note'])): ?>
                  <small style="display:block;color:#7DD3FC;"><?= e($row['note']) ?></small>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Riwayat Sesi Selesai -->
  <section class="app-card">
    <h2 style="font-size:1.15rem;margin-bottom:1.1rem;">Riwayat Sesi Absensi</h2>
    <?php if (empty($closedSessions)): ?>
      <div class="alert alert-info" style="margin-bottom:0;">
        Belum ada riwayat sesi yang selesai.
      </div>
    <?php else: ?>
      <div class="history-list">
        <?php foreach ($closedSessions as $cs): ?>
          <?php
          $csId = (int) $cs['id'];
          $csRows = $attendeesBySession[$csId] ?? [];
          ?>
          <article class="history-item">
            <div class="history-item-head">
              <div>
                <strong><?= e($cs['title']) ?></strong>
                <div style="font-size:0.78rem;color:var(--text-muted);margin-top:0.15rem;">
                  <?= e(ict_format_date_id($cs['session_date'])) ?> •
                  <?= e(substr((string) ($cs['started_at'] ?? ''), 11, 5)) ?> - <?= e(substr((string) ($cs['ended_at'] ?? ''), 11, 5)) ?>
                </div>
              </div>
              <div style="display:flex;gap:0.45rem;align-items:center;flex-wrap:wrap;">
                <a href="actions/export_action.php?type=absensi&amp;session_id=<?= $csId ?>" class="btn btn-outline btn-sm" style="padding:0.28rem 0.65rem;font-size:0.78rem;">Export CSV</a>
                <span class="chip chip-primary"><?= count($csRows) ?> Tercatat</span>
                <span class="chip chip-secondary">Selesai</span>
              </div>
            </div>

            <?php if (!empty($csRows)): ?>
              <div class="signature-grid" style="margin-top:0.85rem;">
                <?php foreach ($csRows as $attendee): ?>
                  <div class="signature-thumb-card compact">
                    <div class="signature-thumb-box">
                      <?php if (!empty($attendee['signature_url'])): ?>
                        <img src="../<?= e(ict_safe_url($attendee['signature_url'])) ?>" alt="TTD <?= e($attendee['student_name']) ?>">
                      <?php endif; ?>
                    </div>
                    <div class="signature-thumb-meta">
                      <strong><?= e($attendee['student_name']) ?></strong>
                      <small><?= e($attendee['kelas'] ?: '-') ?> • <?= e(substr((string) ($attendee['absen_time'] ?? ''), 0, 5)) ?></small>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <small>Tidak ada anggota yang tercatat hadir pada sesi ini.</small>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

<?php else: ?>
  <!-- TAMPILAN SISWA: TANDA TANGAN DIGITAL -->
  <?php if (!$activeSession): ?>
    <section class="app-card" style="text-align:center;padding:2.5rem 1.5rem;margin-bottom:1.35rem;">
      <div style="color:var(--primary);margin-bottom:0.65rem;">
        <?= ict_icon('clock', 44) ?>
      </div>
      <h2 style="font-size:1.3rem;margin-bottom:0.4rem;">Belum Ada Sesi Absensi Aktif</h2>
      <p style="color:var(--text-secondary);max-width:460px;margin-inline:auto;font-size:0.92rem;">
        Saat ini pengurus belum membuka sesi absensi. Silakan periksa kembali ketika kegiatan berlangsung.
      </p>
    </section>
  <?php elseif ($myActiveEntry): ?>
    <section class="app-card" style="text-align:center;padding:2.2rem 1.5rem;margin-bottom:1.35rem;border-color:rgba(16,185,129,0.4);">
      <div style="color:#34D399;margin-bottom:0.5rem;">
        <?= ict_icon('check', 46) ?>
      </div>
      <h2 style="font-size:1.3rem;margin-bottom:0.35rem;">Kamu Sudah Hadir</h2>
      <p style="color:var(--text-secondary);font-size:0.92rem;margin-bottom:1.1rem;">
        Tanda tanganmu pada <strong><?= e($activeSession['title']) ?></strong> sudah tercatat.
      </p>
      <?php if (!empty($myActiveEntry['signature_url'])): ?>
        <div class="signature-thumb-box" style="max-width:280px;margin-inline:auto;">
          <img src="../<?= e(ict_safe_url($myActiveEntry['signature_url'])) ?>" alt="Tanda tanganmu">
        </div>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <section class="app-card" style="margin-bottom:1.35rem;border-color:rgba(56,189,248,0.35);">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.1rem;">
        <div>
          <span class="chip chip-success" style="margin-bottom:0.3rem;">Sesi Dibuka</span>
          <h2 style="font-size:1.2rem;"><?= e($activeSession['title']) ?></h2>
        </div>
        <span style="color:var(--text-secondary);font-size:0.86rem;">Mulai <?= e(substr((string) ($activeSession['started_at'] ?? ''), 11, 5)) ?></span>
      </div>

      <form method="post" action="actions/absensi_action.php" id="signatureForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="signature_data" id="signatureData" value="">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="attendance_status">Status Kehadiran</label>
            <select id="attendance_status" name="attendance_status" class="form-control">
              <option value="Hadir">Hadir</option>
              <option value="Sakit">Sakit</option>
              <option value="Izin">Izin</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="attendance_note">Keterangan (Wajib untuk Sakit / Izin)</label>
            <input type="text" id="attendance_note" name="attendance_note" class="form-control" placeholder="contoh: Izin lomba / sedang sakit">
          </div>
        </div>

        <label class="form-label">Tanda Tangan Kehadiran</label>
        <div class="signature-pad-wrap">
          <canvas id="signatureCanvas" class="signature-canvas" aria-label="Area tanda tangan digital"></canvas>
          <span class="signature-placeholder" id="sigPlaceholder">Tanda tangan di sini</span>
        </div>

        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:1rem;">
          <button type="button" class="btn btn-outline btn-sm" id="clearSigBtn">
            <?= ict_icon('trash', 17) ?>
            <span>Ulangi Tanda Tangan</span>
          </button>
          <button type="submit" class="btn btn-sky" id="submitSigBtn" style="flex:1;min-width:190px;">
            <?= ict_icon('check', 18) ?>
            <span>Kirim Tanda Tangan &amp; Hadir</span>
          </button>
        </div>
      </form>
    </section>

    <script>
      (function () {
        const canvas = document.getElementById('signatureCanvas');
        const placeholder = document.getElementById('sigPlaceholder');
        const clearBtn = document.getElementById('clearSigBtn');
        const form = document.getElementById('signatureForm');
        const dataInput = document.getElementById('signatureData');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        let drawing = false;
        let hasStroke = false;

        function resizeCanvas() {
          const rect = canvas.getBoundingClientRect();
          const dpr = Math.min(window.devicePixelRatio || 1, 2);
          canvas.width = Math.max(300, Math.floor(rect.width * dpr));
          canvas.height = Math.max(180, Math.floor(rect.height * dpr));
          ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
          ctx.lineWidth = 2.8;
          ctx.lineCap = 'round';
          ctx.lineJoin = 'round';
          ctx.strokeStyle = '#0F172A';
          hasStroke = false;
          if (placeholder) placeholder.style.opacity = '1';
        }

        function getPos(e) {
          const rect = canvas.getBoundingClientRect();
          return { x: e.clientX - rect.left, y: e.clientY - rect.top };
        }

        canvas.addEventListener('pointerdown', (e) => {
          drawing = true;
          hasStroke = true;
          if (placeholder) placeholder.style.opacity = '0';
          canvas.setPointerCapture(e.pointerId);
          const p = getPos(e);
          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
        });

        canvas.addEventListener('pointermove', (e) => {
          if (!drawing) return;
          const p = getPos(e);
          ctx.lineTo(p.x, p.y);
          ctx.stroke();
        });

        const endStroke = () => { drawing = false; };
        canvas.addEventListener('pointerup', endStroke);
        canvas.addEventListener('pointercancel', endStroke);
        canvas.addEventListener('pointerleave', endStroke);

        clearBtn?.addEventListener('click', () => {
          ctx.clearRect(0, 0, canvas.width, canvas.height);
          hasStroke = false;
          dataInput.value = '';
          if (placeholder) placeholder.style.opacity = '1';
        });

        const statusSel = document.getElementById('attendance_status');
        const noteInput = document.getElementById('attendance_note');

        form?.addEventListener('submit', (e) => {
          const st = statusSel ? statusSel.value : 'Hadir';
          if ((st === 'Sakit' || st === 'Izin') && noteInput && noteInput.value.trim() === '') {
            e.preventDefault();
            alert('Keterangan wajib diisi untuk status ' + st + '.');
            noteInput.focus();
            return;
          }
          if (st === 'Hadir' && !hasStroke) {
            e.preventDefault();
            alert('Silakan bubuhkan tanda tangan terlebih dahulu.');
            return;
          }
          if (hasStroke) {
            dataInput.value = canvas.toDataURL('image/png');
          }
        });

        resizeCanvas();
        window.addEventListener('resize', () => {
          if (!hasStroke) resizeCanvas();
        });
      })();
    </script>
  <?php endif; ?>

  <!-- Riwayat Kehadiran Siswa -->
  <section class="app-card">
    <h2 style="font-size:1.15rem;margin-bottom:1rem;">Riwayat Kehadiran</h2>
    <?php if (empty($myHistory)): ?>
      <div class="alert alert-info" style="margin-bottom:0;">
        Belum ada catatan kehadiran.
      </div>
    <?php else: ?>
      <div class="signature-grid">
        <?php foreach ($myHistory as $row): ?>
          <article class="signature-thumb-card">
            <div class="signature-thumb-box">
              <?php if (!empty($row['signature_url'])): ?>
                <img src="../<?= e(ict_safe_url($row['signature_url'])) ?>" alt="TTD <?= e($row['session_title'] ?: 'Sesi') ?>">
              <?php endif; ?>
            </div>
            <div class="signature-thumb-meta">
              <strong><?= e($row['session_title'] ?: 'Sesi Absensi') ?></strong>
              <small><?= e(ict_format_date_id($row['absen_date'])) ?> • <?= e(substr((string) ($row['absen_time'] ?? ''), 0, 5)) ?></small>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
