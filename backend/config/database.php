<?php
/**
 * Konfigurasi Database & Helper Global
 * Sistem Informasi Manajemen UKM Olahraga Berbasis Web
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

// Deteksi Base URL secara otomatis agar fleksibel dijalankan di XAMPP (localhost/<nama-folder-apa-pun>) maupun Built-in Server
// 1) Utama: hitung dari posisi root proyek relatif terhadap DOCUMENT_ROOT (mis. /project_semhas-main)
$__docRoot     = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$__projectRoot = realpath(dirname(__DIR__, 2)) ?: '';
$__detectedBase = null;
if ($__docRoot !== '' && $__projectRoot !== '' && stripos($__projectRoot, $__docRoot) === 0) {
    $__detectedBase = rtrim(str_replace('\\', '/', substr($__projectRoot, strlen($__docRoot))), '/');
}
unset($__docRoot, $__projectRoot);

// 2) Cadangan: pola lama berdasarkan SCRIPT_NAME
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if ($__detectedBase !== null) {
    define('BASE_URL', $__detectedBase);
} elseif (preg_match('#^/(ukm[-_]olahraga)#i', $scriptName, $matches)) {
    define('BASE_URL', '/' . $matches[1]);
} elseif (strpos($scriptName, '/ukm-olahraga') !== false) {
    define('BASE_URL', '/ukm-olahraga');
} elseif (strpos($scriptName, '/ukm_olahraga') !== false) {
    define('BASE_URL', '/ukm_olahraga');
} else {
    define('BASE_URL', '');
}

define('PROJECT_ROOT', dirname(__DIR__, 2));
define('BACKEND_PATH', PROJECT_ROOT . '/backend');
define('FRONTEND_PATH', PROJECT_ROOT . '/frontend');
define('ROOT_PATH', FRONTEND_PATH);

// Konfigurasi Koneksi MySQL (XAMPP Default)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
// Catatan: database `ukm_olahraga` di XAMPP berisi skema aplikasi lain (htdocs/ukm-olahraga),
// sehingga project ini memakai database tersendiri yang skemanya sesuai dengan kode PHP.
// Lihat database/migrations/001_create_sim_ukm_olahraga.sql
define('DB_NAME', 'sim_ukm_olahraga');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Membuat koneksi PDO ke MySQL
 * Dilengkapi auto-installer skema database.sql apabila database belum dibuat di XAMPP
 */
