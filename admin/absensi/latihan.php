<?php
/**
 * Manajemen Absensi Latihan Rutin UKM Olahraga (Per Divisi)
 * - Mode 1 (Default): Daftar Divisi dengan ringkasan jadwal, status hari ini, dan statistik bulanan.
 * - Mode 2 (Divisi Dipilih): Pemilih tanggal jadwal divisi tersebut, formulir absensi, dan rekap per tanggal/bulan.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/latihan_rutin_helper.php';

$pageTitle  = 'Absensi Latihan Rutin';
$activeMenu = 'absensi_latihan';

// Tutup otomatis sesi Latihan Rutin yang sudah melewati jam selesai
auto_tutup_sesi_latihan_lewat_waktu($pdo);

$today      = date('Y-m-d');
$bulanList  = daftar_bulan_indonesia();
$divisiOpts = $pdo->query("SELECT * FROM divisi ORDER BY id_divisi ASC")->fetchAll();
$divisiMap  = [];
foreach ($divisiOpts as $dv) {
    $divisiMap[(int)$dv['id_divisi']] = $dv;
}

/**
 * Membangun query string untuk mempertahankan filter bulan, tahun, tanggal & divisi saat redirect.
 */
function build_latihan_redirect_query(array $source, array $extra = []): string
{
    $bulan     = max(1, min(12, (int)($source['bulan'] ?? date('n'))));
    $tahun     = max(2020, min(2100, (int)($source['tahun'] ?? date('Y'))));
    $idDivisi  = max(0, (int)($source['id_divisi'] ?? 0));
    $tglDari   = trim((string)($source['tgl_dari'] ?? ''));
    $tglSampai = trim((string)($source['tgl_sampai'] ?? ''));

    $params = [
        'bulan'     => $bulan,
        'tahun'     => $tahun,
        'id_divisi' => $idDivisi,
    ];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDari)) {
        $params['tgl_dari'] = $tglDari;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSampai)) {
        $params['tgl_sampai'] = $tglSampai;
    }
    foreach ($extra as $k => $v) {
        if ($v !== null && $v !== '') {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
}

// ============================================================================
// HANDLER POST (BUKA ABSEN, TUTUP ABSEN, SIMPAN ABSENSI)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. Buka Absensi Sesi Latihan Rutin
    if ($action === 'buka_absen') {
        $idDiv = (int)($_POST['sesi_divisi'] ?? ($_POST['id_divisi'] ?? 0));
        $tgl   = trim((string)($_POST['sesi_tanggal'] ?? $today));

        if ($idDiv > 0 && isset($divisiMap[$idDiv]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $divRow = $divisiMap[$idDiv];
            $parsed = parse_jadwal_rutin_divisi($divRow);
            if ($tgl < $today || ($tgl === $today && date('H:i:s') > $parsed['jam_selesai'])) {
                set_flash('warning', 'Sesi latihan tanggal ' . format_tanggal($tgl) . ' sudah melewati jam tutup (' . substr($parsed['jam_selesai'], 0, 5) . ' WIB). Anda masih dapat mengisi atau memperbarui absensi di formulir sesi.');
            } else {
                ensure_sesi_latihan_rutin($pdo, $divRow, $tgl, 'Berlangsung');
                set_flash(
                    'success',
                    'Absensi Latihan Rutin ' . $divRow['nama_divisi'] . ' (' . format_tanggal($tgl) . ') berhasil dibuka sampai pukul ' . substr($parsed['jam_selesai'], 0, 5) . ' WIB.'
                );
            }
        } else {
            set_flash('danger', 'Data divisi atau tanggal sesi latihan tidak valid.');
        }

        $qs = build_latihan_redirect_query($_POST, [
            'id_divisi'    => $idDiv,
            'sesi_tanggal' => $tgl,
        ]);
        header('Location: latihan.php?' . $qs . '#form-absensi');
        exit;
    }

    // 2. Tutup Absensi Sesi Latihan Rutin
    if ($action === 'tutup_absen') {
        $idKeg = (int)($_POST['id_kegiatan'] ?? 0);
        $idDiv = (int)($_POST['sesi_divisi'] ?? 0);
        $tgl   = trim((string)($_POST['sesi_tanggal'] ?? ''));

        if ($idKeg > 0) {
            $pdo->prepare("UPDATE kegiatan SET status_kegiatan = 'Selesai' WHERE id_kegiatan = :id AND jenis_kegiatan = 'Latihan Rutin'")
                ->execute([':id' => $idKeg]);
            set_flash('info', 'Absensi Latihan Rutin berhasil ditutup.');
        } elseif ($idDiv > 0 && isset($divisiMap[$idDiv]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            ensure_sesi_latihan_rutin($pdo, $divisiMap[$idDiv], $tgl, 'Selesai');
            set_flash('info', 'Absensi Latihan Rutin ' . $divisiMap[$idDiv]['nama_divisi'] . ' berhasil ditutup.');
        }

        $retDiv = (int)($_POST['id_divisi'] ?? 0);
        $qs = build_latihan_redirect_query($_POST, [
            'id_divisi'    => $retDiv,
            'sesi_tanggal' => ($retDiv > 0 && $tgl !== '') ? $tgl : null,
        ]);
        header('Location: latihan.php?' . $qs);
        exit;
    }

    // 3. Simpan / Perbarui Data Absensi Latihan Rutin
    if ($action === 'save_absensi') {
        $idKeg     = (int)($_POST['id_kegiatan'] ?? 0);
        $idDiv     = (int)($_POST['sesi_divisi'] ?? ($_POST['id_divisi'] ?? 0));
        $tgl       = trim((string)($_POST['sesi_tanggal'] ?? ''));
        $statusMap = $_POST['status'] ?? [];
        $ketMap    = $_POST['keterangan'] ?? [];

        if ($idKeg <= 0 && $idDiv > 0 && isset($divisiMap[$idDiv]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $divRow = $divisiMap[$idDiv];
            $parsed = parse_jadwal_rutin_divisi($divRow);
            $isPast = ($tgl < $today) || ($tgl === $today && date('H:i:s') > $parsed['jam_selesai']);
            $sesiRow = ensure_sesi_latihan_rutin($pdo, $divRow, $tgl, $isPast ? 'Selesai' : 'Berlangsung');
            $idKeg = (int)($sesiRow['id_kegiatan'] ?? 0);
        }

        if ($idKeg > 0 && !empty($statusMap)) {
            $pdo->beginTransaction();
            try {
                $stmtUpsert = $pdo->prepare("
                    INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, waktu_absen, keterangan)
                    VALUES (:keg, :agt, 'Latihan Rutin', :st, NOW(), :ket)
                    ON DUPLICATE KEY UPDATE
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
                    $ket = trim((string)($ketMap[$idAgt] ?? ''));

                    $stmtUpsert->execute([
                        ':keg' => $idKeg,
                        ':agt' => $idAgt,
                        ':st'  => $validSt,
                        ':ket' => $ket,
                    ]);
                }

                $pdo->commit();
                set_flash('success', 'Data absensi latihan rutin berhasil disimpan ke database MySQL.');
            } catch (Exception $ex) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal menyimpan absensi: ' . $ex->getMessage());
            }
        } else {
            set_flash('warning', 'Tidak ada data anggota yang disimpan.');
        }

        $qs = build_latihan_redirect_query($_POST, [
            'id_divisi'     => $idDiv,
            'sesi_tanggal'  => $tgl !== '' ? $tgl : null,
            'id_kegiatan'   => $idDiv <= 0 ? $idKeg : null,
            'semua_anggota' => !empty($_POST['semua_anggota']) ? '1' : null,
        ]);
        header('Location: latihan.php?' . $qs . '#form-absensi');
        exit;
    }
}

// ============================================================================
// PARAMETER FILTER & DETEKSI MODE (DAFTAR DIVISI vs DIVISI TERPILIH)
// ============================================================================
$paramIdKeg   = (int)($_GET['id_kegiatan'] ?? 0);
$filterDivisi = max(0, (int)($_GET['id_divisi'] ?? ($_GET['sesi_divisi'] ?? 0)));
$sesiTanggal  = trim((string)($_GET['sesi_tanggal'] ?? ''));
$semuaAnggota = (($_GET['semua_anggota'] ?? '0') === '1');

$kegFromParam = null;
if ($paramIdKeg > 0) {
    $stKParam = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Latihan Rutin'");
    $stKParam->execute([':id' => $paramIdKeg]);
    $kegFromParam = $stKParam->fetch();
    if ($kegFromParam) {
        if ($sesiTanggal === '') {
            $sesiTanggal = (string)$kegFromParam['tanggal'];
        }
        if ($filterDivisi === 0) {
            $filterDivisi = (int)($kegFromParam['id_divisi'] ?? 0);
        }
    }
}

if (isset($_GET['bulan'])) {
    $bulan = max(1, min(12, (int)$_GET['bulan']));
} elseif ($kegFromParam) {
    $bulan = (int)date('n', strtotime($kegFromParam['tanggal']));
} else {
    $bulan = (int)date('n');
}

if (isset($_GET['tahun'])) {
    $tahun = max(2020, min(2100, (int)$_GET['tahun']));
} elseif ($kegFromParam) {
    $tahun = (int)date('Y', strtotime($kegFromParam['tanggal']));
} else {
    $tahun = (int)date('Y');
}

// Validasi divisi terpilih
$selectedDivisi = ($filterDivisi > 0 && isset($divisiMap[$filterDivisi])) ? $divisiMap[$filterDivisi] : null;
if (!$selectedDivisi) {
    $filterDivisi = 0;
}

$defaultTglDari   = sprintf('%04d-%02d-01', $tahun, $bulan);
$defaultTglSampai = date('Y-m-t', strtotime($defaultTglDari));

$tglDariIn   = trim((string)($_GET['tgl_dari'] ?? ''));
$tglSampaiIn = trim((string)($_GET['tgl_sampai'] ?? ''));
$tglDari     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDariIn) ? $tglDariIn : $defaultTglDari;
$tglSampai   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSampaiIn) ? $tglSampaiIn : $defaultTglSampai;
if ($tglSampai < $tglDari) {
    $tglSampai = $tglDari;
}

