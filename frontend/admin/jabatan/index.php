<?php
/**
 * Manajemen Jabatan & Lembar Struktural per Periode Kepengurusan
 * (CRUD Jabatan, Arsip Lembar Struktural per Periode, & Manajemen Pemegang Jabatan)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Struktur Jabatan';
$activeMenu = 'jabatan';

/**
 * Validasi input master jabatan (wajib isi, maks 100 karakter, level 1-50, anti duplikat).
 */
function validasiInputJabatan(PDO $pdo, string $nama, $levelRaw, int $excludeId = 0): ?string
{
    if ($nama === '') {
        return 'Nama jabatan wajib diisi.';
    }
    if (mb_strlen($nama, 'UTF-8') > 100) {
        return 'Nama jabatan maksimal 100 karakter.';
    }

    $level = filter_var($levelRaw, FILTER_VALIDATE_INT);
    if ($level === false || $level < 1 || $level > 50) {
        return 'Urutan level hierarki harus berupa angka antara 1 sampai 50.';
    }

    if ($excludeId > 0) {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM jabatan WHERE LOWER(nama_jabatan) = LOWER(:n) AND id_jabatan <> :id");
        $cek->execute([':n' => $nama, ':id' => $excludeId]);
    } else {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM jabatan WHERE LOWER(nama_jabatan) = LOWER(:n)");
        $cek->execute([':n' => $nama]);
    }

    if ((int)$cek->fetchColumn() > 0) {
        return 'Nama jabatan "' . $nama . '" sudah terdaftar.';
    }

    return null;
}

/**
 * Menyinkronkan kolom anggota.id_jabatan dan session agar mengikuti lembar struktural periode aktif.
 */
