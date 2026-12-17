-- =====================================================================
--  UPGRADE database projekpln YANG SUDAH BERISI DATA (MySQL 8 / MariaDB 10.4+)
--
--  Isinya sama dengan dua migration baru:
--     2026_11_04_000001_add_mentor_to_users_role_enum
--     2026_11_19_000002_perkuat_integritas_data
--  Pilih SALAH SATU: jalankan `php artisan migrate`, ATAU impor file ini.
--  (File ini juga mencatat kedua migration di tabel `migrations`, jadi `migrate` tidak mengulanginya.)
--
--  Aman dijalankan berulang. BACKUP database dulu:  mysqldump -u root -P 3307 projekpln > backup.sql
-- =====================================================================

USE `projekpln`;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Role 'mentor' ditambahkan ke enum users.role (dilewati bila sudah ada)
-- ---------------------------------------------------------------------
SET @tipe := (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role');
SET @sql := IF(@tipe LIKE '%''mentor''%', 'SELECT ''role mentor sudah ada'' AS info',
  'ALTER TABLE users MODIFY role ENUM(''superadmin'',''admin'',''k3'',''mentor'',''magang'') NOT NULL DEFAULT ''magang''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ---------------------------------------------------------------------
-- 2. NIM: indeks unik -> indeks biasa (aturannya dipindah ke aplikasi)
-- ---------------------------------------------------------------------
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'pendaftarans' AND INDEX_NAME = 'pendaftarans_nim_unique') > 0,
  'ALTER TABLE pendaftarans DROP INDEX pendaftarans_nim_unique', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'pendaftarans' AND INDEX_NAME = 'pendaftarans_nim_index') = 0,
  'ALTER TABLE pendaftarans ADD INDEX pendaftarans_nim_index (nim)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'profil_magang' AND INDEX_NAME = 'profil_magang_nim_unique') > 0,
  'ALTER TABLE profil_magang DROP INDEX profil_magang_nim_unique', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'profil_magang' AND INDEX_NAME = 'profil_magang_nim_index') = 0,
  'ALTER TABLE profil_magang ADD INDEX profil_magang_nim_index (nim)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ---------------------------------------------------------------------
-- 3. Mentor: tautkan baris lama ke akun, samakan nama/email, buang baris yatim
-- ---------------------------------------------------------------------
-- (tabel turunan memakai GROUP BY/DISTINCT supaya dimaterialisasi dan tidak memicu error 1093)
UPDATE pembimbing_magangs pm
JOIN (SELECT MIN(p2.id) AS id FROM pembimbing_magangs p2 WHERE p2.user_id IS NULL GROUP BY p2.email) pilih ON pilih.id = pm.id
JOIN users u ON u.email = pm.email AND u.role = 'mentor'
LEFT JOIN (SELECT DISTINCT user_id FROM pembimbing_magangs WHERE user_id IS NOT NULL) terpakai ON terpakai.user_id = u.id
SET pm.user_id = u.id
WHERE pm.user_id IS NULL AND terpakai.user_id IS NULL;

UPDATE pembimbing_magangs pm
JOIN users u ON u.id = pm.user_id
SET pm.name = u.name, pm.email = u.email;

DELETE FROM pembimbing_magangs
WHERE user_id IS NULL
  AND NOT EXISTS (SELECT 1 FROM profil_magang p WHERE p.mentor_pembimbing_id = pembimbing_magangs.id);

-- ---------------------------------------------------------------------
-- 4. Pendaftaran 'diterima' yang belum punya profil_magang -> dibuatkan
-- ---------------------------------------------------------------------
INSERT INTO profil_magang (user_id, nim, kampus, jurusan, tgl_mulai, tgl_selesai, created_at, updated_at)
SELECT d.user_id, d.nim, d.institusi, d.jurusan, d.tanggal_mulai, d.tanggal_selesai, NOW(), NOW()
FROM pendaftarans d
LEFT JOIN profil_magang p ON p.user_id = d.user_id
WHERE d.status = 'diterima' AND p.id IS NULL;

-- ---------------------------------------------------------------------
-- 5. Catat migration agar `php artisan migrate` tidak mengulanginya
-- ---------------------------------------------------------------------
SET @batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);

INSERT INTO migrations (migration, batch)
SELECT '2026_11_04_000001_add_mentor_to_users_role_enum', @batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM migrations m WHERE m.migration = '2026_11_04_000001_add_mentor_to_users_role_enum');

INSERT INTO migrations (migration, batch)
SELECT '2026_11_19_000002_perkuat_integritas_data', @batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM migrations m WHERE m.migration = '2026_11_19_000002_perkuat_integritas_data');

-- ---------------------------------------------------------------------
-- 6. Pemeriksaan hasil (semua angka seharusnya 0)
-- ---------------------------------------------------------------------
SELECT 'diterima tanpa profil' AS pemeriksaan, COUNT(*) AS jumlah
FROM pendaftarans d LEFT JOIN profil_magang p ON p.user_id = d.user_id
WHERE d.status = 'diterima' AND p.id IS NULL
UNION ALL
SELECT 'mentor tanpa akun (masih membimbing peserta)', COUNT(*) FROM pembimbing_magangs WHERE user_id IS NULL
UNION ALL
SELECT 'nama/email mentor beda dari akun', COUNT(*) FROM pembimbing_magangs pm
JOIN users u ON u.id = pm.user_id WHERE pm.name <> u.name OR pm.email <> u.email
UNION ALL
SELECT 'akun mentor tanpa baris pembimbing', COUNT(*) FROM users u
WHERE u.role = 'mentor' AND NOT EXISTS (SELECT 1 FROM pembimbing_magangs pm WHERE pm.user_id = u.id);