$tahunList = range((int)date('Y') - 2, (int)date('Y') + 2);
if (!in_array($tahun, $tahunList, true)) {
    $tahunList[] = $tahun;
    sort($tahunList);
}

// ============================================================================
// DATA MODE A: DAFTAR DIVISI (JIKA BELUM MEMILIH DIVISI)
// ============================================================================
$divisiCardsData = [];
if (!$selectedDivisi) {
    // Hitung jumlah anggota aktif (non-Pembina) per divisi dalam 1 query
    $memberCounts = [];
    $stCnt = $pdo->query("
        SELECT a.id_divisi, COUNT(*) AS jml
        FROM anggota a
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
          AND a.id_divisi IS NOT NULL
        GROUP BY a.id_divisi
    ");
    if ($stCnt) {
        foreach ($stCnt->fetchAll() as $cr) {
            $memberCounts[(int)$cr['id_divisi']] = (int)$cr['jml'];
        }
    }

    // Generate slot seluruh divisi dalam 1 panggilan saja lalu kelompokkan
    $allMonthSlots = generate_jadwal_latihan_bulanan($pdo, $tahun, $bulan, 0, $defaultTglDari, $defaultTglSampai);
    $slotsByDiv    = [];
    foreach ($allMonthSlots as $sl) {
        $slotsByDiv[(int)$sl['id_divisi']][] = $sl;
    }

    $todaySlotsByDiv = [];
    if ($tahun === (int)date('Y') && $bulan === (int)date('n')) {
        foreach ($allMonthSlots as $sl) {
            if ($sl['tanggal'] === $today) {
                $todaySlotsByDiv[(int)$sl['id_divisi']] = $sl;
            }
        }
    } else {
        $todayCheck = generate_jadwal_latihan_bulanan($pdo, (int)date('Y'), (int)date('n'), 0, $today, $today);
        foreach ($todayCheck as $sl) {
            $todaySlotsByDiv[(int)$sl['id_divisi']] = $sl;
        }
    }

    foreach ($divisiOpts as $dv) {
        $idD       = (int)$dv['id_divisi'];
        $parsed    = parse_jadwal_rutin_divisi($dv);
        $divSlots  = $slotsByDiv[$idD] ?? [];
        $todaySlot = $todaySlotsByDiv[$idD] ?? null;

        $sesiTerisi = 0;
        $totH = 0;
        $totI = 0;
        $totS = 0;
        $totA = 0;
        foreach ($divSlots as $ds) {
            if ((int)$ds['total_tercatat'] > 0) {
                $sesiTerisi++;
            }
            $totH += (int)$ds['jml_hadir'];
            $totI += (int)$ds['jml_izin'];
            $totS += (int)$ds['jml_sakit'];
            $totA += (int)$ds['jml_alpa'];
        }

        $divisiCardsData[] = [
            'divisi'        => $dv,
            'parsed'        => $parsed,
            'total_anggota' => $memberCounts[$idD] ?? 0,
            'total_jadwal'  => count($divSlots),
            'sesi_terisi'   => $sesiTerisi,
            'tot_hadir'     => $totH,
            'tot_izin'      => $totI,
            'tot_sakit'     => $totS,
            'tot_alpa'      => $totA,
            'today_slot'    => $todaySlot,
        ];
    }
}

// ============================================================================
// DATA MODE B: ABSENSI KHUSUS DIVISI TERPILIH
// ============================================================================
$divisiSlots      = [];
$selectedSlot     = null;
$anggotaAbsensi   = [];
$rekapAnggota     = [];
$parsedSelected   = null;
$sumHadir = $sumIzin = $sumSakit = $sumAlpa = 0;
$sesiTercatatCount = 0;

if ($selectedDivisi) {
    $parsedSelected = parse_jadwal_rutin_divisi($selectedDivisi);
    $divisiSlots    = generate_jadwal_latihan_bulanan($pdo, $tahun, $bulan, $filterDivisi, $tglDari, $tglSampai);

    // Pilih tanggal sesi aktif (dari parameter URL, hari ini, terdekat, atau terakhir)
    if ($sesiTanggal !== '') {
        foreach ($divisiSlots as $sl) {
            if (($paramIdKeg > 0 && (int)$sl['id_kegiatan'] === $paramIdKeg) || $sl['tanggal'] === $sesiTanggal) {
                $selectedSlot = $sl;
                break;
            }
        }
        if (!$selectedSlot && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sesiTanggal)) {
            $probe = generate_jadwal_latihan_bulanan($pdo, (int)date('Y', strtotime($sesiTanggal)), (int)date('n', strtotime($sesiTanggal)), $filterDivisi, $sesiTanggal, $sesiTanggal);
            if (!empty($probe)) {
                $selectedSlot = $probe[0];
            }
        }
    }

    if (!$selectedSlot && !empty($divisiSlots)) {
        foreach ($divisiSlots as $sl) {
            if ($sl['tanggal'] === $today) {
                $selectedSlot = $sl;
                break;
            }
        }
        if (!$selectedSlot) {
            foreach ($divisiSlots as $sl) {
                if ($sl['tanggal'] >= $today) {
                    $selectedSlot = $sl;
                    break;
                }
            }
        }
        if (!$selectedSlot) {
            $selectedSlot = end($divisiSlots);
        }
    }

    if ($selectedSlot) {
        $selIdKeg = (int)$selectedSlot['id_kegiatan'];
        $sqlAgt = "
            SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.id_divisi, d.nama_divisi,
                   ab.status_kehadiran, ab.keterangan, ab.waktu_absen
            FROM anggota a
            LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.id_kegiatan = :keg
            WHERE a.status_keanggotaan = 'Aktif'
              AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
        ";
        $agtParams = [':keg' => $selIdKeg];

        if (!$semuaAnggota) {
            $sqlAgt .= " AND (a.id_divisi = :div_only OR ab.id_absensi IS NOT NULL)";
            $agtParams[':div_only'] = $filterDivisi;
        }

        $sqlAgt .= " ORDER BY (a.id_divisi = :div_prio) DESC, a.nama_lengkap ASC";
        $agtParams[':div_prio'] = $filterDivisi;

        $stmtAgt = $pdo->prepare($sqlAgt);
        $stmtAgt->execute($agtParams);
        $anggotaAbsensi = $stmtAgt->fetchAll();
    }

    // Rekap khusus anggota aktif divisi ini sesuai tanggal & bulan terpilih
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
        LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.tipe_absensi = 'Latihan Rutin'
        LEFT JOIN kegiatan k ON ab.id_kegiatan = k.id_kegiatan
            AND k.jenis_kegiatan = 'Latihan Rutin'
            AND k.id_divisi = :kdiv_filter
            AND k.tanggal BETWEEN :d1 AND :d2
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
          AND a.id_divisi = :div_filter
        GROUP BY a.id_anggota
        ORDER BY jml_hadir DESC, a.nama_lengkap ASC
    ");
    $stRekap->execute([
        ':kdiv_filter' => $filterDivisi,
        ':d1'          => $tglDari,
        ':d2'          => $tglSampai,
        ':div_filter'  => $filterDivisi,
    ]);
    $rekapAnggota = $stRekap->fetchAll();

    foreach ($rekapAnggota as $rk) {
        $sumHadir += (int)$rk['jml_hadir'];
        $sumIzin  += (int)$rk['jml_izin'];
        $sumSakit += (int)$rk['jml_sakit'];
        $sumAlpa  += (int)$rk['jml_alpa'];
    }
    $sesiTercatatCount = count(array_filter($divisiSlots, function ($sl) {
        return (int)$sl['total_tercatat'] > 0;
    }));
}

