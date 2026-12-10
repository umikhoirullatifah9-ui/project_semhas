-- ============================================================================
-- MIGRATION 004: Tabel struktur_jabatan_periode (Lembar Struktural per Periode)
-- Database target: `sim_ukm_olahraga`
-- Dibuat: 2026-12-02
--
-- SIFAT AMAN:
--   * TIDAK ada DROP / DELETE / TRUNCATE.
--   * Menggunakan CREATE TABLE IF NOT EXISTS dan INSERT IGNORE (idempoten).
--   * Database lama `ukm_olahraga` TIDAK disentuh.
-- ============================================================================

USE `sim_ukm_olahraga`;

CREATE TABLE IF NOT EXISTS `struktur_jabatan_periode` (
  `id_struktur` INT AUTO_INCREMENT PRIMARY KEY,
  `id_periode` INT NOT NULL,
  `id_jabatan` INT NOT NULL,
  `id_anggota` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_struktur_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_kepengurusan`(`id_periode`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_struktur_jabatan` FOREIGN KEY (`id_jabatan`) REFERENCES `jabatan`(`id_jabatan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_struktur_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `uk_struktur_periode_anggota` (`id_periode`, `id_anggota`),
  INDEX `idx_struktur_periode_jabatan` (`id_periode`, `id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill pemegang jabatan yang saat ini aktif di tabel anggota ke periode aktif saat ini
INSERT IGNORE INTO `struktur_jabatan_periode` (`id_periode`, `id_jabatan`, `id_anggota`)
SELECT
  COALESCE(
    (SELECT `id_periode` FROM `periode_kepengurusan` WHERE `status` = 'Aktif' ORDER BY `id_periode` DESC LIMIT 1),
    (SELECT `id_periode` FROM `periode_kepengurusan` ORDER BY `id_periode` ASC LIMIT 1)
  ) AS `id_periode`,
  a.`id_jabatan`,
  a.`id_anggota`
FROM `anggota` a
WHERE a.`id_jabatan` IS NOT NULL;
