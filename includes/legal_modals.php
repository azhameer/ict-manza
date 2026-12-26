<?php
/**
 * Modal Syarat & Ketentuan serta Kebijakan Privasi — ICT MANZA
 */
?>
<div class="modal-backdrop" id="modalTerms" role="dialog" aria-modal="true" aria-labelledby="modalTermsTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="modalTermsTitle">Syarat &amp; Ketentuan</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
        <?= ict_icon('close', 18) ?>
      </button>
    </div>
    <div class="modal-body-text">
      <p>Selamat datang di platform resmi <strong>ICT MANZA</strong> (Ekstrakurikuler Teknologi Informasi dan Komunikasi MAN 1 Banyumas). Dengan menggunakan layanan ini, Anda menyetujui ketentuan berikut:</p>
      <ul>
        <li>Akun yang terdaftar wajib menggunakan identitas asli siswa atau pengurus MAN 1 Banyumas.</li>
        <li>Materi pembelajaran, dokumentasi kegiatan, dan tugas digunakan semata-mata untuk kepentingan edukasi internal ekstrakurikuler.</li>
        <li>Pengguna diharapkan menjaga etika berkomunikasi saat mengirim konsultasi, perizinan, serta kritik &amp; saran.</li>
        <li>Pengurus berhak meninjau dan memperbarui konten platform demi kelancaran kegiatan bersama.</li>
      </ul>
      <p>Jika ada pertanyaan lebih lanjut, silakan hubungi pembina atau pengurus ICT MANZA di Lab Komputer Lt. 2 MAN 1 Banyumas.</p>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="modalPrivacy" role="dialog" aria-modal="true" aria-labelledby="modalPrivacyTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="modalPrivacyTitle">Kebijakan Privasi</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">
        <?= ict_icon('close', 18) ?>
      </button>
    </div>
    <div class="modal-body-text">
      <p><strong>ICT MANZA</strong> menghargai privasi setiap anggota dan pengunjung platform:</p>
      <ul>
        <li>Data yang disimpan meliputi nama, kelas, email, username, perizinan kehadiran, konsultasi, dan pengumpulan tugas.</li>
        <li>Kata sandi anggota diamankan dengan enkripsi satu arah dan tidak pernah ditampilkan kembali.</li>
        <li>Platform menggunakan cookie masuk (<code>ict_user_token</code>) agar Anda tetap dikenali secara otomatis saat mengakses beranda maupun aplikasi internal.</li>
        <li>Data anggota tidak dibagikan kepada pihak luar tanpa izin resmi madrasah.</li>
      </ul>
    </div>
  </div>
</div>
