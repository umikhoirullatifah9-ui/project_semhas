<?php
/**
 * Rekapitulasi Keseluruhan Program Kerja & Kontribusi Anggota
 * Kepengurusan Periode Angkatan 2024 - UKM Olahraga Polinela
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/progja_mode_helper.php';

$pm = resolve_progja_mode($PROKER_MODE ?? null);
$pageTitle  = 'Rekap Keseluruhan ' . $pm['label'] . ' & Kontribusi Anggota';
$activeMenu = $pm['active_menu'];

// Ambil Periode Angkatan 2024
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan WHERE angkatan = '2024' ORDER BY id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
$idPeriode = (int)($periodeAktif['id_periode'] ?? 1);

// Ambil Seluruh Program Kerja / Agenda Periode Ini
$stmtAllProker = $pdo->prepare("
    SELECT * FROM program_kerja
    WHERE id_periode = :id_periode AND kategori = :kategori
    ORDER BY tanggal_mulai ASC, id_progja ASC
");
$stmtAllProker->execute([':id_periode' => $idPeriode, ':kategori' => $pm['kategori']]);
$allProkers = $stmtAllProker->fetchAll();

$totalProkerSemua = count($allProkers);
$prokerSelesaiOrActive = array_filter($allProkers, function($p) {
    return in_array($p['status'], ['Sedang Terlaksana', 'Terlaksana'], true);
});
$totalProkerEvaluasi = count($prokerSelesaiOrActive);

// Ambil Data Anggota & Rekap Kehadiran di Seluruh Proker
$idDivisiFilter = (int)($_GET['id_divisi'] ?? 0);
$kategoriFilter = trim($_GET['kategori'] ?? '');
$searchMember   = trim($_GET['q'] ?? '');

$where = [
    "a.status_keanggotaan = 'Aktif'",
    "LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'"
];
$params = [];

if ($idDivisiFilter > 0) {
    $where[] = "a.id_divisi = :div";
    $params[':div'] = $idDivisiFilter;
}
if ($searchMember !== '') {
    $where[] = "(a.nama_lengkap LIKE :kw1 OR a.npm LIKE :kw2 OR a.kode_anggota LIKE :kw3)";
    $params[':kw1'] = "%{$searchMember}%";
    $params[':kw2'] = "%{$searchMember}%";
    $params[':kw3'] = "%{$searchMember}%";
}

$wSql = 'WHERE ' . implode(' AND ', $where);

$stmtMembers = $pdo->prepare("
    SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.angkatan,
           d.nama_divisi, j.nama_jabatan, j.level_urutan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    {$wSql}
    ORDER BY j.level_urutan ASC, a.nama_lengkap ASC
");
$stmtMembers->execute($params);
$rawMembers = $stmtMembers->fetchAll();

// Ambil Seluruh Record Absensi yang terhubung ke Program Kerja / Agenda sesuai kategori
$absensiRecords = $pdo->prepare("
    SELECT ab.id_anggota, ab.id_progja, ab.id_kegiatan, ab.status_kehadiran, p.id_progja AS proker_id
    FROM absensi ab
    LEFT JOIN program_kerja p ON (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan))
    WHERE (ab.tipe_absensi = :tipe_abs OR ab.id_progja IS NOT NULL)
      AND (p.kategori = :kategori OR p.id_progja IS NULL)
");
$absensiRecords->execute([':tipe_abs' => $pm['tipe_absensi'], ':kategori' => $pm['kategori']]);
$absensiRecords = $absensiRecords->fetchAll();

// Susun map absensi [id_anggota][id_progja] => status
$attendanceMap = [];
foreach ($absensiRecords as $ar) {
    $idAgt = (int)$ar['id_anggota'];
    $idPrj = (int)($ar['id_progja'] ?: $ar['proker_id']);
    if ($idPrj > 0) {
        $attendanceMap[$idAgt][$idPrj] = $ar['status_kehadiran'];
    }
}

// Analisis & Kalkulasi Kontribusi Anggota
$memberReport = [];
$cntSangatAktif = 0;
$cntAktif = 0;
$cntKurangAktif = 0;
$cntTidakHadir = 0;

foreach ($rawMembers as $m) {
    $idAgt = (int)$m['id_anggota'];
    $hadir = 0;
    $izin  = 0;
    $sakit = 0;
    $alpa  = 0;

    $prokerStatus = [];
    foreach ($allProkers as $pk) {
        $pId = (int)$pk['id_progja'];
        $stHadir = $attendanceMap[$idAgt][$pId] ?? null;
        $prokerStatus[$pId] = $stHadir;

        if ($stHadir === 'Hadir') {
            $hadir++;
        } elseif ($stHadir === 'Izin') {
            $izin++;
        } elseif ($stHadir === 'Sakit') {
            $sakit++;
        } elseif ($stHadir === 'Alpa') {
            $alpa++;
        }
    }

    $persen = $totalProkerEvaluasi > 0 ? round(($hadir / $totalProkerEvaluasi) * 100, 1) : 0;

    // Tentukan Kategori Kontribusi
    if ($totalProkerEvaluasi === 0) {
        $kat = 'Belum Ada Kegiatan';
        $katBadge = 'badge-secondary';
    } elseif ($persen >= 80) {
        $kat = 'Sangat Aktif';
        $katBadge = 'badge-success';
        $cntSangatAktif++;
    } elseif ($persen >= 60) {
        $kat = 'Aktif';
        $katBadge = 'badge-primary';
        $cntAktif++;
    } elseif ($persen > 0 || ($izin + $sakit > 0)) {
        $kat = 'Kurang Aktif';
        $katBadge = 'badge-warning';
        $cntKurangAktif++;
    } else {
        $kat = 'Tidak Hadir';
        $katBadge = 'badge-danger';
        $cntTidakHadir++;
    }

    // Filter berdasarkan kategori jika dipilih
    if ($kategoriFilter !== '' && $kat !== $kategoriFilter) {
        continue;
    }

    $m['total_hadir']    = $hadir;
    $m['total_izin']     = $izin;
    $m['total_sakit']    = $sakit;
    $m['total_alpa']     = $alpa;
    $m['persentase']     = $persen;
    $m['kategori']       = $kat;
    $m['kategori_badge'] = $katBadge;
    $m['proker_status']  = $prokerStatus;

    $memberReport[] = $m;
}

// Urutkan berdasarkan persentase kehadiran tertinggi (Leaderboard Keaktifan)
usort($memberReport, function($a, $b) {
    if ($b['total_hadir'] === $a['total_hadir']) {
        return $a['level_urutan'] <=> $b['level_urutan'];
    }
    return $b['total_hadir'] <=> $a['total_hadir'];
});

$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Header Halaman -->
<div class="page-header-bar">
    <div>
        <div style="font-size:12.5px;color:#94a3b8;margin-bottom:4px;display:flex;align-items:center;gap:6px;">
            <a href="index.php" style="color:#60a5fa;"><?= $pm['is_agenda'] ? 'Agenda UKM Olahraga' : 'Program Kerja Angkatan 2024' ?></a>
            <span>/</span>
            <span>Rekap Keseluruhan &amp; Kontribusi</span>
        </div>
        <h2>Rekapitulasi <?= e($pm['label']) ?> &amp; Kontribusi Anggota</h2>
        <p>Laporan komprehensif tingkat keaktifan dan partisipasi anggota UKM Olahraga pada <?= e($pm['label_lower']) ?> periode ini.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if (!$pm['is_agenda']): ?>
            <a href="lpj_periode.php?id_periode=<?= $idPeriode ?>" class="btn btn-success" style="font-weight:600;">
                <i class="fa-solid fa-file-contract"></i>
                <span>LPJ Akhir Periode</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" onclick="window.print()" style="font-weight:600;">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Rekapitulasi Lengkap</span>
        </button>
        <a href="index.php" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>
</div>

<!-- Header Cetak Khusus Print -->
<div class="print-only" style="display:none;text-align:center;margin-bottom:24px;border-bottom:2px solid #0f172a;padding-bottom:14px;">
    <h2 style="margin:0 0 4px;font-size:18px;">UNIT KEGIATAN MAHASISWA (UKM) OLAHRAGA</h2>
    <h3 style="margin:0 0 4px;font-size:16px;">POLITEKNIK NEGERI LAMPUNG</h3>
    <p style="margin:0;font-size:13px;color:#334155;">
        REKAPITULASI PROGRAM KERJA DAN KONTRIBUSI ANGGOTA KEPENGURUSAN PERIODE ANGKATAN 2024<br>
        Tahun Kepengurusan: 2026 / 2027 &bull; Tanggal Cetak: <?= date('d F Y') ?>
    </p>
</div>

<!-- Ringkasan Statistik Evaluasi Keaktifan -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total <?= e($pm['label']) ?></span>
            <span class="stat-value"><?= $totalProkerSemua ?></span>
            <span class="stat-desc"><?= $totalProkerEvaluasi ?> <?= e($pm['label']) ?> berjalan/selesai</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Sangat Aktif (&ge;80%)</span>
            <span class="stat-value" style="color:#34d399;"><?= $cntSangatAktif ?></span>
            <span class="stat-desc">Kontribusi konsisten</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-award"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Aktif (60% - 79%)</span>
            <span class="stat-value" style="color:#60a5fa;"><?= $cntAktif ?></span>
            <span class="stat-desc">Partisipasi baik</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Kurang Aktif / Pasif</span>
            <span class="stat-value" style="color:#fbbf24;"><?= $cntKurangAktif + $cntTidakHadir ?></span>
            <span class="stat-desc">Kurang Aktif: <?= $cntKurangAktif ?> &bull; Pasif: <?= $cntTidakHadir ?></span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
    </div>
</div>

<!-- Filter Laporan -->
<div class="card no-print">
    <div class="card-body" style="padding:0;">
        <form method="GET" action="rekap_keseluruhan.php" class="filter-bar" style="margin-bottom:0;">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Nama Anggota / NPM</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik nama atau NPM..." value="<?= e($searchMember) ?>">
            </div>

            <div class="filter-group">
                <label for="id_divisi">Divisi Olahraga</label>
                <select id="id_divisi" name="id_divisi" class="form-control">
                    <option value="0">-- Semua Divisi --</option>
                    <?php foreach ($divisiOptions as $dv): ?>
                        <option value="<?= (int)$dv['id_divisi'] ?>" <?= $idDivisiFilter === (int)$dv['id_divisi'] ? 'selected' : '' ?>>
                            <?= e($dv['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="kategori">Kategori Keaktifan</label>
                <select id="kategori" name="kategori" class="form-control">
                    <option value="">-- Semua Kategori --</option>
                    <option value="Sangat Aktif" <?= $kategoriFilter === 'Sangat Aktif' ? 'selected' : '' ?>>Sangat Aktif (&ge; 80%)</option>
                    <option value="Aktif" <?= $kategoriFilter === 'Aktif' ? 'selected' : '' ?>>Aktif (60% - 79%)</option>
                    <option value="Kurang Aktif" <?= $kategoriFilter === 'Kurang Aktif' ? 'selected' : '' ?>>Kurang Aktif (&lt; 60%)</option>
                    <option value="Tidak Hadir" <?= $kategoriFilter === 'Tidak Hadir' ? 'selected' : '' ?>>Tidak Hadir (0%)</option>
                </select>
            </div>

            <div class="action-btns" style="align-self:flex-end;">
                <button type="submit" class="btn btn-navy">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
                <a href="rekap_keseluruhan.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Leaderboard & Rekapitulasi Kumulatif Anggota -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">Peringkat &amp; Tingkat Keaktifan Anggota Angkatan 2024</h3>
            <p class="card-subtitle">
                Dihitung dari seluruh program kerja periode kepengurusan Angkatan 2024 yang sedang dan telah dilaksanakan (<?= $totalProkerEvaluasi ?> Proker).
            </p>
        </div>
        <div style="font-size:12.5px;color:#94a3b8;">
            Menampilkan: <strong style="color:#ffffff;"><?= count($memberReport) ?></strong> anggota
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:48px;text-align:center;">Rank</th>
                    <th>NPM &amp; ID</th>
                    <th>Nama Anggota</th>
                    <th>Jabatan &amp; Divisi</th>
                    <th style="text-align:center;">Hadir</th>
                    <th style="text-align:center;">Izin</th>
                    <th style="text-align:center;">Sakit</th>
                    <th style="text-align:center;">Alpa</th>
                    <th style="text-align:center;">% Keaktifan</th>
                    <th>Kategori Keaktifan</th>
                    <th>Apresiasi / Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($memberReport)): ?>
                    <tr>
                        <td colspan="11" style="text-align:center;padding:32px;color:#94a3b8;">
                            Tidak ada anggota yang cocok dengan filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($memberReport as $rIdx => $m): ?>
                        <tr>
                            <td style="text-align:center;font-weight:700;">
                                <?php if ($rIdx === 0 && $m['total_hadir'] > 0): ?>
                                    <span style="color:#fbbf24;" title="Teraktif #1"><i class="fa-solid fa-medal"></i> 1</span>
                                <?php elseif ($rIdx === 1 && $m['total_hadir'] > 0): ?>
                                    <span style="color:#cbd5e1;" title="Teraktif #2"><i class="fa-solid fa-medal"></i> 2</span>
                                <?php elseif ($rIdx === 2 && $m['total_hadir'] > 0): ?>
                                    <span style="color:#d97706;" title="Teraktif #3"><i class="fa-solid fa-medal"></i> 3</span>
                                <?php else: ?>
                                    <?= $rIdx + 1 ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($m['npm']) ?></strong>
                                <div style="font-size:11px;color:#94a3b8;"><?= e($m['kode_anggota']) ?></div>
                            </td>
                            <td>
                                <strong><?= e($m['nama_lengkap']) ?></strong>
                                <div style="font-size:11px;color:#94a3b8;">Angkatan <?= e($m['angkatan']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-info" style="font-size:11px;"><?= e($m['nama_jabatan'] ?? 'Anggota') ?></span>
                                <div style="font-size:11px;color:#94a3b8;margin-top:2px;"><?= e($m['nama_divisi'] ?? 'Umum') ?></div>
                            </td>
                            <td style="text-align:center;font-weight:700;color:#34d399;">
                                <?= (int)$m['total_hadir'] ?>
                            </td>
                            <td style="text-align:center;color:#fbbf24;">
                                <?= (int)$m['total_izin'] ?>
                            </td>
                            <td style="text-align:center;color:#38bdf8;">
                                <?= (int)$m['total_sakit'] ?>
                            </td>
                            <td style="text-align:center;color:#f87171;">
                                <?= (int)$m['total_alpa'] ?>
                            </td>
                            <td style="text-align:center;">
                                <div style="font-weight:700;font-size:13.5px;color:#f8fafc;">
                                    <?= $m['persentase'] ?>%
                                </div>
                                <div style="width:100%;background:rgba(255,255,255,0.1);height:4px;border-radius:2px;margin-top:4px;overflow:hidden;">
                                    <div style="background:#3b82f6;height:100%;width:<?= min(100, $m['persentase']) ?>%;"></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $m['kategori_badge'] ?>">
                                    <?= $m['kategori'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($m['kategori'] === 'Sangat Aktif'): ?>
                                    <span style="font-size:12px;color:#34d399;font-weight:600;">
                                        <i class="fa-solid fa-star"></i> Sangat Berdedikasi
                                    </span>
                                <?php elseif ($m['kategori'] === 'Aktif'): ?>
                                    <span style="font-size:12px;color:#60a5fa;">
                                        <i class="fa-solid fa-check"></i> Berkontribusi Baik
                                    </span>
                                <?php elseif ($m['kategori'] === 'Kurang Aktif'): ?>
                                    <span style="font-size:12px;color:#fbbf24;">Perlu Ditingkatkan</span>
                                <?php else: ?>
                                    <span style="font-size:12px;color:#94a3b8;font-style:italic;">Evaluasi Pengurus</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Matrix Partisipasi Per Program Kerja -->
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Matriks Kehadiran Anggota Pada Masing-Masing Program Kerja</h3>
            <p class="card-subtitle">Pemetaan kehadiran secara spesifik pada setiap agenda kegiatan Angkatan 2024.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table" style="font-size:12.5px;">
            <thead>
                <tr>
                    <th style="width:30px;">No</th>
                    <th>Nama Anggota</th>
                    <?php foreach ($allProkers as $pk): ?>
                        <th style="text-align:center;font-size:11.5px;max-width:140px;" title="<?= e($pk['nama_progja']) ?> (<?= e($pk['status']) ?>)">
                            <div style="font-weight:700;color:#e2e8f0;"><?= e($pk['kode_progja']) ?></div>
                            <div style="font-size:10px;font-weight:normal;color:#94a3b8;">
                                <?= mb_strimwidth($pk['nama_progja'], 0, 18, '..') ?>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($memberReport as $idx => $m): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td>
                            <strong><?= e($m['nama_lengkap']) ?></strong>
                            <div style="font-size:11px;color:#94a3b8;"><?= e($m['npm']) ?></div>
                        </td>
                        <?php foreach ($allProkers as $pk): ?>
                            <?php
                            $pId = (int)$pk['id_progja'];
                            $st = $m['proker_status'][$pId] ?? null;
                            ?>
                            <td style="text-align:center;">
                                <?php if ($st === 'Hadir'): ?>
                                    <span style="color:#34d399;font-weight:700;font-size:13px;" title="Hadir"><i class="fa-solid fa-check"></i></span>
                                <?php elseif ($st === 'Izin'): ?>
                                    <span style="color:#fbbf24;font-size:11px;font-weight:600;" title="Izin">Izin</span>
                                <?php elseif ($st === 'Sakit'): ?>
                                    <span style="color:#38bdf8;font-size:11px;font-weight:600;" title="Sakit">Skt</span>
                                <?php elseif ($st === 'Alpa'): ?>
                                    <span style="color:#f87171;font-weight:700;font-size:13px;" title="Alpa"><i class="fa-solid fa-xmark"></i></span>
                                <?php else: ?>
                                    <?php if ($pk['status'] === 'Belum Terlaksana'): ?>
                                        <span style="color:#64748b;font-size:11px;">-</span>
                                    <?php else: ?>
                                        <span style="color:#64748b;font-size:11px;">?</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    .app-sidebar, .app-navbar, .page-header-bar, .page-header-bar .action-btns, .no-print, .app-footer {
        display: none !important;
    }
    .app-layout, .app-main, .app-content {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        margin-left: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }
    .print-only {
        display: block !important;
        color: #000000 !important;
        margin-bottom: 12px !important;
        padding-bottom: 8px !important;
    }
    .print-only * {
        color: #000000 !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
        margin-bottom: 12px !important;
    }
    .table-responsive {
        overflow: visible !important;
        width: 100% !important;
    }
    .table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        font-size: 7.5pt !important;
    }
    .table th, .table td {
        padding: 3px 4px !important;
        font-size: 7.5pt !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
    }
    .table th div, .table td div, .table td span {
        color: #000000 !important;
    }
}
</style>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
