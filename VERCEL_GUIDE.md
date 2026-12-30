# Deploy ke Vercel (belum diuji; coba di Preview dulu)

1. Di komputer: `npm run build`, lalu commit (termasuk `public/build`).
2. Pastikan `.env*` rahasia dan file backup tidak ter-track: `git ls-files | grep -Ei "env|backup|sqlite"`.
3. Import repo di Vercel (Framework: Other).
4. Environment Variables: salin nilai produksi (APP_KEY yang SAMA, SUPABASE_*, GOOGLE_DRIVE_*, MAIL_*), lalu set:
   - APP_ENV=production, APP_DEBUG=false, APP_URL=https://domain-final-anda
   - DB_CONNECTION=pgsql, DB_URL=<Supabase session pooler>, DB_SSLMODE=require
   - SESSION_DRIVER=database, CACHE_STORE=database, SESSION_SECURE_COOKIE=true
   - LOG_CHANNEL=stderr, QUEUE_CONNECTION=sync
5. Deploy Preview, uji, baru Production.

Batasan: body request maks. sekitar 4,5 MB (upload lebih besar gagal), fungsi maks. 60 detik di konfigurasi ini,
file di /tmp hilang kapan saja (media harus ke Google Drive), Blender dan perintah CLI tidak tersedia,
file di `storage/app` lokal tidak ikut terunggah.

Uji: `/`, `/sitemap.xml`, `/robots.txt`, `/favicon.ico`, login admin, upload kecil, PDF majalah.
`/index.php` harus menampilkan website, bukan kode PHP.
