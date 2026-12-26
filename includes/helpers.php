<?php
declare(strict_types=1);

/**
 * Fungsi Helper Umum — ICT MANZA
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ict_banner_themes(): array
{
    return [
        'ocean'   => 'linear-gradient(135deg, #0EA5E9 0%, #2563EB 50%, #1E1B4B 100%)',
        'indigo'  => 'linear-gradient(135deg, #6366F1 0%, #3730A3 55%, #0F172A 100%)',
        'emerald' => 'linear-gradient(135deg, #10B981 0%, #0E7490 55%, #0F172A 100%)',
        'sunset'  => 'linear-gradient(135deg, #F59E0B 0%, #EC4899 55%, #312E81 100%)',
        'slate'   => 'linear-gradient(135deg, #334155 0%, #0F172A 100%)',
    ];
}

function ict_banner_style(array $user, string $prefix = '../'): string
{
    $themes = ict_banner_themes();
    $color = (string) ($user['banner_color'] ?? 'ocean');
    if (!isset($themes[$color])) {
        $color = 'ocean';
    }
    if (!empty($user['banner_url'])) {
        return "background-image: url('" . e($prefix . ict_safe_url($user['banner_url'])) . "'); background-size: cover; background-position: center;";
    }
    return 'background: ' . $themes[$color] . ';';
}

function ict_role_label(array $user): string
{
    $role = function_exists('ict_normalize_role')
        ? ict_normalize_role($user['role'] ?? 'member')
        : strtolower(trim((string) ($user['role'] ?? 'member')));
    return ict_role_name($role);
}

function ict_role_name(string $role): string
{
    return match (strtolower(trim($role))) {
        'ketua'    => 'Ketua',
        'wakil'    => 'Wakil Ketua',
        'admin'    => 'Admin',
        'alumni'   => 'Alumni',
        'pengurus' => 'Pengurus',
        default    => 'Member',
    };
}

function ict_mask_email(?string $email): string
{
    $email = trim((string) $email);
    if ($email === '' || !str_contains($email, '@')) {
        return '-';
    }
    [$local, $domain] = explode('@', $email, 2);
    $keep = min(2, strlen($local));
    $masked = substr($local, 0, $keep) . str_repeat('*', max(3, strlen($local) - $keep));
    return $masked . '@' . $domain;
}

function ict_mask_phone(?string $phone): string
{
    $phone = trim((string) $phone);
    if ($phone === '') {
        return '-';
    }
    $len = strlen($phone);
    if ($len <= 5) {
        return str_repeat('*', $len);
    }
    return substr($phone, 0, 4) . str_repeat('*', max(4, $len - 7)) . substr($phone, -3);
}

function ict_csv_safe(?string $value): string
{
    $clean = str_replace(["\t", "\r", "\n"], ' ', trim((string) $value));
    if ($clean !== '' && preg_match('/^[=+\-@]/', $clean)) {
        return "'" . $clean;
    }
    return $clean;
}

function ict_absensi_slot(?int $timestamp = null): int
{
    $ts = $timestamp ?? time();
    return intdiv($ts, 60);
}

function ict_absensi_otp(int $slot, int $sessionId = 0): string
{
    $hmac = hash_hmac('sha256', 'otp:' . $sessionId . ':' . $slot, ICT_ABSENSI_SECRET);
    $num = hexdec(substr($hmac, 0, 8)) % 1000000;
    return str_pad((string) $num, 6, '0', STR_PAD_LEFT);
}

function ict_absensi_qr_token(int $slot, int $sessionId = 0): string
{
    $hmac = hash_hmac('sha256', 'qr:' . $sessionId . ':' . $slot, ICT_ABSENSI_SECRET);
    return 'ICTMANZA:' . $sessionId . ':' . $slot . ':' . substr($hmac, 0, 16);
}

function ict_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $initials !== '' ? $initials : 'IM';
}

function ict_flash_set(string $type, string $message): void
{
    $_SESSION['ict_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function ict_flash_get(): ?array
{
    if (empty($_SESSION['ict_flash'])) {
        return null;
    }
    $flash = $_SESSION['ict_flash'];
    unset($_SESSION['ict_flash']);
    return $flash;
}

function ict_redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function ict_format_date_id(?string $dateStr): string
{
    if (!$dateStr) {
        return '-';
    }

    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }

    $dayName = $days[(int) date('w', $ts)];
    $dayNum = date('d', $ts);
    $monthName = $months[(int) date('n', $ts)];
    $year = date('Y', $ts);

    return sprintf('%s %s %s %s', $dayName, $dayNum, $monthName, $year);
}

/**
 * Validasi URL agar hanya mengizinkan http(s), path lokal aman, atau '#'
 */
