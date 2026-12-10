-- ============================================================================
-- MIGRASI PERBAIKAN TABEL PRESTASI: PENAMBAHAN KOLOM foto_dokumentasi
-- Database: ukm_olahraga
-- ============================================================================

USE `sim_ukm_olahraga`;

-- Tambahkan kolom foto_dokumentasi pada tabel prestasi jika belum ada
ALTER TABLE `prestasi`
ADD COLUMN `foto_dokumentasi` VARCHAR(255) NULL AFTER `deskripsi`;

