<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Tugas';
$activeMenu = 'tugas';
$isAdmin = ict_can_manage_content($currentUser);
$isFull = ict_has_full_access($currentUser);
$tugasList = ict_get_tugas((int) $currentUser['id']);
$csrf = ict_csrf_token();

$subsByTugas = [];
if ($isFull) {
    $pdo = ict_db();
    if ($pdo) {
        try {
            $subRows = $pdo->query(
                'SELECT ts.*, u.full_name, u.kelas
                 FROM tugas_submissions ts
                 INNER JOIN users u ON u.id = ts.user_id
                 ORDER BY ts.submitted_at DESC'
            )->fetchAll() ?: [];
            foreach ($subRows as $sr) {
                $subsByTugas[(int) $sr['tugas_id']][] = $sr;
            }
        } catch (Throwable $e) {
            $subsByTugas = [];
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Tugas &amp; Latihan</h1>
    <p><?= $isAdmin ? 'Tambah, ubah, atau hapus tugas lengkap dengan tautan quiz, bahan unduhan, maupun drive pengumpulan.' : 'Pantau latihan, kerjakan quiz, unduh bahan praktik, atau kirimkan hasil karyamu.' ?></p>
  </div>
  <div style="display:flex;gap:0.55rem;flex-wrap:wrap;align-items:center;">
    <?php if ($isFull): ?>
      <a href="actions/export_action.php?type=tugas" class="btn btn-outline btn-sm">
        <?= ict_icon('download', 16) ?>
        <span>Export Rekap Nilai</span>
      </a>
    <?php endif; ?>
    <?php if ($isAdmin): ?>
      <button type="button" class="btn btn-primary btn-sm" data-open-tugas-modal data-id="0">
        <i class="bx bx-plus" aria-hidden="true"></i>
        <span>Tambah Tugas</span>
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="filter-pills" data-filter-group="tugas">
  <button type="button" class="filter-pill active" data-filter="all">Semua Tugas</button>
  <button type="button" class="filter-pill" data-filter="belum">Belum Dikumpulkan</button>
  <button type="button" class="filter-pill" data-filter="selesai">Sudah Dikumpulkan</button>
</div>

<div class="tugas-list">
  <?php foreach ($tugasList as $tugas): ?>
    <?php
    $sub = $tugas['submission'] ?? null;
    $statusKey = $sub ? 'selesai' : 'belum';
    $taskType = (string) ($tugas['task_type'] ?? 'umum');
    $rawUrl = trim((string) ($tugas['external_url'] ?? ''));
    $extUrl = '';
    if ($rawUrl !== '' && $rawUrl !== '#') {
        if (str_starts_with($rawUrl, 'assets/')) {
            $extUrl = '../' . $rawUrl;
        } elseif (preg_match('#^https?://#i', $rawUrl)) {
            $extUrl = $rawUrl;
        }
    }

    $typeLabels = [
        'quiz'    => ['chip' => 'Quiz',              'btn' => 'Buka Quiz'],
        'drive'   => ['chip' => 'Drive Pengumpulan', 'btn' => 'Buka Drive'],
        'file'    => ['chip' => 'Bahan Unduhan',     'btn' => 'Unduh Bahan'],
        'youtube' => ['chip' => 'Video Praktek',     'btn' => 'Tonton Video'],
        'canva'   => ['chip' => 'Panduan Canva',     'btn' => 'Buka Panduan'],
        'umum'    => ['chip' => 'Latihan',           'btn' => 'Buka Tautan'],
    ];
    $tMeta = $typeLabels[$taskType] ?? $typeLabels['umum'];
    ?>
    <article class="tugas-card" data-filter-item="tugas" data-status="<?= $statusKey ?>">
      <?php if (!empty($tugas['image_url'])): ?>
        <div class="tugas-thumb">
          <img src="../<?= e(ict_safe_url($tugas['image_url'])) ?>" alt="<?= e($tugas['title']) ?>" loading="lazy">
        </div>
      <?php endif; ?>
      <div class="tugas-info">
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
          <span class="chip chip-primary"><?= e($tugas['category']) ?></span>
          <span class="chip chip-secondary"><?= e($tMeta['chip']) ?></span>
          <?php if (!$isAdmin): ?>
            <?php if ($sub): ?>
              <span class="chip chip-success"><?= e($sub['status']) ?></span>
            <?php else: ?>
              <span class="chip chip-warning">Belum Dikumpulkan</span>
            <?php endif; ?>
          <?php endif; ?>
          <span class="chip chip-secondary"><?= (int) $tugas['points'] ?> Poin</span>
        </div>

        <h3><?= e($tugas['title']) ?></h3>
        <p><?= e($tugas['description']) ?></p>

        <?php if (!empty($tugas['due_date'])): ?>
          <div class="tugas-due">
            <?= ict_icon('calendar', 15) ?>
            <span>Batas waktu: <?= e(ict_format_date_id($tugas['due_date'])) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!$isAdmin && $sub && ($sub['score'] !== null || !empty($sub['feedback']) || !empty($sub['file_url']))): ?>
          <div style="margin-top:0.55rem;padding:0.55rem 0.75rem;border-radius:10px;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.28);font-size:0.84rem;display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
            <?php if ($sub['score'] !== null): ?>
              <strong style="color:#6EE7B7;">Nilai: <?= (int) $sub['score'] ?>/100</strong>
            <?php endif; ?>
            <?php if (!empty($sub['feedback'])): ?>
              <span style="color:#CBD5E1;">Catatan: <?= e($sub['feedback']) ?></span>
            <?php endif; ?>
            <?php if (!empty($sub['file_url'])): ?>
              <a href="../<?= e(ict_safe_url($sub['file_url'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#7DD3FC;font-weight:700;">Lihat Berkas</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <?php if ($extUrl !== ''): ?>
          <a
            href="<?= e($extUrl) ?>"
            <?= $taskType === 'file' ? 'download' : 'target="_blank" rel="noopener noreferrer"' ?>
            class="btn btn-sky btn-sm"
          >
            <span><?= e($tMeta['btn']) ?></span>
            <?= ict_icon($taskType === 'file' ? 'download' : 'arrow-right', 16) ?>
          </a>
        <?php endif; ?>

        <?php if ($isFull): ?>
          <?php $tSubs = $subsByTugas[(int) $tugas['id']] ?? []; ?>
          <button
            type="button"
            class="btn btn-outline btn-sm"
            data-open-modal="modalGradeTugas<?= (int) $tugas['id'] ?>"
          >
            Pengumpulan (<?= count($tSubs) ?>)
          </button>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
          <button
            type="button"
            class="btn btn-outline btn-sm"
            data-open-tugas-modal
            data-id="<?= (int) $tugas['id'] ?>"
            data-title="<?= e($tugas['title']) ?>"
            data-category="<?= e($tugas['category']) ?>"
            data-type="<?= e($taskType) ?>"
            data-url="<?= e($rawUrl) ?>"
            data-image="<?= e((string) ($tugas['image_url'] ?? '')) ?>"
            data-desc="<?= e($tugas['description']) ?>"
            data-due="<?= e($tugas['due_date'] ?? '') ?>"
            data-points="<?= (int) ($tugas['points'] ?? 100) ?>"
          >Edit</button>
          <form method="post" action="actions/manage_action.php" onsubmit="return confirm('Hapus tugas ini?');">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete_tugas">
            <input type="hidden" name="redirect" value="../tugas.php">
            <input type="hidden" name="id" value="<?= (int) $tugas['id'] ?>">
            <button type="submit" class="btn btn-sm" style="background:rgba(244,63,94,0.14);color:#FDA4AF;border:1px solid rgba(244,63,94,0.35);">Hapus</button>
          </form>
        <?php else: ?>
          <button
            type="button"
            class="btn <?= $sub ? 'btn-outline' : 'btn-primary' ?> btn-sm"
            data-open-modal="modalSubmitTugas"
            data-tugas-id="<?= (int) $tugas['id'] ?>"
            data-tugas-title="<?= e($tugas['title']) ?>"
          >
            <?= $sub ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas' ?>
          </button>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<?php if ($isAdmin): ?>
  <!-- Modal CRUD Tugas (Khusus Pengurus) -->
  <div class="modal-backdrop" id="modalTugasForm" role="dialog" aria-modal="true">
    <div class="modal-card" style="width:min(100%, 600px);">
      <div class="modal-header">
        <h3 id="tugasModalTitle">Tambah Tugas</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= ict_icon('close', 20) ?></button>
      </div>
      <form method="post" action="actions/manage_action.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_tugas">
        <input type="hidden" name="redirect" value="../tugas.php">
        <input type="hidden" name="id" id="tg_id" value="0">

        <div class="form-group">
          <label class="form-label" for="tg_title">Judul Tugas</label>
          <input type="text" id="tg_title" name="title" class="form-control" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="tg_category">Kategori</label>
            <select id="tg_category" name="category" class="form-control">
              <option value="AI">AI</option>
              <option value="Coding">Coding</option>
              <option value="Microsoft App">Microsoft App</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="tg_type">Jenis Tugas</label>
            <select id="tg_type" name="task_type" class="form-control">
              <option value="drive">Drive Pengumpulan</option>
              <option value="quiz">Link Quiz</option>
              <option value="file">Bahan Unduhan</option>
              <option value="youtube">Video Praktek</option>
              <option value="canva">Panduan Canva</option>
              <option value="umum">Latihan Umum</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="tg_url">Tautan Quiz / Drive / Bahan</label>
          <input type="text" id="tg_url" name="external_url" class="form-control" placeholder="https://drive.google.com/... atau tautan quiz">
        </div>

        <div class="form-group">
          <label class="form-label" for="tg_image">Gambar Thumbnail (Opsional)</label>
          <input type="text" id="tg_image" name="image_url" class="form-control" placeholder="assets/img/galeri-tugas/...">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="tg_due">Batas Waktu (Opsional)</label>
            <input type="date" id="tg_due" name="due_date" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="tg_points">Poin</label>
            <input type="number" id="tg_points" name="points" class="form-control" value="100" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="tg_desc">Deskripsi Tugas</label>
          <textarea id="tg_desc" name="description" class="form-control" rows="3" required></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Simpan Tugas</button>
      </form>
    </div>
  </div>

  <script>
  (function () {
    const tgModal = document.getElementById('modalTugasForm');
    document.querySelectorAll('[data-open-tugas-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!tgModal) return;
        const isEdit = Number(btn.getAttribute('data-id') || 0) > 0;
        document.getElementById('tugasModalTitle').textContent = isEdit ? 'Edit Tugas' : 'Tambah Tugas';
        document.getElementById('tg_id').value = btn.getAttribute('data-id') || '0';
        document.getElementById('tg_title').value = btn.getAttribute('data-title') || '';
        document.getElementById('tg_category').value = btn.getAttribute('data-category') || 'AI';
        document.getElementById('tg_type').value = btn.getAttribute('data-type') || 'drive';
        document.getElementById('tg_url').value = btn.getAttribute('data-url') || '';
        document.getElementById('tg_image').value = btn.getAttribute('data-image') || '';
        document.getElementById('tg_desc').value = btn.getAttribute('data-desc') || '';
        document.getElementById('tg_due').value = btn.getAttribute('data-due') || '';
        document.getElementById('tg_points').value = btn.getAttribute('data-points') || '100';
        tgModal.classList.add('open');
      });
    });
  })();
  </script>
