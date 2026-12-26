<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser || !ict_can_manage_content($currentUser)) {
    ict_flash_set('error', 'Anda tidak memiliki izin untuk mengelola data ini.');
    ict_redirect('../index.php');
}
$isFullAccess = ict_has_full_access($currentUser);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ict_redirect('../index.php');
}

$allowedRedirects = ['../materi.php', '../tugas.php', '../kritik-saran.php'];
$redirect = (string) ($_POST['redirect'] ?? '../index.php');
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = '../index.php';
}

if (!ict_verify_csrf($_POST['csrf_token'] ?? null)) {
    ict_flash_set('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    ict_redirect($redirect);
}

$action = (string) ($_POST['action'] ?? '');
$pdo = ict_db();

try {
    switch ($action) {
        case 'save_materi':
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'AI'));
            if (!in_array($category, ['AI', 'Coding', 'Microsoft App'], true)) {
                $category = 'AI';
            }
            $level = trim((string) ($_POST['level'] ?? 'Dasar'));
            if (!in_array($level, ['Dasar', 'Menengah', 'Lanjutan'], true)) {
                $level = 'Dasar';
            }
            $duration = trim((string) ($_POST['duration'] ?? '45 Menit'));
            $summary = trim((string) ($_POST['summary'] ?? ''));
            $contentType = trim((string) ($_POST['content_type'] ?? 'link'));
            if (!in_array($contentType, ['link', 'pdf', 'canva', 'youtube'], true)) {
                $contentType = 'link';
            }
            $imageUrl = trim((string) ($_POST['image_url'] ?? 'assets/img/activity-ai.svg'));
            $resourceUrl = trim((string) ($_POST['resource_url'] ?? '#'));
            $pdfUrl = trim((string) ($_POST['existing_pdf_url'] ?? ''));
            $canvaEmbed = ict_extract_canva_embed_url((string) ($_POST['canva_embed'] ?? ''));
            $youtubeEmbed = ict_extract_youtube_embed_url((string) ($_POST['youtube_embed'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $uploadedPdf = isset($_FILES['pdf_file']) ? ict_handle_pdf_upload($_FILES['pdf_file'], 'materi') : null;
            if ($uploadedPdf) {
                $pdfUrl = $uploadedPdf;
                $contentType = 'pdf';
            }

            if ($pdo) {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE materi SET title=:t, category=:c, level=:l, duration=:d, summary=:s, image_url=:img, content_type=:ct, pdf_url=:pdf, canva_embed=:canva, youtube_embed=:yt, resource_url=:res, sort_order=:so WHERE id=:id'
                    );
                    $stmt->execute([
                        ':t' => $title, ':c' => $category, ':l' => $level, ':d' => $duration, ':s' => $summary,
                        ':img' => $imageUrl, ':ct' => $contentType, ':pdf' => $pdfUrl !== '' ? $pdfUrl : null,
                        ':canva' => $canvaEmbed !== '' ? $canvaEmbed : null, ':yt' => $youtubeEmbed !== '' ? $youtubeEmbed : null,
                        ':res' => $resourceUrl !== '' ? $resourceUrl : '#', ':so' => $sortOrder, ':id' => $id,
                    ]);
                    ict_log_activity((int) $currentUser['id'], 'materi_update', 'materi', $id, 'Memperbarui materi: ' . $title);
                    ict_flash_set('success', 'Materi berhasil diperbarui.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO materi (title, category, level, duration, summary, image_url, content_type, pdf_url, canva_embed, youtube_embed, resource_url, sort_order)
                         VALUES (:t, :c, :l, :d, :s, :img, :ct, :pdf, :canva, :yt, :res, :so)'
                    );
                    $stmt->execute([
                        ':t' => $title, ':c' => $category, ':l' => $level, ':d' => $duration, ':s' => $summary,
                        ':img' => $imageUrl, ':ct' => $contentType, ':pdf' => $pdfUrl !== '' ? $pdfUrl : null,
                        ':canva' => $canvaEmbed !== '' ? $canvaEmbed : null, ':yt' => $youtubeEmbed !== '' ? $youtubeEmbed : null,
                        ':res' => $resourceUrl !== '' ? $resourceUrl : '#', ':so' => $sortOrder,
                    ]);
                    ict_log_activity((int) $currentUser['id'], 'materi_create', 'materi', (int) $pdo->lastInsertId(), 'Menambahkan materi: ' . $title);
                    ict_flash_set('success', 'Materi baru berhasil ditambahkan.');
                }
            } else {
                ict_flash_set('info', 'Perubahan materi belum tersimpan permanen sementara ini.');
            }
            break;

        case 'delete_materi':
            $id = (int) ($_POST['id'] ?? 0);
            if ($pdo && $id > 0) {
                $stmt = $pdo->prepare('UPDATE materi SET deleted_at = NOW() WHERE id = :id');
                $stmt->execute([':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'materi_trash', 'materi', $id, 'Memindahkan materi #' . $id . ' ke Sampah');
                ict_flash_set('success', 'Materi dipindahkan ke Sampah.');
            } else {
                ict_flash_set('info', 'Materi belum dapat dihapus sementara ini.');
            }
            break;

        case 'save_tugas':
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'AI'));
            if (!in_array($category, ['AI', 'Coding', 'Microsoft App'], true)) {
                $category = 'AI';
            }
            $taskType = trim((string) ($_POST['task_type'] ?? 'umum'));
            if (!in_array($taskType, ['umum', 'quiz', 'drive', 'file', 'youtube', 'canva'], true)) {
                $taskType = 'umum';
            }
            $externalUrl = trim((string) ($_POST['external_url'] ?? ''));
            $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $dueDate = trim((string) ($_POST['due_date'] ?? ''));
            $dueDateParam = $dueDate !== '' ? $dueDate : null;
            $points = max(1, (int) ($_POST['points'] ?? 100));

            if ($pdo) {
                if ($id > 0) {
                    if ($imageUrl !== '') {
                        $stmt = $pdo->prepare(
                            'UPDATE tugas SET title=:t, category=:c, task_type=:tt, external_url=:url, image_url=:img, description=:d, due_date=:dd, points=:p WHERE id=:id'
                        );
                        $stmt->execute([
                            ':t' => $title, ':c' => $category, ':tt' => $taskType,
                            ':url' => $externalUrl !== '' ? $externalUrl : null,
                            ':img' => $imageUrl,
                            ':d' => $desc, ':dd' => $dueDateParam, ':p' => $points, ':id' => $id,
                        ]);
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE tugas SET title=:t, category=:c, task_type=:tt, external_url=:url, description=:d, due_date=:dd, points=:p WHERE id=:id'
                        );
                        $stmt->execute([
                            ':t' => $title, ':c' => $category, ':tt' => $taskType,
                            ':url' => $externalUrl !== '' ? $externalUrl : null,
                            ':d' => $desc, ':dd' => $dueDateParam, ':p' => $points, ':id' => $id,
                        ]);
                    }
                    ict_log_activity((int) $currentUser['id'], 'tugas_update', 'tugas', $id, 'Memperbarui tugas: ' . $title);
                    ict_flash_set('success', 'Tugas berhasil diperbarui.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO tugas (title, category, task_type, external_url, image_url, description, due_date, points)
                         VALUES (:t, :c, :tt, :url, :img, :d, :dd, :p)'
                    );
                    $stmt->execute([
                        ':t' => $title, ':c' => $category, ':tt' => $taskType,
                        ':url' => $externalUrl !== '' ? $externalUrl : null,
                        ':img' => $imageUrl !== '' ? $imageUrl : null,
                        ':d' => $desc, ':dd' => $dueDateParam, ':p' => $points,
                    ]);
                    ict_log_activity((int) $currentUser['id'], 'tugas_create', 'tugas', (int) $pdo->lastInsertId(), 'Menambahkan tugas: ' . $title);
                    ict_flash_set('success', 'Tugas baru berhasil ditambahkan.');
                }
            } else {
                ict_flash_set('info', 'Perubahan tugas belum tersimpan permanen sementara ini.');
            }
            break;

        case 'delete_tugas':
            $id = (int) ($_POST['id'] ?? 0);
            if ($pdo && $id > 0) {
                $stmt = $pdo->prepare('UPDATE tugas SET deleted_at = NOW() WHERE id = :id');
                $stmt->execute([':id' => $id]);
                ict_log_activity((int) $currentUser['id'], 'tugas_trash', 'tugas', $id, 'Memindahkan tugas #' . $id . ' ke Sampah');
                ict_flash_set('success', 'Tugas dipindahkan ke Sampah.');
            } else {
                ict_flash_set('info', 'Tugas belum dapat dihapus sementara ini.');
            }
            break;

        case 'grade_submission':
            if (!$isFullAccess) {
                ict_flash_set('error', 'Penilaian tugas hanya dapat dilakukan oleh Ketua, Wakil, Admin, atau Alumni.');
                break;
            }
            $subId = (int) ($_POST['submission_id'] ?? 0);
            $score = max(0, min(100, (int) ($_POST['score'] ?? 0)));
            $feedback = trim((string) ($_POST['feedback'] ?? ''));
            if ($pdo && $subId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE tugas_submissions SET score = :sc, feedback = :fb, status = "Dinilai", graded_by = :gb, graded_at = NOW() WHERE id = :id'
                );
                $stmt->execute([
                    ':sc' => $score,
                    ':fb' => $feedback !== '' ? $feedback : null,
                    ':gb' => $currentUser['id'],
                    ':id' => $subId,
                ]);
                ict_log_activity((int) $currentUser['id'], 'tugas_grade', 'tugas_submissions', $subId, 'Menilai pengumpulan #' . $subId . ' dengan skor ' . $score);
                ict_flash_set('success', 'Nilai berhasil disimpan.');
            }
            break;

        case 'toggle_kritik_status':
            $id = (int) ($_POST['id'] ?? 0);
            $newStatus = ($_POST['new_status'] ?? 'Selesai') === 'Selesai' ? 'Selesai' : 'Diterima';
            if ($pdo && $id > 0) {
                $stmt = $pdo->prepare('UPDATE kritik_saran SET status = :s WHERE id = :id');
                $stmt->execute([':s' => $newStatus, ':id' => $id]);
                ict_flash_set('success', $newStatus === 'Selesai' ? 'Masukan ditandai selesai.' : 'Status masukan dikembalikan.');
            } else {
                $idx = (int) ($_POST['demo_index'] ?? -1);
                if (isset($_SESSION['demo_kritik'][$idx])) {
                    $_SESSION['demo_kritik'][$idx]['status'] = $newStatus;
                }
                ict_flash_set('success', $newStatus === 'Selesai' ? 'Masukan ditandai selesai.' : 'Status masukan dikembalikan.');
            }
            break;

        default:
            ict_flash_set('error', 'Aksi tidak dikenali.');
            break;
    }
} catch (Throwable $e) {
    ict_flash_set('error', 'Terjadi kendala saat menyimpan perubahan. Silakan coba lagi.');
}

ict_redirect($redirect);
