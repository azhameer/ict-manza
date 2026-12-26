<?php
declare(strict_types=1);

/**
 * Konfigurasi Utama, Autentikasi Cookie, dan Registry Menu Modular — ICT MANZA
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('ICT_COOKIE_NAME', 'ict_user_token');
define('ICT_COOKIE_DAYS', 7);
define('ICT_UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
define('ICT_UPLOAD_URL', 'uploads/');
define('ICT_ACTIVITIES_PER_PAGE', 6);
define('ICT_ABSENSI_SECRET', getenv('ICT_ABSENSI_SECRET') ?: 'ICT_MANZA_ABSENSI_ROTATE_2026_KEY');

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

/**
 * Daftar role resmi ICT MANZA:
 * - Full access : ketua, wakil, admin, alumni
 * - Terbatas    : pengurus (hanya CRUD materi, CRUD tugas, lihat/ceklist kritik saran)
 * - Member      : member (akses siswa/peserta)
 */
function ict_all_roles(): array
{
    return ['ketua', 'wakil', 'admin', 'alumni', 'pengurus', 'member'];
}

function ict_full_access_roles(): array
{
    return ['ketua', 'wakil', 'admin', 'alumni'];
}

function ict_normalize_role(?string $role): string
{
    $r = strtolower(trim((string) $role));
    if ($r === 'siswa' || $r === '') {
        return 'member';
    }
    return in_array($r, ict_all_roles(), true) ? $r : 'member';
}

function ict_has_full_access(?array $user = null): bool
{
    $u = $user ?? ict_current_user();
    if (!$u) {
        return false;
    }
    return in_array(ict_normalize_role($u['role'] ?? ''), ict_full_access_roles(), true);
}

function ict_can_manage_content(?array $user = null): bool
{
    $u = $user ?? ict_current_user();
    if (!$u) {
        return false;
    }
    $role = ict_normalize_role($u['role'] ?? '');
    return in_array($role, ['ketua', 'wakil', 'admin', 'alumni', 'pengurus'], true);
}

function ict_class_options_default(): array
{
    $list = [];
    foreach (['X', 'XI', 'XII'] as $grade) {
        for ($i = 1; $i <= 14; $i++) {
            $list[] = $grade . '-' . $i;
        }
    }
    return $list;
}

/**
 * Registry Menu Sidebar Aplikasi Internal (Modular & Siap Dikembangkan).
 */
function ict_app_menu(): array
{
    return [
        [
            'group' => 'Menu Utama',
            'items' => [
                [
                    'key'   => 'beranda',
                    'label' => 'Beranda',
                    'href'  => 'index.php',
                    'icon'  => 'home',
                ],
                [
                    'key'   => 'absensi',
                    'label' => 'Absensi',
                    'href'  => 'absensi.php',
                    'icon'  => 'pen',
                ],
                [
                    'key'   => 'materi',
                    'label' => 'Materi',
                    'href'  => 'materi.php',
                    'icon'  => 'book',
                ],
                [
                    'key'   => 'tugas',
                    'label' => 'Tugas',
                    'href'  => 'tugas.php',
                    'icon'  => 'clipboard',
                ],
                [
                    'key'   => 'anggota',
                    'label' => 'Anggota',
                    'href'  => 'anggota.php',
                    'icon'  => 'group',
                ],
            ],
        ],
        [
            'group' => 'Layanan & Akun',
            'items' => [
                [
                    'key'   => 'kritik_saran',
                    'label' => 'Kritik & Saran',
                    'href'  => 'kritik-saran.php',
                    'icon'  => 'message',
                ],
                [
                    'key'   => 'akun',
                    'label' => 'Akun',
                    'href'  => 'akun.php',
                    'icon'  => 'user',
                ],
            ],
        ],
    ];
}

/**
 * Mengambil seluruh data fallback bila DB belum aktif.
 */
function ict_fallback_data(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = require __DIR__ . '/seed_fallback.php';
    }
    return $cache;
}

/**
 * Mengambil site_settings sebagai array associative.
 */
