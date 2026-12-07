<?php
/**
 * Halaman Absensi Latihan Rutin Mandiri & Riwayat Kehadiran Anggota
 * Otomatis mengenali jadwal hari & jam latihan rutin divisi anggota,
 * serta mendukung filter rekap berdasarkan bulan dan tahun.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once dirname(__DIR__) . '/includes/latihan_rutin_helper.php';

// Tutup otomatis sesi Latihan Rutin yang sudah melewati jam selesai
auto_tutup_sesi_latihan_lewat_waktu($pdo);

$pageTitle  = 'Absensi Latihan Rutin';
$activeMenu = 'absen_latihan';

$today      = date('Y-m-d');
$bulanList  = daftar_bulan_indonesia();
$idAnggota  = (int)($_SESSION['id_anggota'] ?? 0);
$idDivisi   = 0;
$divisiRow  = null;
$parsedDiv  = null;

if ($idAnggota > 0) {
    $stmtAgt = $pdo->prepare("SELECT id_divisi, nama_lengkap FROM anggota WHERE id_anggota = :id");
    $stmtAgt->execute([':id' => $idAnggota]);
    $agtData = $stmtAgt->fetch();
    $idDivisi = (int)($agtData['id_divisi'] ?? 0);

    if ($idDivisi > 0) {
        $stDiv = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id");
        $stDiv->execute([':id' => $idDivisi]);
        $divisiRow = $stDiv->fetch() ?: null;
        if ($divisiRow) {
            $parsedDiv = parse_jadwal_rutin_divisi($divisiRow);
        }
    }
}

$filterBulan = isset($_GET['bulan']) ? max(0, min(12, (int)$_GET['bulan'])) : (int)date('n');
$filterTahun = isset($_GET['tahun']) ? max(0, min(2100, (int)$_GET['tahun'])) : (int)date('Y');
$tahunList   = range((int)date('Y') - 2, (int)date('Y') + 2);
if ($filterTahun > 0 && !in_array($filterTahun, $tahunList, true)) {
    $tahunList[] = $filterTahun;
    sort($tahunList);
}

// ============================================================================
// PROSES PRESENSI MANDIRI LATIHAN RUTIN
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_presensi'])) {
    verify_csrf();

    $postBulan = max(0, min(12, (int)($_POST['bulan'] ?? $filterBulan)));
    $postTahun = max(0, min(2100, (int)($_POST['tahun'] ?? $filterTahun)));
    $retUrl    = 'absen_latihan.php?bulan=' . $postBulan . '&tahun=' . $postTahun;

    if (is_pembina_anggota($pdo, $idAnggota)) {
        set_flash('info', 'Jabatan Pembina tidak termasuk dalam pencatatan absensi.');
        header('Location: ' . $retUrl);
        exit;
    }

    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $autoToday  = (($_POST['auto_today'] ?? '0') === '1');
    $statusKhd  = in_array($_POST['status_kehadiran'] ?? '', ['Hadir', 'Izin', 'Sakit'], true) ? $_POST['status_kehadiran'] : 'Hadir';
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));

    if ($idAnggota <= 0) {
        set_flash('danger', 'Data keanggotaan Anda tidak ditemukan.');
        header('Location: ' . $retUrl);
        exit;
    }

    $keg = null;
    if ($idKegiatan > 0) {
        $cekKeg = $pdo->prepare("
            SELECT *
            FROM kegiatan
            WHERE id_kegiatan = :id
              AND jenis_kegiatan = 'Latihan Rutin'
              AND (id_divisi = :div OR id_divisi IS NULL)
        ");
        $cekKeg->execute([
            ':id'  => $idKegiatan,
            ':div' => $idDivisi,
        ]);
        $keg = $cekKeg->fetch();

        if (!$keg) {
            set_flash('danger', 'Sesi latihan rutin tidak ditemukan atau bukan untuk divisi Anda.');
            header('Location: ' . $retUrl);
            exit;
        }

        $eval = evaluasi_status_sesi_latihan(
            (string)$keg['tanggal'],
            (string)$keg['waktu_mulai'],
            (string)$keg['waktu_selesai'],
            $keg
        );
        if (!$eval['member_can_attend']) {
            $jmShort = substr((string)$keg['waktu_mulai'], 0, 5);
            $jsShort = substr((string)$keg['waktu_selesai'], 0, 5);
            if ($eval['is_past'] || $eval['state'] === 'ditutup') {
                set_flash('warning', "Absensi latihan rutin hari ini sudah ditutup (batas waktu {$jsShort} WIB).");
            } else {
                set_flash('warning', "Absensi latihan rutin hari ini belum dibuka (jadwal pukul {$jmShort} - {$jsShort} WIB).");
            }
            header('Location: ' . $retUrl);
            exit;
        }
    } elseif ($autoToday && $divisiRow && $parsedDiv) {
        $todayIso = (int)date('N');
        if (!in_array($todayIso, $parsedDiv['hari_nums'], true)) {
            set_flash('warning', 'Hari ini bukan jadwal latihan rutin divisi Anda.');
            header('Location: ' . $retUrl);
            exit;
        }
        $evalAuto = evaluasi_status_sesi_latihan($today, $parsedDiv['jam_mulai'], $parsedDiv['jam_selesai'], null);
        if (!$evalAuto['member_can_attend']) {
            $jmShort = substr($parsedDiv['jam_mulai'], 0, 5);
            $jsShort = substr($parsedDiv['jam_selesai'], 0, 5);
            if ($evalAuto['is_past']) {
                set_flash('warning', "Absensi latihan rutin hari ini sudah ditutup (batas waktu {$jsShort} WIB).");
            } else {
                set_flash('warning', "Absensi latihan rutin hari ini belum dibuka (jadwal pukul {$jmShort} - {$jsShort} WIB).");
            }
            header('Location: ' . $retUrl);
            exit;
        }
        $keg = ensure_sesi_latihan_rutin($pdo, $divisiRow, $today, 'Berlangsung');
        $idKegiatan = (int)($keg['id_kegiatan'] ?? 0);
    }

    if ($keg && $idKegiatan > 0) {
        $stmtAbs = $pdo->prepare("
            INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, keterangan, waktu_absen)
            VALUES (:id_keg, :id_agt, 'Latihan Rutin', :st, :ket, NOW())
            ON DUPLICATE KEY UPDATE
                status_kehadiran = VALUES(status_kehadiran),
                keterangan       = VALUES(keterangan),
                waktu_absen      = NOW()
        ");
        $stmtAbs->execute([
            ':id_keg' => $idKegiatan,
            ':id_agt' => $idAnggota,
            ':st'     => $statusKhd,
            ':ket'    => $keterangan !== '' ? $keterangan : 'Presensi mandiri oleh anggota',
        ]);
        set_flash('success', 'Presensi latihan rutin "' . e($keg['nama_kegiatan']) . '" berhasil disimpan!');
    } else {
        set_flash('danger', 'Sesi latihan rutin tidak valid.');
    }

    header('Location: ' . $retUrl);
    exit;
}

// ============================================================================
// DETEKSI SESI HARI INI (OTOMATIS DARI JADWAL DIVISI / SESI DIBUKA PENGURUS)
// ============================================================================
$sesiHariIniList = [];
if ($idAnggota > 0) {
    $stToday = $pdo->prepare("
        SELECT k.*, d.nama_divisi, ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
        WHERE k.jenis_kegiatan = 'Latihan Rutin'
          AND k.tanggal = :tgl
          AND (k.id_divisi = :id_div OR k.id_divisi IS NULL OR :id_div2 = 0)
        ORDER BY k.waktu_mulai ASC, k.id_kegiatan ASC
    ");
    $stToday->execute([
        ':id_agt'  => $idAnggota,
        ':tgl'     => $today,
        ':id_div'  => $idDivisi,
        ':id_div2' => $idDivisi,
    ]);
    $todayDbRows = $stToday->fetchAll();

    $hasDivisiToday = false;
    foreach ($todayDbRows as $tr) {
        if ((int)($tr['id_divisi'] ?? 0) === $idDivisi) {
            $hasDivisiToday = true;
        }
        $jm = normalisasi_jam_latihan($tr['waktu_mulai'] ?? '', $parsedDiv['jam_mulai'] ?? '16:00:00');
        $js = normalisasi_jam_latihan($tr['waktu_selesai'] ?? '', $parsedDiv['jam_selesai'] ?? '18:00:00');
        $ev = evaluasi_status_sesi_latihan($today, $jm, $js, $tr);
        $sesiHariIniList[] = [
            'id_kegiatan'      => (int)$tr['id_kegiatan'],
            'auto_today'       => false,
            'nama_kegiatan'    => $tr['nama_kegiatan'],
            'nama_divisi'      => $tr['nama_divisi'] ?? 'Umum',
            'tanggal'          => $today,
            'waktu_mulai'      => $jm,
            'waktu_selesai'    => $js,
            'lokasi'           => $tr['lokasi'] ?: ($parsedDiv['lokasi'] ?? 'Lapangan / GOR UKM Olahraga Polinela'),
            'status_kehadiran' => $tr['status_kehadiran'] ?? null,
            'ket_absen'        => $tr['ket_absen'] ?? '',
            'eval'             => $ev,
        ];
    }

    // Jika hari ini hari jadwal divisi anggota dan belum ada record di kegiatan, tampilkan otomatis
    $todayIso = (int)date('N');
    if (!$hasDivisiToday && $divisiRow && $parsedDiv && in_array($todayIso, $parsedDiv['hari_nums'], true)) {
        $evAuto = evaluasi_status_sesi_latihan($today, $parsedDiv['jam_mulai'], $parsedDiv['jam_selesai'], null);
        $sesiHariIniList[] = [
            'id_kegiatan'      => 0,
            'auto_today'       => true,
            'nama_kegiatan'    => 'Latihan Rutin ' . $divisiRow['nama_divisi'],
            'nama_divisi'      => $divisiRow['nama_divisi'],
            'tanggal'          => $today,
            'waktu_mulai'      => $parsedDiv['jam_mulai'],
            'waktu_selesai'    => $parsedDiv['jam_selesai'],
            'lokasi'           => $parsedDiv['lokasi'],
            'status_kehadiran' => null,
            'ket_absen'        => '',
            'eval'             => $evAuto,
        ];
    }
}

// ============================================================================
// RIWAYAT & REKAP PRESENSI LATIHAN RUTIN (SESUAI BULAN & TAHUN)
// ============================================================================
$riwayatLatihan   = [];
$totalSesiLatihan = 0;
$totalHadir       = 0;
$totalIzin        = 0;
$totalSakit       = 0;
$totalAlpa        = 0;

if ($idAnggota > 0) {
    $whereRw = [
        "k.jenis_kegiatan = 'Latihan Rutin'",
        "(k.id_divisi = :id_div OR k.id_divisi IS NULL OR :id_div2 = 0 OR ab.id_absensi IS NOT NULL)",
    ];
    $paramsRw = [
        ':id_agt'  => $idAnggota,
        ':id_div'  => $idDivisi,
        ':id_div2' => $idDivisi,
    ];

    if ($filterBulan > 0) {
        $whereRw[] = "MONTH(k.tanggal) = :bln";
        $paramsRw[':bln'] = $filterBulan;
    }
    if ($filterTahun > 0) {
        $whereRw[] = "YEAR(k.tanggal) = :thn";
        $paramsRw[':thn'] = $filterTahun;
    }

    $sqlRw = "
        SELECT k.*, d.nama_divisi, ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
        WHERE " . implode(' AND ', $whereRw) . "
        ORDER BY k.tanggal DESC, k.id_kegiatan DESC
    ";
    $stmtSesi = $pdo->prepare($sqlRw);
    $stmtSesi->execute($paramsRw);
    $riwayatLatihan = $stmtSesi->fetchAll();

    $totalSesiLatihan = count($riwayatLatihan);
    foreach ($riwayatLatihan as $rw) {
        $st = $rw['status_kehadiran'] ?? '';
        if ($st === 'Hadir') $totalHadir++;
        elseif ($st === 'Izin') $totalIzin++;
        elseif ($st === 'Sakit') $totalSakit++;
        elseif ($st === 'Alpa') $totalAlpa++;
    }
}

$persenKehadiran = $totalSesiLatihan > 0 ? round(($totalHadir / $totalSesiLatihan) * 100, 1) : 0;
$periodeLabel    = ($filterBulan > 0 ? ($bulanList[$filterBulan] ?? '') : 'Semua Bulan')
    . ($filterTahun > 0 ? ' ' . $filterTahun : ' (Semua Tahun)');

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Absensi Latihan Rutin</h2>
        <p>Presensi mandiri dan rekapitulasi kehadiran latihan rutin cabang olahraga Anda berdasarkan jadwal mingguan divisi.</p>
    </div>
    <div class="action-btns">
        <a href="absen_latihan.php" class="btn btn-primary"><i class="fa-solid fa-person-running"></i> Absensi Latihan Rutin</a>
        <a href="absen_kumpulan.php" class="btn btn-outline"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="absen_proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Beralih ke Absen Proker</a>
    </div>
</div>

<!-- Banner Jadwal Latihan Rutin Divisi Anggota -->
<?php if ($divisiRow && $parsedDiv): ?>
    <div class="card" style="margin-bottom:20px;border:1px solid rgba(59,130,246,0.3);background:linear-gradient(135deg, rgba(15,23,42,0.95) 0%, rgba(30,58,138,0.45) 100%);">
        <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;">
            <div>
                <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.6px;color:#93c5fd;font-weight:700;">Jadwal Latihan Rutin Divisi Anda</div>
                <div style="font-size:17px;font-weight:700;color:#ffffff;margin-top:2px;"><?= e($divisiRow['nama_divisi']) ?></div>
                <div style="font-size:13px;color:#cbd5e1;margin-top:4px;">
                    <i class="fa-regular fa-calendar"></i> <?= e($parsedDiv['label_jadwal']) ?> &bull;
                    <i class="fa-regular fa-clock"></i> Absensi: <?= e(substr($parsedDiv['jam_mulai'], 0, 5)) ?> - <?= e(substr($parsedDiv['jam_selesai'], 0, 5)) ?> WIB &bull;
                    <i class="fa-solid fa-location-dot"></i> <?= e($parsedDiv['lokasi']) ?>
                </div>
            </div>
            <span class="badge badge-info" style="font-size:12px;padding:6px 12px;">Otomatis Setiap Minggu</span>
        </div>
    </div>
<?php endif; ?>

<!-- Kartu Statistik Kehadiran Latihan Rutin (Sesuai Periode Filter) -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Sesi (<?= e(trim($periodeLabel)) ?>)</span>
            <span class="stat-value"><?= $totalSesiLatihan ?></span>
            <span class="stat-desc">Sesi latihan tercatat</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Hadir</span>
            <span class="stat-value" style="color:#10b981;"><?= $totalHadir ?></span>
            <span class="stat-desc">Kehadiran fisik tercatat</span>
        </div>
        <div class="stat-icon stat-icon-green">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin &amp; Sakit</span>
            <span class="stat-value" style="color:#f59e0b;"><?= $totalIzin + $totalSakit ?></span>
            <span class="stat-desc">Izin: <?= $totalIzin ?> &bull; Sakit: <?= $totalSakit ?></span>
        </div>
        <div class="stat-icon stat-icon-yellow">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Persentase Kehadiran</span>
            <span class="stat-value" style="color:#38bdf8;"><?= $persenKehadiran ?>%</span>
            <span class="stat-desc">Tingkat disiplin latihan</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-chart-pie"></i>
        </div>
    </div>
</div>

<!-- Sesi Latihan Rutin Hari Ini -->
<?php if (!empty($sesiHariIniList)): ?>
    <?php foreach ($sesiHariIniList as $sesi): ?>
        <?php
        $ev      = $sesi['eval'];
        $jmShort = substr($sesi['waktu_mulai'], 0, 5);
        $jsShort = substr($sesi['waktu_selesai'], 0, 5);
        ?>
        <div class="card" style="margin-bottom:20px;border:1px solid <?= $ev['member_can_attend'] ? 'rgba(16,185,129,0.45)' : 'rgba(148,163,184,0.22)' ?>;background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
            <div class="card-body" style="padding:22px;">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
                    <div>
                        <span class="badge <?= e($ev['badge']) ?>" style="font-size:11.5px;padding:4px 10px;margin-bottom:6px;display:inline-block;">
                            <?= e($ev['label']) ?>
                        </span>
                        <h3 style="margin:0;font-size:17px;color:#f8fafc;"><?= e($sesi['nama_kegiatan']) ?></h3>
                        <p style="margin:4px 0 0;font-size:12.5px;color:#94a3b8;">
                            <i class="fa-solid fa-calendar"></i> <?= format_tanggal($sesi['tanggal'], true) ?> &bull;
                            <i class="fa-solid fa-clock"></i> <?= e($jmShort) ?> - <?= e($jsShort) ?> WIB &bull;
                            <i class="fa-solid fa-location-dot"></i> <?= e($sesi['lokasi']) ?>
                        </p>
                    </div>
                    <div>
                        <?php if (!empty($sesi['status_kehadiran'])): ?>
                            <span class="badge <?= $sesi['status_kehadiran'] === 'Hadir' ? 'badge-success' : 'badge-warning' ?>" style="font-size:13px;padding:6px 14px;">
                                Status Anda: <?= e($sesi['status_kehadiran']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($ev['member_can_attend']): ?>
                    <div style="font-size:12.5px;color:#34d399;margin-bottom:12px;">
                        <i class="fa-solid fa-circle-info"></i> Absensi dibuka sampai pukul <strong><?= e($jsShort) ?> WIB</strong>.
                    </div>
                    <form method="POST" action="absen_latihan.php" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_presensi" value="1">
                        <input type="hidden" name="id_kegiatan" value="<?= (int)$sesi['id_kegiatan'] ?>">
                        <input type="hidden" name="auto_today" value="<?= $sesi['auto_today'] ? '1' : '0' ?>">
                        <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
                        <input type="hidden" name="tahun" value="<?= $filterTahun ?>">

                        <div style="flex:1;min-width:180px;">
                            <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Pilih Status Kehadiran</label>
                            <select name="status_kehadiran" class="form-control" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                                <option value="Hadir" <?= ($sesi['status_kehadiran'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir di Lapangan</option>
                                <option value="Izin" <?= ($sesi['status_kehadiran'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin (Ada Keperluan)</option>
                                <option value="Sakit" <?= ($sesi['status_kehadiran'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                            </select>
                        </div>

                        <div style="flex:2;min-width:240px;">
                            <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Keterangan Tambahan (Opsional)</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Mengikuti sesi pemanasan dan drill" value="<?= e($sesi['ket_absen'] ?? '') ?>" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary" style="height:42px;">
                                <i class="fa-solid fa-check"></i> Simpan Presensi Latihan
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="padding:12px 14px;border-radius:8px;background:rgba(15,23,42,0.55);border:1px solid rgba(148,163,184,0.2);font-size:13px;color:#cbd5e1;">
                        <?php if ($ev['is_past'] || $ev['state'] === 'ditutup'): ?>
                            <i class="fa-solid fa-lock" style="color:#94a3b8;margin-right:6px;"></i>
                            Absensi latihan rutin hari ini sudah ditutup (batas waktu <strong><?= e($jsShort) ?> WIB</strong>).
                        <?php else: ?>
                            <i class="fa-regular fa-clock" style="color:#fbbf24;margin-right:6px;"></i>
                            Absensi dijadwalkan pukul <strong><?= e($jmShort) ?> - <?= e($jsShort) ?> WIB</strong> (atau menunggu dibuka oleh pengurus).
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="color:#94a3b8;font-size:13.5px;">
            <i class="fa-regular fa-calendar" style="color:#38bdf8;margin-right:6px;"></i>
            Hari ini (<?= format_tanggal($today, true) ?>) tidak ada jadwal latihan rutin untuk divisi Anda.
        </div>
    </div>
<?php endif; ?>

<!-- Tabel Riwayat Kehadiran Khusus Latihan Rutin (Dengan Filter Bulan & Tahun) -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title"><i class="fa-solid fa-list-check" style="color:#38bdf8;margin-right:8px;"></i> Rekap Presensi Latihan Rutin Saya</h3>
            <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Periode: <?= e(trim($periodeLabel)) ?> &bull; Total: <?= $totalSesiLatihan ?> Sesi</div>
        </div>

        <form method="GET" action="absen_latihan.php" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0;">
            <select name="bulan" class="form-control" style="width:auto;min-width:140px;" onchange="this.form.submit()">
                <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>-- Semua Bulan --</option>
                <?php foreach ($bulanList as $bNum => $bNama): ?>
                    <option value="<?= $bNum ?>" <?= $filterBulan === $bNum ? 'selected' : '' ?>><?= e($bNama) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="tahun" class="form-control" style="width:auto;min-width:110px;" onchange="this.form.submit()">
                <option value="0" <?= $filterTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach ($tahunList as $th): ?>
                    <option value="<?= $th ?>" <?= $filterTahun === $th ? 'selected' : '' ?>><?= $th ?></option>
                <?php endforeach; ?>
            </select>

            <a href="absen_latihan.php" class="btn btn-sm btn-outline">Bulan Ini</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Tanggal Sesi</th>
                    <th>Nama Sesi Latihan</th>
                    <th>Cabang Olahraga</th>
                    <th>Lokasi</th>
                    <th>Status Presensi</th>
                    <th>Waktu &amp; Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatLatihan)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                            Belum ada sesi latihan rutin yang tercatat pada periode <?= e(trim($periodeLabel)) ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatLatihan as $idx => $rw): ?>
                        <?php
                            $status = $rw['status_kehadiran'] ?? 'Belum Hadir';
                            $badgeClass = 'badge-secondary';
                            if ($status === 'Hadir') $badgeClass = 'badge-success';
                            elseif ($status === 'Izin') $badgeClass = 'badge-warning';
                            elseif ($status === 'Sakit') $badgeClass = 'badge-info';
                            elseif ($status === 'Alpa') $badgeClass = 'badge-danger';
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <div style="font-weight:600;color:#f8fafc;"><?= format_tanggal($rw['tanggal'], true) ?></div>
                                <div style="font-size:11.5px;color:#94a3b8;"><?= substr($rw['waktu_mulai'], 0, 5) ?> - <?= substr($rw['waktu_selesai'], 0, 5) ?> WIB</div>
                            </td>
                            <td>
                                <strong style="color:#f8fafc;"><?= e($rw['nama_kegiatan']) ?></strong>
                                <div style="font-size:11.5px;color:#38bdf8;"><?= e($rw['kode_kegiatan']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-outline" style="font-size:11px;"><?= e($rw['nama_divisi'] ?? 'Umum') ?></span>
                            </td>
                            <td style="color:#cbd5e1;"><?= e($rw['lokasi']) ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>" style="padding:4px 10px;font-size:12px;">
                                    <?= e($status) ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:#cbd5e1;">
                                <?php if (!empty($rw['waktu_absen'])): ?>
                                    <div style="color:#64748b;font-size:11px;"><i class="fa-regular fa-clock"></i> Diabsen: <?= substr($rw['waktu_absen'], 11, 5) ?> WIB</div>
                                <?php endif; ?>
                                <div><?= e($rw['ket_absen'] ?: '-') ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
