<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Kritik & Saran';
$activeMenu = 'kritik_saran';
$isAdmin = ict_can_manage_content($currentUser);
$csrf = ict_csrf_token();

$kritikList = [];
$pdo = ict_db();
if ($pdo) {
    try {
        if ($isAdmin) {
            $kritikList = $pdo->query('SELECT * FROM kritik_saran ORDER BY (status = "Selesai") ASC, created_at DESC')->fetchAll();
        } else {
            $stmt = $pdo->prepare('SELECT * FROM kritik_saran WHERE user_id = :uid ORDER BY created_at DESC LIMIT 15');
            $stmt->execute([':uid' => $currentUser['id']]);
            $kritikList = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        $kritikList = [];
    }
} else {
    $kritikList = $_SESSION['demo_kritik'] ?? [];
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Kritik &amp; Saran</h1>
    <p><?= $isAdmin ? 'Pantau masukan dari anggota dan tandai yang telah diselesaikan.' : 'Masukanmu sangat berarti untuk membuat kegiatan ICT MANZA semakin nyaman dan bermanfaat.' ?></p>
  </div>
  <?php if ($isAdmin): ?>
    <span class="chip chip-primary"><?= count($kritikList) ?> Masukan</span>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
  <!-- VIEWER KRITIK & SARAN KHUSUS PENGURUS + CEKLIST SELESAI -->
  <section class="app-card">
    <?php if (empty($kritikList)): ?>
      <div class="alert alert-info" style="margin-bottom:0;">
        Belum ada kritik atau saran yang masuk.
      </div>
    <?php else: ?>
      <div class="history-list">
        <?php foreach ($kritikList as $idx => $ks): ?>
          <?php $isDone = ($ks['status'] ?? '') === 'Selesai'; ?>
          <article class="history-item" style="display:flex;align-items:flex-start;gap:1rem;justify-content:space-between;flex-wrap:wrap;<?= $isDone ? 'opacity:0.68;' : '' ?>">
            <div style="display:flex;align-items:flex-start;gap:0.85rem;flex:1;min-width:240px;">
              <form method="post" action="actions/manage_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="toggle_kritik_status">
                <input type="hidden" name="redirect" value="../kritik-saran.php">
                <input type="hidden" name="id" value="<?= (int) ($ks['id'] ?? 0) ?>">
                <input type="hidden" name="demo_index" value="<?= (int) $idx ?>">
                <input type="hidden" name="new_status" value="<?= $isDone ? 'Diterima' : 'Selesai' ?>">
                <button
                  type="submit"
                  class="ks-check-btn <?= $isDone ? 'is-done' : '' ?>"
                  title="<?= $isDone ? 'Tandai belum selesai' : 'Tandai selesai' ?>"
                  aria-label="<?= $isDone ? 'Tandai belum selesai' : 'Tandai selesai' ?>"
                >
                  <i class="bx bx-check" aria-hidden="true"></i>
                </button>
              </form>

              <div>
                <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;margin-bottom:0.3rem;">
                  <strong><?= e($ks['sender_name'] ?? 'Anggota') ?></strong>
                  <span class="chip chip-primary"><?= e($ks['category'] ?? 'Lainnya') ?></span>
                  <span style="color:#FBBF24;font-size:0.88rem;"><?= str_repeat('★', (int) ($ks['rating'] ?? 5)) ?></span>
                </div>
                <p style="<?= $isDone ? 'text-decoration:line-through;' : '' ?>"><?= e($ks['message'] ?? '') ?></p>
                <small><?= e($ks['created_at'] ?? '') ?></small>
              </div>
            </div>

            <span class="chip <?= $isDone ? 'chip-success' : 'chip-secondary' ?>">
              <?= $isDone ? 'Selesai' : 'Diterima' ?>
            </span>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php else: ?>
  <!-- FORMULIR KIRIM KRITIK & SARAN (ANGGOTA) -->
  <div class="two-col-grid">
    <section class="app-card">
      <h2 style="font-size:1.2rem;margin-bottom:1.15rem;">Kirim Masukan Baru</h2>
      <form method="post" action="actions/submit_action.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="kritik_saran">
        <input type="hidden" name="redirect" value="../kritik-saran.php">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="ks_name">Nama Pengirim</label>
            <input type="text" id="ks_name" name="sender_name" class="form-control" value="<?= e($currentUser['full_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="ks_cat">Kategori</label>
            <select id="ks_cat" name="category" class="form-control">
              <option value="Materi">Materi</option>
              <option value="Fasilitas Lab">Fasilitas Lab</option>
              <option value="Pelayanan">Pelayanan</option>
              <option value="Saran Fitur">Saran Fitur</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Penilaian Kegiatan</label>
          <input type="hidden" id="ratingValue" name="rating" value="5">
          <div class="star-rating" role="radiogroup" aria-label="Beri penilaian bintang">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <button type="button" class="star-btn active" data-star="<?= $s ?>" aria-label="<?= $s ?> bintang"><?= ict_icon('star', 18) ?></button>
            <?php endfor; ?>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="ks_msg">Pesan Kritik atau Saran</label>
          <textarea id="ks_msg" name="message" class="form-control" placeholder="Tuliskan masukan, usulan materi, atau evaluasi kegiatan secara sopan..." required></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Kirim Kritik &amp; Saran</button>
      </form>
    </section>

    <section class="app-card">
      <h2 style="font-size:1.2rem;margin-bottom:1.15rem;">Riwayat Masukanmu</h2>
      <?php if (empty($kritikList)): ?>
        <div class="alert alert-info" style="margin-bottom:0;">
          Belum ada kritik atau saran yang dikirim.
        </div>
      <?php else: ?>
        <div class="history-list">
          <?php foreach ($kritikList as $item): ?>
            <article class="history-item">
              <div class="history-item-head">
                <span class="chip chip-primary"><?= e($item['category']) ?></span>
                <span class="chip chip-success"><?= e($item['status'] ?? 'Diterima') ?></span>
              </div>
              <p><?= e($item['message']) ?></p>
              <small>
                Penilaian: <?= str_repeat('★', (int) ($item['rating'] ?? 5)) ?>
                • <?= e($item['created_at'] ?? date('Y-m-d')) ?>
              </small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
