<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' || !empty($_REQUEST['ajax'])) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(401);
        echo json_encode(['ok' => false, 'msg' => 'Silakan login terlebih dahulu.']);
        exit;
    }
    ict_redirect('../../login.php');
}

$meId = (int) $currentUser['id'];
$pdo = ict_db();
$action = (string) ($_REQUEST['action'] ?? '');
$isAjax = !empty($_REQUEST['ajax']) || in_array($action, ['fetch_messages', 'send_message', 'unread_summary'], true);

function ict_social_respond(bool $ok, string $msg, array $extra = [], int $code = 200, bool $isAjax = false): never
{
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($code);
        echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
        exit;
    }
    ict_flash_set($ok ? 'success' : 'error', $msg);
    ict_redirect('../anggota.php');
}

function ict_are_friends(PDO $pdo, int $a, int $b): bool
{
    if ($a <= 0 || $b <= 0 || $a === $b) {
        return false;
    }
    $stmt = $pdo->prepare(
        'SELECT 1 FROM friendships
         WHERE status = "accepted"
           AND ((requester_id = :a1 AND addressee_id = :b1) OR (requester_id = :b2 AND addressee_id = :a2))
         LIMIT 1'
    );
    $stmt->execute([':a1' => $a, ':b1' => $b, ':b2' => $b, ':a2' => $a]);
    return (bool) $stmt->fetchColumn();
}

if (!$pdo) {
    ict_social_respond(false, 'Hubungkan database MySQL untuk menggunakan fitur koneksi & chat.', [], 503, $isAjax);
}

// ----------------------------------------------------------------------------
// GET: Ambil pesan 1-lawan-1 atau ringkasan pesan belum dibaca
// ----------------------------------------------------------------------------
if ($action === 'fetch_messages') {
    $friendId = (int) ($_GET['friend_id'] ?? 0);
    $afterId = (int) ($_GET['after_id'] ?? 0);

    if (!ict_are_friends($pdo, $meId, $friendId)) {
        ict_social_respond(false, 'Chat pribadi hanya tersedia untuk teman yang sudah terhubung.', [], 403, true);
    }

    try {
        // Tandai pesan masuk sebagai sudah dibaca
        $upd = $pdo->prepare('UPDATE direct_messages SET is_read = 1 WHERE sender_id = :fid AND receiver_id = :me AND is_read = 0');
        $upd->execute([':fid' => $friendId, ':me' => $meId]);

        if ($afterId > 0) {
            $stmt = $pdo->prepare(
                'SELECT id, sender_id, receiver_id, body, is_read, created_at
                 FROM direct_messages
                 WHERE ((sender_id = :me1 AND receiver_id = :fid1) OR (sender_id = :fid2 AND receiver_id = :me2))
                   AND id > :after
                 ORDER BY id ASC
                 LIMIT 100'
            );
            $stmt->execute([':me1' => $meId, ':fid1' => $friendId, ':fid2' => $friendId, ':me2' => $meId, ':after' => $afterId]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, sender_id, receiver_id, body, is_read, created_at
                 FROM direct_messages
                 WHERE (sender_id = :me1 AND receiver_id = :fid1) OR (sender_id = :fid2 AND receiver_id = :me2)
                 ORDER BY id DESC
                 LIMIT 80'
            );
            $stmt->execute([':me1' => $meId, ':fid1' => $friendId, ':fid2' => $friendId, ':me2' => $meId]);
        }

        $rows = $stmt->fetchAll() ?: [];
        if ($afterId === 0) {
            $rows = array_reverse($rows);
        }

        $messages = array_map(static function (array $r) use ($meId): array {
            return [
                'id'         => (int) $r['id'],
                'mine'       => (int) $r['sender_id'] === $meId,
                'body'       => (string) $r['body'],
                'time'       => substr((string) ($r['created_at'] ?? ''), 11, 5),
                'date'       => substr((string) ($r['created_at'] ?? ''), 0, 10),
                'is_read'    => (int) ($r['is_read'] ?? 0) === 1,
            ];
        }, $rows);

        ict_social_respond(true, 'OK', ['messages' => $messages], 200, true);
    } catch (Throwable $e) {
        ict_social_respond(false, 'Gagal memuat pesan.', [], 500, true);
    }
}

if ($action === 'unread_summary') {
    try {
        $stmt = $pdo->prepare(
            'SELECT sender_id, COUNT(*) AS total
             FROM direct_messages
             WHERE receiver_id = :me AND is_read = 0
             GROUP BY sender_id'
        );
        $stmt->execute([':me' => $meId]);
        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[(string) $r['sender_id']] = (int) $r['total'];
        }
        ict_social_respond(true, 'OK', ['unread' => $map], 200, true);
    } catch (Throwable $e) {
        ict_social_respond(false, 'Gagal memuat ringkasan.', [], 500, true);
    }
}

// ----------------------------------------------------------------------------
// POST: Kelola koneksi teman & kirim chat pribadi 1-lawan-1
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ict_social_respond(false, 'Metode tidak valid.', [], 405, $isAjax);
}

if (!ict_verify_csrf($_POST['csrf_token'] ?? null)) {
    ict_social_respond(false, 'Sesi formulir tidak valid. Muat ulang halaman.', [], 403, $isAjax);
}