function getDBConnection(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Auto-migration dijalankan sekali saja per eksekusi PHP agar cepat dan ringan
        static $migrated = false;
        if (!$migrated) {
            $migrated = true;

            // Auto-migration: Pastikan kolom 'foto_dokumentasi' ada di tabel 'prestasi'
            try {
                $checkCol = $pdo->query("SHOW COLUMNS FROM `prestasi` LIKE 'foto_dokumentasi'");
                if ($checkCol && $checkCol->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE `prestasi` ADD COLUMN `foto_dokumentasi` VARCHAR(255) NULL AFTER `deskripsi`");
                }
            } catch (Exception $colEx) {
                // Abaikan jika tabel prestasi belum dibuat
            }

            // Auto-migration: Pastikan tabel periode_kepengurusan dan program_kerja tersedia (Fitur Kepengurusan Angkatan 2024)
            try {
                $checkPeriode = $pdo->query("SHOW TABLES LIKE 'periode_kepengurusan'");
                if ($checkPeriode && $checkPeriode->rowCount() === 0) {
                    $pdo->exec("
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

                        INSERT INTO `periode_kepengurusan` (`id_periode`, `nama_periode`, `angkatan`, `tahun_mulai`, `tahun_selesai`, `status`, `deskripsi`)
                        VALUES (1, 'Kepengurusan Periode Angkatan 2024', '2024', 2026, 2027, 'Aktif', 'Kepengurusan aktif UKM Olahraga Politeknik Negeri Lampung periode Angkatan 2024.');
                    ");
                }

                $checkProgja = $pdo->query("SHOW TABLES LIKE 'program_kerja'");
                if ($checkProgja && $checkProgja->rowCount() === 0) {
                    $pdo->exec("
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
                          INDEX `idx_progja_tanggal` (`tanggal_mulai`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                        INSERT INTO `program_kerja` (`id_progja`, `id_periode`, `kode_progja`, `nama_progja`, `deskripsi`, `penanggung_jawab`, `id_divisi`, `tanggal_mulai`, `tanggal_selesai`, `lokasi`, `target_kegiatan`, `keterangan`, `status`, `id_kegiatan`)
                        VALUES
                        (1, 1, 'PRJ-2024-001', 'Turnamen Futsal Antar Mahasiswa Polinela Cup 2024', 'Kompetisi futsal resmi antar jurusan dan perguruan tinggi yang diselenggarakan oleh kepengurusan UKM Olahraga.', 'Rizky Pratama Putra', 1, '2024-10-15', '2024-10-17', 'GOR Futsal Kampus Polinela', 'Meningkatkan sportivitas, mempererat persahabatan antar mahasiswa, dan menjaring bibit atlet futsal berbakat.', 'Program kerja unggulan divisi futsal periode 2024.', 'Terlaksana', 4),
                        (2, 1, 'PRJ-2024-002', 'Latihan Gabungan & Coaching Clinic 5 Cabang Olahraga', 'Sesi latihan gabungan lintas divisi olahraga bersama pelatih tamu bersertifikat nasional.', 'Fajar Ramadhan', NULL, '2024-11-10', '2024-11-12', 'Kompleks Olahraga Polinela', 'Peningkatan pemahaman teknik dasar, ketahanan fisik, dan wawasan taktik pertandingan bagi seluruh atlet UKM.', 'Terbuka untuk seluruh anggota aktif angkatan 2024.', 'Sedang Terlaksana', NULL),
                        (3, 1, 'PRJ-2024-003', 'Kompetisi Antaranggota & Fun Games Internal', 'Ajang perlombaan multi-cabor internal khusus anggota UKM Olahraga untuk memupuk kekompakan tim.', 'Siti Aisyah Zahra', NULL, '2024-11-25', '2024-11-26', 'Lapangan Terbuka Polinela', 'Membangun keakraban, kekompakan, dan jiwa korsa antar pengurus dan anggota baru angkatan 2024.', 'Memperebutkan piala bergilir kepengurusan.', 'Belum Terlaksana', NULL),
                        (4, 1, 'PRJ-2024-004', 'Pengembangan Minat dan Bakat Atlet Kampus', 'Workshop manajemen latihan mandiri, gizi atlet, dan psikologi tanding menjelang pekan olahraga daerah.', 'Kevin Sanjaya Wijaya', 3, '2024-12-05', '2024-12-06', 'Hall Bulu Tangkis Polinela', 'Membekali atlet dengan wawasan gizi olahraga dan kesiapan mental menghadapi kejuaraan resmi.', 'Menghadirkan narasumber dari KONI daerah.', 'Belum Terlaksana', NULL),
                        (5, 1, 'PRJ-2024-005', 'Kegiatan Kebersamaan & Malam Keakraban UKM Olahraga', 'Malam temu kangen, evaluasi kinerja setengah periode, dan perakitan rencana aksi program semester genap.', 'Dewi Lestari', NULL, '2024-12-20', '2024-12-21', 'Wisma Kemahasiswaan Polinela', 'Mengevaluasi capaian proker semester ganjil dan mempererat silaturahmi seluruh keluarga besar UKM.', 'Dihadiri dewan pembina dan alumni.', 'Belum Terlaksana', NULL),
                        (6, 1, 'PRJ-2024-006', 'Program Kerja Divisi: Workshop Perwasitan & Tata Kelola Turnamen', 'Pelatihan dasar perangkat pertandingan (wasit, juri meja, time keeper) cabang voli dan basket.', 'Budi Santoso', 4, '2025-01-10', '2025-01-11', 'Aula Serbaguna Polinela', 'Mencetak kader panitia pelaksana pertandingan yang kredibel dan memahami regulasi terbaru federasi.', 'Sertifikat pelatihan internal UKM.', 'Belum Terlaksana', NULL);
                    ");
                }

                // Pastikan kolom id_progja tersedia pada tabel absensi
                $checkAbsensiCol = $pdo->query("SHOW COLUMNS FROM `absensi` LIKE 'id_progja'");
                if ($checkAbsensiCol && $checkAbsensiCol->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE `absensi` ADD COLUMN `id_progja` INT NULL AFTER `id_kegiatan`, ADD INDEX `idx_absensi_progja` (`id_progja`)");
                    $pdo->exec("UPDATE `absensi` SET `id_progja` = 1 WHERE `id_kegiatan` = 4");
                }

                // Pastikan kolom SPT, Prodi & identitas surat tersedia pada tabel anggota
                $anggotaCols = $pdo->query("SHOW COLUMNS FROM `anggota`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('prodi', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `prodi` VARCHAR(120) NULL AFTER `nama_lengkap`");
                }
                if (!in_array('no_surat', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `no_surat` VARCHAR(60) NULL AFTER `kode_anggota`");
                }
                if (!in_array('jenis_kelamin', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `jenis_kelamin` ENUM('L', 'P') NULL AFTER `nama_lengkap`");
                }
                if (!in_array('sebutan', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `sebutan` VARCHAR(20) NULL AFTER `jenis_kelamin`");
                }
                if (!in_array('spt', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `spt` TINYINT UNSIGNED NULL AFTER `id_jabatan`, ADD INDEX `idx_anggota_spt` (`spt`)");
                }
                if (!in_array('alasan_spt', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `alasan_spt` VARCHAR(255) NULL AFTER `no_surat`");
                }
                if (!in_array('tanggal_spt', $anggotaCols, true)) {
                    $pdo->exec("ALTER TABLE `anggota` ADD COLUMN `tanggal_spt` DATE NULL AFTER `alasan_spt`");
                }

                // Pastikan tabel struktur_jabatan_periode tersedia untuk lembar struktural per periode
                $checkStruktur = $pdo->query("SHOW TABLES LIKE 'struktur_jabatan_periode'");
                if ($checkStruktur && $checkStruktur->rowCount() === 0) {
                    $pdo->exec("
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

                        INSERT IGNORE INTO `struktur_jabatan_periode` (`id_periode`, `id_jabatan`, `id_anggota`)
                        SELECT
                          COALESCE(
                            (SELECT `id_periode` FROM `periode_kepengurusan` WHERE `status` = 'Aktif' ORDER BY `id_periode` DESC LIMIT 1),
                            (SELECT `id_periode` FROM `periode_kepengurusan` ORDER BY `id_periode` ASC LIMIT 1)
                          ),
                          a.`id_jabatan`,
                          a.`id_anggota`
                        FROM `anggota` a
                        WHERE a.`id_jabatan` IS NOT NULL;
                    ");
                }

                // Pastikan tabel notifikasi_spt tersedia untuk notifikasi status & pengumuman SPT anggota
                $checkNotifSpt = $pdo->query("SHOW TABLES LIKE 'notifikasi_spt'");
                if ($checkNotifSpt && $checkNotifSpt->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `notifikasi_spt` (
                          `id_notif` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_anggota` INT NOT NULL,
                          `spt_sebelumnya` TINYINT UNSIGNED NULL,
                          `spt_baru` TINYINT UNSIGNED NULL,
                          `no_surat` VARCHAR(60) NULL,
                          `judul` VARCHAR(160) NOT NULL,
                          `pesan` TEXT NOT NULL,
                          `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          CONSTRAINT `fk_notif_spt_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE CASCADE ON UPDATE CASCADE,
                          INDEX `idx_notif_spt_unread` (`id_anggota`, `is_read`, `created_at`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                }

                // Pastikan tabel progja_dokumentasi_lpj tersedia untuk dokumentasi foto + keterangan wajib LPJ Program Kerja
                $checkLpjFoto = $pdo->query("SHOW TABLES LIKE 'progja_dokumentasi_lpj'");
                if ($checkLpjFoto && $checkLpjFoto->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `progja_dokumentasi_lpj` (
                          `id_foto_lpj` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_progja` INT NOT NULL,
                          `file_foto` VARCHAR(255) NOT NULL,
                          `keterangan_foto` TEXT NOT NULL,
                          `uploaded_by` INT NULL,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          CONSTRAINT `fk_lpj_foto_progja` FOREIGN KEY (`id_progja`) REFERENCES `program_kerja`(`id_progja`) ON DELETE CASCADE ON UPDATE CASCADE,
                          INDEX `idx_lpj_foto_progja` (`id_progja`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                }

                // Pastikan kolom tema, sasaran_peserta & sumber_dana tersedia pada tabel program_kerja
                $progjaCols = $pdo->query("SHOW COLUMNS FROM `program_kerja`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('tema', $progjaCols, true)) {
                    $pdo->exec("ALTER TABLE `program_kerja` ADD COLUMN `tema` VARCHAR(255) NULL AFTER `nama_progja`");
                }
                if (!in_array('sasaran_peserta', $progjaCols, true)) {
                    $pdo->exec("ALTER TABLE `program_kerja` ADD COLUMN `sasaran_peserta` VARCHAR(150) NULL AFTER `penanggung_jawab`");
                }
                if (!in_array('sumber_dana', $progjaCols, true)) {
                    $pdo->exec("ALTER TABLE `program_kerja` ADD COLUMN `sumber_dana` VARCHAR(150) NULL AFTER `lokasi`");
                }
                if (!in_array('anggaran_biaya', $progjaCols, true)) {
                    $pdo->exec("ALTER TABLE `program_kerja` ADD COLUMN `anggaran_biaya` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `sumber_dana`");
                }

                // Pastikan tabel progja_kepanitiaan tersedia untuk susunan kepanitiaan Program Kerja
                $checkPanitia = $pdo->query("SHOW TABLES LIKE 'progja_kepanitiaan'");
                if ($checkPanitia && $checkPanitia->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `progja_kepanitiaan` (
                          `id_panitia` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_progja` INT NOT NULL,
                          `id_anggota` INT NOT NULL,
                          `jabatan_panitia` VARCHAR(100) NOT NULL,
                          `urutan` INT NOT NULL DEFAULT 10,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          CONSTRAINT `fk_panitia_progja` FOREIGN KEY (`id_progja`) REFERENCES `program_kerja`(`id_progja`) ON DELETE CASCADE ON UPDATE CASCADE,
                          CONSTRAINT `fk_panitia_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`) ON DELETE CASCADE ON UPDATE CASCADE,
                          UNIQUE KEY `uk_panitia_progja_anggota` (`id_progja`, `id_anggota`),
                          INDEX `idx_panitia_progja_urutan` (`id_progja`, `urutan`, `jabatan_panitia`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                }

                // Pastikan tabel progja_anggaran tersedia untuk Rencana Anggaran Biaya (RAB) Program Kerja
                $checkAnggaran = $pdo->query("SHOW TABLES LIKE 'progja_anggaran'");
                if ($checkAnggaran && $checkAnggaran->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `progja_anggaran` (
                          `id_anggaran` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_progja` INT NOT NULL,
                          `kategori_biaya` VARCHAR(100) NOT NULL DEFAULT 'UMUM',
                          `uraian_kebutuhan` VARCHAR(200) NOT NULL,
                          `volume` VARCHAR(50) NOT NULL DEFAULT '1',
                          `satuan` VARCHAR(50) NOT NULL DEFAULT 'Unit',
                          `harga_satuan` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                          `subtotal` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                          `keterangan` VARCHAR(150) NULL,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          CONSTRAINT `fk_anggaran_progja` FOREIGN KEY (`id_progja`) REFERENCES `program_kerja`(`id_progja`) ON DELETE CASCADE ON UPDATE CASCADE,
                          INDEX `idx_anggaran_progja` (`id_progja`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                }
                $angCols = $pdo->query("SHOW COLUMNS FROM `progja_anggaran`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('kategori_biaya', $angCols, true)) {
                    $pdo->exec("ALTER TABLE `progja_anggaran` ADD COLUMN `kategori_biaya` VARCHAR(100) NOT NULL DEFAULT 'UMUM' AFTER `id_progja`");
                }
                $volCol = $pdo->query("SHOW COLUMNS FROM `progja_anggaran` LIKE 'volume'")->fetch();
                if ($volCol && stripos((string)($volCol['Type'] ?? ''), 'varchar') === false) {
                    $pdo->exec("ALTER TABLE `progja_anggaran` MODIFY COLUMN `volume` VARCHAR(50) NOT NULL DEFAULT '1'");
                }

                // Pastikan tabel progja_rangkaian_kegiatan tersedia untuk Rundown / Rangkaian Kegiatan Program Kerja
                $checkRangkaian = $pdo->query("SHOW TABLES LIKE 'progja_rangkaian_kegiatan'");
                if ($checkRangkaian && $checkRangkaian->rowCount() === 0) {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS `progja_rangkaian_kegiatan` (
                          `id_rangkaian` INT AUTO_INCREMENT PRIMARY KEY,
                          `id_progja` INT NOT NULL,
                          `hari_tanggal` VARCHAR(120) NOT NULL DEFAULT '',
                          `tempat` VARCHAR(150) NOT NULL DEFAULT '',
                          `waktu` VARCHAR(60) NOT NULL DEFAULT '',
                          `acara` TEXT NOT NULL,
                          `keterangan` VARCHAR(200) NULL,
                          `urutan` INT NOT NULL DEFAULT 1,
                          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          CONSTRAINT `fk_rangkaian_progja` FOREIGN KEY (`id_progja`) REFERENCES `program_kerja`(`id_progja`) ON DELETE CASCADE ON UPDATE CASCADE,
                          INDEX `idx_rangkaian_progja` (`id_progja`, `urutan`, `id_rangkaian`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                }

                // Auto-migration: Kolom jadwal latihan rutin terstruktur pada tabel divisi
                $divisiCols = $pdo->query("SHOW COLUMNS FROM `divisi`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('hari_latihan', $divisiCols, true)) {
                    $pdo->exec("ALTER TABLE `divisi` ADD COLUMN `hari_latihan` VARCHAR(100) NULL AFTER `jadwal_rutin`");
                }
                if (!in_array('jam_mulai_latihan', $divisiCols, true)) {
                    $pdo->exec("ALTER TABLE `divisi` ADD COLUMN `jam_mulai_latihan` TIME NULL AFTER `hari_latihan`");
                }
                if (!in_array('jam_selesai_latihan', $divisiCols, true)) {
                    $pdo->exec("ALTER TABLE `divisi` ADD COLUMN `jam_selesai_latihan` TIME NULL AFTER `jam_mulai_latihan`");
                }
                if (!in_array('lokasi_latihan', $divisiCols, true)) {
                    $pdo->exec("ALTER TABLE `divisi` ADD COLUMN `lokasi_latihan` VARCHAR(150) NULL AFTER `jam_selesai_latihan`");
                }

                // Backfill satu kali kolom terstruktur dari teks jadwal_rutin yang sudah ada
                $helperPath = BACKEND_PATH . '/helpers/latihan_rutin_helper.php';
                if (is_file($helperPath)) {
                    require_once $helperPath;
                    $stDivBackfill = $pdo->query("
                        SELECT id_divisi, jadwal_rutin, hari_latihan, jam_mulai_latihan, jam_selesai_latihan, lokasi_latihan
                        FROM divisi
                        WHERE hari_latihan IS NULL
                          AND TRIM(COALESCE(jadwal_rutin, '')) != ''
                    ");
                    if ($stDivBackfill) {
                        $stUpDiv = $pdo->prepare("
                            UPDATE divisi
                            SET hari_latihan = :hari,
                                jam_mulai_latihan = :jm,
                                jam_selesai_latihan = :js
                            WHERE id_divisi = :id
                        ");
                        foreach ($stDivBackfill->fetchAll() as $dvRow) {
                            $parsedDiv = parse_jadwal_rutin_divisi($dvRow);
                            if (!empty($parsedDiv['hari_nums'])) {
                                $stUpDiv->execute([
                                    ':hari' => implode(',', $parsedDiv['hari_nums']),
                                    ':jm'   => $parsedDiv['jam_mulai'],
                                    ':js'   => $parsedDiv['jam_selesai'],
                                    ':id'   => (int)$dvRow['id_divisi'],
                                ]);
                            }
                        }
                    }
                }

                // Auto-migration: Pastikan kolom program_kerja.kategori & ENUM 'Agenda'/'Kumpulan' tersedia
                $progjaColsCat = $pdo->query("SHOW COLUMNS FROM `program_kerja` LIKE 'kategori'")->fetch();
                if (!$progjaColsCat) {
                    $pdo->exec("
                        ALTER TABLE `program_kerja`
                        ADD COLUMN `kategori` ENUM('Program Kerja', 'Agenda') NOT NULL DEFAULT 'Program Kerja' AFTER `id_periode`,
                        ADD INDEX `idx_progja_kategori` (`kategori`)
                    ");
                }
                $colJenisKeg = $pdo->query("SHOW COLUMNS FROM `kegiatan` LIKE 'jenis_kegiatan'")->fetch();
                if ($colJenisKeg && (stripos((string)($colJenisKeg['Type'] ?? ''), "'Kumpulan'") === false || stripos((string)($colJenisKeg['Type'] ?? ''), "'Agenda'") === false)) {
                    $pdo->exec("
                        ALTER TABLE `kegiatan`
                        MODIFY COLUMN `jenis_kegiatan` ENUM('Latihan Rutin','Program Kerja','Agenda','Kumpulan','Kegiatan Lainnya') NOT NULL DEFAULT 'Latihan Rutin'
                    ");
                }
                $colTipeAbs = $pdo->query("SHOW COLUMNS FROM `absensi` LIKE 'tipe_absensi'")->fetch();
                if ($colTipeAbs && (stripos((string)($colTipeAbs['Type'] ?? ''), "'Kumpulan'") === false || stripos((string)($colTipeAbs['Type'] ?? ''), "'Agenda'") === false)) {
                    $pdo->exec("
                        ALTER TABLE `absensi`
                        MODIFY COLUMN `tipe_absensi` ENUM('Latihan Rutin','Program Kerja','Agenda','Kumpulan') NOT NULL DEFAULT 'Latihan Rutin'
                    ");
                }
            } catch (Exception $migEx) {
                // Abaikan jika migrasi tabel gagal sementara
            }

            // Auto-migration: Pastikan setiap anggota di tabel anggota memiliki akun di tabel users (dengan cache hash per divisi agar cepat)
            try {
                $stmtMissing = $pdo->query("
                    SELECT a.*, d.nama_divisi 
                    FROM anggota a
                    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
                    LEFT JOIN users u ON a.id_anggota = u.id_anggota
                    WHERE u.id_user IS NULL
                ");
                if ($stmtMissing) {
                    $missingUsers = $stmtMissing->fetchAll();
                    $divHashCache = [];
                    foreach ($missingUsers as $m) {
                        $firstName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', trim($m['nama_lengkap']))[0]));
                        if ($firstName === '') $firstName = 'anggota';
                        $uName = $firstName;
                        $chkU = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
                        $chkU->execute([':u' => $uName]);
                        if ((int)$chkU->fetchColumn() > 0) {
                            $uName = $firstName . substr(preg_replace('/[^a-zA-Z0-9]/', '', (string)$m['npm']), -3);
                            $chkU->execute([':u' => $uName]);
                            if ((int)$chkU->fetchColumn() > 0) {
                                $uName = $firstName . $m['id_anggota'];
                            }
                        }

                        $divName = strtolower($m['nama_divisi'] ?? '');
                        $divSlug = 'anggota';
                        if (strpos($divName, 'basket') !== false) $divSlug = 'basket';
                        elseif (strpos($divName, 'badminton') !== false || strpos($divName, 'bulu tangkis') !== false) $divSlug = 'badminton';
                        elseif (strpos($divName, 'voli') !== false || strpos($divName, 'voly') !== false) $divSlug = 'voli';
                        elseif (strpos($divName, 'silat') !== false) $divSlug = 'silat';
                        elseif (strpos($divName, 'catur') !== false) $divSlug = 'catur';
                        elseif (strpos($divName, 'tenis meja') !== false) $divSlug = 'tenismeja';
                        elseif (strpos($divName, 'futsal') !== false) $divSlug = 'futsal';

                        if (!isset($divHashCache[$divSlug])) {
                            $divHashCache[$divSlug] = password_hash($divSlug, PASSWORD_DEFAULT);
                        }

                        $insU = $pdo->prepare("
                            INSERT INTO users (username, email, password, nama_lengkap, role, id_anggota, status_akun)
                            VALUES (:u, :e, :p, :nama, 'anggota', :id_agt, 'Aktif')
                        ");
                        $insU->execute([
                            ':u' => $uName,
                            ':e' => $m['email'] ?: $uName . '@polinela.ac.id',
                            ':p' => $divHashCache[$divSlug],
                            ':nama' => $m['nama_lengkap'],
                            ':id_agt' => $m['id_anggota']
                        ]);
                    }
                }
            } catch (Exception $syncEx) {}
        }

        return $pdo;
    } catch (PDOException $e) {
        // Jika error karena database 'sim_ukm_olahraga' belum ada (SQLSTATE 42000 / 1049)
        if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $initPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4", DB_USER, DB_PASS, $options);
                // Gunakan file migration yang aman (CREATE ... IF NOT EXISTS + INSERT IGNORE, tanpa DROP),
                // BUKAN database.sql, agar tidak pernah menghapus database yang sudah ada.
                $sqlFile = BACKEND_PATH . '/database/migrations/001_create_sim_ukm_olahraga.sql';
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $initPdo->exec($sql);
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                    return $pdo;
                }
            } catch (PDOException $innerEx) {
                die(renderDatabaseErrorPage($innerEx->getMessage()));
            }
        }
        die(renderDatabaseErrorPage($e->getMessage()));
    }
}

/**
 * Tampilan informasi jika MySQL XAMPP belum dinyalakan
 */
function renderDatabaseErrorPage(string $errorMsg): string
{
    $safeError = htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koneksi Database Terputus - UKM Olahraga</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; max-width: 580px; padding: 32px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.4); }
        h2 { margin-top: 0; color: #38bdf8; }
        p { line-height: 1.6; color: #cbd5e1; }
        .code { background: #0f172a; padding: 12px 16px; border-radius: 8px; font-family: monospace; color: #f87171; margin: 16px 0; font-size: 13px; overflow-x: auto; }
        ol { color: #cbd5e1; line-height: 1.7; }
        .btn { display: inline-block; margin-top: 12px; padding: 10px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Koneksi Database MySQL Belum Aktif</h2>
        <p>Sistem Informasi Manajemen UKM Olahraga tidak dapat terhubung ke server MySQL.</p>
        <div class="code">{$safeError}</div>
        <p><strong>Langkah Penyelesaian di XAMPP:</strong></p>
        <ol>
            <li>Buka aplikasi <strong>XAMPP Control Panel</strong>.</li>
            <li>Klik tombol <strong>Start</strong> pada modul <strong>Apache</strong> dan <strong>MySQL</strong>.</li>
            <li>Database <code>sim_ukm_olahraga</code> akan otomatis dibuat dari <code>database/migrations/001_create_sim_ukm_olahraga.sql</code> saat halaman ini dimuat ulang, atau Anda dapat mengimpor file tersebut melalui <strong>phpMyAdmin</strong>.</li>
        </ol>
        <a href="" class="btn">Muat Ulang Halaman</a>
    </div>
</body>
</html>
HTML;
}

// Inisialisasi variabel global $pdo
$pdo = getDBConnection();

// ============================================================================
// FUNGSI HELPER KEAMANAN & UTILITAS (XSS, CSRF, FLASH MESSAGE, UPLOAD FILE)
// ============================================================================

/**
 * Sanitasi output HTML untuk mencegah serangan XSS
 */
function e(?string $string): string
{
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat dan mengambil token CSRF
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF untuk form
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validasi token CSRF pada request POST
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            set_flash('danger', 'Sesi keamanan formulir (CSRF Token) tidak valid atau telah kedaluwarsa. Silakan ulangi kembali.');
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/index.php')));
            exit;
        }
    }
}

/**
 * Menyimpan pesan notifikasi (flash message) ke dalam session
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan notifikasi dari session
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format tanggal ke Bahasa Indonesia (contoh: 10 November 2026)
 */
function format_tanggal(?string $date, bool $cetakHari = false): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $hari = [
        1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
    ];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return $date;
    }
    $tgl = date('j', $timestamp);
    $bln = $bulan[(int)date('n', $timestamp)] ?? '';
    $thn = date('Y', $timestamp);
    if ($cetakHari) {
        $namaHari = $hari[(int)date('N', $timestamp)] ?? '';
        return "{$namaHari}, {$tgl} {$bln} {$thn}";
    }
    return "{$tgl} {$bln} {$thn}";
}

/**
 * Helper validasi dan upload file gambar/dokumen secara aman
 */
function upload_file(array $file, string $subFolder, array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'pdf'], int $maxSizeMB = 3): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => false, 'filename' => null, 'message' => 'Tidak ada file yang dipilih.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'filename' => null, 'message' => 'Terjadi kesalahan saat mengunggah file (Kode: ' . $file['error'] . ').'];
    }

    $maxBytes = $maxSizeMB * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        return ['status' => false, 'filename' => null, 'message' => "Ukuran file maksimal adalah {$maxSizeMB} MB."];
    }

    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return [
            'status'   => false,
            'filename' => null,
            'message'  => 'Format file tidak didukung. Gunakan format: ' . strtoupper(implode(', ', $allowedExts)) . '.'
        ];
    }

    // Validasi MIME Type tambahan
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'image/jpeg', 'image/png', 'image/webp', 'image/svg+xml', 'application/pdf'
    ];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['status' => false, 'filename' => null, 'message' => 'Tipe konten file tidak valid atau rusak.'];
    }

    $targetDir = ROOT_PATH . '/uploads/' . trim($subFolder, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newFilename = $subFolder . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['status' => false, 'filename' => null, 'message' => 'Gagal menyimpan file ke direktori server.'];
    }

    return ['status' => true, 'filename' => $newFilename, 'message' => 'File berhasil diunggah.'];
}

/**
 * Mengecek apakah nomor HP anggota terisi dengan nilai yang valid (bukan kosong atau '-')
 */
function has_valid_no_hp(?string $noHp): bool
{
    $trimmed = trim((string)$noHp);
    if ($trimmed === '' || $trimmed === '-') {
        return false;
    }
    $digits = preg_replace('/[^0-9]/', '', $trimmed);
    return strlen((string)$digits) >= 8;
}

/**
 * Membersihkan, memvalidasi, dan menormalisasi format Nomor HP / WhatsApp Indonesia
 */
function normalize_no_hp(string $raw): array
{
    $trimmed = trim($raw);
    if ($trimmed === '' || $trimmed === '-') {
        return [
            'valid'   => false,
            'value'   => '',
            'message' => 'Nomor HP / WhatsApp wajib diisi dengan nomor yang valid.'
        ];
    }

    $clean = preg_replace('/[\s\-\.\(\)]+/', '', $trimmed);
    if (!preg_match('/^\+?[0-9]{9,15}$/', (string)$clean)) {
        return [
            'valid'   => false,
            'value'   => '',
            'message' => 'Format Nomor HP / WhatsApp tidak valid. Gunakan 9–15 digit angka (contoh: 081234567890).'
        ];
    }

    if (preg_match('/^\+?620?([0-9]{8,13})$/', (string)$clean, $m)) {
        $clean = '0' . $m[1];
    }

    return [
        'valid'   => true,
        'value'   => (string)$clean,
        'message' => ''
    ];
}

/**
 * Menghasilkan URL WhatsApp (wa.me) dari nomor HP yang valid
 */
function format_wa_url(?string $noHp): ?string
{
    if (!has_valid_no_hp($noHp)) {
        return null;
    }
    $digits = preg_replace('/[^0-9]/', '', (string)$noHp);
    if ($digits === '' || $digits === null) {
        return null;
    }
    if (substr($digits, 0, 1) === '0') {
        $digits = '62' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
}

/**
 * Mencatat notifikasi sanksi SPT otomatis ke tabel notifikasi_spt sesuai Pasal 4 Sanksi Anggota
 */
function buat_notifikasi_spt(PDO $pdo, int $idAnggota, ?int $sptLama, ?int $sptBaru, ?string $noSuratLama, ?string $noSuratBaru, ?string $alasanSpt = null): bool
{
    $noLama = trim((string)$noSuratLama);
    $noBaru = trim((string)$noSuratBaru);
    $alasan = trim((string)$alasanSpt);

    if ($idAnggota <= 0 || ($sptLama === $sptBaru && $noLama === $noBaru)) {
        return false;
    }

    $alasanInfo = $alasan !== '' ? ' Dasar: ' . $alasan . '.' : '';
    $suratInfo  = $noBaru !== '' ? ' (No. Surat: ' . $noBaru . ')' : '';

    if ($sptBaru === null) {
        $judul = 'Pencabutan Status Sanksi SPT';
        $pesan = 'Status sanksi SPT Anda telah dicabut (Bebas SPT) oleh Pengurus/Admin UKM Olahraga Politeknik Negeri Lampung.';
    } elseif ($sptBaru === 3) {
        $judul = 'Pemberian SPT 3 / Pemecatan';
        $pesan = 'Pemberitahuan Sanksi Organisasi (Pasal 4): Anda dikenakan SPT 3 / Pemecatan' . $suratInfo . '.' . $alasanInfo . ' Silakan menghubungi Pengurus Inti UKM Olahraga.';
    } elseif ($sptLama === null || $sptBaru < $sptLama) {
        $judul = ($sptLama === null ? 'Pemberian Sanksi SPT ' : 'Penyesuaian Sanksi ke SPT ') . $sptBaru;
        $pesan = 'Pemberitahuan Sanksi Organisasi (Pasal 4): Anda menerima Surat Peringatan Tertulis (SPT ' . $sptBaru . ')' . $suratInfo . '.' . $alasanInfo . ' Harap segera memperbaiki kedisiplinan kehadiran latihan rutin dan program kerja.';
    } elseif ($sptBaru > $sptLama) {
        $judul = 'Peningkatan Sanksi ke SPT ' . $sptBaru;
        $pesan = 'Pemberitahuan Sanksi Organisasi (Pasal 4): Tingkat sanksi Anda meningkat dari SPT ' . $sptLama . ' menjadi SPT ' . $sptBaru . $suratInfo . '.' . $alasanInfo . ' Harap segera berkoordinasi dengan Pengurus dan meningkatkan kedisiplinan.';
    } else {
        $judul = 'Pembaruan No. Surat SPT ' . $sptBaru;
        $pesan = 'Nomor Surat SPT ' . $sptBaru . ' Anda telah diperbarui' . ($noBaru !== '' ? ' menjadi ' . $noBaru : ' (dikosongkan)') . '.';
    }

    try {
        $ins = $pdo->prepare("
            INSERT INTO notifikasi_spt (id_anggota, spt_sebelumnya, spt_baru, no_surat, judul, pesan, is_read)
            VALUES (:id_agt, :spt_lama, :spt_baru, :no_surat, :judul, :pesan, 0)
        ");
        $ins->execute([
            ':id_agt'   => $idAnggota,
            ':spt_lama' => $sptLama,
            ':spt_baru' => $sptBaru,
            ':no_surat' => $noBaru !== '' ? $noBaru : null,
            ':judul'    => $judul,
            ':pesan'    => $pesan,
        ]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Menghitung jumlah notifikasi SPT yang belum dibaca oleh anggota
 */
function hitung_notifikasi_spt_belum_dibaca(PDO $pdo, int $idAnggota): int
{
    if ($idAnggota <= 0) {
        return 0;
    }
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM notifikasi_spt WHERE id_anggota = :id AND is_read = 0");
        $st->execute([':id' => $idAnggota]);
        return (int)$st->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Mengecek apakah anggota memiliki jabatan Pembina (dikecualikan dari absensi)
 */
function is_pembina_anggota(PDO $pdo, int $idAnggota): bool
{
    if ($idAnggota <= 0) {
        return false;
    }
    try {
        $st = $pdo->prepare("
            SELECT COUNT(*)
            FROM anggota a
            JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE a.id_anggota = :id AND LOWER(COALESCE(j.nama_jabatan, '')) = 'pembina'
        ");
        $st->execute([':id' => $idAnggota]);
        return (int)$st->fetchColumn() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Menghitung jumlah anggota aktif UKM Olahraga (tidak termasuk Pembina)
 */
function hitung_anggota_aktif_peserta(PDO $pdo): int
{
    try {
        return (int)$pdo->query("
            SELECT COUNT(*)
            FROM anggota a
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE a.status_keanggotaan = 'Aktif'
              AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
        ")->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Menentukan nomor urut hierarki jabatan kepanitiaan Program Kerja
 */
function urutan_jabatan_panitia(string $jabatan): int
{
    $j = strtolower(trim($jabatan));
    if ($j === '') {
        return 20;
    }
    if (strpos($j, 'wakil') !== false && strpos($j, 'ketua') !== false) {
        return 2;
    }
    if (strpos($j, 'ketua') !== false) {
        return 1;
    }
    if (strpos($j, 'sekretaris') !== false || strpos($j, 'sekertaris') !== false) {
        return 3;
    }
    if (strpos($j, 'bendahara') !== false) {
        return 4;
    }
    if (strpos($j, 'acara') !== false) {
        return 10;
    }
    if (strpos($j, 'kesekretariatan') !== false || strpos($j, 'kestari') !== false) {
        return 11;
    }
    if (strpos($j, 'perlengkapan') !== false || strpos($j, 'perkap') !== false || strpos($j, 'sarpras') !== false) {
        return 12;
    }
    if (strpos($j, 'humas') !== false || strpos($j, 'publikasi') !== false) {
        return 13;
    }
    if (strpos($j, 'pdd') !== false || strpos($j, 'dokumentasi') !== false || strpos($j, 'dekorasi') !== false) {
        return 14;
    }
    if (strpos($j, 'konsumsi') !== false) {
        return 15;
    }
    if (strpos($j, 'keamanan') !== false || strpos($j, 'p3k') !== false || strpos($j, 'medis') !== false || strpos($j, 'kesehatan') !== false) {
        return 16;
    }
    return 20;
}

/**
 * Mengubah string nominal Rupiah (misal "Rp 1.500.000") menjadi integer
 */
function parse_rupiah($raw): int
{
    $digits = preg_replace('/[^0-9]/', '', (string)($raw ?? ''));
    return $digits === '' ? 0 : (int)$digits;
}

/**
 * Memformat angka menjadi string Rupiah rapi (misal "Rp 1.500.000")
 */
function format_rupiah($nominal): string
{
    $angka = (int)($nominal ?? 0);
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Mengubah teks volume fleksibel (misal "115", "0, 5", "1/4", "1, 1/4", "1 1/2") menjadi angka desimal
 */
function parse_volume_numeric($raw): float
{
    $s = trim((string)($raw ?? ''));
    if ($s === '') {
        return 0.0;
    }
    $s = preg_replace('/\s+/', ' ', $s);

    // Format campuran: "1, 1/4", "1 1/4", "1,1/4"
    if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:,|\s)\s*(\d+)\s*\/\s*(\d+)$/', $s, $m)) {
        $whole = (float)str_replace(',', '.', $m[1]);
        $num   = (float)$m[2];
        $den   = (float)$m[3];
        return $den > 0 ? ($whole + ($num / $den)) : $whole;
    }

    // Format pecahan: "1/4", "1 / 2"
    if (preg_match('/^(\d+(?:\s*[.,]\s*\d+)?)\s*\/\s*(\d+(?:\s*[.,]\s*\d+)?)$/', $s, $m)) {
        $num = (float)str_replace(',', '.', preg_replace('/\s+/', '', $m[1]));
        $den = (float)str_replace(',', '.', preg_replace('/\s+/', '', $m[2]));
        return $den > 0 ? ($num / $den) : 0.0;
    }

    // Format desimal / angka biasa (dukung spasi setelah koma/titik: "0, 5", "1,14", "2.5")
    $norm = str_replace(',', '.', preg_replace('/\s*([.,])\s*/', '$1', $s));
    if (is_numeric($norm)) {
        return max(0.0, (float)$norm);
    }

    return 0.0;
}

/**
 * Memformat teks kolom Acara Rangkaian Kegiatan agar baris berawalan '-', '*', atau '•' tampil sebagai bullet list rapi.
 */
function format_acara_rangkaian_html($raw): string
{
    $lines = preg_split('/\r\n|\r|\n/', (string)($raw ?? ''));
    if (!$lines) {
        return '-';
    }

    $html = '';
    $inList = false;
    $hasContent = false;

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            continue;
        }
        $hasContent = true;

        if (preg_match('/^\s*(?:[-*]|•)\s*(.+)$/u', $line, $m)) {
            $itemText = trim($m[1]);
            if ($itemText === '') {
                continue;
            }
            if (!$inList) {
                $html .= '<ul style="margin:3px 0 3px 18px;padding:0;list-style-type:disc;">';
                $inList = true;
            }
            $html .= '<li>' . e($itemText) . '</li>';
        } else {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            $html .= '<div>' . e($trimmed) . '</div>';
        }
    }

    if ($inList) {
        $html .= '</ul>';
    }

    return $hasContent ? $html : '-';
}

/**
 * Menghitung rowspan otomatis untuk kolom Hari/Tanggal, Tempat, dan Keterangan pada tabel Rangkaian Kegiatan.
 * Nilai > 0 menandakan jumlah rowspan; 0 menandakan sel tertutup oleh sel di atasnya.
 */
function hitung_rowspan_rangkaian(array $rows): array
{
    $n = count($rows);
    if ($n === 0) {
        return [];
    }

    $spans = [];
    $hari = [];
    $tempat = [];
    $ket = [];

    for ($i = 0; $i < $n; $i++) {
        $hari[$i]   = trim((string)($rows[$i]['hari_tanggal'] ?? ''));
        $tempat[$i] = trim((string)($rows[$i]['tempat'] ?? ''));
        $ket[$i]    = trim((string)($rows[$i]['keterangan'] ?? ''));
        $spans[$i]  = ['hari' => 1, 'tempat' => 1, 'ket' => 1];
    }

    // Merge consecutive non-empty Hari/Tanggal
    $i = 0;
    while ($i < $n) {
        if ($hari[$i] !== '') {
            $len = 1;
            while ($i + $len < $n && $hari[$i + $len] === $hari[$i]) {
                $spans[$i + $len]['hari'] = 0;
                $len++;
            }
            $spans[$i]['hari'] = $len;
            $i += $len;
        } else {
            $i++;
        }
    }

    // Merge consecutive non-empty Tempat within the same Hari/Tanggal group
    $i = 0;
    while ($i < $n) {
        if ($tempat[$i] !== '') {
            $len = 1;
            while ($i + $len < $n && $hari[$i + $len] === $hari[$i] && $tempat[$i + $len] === $tempat[$i]) {
                $spans[$i + $len]['tempat'] = 0;
                $len++;
            }
            $spans[$i]['tempat'] = $len;
            $i += $len;
        } else {
            $i++;
        }
    }

    // Merge consecutive non-empty Keterangan within the same Hari/Tanggal AND Tempat group
    $i = 0;
    while ($i < $n) {
        if ($ket[$i] !== '') {
            $len = 1;
            while ($i + $len < $n && $hari[$i + $len] === $hari[$i] && $tempat[$i + $len] === $tempat[$i] && $ket[$i + $len] === $ket[$i]) {
                $spans[$i + $len]['ket'] = 0;
                $len++;
            }
            $spans[$i]['ket'] = $len;
            $i += $len;
        } else {
            $i++;
        }
    }

    return $spans;
}

/**
 * Menghasilkan URL aset statis dengan query versi berbasis filemtime agar caching browser efisien
 */
function asset_url(string $relativePath): string
{
    $cleanRel = ltrim($relativePath, '/');
    $baseUrl  = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '';
    $absFile  = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
    $ver      = is_file($absFile) ? (int)filemtime($absFile) : 1;
    return $baseUrl . '/' . $cleanRel . '?v=' . $ver;
}

