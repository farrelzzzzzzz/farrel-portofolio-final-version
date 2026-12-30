> **PENTING:** InfinityFree gratis memblokir banyak port keluar, termasuk koneksi ke database eksternal.
> Supabase PostgreSQL (5432/6543) tidak bisa dipakai di sana. Project ini tidak bisa berjalan apa adanya
> dengan database Supabase; gunakan Vercel atau hosting berbayar. Langkah di bawah hanya berlaku jika
> Anda memutuskan memakai MySQL lokal (perlu migrasi data tersendiri). Sistem anti-bot hosting gratis
> juga dapat menghalangi crawler pratinjau tautan.

Tambahan: set `APP_URL` ke domain final, hapus `public/robots.txt` lama di server (sekarang dibuat otomatis),
dan jalankan `npm run build` sebelum mengunggah.

# Checklist deployment InfinityFree

Panduan ini menggantikan INFINITYFREE_GUIDE.md (panduan lama menyuruh mengunggah seluruh folder dan menjalankan seeder).

## Sebelum mengunggah
- [ ] Backup file di server, database (export phpMyAdmin), `.env`, `storage/app`, `public/uploads`.
- [ ] Catat versi PHP di panel: 8.2 atau lebih baru.
- [ ] Ganti/kompres file di atas 10 MB (server menghapusnya):
      - `storage/app/public/videos/fPgX4reZplPWtMJYKHFruROVQRexPcafc2ESHHW7.mp4` (23,7 MB, dipakai project "test video")
      - `storage/app/public/models3d/1788287084_gibson bochi.blend` (15,3 MB)
- [ ] Periksa inode di panel (folder ini sekitar 7.700).

## Amankan dulu
- [ ] Tambahkan setelah `RewriteEngine On` di `.htaccess` server: `RewriteRule (^|/)admin - [F,NC,L]`
- [ ] Ganti password admin lewat phpMyAdmin (hash bcrypt, minimal 16 karakter):
      `php -r '$p = trim(fgets(STDIN)); echo password_hash($p, PASSWORD_BCRYPT), PHP_EOL;'`
- [ ] Periksa tabel `users` dan `settings` dari nilai asing.

## Unggah
- [ ] Jangan unggah: `tests/`, `phpunit.xml`, `*.md`, `Dockerfile`, `docker-entrypoint.sh`, `render.yaml`, `vercel.json`,
      `package*.json`, `vite.config.js`, `database/database.sqlite`, `.env` lokal, `public/hot`, `vendor/htdocs`.
- [ ] Jika server sudah punya isi di `storage/app` dan `public/uploads`, JANGAN ditimpa dengan isi paket ini.
- [ ] Ganti folder `vendor/` seluruhnya. Hapus `bootstrap/cache/*.php` lama di server, lalu unggah yang dari paket.
- [ ] Hapus `storage/framework/views/*.php` lama di server.
- [ ] Pastikan `.htaccess`, `public/.htaccess`, dan `storage/app/private/.htaccess` ikut terunggah (file tersembunyi).
- [ ] Buat `.env` dari `.env.infinityfree.example`.
- [ ] Tidak ada migration baru dari Tahap A-C. Jangan jalankan seeder.
- [ ] Di phpMyAdmin cek engine tabel. MyISAM tidak mendukung transaction: konversi ke InnoDB setelah backup.

## Sesudah mengunggah
- [ ] `/.env`, `/database/database.sqlite`, `/storage/app/private/.htaccess` harus ditolak.
- [ ] Kosongkan isi `storage/framework/sessions` (kecuali `.gitignore`).
- [ ] Aktifkan HTTPS, lalu buka akses admin (hapus baris RewriteRule sementara).
- [ ] Simpan ulang setiap project Draft agar filenya pindah ke folder privat.
- [ ] Uji: beranda, project, sertifikat, majalah + PDF, login, upload kecil, ganti password, email OTP.
- [ ] Jika gagal: kembalikan file dan database dari backup.
