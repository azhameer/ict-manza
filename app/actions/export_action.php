<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser || !ict_has_full_access($currentUser)) {
    ict_flash_set('error', 'Export data hanya dapat dilakukan oleh Ketua, Wakil, Admin, atau Alumni.');
    ict_redirect('../index.php');
}

$pdo = ict_db();
if (!$pdo) {
    ict_flash_set('info', 'Hubungkan database MySQL untuk mengekspor data.');
    ict_redirect('../index.php');
}

$type = (string) ($_GET['type'] ?? '');

if ($type === 'absensi') {
    $sessionId = (int) ($_GET['session_id'] ?? 0);
    $filename = $sessionId > 0 ? 'rekap-absensi-sesi-' . $sessionId . '.csv' : 'rekap-absensi-semua.csv';

    if ($sessionId > 0) {
        $stmt = $pdo->prepare(
            'SELECT s.title AS session_title, a.student_name, a.kelas, a.status, a.note, a.absen_date, a.absen_time, a.method
             FROM absensi a
             LEFT JOIN absensi_sessions s ON s.id = a.session_id
             WHERE a.session_id = :sid
             ORDER BY a.absen_date DESC, a.absen_time ASC'
        );
        $stmt->execute([':sid' => $sessionId]);
    } else {
        $stmt = $pdo->query(
            'SELECT s.title AS session_title, a.student_name, a.kelas, a.status, a.note, a.absen_date, a.absen_time, a.method
             FROM absensi a
             LEFT JOIN absensi_sessions s ON s.id = a.session_id
             ORDER BY a.absen_date DESC, a.session_id DESC, a.absen_time ASC'
        );
    }
    $rows = $stmt->fetchAll() ?: [];

    ict_log_activity((int) $currentUser['id'], 'export_absensi', 'absensi', $sessionId > 0 ? $sessionId : null, 'Export CSV absensi (' . count($rows) . ' baris)');

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Sesi', 'Nama Lengkap', 'Kelas', 'Status', 'Catatan', 'Tanggal', 'Waktu', 'Metode']);
    foreach ($rows as $r) {
        fputcsv($out, [
            ict_csv_safe($r['session_title'] ?? 'Sesi'),
            ict_csv_safe($r['student_name'] ?? ''),
            ict_csv_safe($r['kelas'] ?? ''),
            ict_csv_safe($r['status'] ?? 'Hadir'),
            ict_csv_safe($r['note'] ?? ''),
            ict_csv_safe($r['absen_date'] ?? ''),
            ict_csv_safe($r['absen_time'] ?? ''),
            ict_csv_safe($r['method'] ?? 'TTD'),
        ]);
    }
    fclose($out);
    exit;
}

if ($type === 'tugas') {
    $tugasId = (int) ($_GET['id'] ?? 0);
    $filename = $tugasId > 0 ? 'rekap-nilai-tugas-' . $tugasId . '.csv' : 'rekap-nilai-semua-tugas.csv';

    if ($tugasId > 0) {
        $stmt = $pdo->prepare(
            'SELECT t.title AS tugas_title, u.full_name, u.kelas, u.email, ts.status, ts.score, ts.feedback, ts.link_url, ts.note, ts.submitted_at
             FROM tugas_submissions ts
             INNER JOIN tugas t ON t.id = ts.tugas_id
             INNER JOIN users u ON u.id = ts.user_id
             WHERE ts.tugas_id = :tid
             ORDER BY u.full_name ASC'
        );
        $stmt->execute([':tid' => $tugasId]);
    } else {
        $stmt = $pdo->query(
            'SELECT t.title AS tugas_title, u.full_name, u.kelas, u.email, ts.status, ts.score, ts.feedback, ts.link_url, ts.note, ts.submitted_at
             FROM tugas_submissions ts
             INNER JOIN tugas t ON t.id = ts.tugas_id
             INNER JOIN users u ON u.id = ts.user_id
             ORDER BY t.id DESC, u.full_name ASC'
        );
    }
    $rows = $stmt->fetchAll() ?: [];

    ict_log_activity((int) $currentUser['id'], 'export_nilai', 'tugas', $tugasId > 0 ? $tugasId : null, 'Export CSV rekap nilai (' . count($rows) . ' baris)');

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Tugas', 'Nama Lengkap', 'Kelas', 'Email', 'Status', 'Nilai', 'Catatan Penilai', 'Tautan', 'Catatan Siswa', 'Waktu Kumpul']);
    foreach ($rows as $r) {
        fputcsv($out, [
            ict_csv_safe($r['tugas_title'] ?? ''),
            ict_csv_safe($r['full_name'] ?? ''),
            ict_csv_safe($r['kelas'] ?? ''),
            ict_csv_safe($r['email'] ?? ''),
            ict_csv_safe($r['status'] ?? ''),
            $r['score'] !== null ? (string) $r['score'] : '',
            ict_csv_safe($r['feedback'] ?? ''),
            ict_csv_safe($r['link_url'] ?? ''),
            ict_csv_safe($r['note'] ?? ''),
            ict_csv_safe($r['submitted_at'] ?? ''),
        ]);
    }
    fclose($out);
    exit;
}

ict_redirect('../index.php');
