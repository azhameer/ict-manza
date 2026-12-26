<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

header('Content-Type: application/json; charset=UTF-8');

$currentUser = ict_current_user();
if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Silakan login terlebih dahulu.']);
    exit;
}

$uid = (int) $currentUser['id'];
$role = ict_normalize_role($currentUser['role'] ?? 'member');
$isFull = ict_has_full_access($currentUser);
$pdo = ict_db();
$action = (string) ($_REQUEST['action'] ?? '');

if ($action === 'toggle_bookmark') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Metode tidak diizinkan.']);
        exit;
    }
    if (!ict_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'Token keamanan tidak valid.']);
        exit;
    }
    $materiId = (int) ($_POST['materi_id'] ?? 0);
    if ($materiId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => 'Materi tidak valid.']);
        exit;
    }

    if ($pdo) {
        try {
            $chk = $pdo->prepare('SELECT id FROM user_bookmarks WHERE user_id = :u AND item_type = "materi" AND item_id = :m LIMIT 1');
            $chk->execute([':u' => $uid, ':m' => $materiId]);
            $existingId = (int) $chk->fetchColumn();
            if ($existingId > 0) {
                $del = $pdo->prepare('DELETE FROM user_bookmarks WHERE id = :id');
                $del->execute([':id' => $existingId]);
                echo json_encode(['ok' => true, 'bookmarked' => false, 'msg' => 'Bookmark materi dihapus.']);
            } else {
                $ins = $pdo->prepare('INSERT INTO user_bookmarks (user_id, item_type, item_id) VALUES (:u, "materi", :m)');
                $ins->execute([':u' => $uid, ':m' => $materiId]);
                echo json_encode(['ok' => true, 'bookmarked' => true, 'msg' => 'Materi ditambahkan ke Favorit.']);
            }
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Gagal menyimpan bookmark.']);
            exit;
        }
    }

    if (!isset($_SESSION['demo_bookmarks']) || !is_array($_SESSION['demo_bookmarks'])) {
        $_SESSION['demo_bookmarks'] = [];
    }
    $next = empty($_SESSION['demo_bookmarks'][$materiId]);
    if ($next) {
        $_SESSION['demo_bookmarks'][$materiId] = true;
    } else {
        unset($_SESSION['demo_bookmarks'][$materiId]);
    }
    echo json_encode(['ok' => true, 'bookmarked' => $next, 'msg' => $next ? 'Materi ditambahkan ke Favorit.' : 'Bookmark materi dihapus.']);
    exit;
}

if ($action === 'global_search') {
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) {
        echo json_encode(['ok' => true, 'items' => []]);
        exit;
    }

    $items = [];
    $add = static function (string $type, string $title, string $sub, string $url, string $icon) use (&$items): void {
        $items[] = [
            'type'     => $type,
            'title'    => $title,
            'subtitle' => mb_strimwidth($sub, 0, 72, '...'),
            'url'      => $url,
            'icon'     => $icon,
        ];
    };

    $like = '%' . $q . '%';
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('SELECT id, title, summary FROM materi WHERE deleted_at IS NULL AND (title LIKE :q1 OR summary LIKE :q2) ORDER BY id DESC LIMIT 5');
            $stmt->execute([':q1' => $like, ':q2' => $like]);
            foreach ($stmt->fetchAll() as $r) {
                $add('Materi', (string) $r['title'], (string) $r['summary'], 'materi.php?q=' . urlencode($q), 'bx bx-book-open');
            }

            $stmt = $pdo->prepare('SELECT id, title, description FROM tugas WHERE deleted_at IS NULL AND (title LIKE :q1 OR description LIKE :q2) ORDER BY id DESC LIMIT 5');
            $stmt->execute([':q1' => $like, ':q2' => $like]);
            foreach ($stmt->fetchAll() as $r) {
                $add('Tugas', (string) $r['title'], (string) $r['description'], 'tugas.php', 'bx bx-task');
            }

            $stmt = $pdo->prepare('SELECT id, full_name, kelas, role FROM users WHERE full_name LIKE :q1 OR kelas LIKE :q2 OR role LIKE :q3 ORDER BY full_name ASC LIMIT 5');
            $stmt->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
            foreach ($stmt->fetchAll() as $r) {
                $add('Anggota', (string) $r['full_name'], trim((string) $r['kelas'] . ' • ' . ict_role_name((string) $r['role'])), 'anggota.php?q=' . urlencode((string) $r['full_name']), 'bx bx-user');
            }
        } catch (Throwable $e) {
            // Lewati jika ada kendala query
        }
    }

    foreach (ict_get_announcements($role, 6, true) as $ann) {
        $hay = strtolower((string) $ann['title'] . ' ' . (string) $ann['body']);
        if (str_contains($hay, strtolower($q))) {
            $add('Pengumuman', (string) $ann['title'], (string) $ann['body'], 'index.php#pengumuman', 'bx bx-bell');
        }
    }

    $pages = [
        ['Beranda', 'Halaman utama aplikasi', 'index.php', 'bx bx-home-alt'],
        ['Absensi', 'Presensi tanda tangan digital', 'absensi.php', 'bx bx-pen'],
        ['Materi', 'Modul belajar AI, Coding, Microsoft App', 'materi.php', 'bx bx-book-open'],
        ['Tugas', 'Daftar tugas dan pengumpulan', 'tugas.php', 'bx bx-task'],
        ['Anggota', 'Direktori anggota ICT MANZA', 'anggota.php', 'bx bx-group'],
        ['Kritik & Saran', 'Kirim atau tinjau masukan', 'kritik-saran.php', 'bx bx-message-square-dots'],
        ['Akun', 'Profil, banner, kata sandi', 'akun.php', 'bx bx-user'],
    ];
    if ($isFull) {
        $pages[] = ['Panel Admin', 'Pengaturan web, pengguna, pengumuman, layanan', '../admin.php', 'bx bx-shield-quarter'];
        $pages[] = ['Pengumuman', 'Kelola pengumuman anggota', '../admin.php?tab=pengumuman', 'bx bx-bell'];
        $pages[] = ['Layanan', 'Kotak masuk perizinan & konsultasi', '../admin.php?tab=layanan', 'bx bx-inbox'];
        $pages[] = ['Sampah', 'Pulihkan materi & tugas terhapus', '../admin.php?tab=sampah', 'bx bx-trash'];
    }
    foreach ($pages as [$title, $sub, $url, $icon]) {
        if (stripos($title . ' ' . $sub, $q) !== false) {
            $add('Halaman', $title, $sub, $url, $icon);
        }
    }

    echo json_encode(['ok' => true, 'items' => array_slice($items, 0, 12)]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'msg' => 'Aksi tidak dikenali.']);
