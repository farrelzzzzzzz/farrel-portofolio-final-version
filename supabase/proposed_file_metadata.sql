-- USULAN, BELUM DITERAPKAN. Butuh persetujuan + perubahan kode untuk mengisinya.
-- Sengaja tidak dibuat di database/migrations karena docker-entrypoint.sh menjalankan migrate otomatis.
ALTER TABLE drive_files ADD COLUMN original_name varchar(255);
ALTER TABLE drive_files ADD COLUMN folder_id varchar(255);
-- Ekstensi = dari path/name; kategori = segmen pertama path; relasi = projects/certificates/magazines/
-- umkm_products merujuk path, web_showcases.thumbnail_id merujuk id.
