<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Materi';
$activeMenu = 'materi';
$isAdmin = ict_can_manage_content($currentUser);
$materiList = ict_get_materi((int) $currentUser['id']);
$initialQuery = trim((string) ($_GET['q'] ?? ''));
$selectedCategory = trim((string) ($_GET['kategori'] ?? 'all'));
$allowedCategories = ['all', 'favorit', 'AI', 'Coding', 'Microsoft App'];
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = 'all';
}
$csrf = ict_csrf_token();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Materi Pembelajaran</h1>
    <p>Pelajari modul terstruktur ICT MANZA di bidang Aplikasi AI, Coding, dan Microsoft App.</p>
  </div>
  <div class="page-header-actions">
    <input type="search" id="materiSearch" class="form-control page-header-search" value="<?= e($initialQuery) ?>" placeholder="Cari judul materi...">
    <?php if ($isAdmin): ?>
      <button type="button" class="btn btn-primary btn-sm" data-open-materi-modal data-id="0">
        <i class="bx bx-plus" aria-hidden="true"></i>
        <span>Tambah Materi</span>
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="filter-pills" data-filter-group="materi">
  <button type="button" class="filter-pill <?= $selectedCategory === 'all' ? 'active' : '' ?>" data-filter="all">Semua Materi</button>
  <button type="button" class="filter-pill <?= $selectedCategory === 'favorit' ? 'active' : '' ?>" data-filter="favorit"><i class="bx bxs-bookmark" style="margin-right:0.25rem;"></i>Favorit</button>
  <button type="button" class="filter-pill <?= $selectedCategory === 'AI' ? 'active' : '' ?>" data-filter="AI">Aplikasi AI</button>
  <button type="button" class="filter-pill <?= $selectedCategory === 'Coding' ? 'active' : '' ?>" data-filter="Coding">Coding</button>
  <button type="button" class="filter-pill <?= $selectedCategory === 'Microsoft App' ? 'active' : '' ?>" data-filter="Microsoft App">Microsoft App</button>
</div>

