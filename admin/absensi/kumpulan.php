<?php
/**
 * Manajemen Absensi Kumpulan UKM Olahraga
 * Memungkinkan pengurus menambahkan agenda kumpulan kapan saja
 * (tanggal, jam, keterangan pembahasan), membuka/menutup absensi,
 * mencatat kehadiran anggota, dan melihat rekapitulasi.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/latihan_rutin_helper.php';

$pageTitle  = 'Absensi Kumpulan';
$activeMenu = 'absensi_kumpulan';

$bulanList = daftar_bulan_indonesia();
$today     = date('Y-m-d');

/**
 * Membuat judul ringkas nama_kegiatan dari keterangan pembahasan kumpulan (maks 150 karakter).
 */
function buat_nama_kumpulan_ringkas(string $keterangan): string
{
    $lines = preg_split('/\r\n|\r|\n/', trim($keterangan));
    $first = '';
    if (is_array($lines)) {
        foreach ($lines as $ln) {
            $t = trim((string)$ln);
            if ($t !== '') {
                $first = $t;
                break;
            }
        }
    }
    if ($first === '') {
        $first = 'Kumpulan UKM Olahraga';
    }
    $clean = preg_replace('/\s+/', ' ', $first);
    return 'Kumpulan: ' . mb_strimwidth((string)$clean, 0, 110, '...');
}

/**
 * Menghasilkan kode_kegiatan unik format KMP-YYYYMMDD-XX (maks 25 karakter).
 */
function generate_kode_kumpulan(PDO $pdo, string $tanggal): string
{
    $tglClean = preg_replace('/[^0-9]/', '', $tanggal);
    $prefix   = 'KMP-' . $tglClean . '-';
    $st = $pdo->prepare("SELECT kode_kegiatan FROM kegiatan WHERE kode_kegiatan LIKE :pfx");
    $st->execute([':pfx' => $prefix . '%']);
    $maxSeq = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $kd) {
        if (preg_match('/-(\d+)$/', (string)$kd, $m)) {
            $maxSeq = max($maxSeq, (int)$m[1]);
        }
    }
    $seq = $maxSeq + 1;
    do {
        $candidate = $prefix . str_pad((string)$seq, 2, '0', STR_PAD_LEFT);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM kegiatan WHERE kode_kegiatan = :k");
        $chk->execute([':k' => $candidate]);
        $exists = ((int)$chk->fetchColumn() > 0);
        if ($exists) {
            $seq++;
        }
    } while ($exists);

    return $candidate;
}

/**
 * Menghitung waktu selesai default (+2 jam dari waktu_mulai, maksimal 23:59:00).
 */
function hitung_jam_selesai_kumpulan(string $jamMulai, string $jamSelesaiRaw): string
{
    $jm = normalisasi_jam_latihan($jamMulai, '16:00:00');
    if (trim($jamSelesaiRaw) !== '') {
        $js = normalisasi_jam_latihan($jamSelesaiRaw, '');
        if ($js !== '' && $js > $jm) {
            return $js;
        }
    }
    $ts = strtotime('2000-01-01 ' . $jm);
    if ($ts === false) {
        return '18:00:00';
    }
    return date('H:i:s', min(strtotime('2000-01-01 23:59:00'), $ts + 7200));
}