$cetakUrl = BASE_URL . '/admin/laporan/index.php?' . http_build_query([
    'jenis'       => 'absensi_latihan',
    'tgl_mulai'   => $tglDari,
    'tgl_selesai' => $tglSampai,
    'id_divisi'   => $filterDivisi,
]);

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2><?= $selectedDivisi ? 'Absensi Latihan Rutin: ' . e($selectedDivisi['nama_divisi']) : 'Absensi Latihan Rutin per Divisi' ?></h2>
        <p>
            <?= $selectedDivisi
                ? 'Pilih tanggal latihan divisi ini, buka absen sesuai jam latihan, dan pantau rekap per tanggal & bulan.'
                : 'Pilih divisi cabang olahraga untuk membuka absensi, mencatat kehadiran, dan melihat rekap bulanan.' ?>
        </p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if ($selectedDivisi): ?>
            <a href="latihan.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Semua Divisi
            </a>
        <?php endif; ?>
        <a href="kumpulan.php" class="btn btn-outline"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Absensi Program Kerja</a>
        <a href="<?= BASE_URL ?>/admin/divisi/index.php" class="btn btn-outline"><i class="fa-solid fa-calendar-week"></i> Atur Jadwal Divisi</a>
        <a href="<?= e($cetakUrl) ?>" class="btn btn-navy"><i class="fa-solid fa-print"></i> Cetak Rekap</a>
    </div>
