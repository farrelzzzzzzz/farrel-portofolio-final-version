# AI_HANDOFF

## 1. Project
Portfolio "Farrel Balapradhana": Laravel (PHP 8.3 dipakai saat uji), Blade, Tailwind 4 + Vite 7; UMKM pakai Bootstrap 5 CDN.
- Publik: `portfolio.blade.php`, `certificates`, `project-detail`, `umkm/front`, `showcase`
- Admin: `admin/*` (/admin/dashboard), `umkm/admin` (/admin-umkm), `showcase/admin`
- Route: `routes/{web,umkm,showcase,media,locale}.php`; login admin via Supabase Auth; media bisa ke Google Drive.

## 2. Tahap
Tahap 1 (optimasi tampilan & performa): perubahan selesai, verifikasi belum penuh (lihat 6). Tahap 2: belum dimulai.

## 3-4. Perubahan
| File | Perubahan / alasan |
|---|---|
| views/portfolio.blade.php | Mode `.lite` (≤768px, CPU/RAM ≤4, save-data, reduced motion); video dimuat saat terlihat + poster; 3D tidak render di luar layar; preloader tanpa jeda buatan; scroll di-throttle, listener ganda & kode mati dibuang; img/iframe lazy; GSAP defer; SRI Font Awesome; gambar WebP |
| views/certificates, admin/dashboard | Thumbnail PDF dirender saat terlihat; img lazy |
| views/admin/layouts/app | Animasi/blur dimatikan di mobile; input 16px |
| views/umkm/admin/layout | Navigasi mobile (sebelumnya sidebar hilang) |
| views/umkm/* | Pagination, img lazy, placeholder inline (ganti via.placeholder.com) |
| UmkmFrontController / UmkmAdminController | Pagination 12 / 20; `with('category')` (N+1) |
| AssetController | 5 query COUNT statistik menjadi 1 GROUP BY |
| resources/css/app.css | Warna darkBg/cardBg/cardBorder/accentRed(+Hover) dipindah ke @theme |
| 10 view auth/detail/magazine/certificates | Hapus `tailwind.config` mati (error "tailwind is not defined") |
| resources/js/app.js | axios tidak terpakai dikeluarkan (JS build ~0 kB) |
| public/images/*.webp, posters/ | profile 2,2 MB→7 KB; fl-studio 589→115 KB; gitar lebih kecil. Asli tetap ada |
| public/build | Build ulang. Di-gitignore: jalankan `npm run build` di server |

## 5. Pengujian
- `php artisan test`: 60 lulus, 7 gagal; daftar tes gagal sama persis dengan sebelum perubahan.
- Chromium 1366px & 390px (SQLite salinan, Supabase tiruan lokal): tidak ada error JS / overflow horizontal di /, /certificates, /umkm, login, dashboard, settings, admin-umkm; menu mobile, filter dashboard, lazy video, thumbnail PDF, upload+hapus produk UMKM lolos.
- 0 request MP4 saat halaman utama dibuka (±12 MB ditunda).
- CDN dilayani dari paket npm saat uji; font bunny.net, Figma, dan CDN lain diblokir.

## 6. Belum selesai
- Belum diuji: Supabase/Google Drive asli, upload project/sertifikat/magazine di browser, project-detail, magazine show, showcase admin, perangkat fisik, skor Lighthouse.
- 7 tes gagal (sudah ada sebelumnya): 5 terkait login/password (login kini wajib Supabase), 1 SRI (GSAP 2 tag belum ber-integrity; hitung hash dari file cdnjs asli), 1 ganti gambar produk (StageCTest:164).
- Belum dioptimasi: model naga GLB 3,5 MB, Font Awesome penuh, thumbnail upload besar (±2 MB, data tidak diubah), CSS inline portfolio belum dipisah, daftar portfolio/dashboard belum dipaginasi (filter berjalan di client), cache query tidak ditambah (butuh invalidasi).
- Fungsi init car/drone/torus 3D tidak punya container di HTML (kode mati, dibiarkan).
- Link "https://www.com" di bagian Figma tampak placeholder (dibiarkan).
- `.env` ikut dalam zip yang dibagikan: jangan bagikan; ganti kredensial bila zip tersebar.

## 7. Jangan diubah
Migrasi/skema DB, konfigurasi Supabase & Google Drive, data produksi, route streaming PDF magazine, fitur yang ada, identitas desain. Jangan deploy tanpa diminta.

## 8. Langkah berikutnya
1. Salin file patch, `npm run build`, `php artisan view:clear`.
2. Uji manual poin 6 (belum diuji) di lokal dengan kredensial sendiri.
3. Perbaiki 7 tes gagal.
4. Setelah itu Tahap 1 ditutup; baru Tahap 2.

## 9. Status
Siap diuji pemilik. Belum di-commit, belum di-deploy. Repo sudah punya banyak perubahan belum di-commit sebelum Tahap 1.

---

# TAHAP 2: Supabase + Google Drive (30 Des 2026)

Status: **BELUM SELESAI**. Kode & tes lokal beres; Supabase dan Google Drive ASLI belum pernah diverifikasi (tidak ada kredensial).

## Status database aktual (dari salinan project)
- `.env`: `DB_CONNECTION=sqlite`, `database/database.sqlite`. Semua tabel data 0 baris (hanya sessions 3, migrations 14).
- Supabase hanya dipakai untuk **Auth login** (`LoginController`), bukan database. `.env` tidak berisi `SUPABASE_*` maupun `GOOGLE_DRIVE_*` -> login admin & upload tidak bisa jalan dengan `.env` ini.
- Database produksi (env di server) TIDAK DIKETAHUI. `.env.infinityfree.example` = MySQL; Dockerfile memasang pdo_pgsql.
- Belum ada di SQLite lokal: `drive_files`, `web_showcases` (2 migration pending). `UPLOAD_DRIVER` tidak diisi = `drive` -> error "no such table: drive_files".
- Riwayat perubahan data: tidak ada tabel audit; hanya created_at/updated_at.

## Bukti verifikasi (bukan Supabase asli)
- PostgreSQL 16 lokal: 16 migration sukses; suite tes hasilnya sama dengan SQLite (71 lulus, 7 gagal lama).
- `supabase/enable_rls.sql` diuji di PG lokal: RLS 20/20 tabel; pemilik tetap bisa baca, peran lain 0 baris.

## Arsitektur penyimpanan
- DB: metadata. Drive: file fisik (satu folder `GOOGLE_DRIVE_FOLDER_ID`). Tanpa BLOB.
- `drive_files`: id, drive_id, disk (public/local=privat Draft/null=showcase), path, md5, name, mime_type, size, url, created_at, updated_at.
- Relasi: projects (thumbnail, gallery, model_file, video_file, pdf_file), certificates (image, pdf_file), magazines (pdf_path, cover_image_path), umkm_products (image) merujuk path/URL; web_showcases.thumbnail_id -> drive_files.id.
- Ekstensi & kategori diturunkan dari path. Belum ada: original_name (hilang untuk upload selain showcase), folder_id -> `supabase/proposed_file_metadata.sql` (usulan, perlu persetujuan).
- Format: jpg/png/webp (+gif UMKM), glb/gltf/obj/stl/blend, mp4/webm, pdf. Dokumen lain (docx/zip) tidak punya fitur upload.

## File diubah
- `GoogleDrive.php`: retry 401/429/5xx/koneksi (bukan unggah isi); `record()` menghapus file Drive bila simpan metadata gagal.
- `DriveAdapter.php`, `MediaFiles.php`: memakai `record()`.
- `CleanupDrive.php` (baru): `php artisan drive:cleanup` (daftar) / `--apply`. Untuk retry delete yang gagal. Manual, tidak dijadwalkan.
- `SetLocale.php`: BUG, `/magazine/{id}/pdf` error 500 karena route tanpa session.
- `UmkmFrontController.php`: `whereLike` (di PostgreSQL `like` peka huruf besar/kecil).
- `Dockerfile`: upload_max_filesize 100M, post_max_size 200M (belum dibuild).
- `.env.example`: contoh koneksi pgsql. `tests/Feature/DriveIntegrationTest.php` (baru). `supabase/*.sql` (baru).

## CRUD teruji (Drive TIRUAN, 11 tes lulus)
Create/read/replace/delete: project (gambar, OBJ, MP4, PDF), sertifikat, majalah, produk UMKM, web showcase. Juga: Draft privat lalu publish, tamu ditolak, upload gagal (file lama aman), metadata gagal (file dibuang), retry, cleanup.

## Belum teruji / belum berhasil
- Semua operasi ke Google Drive & Supabase asli, termasuk login Supabase, file besar, timeout nyata.
- Tidak ada resume/retry otomatis untuk unggah isi file; admin mengulang upload.

## Masalah sinkronisasi / risiko integritas
- `docker-entrypoint.sh` menjalankan `migrate --force` otomatis saat start: deploy ke DB produksi = migrasi tanpa konfirmasi.
- Tanpa RLS, tabel public di Supabase dapat terbaca via Data API (users, settings, data pesanan).
- URL file disimpan absolut: ganti domain/APP_URL membuat file lama tidak dikenali `MediaFiles::key` (orphan, Draft salah penanganan).
- Upload sukses tapi proses mati sebelum record tersimpan = bisa tersisa file di Drive tanpa metadata (tidak terdeteksi cleanup).
- Pindah database: data lama termasuk `drive_files` harus ikut dipindahkan.
- `drive:cleanup --apply` hanya untuk database yang benar (cek daftar dulu).

## Konfigurasi diperlukan (tanpa nilai)
DB_CONNECTION=pgsql, DB_HOST, DB_PORT=5432 (Session pooler bila jaringan IPv4), DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_SSLMODE=require, SUPABASE_URL, SUPABASE_ANON_KEY, SUPABASE_ADMIN_EMAILS, UPLOAD_DRIVER=drive, GOOGLE_DRIVE_CLIENT_ID/SECRET/REFRESH_TOKEN/FOLDER_ID. PHP lokal: ekstensi pdo_pgsql + batas upload.

## Menutup Tahap 2 (sebelum Tahap 3)
1. Pemilik membuat/menunjuk project Supabase UJI dan folder Drive UJI; isi `.env` lokal.
2. `php artisan migrate:status`, lalu (setelah setuju) `php artisan migrate`; jalankan `enable_rls.sql`.
3. Uji CRUD dari dashboard untuk tiap jenis file; cocokkan `drive_files` dengan isi folder.
4. Pastikan database produksi saat ini apa, rencanakan pemindahan data.
5. Sisa Tahap 1 (uji perangkat, 7 tes lama) masih terbuka.
Tahap 3: Website Showcase (lihat bagian TAHAP 3 di bawah).

---

# TAHAP 3: Website Showcase (30 Des 2026)

Status: **kode selesai dan lulus tes tiruan**. Belum diuji dengan Drive/Supabase/layanan screenshot ASLI. Tidak ada deploy, data produksi tidak disentuh. Tahap 2 tetap BELUM ditutup.

## Fitur
- Publik `/web-showcase`: grid kartu (thumbnail, nama, deskripsi, kategori, host, ikon ↗), filter kategori, skeleton loading, placeholder bila gambar gagal. Klik kartu = website asli di tab baru.
- Admin `/admin/web-showcase`: tambah (cukup URL; nama/deskripsi diisi dari metadata), edit, hapus (konfirmasi), Refresh Thumbnail, Lihat Website, status thumbnail, unggah thumbnail manual.
- Fitur lama dipertahankan: teknologi, publish/draft, unduh screenshot, preview iframe.
- Perubahan perilaku: iframe live tidak lagi otomatis di kartu (kini tombol "Preview", hanya bila situs mengizinkan); dialog detail dilebur ke kartu; warna halaman disamakan dengan portfolio (merah #ff1736, sebelumnya oranye).

## Arsitektur thumbnail
`SafeHttp` (GET anti-SSRF) -> `WebsitePreview` (metadata; screenshot -> og:image -> favicon) -> `GoogleDrive::put/record` -> `web_showcases.thumbnail_id` -> `drive_files.drive_id`. Tampil lewat `/drive/{id}` (draft hanya admin).
- Status: `ready` (screenshot/manual), `fallback` (og/favicon), `failed` (placeholder). Sumber di `thumbnail_source`.
- URL berubah = thumbnail lama diganti/dibuang. URL sama = edit tidak mengambil ulang. Refresh tidak menimpa hasil bagus dengan yang lebih rendah.
- Sinkron (tanpa queue). Waktu terburuk: halaman 8 dtk + screenshot 30 + og 8 + favicon maks 3x5 + upload Drive.
- Tidak ada kolom URL thumbnail: diturunkan dari route (URL absolut tersimpan pernah jadi risiko di Tahap 2). Drive file ID ada di `drive_files`.

## Keamanan URL
Hanya http/https port 80/443; tanpa kredensial; semua A/AAAA harus publik; IP dikunci (CURLOPT_RESOLVE); redirect maks 3 dan diperiksa ulang; HTML maks 1 MB, gambar 5 MB; tipe gambar dari isi file (SVG ditolak); proxy env diabaikan.
- Perbaikan: `FrameCheck` lama memakai `stream => true` sehingga penguncian IP diabaikan. Jangan pakai `stream` di SafeHttp.
- Layanan screenshot mengakses URL dari jaringannya sendiri dan menerima URL tersebut (pihak ketiga).

## File
Baru: `app/Services/{SafeHttp,WebsitePreview}.php`, migration `2026_12_30_000000_add_preview_fields_to_web_showcases_table.php`, `tests/Feature/WebShowcasePreviewTest.php`.
Diubah: `WebShowcaseController.php`, `FrameCheck.php`, `Models/WebShowcase.php`, `routes/showcase.php` (+refresh), `config/integrations.php`, `.env.example`, `views/showcase/{index,admin}.blade.php`, `lang/{id,en}/portfolio.php`, `tests/Feature/DriveIntegrationTest.php` (DNS tiruan).

## Database
Kolom baru: `category`, `meta_title`, `thumbnail_status`, `thumbnail_source`. Perlu `php artisan migrate` (termasuk 2 migration Tahap 2 bila belum). Perhatian: `docker-entrypoint.sh` menjalankan `migrate --force` otomatis saat start. Tanpa migration, simpan website akan gagal.

## Pengujian
- `php artisan test` (PHP 8.3, SQLite): 78 lulus, 7 gagal lama (daftarnya sama dengan sebelum Tahap 3).
- 7 tes baru + tes showcase lama: tambah, metadata, screenshot, Drive, DB, kartu, edit, refresh, delete, fallback, situs mati, Drive mati, URL invalid/internal, redirect ke metadata cloud, tamu ditolak. Website, DNS, screenshot, Drive = TIRUAN.
- SafeHttp dengan cURL asli ke server lokal: penguncian IP, potong ukuran, redirect internal ditolak, timeout: lolos.
- Migration naik/turun/naik di SQLite. PostgreSQL belum diuji untuk migration ini.
- Chromium 1280px & 390px (gambar thumbnail tiruan): klik kartu, filter, tanpa error JS/overflow. Halaman admin belum dicek visual.

## Layanan screenshot (belum diaktifkan, keputusan pemilik)
Kosong secara default. Aktifkan dengan env `SCREENSHOT_URL` (berisi `{url}`), opsional `SCREENSHOT_API_KEY`, `SCREENSHOT_API_KEY_HEADER`, `SCREENSHOT_TIMEOUT`.
Contoh Microlink (dicek 30 Des 2026 di microlink.io/screenshot): gratis $0, 5 request/hari dengan API key; Hobby $19/bulan, 2.000 request. Sumber pihak ketiga menyebut 25/hari: cek ulang. Endpoint/header untuk pemakaian ber-key belum diverifikasi: baca dokumentasinya. 1 tambah/refresh = 1 request.

## Deployment
- Butuh ekstensi PHP curl, dom, mbstring; akses keluar (DNS + 80/443); env Drive. Tidak butuh Chrome.
- Vercel: belum diverifikasi sama sekali. Periksa batas durasi function (perlu cukup untuk waktu di atas), batas body 4,5 MB (unggah manual), filesystem read-only, dan apakah builder `@vercel/php` di `vercel.json` masih berfungsi.
- Env: lihat Tahap 2 + SCREENSHOT_* (opsional). Jalankan `php artisan config:clear` dan `view:clear`.

## Sisa pekerjaan
1. Uji dengan Supabase/Drive uji asli + website publik asli (metadata belum pernah diambil dari internet sungguhan).
2. Pemilik memilih layanan screenshot, lalu uji (termasuk situs yang memblokir bot; layanan bisa mengembalikan gambar halaman blokir yang tidak terdeteksi).
3. Belum ada tautan ke `/web-showcase` dari halaman utama (menunggu persetujuan).
4. Belum ada pagination; baris lama belum punya status sampai di-refresh.

---

# PERBAIKAN VISUAL: halaman redup/tertutup overlay (30 Des 2026)

Penyebab: (1) overlay gelap dasar di `portfolio.blade.php` memakai sintaks gradien Tailwind 3 (`var(--tw-gradient-stops)`) yang di Tailwind 4 menghasilkan `background-image: none`, sehingga gumpalan ungu/biru tampil penuh; (2) section tanpa `position` (music, 3D, figma, editorial, portfolio) tergambar DI BAWAH lapisan latar `fixed z-0`; (3) elemen `#custom-cursor` ganda, salinan kedua tidak pernah digerakkan dan menempel di pojok kiri atas.
File: `resources/views/portfolio.blade.php` saja (gradien ditulis inline; `section, footer { position: relative }`; salinan kursor dihapus). Tidak perlu `npm run build`; jalankan `php artisan view:clear`.
Pengujian (Chromium, 1366px & 390px, data tiruan, CDN diblokir sehingga THREE/GSAP tidak dimuat): section tertutup 5 -> 0; overlay gradien aktif; screenshot sebelum/sesudah dibandingkan; tinggi & lebar halaman sama; preloader tersembunyi; `php artisan test` 78 lulus, 7 gagal lama.
Belum dicek: screenshot pemilik (tidak terlampir), efek GSAP/3D, ikon di tengah layar (kemungkinan kursor bintang merah milik aplikasi yang diam di posisi mouse terakhir; bila bentuknya lain, kemungkinan ekstensi/alat eksternal). Tidak di-deploy.

---

# TAHAP 2 LANJUTAN: verifikasi integrasi ASLI (30 Des 2026)

Status: **MASIH BELUM TERVERIFIKASI**. Menunggu pemilik menjalankan verifikasi di komputernya. Lingkungan AI tidak bisa menjangkau supabase.co / googleapis.com. Jangan kirim secret ke chat.

## Kondisi
- `.env` pemilik: hanya APP_* dan DB_CONNECTION (sqlite). DB_HOST/USERNAME/PASSWORD, SUPABASE_*, GOOGLE_DRIVE_*, UPLOAD_DRIVER tidak ada.
- SQLite lokal: 3 migration pending (web_showcases, paths drive_files, preview fields). Database Supabase baru: semua 17 pending.

## Alat baru
- `app/Console/Commands/VerifyStage2.php`: `php artisan stage2:verify [--crud] [--with-delete]`. Tidak menjalankan migration. Tanpa opsi hanya membaca. CRUD ditolak bila APP_ENV=production, nama folder tidak memuat uji/test, atau tabel konten berisi data non-`stage2-`.
- Memeriksa: konfigurasi, koneksi, migration pending, RLS, policy, FK, anon key tidak bisa membaca, izin folder, konsistensi drive_files vs Drive (ID, ukuran, md5, folder), orphan (hanya hitung), CRUD, hapus rujukan bersama, Draft/publish.
- `.env.uji.example` baru; `.env.uji` ditambahkan ke `.gitignore` dan `.dockerignore`. `GoogleDrive::client()` menjadi public.

## Langkah pemilik (PowerShell, di folder project)
1. Buat project Supabase UJI (kosong) dan folder Drive baru bernama memuat "UJI". Jangan menyalin data produksi ke database uji: drive_files hasil salinan menunjuk file produksi.
2. `copy .env.uji.example .env.uji`, isi. DB dari Connect > Session pooler. Refresh token perlu scope `.../auth/drive`; consent screen berstatus "Testing" membuat token kedaluwarsa dalam 7 hari. PHP perlu `pdo_pgsql`, `curl`.
3. `$env:APP_ENV="uji"; php artisan config:clear`
4. `php artisan stage2:verify` (migration akan tampil PENDING).
5. `php artisan migrate --pretend`, tinjau, lalu (keputusan pemilik) `php artisan migrate`. Jalankan `supabase/enable_rls.sql` di SQL Editor project UJI.
6. `php artisan stage2:verify --crud`, lalu bila setuju `php artisan stage2:verify --crud --with-delete` (menghapus permanen hanya file buatan run itu).
7. Manual: buat user admin di Supabase Auth (email masuk SUPABASE_ADMIN_EMAILS); `php artisan serve`; login; tambah, ganti, hapus satu file tiap jenis (project: gambar/model/video/PDF, sertifikat, majalah, produk UMKM, showcase); lalu `php artisan stage2:verify`.
8. Selesai: `Remove-Item Env:APP_ENV`. Kirim hanya keluaran perintah (tanpa secret).

Tahap 2 ditutup bila: langkah 4-7 PASS dengan 0 baris bermasalah.

## Risiko terbuka
- `GoogleDrive::delete` menghapus PERMANEN (tidak ke Sampah). Usulan: ubah menjadi trashed=true agar bisa dipulihkan 30 hari. Menunggu persetujuan.
- Produksi: database saat ini belum diketahui; Docker menjalankan migrate otomatis.

## Yang sudah dijalankan AI (BUKAN bukti integrasi asli)
Perintah dijalankan pada PostgreSQL 16 lokal dengan Drive/Supabase tiruan, hanya untuk memastikan alatnya jalan. `php artisan test`: 78 lulus, 7 gagal lama.

---

# PENERAPAN PATCH VERIFIKASI TAHAP 2 (30 Des 2026)

Diterapkan: `VerifyStage2.php`, `.env.uji.example`, `GoogleDrive::client()` public, `.env.uji` di `.gitignore`/`.dockerignore`, dokumentasi. Tidak ada konflik.

Diperiksa (PHP 8.3, salinan sementara, nilai palsu): `php -l` lolos; `stage2:verify` terdaftar otomatis; `.env.uji` terbaca lewat `APP_ENV=uji` maupun `--env=uji`; `key:generate --env=uji` mengisi `.env.uji`. `database.sqlite` tidak berubah. Tidak ada migration, CRUD, penghapusan, deploy, atau `php artisan test`. Supabase/Drive asli **tetap belum diverifikasi**.

Koreksi langkah pemilik (sisipkan setelah langkah 2):
- Jalankan `php artisan key:generate --env=uji` (APP_KEY di contoh kosong).
- Pastikan file bernama persis `.env.uji`. Bila tidak ada, Laravel diam-diam memakai `.env`, sehingga `migrate` mengenai SQLite lokal. Sebelum `migrate`, `DB_CONNECTION=pgsql` harus PASS; pakai `php artisan migrate --env=uji` (juga `--pretend`).
- Password yang memuat `#` atau spasi: apit dengan tanda kutip.
- Untuk `php artisan serve` pakai `$env:APP_ENV="uji"`, bukan `--env=uji`.

## Tahap 1 lanjutan: card & upload (2027-01-01)
- Card publik tanpa iframe; semua card ke detail internal (rute baru showcase.show). Embed Figma/Canva/website/3D dimuat setelah klik (components/lazy-embed).
- Card upload seragam lewat components/admin/file + admin/partials/forms-assets.
- Test: 84 lulus, 7 gagal (gagal yang sama sebelum perubahan). Belum diuji di browser nyata.
