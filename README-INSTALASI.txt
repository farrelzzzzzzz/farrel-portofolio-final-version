PATCH HOMEPAGE PORTFOLIO + LOCALE

Isi:
- resources/views/portfolio.blade.php
  Halaman utama dengan layout yang mengikuti HTML referensi (tetap memakai Blade,
  data proyek/majalah/sertifikat dari database, dan route Laravel).
- lang/id/portfolio.php dan lang/en/portfolio.php
  Kamus terjemahan yang saat ini dipakai oleh halaman.
- routes/locale.php
  Perbaikan route penggantian bahasa agar kembali ke halaman sebelumnya pada host
  yang sama dan tidak bergantung pada APP_URL yang mungkin berbeda dari 127.0.0.1.

Cara menerapkan:
1. Matikan php artisan serve dengan Ctrl+C.
2. Backup folder project terlebih dahulu.
3. Ekstrak isi ZIP ke root project Laravel (folder yang berisi artisan).
   Izinkan file diganti hanya untuk file yang disebutkan di atas.
4. Jalankan:
     php artisan optimize:clear
     php artisan serve
5. Buka http://127.0.0.1:8000 lalu uji tombol ID dan EN.

Catatan penting:
- ZIP ini tidak menyertakan .env, vendor, database, storage, atau data admin.
- Desain halaman utama pada file Blade mengikuti struktur HTML referensi.
- Kamus terjemahan di project sumber baru mencakup sebagian teks halaman.
  Teks yang belum menggunakan __() masih dapat tetap dalam bahasa aslinya.
  Karena itu, patch ini tidak mengklaim seluruh teks 100% sudah diterjemahkan.
- Tidak ada perubahan pada controller admin, autentikasi, database, atau CRUD.