function ict_get_settings(): array
{
    $defaults = ict_fallback_data()['settings'];
    $pdo = ict_db();

    if (!$pdo) {
        return $defaults;
    }

    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Gunakan default jika tabel belum tersedia
    }

    return $defaults;
}

function ict_get_developers(): array
{
    $pdo = ict_db();
    if (!$pdo) {
        return ict_fallback_data()['developers'];
    }

    try {
        $rows = $pdo->query('SELECT * FROM developers ORDER BY sort_order ASC, year ASC, id ASC')->fetchAll();
        return $rows ?: ict_fallback_data()['developers'];
    } catch (Throwable $e) {
        return ict_fallback_data()['developers'];
    }
}

function ict_get_activities(?int $page = null, int $perPage = ICT_ACTIVITIES_PER_PAGE): array
{
    $pdo = ict_db();
    $all = [];

    if ($pdo) {
        try {
            $all = $pdo->query('SELECT * FROM activities ORDER BY sort_order ASC, id DESC')->fetchAll();
        } catch (Throwable $e) {
            $all = ict_fallback_data()['activities'];
        }
    } else {
        $all = ict_fallback_data()['activities'];
    }

    if ($page === null) {
        return $all;
    }

    $total = count($all);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;

    return [
        'items'       => array_slice($all, $offset, $perPage),
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $total,
        'total_pages' => $totalPages,
    ];
}

function ict_get_faqs(): array
{
    $pdo = ict_db();
    if (!$pdo) {
        return ict_fallback_data()['faqs'];
    }

    try {
        $rows = $pdo->query('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC')->fetchAll();
        return $rows ?: ict_fallback_data()['faqs'];
    } catch (Throwable $e) {
        return ict_fallback_data()['faqs'];
    }
}

function ict_get_materi(int $userId = 0, bool $includeDeleted = false): array
{
    $pdo = ict_db();
    if (!$pdo) {
        $items = ict_fallback_data()['materi'];
        $bookmarks = $_SESSION['demo_bookmarks'] ?? [];
        foreach ($items as &$item) {
            $item['is_bookmarked'] = !empty($bookmarks[(int) ($item['id'] ?? 0)]);
        }
        unset($item);
        return $items;
    }

    try {
        $where = $includeDeleted ? '' : 'WHERE m.deleted_at IS NULL';
        if ($userId > 0) {
            $sql = "SELECT m.*, IF(ub.id IS NULL, 0, 1) AS is_bookmarked
                    FROM materi m
                    LEFT JOIN user_bookmarks ub ON ub.item_type = 'materi' AND ub.item_id = m.id AND ub.user_id = :uid
                    {$where}
                    ORDER BY is_bookmarked DESC, m.sort_order ASC, m.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll() ?: [];
        }
        $rows = $pdo->query("SELECT m.*, 0 AS is_bookmarked FROM materi m {$where} ORDER BY m.sort_order ASC, m.id DESC")->fetchAll();
        return $rows ?: [];
    } catch (Throwable $e) {
        return ict_fallback_data()['materi'];
    }
}

function ict_get_tugas(int $userId = 0, bool $includeDeleted = false): array
{
    $pdo = ict_db();
    if (!$pdo) {
        $items = ict_fallback_data()['tugas'];
        $submitted = $_SESSION['demo_submissions'] ?? [];
        foreach ($items as &$item) {
            $sub = $submitted[$item['id']] ?? null;
            $item['submission'] = $sub;
        }
        unset($item);
        return $items;
    }

    try {
        $where = $includeDeleted ? '' : 'WHERE t.deleted_at IS NULL';
        $sql = "SELECT t.*, ts.status AS sub_status, ts.note AS sub_note, ts.link_url AS sub_link,
                       ts.file_url AS sub_file, ts.score AS sub_score, ts.feedback AS sub_feedback,
                       ts.graded_at AS sub_graded_at, ts.submitted_at AS sub_at
                FROM tugas t
                LEFT JOIN tugas_submissions ts ON ts.tugas_id = t.id AND ts.user_id = :uid
                {$where}
                ORDER BY t.due_date ASC, t.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['submission'] = $row['sub_status'] ? [
                'status'       => $row['sub_status'],
                'note'         => $row['sub_note'],
                'link_url'     => $row['sub_link'],
                'file_url'     => $row['sub_file'] ?? null,
                'score'        => $row['sub_score'] ?? null,
                'feedback'     => $row['sub_feedback'] ?? null,
                'graded_at'    => $row['sub_graded_at'] ?? null,
                'submitted_at' => $row['sub_at'],
            ] : null;
        }
        unset($row);

        return $rows ?: [];
    } catch (Throwable $e) {
        return ict_fallback_data()['tugas'];
    }
}