<?php endif; ?>

<?php if ($isFull): ?>
  <?php foreach ($tugasList as $tugas): ?>
    <?php $tSubs = $subsByTugas[(int) $tugas['id']] ?? []; ?>
    <div class="modal-backdrop" id="modalGradeTugas<?= (int) $tugas['id'] ?>" role="dialog" aria-modal="true">
      <div class="modal-card" style="width:min(100%, 760px);">
        <div class="modal-header">
          <div>
            <h3>Pengumpulan — <?= e($tugas['title']) ?></h3>
            <small style="color:var(--text-secondary);"><?= count($tSubs) ?> pengumpulan masuk</small>
          </div>
          <div style="display:flex;gap:0.45rem;align-items:center;">
            <a href="actions/export_action.php?type=tugas&amp;id=<?= (int) $tugas['id'] ?>" class="btn btn-outline btn-sm">Export CSV</a>
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= ict_icon('close', 20) ?></button>
          </div>
        </div>
        <?php if (empty($tSubs)): ?>
          <div class="alert alert-info" style="margin-bottom:0;">Belum ada siswa yang mengumpulkan tugas ini.</div>
        <?php else: ?>
          <div class="history-list" style="max-height:60vh;overflow-y:auto;">
            <?php foreach ($tSubs as $sr): ?>
              <article class="history-item">
                <div class="history-item-head">
                  <div>
                    <strong><?= e($sr['full_name']) ?></strong>
                    <small style="display:block;color:var(--text-muted);"><?= e($sr['kelas'] ?: '-') ?> • <?= e($sr['submitted_at']) ?></small>
                  </div>
                  <span class="chip <?= ($sr['status'] ?? '') === 'Dinilai' ? 'chip-success' : 'chip-warning' ?>">
                    <?= ($sr['status'] ?? '') === 'Dinilai' ? 'Dinilai (' . (int) ($sr['score'] ?? 0) . ')' : 'Menunggu Nilai' ?>
                  </span>
                </div>
                <?php if (!empty($sr['note'])): ?>
                  <p style="margin-top:0.35rem;"><?= e($sr['note']) ?></p>
                <?php endif; ?>
                <div style="display:flex;gap:0.55rem;flex-wrap:wrap;margin:0.45rem 0 0.7rem;">
                  <?php if (!empty($sr['link_url'])): ?>
                    <a href="<?= e(ict_safe_url($sr['link_url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Buka Tautan</a>
                  <?php endif; ?>
                  <?php if (!empty($sr['file_url'])): ?>
                    <a href="../<?= e(ict_safe_url($sr['file_url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Unduh Berkas</a>
                  <?php endif; ?>
                </div>
                <form method="post" action="actions/manage_action.php" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="grade_submission">
                  <input type="hidden" name="redirect" value="../tugas.php">
                  <input type="hidden" name="submission_id" value="<?= (int) $sr['id'] ?>">
                  <input type="number" name="score" class="form-control" min="0" max="100" value="<?= $sr['score'] !== null ? (int) $sr['score'] : '' ?>" placeholder="Nilai 0-100" style="width:110px;" required>
                  <input type="text" name="feedback" class="form-control" value="<?= e((string) ($sr['feedback'] ?? '')) ?>" placeholder="Catatan penilai (opsional)" style="flex:1;min-width:160px;">
                  <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
                </form>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!$isAdmin): ?>
  <!-- Modal Pengumpulan Tugas (Anggota) -->
  <div class="modal-backdrop" id="modalSubmitTugas" role="dialog" aria-modal="true">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Kumpulkan Tugas</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
          <?= ict_icon('close', 20) ?>
        </button>
      </div>
      <p id="submitTugasTitle" style="color:var(--primary);font-weight:700;margin-bottom:1rem;"></p>
      <form method="post" action="actions/submit_action.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(ict_csrf_token()) ?>">
        <input type="hidden" name="action" value="submit_tugas">
        <input type="hidden" name="redirect" value="../tugas.php">
        <input type="hidden" name="tugas_id" value="0">

        <div class="form-group">
          <label class="form-label" for="t_link">Tautan Hasil Karya (Opsional)</label>
          <input type="url" id="t_link" name="link_url" class="form-control" placeholder="https://drive.google.com/...">
        </div>

        <div class="form-group">
          <label class="form-label" for="t_file">Unggah Berkas (Opsional, maks. 10 MB)</label>
          <input type="file" id="t_file" name="submission_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.png,.jpg,.jpeg,.webp,.txt,.html,.css,.py">
        </div>

        <div class="form-group">
          <label class="form-label" for="t_note">Catatan Pengumpulan</label>
          <textarea id="t_note" name="note" class="form-control" placeholder="Tuliskan penjelasan singkat tentang hasil tugasmu..." required></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Simpan Pengumpulan</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
