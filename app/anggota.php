<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Koneksi Teman';
$activeMenu = 'anggota';
$meId = (int) $currentUser['id'];
$meKelas = trim((string) ($currentUser['kelas'] ?? ''));
$isFull = ict_has_full_access($currentUser);
$csrf = ict_csrf_token();
$query = trim((string) ($_GET['q'] ?? ''));

$activeTab = (string) ($_GET['tab'] ?? 'rekomendasi');
if (!in_array($activeTab, ['teman', 'permintaan', 'rekomendasi'], true)) {
    $activeTab = 'rekomendasi';
}

$connectedFriends = [];
$incomingRequests = [];
$outgoingRequests = [];
$recommendations = [];
$unreadCounts = [];

$pdo = ict_db();
if ($pdo) {
    try {
        // Ambil semua pengguna lain yang tidak dibatasi
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, email, nohp, kelas, bio, avatar_url, banner_color, role, is_banned, avatar_initials, last_activity
             FROM users
             WHERE id <> :me
             ORDER BY full_name ASC'
        );
        $stmt->execute([':me' => $meId]);
        $others = $stmt->fetchAll() ?: [];

        // Ambil relasi pertemanan terkait user saat ini
        $fStmt = $pdo->prepare(
            'SELECT requester_id, addressee_id, status
             FROM friendships
             WHERE requester_id = :me1 OR addressee_id = :me2'
        );
        $fStmt->execute([':me1' => $meId, ':me2' => $meId]);
        $relMap = [];
        foreach ($fStmt->fetchAll() ?: [] as $row) {
            $req = (int) $row['requester_id'];
            $add = (int) $row['addressee_id'];
            $otherId = ($req === $meId) ? $add : $req;
            $relMap[$otherId] = [
                'status'    => (string) $row['status'],
                'direction' => ($req === $meId) ? 'outgoing' : 'incoming',
            ];
        }

        // Ambil jumlah pesan belum dibaca per teman
        $uStmt = $pdo->prepare(
            'SELECT sender_id, COUNT(*) AS total
             FROM direct_messages
             WHERE receiver_id = :me AND is_read = 0
             GROUP BY sender_id'
        );
        $uStmt->execute([':me' => $meId]);
        foreach ($uStmt->fetchAll() ?: [] as $uRow) {
            $unreadCounts[(int) $uRow['sender_id']] = (int) $uRow['total'];
        }

        foreach ($others as $u) {
            $uid = (int) $u['id'];
            $rel = $relMap[$uid] ?? null;
            if ($rel) {
                if ($rel['status'] === 'accepted') {
                    $u['unread'] = $unreadCounts[$uid] ?? 0;
                    $connectedFriends[] = $u;
                } elseif ($rel['direction'] === 'incoming') {
                    $incomingRequests[] = $u;
                } else {
                    $outgoingRequests[] = $u;
                }
            } else {
                // Skor rekomendasi sederhana: satu kelas diprioritaskan
                $sameKelas = ($meKelas !== '' && strcasecmp($meKelas, trim((string) ($u['kelas'] ?? ''))) === 0);
                $u['rec_reason'] = $sameKelas ? 'Satu kelas denganmu' : ict_role_name(ict_normalize_role($u['role'] ?? 'member'));
                $u['rec_score'] = $sameKelas ? 2 : 1;
                $recommendations[] = $u;
            }
        }

        // Urutkan rekomendasi: satu kelas dulu, lalu nama
        usort($recommendations, static function (array $a, array $b): int {
            if ($a['rec_score'] !== $b['rec_score']) {
                return $b['rec_score'] <=> $a['rec_score'];
            }
            return strcasecmp((string) $a['full_name'], (string) $b['full_name']);
        });

        // Jika sudah punya teman atau ada permintaan masuk dan tidak memilih tab manual, tampilkan yang paling relevan
        if (!isset($_GET['tab'])) {
            if (!empty($incomingRequests)) {
                $activeTab = 'permintaan';
            } elseif (!empty($connectedFriends)) {
                $activeTab = 'teman';
            } else {
                $activeTab = 'rekomendasi';
            }
        }
    } catch (Throwable $e) {
        // Biarkan array kosong bila terjadi kendala
    }
}

$totalUnread = array_sum($unreadCounts);

