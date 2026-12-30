# AI_CHANGELOG

## 30 Des 2026: perbaikan overlay ungu/biru

Penyebab: (1) overlay gelap dasar di `portfolio.blade.php` memakai sintaks gradien Tailwind 3 (`var(--tw-gradient-stops)`) yang di Tailwind 4 menghasilkan `background-image: none`, sehingga gumpalan ungu/biru tampil penuh; (2) section tanpa `position` (music, 3D, figma, editorial, portfolio) tergambar DI BAWAH lapisan latar `fixed z-0`; (3) elemen `#custom-cursor` ganda, salinan kedua tidak pernah digerakkan dan menempel di pojok kiri atas.
File: `resources/views/portfolio.blade.php` saja (gradien ditulis inline; `section, footer { position: relative }`; salinan kursor dihapus). Tidak perlu `npm run build`; jalankan `php artisan view:clear`.
Pengujian (Chromium, 1366px & 390px, data tiruan, CDN diblokir sehingga THREE/GSAP tidak dimuat): section tertutup 5 -> 0; overlay gradien aktif; screenshot sebelum/sesudah dibandingkan; tinggi & lebar halaman sama; preloader tersembunyi; `php artisan test` 78 lulus, 7 gagal lama.
Belum dicek: screenshot pemilik (tidak terlampir), efek GSAP/3D, ikon di tengah layar (kemungkinan kursor bintang merah milik aplikasi yang diam di posisi mouse terakhir; bila bentuknya lain, kemungkinan ekstensi/alat eksternal). Tidak di-deploy.

## 30 Des 2026: Tahap 2, alat verifikasi integrasi asli

- Baru: `stage2:verify` (`app/Console/Commands/VerifyStage2.php`), `.env.uji.example`.
- `.env.uji` diabaikan git dan docker; `GoogleDrive::client()` menjadi public.
- Belum ada verifikasi terhadap Supabase/Drive asli; menunggu dijalankan pemilik (lihat AI_HANDOFF.md). Tidak ada migration atau deploy.

## 30 Des 2026: patch verifikasi Tahap 2 diterapkan

- Patch diterapkan ke project tanpa konflik; lint dan pendaftaran `stage2:verify` diperiksa.
- Panduan dilengkapi: `key:generate --env=uji`, risiko fallback ke `.env`. Tidak ada migration, CRUD, atau deploy.

## 30 Des 2026: form & upload admin diseragamkan

- Baru: `App\Support\Uploads` (aturan file), middleware `AdminAsyncForm`, partial `admin/forms/*`, `admin/partials/forms-assets`, komponen `x-admin.file`, tes `AdminUploadFlowTest`.
- Satu jalur tambah aset (dashboard). `/admin/magazines/create` kini redirect ke sana.
- Statistik dan filter memakai pengelompokan yang sama. Input thumbnail website (tidak pernah disimpan) dibuang.
- Tanpa migration atau deploy. Uji: PHP 75 lulus, 6 gagal lama; browser 1366px & 390px masing-masing 109/109 (SQLite, storage lokal, Supabase tiruan). Drive/Supabase asli belum diuji.
