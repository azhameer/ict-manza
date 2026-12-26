<?php
declare(strict_types=1);

/**
 * Koneksi Database PDO MySQL — ICT MANZA
 * Dilengkapi auto-inisialisasi tabel & auto-migrasi kolom agar langsung siap pakai.
 */

define('DB_HOST', getenv('ICT_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('ICT_DB_PORT') ?: '3306');
define('DB_NAME', getenv('ICT_DB_NAME') ?: 'ict_manza');
define('DB_USER', getenv('ICT_DB_USER') ?: 'root');
define('DB_PASS', getenv('ICT_DB_PASS') ?: '');

$GLOBALS['ict_pdo'] = null;
$GLOBALS['ict_db_connected'] = false;
$GLOBALS['ict_db_error'] = null;

function ict_db(): ?PDO
{
    static $attempted = false;

    if ($attempted) {
        return $GLOBALS['ict_pdo'];
    }
    $attempted = true;

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 2,
        ]);

        $GLOBALS['ict_pdo'] = $pdo;
        $GLOBALS['ict_db_connected'] = true;

        ict_ensure_schema($pdo);
        ict_ensure_default_users($pdo);

        return $pdo;
    } catch (Throwable $e) {
        $GLOBALS['ict_db_error'] = $e->getMessage();
        $GLOBALS['ict_db_connected'] = false;
        return null;
    }
}

function ict_is_db_connected(): bool
{
    ict_db();
    return (bool) ($GLOBALS['ict_db_connected'] ?? false);
}

/**
 * Memastikan seluruh tabel inti tersedia & kolom terbaru sudah ditambahkan
 * secara aman (idempotent) ketika database kosong atau masih versi lama.
 */
