-- Perbaikan 25 Nov 2026 (jalankan di database projekpln lewat phpMyAdmin / mysql).
-- Setara dengan migrasi 2026_11_25_000004_perbaiki_periode_dan_isi_jenjang.
-- Aman dijalankan berulang: hanya mengubah yang masih salah / kosong.

-- 1. Periode #1: tanggal tutup 2027-11-19 salah ketik tahun -> 2026-11-19
UPDATE `periodes` SET `tanggal_tutup` = '2026-11-19'
WHERE `id` = 1 AND `tanggal_tutup` = '2027-11-19';

-- 2. Kolom jenjang kosong pada pendaftaran lama:
--    institusi diawali SMK/SMA/MA/STM -> 'smk', selain itu -> 'kuliah'
UPDATE `pendaftarans`
SET `jenjang` = IF(`institusi` REGEXP '^[[:space:]]*(SMK|SMA|MA|STM)([^[:alpha:]]|$)', 'smk', 'kuliah')
WHERE `jenjang` IS NULL;

-- Cek hasilnya (hanya SELECT)
SELECT `id`, `nama_lengkap`, `institusi`, `jenjang` FROM `pendaftarans` ORDER BY `id`;
SELECT `id`, `nama`, `tanggal_buka`, `tanggal_tutup`, `aktif` FROM `periodes`;
