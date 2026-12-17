-- Perbaikan 22 Nov 2026 (jalankan di database projekpln lewat phpMyAdmin / mysql).
-- Setara dengan migrasi 2026_11_22_000001_perbaiki_laporan_akhirs.

-- 1. Upload laporan akhir gagal (error 1364): kolom id harus AUTO_INCREMENT
ALTER TABLE `laporan_akhirs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;

-- 2. Foreign key user_id -> users (lewati baris ini bila sudah ada: error "Duplicate key/constraint name")
DELETE FROM `laporan_akhirs` WHERE `user_id` NOT IN (SELECT `id` FROM `users`);
ALTER TABLE `laporan_akhirs`
  ADD CONSTRAINT `laporan_akhirs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- 3. Periode #1: tanggal tutup 2027-11-19 hampir pasti salah ketik tahun (jendela > 1 tahun)
UPDATE `periodes` SET `tanggal_tutup` = '2026-11-19' WHERE `id` = 1 AND `tanggal_tutup` = '2027-11-19';