if ($action === 'send_message') {
    $friendId = (int) ($_POST['friend_id'] ?? 0);
    $body = trim((string) ($_POST['body'] ?? ''));

    if ($body === '') {
        ict_social_respond(false, 'Pesan tidak boleh kosong.', [], 400, true);
    }
    if (mb_strlen($body) > 1500) {
        ict_social_respond(false, 'Pesan terlalu panjang (maksimal 1500 karakter).', [], 400, true);
    }
    if (!ict_are_friends($pdo, $meId, $friendId)) {
        ict_social_respond(false, 'Anda hanya dapat mengirim pesan ke teman yang sudah terhubung.', [], 403, true);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO direct_messages (sender_id, receiver_id, body) VALUES (:s, :r, :b)');
        $stmt->execute([':s' => $meId, ':r' => $friendId, ':b' => $body]);
        $msgId = (int) $pdo->lastInsertId();
        $now = date('Y-m-d H:i:s');
        ict_social_respond(true, 'Terkirim', [
            'message' => [
                'id'      => $msgId,
                'mine'    => true,
                'body'    => $body,
                'time'    => substr($now, 11, 5),
                'date'    => substr($now, 0, 10),
                'is_read' => false,
            ],
        ], 200, true);
    } catch (Throwable $e) {
        ict_social_respond(false, 'Gagal mengirim pesan.', [], 500, true);
    }
}

$targetId = (int) ($_POST['target_id'] ?? 0);
if ($targetId <= 0 || $targetId === $meId) {
    ict_social_respond(false, 'Pengguna tujuan tidak valid.', [], 400, $isAjax);
}

// Pastikan user tujuan ada
$chkUser = $pdo->prepare('SELECT id, full_name FROM users WHERE id = :id LIMIT 1');
$chkUser->execute([':id' => $targetId]);
$targetUser = $chkUser->fetch();
if (!$targetUser) {
    ict_social_respond(false, 'Pengguna tidak ditemukan.', [], 404, $isAjax);
}

try {
    if ($action === 'send_request') {
        // Cek apakah sudah ada relasi antar keduanya
        $chk = $pdo->prepare(
            'SELECT * FROM friendships
             WHERE (requester_id = :me1 AND addressee_id = :t1) OR (requester_id = :t2 AND addressee_id = :me2)
             LIMIT 1'
        );
        $chk->execute([':me1' => $meId, ':t1' => $targetId, ':t2' => $targetId, ':me2' => $meId]);
        $existing = $chk->fetch();

        if ($existing) {
            if ($existing['status'] === 'accepted') {
                ict_social_respond(true, 'Kalian sudah terhubung sebagai teman.', [], 200, $isAjax);
            }
            if ((int) $existing['requester_id'] === $targetId) {
                // Otomatis terima jika lawan sudah mengirim permintaan lebih dulu
                $pdo->prepare('UPDATE friendships SET status = "accepted", updated_at = NOW() WHERE id = :id')->execute([':id' => $existing['id']]);
                ict_social_respond(true, 'Sekarang kamu terhubung dengan ' . $targetUser['full_name'] . '!', [], 200, $isAjax);
            }
            ict_social_respond(true, 'Permintaan pertemanan sudah dikirim sebelumnya.', [], 200, $isAjax);
        }

        $ins = $pdo->prepare('INSERT INTO friendships (requester_id, addressee_id, status) VALUES (:r, :a, "pending")');
        $ins->execute([':r' => $meId, ':a' => $targetId]);
        ict_social_respond(true, 'Permintaan pertemanan dikirim ke ' . $targetUser['full_name'] . '.', [], 200, $isAjax);
    }

    if ($action === 'accept_request') {
        $upd = $pdo->prepare('UPDATE friendships SET status = "accepted", updated_at = NOW() WHERE requester_id = :t AND addressee_id = :me AND status = "pending"');
        $upd->execute([':t' => $targetId, ':me' => $meId]);
        if ($upd->rowCount() > 0) {
            ict_social_respond(true, 'Kamu sekarang berteman dengan ' . $targetUser['full_name'] . '!', [], 200, $isAjax);
        }
        ict_social_respond(false, 'Permintaan pertemanan tidak ditemukan.', [], 404, $isAjax);
    }

    if ($action === 'reject_request') {
        $pdo->prepare('DELETE FROM friendships WHERE requester_id = :t AND addressee_id = :me AND status = "pending"')->execute([':t' => $targetId, ':me' => $meId]);
        ict_social_respond(true, 'Permintaan pertemanan ditolak.', [], 200, $isAjax);
    }

    if ($action === 'cancel_request') {
        $pdo->prepare('DELETE FROM friendships WHERE requester_id = :me AND addressee_id = :t AND status = "pending"')->execute([':me' => $meId, ':t' => $targetId]);
        ict_social_respond(true, 'Permintaan pertemanan dibatalkan.', [], 200, $isAjax);
    }

    if ($action === 'remove_friend') {
        $pdo->prepare(
            'DELETE FROM friendships
             WHERE status = "accepted"
               AND ((requester_id = :me1 AND addressee_id = :t1) OR (requester_id = :t2 AND addressee_id = :me2))'
        )->execute([':me1' => $meId, ':t1' => $targetId, ':t2' => $targetId, ':me2' => $meId]);
        ict_social_respond(true, 'Koneksi dengan ' . $targetUser['full_name'] . ' telah diputus.', [], 200, $isAjax);
    }

    ict_social_respond(false, 'Aksi tidak dikenali.', [], 400, $isAjax);
} catch (Throwable $e) {
    ict_social_respond(false, 'Terjadi kendala saat memproses permintaan.', [], 500, $isAjax);
}
