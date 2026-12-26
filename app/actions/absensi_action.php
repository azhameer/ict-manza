<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser) {
    ict_flash_set('info', 'Silakan login terlebih dahulu.');
    ict_redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ict_redirect('../absensi.php');
}

if (!ict_verify_csrf($_POST['csrf_token'] ?? null)) {
    ict_flash_set('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    ict_redirect('../absensi.php');
}

$pdo = ict_db();

function ict_get_active_session(?PDO $pdo): ?array
{
    if ($pdo) {
        try {
            $stmt = $pdo->query('SELECT * FROM absensi_sessions WHERE status = "aktif" ORDER BY id DESC LIMIT 1');
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
    $sessions = $_SESSION['demo_absensi_sessions'] ?? [];
    foreach ($sessions as $s) {
        if (($s['status'] ?? '') === 'aktif') {
            return $s;
        }
    }
    return null;
}

// ============================================================================
// PENGURUS: Buat / Tutup Sesi Absensi
// ============================================================================
if (isset($_POST['session_op'])) {
    if (!ict_has_full_access($currentUser)) {
        ict_flash_set('error', 'Hanya Ketua, Wakil, Admin, atau Alumni yang dapat mengelola sesi absensi.');
        ict_redirect('../absensi.php');
    }

    $op = (string) $_POST['session_op'];

    if ($op === 'create') {
        $existing = ict_get_active_session($pdo);
        if ($existing) {
            ict_flash_set('info', 'Sesi "' . $existing['title'] . '" masih berlangsung. Tutup terlebih dahulu sebelum membuat sesi baru.');
            ict_redirect('../absensi.php');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            $title = 'Sesi Absensi';
        }
        $today = date('Y-m-d');
        $startedAt = date('Y-m-d H:i:s');

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO absensi_sessions (title, session_date, started_at, status, created_by)
                     VALUES (:t, :d, :sa, "aktif", :cb)'
                );
                $stmt->execute([
                    ':t'  => $title,
                    ':d'  => $today,
                    ':sa' => $startedAt,
                    ':cb' => $currentUser['id'],
                ]);
                ict_log_activity((int) $currentUser['id'], 'absensi_open', 'absensi_sessions', (int) $pdo->lastInsertId(), 'Membuka sesi absensi: ' . $title);
                ict_flash_set('success', 'Sesi "' . $title . '" berhasil dibuka.');
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal membuat sesi absensi baru.');
            }
        } else {
            if (!isset($_SESSION['demo_absensi_sessions']) || !is_array($_SESSION['demo_absensi_sessions'])) {
                $_SESSION['demo_absensi_sessions'] = [];
            }
            $nextId = count($_SESSION['demo_absensi_sessions']) + 1;
            array_unshift($_SESSION['demo_absensi_sessions'], [
                'id'           => $nextId,
                'title'        => $title,
                'session_date' => $today,
                'started_at'   => $startedAt,
                'ended_at'     => null,
                'status'       => 'aktif',
            ]);
            ict_flash_set('success', 'Sesi "' . $title . '" berhasil dibuka.');
        }
        ict_redirect('../absensi.php');
    }

    if ($op === 'close') {
        $sessId = (int) ($_POST['session_id'] ?? 0);
        $endedAt = date('Y-m-d H:i:s');

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE absensi_sessions SET status = "selesai", ended_at = :ea WHERE id = :id AND status = "aktif"'
                );
                $stmt->execute([':ea' => $endedAt, ':id' => $sessId]);
                ict_log_activity((int) $currentUser['id'], 'absensi_close', 'absensi_sessions', $sessId, 'Menutup sesi absensi #' . $sessId);
                ict_flash_set('success', 'Sesi absensi telah ditutup dan riwayat tersimpan.');
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal menutup sesi absensi.');
            }
        } else {
            if (!empty($_SESSION['demo_absensi_sessions'])) {
                foreach ($_SESSION['demo_absensi_sessions'] as &$s) {
                    if ((int) ($s['id'] ?? 0) === $sessId && ($s['status'] ?? '') === 'aktif') {
                        $s['status'] = 'selesai';
                        $s['ended_at'] = $endedAt;
                    }
                }
                unset($s);
            }
            ict_flash_set('success', 'Sesi absensi telah ditutup dan riwayat tersimpan.');
        }
        ict_redirect('../absensi.php');
    }
}