</div>

<?php if (!$selectedDivisi): ?>
    <!-- ====================================================================== -->
    <!-- MODE A: DAFTAR DIVISI (PILIH DIVISI UNTUK MEMBUKA ABSENSI RUTIN)       -->
    <!-- ====================================================================== -->
    <div class="card">
        <div class="card-body">
            <form method="GET" action="latihan.php" class="filter-bar" style="margin-bottom:0;">
                <div class="filter-group">
                    <label for="bulan_list">Bulan Rekap</label>
                    <select id="bulan_list" name="bulan" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($bulanList as $bNum => $bNama): ?>
                            <option value="<?= $bNum ?>" <?= $bNum === $bulan ? 'selected' : '' ?>><?= e($bNama) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="tahun_list">Tahun</label>
                    <select id="tahun_list" name="tahun" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($tahunList as $th): ?>
                            <option value="<?= $th ?>" <?= $th === $tahun ? 'selected' : '' ?>><?= $th ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="action-btns" style="align-self:flex-end;">
                    <a href="latihan.php" class="btn btn-outline">Reset Bulan Ini</a>
                </div>
            </form>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(310px, 1fr));gap:18px;margin-bottom:24px;">
        <?php foreach ($divisiCardsData as $card): ?>
            <?php
            $dv        = $card['divisi'];
            $p         = $card['parsed'];
            $idD       = (int)$dv['id_divisi'];
            $todaySlot = $card['today_slot'];
            $todayEv   = $todaySlot ? $todaySlot['eval'] : null;
            $masukUrl  = 'latihan.php?' . http_build_query([
                'id_divisi' => $idD,
                'bulan'     => $bulan,
                'tahun'     => $tahun,
            ]);
            ?>
            <div class="card" style="margin-bottom:0;display:flex;flex-direction:column;justify-content:space-between;border-color:<?= ($todayEv && $todayEv['member_can_attend']) ? 'rgba(16,185,129,0.45)' : 'rgba(148,163,184,0.16)' ?>;">
                <div class="card-body" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;height:100%;">
                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
                            <span class="badge badge-info"><?= e($dv['kode_divisi']) ?></span>
                            <?php if ($todayEv): ?>
                                <span class="badge <?= e($todayEv['badge']) ?>"><?= e($todayEv['label']) ?></span>
                            <?php elseif (empty($p['hari_nums'])): ?>
                                <span class="badge badge-secondary">Jadwal Belum Diatur</span>
                            <?php else: ?>
                                <span class="badge badge-secondary"><?= $card['total_anggota'] ?> Anggota</span>
                            <?php endif; ?>
                        </div>

                        <h3 style="margin:0 0 6px;font-size:17px;color:#f8fafc;"><?= e($dv['nama_divisi']) ?></h3>

                        <div style="font-size:13px;color:#38bdf8;font-weight:600;">
                            <i class="fa-regular fa-calendar"></i> <?= e($p['label_jadwal']) ?>
                        </div>
                        <div style="font-size:12px;color:#94a3b8;margin-top:4px;">
                            <i class="fa-solid fa-location-dot"></i> <?= e($p['lokasi']) ?>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:8px;margin-top:14px;padding:10px;border-radius:10px;background:rgba(15,23,42,0.55);border:1px solid rgba(148,163,184,0.12);text-align:center;">
                            <div>
                                <div style="font-size:16px;font-weight:700;color:#f8fafc;"><?= $card['total_anggota'] ?></div>
                                <div style="font-size:11px;color:#94a3b8;">Anggota</div>
                            </div>
                            <div>
                                <div style="font-size:16px;font-weight:700;color:#38bdf8;"><?= $card['total_jadwal'] ?></div>
                                <div style="font-size:11px;color:#94a3b8;">Jadwal <?= e($bulanList[$bulan] ?? '') ?></div>
                            </div>
                            <div>
                                <div style="font-size:16px;font-weight:700;color:#34d399;"><?= $card['sesi_terisi'] ?></div>
                                <div style="font-size:11px;color:#94a3b8;">Sesi Terisi</div>
                            </div>
                        </div>

                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;font-size:11.5px;color:#94a3b8;align-items:center;">
                            <span>Rekap <?= e($bulanList[$bulan] ?? '') ?>:</span>
                            <span class="badge badge-success"><?= $card['tot_hadir'] ?> H</span>
                            <span class="badge badge-info"><?= $card['tot_izin'] ?> I</span>
                            <span class="badge badge-warning"><?= $card['tot_sakit'] ?> S</span>
                            <span class="badge badge-danger"><?= $card['tot_alpa'] ?> A</span>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;padding-top:10px;border-top:1px solid rgba(255,255,255,0.08);">
                        <?php if ($todayEv && $todayEv['can_open']): ?>
                            <form method="POST" action="latihan.php" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="buka_absen">
                                <input type="hidden" name="sesi_divisi" value="<?= $idD ?>">
                                <input type="hidden" name="sesi_tanggal" value="<?= e($today) ?>">
                                <input type="hidden" name="bulan" value="<?= (int)date('n') ?>">
                                <input type="hidden" name="tahun" value="<?= (int)date('Y') ?>">
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="fa-solid fa-lock-open"></i> Buka Absen Hari Ini
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($todayEv && $todayEv['can_close']): ?>
                            <form method="POST" action="latihan.php" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="tutup_absen">
                                <input type="hidden" name="id_kegiatan" value="<?= (int)$todaySlot['id_kegiatan'] ?>">
                                <input type="hidden" name="sesi_divisi" value="<?= $idD ?>">
                                <input type="hidden" name="sesi_tanggal" value="<?= e($today) ?>">
                                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <input type="hidden" name="id_divisi" value="0">
                                <button type="submit" class="btn btn-sm btn-outline" style="border-color:rgba(245,158,11,0.5);color:#fbbf24;">
                                    <i class="fa-solid fa-lock"></i> Tutup Absen
                                </button>
                            </form>
                        <?php endif; ?>

                        <a href="<?= e($masukUrl) ?>" class="btn btn-sm btn-primary" style="flex:1;justify-content:center;">
                            <span>Buka Absensi Divisi</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <!-- ====================================================================== -->
    <!-- MODE B: ABSENSI KHUSUS DIVISI TERPILIH                                 -->
    <!-- ====================================================================== -->

    <!-- Navigasi Cepat Antar Divisi -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
        <?php foreach ($divisiOpts as $dvTab): ?>
            <?php
            $idTab = (int)$dvTab['id_divisi'];
            $tabUrl = 'latihan.php?' . http_build_query([
                'id_divisi' => $idTab,
                'bulan'     => $bulan,
                'tahun'     => $tahun,
            ]);
            ?>
            <a href="<?= e($tabUrl) ?>" class="btn btn-sm <?= $idTab === $filterDivisi ? 'btn-primary' : 'btn-outline' ?>">
                <?= e($dvTab['nama_divisi']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Header Info Jadwal Rutin Divisi Terpilih -->
    <div class="card" style="border-color:rgba(56,189,248,0.3);background:linear-gradient(135deg, rgba(15,23,42,0.95) 0%, rgba(30,58,138,0.4) 100%);">
        <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;">
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                    <span class="badge badge-info"><?= e($selectedDivisi['kode_divisi']) ?></span>
                    <span style="font-size:12px;color:#93c5fd;font-weight:600;">Jadwal Rutin Divisi</span>
                </div>
                <h3 style="margin:0;font-size:18px;color:#ffffff;"><?= e($selectedDivisi['nama_divisi']) ?></h3>
                <div style="font-size:13px;color:#cbd5e1;margin-top:4px;">
                    <i class="fa-regular fa-calendar"></i> <?= e($parsedSelected['label_jadwal']) ?> &bull;
                    <i class="fa-regular fa-clock"></i> Jam Absen: <?= e(substr($parsedSelected['jam_mulai'], 0, 5)) ?> - <?= e(substr($parsedSelected['jam_selesai'], 0, 5)) ?> WIB &bull;
                    <i class="fa-solid fa-location-dot"></i> <?= e($parsedSelected['lokasi']) ?>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>/admin/divisi/index.php?edit=<?= $filterDivisi ?>" class="btn btn-sm btn-outline">
                    <i class="fa-solid fa-pen"></i> Ubah Jadwal
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Bulan, Tahun & Rentang Tanggal Khusus Divisi Ini -->
    <div class="card">
        <div class="card-body">
            <form method="GET" action="latihan.php" id="filterLatihanForm" class="filter-bar" style="margin-bottom:0;">
                <input type="hidden" name="id_divisi" value="<?= $filterDivisi ?>">

                <div class="filter-group">
                    <label for="filter_bulan">Bulan</label>
                    <select id="filter_bulan" name="bulan" class="form-control" onchange="resetDateInputsAndSubmit()">
                        <?php foreach ($bulanList as $bNum => $bNama): ?>
                            <option value="<?= $bNum ?>" <?= $bNum === $bulan ? 'selected' : '' ?>><?= e($bNama) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="filter_tahun">Tahun</label>
                    <select id="filter_tahun" name="tahun" class="form-control" onchange="resetDateInputsAndSubmit()">
                        <?php foreach ($tahunList as $th): ?>
                            <option value="<?= $th ?>" <?= $th === $tahun ? 'selected' : '' ?>><?= $th ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="tgl_dari">Dari Tanggal</label>
                    <input type="date" id="tgl_dari" name="tgl_dari" class="form-control" value="<?= e($tglDari) ?>">
                </div>

                <div class="filter-group">
                    <label for="tgl_sampai">Sampai Tanggal</label>
                    <input type="date" id="tgl_sampai" name="tgl_sampai" class="form-control" value="<?= e($tglSampai) ?>">
                </div>

                <div class="action-btns" style="align-self:flex-end;">
                    <button type="submit" class="btn btn-navy"><i class="fa-solid fa-filter"></i> Terapkan</button>
                    <a href="latihan.php?id_divisi=<?= $filterDivisi ?>" class="btn btn-outline">Reset Bulan Ini</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Pemilih Tanggal Latihan Rutin Khusus Divisi Ini (Ringkas) -->
    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <h3 class="card-title">Pilih Tanggal Latihan &mdash; <?= e($bulanList[$bulan] ?? '') ?> <?= $tahun ?></h3>
                <p class="card-subtitle">
                    Menampilkan jadwal rutin khusus <strong><?= e($selectedDivisi['nama_divisi']) ?></strong> pada periode <?= format_tanggal($tglDari) ?> s/d <?= format_tanggal($tglSampai) ?>.
                </p>
            </div>
            <span class="badge badge-info"><?= count($divisiSlots) ?> Pertemuan</span>
        </div>
        <div class="card-body">
            <?php if (empty($divisiSlots)): ?>
                <div style="padding:18px;border-radius:10px;border:1px dashed rgba(148,163,184,0.25);color:#94a3b8;text-align:center;">
                    Belum ada jadwal hari latihan rutin untuk <strong><?= e($selectedDivisi['nama_divisi']) ?></strong> pada periode ini.
                    Silakan atur hari &amp; jam latihan di <a href="<?= BASE_URL ?>/admin/divisi/index.php?edit=<?= $filterDivisi ?>" style="color:#38bdf8;">Pengaturan Divisi</a>.
                </div>
            <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(195px, 1fr));gap:12px;">
                    <?php foreach ($divisiSlots as $sl): ?>
                        <?php
                        $ev = $sl['eval'];
                        $isSel = $selectedSlot && $selectedSlot['tanggal'] === $sl['tanggal'];
                        $pilihUrl = 'latihan.php?' . build_latihan_redirect_query([
                            'bulan'      => $bulan,
                            'tahun'      => $tahun,
                            'id_divisi'  => $filterDivisi,
                            'tgl_dari'   => $tglDari,
                            'tgl_sampai' => $tglSampai,
                        ], [
                            'sesi_tanggal' => $sl['tanggal'],
                        ]) . '#form-absensi';
                        ?>
                        <a href="<?= e($pilihUrl) ?>" style="text-decoration:none;display:block;padding:13px;border-radius:10px;background:<?= $isSel ? 'rgba(37,99,235,0.2)' : 'rgba(15,23,42,0.6)' ?>;border:1.5px solid <?= $isSel ? '#38bdf8' : 'rgba(148,163,184,0.18)' ?>;transition:all 0.15s ease;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;">
                                <span style="font-size:12px;font-weight:700;color:<?= $isSel ? '#38bdf8' : '#94a3b8' ?>;"><?= e($sl['hari_nama']) ?></span>
                                <?php if ($sl['tanggal'] === $today): ?>
                                    <span class="badge badge-info" style="font-size:10px;padding:2px 6px;">Hari Ini</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-weight:700;font-size:14px;color:#f8fafc;margin-bottom:6px;">
                                <?= format_tanggal($sl['tanggal']) ?>
                            </div>
                            <div style="margin-bottom:6px;">
                                <span class="badge <?= e($ev['badge']) ?>" style="font-size:10.5px;"><?= e($ev['label']) ?></span>
                            </div>
                            <div style="font-size:11.5px;color:#94a3b8;">
                                <?php if ((int)$sl['total_tercatat'] > 0): ?>
                                    <span style="color:#34d399;font-weight:600;"><?= (int)$sl['jml_hadir'] ?>H</span> &bull;
                                    <span><?= (int)$sl['jml_izin'] ?>I</span> &bull;
                                    <span><?= (int)$sl['jml_sakit'] ?>S</span> &bull;
                                    <span style="color:#f87171;"><?= (int)$sl['jml_alpa'] ?>A</span>
                                <?php else: ?>
                                    Belum diisi
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Formulir Pencatatan Kehadiran Sesi Terpilih -->
    <?php if ($selectedSlot): ?>
        <?php
        $selEv = $selectedSlot['eval'];
        $toggleSemuaUrl = 'latihan.php?' . build_latihan_redirect_query([
            'bulan'      => $bulan,
            'tahun'      => $tahun,
            'id_divisi'  => $filterDivisi,
            'tgl_dari'   => $tglDari,
            'tgl_sampai' => $tglSampai,
        ], [
            'sesi_tanggal'  => $selectedSlot['tanggal'],
            'semua_anggota' => $semuaAnggota ? null : '1',
        ]) . '#form-absensi';
        ?>
        <div id="form-absensi" class="card" style="border-color:rgba(59,130,246,0.35);">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <h3 class="card-title">
                        Formulir Absensi: <?= e($selectedSlot['nama_sesi']) ?>
                        <span class="badge <?= e($selEv['badge']) ?>" style="margin-left:8px;vertical-align:middle;"><?= e($selEv['label']) ?></span>
                    </h3>
                    <div style="font-size:12.5px;color:#94a3b8;margin-top:4px;">
                        Tanggal: <strong><?= format_tanggal($selectedSlot['tanggal'], true) ?></strong> &bull;
                        Jam Absen: <strong><?= e(substr($selectedSlot['jam_mulai'], 0, 5)) ?> - <?= e(substr($selectedSlot['jam_selesai'], 0, 5)) ?> WIB</strong> &bull;
                        Lokasi: <strong><?= e($selectedSlot['lokasi']) ?></strong>
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <?php if ($selEv['can_open']): ?>
                        <form method="POST" action="latihan.php" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="buka_absen">
                            <input type="hidden" name="sesi_divisi" value="<?= $filterDivisi ?>">
                            <input type="hidden" name="sesi_tanggal" value="<?= e($selectedSlot['tanggal']) ?>">
                            <input type="hidden" name="bulan" value="<?= $bulan ?>">
                            <input type="hidden" name="tahun" value="<?= $tahun ?>">
                            <input type="hidden" name="id_divisi" value="<?= $filterDivisi ?>">
                            <input type="hidden" name="tgl_dari" value="<?= e($tglDari) ?>">
                            <input type="hidden" name="tgl_sampai" value="<?= e($tglSampai) ?>">
                            <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-lock-open"></i> Buka Absen</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($selEv['can_close']): ?>
                        <form method="POST" action="latihan.php" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="tutup_absen">
                            <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedSlot['id_kegiatan'] ?>">
                            <input type="hidden" name="sesi_divisi" value="<?= $filterDivisi ?>">
                            <input type="hidden" name="sesi_tanggal" value="<?= e($selectedSlot['tanggal']) ?>">
                            <input type="hidden" name="bulan" value="<?= $bulan ?>">
                            <input type="hidden" name="tahun" value="<?= $tahun ?>">
                            <input type="hidden" name="id_divisi" value="<?= $filterDivisi ?>">
                            <input type="hidden" name="tgl_dari" value="<?= e($tglDari) ?>">
                            <input type="hidden" name="tgl_sampai" value="<?= e($tglSampai) ?>">
                            <button type="submit" class="btn btn-sm btn-outline" style="border-color:rgba(245,158,11,0.5);color:#fbbf24;"><i class="fa-solid fa-lock"></i> Tutup Absen</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= e($toggleSemuaUrl) ?>" class="btn btn-sm btn-outline">
                        <?= $semuaAnggota ? 'Hanya Anggota Divisi Ini' : 'Tampilkan Semua Anggota UKM' ?>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline" onclick="markAllHadir()">&#10003; Tandai Semua Hadir</button>
                </div>
            </div>

            <form method="POST" action="latihan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_absensi">
                <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedSlot['id_kegiatan'] ?>">
                <input type="hidden" name="sesi_divisi" value="<?= $filterDivisi ?>">
                <input type="hidden" name="sesi_tanggal" value="<?= e($selectedSlot['tanggal']) ?>">
                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                <input type="hidden" name="id_divisi" value="<?= $filterDivisi ?>">
                <input type="hidden" name="tgl_dari" value="<?= e($tglDari) ?>">
                <input type="hidden" name="tgl_sampai" value="<?= e($tglSampai) ?>">
                <?php if ($semuaAnggota): ?>
                    <input type="hidden" name="semua_anggota" value="1">
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NPM &amp; ID Anggota</th>
                                <th>Nama Lengkap Anggota</th>
                                <th>Divisi</th>
                                <th>Status Kehadiran</th>
                                <th>Keterangan / Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($anggotaAbsensi)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;padding:24px;color:#94a3b8;">
                                        Belum ada anggota aktif pada divisi ini. Klik <strong>Tampilkan Semua Anggota UKM</strong> bila ingin mencatat anggota dari divisi lain.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($anggotaAbsensi as $i => $ag): ?>
                                    <?php
                                    $idAgt = (int)$ag['id_anggota'];
                                    $curSt = $ag['status_kehadiran'] ?? 'Hadir';
                                    ?>
                                    <tr>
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
                                        <td><span class="badge badge-primary"><?= e($ag['nama_divisi'] ?? '-') ?></span></td>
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
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($anggotaAbsensi)): ?>
                    <div class="card-body" style="border-top:1px solid rgba(255,255,255,0.08);display:flex;justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary btn-lg">Simpan Absensi Latihan Rutin</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Rekap Kehadiran Anggota Divisi Ini (Menyesuaikan Tanggal & Bulan Terpilih) -->
    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <h3 class="card-title">Rekap Kehadiran <?= e($selectedDivisi['nama_divisi']) ?> (<?= e($bulanList[$bulan] ?? '') ?> <?= $tahun ?>)</h3>
                <p class="card-subtitle">
                    Rentang: <strong><?= format_tanggal($tglDari) ?></strong> s/d <strong><?= format_tanggal($tglSampai) ?></strong>
                </p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <span class="badge badge-info">Sesi Tercatat: <?= $sesiTercatatCount ?></span>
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
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpa</th>
                        <th>Total Sesi</th>
                        <th>Persentase Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekapAnggota)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center;padding:24px;color:#94a3b8;">
                                Belum ada anggota aktif pada divisi ini.
                            </td>
                        </tr>
                    <?php else: ?>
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
                                <td><span class="badge badge-success"><?= $hdr ?></span></td>
                                <td><span class="badge badge-info"><?= (int)$rk['jml_izin'] ?></span></td>
                                <td><span class="badge badge-warning"><?= (int)$rk['jml_sakit'] ?></span></td>
                                <td><span class="badge badge-danger"><?= (int)$rk['jml_alpa'] ?></span></td>
                                <td><strong><?= $tot ?></strong></td>
                                <td><strong><?= $pct ?>%</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<script>
function resetDateInputsAndSubmit() {
    var d1 = document.getElementById('tgl_dari');
    var d2 = document.getElementById('tgl_sampai');
    if (d1) d1.value = '';
    if (d2) d2.value = '';
    var form = document.getElementById('filterLatihanForm');
    if (form) form.submit();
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
