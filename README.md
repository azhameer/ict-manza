# ICT MANZA Web Platform

Platform web resmi **ICT MANZA** (Ekstrakurikuler Teknologi Informasi dan Komunikasi MAN 1 Banyumas) yang menggabungkan:
1. **Landing Page** futuristik (`index.php`) dengan animasi 3D Canvas, parallax & right-side blur Lab Komputer, roadmap developer animasi mengalir (`2024 zameer` → `2025 rill_hv` → `2026 whave`), dokumentasi kegiatan dengan pagination (maks. 6 kartu/halaman), dan FAQ akordeon.
2. **Autentikasi berbasis Cookie (`ict_user_token`)** di `login.php`, `register.php`, dan `logout.php`. Tombol di Hero Section berubah otomatis menjadi **Masuk Aplikasi** saat sudah login.
3. **Aplikasi Internal Modular (`app/`)**:
   - `app/index.php` mengadopsi seluruh data dari desain sebelumnya dengan tampilan baru **Futuristic Academic Tech**, **jam realtime Bahasa Indonesia**, modal **Tanya Sekarang** (konsultasi) & **Izin Sekarang** (perizinan), 3 kartu **Kegiatan ICT MANZA** (Coding, Microsoft App, Aplikasi AI), kutipan **Q.S Al-Mujadalah : 11**, logo mitra, dan footer.
   - **Sidebar responsif**:
     - **Desktop (≥ 1025px)**: Bar samping lebar (`264px`) lengkap dengan profil, label menu, dan badge.
     - **Tablet (768px – 1024px)**: Otomatis mengecil jadi bar ikon ramping (`76px`) dengan tooltip hover & tombol perbesar/perkecil.
     - **Mobile (≤ 767px)**: Menggunakan **hamburger bar** di atas layar yang membuka drawer geser.
   - **Isi menu**: `Beranda`, `Materi`, `Tugas`, `Kritik & Saran`, `Akun`, dan `Logout` (plus tautan `Panel Admin` khusus akun admin).
4. **Panel Admin CMS (`admin.php`)** yang memisahkan tegas:
   - **Pengaturan Web**: Hero Section, Profil & Gambar Lab, Roadmap Developer, Dokumentasi Kegiatan, FAQ.
   - **Pengaturan Lainnya**: Slot terpisah siap untuk pengembangan fitur lanjutan (Materi, Tugas, Perizinan, Konsultasi, Akun).

## Cara Menjalankan di Lokal (XAMPP / Laragon)

1. Salin folder `ict-manza` ke:
   - XAMPP: `C:\xampp\htdocs\ict-manza`
   - Laragon: `C:\laragon\www\ict-manza`
2. Buka **phpMyAdmin**, lalu impor file `database/database.sql`.
3. Jika kredensial MySQL berbeda dari default (`root` tanpa password), ubah di `config/database.php` atau set environment variable `ICT_DB_HOST`, `ICT_DB_NAME`, `ICT_DB_USER`, `ICT_DB_PASS`.
4. Akses di browser: `http://localhost/ict-manza/`

> Catatan: Apabila MySQL belum dihubungkan, aplikasi tetap menampilkan data awal (`config/seed_fallback.php`) agar antarmuka bisa langsung dipratinjau.

## Akun Default

Akun default dibuat otomatis menggunakan `password_hash()` asli PHP ketika tabel `users` masih kosong:
- **Admin**: `admin@ictmanza.sch.id` / `AdminManza2026!`
- **Siswa**: `siswa@ictmanza.sch.id` / `SiswaManza2026!`

Segera ganti kata sandi setelah dipakai di lingkungan produksi.

## Cara Menambahkan Fitur Baru ke Aplikasi

1. Buat halaman baru di folder `app/`, misalnya `app/absensi.php`, diawali dengan:
   ```php
   require_once __DIR__ . '/includes/auth_guard.php';
   $pageTitle = 'Absensi';
   $activeMenu = 'absensi';
   require __DIR__ . '/includes/header.php';
   // Konten halaman...
   require __DIR__ . '/includes/footer.php';
   ```
2. Daftarkan menu baru di fungsi `ict_app_menu()` pada `config/config.php`.
3. Tambahkan pemroses form (jika ada) di `app/actions/submit_action.php` dan tabel terkait di `database/database.sql`.