function ict_safe_url(?string $url, string $fallback = '#'): string
{
    $url = trim((string) $url);
    if ($url === '' || $url === '#') {
        return $fallback;
    }
    if (preg_match('#^(https?://|assets/|uploads/)#i', $url)) {
        return $url;
    }
    return $fallback;
}

/**
 * Upload gambar aman untuk panel admin
 */
function ict_handle_image_upload(array $file, string $prefix = 'img'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $maxBytes = 4 * 1024 * 1024; // 4 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return null;
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        return null;
    }

    if (!is_dir(ICT_UPLOAD_DIR)) {
        mkdir(ICT_UPLOAD_DIR, 0755, true);
    }

    $filename = sprintf('%s_%s_%s.%s', $prefix, date('YmdHis'), bin2hex(random_bytes(4)), $allowedMime[$mime]);
    $dest = ICT_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return ICT_UPLOAD_URL . $filename;
}

/**
 * Upload file PDF aman untuk modul materi
 */
function ict_handle_pdf_upload(array $file, string $prefix = 'materi'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $maxBytes = 15 * 1024 * 1024; // 15 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return null;
    }

    if (!is_dir(ICT_UPLOAD_DIR)) {
        mkdir(ICT_UPLOAD_DIR, 0755, true);
    }

    $filename = sprintf('%s_%s_%s.pdf', $prefix, date('YmdHis'), bin2hex(random_bytes(4)));
    $dest = ICT_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return ICT_UPLOAD_URL . $filename;
}

/**
 * Upload file pengumpulan tugas aman (PDF, Office, ZIP, Gambar — maks 10 MB)
 */
function ict_handle_submission_file_upload(array $file, string $prefix = 'tugas'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 10 * 1024 * 1024;
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        return null;
    }
    $allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'html', 'css', 'py'];
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return null;
    }
    if (!is_dir(ICT_UPLOAD_DIR)) {
        mkdir(ICT_UPLOAD_DIR, 0755, true);
    }
    $filename = sprintf('%s_%s_%s.%s', $prefix, date('YmdHis'), bin2hex(random_bytes(4)), $ext);
    $dest = ICT_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    return ICT_UPLOAD_URL . $filename;
}

/**
 * Mengambil URL embed aman dari input tautan Canva atau kode iframe Canva
 */
function ict_extract_canva_embed_url(?string $input): string
{
    $raw = trim((string) $input);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/src=["\']([^"\']+)["\']/i', $raw, $m)) {
        $raw = trim($m[1]);
    }
    if (!preg_match('#^https://(www\.)?canva\.com/#i', $raw)) {
        return '';
    }
    if (stripos($raw, 'embed') === false) {
        $sep = str_contains($raw, '?') ? '&' : '?';
        $raw .= $sep . 'embed';
    }
    return $raw;
}

/**
 * Mengambil URL embed aman dari tautan YouTube atau kode iframe YouTube
 */
