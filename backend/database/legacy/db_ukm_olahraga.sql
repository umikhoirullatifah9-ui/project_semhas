-- ==========================================================
-- DATABASE: Sistem Informasi Manajemen UKM Olahraga Polinela
-- Proyek Mandiri - Politeknik Negeri Lampung (2026)
-- Oleh:
-- 1. Desty Angelina (24781038)
-- 2. Fajri Kurniawan (24781040)
-- 3. Jonatan Danang Eka Saputra Turnip (24781044)
-- 4. Umi Khoirullatifah (24781060)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `db_ukm_olahraga` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_ukm_olahraga`;

-- ----------------------------------------------------------
-- 1. Tabel Divisi (Cabang Olahraga)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `absensi`;
DROP TABLE IF EXISTS `dokumentasi`;
DROP TABLE IF EXISTS `prestasi`;
DROP TABLE IF EXISTS `kegiatan`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `jabatan`;
DROP TABLE IF EXISTS `divisi`;

CREATE TABLE `divisi` (
  `id_divisi` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_divisi` VARCHAR(100) NOT NULL,
  `jadwal_latihan` VARCHAR(150) DEFAULT NULL,
  `lokasi_latihan` VARCHAR(150) DEFAULT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `ikon` VARCHAR(50) DEFAULT 'fa-futbol'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `divisi` (`id_divisi`, `nama_divisi`, `jadwal_latihan`, `lokasi_latihan`, `deskripsi`, `ikon`) VALUES
(1, 'Futsal & Sepak Bola', 'Selasa & Kamis, 16:00 - 18:00 WIB', 'Lapangan Futsal Polinela', 'Divisi pengembangan minat dan bakat mahasiswa di bidang olahraga futsal dan sepak bola prestasi.', 'fa-futbol'),
(2, 'Bola Basket', 'Rabu & Jumat, 16:00 - 18:00 WIB', 'Lapangan Basket Utama Polinela', 'Wadah pembinaan atlet bola basket mahasiswa Politeknik Negeri Lampung untuk kompetisi regional dan nasional.', 'fa-basketball'),
(3, 'Bola Voli', 'Senin & Kamis, 16:00 - 18:00 WIB', 'Lapangan Voli Kampus Polinela', 'Divisi olahraga bola voli putra dan putri yang rutin mengikuti turnamen antar perguruan tinggi.', 'fa-volleyball'),
(4, 'Bulu Tangkis (Badminton)', 'Rabu & Sabtu, 15:30 - 18:00 WIB', 'GSG / GOR Polinela', 'Pengembangan teknik dan fisik atlet bulu tangkis tunggal maupun ganda mahasiswa Polinela.', 'fa-shuttlecock'),
(5, 'Tenis Meja & Catur', 'Jumat, 16:00 - 18:00 WIB', 'Gedung PKM Polinela', 'Divisi olahraga konsentrasi dan ketangkasan tenis meja serta catur tingkat mahasiswa.', 'fa-table-tennis-paddle-ball'),
(6, 'Pencak Silat & Karate', 'Selasa & Sabtu, 16:00 - 18:00 WIB', 'Pelataran GSG Polinela', 'Divisi seni bela diri mahasiswa untuk kategori tanding dan seni.', 'fa-hand-fist');