function ict_render_member_avatar(array $u): string
{
    $init = $u['avatar_initials'] ?: ict_initials($u['full_name'] ?? 'IM');
    if (!empty($u['avatar_url'])) {
        return '<img src="../' . e(ict_safe_url($u['avatar_url'])) . '" alt="' . e($u['full_name']) . '" class="avatar-img-fit">';
    }
    return '<span>' . e($init) . '</span>';
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div>
    <h1>Koneksi Teman</h1>
    <p>Temukan rekomendasi teman, kelola koneksi, dan kirim pesan pribadi antar individu yang sudah saling terhubung.</p>
  </div>
  <div class="page-header-actions">
    <input type="search" id="anggotaSearch" class="form-control page-header-search" value="<?= e($query) ?>" placeholder="Cari nama atau kelas...">
    <?php if ($isFull): ?>
      <a href="../admin.php?tab=pengguna" class="btn btn-primary btn-sm">
        <?= ict_icon('settings', 16) ?>
        <span>Kelola Pengguna</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Tab Navigasi Koneksi -->
<div class="filter-pills" id="connectionTabs" role="tablist">
  <button type="button" class="filter-pill <?= $activeTab === 'teman' ? 'active' : '' ?>" data-conn-tab="teman" role="tab">
    Teman Terhubung (<?= count($connectedFriends) ?>)
    <?php if ($totalUnread > 0): ?>
      <span class="conn-tab-badge"><?= $totalUnread ?></span>
    <?php endif; ?>
  </button>
  <button type="button" class="filter-pill <?= $activeTab === 'permintaan' ? 'active' : '' ?>" data-conn-tab="permintaan" role="tab">
    Permintaan (<?= count($incomingRequests) ?>)
  </button>
  <button type="button" class="filter-pill <?= $activeTab === 'rekomendasi' ? 'active' : '' ?>" data-conn-tab="rekomendasi" role="tab">
    Rekomendasi Teman (<?= count($recommendations) ?>)
  </button>
</div>

<!-- PANEL 1: TEMAN TERHUBUNG + CHAT PRIBADI 1-LAWAN-1 -->
<section class="conn-panel" data-conn-panel="teman" <?= $activeTab !== 'teman' ? 'hidden' : '' ?>>
  <?php if (empty($connectedFriends)): ?>
    <div class="app-card" style="text-align:center;padding:2.4rem 1.5rem;">
      <div style="color:var(--primary);margin-bottom:0.55rem;"><?= ict_icon('group', 40) ?></div>
      <h2 style="font-size:1.18rem;margin-bottom:0.35rem;">Belum Ada Teman Terhubung</h2>
      <p style="color:var(--text-secondary);font-size:0.9rem;max-width:440px;margin:0 auto 1.1rem;">
        Mulai kirim permintaan pertemanan dari tab <strong>Rekomendasi Teman</strong> untuk bisa saling mengobrol secara pribadi.
      </p>
      <button type="button" class="btn btn-primary btn-sm" data-switch-tab="rekomendasi">Lihat Rekomendasi Teman</button>
    </div>
  <?php else: ?>
    <div class="anggota-grid">
      <?php foreach ($connectedFriends as $m): ?>
        <?php
        $mId = (int) $m['id'];
        $mRole = ict_normalize_role($m['role'] ?? 'member');
        $isFullMember = in_array($mRole, ict_full_access_roles(), true);
        $unread = (int) ($m['unread'] ?? 0);
        $maskedEmail = ict_mask_email($m['email'] ?? '');
        $maskedPhone = ict_mask_phone($m['nohp'] ?? '');
        ?>
        <article
          class="anggota-card conn-card-item"
          data-search="<?= e(strtolower(($m['full_name'] ?? '') . ' ' . ($m['kelas'] ?? '') . ' ' . ict_role_name($mRole))) ?>"
        >
          <div class="anggota-card-top" style="<?= ict_banner_style($m, '../') ?>"></div>
          <div class="anggota-card-body">
            <div class="anggota-avatar-row">
              <div class="anggota-avatar"><?= ict_render_member_avatar($m) ?></div>
              <div style="display:flex;gap:0.35rem;flex-wrap:wrap;justify-content:flex-end;">
                <span class="chip chip-success">Terhubung</span>
                <span class="chip <?= $isFullMember ? 'chip-secondary' : 'chip-primary' ?>"><?= e(ict_role_name($mRole)) ?></span>
              </div>
            </div>

            <h3><?= e($m['full_name']) ?></h3>
            <small class="anggota-kelas"><?= e($m['kelas'] ?: '-') ?></small>
            <?php if (!empty($m['bio'])): ?>
              <p class="anggota-bio"><?= e($m['bio']) ?></p>
            <?php endif; ?>

            <div class="conn-card-actions">
              <button
                type="button"
                class="btn btn-primary btn-sm"
                style="flex:1;"
                data-open-chat
                data-friend-id="<?= $mId ?>"
                data-friend-name="<?= e($m['full_name']) ?>"
                data-friend-meta="<?= e(($m['kelas'] ?: '-') . ' • ' . ict_role_name($mRole)) ?>"
                data-friend-avatar="<?= !empty($m['avatar_url']) ? '../' . e(ict_safe_url($m['avatar_url'])) : '' ?>"
                data-friend-initials="<?= e($m['avatar_initials'] ?: ict_initials($m['full_name'])) ?>"
              >
                <i class="bx bx-message-rounded-dots" aria-hidden="true"></i>
                <span>Chat</span>
                <span class="conn-unread-pill" data-unread-badge="<?= $mId ?>" <?= $unread > 0 ? '' : 'hidden' ?>><?= $unread ?></span>
              </button>
              <form method="post" action="actions/social_action.php" onsubmit="return confirm('Putuskan koneksi pertemanan dengan <?= e(addslashes($m['full_name'])) ?>?');">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="remove_friend">
                <input type="hidden" name="target_id" value="<?= $mId ?>">
                <button type="submit" class="btn btn-outline btn-sm" title="Putuskan koneksi" aria-label="Putuskan koneksi">
                  <i class="bx bx-user-x" aria-hidden="true"></i>
                </button>
              </form>
            </div>

            <?php if ($isFull): ?>
              <div class="anggota-contact-list">
                <div class="anggota-contact-row">
                  <i class="bx bx-envelope" aria-hidden="true"></i>
                  <span class="contact-val" data-masked="<?= e($maskedEmail) ?>" data-full="<?= e($m['email'] ?? '-') ?>"><?= e($maskedEmail) ?></span>
                  <button type="button" class="contact-eye-btn" data-reveal-toggle aria-label="Tampilkan email"><i class="bx bx-show"></i></button>
                </div>
                <div class="anggota-contact-row">
                  <i class="bx bx-phone" aria-hidden="true"></i>
                  <span class="contact-val" data-masked="<?= e($maskedPhone) ?>" data-full="<?= e($m['nohp'] ?: '-') ?>"><?= e($maskedPhone) ?></span>
                  <?php if (!empty($m['nohp'])): ?>
                    <button type="button" class="contact-eye-btn" data-reveal-toggle aria-label="Tampilkan nomor HP"><i class="bx bx-show"></i></button>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- PANEL 2: PERMINTAAN PERTEMANAN (MASUK & KELUAR) -->
<section class="conn-panel" data-conn-panel="permintaan" <?= $activeTab !== 'permintaan' ? 'hidden' : '' ?>>
  <div class="app-card" style="margin-bottom:1.25rem;">
    <h2 style="font-size:1.12rem;margin-bottom:0.9rem;">Permintaan Masuk (<?= count($incomingRequests) ?>)</h2>
    <?php if (empty($incomingRequests)): ?>
      <div class="alert alert-info" style="margin-bottom:0;">Belum ada permintaan pertemanan masuk.</div>
    <?php else: ?>
      <div class="conn-req-list">
        <?php foreach ($incomingRequests as $m): ?>
          <?php $mRole = ict_normalize_role($m['role'] ?? 'member'); ?>
          <article class="conn-req-item conn-card-item" data-search="<?= e(strtolower(($m['full_name'] ?? '') . ' ' . ($m['kelas'] ?? ''))) ?>">
            <div class="conn-req-user">
              <div class="anggota-avatar sm"><?= ict_render_member_avatar($m) ?></div>
              <div>
                <strong><?= e($m['full_name']) ?></strong>
                <small><?= e(($m['kelas'] ?: '-') . ' • ' . ict_role_name($mRole)) ?></small>
              </div>
            </div>
            <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
              <form method="post" action="actions/social_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="accept_request">
                <input type="hidden" name="target_id" value="<?= (int) $m['id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">Terima</button>
              </form>
              <form method="post" action="actions/social_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="reject_request">
                <input type="hidden" name="target_id" value="<?= (int) $m['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">Tolak</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($outgoingRequests)): ?>
    <div class="app-card">
      <h2 style="font-size:1.12rem;margin-bottom:0.9rem;">Menunggu Konfirmasi (<?= count($outgoingRequests) ?>)</h2>
      <div class="conn-req-list">
        <?php foreach ($outgoingRequests as $m): ?>
          <?php $mRole = ict_normalize_role($m['role'] ?? 'member'); ?>
          <article class="conn-req-item conn-card-item" data-search="<?= e(strtolower(($m['full_name'] ?? '') . ' ' . ($m['kelas'] ?? ''))) ?>">
            <div class="conn-req-user">
              <div class="anggota-avatar sm"><?= ict_render_member_avatar($m) ?></div>
              <div>
                <strong><?= e($m['full_name']) ?></strong>
                <small><?= e(($m['kelas'] ?: '-') . ' • ' . ict_role_name($mRole)) ?></small>
              </div>
            </div>
            <form method="post" action="actions/social_action.php">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="cancel_request">
              <input type="hidden" name="target_id" value="<?= (int) $m['id'] ?>">
              <button type="submit" class="btn btn-outline btn-sm">Batalkan</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- PANEL 3: REKOMENDASI TEMAN -->
