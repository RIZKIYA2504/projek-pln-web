-- =====================================================================
--  SIMMA PLN (projekpln) - SKEMA LENGKAP untuk instalasi BARU (MySQL 8 / MariaDB 10.4+)
--
--  Hasilnya sama dengan menjalankan seluruh migration (php artisan migrate) ditambah seed akun awal.
--  Cara pakai (database kosong):
--      mysql -u root -P 3307 < database/sql/projekpln_full.sql
--  atau impor lewat phpMyAdmin / HeidiSQL (Laragon).
--
--  Aman dijalankan ulang: memakai CREATE TABLE IF NOT EXISTS dan INSERT IGNORE.
--  Tabel `migrations` sudah diisi, jadi `php artisan migrate` sesudahnya tidak membuat ulang tabel apa pun.
--
--  PERINGATAN: password akun awal di bawah hanya untuk pengembangan (sama dengan nama akunnya).
--  GANTI sebelum dipakai di server sebenarnya.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `projekpln` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `projekpln`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
--  Inti Laravel: pengguna, sesi, cache, antrean
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `role` ENUM('superadmin','admin','k3','mentor','magang') NOT NULL DEFAULT 'magang',
  `status` ENUM('verify','active','banned') NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` VARCHAR(255) NOT NULL,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED DEFAULT NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` LONGTEXT NOT NULL,
  `options` MEDIUMTEXT,
  `cancelled_at` INT DEFAULT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Pendaftaran: periode + kuota, pengumuman, pendaftar
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periodes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kuota` INT UNSIGNED NOT NULL,
  `tanggal_buka` DATE NOT NULL,
  `tanggal_tutup` DATE NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `catatan` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengumumans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(150) NOT NULL,
  `isi` TEXT NOT NULL,
  `jenis` ENUM('info','kuota_habis','periode_baru') NOT NULL DEFAULT 'info',
  `tampil` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengumumans_dibuat_oleh_foreign` (`dibuat_oleh`),
  CONSTRAINT `pengumumans_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NIM sengaja TIDAK unik di database: aturannya ada di aplikasi (Pendaftaran::nimDipakai),
-- hanya pendaftaran yang masih berjalan yang mengunci NIM.
CREATE TABLE IF NOT EXISTS `pendaftarans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `periode_id` BIGINT UNSIGNED DEFAULT NULL,
  `nama_lengkap` VARCHAR(255) NOT NULL,
  `nim` VARCHAR(255) NOT NULL,
  `institusi` VARCHAR(255) NOT NULL,
  `jurusan` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `berkas_surat_pengantar` VARCHAR(255) DEFAULT NULL,
  `berkas_cv` VARCHAR(255) DEFAULT NULL,
  `berkas_transkrip` VARCHAR(255) DEFAULT NULL,
  `berkas_foto` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('draft','diajukan','diterima','ditolak') NOT NULL DEFAULT 'draft',
  `catatan_admin` TEXT,
  `diverifikasi_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `diajukan_at` TIMESTAMP NULL DEFAULT NULL,
  `diverifikasi_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pendaftarans_user_id_unique` (`user_id`),
  KEY `pendaftarans_nim_index` (`nim`),
  KEY `pendaftarans_periode_id_foreign` (`periode_id`),
  KEY `pendaftarans_diverifikasi_oleh_foreign` (`diverifikasi_oleh`),
  CONSTRAINT `pendaftarans_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pendaftarans_periode_id_foreign` FOREIGN KEY (`periode_id`) REFERENCES `periodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pendaftarans_diverifikasi_oleh_foreign` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Bidang, mentor, dan profil peserta
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bidang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_bidang` VARCHAR(100) NOT NULL,
  `keterangan` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bidang_nama_bidang_unique` (`nama_bidang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu akun mentor (users.role = 'mentor') = satu baris di sini. Nama & email diselaraskan otomatis