-- ----------------------------------------------------------
-- 2. Tabel Jabatan
-- ----------------------------------------------------------
CREATE TABLE `jabatan` (
  `id_jabatan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_jabatan` VARCHAR(100) NOT NULL,
  `urutan` INT DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `jabatan` (`id_jabatan`, `nama_jabatan`, `urutan`) VALUES
(1, 'Ketua Umum', 1),
(2, 'Wakil Ketua Umum', 2),
(3, 'Sekretaris Umum', 3),
(4, 'Bendahara Umum', 4),
(5, 'Koordinator Divisi', 5),
(6, 'Anggota Aktif', 6);

-- ----------------------------------------------------------
-- 3. Tabel Anggota
-- ----------------------------------------------------------
CREATE TABLE `anggota` (
  `id_anggota` INT AUTO_INCREMENT PRIMARY KEY,
  `npm` VARCHAR(20) NOT NULL UNIQUE,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL DEFAULT 'L',
  `prodi` VARCHAR(100) NOT NULL DEFAULT 'Manajemen Informatika',
  `jurusan` VARCHAR(100) NOT NULL DEFAULT 'Teknologi Informasi',
  `angkatan` YEAR NOT NULL DEFAULT 2024,
  `id_divisi` INT NOT NULL,
  `id_jabatan` INT NOT NULL,
  `no_hp` VARCHAR(20) DEFAULT NULL,
  `status_anggota` ENUM('Aktif', 'Pasif', 'Alumni') NOT NULL DEFAULT 'Aktif',
  `tanggal_gabung` DATE DEFAULT NULL,
  CONSTRAINT `fk_anggota_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_anggota_jabatan` FOREIGN KEY (`id_jabatan`) REFERENCES `jabatan`(`id_jabatan`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `anggota` (`id_anggota`, `npm`, `nama_lengkap`, `jenis_kelamin`, `prodi`, `jurusan`, `angkatan`, `id_divisi`, `id_jabatan`, `no_hp`, `status_anggota`, `tanggal_gabung`) VALUES
(1, '24781038', 'Desty Angelina', 'P', 'Manajemen Informatika', 'Teknologi Informasi', 2024, 4, 3, '081278001038', 'Aktif', '2024-09-10'),
(2, '24781040', 'Fajri Kurniawan', 'L', 'Manajemen Informatika', 'Teknologi Informasi', 2024, 1, 1, '081278001040', 'Aktif', '2024-09-10'),
(3, '24781044', 'Jonatan Danang Eka Saputra Turnip', 'L', 'Manajemen Informatika', 'Teknologi Informasi', 2024, 2, 2, '081278001044', 'Aktif', '2024-09-10'),
(4, '24781060', 'Umi Khoirullatifah', 'P', 'Manajemen Informatika', 'Teknologi Informasi', 2024, 3, 4, '081278001060', 'Aktif', '2024-09-10'),
(5, '24753012', 'Rizky Pratama Putra', 'L', 'Agribisnis Pangan', 'Ekonomi dan Bisnis', 2024, 1, 5, '081367002011', 'Aktif', '2024-09-12'),
(6, '24741022', 'Bagas Adi Saputra', 'L', 'Teknologi Produksi Tanaman Pangan', 'Budidaya Tanaman Pangan', 2024, 2, 5, '081367002022', 'Aktif', '2024-09-12'),
(7, '25781009', 'Nabila Putri Maharani', 'P', 'Manajemen Informatika', 'Teknologi Informasi', 2025, 3, 6, '081367003009', 'Aktif', '2025-09-05'),
(8, '25782015', 'Dimas Wahyu Setiawan', 'L', 'Teknologi Rekayasa Perangkat Lunak', 'Teknologi Informasi', 2025, 1, 6, '081367003015', 'Aktif', '2025-09-05'),
(9, '25761019', 'Siti Nurhaliza', 'P', 'Teknologi Pangan', 'Teknologi Pertanian', 2025, 4, 6, '081367003019', 'Aktif', '2025-09-06'),
(10, '24772031', 'Aldi Firmansyah', 'L', 'Teknik Sumberdaya Lahan dan Lingkungan', 'Teknologi Pertanian', 2024, 6, 5, '081367004031', 'Aktif', '2024-09-14');

-- ----------------------------------------------------------
-- 4. Tabel Users (Autentikasi Login Multi-Role)
-- Password default semua akun: "123456" (menggunakan password_hash BCRYPT)
-- ----------------------------------------------------------
CREATE TABLE `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_pengguna` VARCHAR(120) NOT NULL,
  `role` ENUM('admin', 'anggota') NOT NULL DEFAULT 'anggota',
  `id_anggota` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Hash di bawah adalah hasil password_hash('123456', PASSWORD_DEFAULT)
INSERT INTO `users` (`id_user`, `username`, `password`, `nama_pengguna`, `role`, `id_anggota`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator UKM Olahraga', 'admin', 2),
(2, '24781038', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Desty Angelina', 'admin', 1),
(3, '24781040', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fajri Kurniawan', 'admin', 2),
(4, '24781044', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jonatan Danang Eka Saputra Turnip', 'admin', 3),
(5, '24781060', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Umi Khoirullatifah', 'admin', 4),
(6, '25781009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nabila Putri Maharani', 'anggota', 7),
(7, '25782015', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dimas Wahyu Setiawan', 'anggota', 8);

-- ----------------------------------------------------------
-- 5. Tabel Kegiatan (Latihan Rutin & Program Kerja)
-- ----------------------------------------------------------
CREATE TABLE `kegiatan` (
  `id_kegiatan` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kegiatan` VARCHAR(150) NOT NULL,
  `jenis_kegiatan` ENUM('Latihan Rutin', 'Program Kerja') NOT NULL DEFAULT 'Latihan Rutin',
  `id_divisi` INT DEFAULT NULL,
  `tanggal` DATE NOT NULL,
  `waktu_mulai` TIME NOT NULL,
  `waktu_selesai` TIME NOT NULL,
  `lokasi` VARCHAR(150) NOT NULL,
  `penanggung_jawab` VARCHAR(120) DEFAULT NULL,
  `status_kegiatan` ENUM('Terjadwal', 'Berlangsung', 'Selesai') NOT NULL DEFAULT 'Selesai',
  `keterangan` TEXT DEFAULT NULL,
  CONSTRAINT `fk_kegiatan_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kegiatan` (`id_kegiatan`, `nama_kegiatan`, `jenis_kegiatan`, `id_divisi`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `penanggung_jawab`, `status_kegiatan`, `keterangan`) VALUES
(1, 'Latihan Fisik & Taktik Futsal Mingguan', 'Latihan Rutin', 1, '2026-09-03', '16:00:00', '18:00:00', 'Lapangan Futsal Polinela', 'Fajri Kurniawan', 'Selesai', 'Latihan skema transisi bertahan ke menyerang dan uji tanding internal.'),
(2, 'Latihan Fundamental & Shooting Basket', 'Latihan Rutin', 2, '2026-09-04', '16:00:00', '18:00:00', 'Lapangan Basket Utama Polinela', 'Jonatan Danang Eka Saputra Turnip', 'Selesai', 'Fokus akurasi free throw, three-point, dan komunikasi defense.'),
(3, 'Turnamen Pekan Olahraga Mahasiswa Polinela (POM-POLINELA) 2026', 'Program Kerja', NULL, '2026-09-12', '08:00:00', '17:00:00', 'Gedung Serba Guna (GSG) & Sport Center Polinela', 'Fajri Kurniawan & Panitia Inti', 'Selesai', 'Program kerja tahunan kejuaraan olahraga antar jurusan se-Politeknik Negeri Lampung.'),
(4, 'Latihan Sparring Bulu Tangkis Ganda & Tunggal', 'Latihan Rutin', 4, '2026-09-16', '15:30:00', '18:00:00', 'GOR / GSG Polinela', 'Desty Angelina', 'Selesai', 'Persiapan fisik dan seleksi atlet menuju Porseni Politeknik Se-Indonesia.'),
(5, 'Upgrading & Musyawarah Kerja Pengurus UKM Olahraga 2026', 'Program Kerja', NULL, '2026-09-20', '08:30:00', '15:00:00', 'Ruang Sidang Utama Politeknik Negeri Lampung', 'Umi Khoirullatifah', 'Selesai', 'Evaluasi program kerja semester berjalan dan penyusunan anggaran kegiatan.'),
(6, 'Latihan Rutin Bola Voli Putra & Putri', 'Latihan Rutin', 3, '2026-09-24', '16:00:00', '18:00:00', 'Lapangan Voli Kampus Polinela', 'Umi Khoirullatifah', 'Terjadwal', 'Latihan penerimaan bola pertama (receive) dan variasi smash.');

-- ----------------------------------------------------------
-- 6. Tabel Prestasi UKM & Anggota
-- ----------------------------------------------------------
CREATE TABLE `prestasi` (
  `id_prestasi` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lomba` VARCHAR(180) NOT NULL,
  `peringkat` VARCHAR(100) NOT NULL,
  `tingkat` ENUM('Kampus', 'Kota/Kabupaten', 'Provinsi', 'Regional/Sumatera', 'Nasional', 'Internasional') NOT NULL DEFAULT 'Provinsi',
  `id_divisi` INT NOT NULL,
  `id_anggota` INT DEFAULT NULL,
  `nama_peraih` VARCHAR(150) NOT NULL,
  `tahun` YEAR NOT NULL DEFAULT 2026,
  `penyelenggara` VARCHAR(150) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  CONSTRAINT `fk_prestasi_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_prestasi_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `prestasi` (`id_prestasi`, `nama_lomba`, `peringkat`, `tingkat`, `id_divisi`, `id_anggota`, `nama_peraih`, `tahun`, `penyelenggara`, `keterangan`) VALUES
(1, 'Kejuaraan Futsal Antar Perguruan Tinggi Se-Provinsi Lampung', 'Juara 1 (Medali Emas)', 'Provinsi', 1, 2, 'Tim Futsal Putra UKM Olahraga Polinela', 2026, 'Dispora Provinsi Lampung', 'Menang di babak final dengan skor 4-2 melawan tim universitas negeri.'),
(2, 'Pekan Olahraga dan Seni (PORSENI) Politeknik Se-Indonesia', 'Juara 2 (Medali Perak)', 'Nasional', 4, 1, 'Desty Angelina & Siti Nurhaliza (Ganda Putri)', 2026, 'Bakorma Politeknik Indonesia', 'Kategori Bulu Tangkis Ganda Putri tingkat Politeknik Nasional.'),
(3, 'Turnamen Bola Basket 3x3 Mahasiswa Sumatera Bagian Selatan', 'Juara 1 (Medali Emas)', 'Regional/Sumatera', 2, 3, 'Tim Basket Putra Polinela (Jonatan dkk.)', 2026, 'PERBASI Lampung', 'Berhasil menyapu bersih 5 pertandingan tanpa kekalahan.'),
(4, 'Kejuaraan Bola Voli Rektor Cup Lampung 2026', 'Juara 3 (Medali Perunggu)', 'Provinsi', 3, 4, 'Tim Voli Putri UKM Olahraga Polinela', 2026, 'Universitas Lampung', 'Kategori Beregu Putri tingkat mahasiswa se-Lampung.'),
(5, 'Kejuaraan Pencak Silat Terbuka Lampung Championship', 'Juara 1 Kelas C Dewasa Putra', 'Provinsi', 6, 10, 'Aldi Firmansyah', 2025, 'IPSI Provinsi Lampung', 'Meraih medali emas dan penghargaan pesilat terbaik putra.');

-- ----------------------------------------------------------
-- 7. Tabel Dokumentasi Kegiatan
-- ----------------------------------------------------------
CREATE TABLE `dokumentasi` (
  `id_dokumentasi` INT AUTO_INCREMENT PRIMARY KEY,
  `judul_dokumentasi` VARCHAR(150) NOT NULL,
  `id_kegiatan` INT DEFAULT NULL,
  `id_divisi` INT DEFAULT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `tanggal_upload` DATE NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  CONSTRAINT `fk_dokumentasi_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan`(`id_kegiatan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dokumentasi_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi`(`id_divisi`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `dokumentasi` (`id_dokumentasi`, `judul_dokumentasi`, `id_kegiatan`, `id_divisi`, `nama_file`, `tanggal_upload`, `deskripsi`) VALUES
(1, 'Sesi Latihan Taktik & Sparring Futsal Polinela', 1, 1, 'doc_futsal.svg', '2026-09-03', 'Dokumentasi latihan rutin mingguan anggota divisi Futsal di Lapangan Polinela.'),
(2, 'Aksi Tim Basket Putra pada Latihan Fundamental', 2, 2, 'doc_basket.svg', '2026-09-04', 'Latihan peningkatan akurasi tembakan dan skema pertahanan zona.'),
(3, 'Pembukaan Turnamen POM-POLINELA 2026 di GSG', 3, NULL, 'doc_turnamen.svg', '2026-09-12', 'Upacara pembukaan Pekan Olahraga Mahasiswa Politeknik Negeri Lampung yang dihadiri ratusan atlet mahasiswa.'),
(4, 'Seleksi & Latihan Ganda Putri Bulu Tangkis', 4, 4, 'doc_badminton.svg', '2026-09-16', 'Persiapan intensif atlet bulu tangkis menjelang kompetisi nasional.'),
(5, 'Musyawarah Kerja & Upgrading Pengurus UKM 2026', 5, NULL, 'doc_muker.svg', '2026-09-20', 'Foto bersama pengurus inti dan koordinator divisi UKM Olahraga Politeknik Negeri Lampung.');

-- ----------------------------------------------------------
-- 8. Tabel Absensi (Kehadiran Latihan Rutin & Program Kerja)
-- ----------------------------------------------------------
CREATE TABLE `absensi` (
  `id_absensi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kegiatan` INT NOT NULL,
  `id_anggota` INT NOT NULL,
  `status_kehadiran` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
  `waktu_catat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `keterangan` VARCHAR(150) DEFAULT NULL,
  UNIQUE KEY `unik_absensi_kegiatan_anggota` (`id_kegiatan`, `id_anggota`),
  CONSTRAINT `fk_absensi_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan`(`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_absensi_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `absensi` (`id_absensi`, `id_kegiatan`, `id_anggota`, `status_kehadiran`, `keterangan`) VALUES
-- Absensi Kegiatan 1 (Latihan Rutin Futsal)
(1, 1, 2, 'Hadir', 'Tepat waktu, memimpin pemanasan'),
(2, 1, 5, 'Hadir', 'Hadir penuh'),
(3, 1, 8, 'Hadir', 'Hadir penuh'),
(4, 1, 1, 'Izin', 'Monitoring administrasi kesekretariatan'),
-- Absensi Kegiatan 2 (Latihan Rutin Basket)
(5, 2, 3, 'Hadir', 'Memimpin jalannya latihan'),
(6, 2, 6, 'Hadir', 'Hadir penuh'),
(7, 2, 2, 'Hadir', 'Pendampingan pengurus inti'),
-- Absensi Kegiatan 3 (Program Kerja POM-POLINELA 2026)
(8, 3, 1, 'Hadir', 'Panitia Kesekretariatan'),
(9, 3, 2, 'Hadir', 'Ketua Pelaksana / Pengurus Inti'),
(10, 3, 3, 'Hadir', 'Koordinator Lapangan'),
(11, 3, 4, 'Hadir', 'Bendahara Kegiatan'),
(12, 3, 5, 'Hadir', 'Wasit & Koordinator Futsal'),
(13, 3, 6, 'Hadir', 'Koordinator Pertandingan Basket'),
(14, 3, 7, 'Hadir', 'Panitia Medis & Konsumsi'),
(15, 3, 8, 'Sakit', 'Surat keterangan dokter terlampir'),
(16, 3, 9, 'Hadir', 'Panitia Dokumentasi & Humas'),
(17, 3, 10, 'Hadir', 'Koordinator Keamanan & Perlengkapan'),
-- Absensi Kegiatan 4 (Latihan Rutin Bulu Tangkis)
(18, 4, 1, 'Hadir', 'Hadir penuh'),
(19, 4, 9, 'Hadir', 'Hadir penuh'),
-- Absensi Kegiatan 5 (Program Kerja Upgrading Pengurus)
(20, 5, 1, 'Hadir', 'Presentasi SOP Administrasi'),
(21, 5, 2, 'Hadir', 'Sambutan & Arahan Ketua Umum'),
(22, 5, 3, 'Hadir', 'Pemaparan Program Divisi'),
(23, 5, 4, 'Hadir', 'Laporan Rencana Anggaran'),
(24, 5, 5, 'Hadir', 'Hadir'),
(25, 5, 6, 'Izin', 'Praktikum Lapangan Jurusan'),
(26, 5, 10, 'Hadir', 'Hadir');