<section class="conn-panel" data-conn-panel="rekomendasi" <?= $activeTab !== 'rekomendasi' ? 'hidden' : '' ?>>
  <div class="filter-pills" id="roleFilterBar" style="margin-bottom:1rem;">
    <button type="button" class="filter-pill active" data-role-filter="all">Semua Peran</button>
    <?php foreach (ict_all_roles() as $r): ?>
      <button type="button" class="filter-pill" data-role-filter="<?= e($r) ?>"><?= e(ict_role_name($r)) ?></button>
    <?php endforeach; ?>
  </div>

  <?php if (empty($recommendations)): ?>
    <div class="app-card">
      <div class="alert alert-info" style="margin-bottom:0;">Semua anggota lain sudah terhubung atau sedang menunggu konfirmasi.</div>
    </div>
  <?php else: ?>
    <div class="anggota-grid" id="recommendationGrid">
      <?php foreach ($recommendations as $m): ?>
        <?php
        $mRole = ict_normalize_role($m['role'] ?? 'member');
        $isFullMember = in_array($mRole, ict_full_access_roles(), true);
        $maskedEmail = ict_mask_email($m['email'] ?? '');
        $maskedPhone = ict_mask_phone($m['nohp'] ?? '');
        ?>
        <article
          class="anggota-card conn-card-item"
          data-role="<?= e($mRole) ?>"
          data-search="<?= e(strtolower(($m['full_name'] ?? '') . ' ' . ($m['kelas'] ?? '') . ' ' . ict_role_name($mRole))) ?>"
        >
          <div class="anggota-card-top" style="<?= ict_banner_style($m, '../') ?>"></div>
          <div class="anggota-card-body">
            <div class="anggota-avatar-row">
              <div class="anggota-avatar"><?= ict_render_member_avatar($m) ?></div>
              <span class="chip <?= $isFullMember ? 'chip-secondary' : 'chip-primary' ?>"><?= e(ict_role_name($mRole)) ?></span>
            </div>

            <h3><?= e($m['full_name']) ?></h3>
            <small class="anggota-kelas"><?= e(($m['kelas'] ?: '-') . ' • ' . ($m['rec_reason'] ?? '')) ?></small>
            <?php if (!empty($m['bio'])): ?>
              <p class="anggota-bio"><?= e($m['bio']) ?></p>
            <?php endif; ?>

            <div class="conn-card-actions">
              <form method="post" action="actions/social_action.php" style="flex:1;">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="send_request">
                <input type="hidden" name="target_id" value="<?= (int) $m['id'] ?>">
                <button type="submit" class="btn btn-sky btn-sm btn-block">
                  <i class="bx bx-user-plus" aria-hidden="true"></i>
                  <span>Tambah Teman</span>
                </button>
              </form>
            </div>

            <?php if ($isFull): ?>
              <div class="anggota-contact-list">
                <div class="anggota-contact-row">
                  <i class="bx bx-envelope" aria-hidden="true"></i>
                  <span class="contact-val" data-masked="<?= e($maskedEmail) ?>" data-full="<?= e($m['email'] ?? '-') ?>"><?= e($maskedEmail) ?></span>
                  <button type="button" class="contact-eye-btn" data-reveal-toggle aria-label="Tampilkan email"><i class="bx bx-show"></i></button>
                </div>
                <div class="anggota-contact-row">
                  <i class="bx bx-phone" aria-hidden="true"></i>
                  <span class="contact-val" data-masked="<?= e($maskedPhone) ?>" data-full="<?= e($m['nohp'] ?: '-') ?>"><?= e($maskedPhone) ?></span>
                  <?php if (!empty($m['nohp'])): ?>
                    <button type="button" class="contact-eye-btn" data-reveal-toggle aria-label="Tampilkan nomor HP"><i class="bx bx-show"></i></button>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Modal Chat Pribadi 1-lawan-1 (Hanya untuk teman yang saling terhubung) -->
