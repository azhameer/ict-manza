<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser) {
    ict_flash_set('error', 'Silakan login terlebih dahulu.');
    ict_redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ict_redirect('../index.php');
}

$allowedRedirects = ['../index.php', '../materi.php', '../tugas.php', '../kritik-saran.php', '../akun.php'];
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

switch ($action) {
    case 'konsultasi':
        $name = trim((string) ($_POST['student_name'] ?? $currentUser['full_name']));
        $email = trim((string) ($_POST['email'] ?? $currentUser['email']));
        $topic = trim((string) ($_POST['topic'] ?? ''));
        $question = trim((string) ($_POST['question'] ?? ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $topic === '' || $question === '') {
            ict_flash_set('error', 'Lengkapi seluruh data pertanyaan konsultasi dengan benar.');
            ict_redirect($redirect);
        }

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO konsultasi (user_id, student_name, email, topic, question)
                     VALUES (:uid, :name, :email, :topic, :question)'
                );
                $stmt->execute([
                    ':uid'      => $currentUser['id'],
                    ':name'     => $name,
                    ':email'    => $email,
                    ':topic'    => $topic,
                    ':question' => $question,
                ]);
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal mengirim konsultasi.');
                ict_redirect($redirect);
            }
        } else {
            $_SESSION['demo_konsultasi'][] = [
                'topic'      => $topic,
                'question'   => $question,
                'created_at' => date('Y-m-d H:i'),
            ];
        }

        ict_flash_set('success', 'Pertanyaan konsultasi berhasil dikirim! Tim ICT MANZA akan membalas melalui email.');
        break;

    case 'izin':
        $name = trim((string) ($_POST['student_name'] ?? $currentUser['full_name']));
        $kelas = trim((string) ($_POST['kelas'] ?? ''));
        $izinDate = trim((string) ($_POST['izin_date'] ?? date('Y-m-d')));
        $reasonType = trim((string) ($_POST['reason_type'] ?? 'Sakit'));
        $detail = trim((string) ($_POST['reason_detail'] ?? ''));

        if (!in_array($reasonType, ['Sakit', 'Ada Acara', 'Keperluan Sekolah'], true)) {
            $reasonType = 'Sakit';
        }

        if ($name === '' || $kelas === '' || $detail === '') {
            ict_flash_set('error', 'Harap lengkapi semua kolom formulir perizinan.');
            ict_redirect($redirect);
        }

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO perizinan (user_id, student_name, kelas, izin_date, reason_type, reason_detail)
                     VALUES (:uid, :name, :kelas, :date, :type, :detail)'
                );
                $stmt->execute([
                    ':uid'    => $currentUser['id'],
                    ':name'   => $name,
                    ':kelas'  => $kelas,
                    ':date'   => $izinDate,
                    ':type'   => $reasonType,
                    ':detail' => $detail,
                ]);
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal mengirim formulir perizinan.');
                ict_redirect($redirect);
            }
        } else {
            $_SESSION['demo_izin'][] = [
                'date'       => $izinDate,
                'type'       => $reasonType,
                'detail'     => $detail,
                'created_at' => date('Y-m-d H:i'),
            ];
        }

        ict_flash_set('success', 'Formulir perizinan berhasil dikirim. Semoga lekas membaik atau lancar kegiatannya!');
        break;

    case 'kritik_saran':
        $sender = trim((string) ($_POST['sender_name'] ?? $currentUser['full_name']));
        $category = trim((string) ($_POST['category'] ?? 'Lainnya'));
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $message = trim((string) ($_POST['message'] ?? ''));

        $allowedCats = ['Materi', 'Fasilitas Lab', 'Pelayanan', 'Saran Fitur', 'Lainnya'];
        if (!in_array($category, $allowedCats, true)) {
            $category = 'Lainnya';
        }

        if ($message === '') {
            ict_flash_set('error', 'Pesan kritik atau saran tidak boleh kosong.');
            ict_redirect($redirect);
        }

        if ($pdo) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO kritik_saran (user_id, sender_name, category, rating, message)
                     VALUES (:uid, :sender, :cat, :rating, :msg)'
                );
                $stmt->execute([
                    ':uid'    => $currentUser['id'],
                    ':sender' => $sender,
                    ':cat'    => $category,
                    ':rating' => $rating,
                    ':msg'    => $message,
                ]);
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal menyimpan kritik & saran.');
                ict_redirect($redirect);
            }
        } else {
            if (!isset($_SESSION['demo_kritik']) || !is_array($_SESSION['demo_kritik'])) {
                $_SESSION['demo_kritik'] = [];
            }
            array_unshift($_SESSION['demo_kritik'], [
                'category'   => $category,
                'rating'     => $rating,
                'message'    => $message,
                'status'     => 'Diterima',
                'created_at' => date('d M Y H:i'),
            ]);
        }

        ict_flash_set('success', 'Terima kasih! Kritik dan saranmu sudah kami terima.');
        break;

    case 'submit_tugas':
        $tugasId = (int) ($_POST['tugas_id'] ?? 0);
        $linkUrl = trim((string) ($_POST['link_url'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($tugasId <= 0 || $note === '') {
            ict_flash_set('error', 'Catatan pengumpulan tugas wajib diisi.');
            ict_redirect($redirect);
        }
        if ($linkUrl !== '' && !filter_var($linkUrl, FILTER_VALIDATE_URL)) {
            ict_flash_set('error', 'Format tautan hasil karya tidak valid.');
            ict_redirect($redirect);
        }

        $uploadedFile = isset($_FILES['submission_file']) ? ict_handle_submission_file_upload($_FILES['submission_file'], 'sub_' . $tugasId) : null;

        if ($pdo) {
            try {
                if ($uploadedFile !== null) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO tugas_submissions (tugas_id, user_id, note, link_url, file_url, status)
                         VALUES (:tid, :uid, :note, :link, :file, "Selesai")
                         ON DUPLICATE KEY UPDATE note = VALUES(note), link_url = VALUES(link_url), file_url = VALUES(file_url), status = "Selesai", submitted_at = NOW()'
                    );
                    $stmt->execute([
                        ':tid'  => $tugasId,
                        ':uid'  => $currentUser['id'],
                        ':note' => $note,
                        ':link' => $linkUrl !== '' ? $linkUrl : null,
                        ':file' => $uploadedFile,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO tugas_submissions (tugas_id, user_id, note, link_url, status)
                         VALUES (:tid, :uid, :note, :link, "Selesai")
                         ON DUPLICATE KEY UPDATE note = VALUES(note), link_url = VALUES(link_url), status = "Selesai", submitted_at = NOW()'
                    );
                    $stmt->execute([
                        ':tid'  => $tugasId,
                        ':uid'  => $currentUser['id'],
                        ':note' => $note,
                        ':link' => $linkUrl !== '' ? $linkUrl : null,
                    ]);
                }
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal menyimpan pengumpulan tugas.');
                ict_redirect($redirect);
            }
        } else {
            if (!isset($_SESSION['demo_submissions']) || !is_array($_SESSION['demo_submissions'])) {
                $_SESSION['demo_submissions'] = [];
            }
            $_SESSION['demo_submissions'][$tugasId] = [
                'status'       => 'Selesai',
                'note'         => $note,
                'link_url'     => $linkUrl,
                'file_url'     => $uploadedFile,
                'submitted_at' => date('Y-m-d H:i:s'),
            ];
        }

        ict_flash_set('success', 'Tugas berhasil dikumpulkan!');
        break;

    case 'update_profile':
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $kelas = trim((string) ($_POST['kelas'] ?? ''));
        $nohp = preg_replace('/[^0-9+]/', '', trim((string) ($_POST['nohp'] ?? ''))) ?? '';
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $bannerColor = trim((string) ($_POST['banner_color'] ?? 'ocean'));
        $allowedColors = ['ocean', 'indigo', 'emerald', 'sunset', 'slate'];
        if (!in_array($bannerColor, $allowedColors, true)) {
            $bannerColor = 'ocean';
        }

        if ($fullName === '' || $kelas === '') {
            ict_flash_set('error', 'Nama lengkap dan kelas tidak boleh kosong.');
            ict_redirect($redirect);
        }

        $newAvatar = isset($_FILES['avatar_file']) ? ict_handle_image_upload($_FILES['avatar_file'], 'avatar') : null;
        $newBanner = isset($_FILES['banner_file']) ? ict_handle_image_upload($_FILES['banner_file'], 'banner') : null;
        $initials = ict_initials($fullName);

        if ($pdo) {
            try {
                $fields = ['full_name = :name', 'kelas = :kelas', 'nohp = :nohp', 'bio = :bio', 'banner_color = :bcolor', 'avatar_initials = :init'];
                $params = [
                    ':name'   => $fullName,
                    ':kelas'  => $kelas,
                    ':nohp'   => $nohp !== '' ? $nohp : null,
                    ':bio'    => $bio !== '' ? $bio : null,
                    ':bcolor' => $bannerColor,
                    ':init'   => $initials,
                    ':uid'    => $currentUser['id'],
                ];
                if ($newAvatar !== null) {
                    $fields[] = 'avatar_url = :avatar';
                    $params[':avatar'] = $newAvatar;
                }
                if ($newBanner !== null) {
                    $fields[] = 'banner_url = :banner';
                    $params[':banner'] = $newBanner;
                }
                $stmt = $pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :uid');
                $stmt->execute($params);
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal memperbarui profil.');
                ict_redirect($redirect);
            }
        } else {
            $_SESSION['ict_demo_user']['full_name'] = $fullName;
            $_SESSION['ict_demo_user']['kelas'] = $kelas;
            $_SESSION['ict_demo_user']['nohp'] = $nohp;
            $_SESSION['ict_demo_user']['bio'] = $bio;
            $_SESSION['ict_demo_user']['banner_color'] = $bannerColor;
            $_SESSION['ict_demo_user']['avatar_initials'] = $initials;
            if ($newAvatar !== null) {
                $_SESSION['ict_demo_user']['avatar_url'] = $newAvatar;
            }
            if ($newBanner !== null) {
                $_SESSION['ict_demo_user']['banner_url'] = $newBanner;
            }
        }

        ict_flash_set('success', 'Profil akun berhasil diperbarui.');
        break;

    case 'change_password':
        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($new) < 6) {
            ict_flash_set('error', 'Kata sandi baru minimal 6 karakter.');
            ict_redirect($redirect);
        }
        if ($new !== $confirm) {
            ict_flash_set('error', 'Konfirmasi kata sandi baru tidak cocok.');
            ict_redirect($redirect);
        }

        if ($pdo) {
            try {
                $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :uid LIMIT 1');
                $stmt->execute([':uid' => $currentUser['id']]);
                $hash = (string) $stmt->fetchColumn();

                if (!$hash || !password_verify($old, $hash)) {
                    ict_flash_set('error', 'Kata sandi lama tidak sesuai.');
                    ict_redirect($redirect);
                }

                $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :uid');
                $upd->execute([
                    ':hash' => password_hash($new, PASSWORD_DEFAULT),
                    ':uid'  => $currentUser['id'],
                ]);
                ict_flash_set('success', 'Kata sandi berhasil diperbarui.');
            } catch (Throwable $e) {
                ict_flash_set('error', 'Gagal memperbarui kata sandi.');
            }
        } else {
            ict_flash_set('info', 'Mode pratinjau: hubungkan MySQL untuk menyimpan perubahan kata sandi.');
        }
        break;

    default:
        ict_flash_set('error', 'Aksi tidak dikenali.');
        break;
}

ict_redirect($redirect);