function build_kumpulan_redirect_query(array $source, array $extra = []): string
{
    $bulan = max(0, min(12, (int)($source['bulan'] ?? 0)));
    $tahun = max(0, min(2100, (int)($source['tahun'] ?? date('Y'))));
    $q     = trim((string)($source['q'] ?? ''));

    $params = [
        'bulan' => $bulan,
        'tahun' => $tahun,
    ];
    if ($q !== '') {
        $params['q'] = $q;
    }
    foreach ($extra as $k => $v) {
        if ($v !== null && $v !== '') {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
}

// ============================================================================
// HANDLER POST
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. Tambah Kumpulan Baru
    if ($action === 'create_kumpulan') {
        $tanggal    = trim((string)($_POST['tanggal'] ?? ''));
        $waktuMulai = trim((string)($_POST['waktu_mulai'] ?? ''));
        $waktuSls   = trim((string)($_POST['waktu_selesai'] ?? ''));
        $lokasi     = trim((string)($_POST['lokasi'] ?? ''));
        $ketKmp     = trim((string)($_POST['keterangan_kumpulan'] ?? ''));
        $statusInit = in_array($_POST['status_kegiatan'] ?? '', ['Berlangsung', 'Direncanakan'], true)
            ? $_POST['status_kegiatan']
            : 'Berlangsung';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $waktuMulai === '' || $ketKmp === '') {
            set_flash('danger', 'Tanggal, jam mulai, dan keterangan pembahasan kumpulan wajib diisi.');
            header('Location: kumpulan.php?' . build_kumpulan_redirect_query($_POST));
            exit;
        }

        $jm = normalisasi_jam_latihan($waktuMulai, '16:00:00');
        $js = hitung_jam_selesai_kumpulan($jm, $waktuSls);
        $lokFinal = $lokasi !== '' ? $lokasi : 'Sekretariat UKM Olahraga Polinela';
        $kodeKmp  = generate_kode_kumpulan($pdo, $tanggal);
        $namaKmp  = buat_nama_kumpulan_ringkas($ketKmp);

        $ins = $pdo->prepare("
            INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
            VALUES (:kode, :nama, 'Kumpulan', NULL, :tgl, :wm, :ws, :lok, :desk, :st)
        ");
        $ins->execute([
            ':kode' => $kodeKmp,
            ':nama' => $namaKmp,
            ':tgl'  => $tanggal,
            ':wm'   => $jm,
            ':ws'   => $js,
            ':lok'  => $lokFinal,
            ':desk' => $ketKmp,
            ':st'   => $statusInit,
        ]);
        $newId = (int)$pdo->lastInsertId();

        set_flash('success', 'Agenda kumpulan tanggal ' . format_tanggal($tanggal) . ' berhasil ditambahkan dan absensi telah dibuka.');
        $qs = build_kumpulan_redirect_query([
            'bulan' => 0,
            'tahun' => (int)date('Y', strtotime($tanggal)),
        ], ['id_kegiatan' => $newId]);
        header('Location: kumpulan.php?' . $qs . '#form-absensi');
        exit;
    }

    // 2. Perbarui Agenda Kumpulan
    if ($action === 'update_kumpulan') {
        $idKeg      = (int)($_POST['id_kegiatan'] ?? 0);
        $tanggal    = trim((string)($_POST['tanggal'] ?? ''));
        $waktuMulai = trim((string)($_POST['waktu_mulai'] ?? ''));
        $waktuSls   = trim((string)($_POST['waktu_selesai'] ?? ''));
        $lokasi     = trim((string)($_POST['lokasi'] ?? ''));
        $ketKmp     = trim((string)($_POST['keterangan_kumpulan'] ?? ''));
        $statusEdit = in_array($_POST['status_kegiatan'] ?? '', ['Berlangsung', 'Selesai', 'Direncanakan'], true)
            ? $_POST['status_kegiatan']
            : 'Berlangsung';

        if ($idKeg > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) && $waktuMulai !== '' && $ketKmp !== '') {
            $jm = normalisasi_jam_latihan($waktuMulai, '16:00:00');
            $js = hitung_jam_selesai_kumpulan($jm, $waktuSls);
            $lokFinal = $lokasi !== '' ? $lokasi : 'Sekretariat UKM Olahraga Polinela';
            $namaKmp  = buat_nama_kumpulan_ringkas($ketKmp);

            $upd = $pdo->prepare("
                UPDATE kegiatan
                SET nama_kegiatan   = :nama,
                    tanggal         = :tgl,
                    waktu_mulai     = :wm,
                    waktu_selesai   = :ws,
                    lokasi          = :lok,
                    deskripsi       = :desk,
                    status_kegiatan = :st
                WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'
            ");
            $upd->execute([
                ':nama' => $namaKmp,
                ':tgl'  => $tanggal,
                ':wm'   => $jm,
                ':ws'   => $js,
                ':lok'  => $lokFinal,
                ':desk' => $ketKmp,
                ':st'   => $statusEdit,
                ':id'   => $idKeg,
            ]);
            set_flash('success', 'Data kumpulan berhasil diperbarui.');
        } else {
            set_flash('danger', 'Data kumpulan tidak lengkap atau tidak valid.');
        }

        $qs = build_kumpulan_redirect_query($_POST, ['id_kegiatan' => $idKeg]);
        header('Location: kumpulan.php?' . $qs);
        exit;
    }

    // 3. Buka / Tutup Absensi Kumpulan
    if ($action === 'toggle_status') {
        $idKeg     = (int)($_POST['id_kegiatan'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? '') === 'Berlangsung' ? 'Berlangsung' : 'Selesai';
        if ($idKeg > 0) {
            $pdo->prepare("UPDATE kegiatan SET status_kegiatan = :st WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'")
                ->execute([':st' => $newStatus, ':id' => $idKeg]);
            set_flash(
                $newStatus === 'Berlangsung' ? 'success' : 'info',
                $newStatus === 'Berlangsung' ? 'Absensi kumpulan berhasil dibuka.' : 'Absensi kumpulan berhasil ditutup.'
            );
        }
        $qs = build_kumpulan_redirect_query($_POST, ['id_kegiatan' => $idKeg]);
        header('Location: kumpulan.php?' . $qs . '#form-absensi');
        exit;
    }

    // 4. Hapus Kumpulan
    if ($action === 'delete_kumpulan') {
        $idKeg = (int)($_POST['id_kegiatan'] ?? 0);
        if ($idKeg > 0) {
            $pdo->prepare("DELETE FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'")
                ->execute([':id' => $idKeg]);
            set_flash('success', 'Agenda kumpulan dan data absensinya berhasil dihapus.');
        }
        $qs = build_kumpulan_redirect_query($_POST);
        header('Location: kumpulan.php?' . $qs);
        exit;
    }

    // 5. Simpan / Perbarui Absensi Kumpulan
    if ($action === 'save_absensi') {
        $idKeg     = (int)($_POST['id_kegiatan'] ?? 0);
        $statusMap = $_POST['status'] ?? [];
        $ketMap    = $_POST['keterangan'] ?? [];

        if ($idKeg > 0 && !empty($statusMap)) {
            $cekK = $pdo->prepare("SELECT id_kegiatan FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'");
            $cekK->execute([':id' => $idKeg]);
            if ($cekK->fetchColumn()) {
                $pdo->beginTransaction();
                try {
                    $stmtUpsert = $pdo->prepare("
                        INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, waktu_absen, keterangan)
                        VALUES (:keg, :agt, 'Kumpulan', :st, NOW(), :ket)
                        ON DUPLICATE KEY UPDATE
                            tipe_absensi     = 'Kumpulan',
                            status_kehadiran = VALUES(status_kehadiran),
                            keterangan       = VALUES(keterangan),
                            waktu_absen      = NOW()
                    ");

                    foreach ($statusMap as $idAnggota => $stKehadiran) {
                        $idAgt = (int)$idAnggota;
                        if ($idAgt <= 0 || is_pembina_anggota($pdo, $idAgt)) {
                            continue;
                        }
                        $validSt = in_array($stKehadiran, ['Hadir', 'Izin', 'Sakit', 'Alpa'], true) ? $stKehadiran : 'Hadir';
                        $ket     = trim((string)($ketMap[$idAgt] ?? ''));

                        $stmtUpsert->execute([
                            ':keg' => $idKeg,
                            ':agt' => $idAgt,
                            ':st'  => $validSt,
                            ':ket' => $ket,
                        ]);
                    }

                    $pdo->commit();
                    set_flash('success', 'Data absensi kumpulan berhasil disimpan.');
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    set_flash('danger', 'Gagal menyimpan absensi kumpulan: ' . $ex->getMessage());
                }
            }
        }

        $qs = build_kumpulan_redirect_query($_POST, ['id_kegiatan' => $idKeg]);
        header('Location: kumpulan.php?' . $qs . '#form-absensi');
        exit;
    }
}

// ============================================================================
// FILTER & AMBIL DATA KUMPULAN
// ============================================================================
$filterBulan = isset($_GET['bulan']) ? max(0, min(12, (int)$_GET['bulan'])) : 0;
$filterTahun = isset($_GET['tahun']) ? max(0, min(2100, (int)$_GET['tahun'])) : (int)date('Y');
$keyword     = trim((string)($_GET['q'] ?? ''));
$selectedId  = (int)($_GET['id_kegiatan'] ?? 0);
$editId      = (int)($_GET['edit'] ?? 0);

$tahunList = range((int)date('Y') - 2, (int)date('Y') + 2);
if ($filterTahun > 0 && !in_array($filterTahun, $tahunList, true)) {
    $tahunList[] = $filterTahun;
    sort($tahunList);
}

$whereKmp  = ["k.jenis_kegiatan = 'Kumpulan'"];
$paramsKmp = [];
if ($filterBulan > 0) {
    $whereKmp[] = "MONTH(k.tanggal) = :bln";
    $paramsKmp[':bln'] = $filterBulan;
}
if ($filterTahun > 0) {
    $whereKmp[] = "YEAR(k.tanggal) = :thn";
    $paramsKmp[':thn'] = $filterTahun;
}
if ($keyword !== '') {
    $whereKmp[] = "(k.deskripsi LIKE :kw1 OR k.nama_kegiatan LIKE :kw2 OR k.lokasi LIKE :kw3 OR k.kode_kegiatan LIKE :kw4)";
    $paramsKmp[':kw1'] = "%{$keyword}%";
    $paramsKmp[':kw2'] = "%{$keyword}%";
    $paramsKmp[':kw3'] = "%{$keyword}%";
    $paramsKmp[':kw4'] = "%{$keyword}%";
}
$whereKmpSql = implode(' AND ', $whereKmp);

$stList = $pdo->prepare("
    SELECT k.*,
           COALESCE(SUM(CASE WHEN ab.id_absensi IS NOT NULL AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS total_tercatat,
           COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Hadir' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_hadir,
           COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Izin'  AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_izin,
           COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Sakit' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_sakit,
           COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Alpa'  AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_alpa
    FROM kegiatan k
    LEFT JOIN absensi ab ON ab.id_kegiatan = k.id_kegiatan
    LEFT JOIN anggota ag ON ab.id_anggota = ag.id_anggota
    LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan
    WHERE {$whereKmpSql}
    GROUP BY k.id_kegiatan
    ORDER BY k.tanggal DESC, k.waktu_mulai DESC, k.id_kegiatan DESC
");
$stList->execute($paramsKmp);
$kumpulanList = $stList->fetchAll();

// Mode Edit Kumpulan
$editRow = null;
if ($editId > 0) {
    $stEdit = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'");
    $stEdit->execute([':id' => $editId]);
    $editRow = $stEdit->fetch() ?: null;
}

// Kumpulan terpilih untuk form absensi
$selectedKumpulan = null;
if ($selectedId > 0) {
    foreach ($kumpulanList as $km) {
        if ((int)$km['id_kegiatan'] === $selectedId) {
            $selectedKumpulan = $km;
            break;
        }
    }
    if (!$selectedKumpulan) {
        $stOne = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'");
        $stOne->execute([':id' => $selectedId]);
        $selectedKumpulan = $stOne->fetch() ?: null;
    }
}
if (!$selectedKumpulan && !empty($kumpulanList)) {
    $selectedKumpulan = $kumpulanList[0];
    $selectedId = (int)$selectedKumpulan['id_kegiatan'];
}

// Ambil daftar seluruh anggota aktif (non-Pembina) untuk form absensi kumpulan terpilih
$anggotaAbsensi = [];
if ($selectedKumpulan) {
    $stAgt = $pdo->prepare("
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi, j.nama_jabatan,
               ab.status_kehadiran, ab.keterangan, ab.waktu_absen
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.id_kegiatan = :keg
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
        ORDER BY COALESCE(j.level_urutan, 99) ASC, a.nama_lengkap ASC
    ");
    $stAgt->execute([':keg' => (int)$selectedKumpulan['id_kegiatan']]);
    $anggotaAbsensi = $stAgt->fetchAll();
}

// Rekap Kehadiran Kumpulan per Anggota (menyesuaikan bulan & tahun)
$rekapJoinCond = "ab.id_kegiatan = k.id_kegiatan AND k.jenis_kegiatan = 'Kumpulan'";
$rekapParams   = [];
if ($filterBulan > 0) {
    $rekapJoinCond .= " AND MONTH(k.tanggal) = :r_bln";
    $rekapParams[':r_bln'] = $filterBulan;
}
if ($filterTahun > 0) {
    $rekapJoinCond .= " AND YEAR(k.tanggal) = :r_thn";
    $rekapParams[':r_thn'] = $filterTahun;
}

$stRekap = $pdo->prepare("
    SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi,
           SUM(CASE WHEN ab.status_kehadiran = 'Hadir' AND k.id_kegiatan IS NOT NULL THEN 1 ELSE 0 END) AS jml_hadir,
           SUM(CASE WHEN ab.status_kehadiran = 'Izin'  AND k.id_kegiatan IS NOT NULL THEN 1 ELSE 0 END) AS jml_izin,
           SUM(CASE WHEN ab.status_kehadiran = 'Sakit' AND k.id_kegiatan IS NOT NULL THEN 1 ELSE 0 END) AS jml_sakit,
           SUM(CASE WHEN ab.status_kehadiran = 'Alpa'  AND k.id_kegiatan IS NOT NULL THEN 1 ELSE 0 END) AS jml_alpa,
           COUNT(k.id_kegiatan) AS total_sesi
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.tipe_absensi = 'Kumpulan'
    LEFT JOIN kegiatan k ON {$rekapJoinCond}
    WHERE a.status_keanggotaan = 'Aktif'
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    GROUP BY a.id_anggota
    ORDER BY jml_hadir DESC, a.nama_lengkap ASC
");
$stRekap->execute($rekapParams);
$rekapAnggota = $stRekap->fetchAll();

$sumHadir = 0;
$sumIzin  = 0;
$sumSakit = 0;
$sumAlpa  = 0;
foreach ($rekapAnggota as $rk) {
    $sumHadir += (int)$rk['jml_hadir'];
    $sumIzin  += (int)$rk['jml_izin'];
    $sumSakit += (int)$rk['jml_sakit'];
    $sumAlpa  += (int)$rk['jml_alpa'];
}

$cetakParams = ['jenis' => 'absensi_kumpulan'];
if ($filterTahun > 0 && $filterBulan > 0) {
    $cetakParams['tgl_mulai']   = sprintf('%04d-%02d-01', $filterTahun, $filterBulan);
    $cetakParams['tgl_selesai'] = date('Y-m-t', strtotime($cetakParams['tgl_mulai']));
} elseif ($filterTahun > 0) {
    $cetakParams['tgl_mulai']   = sprintf('%04d-01-01', $filterTahun);
    $cetakParams['tgl_selesai'] = sprintf('%04d-12-31', $filterTahun);
}
if ($selectedKumpulan) {
    $cetakParams['id_kegiatan'] = (int)$selectedKumpulan['id_kegiatan'];
}
$cetakUrl = BASE_URL . '/admin/laporan/index.php?' . http_build_query($cetakParams);

$periodeLabel = ($filterBulan > 0 ? ($bulanList[$filterBulan] ?? '') : 'Semua Bulan')
    . ($filterTahun > 0 ? ' ' . $filterTahun : ' (Semua Tahun)');

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Absensi Kumpulan</h2>
        <p>Tambahkan agenda kumpulan kapan saja beserta tanggal, jam, dan keterangan pembahasannya, lalu catat kehadiran anggota.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="latihan.php" class="btn btn-outline"><i class="fa-solid fa-person-running"></i> Absensi Latihan Rutin</a>
        <a href="kumpulan.php" class="btn btn-primary"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Absensi Program Kerja</a>
        <a href="<?= e($cetakUrl) ?>" class="btn btn-navy"><i class="fa-solid fa-print"></i> Cetak Rekap</a>
    </div>
</div>

<!-- Form Tambah / Edit Agenda Kumpulan (Kapan Saja) -->
<div class="card" style="border-color:<?= $editRow ? 'rgba(245,158,11,0.45)' : 'rgba(56,189,248,0.3)' ?>;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <h3 class="card-title">
                <i class="fa-solid <?= $editRow ? 'fa-pen-to-square' : 'fa-calendar-plus' ?>" style="color:#38bdf8;margin-right:6px;"></i>
                <?= $editRow ? 'Edit Agenda Kumpulan (' . e($editRow['kode_kegiatan']) . ')' : 'Tambah Agenda Kumpulan Baru' ?>
            </h3>
            <p class="card-subtitle">Isi tanggal, jam, dan keterangan membahas apa. Absensi otomatis tersedia setelah disimpan.</p>
        </div>
        <?php if ($editRow): ?>
            <a href="kumpulan.php?<?= e(build_kumpulan_redirect_query(['bulan' => $filterBulan, 'tahun' => $filterTahun, 'q' => $keyword])) ?>" class="btn btn-sm btn-outline">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST" action="kumpulan.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editRow ? 'update_kumpulan' : 'create_kumpulan' ?>">
            <?php if ($editRow): ?>
                <input type="hidden" name="id_kegiatan" value="<?= (int)$editRow['id_kegiatan'] ?>">
            <?php endif; ?>
            <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
            <input type="hidden" name="tahun" value="<?= $filterTahun ?>">
            <input type="hidden" name="q" value="<?= e($keyword) ?>">

            <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(190px, 1fr));gap:14px;">
                <div class="form-group">
                    <label for="kmp_tanggal">Tanggal Kumpulan <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="kmp_tanggal" name="tanggal" class="form-control" value="<?= e($editRow['tanggal'] ?? $today) ?>" required>
                </div>

                <div class="form-group">
                    <label for="kmp_waktu_mulai">Jam Mulai <span style="color:#e11d48;">*</span></label>
                    <input type="time" id="kmp_waktu_mulai" name="waktu_mulai" class="form-control" value="<?= e(isset($editRow['waktu_mulai']) ? substr($editRow['waktu_mulai'], 0, 5) : date('H:i')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="kmp_waktu_selesai">Jam Selesai (Opsional)</label>
                    <input type="time" id="kmp_waktu_selesai" name="waktu_selesai" class="form-control" value="<?= e(isset($editRow['waktu_selesai']) ? substr($editRow['waktu_selesai'], 0, 5) : '') ?>">
                    <small style="color:#94a3b8;font-size:11px;">Kosongkan untuk otomatis +2 jam.</small>
                </div>

                <div class="form-group">
                    <label for="kmp_lokasi">Tempat / Lokasi (Opsional)</label>
                    <input type="text" id="kmp_lokasi" name="lokasi" class="form-control" placeholder="Sekretariat UKM Olahraga Polinela" value="<?= e($editRow['lokasi'] ?? '') ?>">
                </div>

                <?php if ($editRow): ?>
                    <div class="form-group">
                        <label for="kmp_status">Status Absensi</label>
                        <select id="kmp_status" name="status_kegiatan" class="form-control">
                            <option value="Berlangsung" <?= ($editRow['status_kegiatan'] ?? '') === 'Berlangsung' ? 'selected' : '' ?>>Dibuka (Berlangsung)</option>
                            <option value="Selesai" <?= ($editRow['status_kegiatan'] ?? '') === 'Selesai' ? 'selected' : '' ?>>Ditutup (Selesai)</option>
                            <option value="Direncanakan" <?= ($editRow['status_kegiatan'] ?? '') === 'Direncanakan' ? 'selected' : '' ?>>Direncanakan</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="kmp_keterangan">Keterangan Kumpulan (Membahas Apa) <span style="color:#e11d48;">*</span></label>
                    <textarea id="kmp_keterangan" name="keterangan_kumpulan" rows="3" class="form-control" required placeholder="Contoh: Membahas persiapan Kongres Internal Olahraga, evaluasi jadwal latihan rutin tiap divisi, dan pembagian panitia."><?= e($editRow['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid <?= $editRow ? 'fa-save' : 'fa-plus' ?>"></i>
                    <span><?= $editRow ? 'Simpan Perubahan Kumpulan' : '+ Tambah Kumpulan & Buka Absen' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Filter & Daftar Agenda Kumpulan -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <h3 class="card-title">Daftar Agenda Kumpulan (<?= count($kumpulanList) ?>)</h3>
            <p class="card-subtitle">Periode: <strong><?= e(trim($periodeLabel)) ?></strong>. Klik <strong>Isi / Lihat Absen</strong> untuk mencatat kehadiran anggota.</p>
        </div>
    </div>
    <div class="card-body" style="padding-bottom:0;">
        <form method="GET" action="kumpulan.php" class="filter-bar" style="margin-bottom:16px;">
            <div class="filter-group" style="flex:2;">
                <label for="q_kmp">Cari Pembahasan / Lokasi</label>
                <input type="text" id="q_kmp" name="q" class="form-control" placeholder="Ketik topik pembahasan atau lokasi..." value="<?= e($keyword) ?>">
            </div>
            <div class="filter-group">
                <label for="bln_kmp">Bulan</label>
                <select id="bln_kmp" name="bulan" class="form-control" onchange="this.form.submit()">
                    <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>-- Semua Bulan --</option>
                    <?php foreach ($bulanList as $bNum => $bNama): ?>
                        <option value="<?= $bNum ?>" <?= $filterBulan === $bNum ? 'selected' : '' ?>><?= e($bNama) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="thn_kmp">Tahun</label>
                <select id="thn_kmp" name="tahun" class="form-control" onchange="this.form.submit()">
                    <option value="0" <?= $filterTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                    <?php foreach ($tahunList as $th): ?>
                        <option value="<?= $th ?>" <?= $filterTahun === $th ? 'selected' : '' ?>><?= $th ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="action-btns" style="align-self:flex-end;">
                <button type="submit" class="btn btn-navy"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="kumpulan.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:42px;">No</th>
                    <th style="width:175px;">Tanggal &amp; Jam</th>
                    <th>Pembahasan Kumpulan &amp; Lokasi</th>
                    <th style="width:130px;">Status Absen</th>
                    <th style="width:155px;">Kehadiran (H/I/S/A)</th>
                    <th style="width:270px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kumpulanList)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:28px;color:#94a3b8;">
                            Belum ada agenda kumpulan pada periode ini. Gunakan form di atas untuk menambahkan kumpulan baru kapan saja.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($kumpulanList as $idx => $km): ?>
                        <?php
                        $idKm     = (int)$km['id_kegiatan'];
                        $isOpen   = ($km['status_kegiatan'] === 'Berlangsung');
                        $isActive = ($selectedKumpulan && (int)$selectedKumpulan['id_kegiatan'] === $idKm);
                        $absenUrl = 'kumpulan.php?' . build_kumpulan_redirect_query([
                            'bulan' => $filterBulan,
                            'tahun' => $filterTahun,
                            'q'     => $keyword,
                        ], ['id_kegiatan' => $idKm]) . '#form-absensi';
                        $editUrl = 'kumpulan.php?' . build_kumpulan_redirect_query([
                            'bulan' => $filterBulan,
                            'tahun' => $filterTahun,
                            'q'     => $keyword,
                        ], ['edit' => $idKm]);
                        ?>
                        <tr style="<?= $isActive ? 'background:rgba(37,99,235,0.12);' : '' ?>">
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong style="color:#f8fafc;"><?= format_tanggal($km['tanggal'], true) ?></strong>
                                <div style="font-size:12px;color:#38bdf8;margin-top:2px;">
                                    <i class="fa-regular fa-clock"></i> <?= substr($km['waktu_mulai'], 0, 5) ?> - <?= substr($km['waktu_selesai'], 0, 5) ?> WIB
                                </div>
                                <div style="font-size:11px;color:#64748b;"><?= e($km['kode_kegiatan']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight:600;color:#f8fafc;line-height:1.45;"><?= nl2br(e($km['deskripsi'] ?: $km['nama_kegiatan'])) ?></div>
                                <div style="font-size:11.5px;color:#94a3b8;margin-top:4px;">
                                    <i class="fa-solid fa-location-dot"></i> <?= e($km['lokasi']) ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($isOpen): ?>
                                    <span class="badge badge-success">Absen Dibuka</span>
                                <?php elseif ($km['status_kegiatan'] === 'Selesai'): ?>
                                    <span class="badge badge-secondary">Ditutup / Selesai</span>
                                <?php else: ?>
                                    <span class="badge badge-warning"><?= e($km['status_kegiatan']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$km['total_tercatat'] > 0): ?>
                                    <span class="badge badge-success"><?= (int)$km['jml_hadir'] ?> H</span>
                                    <span class="badge badge-info"><?= (int)$km['jml_izin'] ?> I</span>
                                    <span class="badge badge-warning"><?= (int)$km['jml_sakit'] ?> S</span>
                                    <span class="badge badge-danger"><?= (int)$km['jml_alpa'] ?> A</span>
                                <?php else: ?>
                                    <span style="color:#64748b;font-size:12px;">Belum diisi</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="<?= e($absenUrl) ?>" class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-navy' ?>">
                                        <?= $isActive ? 'Sedang Dibuka' : 'Isi / Lihat Absen' ?>
                                    </a>
                                    <form method="POST" action="kumpulan.php" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id_kegiatan" value="<?= $idKm ?>">
                                        <input type="hidden" name="new_status" value="<?= $isOpen ? 'Selesai' : 'Berlangsung' ?>">
                                        <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
                                        <input type="hidden" name="tahun" value="<?= $filterTahun ?>">
                                        <input type="hidden" name="q" value="<?= e($keyword) ?>">
                                        <button type="submit" class="btn btn-sm <?= $isOpen ? 'btn-outline' : 'btn-success' ?>" style="<?= $isOpen ? 'border-color:rgba(245,158,11,0.5);color:#fbbf24;' : '' ?>">
                                            <?= $isOpen ? 'Tutup' : 'Buka' ?>
                                        </button>
                                    </form>
                                    <a href="<?= e($editUrl) ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <form method="POST" action="kumpulan.php" style="margin:0;" onsubmit="return confirm('Hapus agenda kumpulan tanggal <?= e(format_tanggal($km['tanggal'])) ?> beserta catatan absensinya?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_kumpulan">
                                        <input type="hidden" name="id_kegiatan" value="<?= $idKm ?>">
                                        <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
                                        <input type="hidden" name="tahun" value="<?= $filterTahun ?>">
                                        <input type="hidden" name="q" value="<?= e($keyword) ?>">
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

<!-- Formulir Pencatatan Kehadiran Kumpulan Terpilih -->
<?php if ($selectedKumpulan): ?>
    <?php $selOpen = ($selectedKumpulan['status_kegiatan'] === 'Berlangsung'); ?>
    <div id="form-absensi" class="card" style="border-color:rgba(59,130,246,0.35);">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
            <div style="flex:1;min-width:260px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                    <h3 class="card-title" style="margin:0;">Formulir Absensi Kumpulan</h3>
                    <span class="badge <?= $selOpen ? 'badge-success' : 'badge-secondary' ?>">
                        <?= $selOpen ? 'Absen Dibuka (Anggota Bisa Presensi)' : 'Ditutup / Selesai' ?>
                    </span>
                </div>
                <div style="font-size:12.5px;color:#94a3b8;margin-top:4px;">
                    Tanggal: <strong><?= format_tanggal($selectedKumpulan['tanggal'], true) ?></strong> &bull;
                    Jam: <strong><?= substr($selectedKumpulan['waktu_mulai'], 0, 5) ?> - <?= substr($selectedKumpulan['waktu_selesai'], 0, 5) ?> WIB</strong> &bull;
                    Lokasi: <strong><?= e($selectedKumpulan['lokasi']) ?></strong>
                </div>
                <div style="margin-top:10px;padding:10px 14px;border-radius:8px;background:rgba(15,23,42,0.65);border-left:4px solid #38bdf8;font-size:13px;color:#e2e8f0;">
                    <strong style="color:#38bdf8;">Pembahasan Kumpulan:</strong><br>
                    <?= nl2br(e($selectedKumpulan['deskripsi'] ?: $selectedKumpulan['nama_kegiatan'])) ?>
                </div>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <form method="POST" action="kumpulan.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedKumpulan['id_kegiatan'] ?>">
                    <input type="hidden" name="new_status" value="<?= $selOpen ? 'Selesai' : 'Berlangsung' ?>">
                    <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
                    <input type="hidden" name="tahun" value="<?= $filterTahun ?>">
                    <input type="hidden" name="q" value="<?= e($keyword) ?>">
                    <button type="submit" class="btn btn-sm <?= $selOpen ? 'btn-outline' : 'btn-success' ?>" style="<?= $selOpen ? 'border-color:rgba(245,158,11,0.5);color:#fbbf24;' : '' ?>">
                        <i class="fa-solid <?= $selOpen ? 'fa-lock' : 'fa-lock-open' ?>"></i>
                        <?= $selOpen ? 'Tutup Absen' : 'Buka Absen' ?>
                    </button>
                </form>
                <button type="button" class="btn btn-sm btn-outline" onclick="markAllHadir()">&#10003; Tandai Semua Hadir</button>
            </div>
        </div>

        <div class="card-body" style="padding-bottom:10px;">
            <input type="text" id="filterAnggotaKmp" class="form-control" style="max-width:360px;" placeholder="Cari cepat nama, NPM, atau divisi anggota..." onkeyup="filterKumpulanAnggota()">
        </div>

        <form method="POST" action="kumpulan.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_absensi">
            <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedKumpulan['id_kegiatan'] ?>">
            <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
            <input type="hidden" name="tahun" value="<?= $filterTahun ?>">
            <input type="hidden" name="q" value="<?= e($keyword) ?>">

            <div class="table-responsive">
                <table class="table" id="tabelAbsenKumpulan">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NPM &amp; ID Anggota</th>
                            <th>Nama Lengkap Anggota</th>
                            <th>Divisi &amp; Jabatan</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan / Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($anggotaAbsensi as $i => $ag): ?>
                            <?php
                            $idAgt = (int)$ag['id_anggota'];
                            $curSt = $ag['status_kehadiran'] ?? 'Hadir';
                            $searchData = strtolower($ag['nama_lengkap'] . ' ' . $ag['npm'] . ' ' . $ag['kode_anggota'] . ' ' . ($ag['nama_divisi'] ?? ''));
                            ?>
                            <tr class="kmp-agt-row" data-search="<?= e($searchData) ?>">
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= e($ag['npm']) ?></strong>
                                    <div style="font-size:11.5px;color:#94a3b8;"><?= e($ag['kode_anggota']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($ag['nama_lengkap']) ?></strong>
                                    <?php if ($ag['waktu_absen']): ?>
                                        <div style="font-size:11px;color:#059669;">Tercatat: <?= e($ag['waktu_absen']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= e($ag['nama_divisi'] ?? 'Umum') ?></span>
                                    <?php if (!empty($ag['nama_jabatan'])): ?>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;"><?= e($ag['nama_jabatan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="absensi-status-group">
                                        <label class="absensi-radio-label status-hadir">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Hadir" <?= $curSt === 'Hadir' ? 'checked' : '' ?>> Hadir
                                        </label>
                                        <label class="absensi-radio-label status-izin">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Izin" <?= $curSt === 'Izin' ? 'checked' : '' ?>> Izin
                                        </label>
                                        <label class="absensi-radio-label status-sakit">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Sakit" <?= $curSt === 'Sakit' ? 'checked' : '' ?>> Sakit
                                        </label>
                                        <label class="absensi-radio-label status-alpa">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Alpa" <?= $curSt === 'Alpa' ? 'checked' : '' ?>> Alpa
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $idAgt ?>]" class="form-control" style="padding:6px 10px;font-size:12.5px;" placeholder="Catatan kehadiran..." value="<?= e($ag['keterangan'] ?? '') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-body" style="border-top:1px solid rgba(255,255,255,0.08);display:flex;justify-content:flex-end;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Absensi Kumpulan</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Rekapitulasi Kehadiran Kumpulan per Anggota -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">Rekap Kehadiran Kumpulan (<?= e(trim($periodeLabel)) ?>)</h3>
            <p class="card-subtitle">Rekap partisipasi anggota pada seluruh agenda kumpulan sesuai filter bulan &amp; tahun.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <span class="badge badge-info">Total Kumpulan: <?= count($kumpulanList) ?></span>
            <span class="badge badge-success">Hadir: <?= $sumHadir ?></span>
            <span class="badge badge-primary">Izin: <?= $sumIzin ?></span>
            <span class="badge badge-warning">Sakit: <?= $sumSakit ?></span>
            <span class="badge badge-danger">Alpa: <?= $sumAlpa ?></span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NPM / ID</th>
                    <th>Nama Anggota</th>
                    <th>Divisi</th>
                    <th>Hadir</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Alpa</th>
                    <th>Total Sesi</th>
                    <th>Persentase Hadir</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapAnggota as $idx => $rk): ?>
                    <?php
                    $tot = (int)$rk['total_sesi'];
                    $hdr = (int)$rk['jml_hadir'];
                    $pct = $tot > 0 ? round(($hdr / $tot) * 100) : 0;
                    ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td>
                            <strong><?= e($rk['npm']) ?></strong>
                            <div style="font-size:11.5px;color:#94a3b8;"><?= e($rk['kode_anggota']) ?></div>
                        </td>
                        <td><strong><?= e($rk['nama_lengkap']) ?></strong></td>
                        <td><?= e($rk['nama_divisi'] ?? '-') ?></td>
                        <td><span class="badge badge-success"><?= $hdr ?></span></td>
                        <td><span class="badge badge-info"><?= (int)$rk['jml_izin'] ?></span></td>
                        <td><span class="badge badge-warning"><?= (int)$rk['jml_sakit'] ?></span></td>
                        <td><span class="badge badge-danger"><?= (int)$rk['jml_alpa'] ?></span></td>
                        <td><strong><?= $tot ?></strong></td>
                        <td><strong><?= $pct ?>%</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function filterKumpulanAnggota() {
    var q = (document.getElementById('filterAnggotaKmp').value || '').toLowerCase().trim();
    document.querySelectorAll('.kmp-agt-row').forEach(function(row) {
        var hay = row.getAttribute('data-search') || '';
        row.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
    });
}
if (typeof markAllHadir !== 'function') {
    function markAllHadir() {
        document.querySelectorAll('input[type="radio"][value="Hadir"]').forEach(function(r) {
            r.checked = true;
        });
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