<div class="modal-backdrop" id="modalPrivateChat" role="dialog" aria-modal="true" aria-labelledby="chatFriendName">
  <div class="modal-card dm-modal-card">
    <div class="dm-modal-head">
      <div class="dm-friend-info">
        <div class="anggota-avatar sm" id="chatFriendAvatar">IM</div>
        <div>
          <h3 id="chatFriendName">Teman</h3>
          <small id="chatFriendMeta">Obrolan pribadi</small>
        </div>
      </div>
      <button type="button" class="modal-close" id="closeChatBtn" data-close-modal aria-label="Tutup chat">
        <?= ict_icon('close', 20) ?>
      </button>
    </div>

    <div class="dm-messages-area" id="chatMessages" aria-live="polite">
      <div class="dm-empty">Memuat percakapan pribadi...</div>
    </div>

    <form class="dm-composer" id="chatForm">
      <input type="text" id="chatInput" class="form-control" maxlength="1500" placeholder="Tulis pesan pribadi..." autocomplete="off" required>
      <button type="submit" class="btn btn-primary btn-sm" id="chatSendBtn" aria-label="Kirim pesan">
        <i class="bx bx-send" aria-hidden="true"></i>
        <span>Kirim</span>
      </button>
    </form>
  </div>
</div>

<script>
(function () {
  const CSRF = '<?= e($csrf) ?>';
  const tabs = document.querySelectorAll('#connectionTabs [data-conn-tab]');
  const panels = document.querySelectorAll('[data-conn-panel]');
  const searchEl = document.getElementById('anggotaSearch');
  const rolePills = document.querySelectorAll('#roleFilterBar [data-role-filter]');
  let activeRole = 'all';

  function switchTab(name) {
    tabs.forEach((t) => t.classList.toggle('active', t.getAttribute('data-conn-tab') === name));
    panels.forEach((p) => { p.hidden = p.getAttribute('data-conn-panel') !== name; });
  }

  tabs.forEach((t) => t.addEventListener('click', () => switchTab(t.getAttribute('data-conn-tab'))));
  document.querySelectorAll('[data-switch-tab]').forEach((b) => {
    b.addEventListener('click', () => switchTab(b.getAttribute('data-switch-tab')));
  });

  function applyFilters() {
    const q = (searchEl?.value || '').trim().toLowerCase();
    document.querySelectorAll('.conn-card-item').forEach((card) => {
      const cardRole = card.getAttribute('data-role');
      const roleOk = !cardRole || activeRole === 'all' || cardRole === activeRole;
      const qOk = q === '' || (card.getAttribute('data-search') || '').includes(q);
      card.style.display = (roleOk && qOk) ? '' : 'none';
    });
  }

  rolePills.forEach((pill) => {
    pill.addEventListener('click', () => {
      rolePills.forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      activeRole = pill.getAttribute('data-role-filter') || 'all';
      applyFilters();
    });
  });
  searchEl?.addEventListener('input', applyFilters);

  // Reveal kontak tersamar (khusus full-access)
  document.querySelectorAll('[data-reveal-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const span = btn.closest('.anggota-contact-row')?.querySelector('.contact-val');
      const icon = btn.querySelector('i');
      if (!span) return;
      const showing = span.getAttribute('data-shown') === '1';
      span.textContent = showing ? (span.getAttribute('data-masked') || '-') : (span.getAttribute('data-full') || '-');
      span.setAttribute('data-shown', showing ? '0' : '1');
      if (icon) icon.className = showing ? 'bx bx-show' : 'bx bx-hide';
    });
  });

  // ========================================================================
  // Chat Pribadi 1-lawan-1
  // ========================================================================
  const modal = document.getElementById('modalPrivateChat');
  const msgBox = document.getElementById('chatMessages');
  const chatForm = document.getElementById('chatForm');
  const chatInput = document.getElementById('chatInput');
  const fName = document.getElementById('chatFriendName');
  const fMeta = document.getElementById('chatFriendMeta');
  const fAvatar = document.getElementById('chatFriendAvatar');

  let activeFriendId = 0;
  let lastMsgId = 0;
  let pollTimer = null;

  function esc(str) {
    return String(str || '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

  function renderBubble(m) {
    const cls = m.mine ? 'dm-bubble mine' : 'dm-bubble theirs';
    return '<div class="' + cls + '">' +
      '<div class="dm-bubble-text">' + esc(m.body).replace(/\n/g, '<br>') + '</div>' +
      '<div class="dm-bubble-meta">' + esc(m.time) + (m.mine ? (m.is_read ? ' • Dibaca' : ' • Terkirim') : '') + '</div>' +
    '</div>';
  }

  async function loadMessages(incremental) {
    if (!activeFriendId) return;
    try {
      const url = 'actions/social_action.php?action=fetch_messages&friend_id=' + activeFriendId +
        (incremental && lastMsgId > 0 ? '&after_id=' + lastMsgId : '');
      const res = await fetch(url, { credentials: 'same-origin' });
      const data = await res.json();
      if (!data.ok) {
        if (!incremental) {
          msgBox.innerHTML = '<div class="dm-empty">' + esc(data.msg || 'Tidak dapat memuat pesan.') + '</div>';
        }
        return;
      }
      const list = Array.isArray(data.messages) ? data.messages : [];
      if (!incremental) {
        if (list.length === 0) {
          msgBox.innerHTML = '<div class="dm-empty">Belum ada pesan. Mulailah menyapa temanmu!</div>';
          lastMsgId = 0;
          return;
        }
        msgBox.innerHTML = list.map(renderBubble).join('');
        lastMsgId = list[list.length - 1].id || 0;
        msgBox.scrollTop = msgBox.scrollHeight;
      } else if (list.length > 0) {
        const empty = msgBox.querySelector('.dm-empty');
        if (empty) empty.remove();
        list.forEach((m) => {
          msgBox.insertAdjacentHTML('beforeend', renderBubble(m));
          if (m.id > lastMsgId) lastMsgId = m.id;
        });
        msgBox.scrollTop = msgBox.scrollHeight;
      }
    } catch (e) {}
  }

  function stopPolling() {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
    activeFriendId = 0;
  }

  document.querySelectorAll('[data-open-chat]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeFriendId = Number(btn.getAttribute('data-friend-id') || 0);
      lastMsgId = 0;
      fName.textContent = btn.getAttribute('data-friend-name') || 'Teman';
      fMeta.textContent = (btn.getAttribute('data-friend-meta') || '') + ' • Chat pribadi';
      const avUrl = btn.getAttribute('data-friend-avatar') || '';
      const avInit = btn.getAttribute('data-friend-initials') || 'IM';
      fAvatar.innerHTML = avUrl
        ? '<img src="' + esc(avUrl) + '" alt="" class="avatar-img-fit">'
        : '<span>' + esc(avInit) + '</span>';

      // Sembunyikan badge unread pada kartu teman ini
      const badge = document.querySelector('[data-unread-badge="' + activeFriendId + '"]');
      if (badge) { badge.hidden = true; badge.textContent = '0'; }

      msgBox.innerHTML = '<div class="dm-empty">Memuat percakapan pribadi...</div>';
      modal.classList.add('open');
      loadMessages(false);
      chatInput.focus();

      if (pollTimer) clearInterval(pollTimer);
      pollTimer = setInterval(() => loadMessages(true), 3000);
    });
  });

  document.getElementById('closeChatBtn')?.addEventListener('click', stopPolling);
  modal?.addEventListener('click', (e) => { if (e.target === modal) stopPolling(); });

  chatForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = chatInput.value.trim();
    if (!text || !activeFriendId) return;
    chatInput.value = '';
    const fd = new FormData();
    fd.append('action', 'send_message');
    fd.append('ajax', '1');
    fd.append('csrf_token', CSRF);
    fd.append('friend_id', String(activeFriendId));
    fd.append('body', text);

    try {
      const res = await fetch('actions/social_action.php', { method: 'POST', body: fd, credentials: 'same-origin' });
      const data = await res.json();
      if (data.ok && data.message) {
        const empty = msgBox.querySelector('.dm-empty');
        if (empty) empty.remove();
        msgBox.insertAdjacentHTML('beforeend', renderBubble(data.message));
        lastMsgId = Math.max(lastMsgId, data.message.id || 0);
        msgBox.scrollTop = msgBox.scrollHeight;
      } else {
        alert(data.msg || 'Pesan gagal dikirim.');
      }
    } catch (err) {
      alert('Koneksi bermasalah. Pesan belum terkirim.');
    }
  });

  applyFilters();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
