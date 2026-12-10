-- ============================================================================
-- PEMBARUAN DATABASE: MANAJEMEN PROGRAM KERJA KEPENGURUSAN ANGKATAN 2024
-- Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
-- ============================================================================

USE `sim_ukm_olahraga`;

-- 1. Buat Tabel Periode Kepengurusan (jika belum ada)
CREATE TABLE IF NOT EXISTS `periode_kepengurusan` (
  `id_periode` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_periode` VARCHAR(150) NOT NULL,
  `angkatan` VARCHAR(20) NOT NULL DEFAULT '2024',
  `tahun_mulai` YEAR NOT NULL DEFAULT 2024,
  `tahun_selesai` YEAR NOT NULL DEFAULT 2025,
  `status` ENUM('Aktif', 'Selesai') NOT NULL DEFAULT 'Aktif',
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Buat Tabel Program Kerja (jika belum ada)
CREATE TABLE IF NOT EXISTS `program_kerja` (
  `id_progja` INT AUTO_INCREMENT PRIMARY KEY,
  `id_periode` INT NOT NULL DEFAULT 1,
  `kode_progja` VARCHAR(30) NOT NULL UNIQUE,
  `nama_progja` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `penanggung_jawab` VARCHAR(120) NOT NULL,
  `id_divisi` INT DEFAULT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `lokasi` VARCHAR(150) NOT NULL,
  `target_kegiatan` TEXT DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `status` ENUM('Belum Terlaksana', 'Sedang Terlaksana', 'Terlaksana') NOT NULL DEFAULT 'Belum Terlaksana',
  `id_kegiatan` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_progja_periode` (`id_periode`),
  INDEX `idx_progja_status` (`status`),
  INDEX `idx_progja_tanggal` (`tanggal_mulai`),
  CONSTRAINT `fk_progja_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tambahkan kolom id_progja pada tabel absensi (jika belum ada)
SET @dbname = DATABASE();
SET @tablename = 'absensi';
SET @columnname = 'id_progja';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_NAME = @tablename)
      AND (TABLE_SCHEMA = @dbname)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE `absensi` ADD COLUMN `id_progja` INT NULL AFTER `id_kegiatan`, ADD INDEX `idx_absensi_progja` (`id_progja`);"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 4. Seed Data Awal Periode Kepengurusan Angkatan 2024
INSERT INTO `periode_kepengurusan` (`id_periode`, `nama_periode`, `angkatan`, `tahun_mulai`, `tahun_selesai`, `status`, `deskripsi`)
VALUES (1, 'Kepengurusan Periode Angkatan 2024', '2024', 2026, 2027, 'Aktif', 'Kepengurusan aktif UKM Olahraga Politeknik Negeri Lampung periode Angkatan 2024.')
ON DUPLICATE KEY UPDATE `nama_periode` = VALUES(`nama_periode`), `status` = VALUES(`status`);

-- 5. Seed Data Program Kerja Kepengurusan Angkatan 2024
INSERT INTO `program_kerja` (`id_progja`, `id_periode`, `kode_progja`, `nama_progja`, `deskripsi`, `penanggung_jawab`, `id_divisi`, `tanggal_mulai`, `tanggal_selesai`, `lokasi`, `target_kegiatan`, `keterangan`, `status`, `id_kegiatan`)
VALUES
(1, 1, 'PRJ-2024-001', 'Turnamen Futsal Antar Mahasiswa Polinela Cup 2024', 'Kompetisi futsal resmi antar jurusan dan perguruan tinggi yang diselenggarakan oleh kepengurusan UKM Olahraga.', 'Rizky Pratama Putra', 1, '2024-10-15', '2024-10-17', 'GOR Futsal Kampus Polinela', 'Meningkatkan sportivitas, mempererat persahabatan antar mahasiswa, dan menjaring bibit atlet futsal berbakat.', 'Program kerja unggulan divisi futsal periode 2024.', 'Terlaksana', 4),
(2, 1, 'PRJ-2024-002', 'Latihan Gabungan & Coaching Clinic 5 Cabang Olahraga', 'Sesi latihan gabungan lintas divisi olahraga bersama pelatih tamu bersertifikat nasional.', 'Fajar Ramadhan', NULL, '2024-11-10', '2024-11-12', 'Kompleks Olahraga Polinela', 'Peningkatan pemahaman teknik dasar, ketahanan fisik, dan wawasan taktik pertandingan bagi seluruh atlet UKM.', 'Terbuka untuk seluruh anggota aktif angkatan 2024.', 'Sedang Terlaksana', NULL),
(3, 1, 'PRJ-2024-003', 'Kompetisi Antaranggota & Fun Games Internal', 'Ajang perlombaan multi-cabor internal khusus anggota UKM Olahraga untuk memupuk kekompakan tim.', 'Siti Aisyah Zahra', NULL, '2024-11-25', '2024-11-26', 'Lapangan Terbuka Polinela', 'Membangun keakraban, kekompakan, dan jiwa korsa antar pengurus dan anggota baru angkatan 2024.', 'Memperebutkan piala bergilir kepengurusan.', 'Belum Terlaksana', NULL),
(4, 1, 'PRJ-2024-004', 'Pengembangan Minat dan Bakat Atlet Kampus', 'Workshop manajemen latihan mandiri, gizi atlet, dan psikologi tanding menjelang pekan olahraga daerah.', 'Kevin Sanjaya Wijaya', 3, '2024-12-05', '2024-12-06', 'Hall Bulu Tangkis Polinela', 'Membekali atlet dengan wawasan gizi olahraga dan kesiapan mental menghadapi kejuaraan resmi.', 'Menghadirkan narasumber dari KONI daerah.', 'Belum Terlaksana', NULL),
(5, 1, 'PRJ-2024-005', 'Kegiatan Kebersamaan & Malam Keakraban UKM Olahraga', 'Malam temu kangen, evaluasi kinerja setengah periode, dan perakitan rencana aksi program semester genap.', 'Dewi Lestari', NULL, '2024-12-20', '2024-12-21', 'Wisma Kemahasiswaan Polinela', 'Mengevaluasi capaian proker semester ganjil dan mempererat silaturahmi seluruh keluarga besar UKM.', 'Dihadiri dewan pembina dan alumni.', 'Belum Terlaksana', NULL),
(6, 1, 'PRJ-2024-006', 'Program Kerja Divisi: Workshop Perwasitan & Tata Kelola Turnamen', 'Pelatihan dasar perangkat pertandingan (wasit, juri meja, time keeper) cabang voli dan basket.', 'Budi Santoso', 4, '2025-01-10', '2025-01-11', 'Aula Serbaguna Polinela', 'Mencetak kader panitia pelaksana pertandingan yang kredibel dan memahami regulasi terbaru federasi.', 'Sertifikat pelatihan internal UKM.', 'Belum Terlaksana', NULL)
ON DUPLICATE KEY UPDATE `nama_progja` = VALUES(`nama_progja`), `status` = VALUES(`status`), `penanggung_jawab` = VALUES(`penanggung_jawab`);

-- 6. Hubungkan absensi kegiatan 4 (Rektor Cup/Futsal) dengan id_progja = 1
UPDATE `absensi` SET `id_progja` = 1 WHERE `id_kegiatan` = 4;

-- 7. Seed Absensi Program Kerja PRJ-2024-002 (Sedang Terlaksana) jika belum ada
-- Hubungkan dengan kegiatan jika sudah dibuat atau insert langsung
INSERT INTO `absensi` (`id_kegiatan`, `id_progja`, `id_anggota`, `tipe_absensi`, `status_kehadiran`, `waktu_absen`, `keterangan`) VALUES
(4, 1, 1, 'Program Kerja', 'Hadir', '2024-10-15 08:00:00', 'Ketua Pelaksana Turnamen Futsal'),
(4, 1, 2, 'Program Kerja', 'Hadir', '2024-10-15 08:05:00', 'Koordinator Wasit dan Pertandingan'),
(4, 1, 3, 'Program Kerja', 'Hadir', '2024-10-15 08:10:00', 'Koordinator Perlengkapan Lapangan'),
(4, 1, 4, 'Program Kerja', 'Hadir', '2024-10-15 08:15:00', 'Panitia Lapangan Futsal'),
(4, 1, 5, 'Program Kerja', 'Hadir', '2024-10-15 08:12:00', 'Panitia Medis & Konsumsi'),
(4, 1, 6, 'Program Kerja', 'Hadir', '2024-10-15 08:20:00', 'Panitia Dokumentasi & Publikasi'),
(4, 1, 7, 'Program Kerja', 'Hadir', '2024-10-15 08:05:00', 'Koordinator Tim Medis'),
(4, 1, 8, 'Program Kerja', 'Izin',  '2024-10-15 07:30:00', 'Izin dispensasi tugas akademik kampus'),
(4, 1, 9, 'Program Kerja', 'Hadir', '2024-10-15 08:00:00', 'Bendahara Pelaksana')
ON DUPLICATE KEY UPDATE `id_progja` = VALUES(`id_progja`);