-- oleh aplikasi (User::booted) dan oleh migration perkuat_integritas_data.
CREATE TABLE IF NOT EXISTS `pembimbing_magangs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `bidang_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pembimbing_magangs_user_id_unique` (`user_id`),
  KEY `pembimbing_magangs_bidang_id_foreign` (`bidang_id`),
  CONSTRAINT `pembimbing_magangs_bidang_id_foreign` FOREIGN KEY (`bidang_id`) REFERENCES `bidang` (`id`),
  CONSTRAINT `pembimbing_magangs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profil dibuat otomatis saat admin menekan "Terima". Inilah sumber kebenaran status "diterima".
CREATE TABLE IF NOT EXISTS `profil_magang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `nim` VARCHAR(30) DEFAULT NULL,
  `kampus` VARCHAR(255) DEFAULT NULL,
  `jurusan` VARCHAR(255) DEFAULT NULL,
  `mentor_pembimbing_id` BIGINT UNSIGNED DEFAULT NULL,
  `bidang_id` BIGINT UNSIGNED DEFAULT NULL,
  `tgl_mulai` DATE DEFAULT NULL,
  `tgl_selesai` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `profil_magang_user_id_unique` (`user_id`),
  KEY `profil_magang_nim_index` (`nim`),
  KEY `profil_magang_mentor_pembimbing_id_foreign` (`mentor_pembimbing_id`),
  KEY `profil_magang_bidang_id_foreign` (`bidang_id`),
  CONSTRAINT `profil_magang_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `profil_magang_mentor_pembimbing_id_foreign` FOREIGN KEY (`mentor_pembimbing_id`) REFERENCES `pembimbing_magangs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `profil_magang_bidang_id_foreign` FOREIGN KEY (`bidang_id`) REFERENCES `bidang` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Absensi, logbook, izin
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `konfigurasi_absensi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lokasi` VARCHAR(255) NOT NULL DEFAULT 'PLN UID Riau dan Kepulauan Riau',
  `latitude` DECIMAL(12,9) NOT NULL DEFAULT 0.502197803,
  `longitude` DECIMAL(12,9) NOT NULL DEFAULT 101.410148689,
  `radius_meter` INT UNSIGNED NOT NULL DEFAULT 100,
  `jam_masuk` TIME NOT NULL DEFAULT '07:30:00',
  `jam_keluar` TIME NOT NULL DEFAULT '16:30:00',
  `jam_keluar_jumat` TIME NOT NULL DEFAULT '17:00:00',
  `zona_waktu` VARCHAR(255) NOT NULL DEFAULT 'Asia/Jakarta',
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `absensis` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_masuk` TIME DEFAULT NULL,
  `jam_pulang` TIME DEFAULT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'hadir',
  `keterangan` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `foto_masuk` VARCHAR(255) DEFAULT NULL,
  `foto_keluar` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `absensis_user_id_tanggal_unique` (`user_id`,`tanggal`),
  CONSTRAINT `absensis_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logbooks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `nama_aktivitas` TEXT NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `keterangan` TEXT,
  PRIMARY KEY (`id`),
  KEY `logbooks_user_id_foreign` (`user_id`),
  CONSTRAINT `logbooks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengajuan_izins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `jenis` ENUM('izin','sakit') NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `keterangan` TEXT NOT NULL,
  `bukti` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'menunggu',
  `catatan_mentor` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengajuan_izins_user_id_foreign` (`user_id`),
  CONSTRAINT `pengajuan_izins_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Laporan akhir, nilai, sertifikat
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `laporan_akhirs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `catatan` TEXT,
  `file_path` VARCHAR(255) NOT NULL,
  `nama_asli` VARCHAR(255) NOT NULL,
  `ukuran` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `laporan_akhirs_user_id_unique` (`user_id`),
  CONSTRAINT `laporan_akhirs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_akhirs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `disiplin` TINYINT UNSIGNED NOT NULL,
  `kualitas_kerja` TINYINT UNSIGNED NOT NULL,
  `inisiatif` TINYINT UNSIGNED NOT NULL,
  `kerja_sama` TINYINT UNSIGNED NOT NULL,
  `komunikasi` TINYINT UNSIGNED NOT NULL,
  `tanggung_jawab` TINYINT UNSIGNED NOT NULL,
  `nilai_akhir` DECIMAL(5,2) NOT NULL,
  `predikat` VARCHAR(2) NOT NULL,
  `catatan` TEXT,
  `dinilai_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nilai_akhirs_user_id_unique` (`user_id`),
  KEY `nilai_akhirs_dinilai_oleh_foreign` (`dinilai_oleh`),
  CONSTRAINT `nilai_akhirs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nilai_akhirs_dinilai_oleh_foreign` FOREIGN KEY (`dinilai_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sertifikat_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_desain` VARCHAR(100) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `nama_asli` VARCHAR(255) NOT NULL,
  `lebar_px` INT UNSIGNED NOT NULL,
  `tinggi_px` INT UNSIGNED NOT NULL,
  `pos_nama` DECIMAL(5,2) NOT NULL DEFAULT 42.00,
  `pos_bidang` DECIMAL(5,2) NOT NULL DEFAULT 56.00,
  `pos_periode` DECIMAL(5,2) DEFAULT 66.00,
  `pos_nomor` DECIMAL(5,2) DEFAULT 90.00,
  `ukuran_nama` TINYINT UNSIGNED NOT NULL DEFAULT 36,
  `ukuran_bidang` TINYINT UNSIGNED NOT NULL DEFAULT 20,
  `ukuran_teks` TINYINT UNSIGNED NOT NULL DEFAULT 12,
  `warna` VARCHAR(7) NOT NULL DEFAULT '#1f2937',
  `awalan_nomor` VARCHAR(30) NOT NULL DEFAULT 'SERT-PLN',
  `diunggah_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sertifikat_templates_diunggah_oleh_foreign` (`diunggah_oleh`),
  CONSTRAINT `sertifikat_templates_diunggah_oleh_foreign` FOREIGN KEY (`diunggah_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sertifikats` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `nomor` VARCHAR(60) NOT NULL,
  `nama` VARCHAR(255) NOT NULL,
  `bidang` VARCHAR(150) NOT NULL,
  `tgl_mulai` DATE DEFAULT NULL,
  `tgl_selesai` DATE DEFAULT NULL,
  `tahun` SMALLINT UNSIGNED NOT NULL,
  `urut` INT UNSIGNED NOT NULL,
  `diterbitkan_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sertifikats_user_id_unique` (`user_id`),
  UNIQUE KEY `sertifikats_nomor_unique` (`nomor`),
  UNIQUE KEY `sertifikats_tahun_urut_unique` (`tahun`,`urut`),
  CONSTRAINT `sertifikats_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Kartu akses (K3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kartu_akses_pengajuans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `jenis` ENUM('baru','pengganti') NOT NULL DEFAULT 'baru',
  `alasan` TEXT,
  `status` ENUM('diajukan','disetujui','ditolak') NOT NULL DEFAULT 'diajukan',
  `catatan_k3` TEXT,
  `diverifikasi_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `diverifikasi_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kartu_akses_pengajuans_user_id_foreign` (`user_id`),
  KEY `kartu_akses_pengajuans_diverifikasi_oleh_foreign` (`diverifikasi_oleh`),
  CONSTRAINT `kartu_akses_pengajuans_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kartu_akses_pengajuans_diverifikasi_oleh_foreign` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kartu_akses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `pengajuan_id` BIGINT UNSIGNED DEFAULT NULL,
  `nomor_kartu` VARCHAR(50) NOT NULL,
  `berlaku_mulai` DATE NOT NULL,
  `berlaku_sampai` DATE NOT NULL,
  `status` ENUM('aktif','dikembalikan','hilang','diganti') NOT NULL DEFAULT 'aktif',
  `catatan` TEXT,
  `diterbitkan_oleh` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kartu_akses_nomor_kartu_unique` (`nomor_kartu`),
  KEY `kartu_akses_user_id_foreign` (`user_id`),
  KEY `kartu_akses_pengajuan_id_foreign` (`pengajuan_id`),
  KEY `kartu_akses_diterbitkan_oleh_foreign` (`diterbitkan_oleh`),
  CONSTRAINT `kartu_akses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kartu_akses_pengajuan_id_foreign` FOREIGN KEY (`pengajuan_id`) REFERENCES `kartu_akses_pengajuans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `kartu_akses_diterbitkan_oleh_foreign` FOREIGN KEY (`diterbitkan_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Riwayat migration Laravel (supaya `php artisan migrate` tidak membuat ulang tabel)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT v.migration, v.batch FROM (
  SELECT '0001_01_01_000000_create_users_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '0001_01_01_000001_create_cache_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '0001_01_01_000002_create_jobs_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_04_000000_update_users_role_enum' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_04_000001_add_mentor_to_users_role_enum' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_08_000000_create_pendaftarans_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_08_084012_add_unique_nim_to_pendaftarans_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_11_100000_create_periode_dan_pengumuman' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_13_000000_create_bidang_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_13_000001_create_pembimbing_magangs_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_14_000001_create_absensi_logbook_izin' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_14_000002_create_konfigurasi_absensi_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_14_000003_create_profil_magang_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_16_000001_add_keterangan_to_bidang_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_17_000001_create_laporan_akhirs_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_17_000002_create_nilai_akhirs_table' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_18_000001_create_kartu_akses_tables' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_19_000001_create_sertifikat_tables' AS migration, 1 AS batch
  UNION ALL
  SELECT '2026_11_19_000002_perkuat_integritas_data' AS migration, 1 AS batch
) v
WHERE NOT EXISTS (SELECT 1 FROM `migrations` m WHERE m.migration = v.migration);

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  Data awal
-- ---------------------------------------------------------------------
-- Akun awal (password = nama akun, hash bcrypt). GANTI sebelum dipakai sungguhan.
INSERT IGNORE INTO `users` (`name`, `email`, `role`, `status`, `password`, `created_at`, `updated_at`) VALUES
  ('superadmin', 'superadmin@gmail.com', 'superadmin', 'active', '$2y$12$8kL8stMO0pA/sDWRMH.wi.w0UqNXs.6SPN99fNiwNTwklfpBmS/ay', NOW(), NOW()),
  ('admin', 'admin@gmail.com', 'admin', 'active', '$2y$12$d65Ono7IlWY9w.kXR3aD4uaaJFxzFPjRMxNj1iI.mbZwl7y35agxa', NOW(), NOW()),
  ('k3', 'k3@gmail.com', 'k3', 'active', '$2y$12$S2O7a90tclYi758pbwGMme/KGl6/g8Nq7slOdwslx9a15yL.wIUxa', NOW(), NOW()),
  ('mentor', 'mentor@gmail.com', 'mentor', 'active', '$2y$12$X7Z2shAQ1BNdwlYj0O7Wf.TWDCuCi6PoJUsUjG.g/NSdhEquVoyo6', NOW(), NOW()),
  ('magang', 'magang@gmail.com', 'magang', 'active', '$2y$12$.Dy3rNXvQQ6OrxmpKJ.6YeClL9gduOD/54dErOOY2gDR8ptwSoLuq', NOW(), NOW());

-- Konfigurasi absensi bawaan (lokasi PLN UID Riau dan Kepulauan Riau, radius 100 m)
INSERT INTO `konfigurasi_absensi` (`created_at`, `updated_at`)
SELECT NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `konfigurasi_absensi`);
