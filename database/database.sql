-- ============================================================================
-- ICT MANZA Web Platform — MySQL Database Schema & Seed Data
-- Ekstrakurikuler Teknologi Informasi dan Komunikasi MAN 1 Banyumas
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ict_manza`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ict_manza`;

-- ----------------------------------------------------------------------------
-- 1. Tabel Pengguna (Admin & Anggota)
--    Akun default (admin@ictmanza.sch.id & siswa@ictmanza.sch.id) otomatis
--    dibuat dengan password_hash() asli PHP saat pertama kali aplikasi diakses.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel Token Autentikasi Cookie (`ict_user_token`)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`),
  KEY `idx_user_tokens_user` (`user_id`),
  CONSTRAINT `fk_user_tokens_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel Pengaturan Web (Hero, Profil, Lab, Sosial, Ayat, Footer)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'ICT MANZA'),
('site_tagline', 'Ekstrakurikuler Teknologi Informasi & Komunikasi MAN 1 Banyumas'),
('hero_badge', 'MAN 1 BANYUMAS • OFFICIAL ICT COMMUNITY'),
('hero_title', 'Hello, World'),
('hero_highlight', 'ICT MANZA'),
('hero_subtitle', 'Ruang belajar dan berkarya bersama di bidang AI, Coding, dan Microsoft App untuk membentuk generasi madrasah yang cerdas digital.'),
('hero_btn_register', 'Daftar Sekarang'),
('hero_btn_login', 'Login'),
('hero_btn_app', 'Masuk Aplikasi'),
('profile_eyebrow', 'PROFIL & LABORATORIUM'),
('profile_title', 'Belajar Nyaman di Ruang Kreatif Digital'),
('profile_description', 'ICT MANZA adalah wadah ekstrakurikuler resmi MAN 1 Banyumas yang membimbing siswa mengenal teknologi modern secara terarah, menyenangkan, dan aplikatif untuk kebutuhan sekolah maupun masa depan.'),
('profile_schedule', 'Rabu, 14.40 - 16.00'),
('profile_location', 'Lab Komputer Lt. 2 MAN 1 Banyumas'),
('profile_focus', 'AI, Coding, Microsoft App'),
('profile_lab_image', 'assets/img/lab-komputer.jpg'),
('footer_cta_title', 'Penasaran dengan dunia IT?'),
('footer_cta_subtitle', 'Gabung bersama teman-teman kreatif di ICT MANZA dan mulai perjalanan belajarmu setiap hari Rabu.'),
('footer_copyright', 'Copyright © 2026 by ICT MANZA.'),
('social_youtube', 'https://youtube.com'),
('social_instagram', 'https://instagram.com'),
('social_tiktok', 'https://tiktok.com'),
('app_hero_greeting', 'Mau Belajar Apa'),
('app_hero_title', 'Hari Ini?'),
('app_quote_source', 'Q.S Al-Mujadalah : 11'),
('app_quote_arabic', 'يَرْفَعِ اللّٰهُ الَّذِيْنَ اٰمَنُوْا مِنْكُمْ وَالَّذِيْنَ اُوْتُوا الْعِلْمَ دَرَجٰتٍۗ وَاللّٰهُ بِمَا تَعْمَلُوْنَ خَبِيْرٌ'),
('app_quote_translation', 'Allah niscaya akan mengangkat orang-orang yang beriman di antaramu dan orang-orang yang diberi ilmu beberapa derajat. Allah Mahateliti terhadap apa yang kamu kerjakan.')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- ----------------------------------------------------------------------------
-- 4. Tabel Roadmap Developer
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `developers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `year` VARCHAR(10) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `role_label` VARCHAR(100) NOT NULL DEFAULT 'Pengembang Generasi',
  `bio` VARCHAR(255) DEFAULT NULL,
  `photo_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `developers` (`year`, `name`, `role_label`, `bio`, `photo_url`, `sort_order`) VALUES
('2024', 'zameer', 'Generasi Perintis 2024', 'Meletakkan pondasi awal ekosistem digital dan komunitas belajar ICT MANZA.', 'assets/img/dev-2024.png', 1),
('2025', 'rill_hv', 'Pengembang Platform 2025', 'Menyempurnakan tampilan modern, layanan anggota, dan ruang dokumentasi kegiatan.', 'assets/img/dev-2025.png', 2),
('2026', 'whave', 'Inovator Masa Depan 2026', 'Mengembangkan fitur kolaborasi belajar, integrasi materi AI, dan pengembangan berkelanjutan.', 'assets/img/dev-2026.png', 3);

