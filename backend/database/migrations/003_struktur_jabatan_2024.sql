-- ============================================================================
-- MIGRATION 003: Struktur Jabatan UKM Olahraga Periode 2024 & Pemegang Jabatan
-- Database target: `sim_ukm_olahraga`
-- Dibuat: 2026-12-02
--
-- SIFAT AMAN:
--   * TIDAK ada DROP / DELETE / TRUNCATE.
--   * Seluruh INSERT memakai INSERT IGNORE (idempoten).
--   * Database lama `ukm_olahraga` TIDAK disentuh.
-- ============================================================================

USE `sim_ukm_olahraga`;

-- ----------------------------------------------------------------------------
-- 1. 19 Data Struktur Jabatan (Level 1 - 19)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `jabatan` (`id_jabatan`, `nama_jabatan`, `level_urutan`, `deskripsi`) VALUES
(1, 'Pembina', 1, 'Pembina UKM Olahraga Politeknik Negeri Lampung.'),
(2, 'Ketua Umum', 2, 'Penanggung jawab utama seluruh kegiatan dan administrasi UKM Olahraga.'),
(3, 'Wakil Ketua Umum', 3, 'Mendampingi Ketua Umum dalam koordinasi internal dan eksternal organisasi.'),
(4, 'Sekretaris Umum', 4, 'Mengelola kesekretariatan, surat-menyurat, administrasi data, dan arsip organisasi.'),
(5, 'Staff Kesekretariatan', 5, 'Membantu Sekretaris Umum dalam operasional kesekretariatan dan administrasi.'),
(6, 'Bendahara Umum', 6, 'Mengelola keuangan, anggaran kegiatan, dan inventaris kas organisasi.'),
(7, 'Staff Bendahara', 7, 'Membantu Bendahara Umum dalam pencatatan dan pengelolaan keuangan UKM.'),
(8, 'Kapuslitbang', 8, 'Kepala Pusat Penelitian dan Pengembangan organisasi dan kaderisasi UKM Olahraga.'),
(9, 'Departemen Pembinaan', 9, 'Mengelola program pembinaan anggota, pelatihan, dan peningkatan kapasitas atlet.'),
(10, 'Departemen Sarana & Prasarana', 10, 'Mengelola inventaris, pemeliharaan, dan kebutuhan sarana prasarana olahraga.'),
(11, 'Departemen Kompetisi', 11, 'Mengoordinasikan keikutsertaan dan penyelenggaraan kompetisi serta turnamen olahraga.'),
(12, 'Departemen Kominfo', 12, 'Mengelola komunikasi, informasi, publikasi, dan media sosial UKM Olahraga.'),
(13, 'Kadiv Badminton', 13, 'Kepala Divisi cabang olahraga Bulu Tangkis (Badminton).'),
(14, 'Kadiv Futsal', 14, 'Kepala Divisi cabang olahraga Futsal.'),
(15, 'Kadiv Voli', 15, 'Kepala Divisi cabang olahraga Bola Voli.'),
(16, 'Kadiv Catur', 16, 'Kepala Divisi cabang olahraga Catur.'),
(17, 'Kadiv Tenis Meja', 17, 'Kepala Divisi cabang olahraga Tenis Meja.'),
(18, 'Kadiv Basket', 18, 'Kepala Divisi cabang olahraga Bola Basket.'),
(19, 'Anggota Aktif', 19, 'Anggota resmi UKM Olahraga yang mengikuti kegiatan latihan dan program kerja.');

-- ----------------------------------------------------------------------------
-- 2. 16 Pemegang Jabatan Baru (yang belum ada di tabel anggota)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `anggota`
  (`kode_anggota`, `npm`, `nama_lengkap`, `email`, `no_hp`, `id_divisi`, `id_jabatan`, `angkatan`, `alamat`, `status_keanggotaan`)
VALUES
('PNG-2024-001', '2410511001', 'Soleh Ade Kusuma S.Pt', 'soleh.ade.kusuma@polinela.ac.id', '-', NULL, 1, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-002', '2410511002', 'Habib Ishaq Annazar', 'habib.ishaq.annazar@polinela.ac.id', '-', NULL, 2, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-003', '2410511003', 'Zeldi Aditya', 'zeldi.aditya@polinela.ac.id', '-', NULL, 3, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-004', '2410511004', 'Eka Maulina', 'eka.maulina@polinela.ac.id', '-', NULL, 4, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-005', '2410511005', 'Fadila Amelia Febriyanti', 'fadila.amelia.febriyanti@polinela.ac.id', '-', NULL, 5, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-006', '2410511006', 'Syva Meilatifa', 'syva.meilatifa@polinela.ac.id', '-', NULL, 6, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-007', '2410511007', 'Elma Lestari', 'elma.lestari@polinela.ac.id', '-', NULL, 7, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-008', '2410511008', 'Ahmad La''ilana', 'ahmad.lailana@polinela.ac.id', '-', NULL, 8, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-009', '2410511009', 'Reza Fahmi', 'reza.fahmi@polinela.ac.id', '-', NULL, 9, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-010', '2410511010', 'Luluk Hidayanti', 'luluk.hidayanti@polinela.ac.id', '-', NULL, 10, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-011', '2410511011', 'Muhammad Pratama Abidzar', 'muhammad.pratama.abidzar@polinela.ac.id', '-', NULL, 11, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-012', '2410511012', 'Muhammad Apriyansyah', 'muhammad.apriyansyah@polinela.ac.id', '-', 3, 13, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-013', '2410511013', 'Frans Yuda', 'frans.yuda@polinela.ac.id', '-', 1, 14, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-014', '2410511014', 'Farel Priyandana', 'farel.priyandana@polinela.ac.id', '-', 4, 15, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-015', '2410511015', 'Syahrul Ramadhan', 'syahrul.ramadhan@polinela.ac.id', '-', 6, 16, 2024, 'Politeknik Negeri Lampung', 'Aktif'),
('PNG-2024-016', '2410511016', 'M Putra Ramadhan', 'm.putra.ramadhan@polinela.ac.id', '-', 2, 18, 2024, 'Politeknik Negeri Lampung', 'Aktif');

-- ----------------------------------------------------------------------------
-- 3. 2 Pemegang Jabatan yang Sudah Ada di Tabel anggota
-- ----------------------------------------------------------------------------
UPDATE `anggota` SET `id_jabatan` = 12 WHERE `id_anggota` = 233; -- Intan Srimaya -> Departemen Kominfo
UPDATE `anggota` SET `id_jabatan` = 17 WHERE `id_anggota` = 131; -- Rafael Heseikel Manik -> Kadiv Tenis Meja

-- ----------------------------------------------------------------------------
-- 4. Tetapkan sisa anggota yang belum berjabatan sebagai Anggota Aktif (#19)
-- ----------------------------------------------------------------------------
UPDATE `anggota` SET `id_jabatan` = 19 WHERE `id_jabatan` IS NULL;