<div class="app-card-grid">
  <?php foreach ($materiList as $m): ?>
    <?php
    $imgPath = (string) ($m['image_url'] ?? 'assets/img/activity-ai.svg');
    $ctype = (string) ($m['content_type'] ?? 'link');
    $pdfUrl = !empty($m['pdf_url']) ? '../' . ltrim((string) $m['pdf_url'], '/') : '';
    $canvaUrl = !empty($m['canva_embed']) ? ict_extract_canva_embed_url((string) $m['canva_embed']) : '';
    $ytUrl = !empty($m['youtube_embed']) ? ict_extract_youtube_embed_url((string) $m['youtube_embed']) : '';
    $isFav = !empty($m['is_bookmarked']);
    $hidden = ($selectedCategory === 'favorit' && !$isFav) || ($selectedCategory !== 'all' && $selectedCategory !== 'favorit' && $m['category'] !== $selectedCategory);
    $hasEmbed = ($ctype === 'pdf' && $pdfUrl !== '') || ($ctype === 'canva' && $canvaUrl !== '') || ($ctype === 'youtube' && $ytUrl !== '');
    $btnText = 'Lihat Ringkasan';
    if ($ctype === 'pdf' && $pdfUrl !== '') $btnText = 'Buka PDF';
    elseif ($ctype === 'canva' && $canvaUrl !== '') $btnText = 'Buka Presentasi';
    elseif ($ctype === 'youtube' && $ytUrl !== '') $btnText = 'Tonton Video';
    ?>
    <article
      class="materi-card"
      data-filter-item="materi"
      data-category="<?= e($m['category']) ?>"
      data-bookmarked="<?= $isFav ? '1' : '0' ?>"
      style="<?= $hidden ? 'display:none;' : '' ?>"
    >
      <div class="materi-thumb">
        <img src="../<?= e($imgPath) ?>" alt="<?= e($m['title']) ?>" loading="lazy">
        <button
          type="button"
          class="materi-fav-btn <?= $isFav ? 'active' : '' ?>"
          data-bookmark-btn
          data-materi-id="<?= (int) $m['id'] ?>"
          data-csrf="<?= e($csrf) ?>"
          aria-label="<?= $isFav ? 'Hapus dari favorit' : 'Simpan ke favorit' ?>"
          title="<?= $isFav ? 'Hapus dari favorit' : 'Simpan ke favorit' ?>"
        >
          <i class="bx <?= $isFav ? 'bxs-bookmark' : 'bx-bookmark' ?>" aria-hidden="true"></i>
        </button>
      </div>
      <div class="materi-body">
        <div class="materi-meta">
          <span class="chip chip-primary"><?= e($m['category']) ?></span>
          <span class="chip chip-secondary"><?= e($m['level']) ?></span>
          <?php if ($ctype === 'pdf' && $pdfUrl !== ''): ?>
            <span class="chip chip-success">PDF</span>
          <?php elseif ($ctype === 'canva' && $canvaUrl !== ''): ?>
            <span class="chip chip-warning">Canva</span>
          <?php elseif ($ctype === 'youtube' && $ytUrl !== ''): ?>
            <span class="chip" style="background:rgba(244,63,94,0.16);color:#FDA4AF;border:1px solid rgba(244,63,94,0.34);">YouTube</span>
          <?php endif; ?>
        </div>
        <h3><?= e($m['title']) ?></h3>
        <p><?= e($m['summary']) ?></p>

        <div style="display:flex;gap:0.45rem;flex-wrap:wrap;align-items:center;">
          <button
            type="button"
            class="btn btn-outline btn-sm"
            data-open-modal="modalDetailMateri<?= (int) $m['id'] ?>"
          >
            <span><?= e($btnText) ?></span>
            <?= ict_icon('arrow-right', 16) ?>
          </button>

          <?php if ($isAdmin): ?>
            <button
              type="button"
              class="btn btn-outline btn-sm"
              data-open-materi-modal
              data-id="<?= (int) $m['id'] ?>"
              data-title="<?= e($m['title']) ?>"
              data-category="<?= e($m['category']) ?>"
              data-level="<?= e($m['level']) ?>"
              data-duration="<?= e($m['duration']) ?>"
              data-summary="<?= e($m['summary']) ?>"
              data-image="<?= e($imgPath) ?>"
              data-ctype="<?= e($ctype) ?>"
              data-pdf="<?= e($m['pdf_url'] ?? '') ?>"
              data-canva="<?= e($m['canva_embed'] ?? '') ?>"
              data-yt="<?= e($m['youtube_embed'] ?? '') ?>"
              data-res="<?= e($m['resource_url'] ?? '#') ?>"
              data-sort="<?= (int) ($m['sort_order'] ?? 0) ?>"
              title="Edit materi"
            >Edit</button>
            <form method="post" action="actions/manage_action.php" onsubmit="return confirm('Hapus materi ini?');">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="delete_materi">
              <input type="hidden" name="redirect" value="../materi.php">
              <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <button type="submit" class="btn btn-sm" style="background:rgba(244,63,94,0.14);color:#FDA4AF;border:1px solid rgba(244,63,94,0.35);">Hapus</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>

    <div class="modal-backdrop" id="modalDetailMateri<?= (int) $m['id'] ?>" role="dialog" aria-modal="true">
      <div class="modal-card" style="width:min(100%, <?= $hasEmbed ? '860px' : '560px' ?>);">
        <div class="modal-header">
          <h3><?= e($m['title']) ?></h3>
          <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
            <?= ict_icon('close', 20) ?>
          </button>
        </div>
        <div class="modal-body-text">
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1rem;">
            <span class="chip chip-primary"><?= e($m['category']) ?></span>
            <span class="chip chip-secondary"><?= e($m['level']) ?></span>
            <span class="chip chip-success"><?= e($m['duration']) ?></span>
          </div>
          <p><?= e($m['summary']) ?></p>

          <?php if ($ctype === 'pdf' && $pdfUrl !== ''): ?>
            <div style="margin-top:1rem;border-radius:12px;overflow:hidden;border:1px solid var(--border-subtle);height:520px;background:#0F172A;">
              <iframe src="<?= e($pdfUrl) ?>" title="<?= e($m['title']) ?>" style="width:100%;height:100%;border:0;"></iframe>
            </div>
            <a href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" style="margin-top:0.85rem;">Unduh / Buka PDF</a>
          <?php elseif ($ctype === 'canva' && $canvaUrl !== ''): ?>
            <div style="position:relative;width:100%;aspect-ratio:16/9;margin-top:1rem;border-radius:12px;overflow:hidden;border:1px solid var(--border-subtle);background:#0F172A;">
              <iframe src="<?= e($canvaUrl) ?>" title="<?= e($m['title']) ?>" allowfullscreen allow="fullscreen" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;border:0;"></iframe>
            </div>
          <?php elseif ($ctype === 'youtube' && $ytUrl !== ''): ?>
            <div style="position:relative;width:100%;aspect-ratio:16/9;margin-top:1rem;border-radius:12px;overflow:hidden;border:1px solid var(--border-subtle);background:#000;">
              <iframe src="<?= e($ytUrl) ?>?rel=0&amp;playsinline=1" title="<?= e($m['title']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0;"></iframe>
            </div>
          <?php elseif (!empty($m['resource_url']) && $m['resource_url'] !== '#'): ?>
            <a href="<?= e(ict_safe_url($m['resource_url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" style="margin-top:0.5rem;">Buka Lampiran Modul</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($isAdmin): ?>
  <!-- Modal CRUD Materi (Khusus Pengurus) -->
  <div class="modal-backdrop" id="modalMateriForm" role="dialog" aria-modal="true">
    <div class="modal-card" style="width:min(100%, 620px);">
      <div class="modal-header">
        <h3 id="materiModalTitle">Tambah Materi</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= ict_icon('close', 20) ?></button>
      </div>
      <form method="post" action="actions/manage_action.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_materi">
        <input type="hidden" name="redirect" value="../materi.php">
        <input type="hidden" name="id" id="mat_id" value="0">
        <input type="hidden" name="existing_pdf_url" id="mat_existing_pdf" value="">

        <div class="form-group">
          <label class="form-label" for="mat_title">Judul Materi</label>
          <input type="text" id="mat_title" name="title" class="form-control" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="mat_category">Kategori</label>
            <select id="mat_category" name="category" class="form-control">
              <option value="AI">AI</option>
              <option value="Coding">Coding</option>
              <option value="Microsoft App">Microsoft App</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="mat_level">Tingkat</label>
            <select id="mat_level" name="level" class="form-control">
              <option value="Dasar">Dasar</option>
              <option value="Menengah">Menengah</option>
              <option value="Lanjutan">Lanjutan</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="mat_duration">Durasi</label>
            <input type="text" id="mat_duration" name="duration" class="form-control" value="45 Menit">
          </div>
          <div class="form-group">
            <label class="form-label" for="mat_ctype">Sumber Materi</label>
            <select id="mat_ctype" name="content_type" class="form-control">
              <option value="canva">Embed Canva</option>
              <option value="youtube">Embed YouTube</option>
              <option value="pdf">Upload PDF</option>
              <option value="link">Tautan Biasa</option>
            </select>
          </div>
        </div>

        <div class="form-group" id="groupPdf" style="display:none;">
          <label class="form-label" for="mat_pdf">Unggah File PDF (Maks. 15 MB)</label>
          <input type="file" id="mat_pdf" name="pdf_file" class="form-control" accept="application/pdf">
        </div>

        <div class="form-group" id="groupCanva">
          <label class="form-label" for="mat_canva">Tautan / Kode Embed Canva</label>
          <textarea id="mat_canva" name="canva_embed" class="form-control" rows="2" placeholder="https://www.canva.com/design/.../view?embed"></textarea>
        </div>

        <div class="form-group" id="groupYoutube" style="display:none;">
          <label class="form-label" for="mat_yt">Tautan / Kode Embed YouTube</label>
          <input type="text" id="mat_yt" name="youtube_embed" class="form-control" placeholder="https://www.youtube.com/embed/... atau https://youtu.be/...">
        </div>

        <div class="form-group" id="groupLink" style="display:none;">
          <label class="form-label" for="mat_res">Tautan Materi</label>
          <input type="url" id="mat_res" name="resource_url" class="form-control" placeholder="https://...">
        </div>

        <div class="form-group">
          <label class="form-label" for="mat_summary">Ringkasan Materi</label>
          <textarea id="mat_summary" name="summary" class="form-control" rows="3" required></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="mat_image">Gambar Sampul</label>
            <input type="text" id="mat_image" name="image_url" class="form-control" value="assets/img/activity-ai.svg">
          </div>
          <div class="form-group">
            <label class="form-label" for="mat_sort">Urutan</label>
            <input type="number" id="mat_sort" name="sort_order" class="form-control" value="0">
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Simpan Materi</button>
      </form>
    </div>
  </div>

  <script>
  (function () {
    const matModal = document.getElementById('modalMateriForm');
    const ctypeSel = document.getElementById('mat_ctype');
    function syncSource() {
      if (!ctypeSel) return;
      const v = ctypeSel.value;
      document.getElementById('groupPdf').style.display = v === 'pdf' ? '' : 'none';
      document.getElementById('groupCanva').style.display = v === 'canva' ? '' : 'none';
      document.getElementById('groupYoutube').style.display = v === 'youtube' ? '' : 'none';
      document.getElementById('groupLink').style.display = v === 'link' ? '' : 'none';
    }
    ctypeSel?.addEventListener('change', syncSource);
    document.querySelectorAll('[data-open-materi-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!matModal) return;
        const isEdit = Number(btn.getAttribute('data-id') || 0) > 0;
        document.getElementById('materiModalTitle').textContent = isEdit ? 'Edit Materi' : 'Tambah Materi';
        document.getElementById('mat_id').value = btn.getAttribute('data-id') || '0';
        document.getElementById('mat_title').value = btn.getAttribute('data-title') || '';
        document.getElementById('mat_category').value = btn.getAttribute('data-category') || 'AI';
        document.getElementById('mat_level').value = btn.getAttribute('data-level') || 'Dasar';
        document.getElementById('mat_duration').value = btn.getAttribute('data-duration') || '45 Menit';
        document.getElementById('mat_summary').value = btn.getAttribute('data-summary') || '';
        document.getElementById('mat_image').value = btn.getAttribute('data-image') || 'assets/img/activity-ai.svg';
        document.getElementById('mat_ctype').value = btn.getAttribute('data-ctype') || 'canva';
        document.getElementById('mat_existing_pdf').value = btn.getAttribute('data-pdf') || '';
        document.getElementById('mat_canva').value = btn.getAttribute('data-canva') || '';
        document.getElementById('mat_yt').value = btn.getAttribute('data-yt') || '';
        document.getElementById('mat_res').value = btn.getAttribute('data-res') || '#';
        document.getElementById('mat_sort').value = btn.getAttribute('data-sort') || '0';
        syncSource();
        matModal.classList.add('open');
      });
    });
  })();
  </script>
