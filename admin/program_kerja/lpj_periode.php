<?php
/**
 * Rekap Akhir Periode Program Kerja & Absensi untuk LPJ Organisasi
 * Menampilkan rekap seluruh program kerja periode terpilih, rekap absensi proker & latihan rutin,
 * lampiran foto dokumentasi LPJ, serta lembar pengesahan akhir periode.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/progja_doc_helper.php';

$periodeList = $pdo->query("
    SELECT * FROM periode_kepengurusan
    ORDER BY (status = 'Aktif') DESC, tahun_mulai DESC, id_periode DESC
")->fetchAll();

$reqPeriodeId = (int)($_GET['id_periode'] ?? 0);
$selectedPeriode = null;
foreach ($periodeList as $perItem) {
    if ($reqPeriodeId > 0 && (int)$perItem['id_periode'] === $reqPeriodeId) {
        $selectedPeriode = $perItem;
        break;
    }
}
if (!$selectedPeriode && !empty($periodeList)) {
    $selectedPeriode = $periodeList[0];
}
if (!$selectedPeriode) {
    $selectedPeriode = [
        'id_periode'    => 1,
        'nama_periode'  => 'Kepengurusan UKM Olahraga',
        'angkatan'      => '2024',
        'tahun_mulai'   => date('Y'),
        'tahun_selesai' => date('Y') + 1,
        'status'        => 'Aktif',
    ];
}

$idPeriode = (int)$selectedPeriode['id_periode'];
$tampilMode = ($_GET['tampil'] ?? 'tercatat') === 'semua' ? 'semua' : 'tercatat';
$isDoc = (($_GET['format'] ?? '') === 'doc');

// 1. Ambil seluruh Program Kerja periode terpilih beserta ringkasan absensi & foto LPJ (tanpa Pembina)
$stProkers = $pdo->prepare("
    SELECT p.*, d.nama_divisi,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND ab.status_kehadiran = 'Hadir' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS jml_hadir,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND ab.status_kehadiran = 'Izin' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS jml_izin,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND ab.status_kehadiran = 'Sakit' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS jml_sakit,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND ab.status_kehadiran = 'Alpa' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS jml_alpa,
           (SELECT COUNT(*) FROM progja_dokumentasi_lpj fl WHERE fl.id_progja = p.id_progja AND TRIM(COALESCE(fl.keterangan_foto, '')) != '') AS jml_foto_lpj
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    WHERE p.id_periode = :id_periode AND p.kategori = 'Program Kerja'
    ORDER BY p.tanggal_mulai ASC, p.id_progja ASC
");
$stProkers->execute([':id_periode' => $idPeriode]);
$prokerRows = $stProkers->fetchAll();

$totalProker = count($prokerRows);
$prokerTerlaksana = 0;
$prokerBerjalan = 0;
$prokerBelum = 0;
foreach ($prokerRows as $pk) {
    if ($pk['status'] === 'Terlaksana') $prokerTerlaksana++;
    elseif ($pk['status'] === 'Sedang Terlaksana') $prokerBerjalan++;
    else $prokerBelum++;
}
$persenProker = $totalProker > 0 ? round(($prokerTerlaksana / $totalProker) * 100, 1) : 0;

// 2. Ambil seluruh foto dokumentasi LPJ pada program kerja periode terpilih
$stAllFoto = $pdo->prepare("
    SELECT f.*, p.kode_progja, p.nama_progja
    FROM progja_dokumentasi_lpj f
    JOIN program_kerja p ON f.id_progja = p.id_progja
    WHERE p.id_periode = :id_periode AND p.kategori = 'Program Kerja' AND TRIM(COALESCE(f.keterangan_foto, '')) != ''
    ORDER BY p.tanggal_mulai ASC, f.id_foto_lpj ASC
");
$stAllFoto->execute([':id_periode' => $idPeriode]);
$allFotoLpj = $stAllFoto->fetchAll();

// 3. Rekap absensi seluruh anggota pada periode terpilih (Proker di id_periode ini + Latihan Rutin)
$stMemberAbs = $pdo->prepare("
    SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.angkatan,
           d.nama_divisi, j.nama_jabatan, j.level_urutan,
           SUM(CASE WHEN (ab.tipe_absensi = 'Program Kerja' OR ab.id_progja IS NOT NULL) AND p_match.id_periode = :per1 AND ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS hadir_proker,
           SUM(CASE WHEN ab.tipe_absensi = 'Latihan Rutin' AND ab.id_progja IS NULL AND ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS hadir_latihan,
           SUM(CASE WHEN ((p_match.id_periode = :per2) OR (ab.tipe_absensi = 'Latihan Rutin' AND ab.id_progja IS NULL)) AND ab.status_kehadiran = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
           SUM(CASE WHEN ((p_match.id_periode = :per3) OR (ab.tipe_absensi = 'Latihan Rutin' AND ab.id_progja IS NULL)) AND ab.status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
           SUM(CASE WHEN ((p_match.id_periode = :per4) OR (ab.tipe_absensi = 'Latihan Rutin' AND ab.id_progja IS NULL)) AND ab.status_kehadiran = 'Alpa' THEN 1 ELSE 0 END) AS total_alpa,
           SUM(CASE WHEN ((p_match.id_periode = :per5) OR (ab.tipe_absensi = 'Latihan Rutin' AND ab.id_progja IS NULL)) AND ab.id_absensi IS NOT NULL THEN 1 ELSE 0 END) AS total_catatan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota
    LEFT JOIN program_kerja p_match ON (ab.id_progja = p_match.id_progja OR (p_match.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p_match.id_kegiatan))
    WHERE a.status_keanggotaan = 'Aktif'
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    GROUP BY a.id_anggota
    ORDER BY (SUM(CASE WHEN ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END)) DESC, COALESCE(j.level_urutan, 99) ASC, a.nama_lengkap ASC
");
$stMemberAbs->execute([
    ':per1' => $idPeriode,
    ':per2' => $idPeriode,
    ':per3' => $idPeriode,
    ':per4' => $idPeriode,
    ':per5' => $idPeriode,
]);
$allMemberAbs = $stMemberAbs->fetchAll();

$totalHadirSemua = 0;
$totalIzinSemua  = 0;
$totalSakitSemua = 0;
$totalAlpaSemua  = 0;
$displayedMembers = [];

foreach ($allMemberAbs as $row) {
    $hTot = (int)$row['hadir_proker'] + (int)$row['hadir_latihan'];
    $iz   = (int)$row['total_izin'];
    $sk   = (int)$row['total_sakit'];
    $al   = (int)$row['total_alpa'];
    $cat  = (int)$row['total_catatan'];

    $totalHadirSemua += $hTot;
    $totalIzinSemua  += $iz;
    $totalSakitSemua += $sk;
    $totalAlpaSemua  += $al;

    $row['total_hadir'] = $hTot;
    $row['persen_hadir'] = $cat > 0 ? round(($hTot / $cat) * 100, 1) : 0;

    if ($tampilMode === 'semua' || $cat > 0) {
        $displayedMembers[] = $row;
    }
}

$pengesahan = ambilPengurusPengesahan($pdo, $idPeriode);
$logoAbs = ROOT_PATH . '/assets/img/logo-ukm-olahraga.png';
$logoSrc = $isDoc
    ? imageToDataUri($logoAbs)
    : (file_exists($logoAbs) ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : null);

$fileName = 'LPJ_Akhir_Periode_' . slugFilename($selectedPeriode['nama_periode']) . '.doc';
if ($isDoc) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LPJ Akhir Periode - <?= e($selectedPeriode['nama_periode']) ?></title>
    <?= renderDocBaseStyles($isDoc) ?>
    <style>
        .toolbar-select {
            padding: 7px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.2);
            background: #0f172a;
            color: #ffffff;
            font-size: 13px;
            font-family: "Inter", system-ui, sans-serif;
        }
    </style>
</head>
<body>
    <?php if (!$isDoc): ?>
    <div class="doc-toolbar no-print">
        <div class="doc-toolbar-title">LPJ Akhir Periode: <?= e($selectedPeriode['nama_periode']) ?></div>
        <div class="doc-toolbar-actions">
            <form method="GET" action="lpj_periode.php" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
                <select name="id_periode" class="toolbar-select" onchange="this.form.submit()" aria-label="Pilih Periode">
                    <?php foreach ($periodeList as $per): ?>
                        <option value="<?= (int)$per['id_periode'] ?>" <?= (int)$per['id_periode'] === $idPeriode ? 'selected' : '' ?>>
                            <?= e($per['nama_periode']) ?> (<?= e($per['status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="tampil" class="toolbar-select" onchange="this.form.submit()" aria-label="Filter Tampilan Absensi">
                    <option value="tercatat" <?= $tampilMode === 'tercatat' ? 'selected' : '' ?>>Anggota Tercatat Absen</option>
                    <option value="semua" <?= $tampilMode === 'semua' ? 'selected' : '' ?>>Semua Anggota Aktif (<?= count($allMemberAbs) ?>)</option>
                </select>
            </form>
            <button type="button" onclick="window.print()" class="doc-btn doc-btn-primary">🖨️ Cetak / Simpan PDF</button>
            <a href="lpj_periode.php?id_periode=<?= $idPeriode ?>&tampil=<?= e($tampilMode) ?>&format=doc" class="doc-btn doc-btn-success">📄 Unduh Word (.doc)</a>
            <a href="index.php" class="doc-btn doc-btn-outline">&larr; Kembali</a>
        </div>
    </div>
    <?php endif; ?>

    <div class="doc-sheet">
        <?= renderKopSuratDoc($logoSrc) ?>

        <div class="doc-heading">
            <h1>LAPORAN PERTANGGUNGJAWABAN (LPJ) AKHIR PERIODE</h1>
            <p><?= e(strtoupper((string)$selectedPeriode['nama_periode'])) ?></p>
            <div style="font-size:10.5pt;color:#334155;margin-top:4px;">
                Angkatan Kepengurusan: <?= e((string)$selectedPeriode['angkatan']) ?> &bull;
                Masa Bakti: <?= e((string)$selectedPeriode['tahun_mulai']) ?>/<?= e((string)$selectedPeriode['tahun_selesai']) ?> &bull;
                Status Periode: <?= e((string)$selectedPeriode['status']) ?>
            </div>
        </div>

        <table class="summary-boxes">
            <tr>
                <td class="summary-box">
                    <div class="summary-num"><?= $totalProker ?></div>
                    <div class="summary-lbl">Total Program Kerja</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#059669;"><?= $prokerTerlaksana ?> (<?= $persenProker ?>%)</div>
                    <div class="summary-lbl">Progja Terlaksana</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#0284c7;"><?= count($allFotoLpj) ?></div>
                    <div class="summary-lbl">Foto LPJ Terlampir</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#1e3a8a;"><?= $totalHadirSemua ?></div>
                    <div class="summary-lbl">Total Kehadiran Tercatat</div>
                </td>
            </tr>
        </table>

        <div class="doc-bab">BAB I. REKAPITULASI SELURUH PROGRAM KERJA PERIODE INI</div>
        <p class="doc-paragraph">
            Rekapitulasi pelaksanaan seluruh program kerja pada <?= e($selectedPeriode['nama_periode']) ?> (Terlaksana: <?= $prokerTerlaksana ?>, Sedang Terlaksana: <?= $prokerBerjalan ?>, Belum Terlaksana: <?= $prokerBelum ?>):
        </p>

        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:30px;">No</th>
                    <th style="width:90px;">Kode</th>
                    <th>Nama Program Kerja &amp; PJ</th>
                    <th style="width:125px;">Sasaran &amp; Dana</th>
                    <th style="width:105px;">Tanggal</th>
                    <th style="width:88px;">Status</th>
                    <th style="width:88px;">Absensi (H/I/S/A)</th>
                    <th style="width:54px;">Foto LPJ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prokerRows)): ?>
                    <tr>
                        <td colspan="8" class="text-center">Belum ada data program kerja pada periode kepengurusan ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prokerRows as $idx => $pk): ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td><?= e($pk['kode_progja']) ?></td>
                            <td>
                                <strong><?= e($pk['nama_progja']) ?></strong><br>
                                <?php if (!empty($pk['tema'])): ?>
                                    <span style="font-size:9.5pt;font-style:italic;color:#1e3a8a;">Tema: &ldquo;<?= e($pk['tema']) ?>&rdquo;</span><br>
                                <?php endif; ?>
                                <span style="font-size:9.5pt;color:#475569;">PJ: <?= e($pk['penanggung_jawab']) ?> &bull; <?= e($pk['lokasi']) ?></span>
                            </td>
                            <td>
                                <div><?= !empty($pk['sasaran_peserta']) ? e($pk['sasaran_peserta']) : 'Semua Anggota Aktif' ?></div>
                                <div style="font-size:9pt;color:#475569;">Dana: <?= !empty($pk['sumber_dana']) ? e($pk['sumber_dana']) : '-' ?></div>
                                <?php if ((int)($pk['anggaran_biaya'] ?? 0) > 0): ?>
                                    <div style="font-size:9pt;color:#059669;font-weight:600;">Anggaran: <?= e(format_rupiah($pk['anggaran_biaya'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= format_tanggal($pk['tanggal_mulai']) ?>
                                <?php if ($pk['tanggal_selesai'] !== $pk['tanggal_mulai']): ?>
                                    <br>s/d <?= format_tanggal($pk['tanggal_selesai']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><strong><?= e($pk['status']) ?></strong></td>
                            <td class="text-center"><?= (int)$pk['jml_hadir'] ?>/<?= (int)$pk['jml_izin'] ?>/<?= (int)$pk['jml_sakit'] ?>/<?= (int)$pk['jml_alpa'] ?></td>
                            <td class="text-center"><?= (int)$pk['jml_foto_lpj'] ?> foto</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="doc-bab">BAB II. REKAPITULASI ABSENSI PROGRAM KERJA &amp; LATIHAN RUTIN</div>
        <p class="doc-paragraph">
            Total rekaman absensi pada periode ini: <strong><?= $totalHadirSemua ?> Hadir</strong>, <strong><?= $totalIzinSemua ?> Izin</strong>, <strong><?= $totalSakitSemua ?> Sakit</strong>, dan <strong><?= $totalAlpaSemua ?> Alpa</strong>.
            <?php if ($tampilMode === 'tercatat'): ?>
                Tabel di bawah menampilkan <?= count($displayedMembers) ?> anggota yang memiliki riwayat absensi tercatat (gunakan pilihan tampilan "Semua Anggota Aktif" di toolbar bila ingin mencetak seluruh daftar <?= count($allMemberAbs) ?> anggota).
            <?php endif; ?>
        </p>

        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:30px;">No</th>
                    <th style="width:92px;">NPM</th>
                    <th>Nama Lengkap</th>
                    <th>Divisi &amp; Jabatan</th>
                    <th style="width:52px;">Proker</th>
                    <th style="width:54px;">Latihan</th>
                    <th style="width:42px;">Izin</th>
                    <th style="width:42px;">Sakit</th>
                    <th style="width:42px;">Alpa</th>
                    <th style="width:62px;">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($displayedMembers)): ?>
                    <tr>
                        <td colspan="10" class="text-center">Belum ada riwayat absensi anggota yang tercatat pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($displayedMembers as $i => $m): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= e($m['npm']) ?></td>
                            <td><strong><?= e($m['nama_lengkap']) ?></strong></td>
                            <td><?= e(($m['nama_divisi'] ?: 'Umum') . ' — ' . ($m['nama_jabatan'] ?: 'Anggota')) ?></td>
                            <td class="text-center"><strong><?= (int)$m['hadir_proker'] ?></strong></td>
                            <td class="text-center"><strong><?= (int)$m['hadir_latihan'] ?></strong></td>
                            <td class="text-center"><?= (int)$m['total_izin'] ?></td>
                            <td class="text-center"><?= (int)$m['total_sakit'] ?></td>
                            <td class="text-center"><?= (int)$m['total_alpa'] ?></td>
                            <td class="text-center"><strong><?= $m['persen_hadir'] ?>%</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="doc-bab">BAB III. LAMPIRAN DOKUMENTASI FOTO LPJ PROGRAM KERJA</div>
        <?php if (empty($allFotoLpj)): ?>
            <p class="doc-paragraph" style="color:#475569;">Belum ada foto dokumentasi LPJ yang diunggah pada program kerja periode ini.</p>
        <?php else: ?>
            <table class="foto-grid">
                <?php foreach (array_chunk($allFotoLpj, 2) as $pairIdx => $pair): ?>
                    <tr>
                        <?php foreach ($pair as $colIdx => $f): ?>
                            <?php
                            $numFoto = ($pairIdx * 2) + $colIdx + 1;
                            $absFoto = ROOT_PATH . '/uploads/lpj_progja/' . $f['file_foto'];
                            $fotoSrc = $isDoc
                                ? imageToDataUri($absFoto)
                                : (file_exists($absFoto) ? BASE_URL . '/uploads/lpj_progja/' . $f['file_foto'] : null);
                            ?>
                            <td class="foto-card">
                                <?php if ($fotoSrc): ?>
                                    <img src="<?= e($fotoSrc) ?>" alt="Foto LPJ <?= $numFoto ?>">
                                <?php endif; ?>
                                <div class="foto-caption">
                                    <strong>[<?= e($f['kode_progja']) ?>] <?= e($f['nama_progja']) ?></strong><br>
                                    <?= nl2br(e($f['keterangan_foto'])) ?>
                                </div>
                            </td>
                        <?php endforeach; ?>
                        <?php if (count($pair) === 1): ?>
                            <td style="width:50%;"></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <div class="doc-bab">BAB IV. PENUTUP &amp; LEMBAR PENGESAHAN AKHIR PERIODE</div>
        <p class="doc-paragraph">
            Demikian Laporan Pertanggungjawaban (LPJ) Akhir Periode <?= e($selectedPeriode['nama_periode']) ?> ini disusun sebagai dokumentasi resmi pelaksanaan program kerja dan partisipasi anggota UKM Olahraga Politeknik Negeri Lampung.
        </p>

        <div style="text-align:right;margin:14px 0 6px;">
            Bandar Lampung, <?= format_tanggal(date('Y-m-d')) ?>
        </div>

        <table class="ttd-table">
            <tr>
                <td>
                    <div>Sekretaris Umum,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($pengesahan['sekretaris_umum']) ?></div>
                </td>
                <td>
                    <div>Bendahara Umum,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($pengesahan['bendahara_umum']) ?></div>
                </td>
            </tr>
            <tr>
                <td>
                    <div>Mengetahui,<br>Ketua Umum UKM Olahraga,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($pengesahan['ketua_umum']) ?></div>
                </td>
                <td>
                    <div>Menyetujui,<br>Pembina UKM Olahraga,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($pengesahan['pembina']) ?></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