function ict_ensure_schema(PDO $pdo): void
{
    $statements = [
        "CREATE TABLE IF NOT EXISTS `users` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `full_name` VARCHAR(120) NOT NULL,
          `username` VARCHAR(60) NOT NULL,
          `email` VARCHAR(150) NOT NULL,
          `nohp` VARCHAR(25) DEFAULT NULL,
          `kelas` VARCHAR(40) DEFAULT 'X-1',
          `bio` VARCHAR(255) DEFAULT NULL,
          `minat` VARCHAR(255) DEFAULT NULL,
          `alasan_join` TEXT DEFAULT NULL,
          `avatar_url` VARCHAR(255) DEFAULT NULL,
          `banner_url` VARCHAR(255) DEFAULT NULL,
          `banner_color` VARCHAR(32) DEFAULT 'ocean',
          `password_hash` VARCHAR(255) NOT NULL,
          `role` ENUM('ketua', 'wakil', 'admin', 'alumni', 'pengurus', 'member') NOT NULL DEFAULT 'member',
          `is_banned` TINYINT(1) NOT NULL DEFAULT 0,
          `last_activity` DATETIME DEFAULT NULL,
          `avatar_initials` VARCHAR(4) DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_users_email` (`email`),
          UNIQUE KEY `uniq_users_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `user_tokens` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` INT UNSIGNED NOT NULL,
          `token_hash` CHAR(64) NOT NULL,
          `user_agent` VARCHAR(255) DEFAULT NULL,
          `expires_at` DATETIME NOT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_token_hash` (`token_hash`),
          KEY `idx_user_tokens_user` (`user_id`),
          CONSTRAINT `fk_user_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `site_settings` (
          `setting_key` VARCHAR(80) NOT NULL,
          `setting_value` TEXT NOT NULL,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `developers` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `year` VARCHAR(10) NOT NULL,
          `name` VARCHAR(80) NOT NULL,
          `role_label` VARCHAR(100) NOT NULL DEFAULT 'Pengembang Generasi',
          `bio` VARCHAR(255) DEFAULT NULL,
          `photo_url` VARCHAR(255) NOT NULL,
          `sort_order` INT NOT NULL DEFAULT 0,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `activities` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `title` VARCHAR(120) NOT NULL,
          `category` VARCHAR(60) NOT NULL,
          `description` VARCHAR(255) NOT NULL,
          `event_date` VARCHAR(50) NOT NULL,
          `image_url` VARCHAR(255) NOT NULL,
          `sort_order` INT NOT NULL DEFAULT 0,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `faqs` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `question` VARCHAR(200) NOT NULL,
          `answer` TEXT NOT NULL,
          `sort_order` INT NOT NULL DEFAULT 0,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `materi` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `title` VARCHAR(140) NOT NULL,
          `category` ENUM('AI', 'Coding', 'Microsoft App') NOT NULL,
          `level` ENUM('Dasar', 'Menengah', 'Lanjutan') NOT NULL DEFAULT 'Dasar',
          `duration` VARCHAR(40) NOT NULL DEFAULT '45 Menit',
          `summary` TEXT NOT NULL,
          `image_url` VARCHAR(255) NOT NULL,
          `content_type` ENUM('link', 'pdf', 'canva', 'youtube') NOT NULL DEFAULT 'link',
          `pdf_url` VARCHAR(255) DEFAULT NULL,
          `canva_embed` VARCHAR(500) DEFAULT NULL,
          `youtube_embed` VARCHAR(500) DEFAULT NULL,
          `resource_url` VARCHAR(255) DEFAULT '#',
          `sort_order` INT NOT NULL DEFAULT 0,
          `deleted_at` DATETIME DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `tugas` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `title` VARCHAR(150) NOT NULL,
          `category` ENUM('AI', 'Coding', 'Microsoft App') NOT NULL,
          `description` TEXT NOT NULL,
          `due_date` DATE DEFAULT NULL,
          `points` INT NOT NULL DEFAULT 100,
          `task_type` ENUM('umum', 'quiz', 'drive', 'file', 'youtube', 'canva') NOT NULL DEFAULT 'umum',
          `external_url` VARCHAR(500) DEFAULT NULL,
          `image_url` VARCHAR(255) DEFAULT NULL,
          `deleted_at` DATETIME DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `tugas_submissions` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `tugas_id` INT UNSIGNED NOT NULL,
          `user_id` INT UNSIGNED NOT NULL,
          `note` TEXT DEFAULT NULL,
          `link_url` VARCHAR(255) DEFAULT NULL,
          `file_url` VARCHAR(255) DEFAULT NULL,
          `status` ENUM('Selesai', 'Dinilai') NOT NULL DEFAULT 'Selesai',
          `score` INT UNSIGNED DEFAULT NULL,
          `feedback` TEXT DEFAULT NULL,
          `graded_by` INT UNSIGNED DEFAULT NULL,
          `graded_at` DATETIME DEFAULT NULL,
          `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_tugas_user` (`tugas_id`, `user_id`),
          CONSTRAINT `fk_sub_tugas` FOREIGN KEY (`tugas_id`) REFERENCES `tugas` (`id`) ON DELETE CASCADE,
          CONSTRAINT `fk_sub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `kritik_saran` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` INT UNSIGNED DEFAULT NULL,
          `sender_name` VARCHAR(120) NOT NULL,
          `category` ENUM('Materi', 'Fasilitas Lab', 'Pelayanan', 'Saran Fitur', 'Lainnya') NOT NULL DEFAULT 'Lainnya',
          `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
          `message` TEXT NOT NULL,
          `status` ENUM('Diterima', 'Ditinjau', 'Selesai') NOT NULL DEFAULT 'Diterima',
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_kritik_user` (`user_id`),
          CONSTRAINT `fk_kritik_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `perizinan` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` INT UNSIGNED DEFAULT NULL,
          `student_name` VARCHAR(120) NOT NULL,
          `kelas` VARCHAR(40) NOT NULL,
          `izin_date` DATE NOT NULL,
          `reason_type` ENUM('Sakit', 'Ada Acara', 'Keperluan Sekolah') NOT NULL,
          `reason_detail` TEXT NOT NULL,
          `status` ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
          `reply_note` VARCHAR(255) DEFAULT NULL,
          `reviewed_by` INT UNSIGNED DEFAULT NULL,
          `reviewed_at` DATETIME DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_izin_user` (`user_id`),
          CONSTRAINT `fk_izin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `konsultasi` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` INT UNSIGNED DEFAULT NULL,
          `student_name` VARCHAR(120) NOT NULL,
          `email` VARCHAR(150) NOT NULL,
          `topic` VARCHAR(120) NOT NULL,
          `question` TEXT NOT NULL,
          `status` ENUM('Menunggu Balasan', 'Dibalas') NOT NULL DEFAULT 'Menunggu Balasan',
          `reply_text` TEXT DEFAULT NULL,
          `replied_by` INT UNSIGNED DEFAULT NULL,
          `replied_at` DATETIME DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_konsul_user` (`user_id`),
          CONSTRAINT `fk_konsul_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `absensi_sessions` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `title` VARCHAR(120) NOT NULL,
          `session_date` DATE NOT NULL,
          `started_at` DATETIME NOT NULL,
          `ended_at` DATETIME DEFAULT NULL,
          `status` ENUM('aktif', 'selesai') NOT NULL DEFAULT 'aktif',
          `created_by` INT UNSIGNED DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          CONSTRAINT `fk_absensi_sess_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `absensi` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `session_id` INT UNSIGNED DEFAULT NULL,
          `user_id` INT UNSIGNED NOT NULL,
          `student_name` VARCHAR(120) NOT NULL,
          `kelas` VARCHAR(40) DEFAULT NULL,
          `absen_date` DATE NOT NULL,
          `absen_time` TIME NOT NULL,
          `method` ENUM('TTD') NOT NULL DEFAULT 'TTD',
          `signature_url` VARCHAR(255) DEFAULT NULL,
          `status` ENUM('Hadir', 'Sakit', 'Izin') NOT NULL DEFAULT 'Hadir',
          `note` VARCHAR(255) DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_absen_user_session` (`user_id`, `session_id`),
          CONSTRAINT `fk_absensi_session` FOREIGN KEY (`session_id`) REFERENCES `absensi_sessions` (`id`) ON DELETE CASCADE,
          CONSTRAINT `fk_absensi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `announcements` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `title` VARCHAR(180) NOT NULL,
          `body` TEXT NOT NULL,
          `target_roles` VARCHAR(120) NOT NULL DEFAULT 'all',
          `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
          `is_active` TINYINT(1) NOT NULL DEFAULT 1,
          `created_by` INT UNSIGNED DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME DEFAULT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_announcements_active` (`is_active`, `is_pinned`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `activity_logs` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `actor_id` INT UNSIGNED DEFAULT NULL,
          `action` VARCHAR(100) NOT NULL,
          `entity_type` VARCHAR(80) DEFAULT NULL,
          `entity_id` INT UNSIGNED DEFAULT NULL,
          `description` VARCHAR(255) NOT NULL,
          `ip_address` VARCHAR(64) DEFAULT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_activity_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `user_bookmarks` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` INT UNSIGNED NOT NULL,
          `item_type` ENUM('materi') NOT NULL DEFAULT 'materi',
          `item_id` INT UNSIGNED NOT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_user_bookmark` (`user_id`, `item_type`, `item_id`),
          CONSTRAINT `fk_bookmark_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `page_access_control` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `page_slug` VARCHAR(80) NOT NULL,
          `page_label` VARCHAR(100) NOT NULL,
          `blocked_roles` VARCHAR(180) NOT NULL,
          `reason` VARCHAR(255) DEFAULT NULL,
          `closed_by` INT UNSIGNED DEFAULT NULL,
          `closed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_page_slug` (`page_slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `friendships` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `requester_id` INT UNSIGNED NOT NULL,
          `addressee_id` INT UNSIGNED NOT NULL,
          `status` ENUM('pending', 'accepted') NOT NULL DEFAULT 'pending',
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_friend_pair` (`requester_id`, `addressee_id`),
          KEY `idx_friend_addressee` (`addressee_id`, `status`),
          CONSTRAINT `fk_friend_req` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
          CONSTRAINT `fk_friend_add` FOREIGN KEY (`addressee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `direct_messages` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `sender_id` INT UNSIGNED NOT NULL,
          `receiver_id` INT UNSIGNED NOT NULL,
          `body` TEXT NOT NULL,
          `is_read` TINYINT(1) NOT NULL DEFAULT 0,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_dm_pair` (`sender_id`, `receiver_id`, `created_at`),
          KEY `idx_dm_unread` (`receiver_id`, `is_read`),
          CONSTRAINT `fk_dm_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
          CONSTRAINT `fk_dm_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // Lanjutkan tabel berikutnya
        }
    }

    // Auto-migrasi kolom baru pada database lama (aman jika kolom sudah ada)
    $columnMigrations = [
        ['users',   'nohp',          "VARCHAR(25) DEFAULT NULL"],
        ['users',   'bio',           "VARCHAR(255) DEFAULT NULL"],
        ['users',   'minat',         "VARCHAR(255) DEFAULT NULL"],
        ['users',   'alasan_join',   "TEXT DEFAULT NULL"],
        ['users',   'avatar_url',    "VARCHAR(255) DEFAULT NULL"],
        ['users',   'banner_url',    "VARCHAR(255) DEFAULT NULL"],
        ['users',   'banner_color',  "VARCHAR(32) DEFAULT 'ocean'"],
        ['users',             'is_banned',     "TINYINT(1) NOT NULL DEFAULT 0"],
        ['users',             'last_activity', "DATETIME DEFAULT NULL"],
        ['materi',            'content_type',  "ENUM('link','pdf','canva','youtube') NOT NULL DEFAULT 'link'"],
        ['materi',            'pdf_url',       "VARCHAR(255) DEFAULT NULL"],
        ['materi',            'canva_embed',   "VARCHAR(500) DEFAULT NULL"],
        ['materi',            'youtube_embed', "VARCHAR(500) DEFAULT NULL"],
        ['materi',            'deleted_at',    "DATETIME DEFAULT NULL"],
        ['tugas',             'task_type',     "ENUM('umum','quiz','drive','file','youtube','canva') NOT NULL DEFAULT 'umum'"],
        ['tugas',             'external_url',  "VARCHAR(500) DEFAULT NULL"],
        ['tugas',             'image_url',     "VARCHAR(255) DEFAULT NULL"],
        ['tugas',             'deleted_at',    "DATETIME DEFAULT NULL"],
        ['tugas_submissions', 'file_url',      "VARCHAR(255) DEFAULT NULL"],
        ['tugas_submissions', 'score',         "INT UNSIGNED DEFAULT NULL"],
        ['tugas_submissions', 'feedback',      "TEXT DEFAULT NULL"],
        ['tugas_submissions', 'graded_by',     "INT UNSIGNED DEFAULT NULL"],
        ['tugas_submissions', 'graded_at',     "DATETIME DEFAULT NULL"],
        ['absensi',           'session_id',    "INT UNSIGNED DEFAULT NULL"],
        ['absensi',           'signature_url', "VARCHAR(255) DEFAULT NULL"],
        ['absensi',           'note',          "VARCHAR(255) DEFAULT NULL"],
        ['perizinan',         'reply_note',    "VARCHAR(255) DEFAULT NULL"],
        ['perizinan',         'reviewed_by',   "INT UNSIGNED DEFAULT NULL"],
        ['perizinan',         'reviewed_at',   "DATETIME DEFAULT NULL"],
        ['konsultasi',        'reply_text',    "TEXT DEFAULT NULL"],
        ['konsultasi',        'replied_by',    "INT UNSIGNED DEFAULT NULL"],
        ['konsultasi',        'replied_at',    "DATETIME DEFAULT NULL"],
    ];

    foreach ($columnMigrations as [$table, $col, $def]) {
        try {
            $chk = $pdo->prepare(
                'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
            );
            $chk->execute([':t' => $table, ':c' => $col]);
            if ((int) $chk->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}");
            }
        } catch (Throwable $e) {
            // Lewati bila izin ALTER terbatas
        }
    }

    // Perbarui ENUM role & status absensi agar mendukung 6 role sederhana dan status Hadir/Sakit/Izin
    $enumMigrations = [
        "ALTER TABLE `users` MODIFY COLUMN `role` ENUM('ketua','wakil','admin','alumni','pengurus','member') NOT NULL DEFAULT 'member'",
        "ALTER TABLE `absensi` MODIFY COLUMN `status` ENUM('Hadir','Sakit','Izin') NOT NULL DEFAULT 'Hadir'",
    ];
    foreach ($enumMigrations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // Lewati bila izin terbatas
        }
    }
}

/**
 * Membuat akun admin & anggota default menggunakan password_hash() asli PHP
 * hanya ketika tabel users masih kosong.
 */
function ict_ensure_default_users(PDO $pdo): void
{
    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, kelas, password_hash, role, avatar_initials)
             VALUES (:full_name, :username, :email, :kelas, :password_hash, :role, :initials)'
        );

        $stmt->execute([
            ':full_name'     => 'Pengurus ICT MANZA',
            ':username'      => 'admin',
            ':email'         => 'admin@ictmanza.sch.id',
            ':kelas'         => 'Pengurus',
            ':password_hash' => password_hash('AdminManza2026!', PASSWORD_DEFAULT),
            ':role'          => 'admin',
            ':initials'      => 'AD',
        ]);

        $stmt->execute([
            ':full_name'     => 'Siswa Anggota',
            ':username'      => 'siswa',
            ':email'         => 'siswa@ictmanza.sch.id',
            ':kelas'         => 'XI-1',
            ':password_hash' => password_hash('SiswaManza2026!', PASSWORD_DEFAULT),
            ':role'          => 'member',
            ':initials'      => 'SA',
        ]);
    } catch (Throwable $e) {
        // Lewati jika gagal membuat akun default
    }
}