<?php endif; ?>

<script>
(function () {
  // Bookmark materi (semua role)
  document.querySelectorAll('[data-bookmark-btn]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.getAttribute('data-materi-id');
      const csrf = btn.getAttribute('data-csrf');
      const fd = new FormData();
      fd.append('action', 'toggle_bookmark');
      fd.append('materi_id', id);
      fd.append('csrf_token', csrf);
      try {
        const res = await fetch('actions/api_action.php', { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await res.json();
        if (data.ok) {
          const active = Boolean(data.bookmarked);
          btn.classList.toggle('active', active);
          const icon = btn.querySelector('i');
          if (icon) icon.className = active ? 'bx bxs-bookmark' : 'bx bx-bookmark';
          btn.closest('.materi-card')?.setAttribute('data-bookmarked', active ? '1' : '0');
        }
      } catch (e) {}
    });
  });

  // Override filter pills agar mendukung tab Favorit
  const pills = document.querySelectorAll('[data-filter-group="materi"] .filter-pill');
  const cards = document.querySelectorAll('[data-filter-item="materi"]');
  pills.forEach((pill) => {
    pill.addEventListener('click', () => {
      const f = pill.getAttribute('data-filter');
      if (f === 'favorit') {
        cards.forEach((card) => {
          card.style.display = card.getAttribute('data-bookmarked') === '1' ? '' : 'none';
        });
      }
    });
  });

  // Terapkan query awal ?q= dari pencarian global
  const searchInput = document.getElementById('materiSearch');
  if (searchInput && searchInput.value.trim() !== '') {
    searchInput.dispatchEvent(new Event('input'));
  }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