function sinkronJabatanAktifKeAnggota(PDO $pdo, int $idPeriodeAktif): void
{
    $pdo->exec("UPDATE anggota SET id_jabatan = NULL");
    $stSync = $pdo->prepare("
        UPDATE anggota a
        INNER JOIN struktur_jabatan_periode s
            ON a.id_anggota = s.id_anggota AND s.id_periode = :id_per
        SET a.id_jabatan = s.id_jabatan
    ");
    $stSync->execute([':id_per' => $idPeriodeAktif]);

    if (!empty($_SESSION['id_anggota'])) {
        $stSess = $pdo->prepare("
            SELECT j.nama_jabatan
            FROM anggota a
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE a.id_anggota = :id_agt
            LIMIT 1
        ");
        $stSess->execute([':id_agt' => (int)$_SESSION['id_anggota']]);
        $namaJabSess = $stSess->fetchColumn();
        $_SESSION['nama_jabatan'] = $namaJabSess ?: 'Administrator';
    }
}

/**
 * Ambil data periode target dari POST atau fallback ke periode aktif saat ini.
 */
function resolvePeriodePost(PDO $pdo, int $idPeriodeInput): ?array
{
    if ($idPeriodeInput > 0) {
        $st = $pdo->prepare("SELECT * FROM periode_kepengurusan WHERE id_periode = :id LIMIT 1");
        $st->execute([':id' => $idPeriodeInput]);
        $row = $st->fetch();
        return $row ?: null;
    }

    $st = $pdo->query("SELECT * FROM periode_kepengurusan ORDER BY (status = 'Aktif') DESC, tahun_mulai DESC, id_periode DESC LIMIT 1");
    $row = $st ? $st->fetch() : false;
    return $row ?: null;
}

/**
 * Helper redirect PRG sambil mempertahankan parameter periode aktif/terpilih.
 */
function redirectJabatan(int $idPeriode = 0, array $extra = []): void
{
    $params = [];
    if ($idPeriode > 0) {
        $params['periode'] = $idPeriode;
    }
    foreach ($extra as $k => $v) {
        if ($v !== null && $v !== '') {
            $params[$k] = $v;
        }
    }
    $url = 'index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action        = $_POST['action'] ?? '';
    $idPeriodePost = (int)($_POST['id_periode'] ?? 0);

    // ------------------------------------------------------------------------
    // 1. MANAJEMEN PERIODE / LEMBAR STRUKTURAL BARU
    // ------------------------------------------------------------------------
    if ($action === 'create_periode') {
        $namaPeriode  = trim((string)($_POST['nama_periode'] ?? ''));
        $angkatan     = trim((string)($_POST['angkatan'] ?? ''));
        $tmRaw        = $_POST['tahun_mulai'] ?? '';
        $tsRaw        = $_POST['tahun_selesai'] ?? '';
        $deskripsi    = trim((string)($_POST['deskripsi'] ?? ''));
        $jadikanAktif = isset($_POST['jadikan_aktif']) && $_POST['jadikan_aktif'] === '1';

        if ($namaPeriode === '') {
            set_flash('danger', 'Nama periode kepengurusan wajib diisi.');
            redirectJabatan($idPeriodePost);
        }
        if (mb_strlen($namaPeriode, 'UTF-8') > 150) {
            set_flash('danger', 'Nama periode kepengurusan maksimal 150 karakter.');
            redirectJabatan($idPeriodePost);
        }
        if ($angkatan === '' || mb_strlen($angkatan, 'UTF-8') > 20) {
            set_flash('danger', 'Angkatan kepengurusan wajib diisi (maksimal 20 karakter).');
            redirectJabatan($idPeriodePost);
        }

        $tahunMulai   = filter_var($tmRaw, FILTER_VALIDATE_INT);
        $tahunSelesai = filter_var($tsRaw, FILTER_VALIDATE_INT);
        if ($tahunMulai === false || $tahunSelesai === false || $tahunMulai < 2000 || $tahunSelesai > 2100 || $tahunSelesai < $tahunMulai) {
            set_flash('danger', 'Tahun mulai dan tahun selesai harus valid (2000 - 2100) serta tahun selesai >= tahun mulai.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM periode_kepengurusan WHERE LOWER(nama_periode) = LOWER(:n)");
            $cek->execute([':n' => $namaPeriode]);
            if ((int)$cek->fetchColumn() > 0) {
                set_flash('danger', 'Nama periode "' . $namaPeriode . '" sudah ada. Gunakan nama lain.');
                redirectJabatan($idPeriodePost);
            }

            $pdo->beginTransaction();
            if ($jadikanAktif) {
                $pdo->exec("UPDATE periode_kepengurusan SET status = 'Selesai' WHERE status = 'Aktif'");
            }

            $ins = $pdo->prepare("
                INSERT INTO periode_kepengurusan (nama_periode, angkatan, tahun_mulai, tahun_selesai, status, deskripsi)
                VALUES (:n, :a, :tm, :ts, :st, :d)
            ");
            $ins->execute([
                ':n'  => $namaPeriode,
                ':a'  => $angkatan,
                ':tm' => (int)$tahunMulai,
                ':ts' => (int)$tahunSelesai,
                ':st' => $jadikanAktif ? 'Aktif' : 'Selesai',
                ':d'  => $deskripsi,
            ]);
            $newPeriodeId = (int)$pdo->lastInsertId();

            if ($jadikanAktif) {
                sinkronJabatanAktifKeAnggota($pdo, $newPeriodeId);
            }
            $pdo->commit();

            $pesan = 'Lembar struktural baru "' . $namaPeriode . '" berhasil dibuat.';
            if ($jadikanAktif) {
                $pesan .= ' Periode ini sekarang aktif dan struktur periode sebelumnya tetap tersimpan sebagai arsip.';
            }
            set_flash('success', $pesan);
            redirectJabatan($newPeriodeId);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal membuat lembar periode baru karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost);
        }
    }

    if ($action === 'activate_periode') {
        if ($idPeriodePost <= 0) {
            set_flash('danger', 'ID periode tidak valid.');
            redirectJabatan();
        }

        try {
            $st = $pdo->prepare("SELECT * FROM periode_kepengurusan WHERE id_periode = :id");
            $st->execute([':id' => $idPeriodePost]);
            $per = $st->fetch();

            if (!$per) {
                set_flash('danger', 'Data periode kepengurusan tidak ditemukan.');
                redirectJabatan();
            }

            $pdo->beginTransaction();
            $stOther = $pdo->prepare("UPDATE periode_kepengurusan SET status = 'Selesai' WHERE id_periode <> :id");
            $stOther->execute([':id' => $idPeriodePost]);

            $stAkt = $pdo->prepare("UPDATE periode_kepengurusan SET status = 'Aktif' WHERE id_periode = :id");
            $stAkt->execute([':id' => $idPeriodePost]);

            sinkronJabatanAktifKeAnggota($pdo, $idPeriodePost);
            $pdo->commit();

            set_flash('success', 'Periode "' . $per['nama_periode'] . '" berhasil diaktifkan. Struktur anggota telah disinkronkan.');
            redirectJabatan($idPeriodePost);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mengaktifkan periode karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost);
        }
    }

    if ($action === 'delete_periode') {
        if ($idPeriodePost <= 0) {
            set_flash('danger', 'ID periode tidak valid.');
            redirectJabatan();
        }

        try {
            $st = $pdo->prepare("SELECT * FROM periode_kepengurusan WHERE id_periode = :id");
            $st->execute([':id' => $idPeriodePost]);
            $per = $st->fetch();

            if (!$per) {
                set_flash('danger', 'Data periode tidak ditemukan.');
                redirectJabatan();
            }

            $totalPer = (int)$pdo->query("SELECT COUNT(*) FROM periode_kepengurusan")->fetchColumn();
            if ($totalPer <= 1) {
                set_flash('danger', 'Tidak dapat menghapus satu-satunya periode kepengurusan yang tersedia.');
                redirectJabatan($idPeriodePost);
            }

            if ($per['status'] === 'Aktif') {
                set_flash('danger', 'Periode yang sedang Aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.');
                redirectJabatan($idPeriodePost);
            }

            $stStr = $pdo->prepare("SELECT COUNT(*) FROM struktur_jabatan_periode WHERE id_periode = :id");
            $stStr->execute([':id' => $idPeriodePost]);
            $jmlPemegang = (int)$stStr->fetchColumn();
            if ($jmlPemegang > 0) {
                set_flash('danger', 'Periode "' . $per['nama_periode'] . '" tidak dapat dihapus karena masih menyimpan arsip ' . $jmlPemegang . ' pemegang jabatan.');
                redirectJabatan($idPeriodePost);
            }

            $stProg = $pdo->prepare("SELECT COUNT(*) FROM program_kerja WHERE id_periode = :id");
            $stProg->execute([':id' => $idPeriodePost]);
            $jmlProker = (int)$stProg->fetchColumn();
            if ($jmlProker > 0) {
                set_flash('danger', 'Periode "' . $per['nama_periode'] . '" tidak dapat dihapus karena masih memiliki ' . $jmlProker . ' program kerja.');
                redirectJabatan($idPeriodePost);
            }

            $del = $pdo->prepare("DELETE FROM periode_kepengurusan WHERE id_periode = :id");
            $del->execute([':id' => $idPeriodePost]);

            set_flash('success', 'Lembar periode "' . $per['nama_periode'] . '" berhasil dihapus.');
            redirectJabatan();
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menghapus periode karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost);
        }
    }

    // ------------------------------------------------------------------------
    // 2. CRUD MASTER JABATAN
    // ------------------------------------------------------------------------
    if ($action === 'create') {
        $nama     = trim((string)($_POST['nama_jabatan'] ?? ''));
        $levelRaw = $_POST['level_urutan'] ?? '';
        $desk     = trim((string)($_POST['deskripsi'] ?? ''));

        try {
            $err = validasiInputJabatan($pdo, $nama, $levelRaw);
            if ($err !== null) {
                set_flash('danger', $err);
            } else {
                $stmt = $pdo->prepare("INSERT INTO jabatan (nama_jabatan, level_urutan, deskripsi) VALUES (:n, :l, :d)");
                $stmt->execute([':n' => $nama, ':l' => (int)$levelRaw, ':d' => $desk]);
                set_flash('success', 'Jabatan "' . $nama . '" berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menambahkan jabatan karena kesalahan database. Silakan coba lagi.');
        }
        redirectJabatan($idPeriodePost);
    }

    if ($action === 'update') {
        $id       = (int)($_POST['id_jabatan'] ?? 0);
        $nama     = trim((string)($_POST['nama_jabatan'] ?? ''));
        $levelRaw = $_POST['level_urutan'] ?? '';
        $desk     = trim((string)($_POST['deskripsi'] ?? ''));

        if ($id <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $stAda = $pdo->prepare("SELECT id_jabatan, nama_jabatan FROM jabatan WHERE id_jabatan = :id");
            $stAda->execute([':id' => $id]);
            $jabatanAda = $stAda->fetch();

            if (!$jabatanAda) {
                set_flash('danger', 'Data jabatan yang akan diubah tidak ditemukan.');
                redirectJabatan($idPeriodePost);
            }

            $err = validasiInputJabatan($pdo, $nama, $levelRaw, $id);
            if ($err !== null) {
                set_flash('danger', $err);
                redirectJabatan($idPeriodePost, ['edit' => $id]);
            }

            $stmt = $pdo->prepare("UPDATE jabatan SET nama_jabatan = :n, level_urutan = :l, deskripsi = :d WHERE id_jabatan = :id");
            $stmt->execute([':n' => $nama, ':l' => (int)$levelRaw, ':d' => $desk, ':id' => $id]);

            if (!empty($_SESSION['id_anggota'])) {
                $stSess = $pdo->prepare("SELECT id_jabatan FROM anggota WHERE id_anggota = :id_agt LIMIT 1");
                $stSess->execute([':id_agt' => (int)$_SESSION['id_anggota']]);
                if ((int)$stSess->fetchColumn() === $id) {
                    $_SESSION['nama_jabatan'] = $nama;
                }
            }

            set_flash('success', 'Data jabatan berhasil diperbarui menjadi "' . $nama . '".');
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal memperbarui jabatan karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost, ['edit' => $id]);
        }
        redirectJabatan($idPeriodePost);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_jabatan'] ?? 0);
        if ($id <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $stAda = $pdo->prepare("SELECT id_jabatan, nama_jabatan FROM jabatan WHERE id_jabatan = :id");
            $stAda->execute([':id' => $id]);
            $jabatanAda = $stAda->fetch();

            if (!$jabatanAda) {
                set_flash('danger', 'Data jabatan tidak ditemukan atau sudah dihapus.');
                redirectJabatan($idPeriodePost);
            }

            $stStruktur = $pdo->prepare("SELECT COUNT(*) FROM struktur_jabatan_periode WHERE id_jabatan = :id");
            $stStruktur->execute([':id' => $id]);
            $jumlahArsip = (int)$stStruktur->fetchColumn();

            $stAnggota = $pdo->prepare("SELECT COUNT(*) FROM anggota WHERE id_jabatan = :id");
            $stAnggota->execute([':id' => $id]);
            $jumlahAnggota = (int)$stAnggota->fetchColumn();

            $totalTerpakai = max($jumlahArsip, $jumlahAnggota);
            if ($totalTerpakai > 0) {
                set_flash(
                    'danger',
                    'Jabatan "' . $jabatanAda['nama_jabatan'] . '" tidak dapat dihapus karena masih digunakan pada ' . $totalTerpakai . ' catatan pemegang jabatan (aktif/arsip periode) agar riwayat struktur lama tetap terjaga.'
                );
                redirectJabatan($idPeriodePost);
            }

            $del = $pdo->prepare("DELETE FROM jabatan WHERE id_jabatan = :id");
            $del->execute([':id' => $id]);
            set_flash('success', 'Jabatan "' . $jabatanAda['nama_jabatan'] . '" berhasil dihapus.');
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                set_flash('danger', 'Jabatan tidak dapat dihapus karena masih terhubung dengan data lain atau arsip periode.');
            } else {
                set_flash('danger', 'Gagal menghapus jabatan karena kesalahan database. Silakan coba lagi.');
            }
        }
        redirectJabatan($idPeriodePost);
    }

    // ------------------------------------------------------------------------
    // 3. MANAJEMEN PEMEGANG JABATAN PER PERIODE
    // ------------------------------------------------------------------------
    if ($action === 'add_holder') {
        $idJabatan = (int)($_POST['id_jabatan'] ?? 0);
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);

        if ($idJabatan <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $periodeTarget = resolvePeriodePost($pdo, $idPeriodePost);
            if (!$periodeTarget) {
                set_flash('danger', 'Periode kepengurusan tidak ditemukan.');
                redirectJabatan();
            }
            $idPeriodeTarget = (int)$periodeTarget['id_periode'];

            if ($idAnggota <= 0) {
                set_flash('danger', 'Silakan pilih anggota yang akan ditambahkan.');
                redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
            }

            $stJab = $pdo->prepare("SELECT id_jabatan, nama_jabatan FROM jabatan WHERE id_jabatan = :id");
            $stJab->execute([':id' => $idJabatan]);
            $jabatan = $stJab->fetch();

            if (!$jabatan) {
                set_flash('danger', 'Data jabatan tidak ditemukan.');
                redirectJabatan($idPeriodeTarget);
            }

            $stAgt = $pdo->prepare("SELECT id_anggota, nama_lengkap FROM anggota WHERE id_anggota = :id");
            $stAgt->execute([':id' => $idAnggota]);
            $anggota = $stAgt->fetch();

            if (!$anggota) {
                set_flash('danger', 'Data anggota tidak ditemukan.');
                redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
            }

            $stCekPer = $pdo->prepare("SELECT id_jabatan FROM struktur_jabatan_periode WHERE id_periode = :p AND id_anggota = :a");
            $stCekPer->execute([':p' => $idPeriodeTarget, ':a' => $idAnggota]);
            $jabLamaDiPeriode = $stCekPer->fetchColumn();

            if ($jabLamaDiPeriode !== false && (int)$jabLamaDiPeriode === $idJabatan) {
                set_flash('warning', 'Anggota "' . $anggota['nama_lengkap'] . '" sudah terdaftar pada jabatan ini di periode "' . $periodeTarget['nama_periode'] . '".');
                redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
            }

            $pdo->beginTransaction();
            $insStr = $pdo->prepare("
                INSERT INTO struktur_jabatan_periode (id_periode, id_jabatan, id_anggota)
                VALUES (:p, :j, :a)
                ON DUPLICATE KEY UPDATE id_jabatan = VALUES(id_jabatan)
            ");
            $insStr->execute([':p' => $idPeriodeTarget, ':j' => $idJabatan, ':a' => $idAnggota]);

            if ($periodeTarget['status'] === 'Aktif') {
                $updAgt = $pdo->prepare("UPDATE anggota SET id_jabatan = :j WHERE id_anggota = :a");
                $updAgt->execute([':j' => $idJabatan, ':a' => $idAnggota]);

                if (!empty($_SESSION['id_anggota']) && (int)$_SESSION['id_anggota'] === $idAnggota) {
                    $_SESSION['nama_jabatan'] = $jabatan['nama_jabatan'];
                }
            }
            $pdo->commit();

            set_flash('success', 'Anggota "' . $anggota['nama_lengkap'] . '" berhasil ditambahkan sebagai pemegang jabatan "' . $jabatan['nama_jabatan'] . '" (' . $periodeTarget['nama_periode'] . ').');
            redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menambahkan pemegang jabatan karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
        }
    }

    if ($action === 'bulk_add_holder') {
        $idJabatan         = (int)($_POST['id_jabatan'] ?? 0);
        $angkatanRaw       = trim((string)($_POST['angkatan'] ?? ''));
        $idDivisi          = (int)($_POST['id_divisi'] ?? 0);
        $statusFilter      = ($_POST['status_keanggotaan'] ?? 'Aktif') === 'Semua' ? 'Semua' : 'Aktif';
        $hanyaTanpaJabatan = isset($_POST['hanya_tanpa_jabatan']) && $_POST['hanya_tanpa_jabatan'] === '1';

        if ($idJabatan <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $periodeTarget = resolvePeriodePost($pdo, $idPeriodePost);
            if (!$periodeTarget) {
                set_flash('danger', 'Periode kepengurusan tidak ditemukan.');
                redirectJabatan();
            }
            $idPeriodeTarget = (int)$periodeTarget['id_periode'];

            if ($angkatanRaw !== '') {
                $angkatanValid = filter_var($angkatanRaw, FILTER_VALIDATE_INT);
                if ($angkatanValid === false || $angkatanValid < 2000 || $angkatanValid > 2100) {
                    set_flash('danger', 'Angkatan tidak valid.');
                    redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
                }
            }

            $stJab = $pdo->prepare("SELECT id_jabatan, nama_jabatan FROM jabatan WHERE id_jabatan = :id");
            $stJab->execute([':id' => $idJabatan]);
            $jabatan = $stJab->fetch();

            if (!$jabatan) {
                set_flash('danger', 'Data jabatan tidak ditemukan.');
                redirectJabatan($idPeriodeTarget);
            }

            $where  = [];
            $params = [':p_join' => $idPeriodeTarget];

            if ($hanyaTanpaJabatan) {
                $where[] = 's.id_jabatan IS NULL';
            } else {
                $where[] = '(s.id_jabatan IS NULL OR s.id_jabatan <> :id_jab_chk)';
                $params[':id_jab_chk'] = $idJabatan;
            }

            if ($angkatanRaw !== '') {
                $where[] = 'a.angkatan = :angk';
                $params[':angk'] = (int)$angkatanRaw;
            }

            if ($idDivisi > 0) {
                $where[] = 'a.id_divisi = :div';
                $params[':div'] = $idDivisi;
            }

            if ($statusFilter === 'Aktif') {
                $where[] = "a.status_keanggotaan = 'Aktif'";
            }

            $fromWhereSql = "
                FROM anggota a
                LEFT JOIN struktur_jabatan_periode s
                    ON s.id_anggota = a.id_anggota AND s.id_periode = :p_join
                WHERE " . implode(' AND ', $where);

            $pdo->beginTransaction();
            $stCount = $pdo->prepare("SELECT COUNT(*) " . $fromWhereSql);
            $stCount->execute($params);
            $jumlahDitambah = (int)$stCount->fetchColumn();

            if ($jumlahDitambah > 0) {
                $insBulk = $pdo->prepare("
                    INSERT INTO struktur_jabatan_periode (id_periode, id_jabatan, id_anggota)
                    SELECT :p_ins, :j_ins, a.id_anggota
                    " . $fromWhereSql . "
                    ON DUPLICATE KEY UPDATE id_jabatan = VALUES(id_jabatan)
                ");
                $insParams = array_merge([
                    ':p_ins' => $idPeriodeTarget,
                    ':j_ins' => $idJabatan,
                ], $params);
                $insBulk->execute($insParams);

                if ($periodeTarget['status'] === 'Aktif') {
                    sinkronJabatanAktifKeAnggota($pdo, $idPeriodeTarget);
                }
            }
            $pdo->commit();

            if ($jumlahDitambah > 0) {
                set_flash('success', $jumlahDitambah . ' anggota berhasil ditambahkan sekaligus ke jabatan "' . $jabatan['nama_jabatan'] . '" (' . $periodeTarget['nama_periode'] . ').');
            } else {
                set_flash('warning', 'Tidak ada anggota yang memenuhi kriteria filter untuk ditambahkan ke jabatan "' . $jabatan['nama_jabatan'] . '".');
            }
            redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menambahkan anggota sekaligus karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
        }
    }

    if ($action === 'edit_holder') {
        $idJabatan   = (int)($_POST['id_jabatan'] ?? 0);
        $idAnggota   = (int)($_POST['id_anggota'] ?? 0);
        $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
        $idDivisi    = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
        $angkatanRaw = $_POST['angkatan'] ?? '';

        if ($idJabatan <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }
        if ($idAnggota <= 0) {
            set_flash('danger', 'ID anggota tidak valid.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
        }

        if ($namaLengkap === '') {
            set_flash('danger', 'Nama pemegang jabatan wajib diisi.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan, 'edit_holder' => $idAnggota]);
        }
        if (mb_strlen($namaLengkap, 'UTF-8') > 120) {
            set_flash('danger', 'Nama pemegang jabatan maksimal 120 karakter.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan, 'edit_holder' => $idAnggota]);
        }

        $angkatan = filter_var($angkatanRaw, FILTER_VALIDATE_INT);
        if ($angkatan === false || $angkatan < 2000 || $angkatan > 2100) {
            set_flash('danger', 'Angkatan harus berupa tahun yang valid.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan, 'edit_holder' => $idAnggota]);
        }

        try {
            $stAgt = $pdo->prepare("SELECT id_anggota FROM anggota WHERE id_anggota = :id");
            $stAgt->execute([':id' => $idAnggota]);
            if (!$stAgt->fetch()) {
                set_flash('danger', 'Data pemegang jabatan tidak ditemukan.');
                redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
            }

            if ($idDivisi !== null) {
                $stDiv = $pdo->prepare("SELECT COUNT(*) FROM divisi WHERE id_divisi = :id");
                $stDiv->execute([':id' => $idDivisi]);
                if ((int)$stDiv->fetchColumn() === 0) {
                    set_flash('danger', 'Divisi yang dipilih tidak valid.');
                    redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan, 'edit_holder' => $idAnggota]);
                }
            }

            $pdo->beginTransaction();
            $updAgt = $pdo->prepare("UPDATE anggota SET nama_lengkap = :nama, id_divisi = :div, angkatan = :angk WHERE id_anggota = :id");
            $updAgt->execute([
                ':nama' => $namaLengkap,
                ':div'  => $idDivisi,
                ':angk' => (int)$angkatan,
                ':id'   => $idAnggota,
            ]);

            $updUsr = $pdo->prepare("UPDATE users SET nama_lengkap = :nama WHERE id_anggota = :id");
            $updUsr->execute([':nama' => $namaLengkap, ':id' => $idAnggota]);
            $pdo->commit();

            if (!empty($_SESSION['id_anggota']) && (int)$_SESSION['id_anggota'] === $idAnggota) {
                $_SESSION['nama_lengkap'] = $namaLengkap;
            }

            set_flash('success', 'Data pemegang jabatan berhasil diperbarui menjadi "' . $namaLengkap . '".');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal memperbarui data pemegang jabatan karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan, 'edit_holder' => $idAnggota]);
        }
    }

    if ($action === 'remove_holder') {
        $idJabatan = (int)($_POST['id_jabatan'] ?? 0);
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);

        if ($idJabatan <= 0) {
            set_flash('danger', 'ID jabatan tidak valid.');
            redirectJabatan($idPeriodePost);
        }

        try {
            $periodeTarget = resolvePeriodePost($pdo, $idPeriodePost);
            if (!$periodeTarget) {
                set_flash('danger', 'Periode kepengurusan tidak ditemukan.');
                redirectJabatan();
            }
            $idPeriodeTarget = (int)$periodeTarget['id_periode'];

            if ($idAnggota <= 0) {
                set_flash('danger', 'ID anggota tidak valid.');
                redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
            }

            $stJab = $pdo->prepare("SELECT id_jabatan, nama_jabatan FROM jabatan WHERE id_jabatan = :id");
            $stJab->execute([':id' => $idJabatan]);
            $jabatan = $stJab->fetch();

            if (!$jabatan) {
                set_flash('danger', 'Data jabatan tidak ditemukan.');
                redirectJabatan($idPeriodeTarget);
            }

            $stAgt = $pdo->prepare("
                SELECT a.id_anggota, a.nama_lengkap, s.id_struktur
                FROM anggota a
                INNER JOIN struktur_jabatan_periode s
                    ON s.id_anggota = a.id_anggota AND s.id_periode = :p AND s.id_jabatan = :j
                WHERE a.id_anggota = :a
            ");
            $stAgt->execute([':p' => $idPeriodeTarget, ':j' => $idJabatan, ':a' => $idAnggota]);
            $anggota = $stAgt->fetch();

            if (!$anggota) {
                set_flash('danger', 'Data pemegang jabatan tidak ditemukan pada jabatan dan periode ini.');
                redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
            }

            $pdo->beginTransaction();
            $delStr = $pdo->prepare("DELETE FROM struktur_jabatan_periode WHERE id_periode = :p AND id_jabatan = :j AND id_anggota = :a");
            $delStr->execute([':p' => $idPeriodeTarget, ':j' => $idJabatan, ':a' => $idAnggota]);

            if ($periodeTarget['status'] === 'Aktif') {
                $updAgt = $pdo->prepare("UPDATE anggota SET id_jabatan = NULL WHERE id_anggota = :a AND id_jabatan = :j");
                $updAgt->execute([':a' => $idAnggota, ':j' => $idJabatan]);

                if (!empty($_SESSION['id_anggota']) && (int)$_SESSION['id_anggota'] === $idAnggota) {
                    $_SESSION['nama_jabatan'] = 'Administrator';
                }
            }
            $pdo->commit();

            set_flash('success', '"' . $anggota['nama_lengkap'] . '" berhasil dihapus dari pemegang jabatan "' . $jabatan['nama_jabatan'] . '" (' . $periodeTarget['nama_periode'] . ').');
            redirectJabatan($idPeriodeTarget, ['lihat_anggota' => $idJabatan]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menghapus pemegang jabatan karena kesalahan database. Silakan coba lagi.');
            redirectJabatan($idPeriodePost, ['lihat_anggota' => $idJabatan]);
        }
    }

    set_flash('warning', 'Aksi tidak dikenali.');
    redirectJabatan($idPeriodePost);
}

// ============================================================================
// LOAD DATA PERIODE & LEMBAR STRUKTURAL TERPILIH
// ============================================================================
try {
    $periodeList = $pdo->query("
        SELECT p.*,
               (SELECT COUNT(*) FROM struktur_jabatan_periode s WHERE s.id_periode = p.id_periode) AS total_pemegang
        FROM periode_kepengurusan p
        ORDER BY (p.status = 'Aktif') DESC, p.tahun_mulai DESC, p.id_periode DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $periodeList = [];
}

$selectedPeriode = null;
$reqPeriodeId    = (int)($_GET['periode'] ?? 0);
if ($reqPeriodeId > 0) {
    foreach ($periodeList as $perItem) {
        if ((int)$perItem['id_periode'] === $reqPeriodeId) {
            $selectedPeriode = $perItem;
            break;
        }
    }
}
if (!$selectedPeriode && !empty($periodeList)) {
    foreach ($periodeList as $perItem) {
        if ($perItem['status'] === 'Aktif') {
            $selectedPeriode = $perItem;
            break;
        }
    }
    if (!$selectedPeriode) {
        $selectedPeriode = $periodeList[0];
    }
}
$selectedPeriodeId = (int)($selectedPeriode['id_periode'] ?? 0);
$isSelectedAktif   = ($selectedPeriode['status'] ?? '') === 'Aktif';

$editRow = null;
if (!empty($_GET['edit'])) {
    try {
        $st = $pdo->prepare("SELECT * FROM jabatan WHERE id_jabatan = :id");
        $st->execute([':id' => (int)$_GET['edit']]);
        $editRow = $st->fetch();
    } catch (PDOException $e) {
        $editRow = null;
    }
    if (!$editRow) {
        set_flash('warning', 'Data jabatan yang diminta untuk diedit tidak ditemukan.');
        redirectJabatan($selectedPeriodeId);
    }
}

$viewJabatan     = null;
$anggotaJabatan  = [];
$kandidatAnggota = [];
$divisiList      = [];
$angkatanList    = [];
$editHolder      = null;

if (!empty($_GET['lihat_anggota'])) {
    try {
        $idJ = (int)$_GET['lihat_anggota'];
        $stJ = $pdo->prepare("SELECT * FROM jabatan WHERE id_jabatan = :id");
        $stJ->execute([':id' => $idJ]);
        $viewJabatan = $stJ->fetch();

        if ($viewJabatan && $selectedPeriodeId > 0) {
            $stA = $pdo->prepare("
                SELECT a.*, d.nama_divisi
                FROM struktur_jabatan_periode s
                INNER JOIN anggota a ON s.id_anggota = a.id_anggota
                LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
                WHERE s.id_periode = :id_per AND s.id_jabatan = :id_jab
                ORDER BY a.nama_lengkap ASC
            ");
            $stA->execute([':id_per' => $selectedPeriodeId, ':id_jab' => $idJ]);
            $anggotaJabatan = $stA->fetchAll();

            $stKand = $pdo->prepare("
                SELECT a.id_anggota, a.npm, a.nama_lengkap, a.angkatan, a.id_divisi, a.status_keanggotaan,
                       s.id_jabatan AS id_jabatan_periode,
                       j.nama_jabatan AS jabatan_sekarang
                FROM anggota a
                LEFT JOIN struktur_jabatan_periode s
                    ON s.id_anggota = a.id_anggota AND s.id_periode = :id_per
                LEFT JOIN jabatan j ON s.id_jabatan = j.id_jabatan
                WHERE s.id_jabatan IS NULL OR s.id_jabatan <> :id_jab
                ORDER BY a.nama_lengkap ASC
            ");
            $stKand->execute([':id_per' => $selectedPeriodeId, ':id_jab' => $idJ]);
            $kandidatAnggota = $stKand->fetchAll();

            $divisiList   = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
            $angkatanList = $pdo->query("SELECT DISTINCT angkatan FROM anggota ORDER BY angkatan DESC")->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($_GET['edit_holder'])) {
                $idEditHld = (int)$_GET['edit_holder'];
                foreach ($anggotaJabatan as $agItem) {
                    if ((int)$agItem['id_anggota'] === $idEditHld) {
                        $editHolder = $agItem;
                        break;
                    }
                }
                if (!$editHolder) {
                    set_flash('warning', 'Data pemegang jabatan yang akan diedit tidak ditemukan.');
                    redirectJabatan($selectedPeriodeId, ['lihat_anggota' => $idJ]);
                }
            }
        }
    } catch (PDOException $e) {
        $viewJabatan     = null;
        $anggotaJabatan  = [];
        $kandidatAnggota = [];
        $divisiList      = [];
        $angkatanList    = [];
        $editHolder      = null;
    }
}

try {
    $pdo->exec("SET SESSION group_concat_max_len = 4096");
    $stJabList = $pdo->prepare("
        SELECT j.*,
               COUNT(s.id_anggota) AS total_anggota,
               GROUP_CONCAT(a.nama_lengkap ORDER BY a.nama_lengkap ASC SEPARATOR ', ') AS daftar_pemegang
        FROM jabatan j
        LEFT JOIN struktur_jabatan_periode s
            ON j.id_jabatan = s.id_jabatan AND s.id_periode = :id_per
        LEFT JOIN anggota a ON s.id_anggota = a.id_anggota
        GROUP BY j.id_jabatan
        ORDER BY j.level_urutan ASC, j.id_jabatan ASC
    ");
    $stJabList->execute([':id_per' => $selectedPeriodeId]);
    $jabatanList = $stJabList->fetchAll();
} catch (PDOException $e) {
    $jabatanList = [];
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<style>
.periode-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.periode-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.04);
    color: var(--text-main);
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.16s ease;
}
.periode-tab:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(59, 130, 246, 0.45);
    color: #ffffff;
}
.periode-tab.active {
    background: rgba(37, 99, 235, 0.22);
    border-color: #3b82f6;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}
.periode-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 14px;
    padding: 12px 14px;
    border-radius: 10px;
    background: rgba(11, 19, 38, 0.55);
    border: 1px solid var(--border-glass);
}
.jabatan-grid {
    grid-template-columns: 1fr 1.7fr;
    align-items: start;
}
.inline-form-row {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: flex-end;
}
@media (max-width: 992px) {
    .jabatan-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 640px) {
    .periode-tab {
        width: 100%;
        justify-content: space-between;
    }
    .periode-banner {
        flex-direction: column;
        align-items: stretch;
    }
    .periode-banner .action-btns,
    .periode-banner .action-btns form,
    .periode-banner .action-btns .btn {
        width: 100%;
    }
    .inline-form-row {
        flex-direction: column;
        align-items: stretch !important;
    }
    .inline-form-row .form-group,
    .inline-form-row .btn,
    .inline-form-row .action-btns {
        width: 100%;
        flex: 1 1 auto !important;
    }
    .inline-form-row .action-btns {
        display: flex;
        gap: 8px;
    }
    .inline-form-row .action-btns .btn {
        flex: 1 1 auto;
    }
}
</style>

<!-- Kop Cetak Lembar Struktural -->
<?php if ($selectedPeriode): ?>
    <div class="print-header">
        <h2 style="margin:0;font-size:17px;">STRUKTUR KEPENGURUSAN UKM OLAHRAGA POLITEKNIK NEGERI LAMPUNG</h2>
        <h3 style="margin:4px 0;font-size:14px;"><?= e($selectedPeriode['nama_periode']) ?></h3>
        <p style="margin:0;font-size:11.5px;">
            Angkatan <?= e($selectedPeriode['angkatan']) ?> &bull; Tahun <?= e((string)$selectedPeriode['tahun_mulai']) ?>/<?= e((string)$selectedPeriode['tahun_selesai']) ?>
            &bull; Status: <?= $isSelectedAktif ? 'Aktif' : 'Arsip (Selesai)' ?>
            &bull; Dicetak: <?= format_tanggal(date('Y-m-d'), true) ?>
        </p>
    </div>
<?php endif; ?>

<div class="page-header-bar no-print">
    <div>
        <h2>Manajemen Struktur Jabatan</h2>
        <p>Kelola hierarki kepengurusan per periode agar setiap kepemimpinan baru memiliki lembar struktural tersendiri dan arsip lama tetap dapat dilihat.</p>
    </div>
    <div class="action-btns">
        <button type="button" class="btn btn-primary" id="btnToggleBuatPeriode">+ Buat Periode / Lembar Baru</button>
        <?php if ($selectedPeriode): ?>
            <a href="cetak_struktur.php?periode=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-outline">Cetak Lembar Struktural</a>
        <?php endif; ?>
    </div>
</div>

<!-- Kartu Pemilih Lembar Struktural per Periode -->
<div class="card no-print" style="margin-bottom:20px;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Lembar Struktural per Periode Kepengurusan</h3>
            <p class="card-subtitle">Pilih lembar periode untuk melihat arsip struktur lama atau mengelola kepengurusan aktif.</p>
        </div>
        <span class="badge badge-info"><?= count($periodeList) ?> Lembar Periode</span>
    </div>
    <div class="card-body">
        <?php if (empty($periodeList)): ?>
            <div style="font-size:13px;color:#94a3b8;">Belum ada periode kepengurusan. Klik tombol <strong>+ Buat Periode / Lembar Baru</strong> di atas.</div>
        <?php else: ?>
            <div class="periode-tabs">
                <?php foreach ($periodeList as $per): ?>
                    <?php
                    $isCurrentView = (int)$per['id_periode'] === $selectedPeriodeId;
                    $isPerAktif    = $per['status'] === 'Aktif';
                    ?>
                    <a href="index.php?periode=<?= (int)$per['id_periode'] ?>" class="periode-tab<?= $isCurrentView ? ' active' : '' ?>">
                        <span><?= e($per['nama_periode']) ?> (<?= e((string)$per['tahun_mulai']) ?>/<?= e((string)$per['tahun_selesai']) ?>)</span>
                        <span class="badge <?= $isPerAktif ? 'badge-success' : 'badge-secondary' ?>">
                            <?= $isPerAktif ? 'Aktif' : 'Arsip' ?> &bull; <?= (int)$per['total_pemegang'] ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($selectedPeriode): ?>
                <div class="periode-banner">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <strong style="color:#ffffff;font-size:14px;"><?= e($selectedPeriode['nama_periode']) ?></strong>
                            <span class="badge <?= $isSelectedAktif ? 'badge-success' : 'badge-warning' ?>">
                                <?= $isSelectedAktif ? 'Periode Aktif Saat Ini' : 'Arsip Periode Lama (Selesai)' ?>
                            </span>
                        </div>
                        <div style="font-size:12px;color:#94a3b8;margin-top:4px;">
                            Angkatan <?= e($selectedPeriode['angkatan']) ?> &bull;
                            Tahun <?= e((string)$selectedPeriode['tahun_mulai']) ?> / <?= e((string)$selectedPeriode['tahun_selesai']) ?> &bull;
                            <?= (int)$selectedPeriode['total_pemegang'] ?> pemegang jabatan tercatat
                            <?php if (!empty($selectedPeriode['deskripsi'])): ?>
                                &mdash; <?= e($selectedPeriode['deskripsi']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!$isSelectedAktif): ?>
                        <div class="action-btns">
                            <form method="POST" action="index.php" class="form-aktifkan-periode" data-nama="<?= e($selectedPeriode['nama_periode']) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="activate_periode">
                                <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Aktifkan Periode Ini</button>
                            </form>
                            <?php if ((int)$selectedPeriode['total_pemegang'] === 0 && count($periodeList) > 1): ?>
                                <form method="POST" action="index.php" class="form-hapus-periode" data-nama="<?= e($selectedPeriode['nama_periode']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_periode">
                                    <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus Periode</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Form Buat Periode / Lembar Struktural Baru (Collapsible) -->
        <div id="boxBuatPeriode" style="display:none;border-top:1px dashed var(--border-glass);margin-top:16px;padding-top:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
                <div>
                    <strong style="color:#ffffff;font-size:14px;">Buat Periode / Lembar Struktural Baru</strong>
                    <div style="font-size:12px;color:#94a3b8;">Membuat lembar struktural baru yang masih kosong. Seluruh data pengurus pada periode sebelumnya tetap tersimpan rapi di arsip.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline" id="btnTutupBuatPeriode">Tutup Form</button>
            </div>
            <form method="POST" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_periode">
                <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                <div class="inline-form-row">
                    <div class="form-group" style="flex:2 1 260px;margin-bottom:0;">
                        <label for="nama_periode">Nama Periode Kepengurusan *</label>
                        <input type="text" id="nama_periode" name="nama_periode" class="form-control" maxlength="150" placeholder="Contoh: Kepengurusan Periode 2025/2026" required>
                    </div>
                    <div class="form-group" style="flex:0 1 130px;margin-bottom:0;">
                        <label for="angkatan_periode">Angkatan *</label>
                        <input type="text" id="angkatan_periode" name="angkatan" class="form-control" maxlength="20" placeholder="2025" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="form-group" style="flex:0 1 120px;margin-bottom:0;">
                        <label for="tahun_mulai">Tahun Mulai *</label>
                        <input type="number" id="tahun_mulai" name="tahun_mulai" class="form-control" min="2000" max="2100" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="form-group" style="flex:0 1 120px;margin-bottom:0;">
                        <label for="tahun_selesai">Tahun Selesai *</label>
                        <input type="number" id="tahun_selesai" name="tahun_selesai" class="form-control" min="2000" max="2100" value="<?= (int)date('Y') + 1 ?>" required>
                    </div>
                </div>
                <div class="form-group" style="margin-top:12px;margin-bottom:10px;">
                    <label for="deskripsi_periode">Keterangan / Catatan Periode</label>
                    <input type="text" id="deskripsi_periode" name="deskripsi" class="form-control" placeholder="Opsional: keterangan kepemimpinan periode baru...">
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:12.5px;color:#cbd5e1;cursor:pointer;">
                        <input type="checkbox" name="jadikan_aktif" value="1" checked>
                        <span>Jadikan sebagai Periode Aktif saat ini (periode sebelumnya otomatis menjadi Arsip)</span>
                    </label>
                    <button type="submit" class="btn btn-primary">Simpan &amp; Buat Lembar Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($viewJabatan && $selectedPeriode): ?>
    <div class="card no-print" style="border-color:#2563eb; margin-bottom:20px;">
        <div class="card-header">
            <h3 class="card-title">
                Pemegang Jabatan: <?= e($viewJabatan['nama_jabatan']) ?> (<?= count($anggotaJabatan) ?> Orang)
                <span class="badge <?= $isSelectedAktif ? 'badge-success' : 'badge-secondary' ?>"><?= e($selectedPeriode['nama_periode']) ?></span>
            </h3>
            <a href="index.php?periode=<?= $selectedPeriodeId ?>" class="btn btn-sm btn-outline">Tutup</a>
        </div>
        <div class="card-body" style="border-bottom:1px solid var(--border-glass);">
            <?php if ($editHolder): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="badge badge-info">Mode Edit Pemegang Jabatan</span>
                        <span style="font-size:12.5px;color:#94a3b8;">
                            <?= e($editHolder['kode_anggota']) ?> &bull; NPM <?= e($editHolder['npm']) ?>
                        </span>
                    </div>
                </div>
                <form method="POST" action="index.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit_holder">
                    <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                    <input type="hidden" name="id_jabatan" value="<?= (int)$viewJabatan['id_jabatan'] ?>">
                    <input type="hidden" name="id_anggota" value="<?= (int)$editHolder['id_anggota'] ?>">
                    <div class="inline-form-row">
                        <div class="form-group" style="flex:2 1 240px;margin-bottom:0;">
                            <label for="edit_nama_lengkap">Nama Pemegang Jabatan *</label>
                            <input type="text" id="edit_nama_lengkap" name="nama_lengkap" class="form-control" maxlength="120" value="<?= e($editHolder['nama_lengkap']) ?>" required autofocus>
                        </div>
                        <div class="form-group" style="flex:1 1 180px;margin-bottom:0;">
                            <label for="edit_id_divisi">Divisi</label>
                            <select id="edit_id_divisi" name="id_divisi" class="form-control">
                                <option value="">-- Tanpa Divisi --</option>
                                <?php foreach ($divisiList as $dv): ?>
                                    <option value="<?= (int)$dv['id_divisi'] ?>"<?= ((int)($editHolder['id_divisi'] ?? 0) === (int)$dv['id_divisi']) ? ' selected' : '' ?>>
                                        <?= e($dv['nama_divisi']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="flex:0 1 110px;margin-bottom:0;">
                            <label for="edit_angkatan">Angkatan *</label>
                            <input type="number" id="edit_angkatan" name="angkatan" class="form-control" min="2000" max="2100" value="<?= e((string)$editHolder['angkatan']) ?>" required>
                        </div>
                        <div class="action-btns">
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            <a href="index.php?periode=<?= $selectedPeriodeId ?>&lihat_anggota=<?= (int)$viewJabatan['id_jabatan'] ?>" class="btn btn-outline">Batal</a>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div style="margin-bottom:10px;font-weight:600;font-size:13.5px;">Tambahkan Pemegang Jabatan (<?= e($selectedPeriode['nama_periode']) ?>)</div>
                <?php if (empty($kandidatAnggota)): ?>
                    <div style="font-size:13px;color:#94a3b8;">Seluruh anggota sudah berada pada jabatan ini di periode terpilih.</div>
                <?php else: ?>
                    <form method="POST" action="index.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_holder">
                        <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                        <input type="hidden" name="id_jabatan" value="<?= (int)$viewJabatan['id_jabatan'] ?>">
                        <div class="inline-form-row">
                            <div class="form-group" style="flex:1 1 200px;margin-bottom:0;">
                                <label for="filterKandidatAnggota">Cari Cepat Anggota</label>
                                <input type="text" id="filterKandidatAnggota" class="form-control" placeholder="Ketik nama atau NPM...">
                            </div>
                            <div class="form-group" style="flex:2 1 300px;margin-bottom:0;">
                                <label for="selectKandidatAnggota">Pilih Anggota *</label>
                                <select id="selectKandidatAnggota" name="id_anggota" class="form-control" required>
                                    <option value="">-- Pilih Anggota --</option>
                                    <?php foreach ($kandidatAnggota as $kand): ?>
                                        <option value="<?= (int)$kand['id_anggota'] ?>">
                                            <?= e($kand['nama_lengkap']) ?> — <?= e($kand['npm']) ?> (<?= e($kand['jabatan_sekarang'] ?: 'Belum ada di periode ini') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">+ Tambahkan</button>
                            </div>
                        </div>
                    </form>

                    <div style="border-top:1px dashed var(--border-glass); margin-top:16px; padding-top:16px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
                            <div style="font-weight:600;font-size:13.5px;">Tambahkan Sekaligus (Per Angkatan / Divisi)</div>
                            <span id="bulkMatchCount" class="badge badge-info">0 anggota akan ditambahkan</span>
                        </div>
                        <form method="POST" action="index.php" id="formBulkAddHolder" data-jabatan="<?= e($viewJabatan['nama_jabatan']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="bulk_add_holder">
                            <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                            <input type="hidden" name="id_jabatan" value="<?= (int)$viewJabatan['id_jabatan'] ?>">
                            <div class="inline-form-row">
                                <div class="form-group" style="flex:1 1 160px;margin-bottom:0;">
                                    <label for="bulkAngkatan">Angkatan</label>
                                    <select id="bulkAngkatan" name="angkatan" class="form-control">
                                        <option value="">-- Semua Angkatan --</option>
                                        <?php foreach ($angkatanList as $angk): ?>
                                            <option value="<?= e((string)$angk) ?>">Angkatan <?= e((string)$angk) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" style="flex:1 1 190px;margin-bottom:0;">
                                    <label for="bulkDivisi">Divisi</label>
                                    <select id="bulkDivisi" name="id_divisi" class="form-control">
                                        <option value="0">-- Semua Divisi --</option>
                                        <?php foreach ($divisiList as $dv): ?>
                                            <option value="<?= (int)$dv['id_divisi'] ?>"><?= e($dv['nama_divisi']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" style="flex:1 1 170px;margin-bottom:0;">
                                    <label for="bulkStatus">Status Anggota</label>
                                    <select id="bulkStatus" name="status_keanggotaan" class="form-control">
                                        <option value="Aktif" selected>Hanya Status Aktif</option>
                                        <option value="Semua">Semua Status</option>
                                    </select>
                                </div>
                                <div>
                                    <button type="submit" class="btn btn-primary" id="btnBulkAdd">+ Tambahkan Sekaligus</button>
                                </div>
                            </div>
                            <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-size:12.5px;color:#cbd5e1;cursor:pointer;">
                                <input type="checkbox" id="bulkHanyaTanpaJabatan" name="hanya_tanpa_jabatan" value="1" checked>
                                <span>Hanya anggota yang belum memiliki jabatan pada periode ini (jangan timpa jabatan pengurus lain)</span>
                            </label>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Anggota</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <th>Divisi</th>
                        <th>Angkatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaJabatan)): ?>
                        <tr><td colspan="7" style="text-align:center;">Belum ada anggota pada jabatan ini di periode terpilih.</td></tr>
                    <?php else: ?>
                        <?php foreach ($anggotaJabatan as $i => $ag): ?>
                            <?php $isEditingHolderRow = $editHolder && (int)$editHolder['id_anggota'] === (int)$ag['id_anggota']; ?>
                            <tr<?= $isEditingHolderRow ? ' style="background:rgba(37,99,235,0.12);"' : '' ?>>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($ag['kode_anggota']) ?></td>
                                <td><?= e($ag['npm']) ?></td>
                                <td><strong><?= e($ag['nama_lengkap']) ?></strong></td>
                                <td><span class="badge badge-primary"><?= e($ag['nama_divisi'] ?? '-') ?></span></td>
                                <td><?= e((string)$ag['angkatan']) ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="index.php?periode=<?= $selectedPeriodeId ?>&lihat_anggota=<?= (int)$viewJabatan['id_jabatan'] ?>&edit_holder=<?= (int)$ag['id_anggota'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" action="index.php" class="form-hapus-pemegang" data-nama="<?= e($ag['nama_lengkap']) ?>" data-jabatan="<?= e($viewJabatan['nama_jabatan']) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_holder">
                                            <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                                            <input type="hidden" name="id_jabatan" value="<?= (int)$viewJabatan['id_jabatan'] ?>">
                                            <input type="hidden" name="id_anggota" value="<?= (int)$ag['id_anggota'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2 jabatan-grid">
    <div class="card no-print"<?= $editRow ? ' style="border-color:#2563eb;"' : '' ?>>
        <div class="card-header">
            <h3 class="card-title"><?= $editRow ? 'Ubah Data Jabatan' : 'Tambah Jabatan Baru' ?></h3>
            <?php if ($editRow): ?>
                <span class="badge badge-info">Mode Edit</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id_jabatan" value="<?= (int)$editRow['id_jabatan'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_jabatan">Nama Jabatan *</label>
                    <input type="text" id="nama_jabatan" name="nama_jabatan" class="form-control" maxlength="100" placeholder="Contoh: Koordinator Pelatih" value="<?= e($editRow['nama_jabatan'] ?? '') ?>" required<?= $editRow ? ' autofocus' : '' ?>>
                    <small style="color:#94a3b8;font-size:11.5px;">Maksimal 100 karakter dan tidak boleh duplikat.</small>
                </div>

                <div class="form-group">
                    <label for="level_urutan">Urutan Level Hierarki (1 = Tertinggi) *</label>
                    <input type="number" id="level_urutan" name="level_urutan" class="form-control" min="1" max="50" value="<?= e((string)($editRow['level_urutan'] ?? 7)) ?>" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Tugas Pokok</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Penjelasan singkat tanggung jawab jabatan..."><?= e($editRow['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="action-btns">
                    <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Jabatan' ?></button>
                    <?php if ($editRow): ?>
                        <a href="index.php?periode=<?= $selectedPeriodeId ?>" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Daftar Jabatan<?= $selectedPeriode ? ' — ' . e($selectedPeriode['nama_periode']) : '' ?>
            </h3>
            <?php if ($selectedPeriode): ?>
                <span class="badge no-print <?= $isSelectedAktif ? 'badge-success' : 'badge-secondary' ?>">
                    <?= $isSelectedAktif ? 'Aktif' : 'Arsip' ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Level</th>
                        <th>Nama Jabatan &amp; Deskripsi</th>
                        <th>Pemegang Jabatan</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jabatanList)): ?>
                        <tr><td colspan="4" style="text-align:center;">Belum ada data jabatan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($jabatanList as $jab): ?>
                            <?php
                            $isEditingRow = $editRow && (int)$editRow['id_jabatan'] === (int)$jab['id_jabatan'];
                            $jmlAngg      = (int)$jab['total_anggota'];
                            $pemegangTxt  = trim((string)($jab['daftar_pemegang'] ?? ''));
                            ?>
                            <tr<?= $isEditingRow ? ' style="background:rgba(37,99,235,0.12);"' : '' ?>>
                                <td><span class="badge badge-secondary">#<?= (int)$jab['level_urutan'] ?></span></td>
                                <td>
                                    <strong><?= e($jab['nama_jabatan']) ?></strong>
                                    <div style="font-size:12px;color:#64748b;"><?= e($jab['deskripsi']) ?></div>
                                </td>
                                <td>
                                    <?php if ($jmlAngg >= 1 && $jmlAngg <= 3 && $pemegangTxt !== ''): ?>
                                        <div style="font-size:13px;font-weight:600;margin-bottom:4px;"><?= e($pemegangTxt) ?></div>
                                    <?php elseif ($jmlAngg > 3): ?>
                                        <div style="font-size:12px;color:#94a3b8;margin-bottom:4px;"><?= $jmlAngg ?> anggota terdaftar</div>
                                    <?php endif; ?>
                                    <a href="index.php?periode=<?= $selectedPeriodeId ?>&lihat_anggota=<?= (int)$jab['id_jabatan'] ?>" class="badge <?= $jmlAngg > 0 ? 'badge-primary' : 'badge-secondary' ?> no-print">
                                        <?= $jmlAngg > 0 ? $jmlAngg . ' Orang (Lihat)' : '0 Anggota (Isi)' ?>
                                    </a>
                                </td>
                                <td class="no-print">
                                    <div class="action-btns">
                                        <a href="index.php?periode=<?= $selectedPeriodeId ?>&edit=<?= (int)$jab['id_jabatan'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                        <form method="POST" action="index.php" class="form-hapus-jabatan" data-nama="<?= e($jab['nama_jabatan']) ?>" data-anggota="<?= $jmlAngg ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_periode" value="<?= $selectedPeriodeId ?>">
                                            <input type="hidden" name="id_jabatan" value="<?= (int)$jab['id_jabatan'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnTogglePer = document.getElementById('btnToggleBuatPeriode');
    const btnTutupPer  = document.getElementById('btnTutupBuatPeriode');
    const boxBuatPer   = document.getElementById('boxBuatPeriode');
    const inputNamaPer = document.getElementById('nama_periode');

    if (btnTogglePer && boxBuatPer) {
        btnTogglePer.addEventListener('click', function () {
            const terbuka = boxBuatPer.style.display !== 'none';
            boxBuatPer.style.display = terbuka ? 'none' : 'block';
            if (!terbuka && inputNamaPer) {
                inputNamaPer.focus();
            }
        });
    }
    if (btnTutupPer && boxBuatPer) {
        btnTutupPer.addEventListener('click', function () {
            boxBuatPer.style.display = 'none';
        });
    }

    document.querySelectorAll('.form-aktifkan-periode').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.dataset.nama || 'periode ini';
            if (!window.confirm('Aktifkan kembali lembar struktural "' + nama + '"? Jabatan anggota di sistem akan disinkronkan mengikuti periode ini.')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.form-hapus-periode').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.dataset.nama || 'periode ini';
            if (!window.confirm('Hapus lembar periode "' + nama + '"?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.form-hapus-jabatan').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.dataset.nama || 'jabatan ini';
            const jml = parseInt(form.dataset.anggota || '0', 10);
            const pesan = jml > 0
                ? 'Jabatan "' + nama + '" masih memiliki pemegang pada periode ini atau arsip periode lain sehingga tidak dapat dihapus. Lanjutkan pemeriksaan?'
                : 'Apakah Anda yakin ingin menghapus jabatan "' + nama + '"?';
            if (!window.confirm(pesan)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.form-hapus-pemegang').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.dataset.nama || 'anggota ini';
            const jabatan = form.dataset.jabatan || 'jabatan ini';
            const pesan = 'Hapus "' + nama + '" dari pemegang jabatan "' + jabatan + '" pada periode ini? Data anggota tetap tersimpan di menu Data Anggota.';
            if (!window.confirm(pesan)) {
                event.preventDefault();
            }
        });
    });

    const filterInput = document.getElementById('filterKandidatAnggota');
    const selectKandidat = document.getElementById('selectKandidatAnggota');
    if (filterInput && selectKandidat) {
        const semuaOpsi = Array.from(selectKandidat.options).map(function (opt) {
            return { value: opt.value, text: opt.text };
        });

        filterInput.addEventListener('input', function () {
            const q = filterInput.value.trim().toLowerCase();
            const nilaiLama = selectKandidat.value;
            selectKandidat.innerHTML = '';

            semuaOpsi.forEach(function (item, idx) {
                if (idx === 0 || q === '' || item.text.toLowerCase().indexOf(q) !== -1) {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.text = item.text;
                    if (item.value === nilaiLama) {
                        opt.selected = true;
                    }
                    selectKandidat.appendChild(opt);
                }
            });
        });
    }

    <?php if ($viewJabatan && $selectedPeriode && !$editHolder && !empty($kandidatAnggota)): ?>
    const bulkCandidates = <?= json_encode(array_map(static function (array $k): array {
        return [
            'angkatan'    => (string)$k['angkatan'],
            'id_divisi'   => (int)($k['id_divisi'] ?? 0),
            'status'      => (string)$k['status_keanggotaan'],
            'has_jabatan' => !empty($k['id_jabatan_periode']),
        ];
    }, $kandidatAnggota), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const bulkForm = document.getElementById('formBulkAddHolder');
    const bulkAngkatan = document.getElementById('bulkAngkatan');
    const bulkDivisi = document.getElementById('bulkDivisi');
    const bulkStatus = document.getElementById('bulkStatus');
    const bulkHanyaTanpa = document.getElementById('bulkHanyaTanpaJabatan');
    const bulkMatchCount = document.getElementById('bulkMatchCount');

    function hitungCocokMassal() {
        if (!bulkAngkatan || !bulkDivisi || !bulkStatus || !bulkHanyaTanpa) return 0;
        const angk = bulkAngkatan.value;
        const div = parseInt(bulkDivisi.value || '0', 10);
        const st = bulkStatus.value;
        const hanyaTanpa = bulkHanyaTanpa.checked;
        let total = 0;

        for (let i = 0; i < bulkCandidates.length; i++) {
            const c = bulkCandidates[i];
            if (hanyaTanpa && c.has_jabatan) continue;
            if (angk !== '' && c.angkatan !== angk) continue;
            if (div > 0 && c.id_divisi !== div) continue;
            if (st === 'Aktif' && c.status !== 'Aktif') continue;
            total++;
        }
        return total;
    }

    function perbaruiInfoMassal() {
        const total = hitungCocokMassal();
        if (bulkMatchCount) {
            bulkMatchCount.textContent = total + ' anggota akan ditambahkan';
            bulkMatchCount.className = total > 0 ? 'badge badge-info' : 'badge badge-secondary';
        }
    }

    if (bulkForm) {
        [bulkAngkatan, bulkDivisi, bulkStatus, bulkHanyaTanpa].forEach(function (el) {
            if (el) el.addEventListener('change', perbaruiInfoMassal);
        });
        perbaruiInfoMassal();

        bulkForm.addEventListener('submit', function (event) {
            const total = hitungCocokMassal();
            const jabatan = bulkForm.dataset.jabatan || 'jabatan ini';
            const labelAngk = bulkAngkatan && bulkAngkatan.value !== '' ? 'Angkatan ' + bulkAngkatan.value : 'Semua Angkatan';
            const tanpaTimpa = bulkHanyaTanpa ? bulkHanyaTanpa.checked : true;
            const catatan = tanpaTimpa
                ? 'Hanya anggota yang belum memiliki jabatan pada periode ini yang akan ditambahkan.'
                : 'PERHATIAN: Anggota yang sudah memegang jabatan lain pada periode ini juga akan dipindahkan!';

            const pesan = total > 0
                ? 'Tambahkan ' + total + ' anggota (' + labelAngk + ') sekaligus ke jabatan "' + jabatan + '"?\n\n' + catatan
                : 'Saat ini ada 0 anggota yang cocok dengan filter (' + labelAngk + '). Tetap lanjutkan pemeriksaan ke server?';

            if (!window.confirm(pesan)) {
                event.preventDefault();
            }
        });
    }
    <?php endif; ?>
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