function ict_extract_youtube_embed_url(?string $input): string
{
    $raw = trim((string) $input);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/src=["\']([^"\']+)["\']/i', $raw, $m)) {
        $raw = trim($m[1]);
    }
    if (preg_match('#youtu\.be/([a-zA-Z0-9_-]{6,})#i', $raw, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    if (preg_match('#youtube\.com/embed/([a-zA-Z0-9_-]{6,})#i', $raw, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    if (preg_match('#youtube\.com/watch\?.*v=([a-zA-Z0-9_-]{6,})#i', $raw, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return '';
}

/**
 * Validasi dan simpan tanda tangan digital (PNG base64 dari canvas)
 */
function ict_save_signature_png(string $dataUrl, int $sessionId, int $userId): ?string
{
    if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
        return null;
    }

    $binary = base64_decode($m[1], true);
    if ($binary === false || strlen($binary) < 120 || strlen($binary) > 2 * 1024 * 1024) {
        return null;
    }

    // Validasi magic header PNG
    if (substr($binary, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        return null;
    }

    if (!is_dir(ICT_UPLOAD_DIR)) {
        mkdir(ICT_UPLOAD_DIR, 0755, true);
    }

    $filename = sprintf('ttd_s%d_u%d_%s.png', $sessionId, $userId, bin2hex(random_bytes(4)));
    $dest = ICT_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (file_put_contents($dest, $binary) === false) {
        return null;
    }

    return ICT_UPLOAD_URL . $filename;
}

/**
 * Ikon seragam menggunakan Boxicons v2 (https://unpkg.com/boxicons@2.1.4)
 */
function ict_icon(string $name, int $size = 20): string
{
    $map = [
        'home'         => 'bx bx-home-alt',
        'book'         => 'bx bx-book-open',
        'clipboard'    => 'bx bx-task',
        'message'      => 'bx bx-message-square-dots',
        'user'         => 'bx bx-user',
        'logout'       => 'bx bx-log-out',
        'shield'       => 'bx bx-shield-quarter',
        'settings'     => 'bx bx-cog',
        'menu'         => 'bx bx-menu',
        'close'        => 'bx bx-x',
        'chevron-up'   => 'bx bx-chevron-up',
        'chevron-down' => 'bx bx-chevron-down',
        'arrow-right'  => 'bx bx-right-arrow-alt',
        'calendar'     => 'bx bx-calendar',
        'clock'        => 'bx bx-time-five',
        'map-pin'      => 'bx bx-map-pin',
        'sparkles'     => 'bx bx-sparkles',
        'panel'        => 'bx bx-sidebar',
        'qr'           => 'bx bx-qr-scan',
        'camera'       => 'bx bx-camera',
        'pen'          => 'bx bx-pen',
        'trash'        => 'bx bx-trash',
        'download'     => 'bx bx-download',
        'check'        => 'bx bx-check-circle',
        'brain'        => 'bx bx-brain',
        'code'         => 'bx bx-code-alt',
        'desktop'      => 'bx bx-desktop',
        'play'         => 'bx bx-play',
        'youtube'      => 'bx bxl-youtube',
        'instagram'    => 'bx bxl-instagram',
        'tiktok'       => 'bx bxl-tiktok',
        'star'         => 'bx bxs-star',
        'group'        => 'bx bx-group',
        'bell'         => 'bx bx-bell',
        'search'       => 'bx bx-search',
        'history'      => 'bx bx-history',
        'lock'         => 'bx bx-lock-alt',
        'inbox'        => 'bx bx-inbox',
        'eye'          => 'bx bx-show',
        'eye-off'      => 'bx bx-hide',
        'bookmark'     => 'bx bx-bookmark',
        'bookmark-fill'=> 'bx bxs-bookmark',
        'ban'          => 'bx bx-block',
        'restore'      => 'bx bx-undo',
        'pin'          => 'bx bx-pin',
    ];

    $cls = $map[$name] ?? 'bx bx-circle';
    return sprintf(
        '<i class="%s" style="font-size:%dpx;line-height:1;display:inline-flex;align-items:center;justify-content:center;" aria-hidden="true"></i>',
        $cls,
        $size
    );
}