// ============================================================================
// ANGGOTA: Kirim Presensi (Hadir TTD / Sakit / Izin + Catatan)
// ============================================================================
$activeSession = ict_get_active_session($pdo);
if (!$activeSession) {
    ict_flash_set('error', 'Saat ini tidak ada sesi absensi yang sedang dibuka.');
    ict_redirect('../absensi.php');
}

$sid = (int) $activeSession['id'];
$status = (string) ($_POST['attendance_status'] ?? 'Hadir');
if (!in_array($status, ['Hadir', 'Sakit', 'Izin'], true)) {
    $status = 'Hadir';
}
$note = trim((string) ($_POST['attendance_note'] ?? ''));
$sigData = (string) ($_POST['signature_data'] ?? '');

if (in_array($status, ['Sakit', 'Izin'], true) && $note === '') {
    ict_flash_set('error', 'Keterangan wajib diisi untuk status ' . $status . '.');
    ict_redirect('../absensi.php');
}

$savedSig = null;
if ($status === 'Hadir' || $sigData !== '') {
    if ($sigData === '') {
        ict_flash_set('error', 'Silakan bubuhkan tanda tangan terlebih dahulu.');
        ict_redirect('../absensi.php');
    }
    $savedSig = ict_save_signature_png($sigData, $sid, (int) $currentUser['id']);
    if ($savedSig === null) {
        ict_flash_set('error', 'Format tanda tangan tidak valid. Silakan ulangi tanda tanganmu.');
        ict_redirect('../absensi.php');
    }
}

$today = date('Y-m-d');
$timeNow = date('H:i:s');

if ($pdo) {
    try {
        $check = $pdo->prepare('SELECT id FROM absensi WHERE user_id = :uid AND session_id = :sid LIMIT 1');
        $check->execute([':uid' => $currentUser['id'], ':sid' => $sid]);
        if ($check->fetch()) {
            ict_flash_set('info', 'Kamu sudah tercatat pada ' . $activeSession['title'] . '.');
            ict_redirect('../absensi.php');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO absensi (session_id, user_id, student_name, kelas, absen_date, absen_time, method, signature_url, status, note)
             VALUES (:sid, :uid, :name, :kelas, :d, :t, "TTD", :sig, :st, :note)'
        );
        $stmt->execute([
            ':sid'   => $sid,
            ':uid'   => $currentUser['id'],
            ':name'  => $currentUser['full_name'],
            ':kelas' => $currentUser['kelas'] ?? '',
            ':d'     => $today,
            ':t'     => $timeNow,
            ':sig'   => $savedSig,
            ':st'    => $status,
            ':note'  => $note !== '' ? $note : null,
        ]);
        ict_flash_set('success', 'Presensi (' . $status . ') berhasil disimpan pada ' . $activeSession['title'] . '.');
    } catch (Throwable $e) {
        ict_flash_set('error', 'Gagal menyimpan kehadiran. Silakan coba lagi.');
    }
} else {
    if (!isset($_SESSION['demo_absensi']) || !is_array($_SESSION['demo_absensi'])) {
        $_SESSION['demo_absensi'] = [];
    }
    foreach ($_SESSION['demo_absensi'] as $row) {
        if (($row['user_id'] ?? 0) === $currentUser['id'] && (int) ($row['session_id'] ?? 0) === $sid) {
            ict_flash_set('info', 'Kamu sudah tercatat pada ' . $activeSession['title'] . '.');
            ict_redirect('../absensi.php');
        }
    }
    array_unshift($_SESSION['demo_absensi'], [
        'session_id'    => $sid,
        'session_title' => $activeSession['title'],
        'user_id'       => $currentUser['id'],
        'student_name'  => $currentUser['full_name'],
        'kelas'         => $currentUser['kelas'] ?? '',
        'absen_date'    => $today,
        'absen_time'    => $timeNow,
        'method'        => 'TTD',
        'signature_url' => $savedSig,
        'status'        => $status,
        'note'          => $note,
    ]);
    ict_flash_set('success', 'Presensi (' . $status . ') berhasil disimpan pada ' . $activeSession['title'] . '.');
}

ict_redirect('../absensi.php');
