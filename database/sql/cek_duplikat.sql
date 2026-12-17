-- Pendeteksi data pendaftar ganda. Hanya SELECT, tidak mengubah data.
-- (Nama yang selisih 1 huruf juga ditandai otomatis di halaman Detail Pendaftar admin.)

-- A. NIM sama setelah dinormalisasi (tanpa spasi/titik/strip, huruf besar)
SELECT UPPER(REPLACE(REPLACE(REPLACE(REPLACE(nim,' ',''),'.',''),'-',''),'/','')) AS nim_normal,
       COUNT(*) AS jumlah, GROUP_CONCAT(id ORDER BY id) AS id_pendaftaran, GROUP_CONCAT(status ORDER BY id) AS status
FROM pendaftarans WHERE status <> 'draft'
GROUP BY nim_normal HAVING COUNT(*) > 1;

-- B. Nomor HP sama (angka saja; awalan 62 disamakan dengan 0)
SELECT CASE WHEN LEFT(REGEXP_REPLACE(no_hp,'[^0-9]',''),2)='62'
            THEN CONCAT('0',SUBSTRING(REGEXP_REPLACE(no_hp,'[^0-9]',''),3))
            ELSE REGEXP_REPLACE(no_hp,'[^0-9]','') END AS hp_normal,
       COUNT(*) AS jumlah, GROUP_CONCAT(id ORDER BY id) AS id_pendaftaran, GROUP_CONCAT(nama_lengkap ORDER BY id SEPARATOR ' | ') AS nama
FROM pendaftarans WHERE status <> 'draft'
GROUP BY hp_normal HAVING COUNT(*) > 1;

-- C. Nama sama persis (abaikan spasi/huruf besar) di institusi yang sama
SELECT LOWER(REGEXP_REPLACE(nama_lengkap,'[^A-Za-z0-9]','')) AS nama_normal, institusi,
       COUNT(*) AS jumlah, GROUP_CONCAT(id ORDER BY id) AS id_pendaftaran
FROM pendaftarans WHERE status <> 'draft'
GROUP BY nama_normal, institusi HAVING COUNT(*) > 1;