/**
 * Pencatatan log aktivitas (audit log)
 */
function ict_log_activity(?int $actorId, string $action, string $entityType = '', ?int $entityId = null, string $description = ''): void
{
    $pdo = ict_db();
    if (!$pdo) {
        return;
    }
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, description, ip_address)
             VALUES (:actor, :action, :etype, :eid, :desc, :ip)'
        );
        $stmt->execute([
            ':actor'  => $actorId,
            ':action' => substr($action, 0, 100),
            ':etype'  => $entityType !== '' ? substr($entityType, 0, 80) : null,
            ':eid'    => $entityId,
            ':desc'   => substr($description !== '' ? $description : $action, 0, 250),
            ':ip'     => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 60),
        ]);
    } catch (Throwable $e) {
        // Jangan ganggu alur utama jika gagal menulis log
    }
}

/**
 * Daftar pengumuman aktif sesuai role
 */
function ict_get_announcements(string $role, int $limit = 5, bool $activeOnly = true): array
{
    $pdo = ict_db();
    if (!$pdo) {
        return [];
    }
    $role = ict_normalize_role($role);
    $isFull = in_array($role, ict_full_access_roles(), true);
    try {
        $where = $activeOnly ? 'WHERE a.is_active = 1' : '';
        $sql = "SELECT a.*, u.full_name AS creator_name
                FROM announcements a
                LEFT JOIN users u ON u.id = a.created_by
                {$where}
                ORDER BY a.is_pinned DESC, a.created_at DESC
                LIMIT 50";
        $rows = $pdo->query($sql)->fetchAll() ?: [];
        $filtered = [];
        foreach ($rows as $row) {
            if (!$activeOnly) {
                $filtered[] = $row;
                continue;
            }
            $targets = strtolower(trim((string) ($row['target_roles'] ?? 'all')));
            if ($targets === '' || $targets === 'all' || $isFull) {
                $filtered[] = $row;
                continue;
            }
            $list = array_filter(array_map('trim', explode(',', $targets)));
            if (in_array($role, $list, true)) {
                $filtered[] = $row;
            }
        }
        return array_slice($filtered, 0, max(1, $limit));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Katalog halaman yang dapat dikontrol aksesnya (khusus role non-full-access)
 */
function ict_access_page_catalog(): array
{
    return [
        'absensi'      => 'Absensi',
        'materi'       => 'Materi',
        'tugas'        => 'Tugas',
        'anggota'      => 'Anggota',
        'kritik_saran' => 'Kritik & Saran',
    ];
}

function ict_get_blocked_page(string $slug, string $role): ?array
{
    $role = ict_normalize_role($role);
    if (in_array($role, ict_full_access_roles(), true)) {
        return null; // Ketua, Wakil, Admin, Alumni tidak pernah terkunci
    }
    $pdo = ict_db();
    if (!$pdo) {
        return null;
    }
    try {
        $stmt = $pdo->prepare('SELECT * FROM page_access_control WHERE page_slug = :s LIMIT 1');
        $stmt->execute([':s' => $slug]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $blocked = array_filter(array_map('trim', explode(',', strtolower((string) $row['blocked_roles']))));
        if (in_array('all', $blocked, true) || in_array($role, $blocked, true)) {
            return $row;
        }
    } catch (Throwable $e) {
        return null;
    }
    return null;
}

/**
 * Mengatur cookie `ict_user_token` secara aman.
 */
function ict_set_auth_cookie(string $rawToken, int $days = ICT_COOKIE_DAYS): void
{
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(ICT_COOKIE_NAME, $rawToken, [
        'expires'  => time() + ($days * 86400),
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[ICT_COOKIE_NAME] = $rawToken;
}

function ict_clear_auth_cookie(): void
{
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(ICT_COOKIE_NAME, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[ICT_COOKIE_NAME], $_SESSION['ict_demo_user']);
}

/**
 * Membuat token login baru dan menyimpannya ke DB + cookie `ict_user_token`.
 */
function ict_login_user(array $user): void
{
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + (ICT_COOKIE_DAYS * 86400));

    $pdo = ict_db();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO user_tokens (user_id, token_hash, user_agent, expires_at)
                 VALUES (:user_id, :token_hash, :user_agent, :expires_at)'
            );
            $stmt->execute([
                ':user_id'    => $user['id'],
                ':token_hash' => $tokenHash,
                ':user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 250),
                ':expires_at' => $expiresAt,
            ]);
        } catch (Throwable $e) {
            // Fallback ke session jika tabel token belum siap
            $_SESSION['ict_demo_user'] = $user;
        }
    } else {
        $_SESSION['ict_demo_user'] = $user;
    }

    ict_set_auth_cookie($rawToken);
}

/**
 * Menghapus token aktif dari database dan cookie.
 */
function ict_logout_user(): void
{
    $rawToken = $_COOKIE[ICT_COOKIE_NAME] ?? '';
    $pdo = ict_db();

    if ($pdo && $rawToken !== '') {
        try {
            $stmt = $pdo->prepare('DELETE FROM user_tokens WHERE token_hash = :hash');
            $stmt->execute([':hash' => hash('sha256', $rawToken)]);
        } catch (Throwable $e) {
            // Abaikan
        }
    }

    ict_clear_auth_cookie();
}

/**
 * Mendeteksi pengguna yang sedang login dari cookie `ict_user_token`.
 */
function ict_current_user(): ?array
{
    $rawToken = $_COOKIE[ICT_COOKIE_NAME] ?? '';
    if ($rawToken === '') {
        return null;
    }

    $pdo = ict_db();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'SELECT u.id, u.full_name, u.username, u.email, u.nohp, u.kelas, u.bio, u.minat, u.avatar_url, u.banner_url, u.banner_color, u.role, u.is_banned, u.last_activity, u.avatar_initials, u.created_at
                 FROM user_tokens ut
                 INNER JOIN users u ON u.id = ut.user_id
                 WHERE ut.token_hash = :hash AND ut.expires_at > NOW()
                 LIMIT 1'
            );
            $stmt->execute([':hash' => hash('sha256', $rawToken)]);
            $user = $stmt->fetch();
            if ($user) {
                if (!empty($user['is_banned'])) {
                    ict_logout_user();
                    return null;
                }
                $user['role'] = ict_normalize_role($user['role'] ?? 'member');
                return $user;
            }
        } catch (Throwable $e) {
            // Fallback session
        }
    }

    if (!empty($_SESSION['ict_demo_user']) && is_array($_SESSION['ict_demo_user'])) {
        $_SESSION['ict_demo_user']['role'] = ict_normalize_role($_SESSION['ict_demo_user']['role'] ?? 'member');
        return $_SESSION['ict_demo_user'];
    }

    return null;
}

function ict_is_logged_in(): bool
{
    return ict_current_user() !== null;
}

function ict_is_admin(): bool
{
    return ict_has_full_access();
}

/**
 * CSRF protection helper
 */
function ict_csrf_token(): string
{
    if (empty($_SESSION['ict_csrf'])) {
        $_SESSION['ict_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['ict_csrf'];
}

function ict_verify_csrf(?string $token): bool
{
    if (!$token || empty($_SESSION['ict_csrf'])) {
        return false;
    }
    return hash_equals($_SESSION['ict_csrf'], $token);
}