-- ----------------------------------------------------------------------------
-- 5. Tabel Dokumentasi Kegiatan (9 item untuk uji pagination 6 per halaman)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `event_date` VARCHAR(50) NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activities` (`title`, `category`, `description`, `event_date`, `image_url`, `sort_order`) VALUES
('Belajar Aplikasi AI', 'AI', 'Mengenal pemanfaatan kecerdasan buatan untuk merangkum materi, membuat presentasi, dan membantu produktivitas belajar siswa.', 'Januari 2026', 'assets/img/activity-ai.svg', 1),
('Belajar Coding', 'Coding', 'Latihan dasar logika dan pembuatan karya digital sederhana secara bertahap dan mudah diikuti pemula.', 'Februari 2026', 'assets/img/activity-coding.jpg', 2),
('Belajar Microsoft App', 'Microsoft App', 'Pendalaman Microsoft Word, Excel, dan PowerPoint untuk menunjang tugas sekolah, laporan, dan presentasi.', 'Maret 2026', 'assets/img/activity-microsoft.jpg', 3),
('Workshop Prompt AI Kreatif', 'AI', 'Praktik menyusun instruksi yang tepat agar alat AI menghasilkan ide belajar dan desain yang lebih akurat.', 'April 2026', 'assets/img/activity-ai.svg', 4),
('Pengolahan Data dengan Excel', 'Microsoft App', 'Simulasi pengolahan nilai, tabel rapi, rumus dasar, serta pembuatan grafik informasi yang mudah dibaca.', 'Mei 2026', 'assets/img/activity-microsoft.jpg', 5),
('Logika & Algoritma Pemula', 'Coding', 'Diskusi kelompok menyusun langkah penyelesaian masalah melalui tantangan permainan logika yang seru.', 'Juni 2026', 'assets/img/activity-coding.jpg', 6),
('Desain Slide Presentasi Modern', 'Microsoft App', 'Tips tata letak, warna, dan transisi elegan pada PowerPoint agar presentasi kelas lebih menarik perhatian.', 'Juli 2026', 'assets/img/activity-microsoft.jpg', 7),
('Eksplorasi AI untuk Riset', 'AI', 'Belajar memverifikasi informasi dan menggunakan teknologi AI secara bijak, etis, dan bertanggung jawab.', 'Agustus 2026', 'assets/img/activity-ai.svg', 8),
('Mini Showcase Karya Anggota', 'Coding', 'Sesi presentasi hasil karya terbaik anggota ICT MANZA di hadapan pembina dan sesama peserta.', 'September 2026', 'assets/img/activity-coding.jpg', 9);

-- ----------------------------------------------------------------------------
-- 6. Tabel FAQ (Pertanyaan Umum)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `faqs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` VARCHAR(200) NOT NULL,
  `answer` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `faqs` (`question`, `answer`, `sort_order`) VALUES
('Apa saja manfaat bergabung dengan ICT MANZA?', 'Anggota akan mendapatkan pengalaman praktik langsung seputar AI, Coding, dan Microsoft App, melatih kerja sama tim, menambah relasi antarkelas, serta memperoleh bekal keterampilan digital yang berguna untuk tugas sekolah dan masa depan.', 1),
('Kapan jadwal dan di mana lokasi kegiatan dilaksanakan?', 'Kegiatan rutin dilaksanakan setiap hari Rabu pukul 14.40 - 16.00 WIB bertempat di Lab Komputer Lt. 2 MAN 1 Banyumas.', 2),
('Fasilitas apa saja yang tersedia untuk anggota?', 'Tersedia komputer laboratorium yang terhubung ke jaringan internet, proyektor pembelajaran, modul latihan terstruktur, bimbingan langsung dari pengurus, serta layanan konsultasi materi secara online.', 3),
('Apakah pemula yang belum pernah belajar komputer boleh ikut?', 'Tentu sangat boleh. Seluruh materi dimulai dari dasar dan didampingi secara bertahap sehingga siapa pun bisa mengikuti dengan nyaman.', 4);

-- ----------------------------------------------------------------------------
-- 7. Tabel Materi Pembelajaran (App Internal)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `materi` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `materi` (`title`, `category`, `level`, `duration`, `summary`, `image_url`, `content_type`, `canva_embed`, `youtube_embed`, `sort_order`) VALUES
('Perkenalan Ekstrakurikuler', 'AI', 'Dasar', '30 Menit', 'Kenali ekstrakurikuler ICT MANZA, raih kesempatan emasmu untuk lebih paham tentang dunia teknologi.', 'assets/img/galeri-materi/ekstra.png', 'canva', 'https://www.canva.com/design/DAGtSHsTdn8/GVAHBTkp2YJ5l_lt89tRug/view?embed', NULL, 1),
('Tips Membuat Video Perkenalan', 'AI', 'Dasar', '25 Menit', 'Perkenalan yang keren bikin kamu makin dikenal banyak orang.', 'assets/img/galeri-materi/perkenalan.png', 'youtube', NULL, 'https://www.youtube.com/embed/CV6ogiDF63Y', 2),
('Pengenalan Microsoft Word', 'Microsoft App', 'Dasar', '40 Menit', 'Microsoft Word membantu pengguna dalam mengetik dan mengedit teks secara rapi.', 'assets/img/galeri-materi/word.png', 'canva', 'https://www.canva.com/design/DAGWuqEJBKE/1m8UetzBW0ayub4aazRqqA/view?embed', NULL, 3),
('Pengenalan Surat Resmi', 'Microsoft App', 'Dasar', '35 Menit', 'Salah satu jenis surat yang digunakan untuk keperluan formal di sekolah maupun organisasi.', 'assets/img/galeri-materi/surat.png', 'canva', 'https://www.canva.com/design/DAGxjnogYC4/Rvli6yQ7NkxI3KaTVVJq3g/view?embed', NULL, 4),
('Tips Membuat Surat Resmi', 'Microsoft App', 'Menengah', '30 Menit', 'Buat surat resmi agar sesuai tata letak dan standar penulisan.', 'assets/img/galeri-materi/suratyt.png', 'youtube', NULL, 'https://www.youtube.com/embed/dUSZwFNVRPI', 5),
('Pengenalan Microsoft Excel', 'Microsoft App', 'Dasar', '45 Menit', 'Microsoft Excel membantu pengguna dalam mengelola dan menganalisis data.', 'assets/img/galeri-materi/excel1.png', 'canva', 'https://www.canva.com/design/DAGac216C-k/eCpNLxKqp8Pnz8zeLWwfLQ/view?embed', NULL, 6),
('Tabel Pivot Pada Excel', 'Microsoft App', 'Menengah', '45 Menit', 'Pivot Table mengubah data mentah menjadi informasi yang lebih padat dan mudah dipahami.', 'assets/img/galeri-materi/excel2.png', 'canva', 'https://www.canva.com/design/DAGeBLJlnzg/OLiXPM5WBH-wPbttv-mcCQ/view?embed', NULL, 7),
('Tips Membuat Vlookup Pada Excel', 'Microsoft App', 'Menengah', '30 Menit', 'Ubah caramu mengambil dan mencocokkan data di Excel agar jauh lebih cepat.', 'assets/img/galeri-materi/vlookup.png', 'youtube', NULL, 'https://www.youtube.com/embed/Q30BaV6fpTY', 8),
('Tips Membuat Poster Yang Menarik', 'AI', 'Dasar', '35 Menit', 'Poster berfungsi untuk menyampaikan informasi dan mempromosikan karya secara menarik.', 'assets/img/galeri-materi/poster.png', 'canva', 'https://www.canva.com/design/DAGcHsOqPA8/fao5oyWJhzLVBtuSYJGs-g/view?embed', NULL, 9),
('Tips Membuat CV ATS Friendly', 'Microsoft App', 'Menengah', '40 Menit', 'CV berfungsi untuk memberikan informasi terstruktur kepada pembaca maupun perekrut.', 'assets/img/galeri-materi/cv.png', 'canva', 'https://www.canva.com/design/DAGfO_ji0_k/JN7Nlgx2IaJErc0hF292Aw/view?embed', NULL, 10),
('Pengenalan HTML', 'Coding', 'Dasar', '45 Menit', 'HTML berguna untuk membuat struktur dan konten utama pada halaman web.', 'assets/img/galeri-materi/html.png', 'canva', 'https://www.canva.com/design/DAGer6SWxlk/4ouYnzIZT356jin3tsxxyg/view?embed', NULL, 11),
('Praktek Membuat HTML', 'Coding', 'Dasar', '35 Menit', 'Sudah cukup teori membuat struktur dasar web? Langsung praktikkan langkah demi langkah!', 'assets/img/galeri-materi/html-y.png', 'youtube', NULL, 'https://www.youtube.com/embed/K9L8bizCJzw', 12),
('Pengenalan CSS', 'Coding', 'Dasar', '45 Menit', 'CSS berguna untuk menentukan gaya tampilan website seperti tata letak, warna, dan font.', 'assets/img/galeri-materi/css.png', 'canva', 'https://www.canva.com/design/DAGewmfqvE0/kTKtsnAiuNZ2jK6P0KNcxQ/view?embed', NULL, 13),
('Praktek Membuat CSS', 'Coding', 'Menengah', '35 Menit', 'Hias halaman web HTML kamu agar terlihat modern, rapi, dan berwarna.', 'assets/img/galeri-materi/css-y.png', 'youtube', NULL, 'https://www.youtube.com/embed/zuNx5_RP6r8', 14),
('Pengenalan Python 1', 'Coding', 'Dasar', '45 Menit', 'Mengenal konsep awal bahasa pemrograman Python secara bertahap dan ramah pemula.', 'assets/img/galeri-materi/python1.png', 'canva', 'https://www.canva.com/design/DAGeB7kPElA/CGcNOmU1tqA4KbWYf9fZ3w/view?embed', NULL, 15),
('Pengenalan Python 2', 'Coding', 'Menengah', '45 Menit', 'Melanjutkan pemahaman dasar Python untuk menyelesaikan latihan logika.', 'assets/img/galeri-materi/python2.png', 'canva', 'https://www.canva.com/design/DAGrJI628yk/FdE1hSrojwc2P5BuJbhjig/view?embed', NULL, 16),
('Tips Membuat Kalkulator Dengan Python', 'Coding', 'Menengah', '35 Menit', 'Praktik langsung membangun aplikasi kalkulator sederhana menggunakan Python.', 'assets/img/galeri-materi/kpython.png', 'youtube', NULL, 'https://www.youtube.com/embed/gs-USjYlX0M', 17),
('Apa Itu Bahasa Pemrograman', 'Coding', 'Dasar', '30 Menit', 'Memahami pengertian, fungsi, dan peran bahasa pemrograman dalam dunia digital.', 'assets/img/galeri-materi/kpython.png', 'canva', 'https://www.canva.com/design/DAG3pPQ9slo/y-6qXqjBx5KVTsAWOJZgkw/view?embed', NULL, 18);

-- ----------------------------------------------------------------------------
-- 8. Tabel Tugas Anggota (Data dari folder new for opencode)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tugas` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tugas` (`title`, `category`, `description`, `due_date`, `points`, `task_type`, `external_url`, `image_url`) VALUES
('Microsoft Excel', 'Microsoft App', 'QUIZ | MICROSOFT EXCEL #1', '2025-01-16', 100, 'quiz', 'https://quizizz.com/join?gc=22233552', 'assets/img/galeri-tugas/excel1.png'),
('Pivot Table', 'Microsoft App', 'BAHAN | MICROSOFT EXCEL #2', NULL, 100, 'file', 'assets/downloads/Bahan-Pivot-Table-ICT.xlsx', 'assets/img/galeri-tugas/excel2.png'),
('Membuat HTML', 'Coding', 'PRAKTEK | PENGGUNAAN HTML', NULL, 100, 'youtube', 'https://youtu.be/K9L8bizCJzw', 'assets/img/galeri-tugas/html.png'),
('Membuat CSS', 'Coding', 'PRAKTEK | PENGGUNAAN CSS', NULL, 100, 'youtube', 'https://youtu.be/zuNx5_RP6r8', 'assets/img/galeri-tugas/css.png'),
('Membuat Poster', 'AI', 'CHALLENGE | POSTER CHALLENGE', '2025-01-25', 100, 'drive', 'https://drive.google.com/drive/folders/15cuR6gApTxBHCGYP_ODtvs288iuiyGhm', 'assets/img/galeri-tugas/poster.png'),
('Bahan HTML', 'Coding', 'BAHAN | BAHAN HTML', NULL, 100, 'file', 'assets/downloads/logincadangan.html', 'assets/img/galeri-tugas/bahanhtml.png'),
('Bahan CSS', 'Coding', 'BAHAN | BAHAN CSS', NULL, 100, 'file', 'assets/downloads/style.css', 'assets/img/galeri-tugas/bahancss.png'),
('Memilih Divisi', 'AI', 'PANDUAN | PANDUAN DIVISI', NULL, 100, 'canva', 'https://www.canva.com/design/DAGmhiLIHE8/lyGXyILYa-2lSYypFo1hpw/view?embed', 'assets/img/galeri-tugas/divisi.png');

CREATE TABLE IF NOT EXISTS `tugas_submissions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Tabel Kritik & Saran
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kritik_saran` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Tabel Perizinan (Sakit & Ada Acara)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perizinan` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Tabel Konsultasi (Bingung & Butuh Bantuan)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `konsultasi` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Tabel Sesi Absensi & Kehadiran Anggota (QR & OTP 1 Menit per Sesi)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `absensi_sessions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `absensi` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Tabel Pengumuman, Log Aktivitas, Bookmark Materi & Kontrol Akses Halaman
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_bookmarks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `item_type` ENUM('materi') NOT NULL DEFAULT 'materi',
  `item_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_bookmark` (`user_id`, `item_type`, `item_id`),
  CONSTRAINT `fk_bookmark_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_access_control` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_slug` VARCHAR(80) NOT NULL,
  `page_label` VARCHAR(100) NOT NULL,
  `blocked_roles` VARCHAR(180) NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `closed_by` INT UNSIGNED DEFAULT NULL,
  `closed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_page_slug` (`page_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Tabel Koneksi Teman & Chat Pribadi 1-lawan-1
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `friendships` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direct_messages` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
