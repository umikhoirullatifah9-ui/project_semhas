<?php
/**
 * Unduh / Cetak Proposal LPJ Program Kerja
 * Wajib memenuhi 2 syarat:
 *   1) Program kerja berstatus 'Terlaksana' (selesai)
 *   2) Minimal 1 foto dokumentasi beserta keterangan foto pada progja_dokumentasi_lpj
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/progja_doc_helper.php';

$idProgja = (int)($_GET['id'] ?? 0);
if ($idProgja <= 0) {
    set_flash('danger', 'Program kerja tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$st = $pdo->prepare("
    SELECT p.*, d.nama_divisi, pk.nama_periode, pk.angkatan, pk.tahun_mulai, pk.tahun_selesai
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN periode_kepengurusan pk ON p.id_periode = pk.id_periode
    WHERE p.id_progja = :id
");
$st->execute([':id' => $idProgja]);
$progja = $st->fetch();

if (!$progja) {
    set_flash('danger', 'Program kerja tidak ditemukan.');
    header('Location: index.php');
    exit;
}

// Syarat 1: Program kerja harus berstatus Terlaksana
if ($progja['status'] !== 'Terlaksana') {
    set_flash('warning', 'Proposal LPJ hanya dapat diunduh setelah program kerja berstatus "Terlaksana" (Selesai).');
    header('Location: detail.php?id=' . $idProgja);
    exit;
}

// Syarat 2: Wajib memiliki minimal 1 foto + keterangan foto LPJ
$stFoto = $pdo->prepare("
    SELECT *
    FROM progja_dokumentasi_lpj
    WHERE id_progja = :id AND TRIM(COALESCE(keterangan_foto, '')) != ''
    ORDER BY id_foto_lpj ASC
");
$stFoto->execute([':id' => $idProgja]);
$fotoList = $stFoto->fetchAll();

if (empty($fotoList)) {
    set_flash('warning', 'Sebelum mengunduh Proposal LPJ, Anda wajib menginput minimal 1 foto dokumentasi beserta keterangan foto terlebih dahulu.');
    header('Location: detail.php?id=' . $idProgja . '#dokumentasi-lpj');
    exit;
}

// Ambil rekap absensi pada program kerja ini
$idKegiatan = (int)($progja['id_kegiatan'] ?? 0);
$stAbs = $pdo->prepare("
    SELECT ab.status_kehadiran, ab.waktu_absen, ab.keterangan,
           a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi, j.nama_jabatan
    FROM absensi ab
    JOIN anggota a ON ab.id_anggota = a.id_anggota
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    WHERE (ab.id_progja = :id_progja OR (:id_keg1 > 0 AND ab.id_kegiatan = :id_keg2))
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    ORDER BY FIELD(ab.status_kehadiran, 'Hadir', 'Izin', 'Sakit', 'Alpa'), a.nama_lengkap ASC
");
$stAbs->execute([
    ':id_progja' => $idProgja,
    ':id_keg1'   => $idKegiatan,
    ':id_keg2'   => $idKegiatan,
]);
$absensiList = $stAbs->fetchAll();

$cntHadir = 0;
$cntIzin  = 0;
$cntSakit = 0;
$cntAlpa  = 0;
foreach ($absensiList as $ab) {
    if ($ab['status_kehadiran'] === 'Hadir') $cntHadir++;
    elseif ($ab['status_kehadiran'] === 'Izin') $cntIzin++;
    elseif ($ab['status_kehadiran'] === 'Sakit') $cntSakit++;
    elseif ($ab['status_kehadiran'] === 'Alpa') $cntAlpa++;
}
$totalAbsen = count($absensiList);

$idPeriode = (int)($progja['id_periode'] ?? 1);
$pengesahan = ambilPengurusPengesahan($pdo, $idPeriode);
$isDoc = (($_GET['format'] ?? '') === 'doc');

$logoAbs = ROOT_PATH . '/assets/img/logo-ukm-olahraga.png';
$logoSrc = $isDoc
    ? imageToDataUri($logoAbs)
    : (file_exists($logoAbs) ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : null);

$fileName = 'LPJ_Progja_' . slugFilename($progja['kode_progja'] . '_' . $progja['nama_progja']) . '.doc';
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
    <title>Proposal LPJ - <?= e($progja['nama_progja']) ?></title>
    <?= renderDocBaseStyles($isDoc) ?>
</head>
<body>
    <?php if (!$isDoc): ?>
    <div class="doc-toolbar no-print">
        <div class="doc-toolbar-title">Proposal LPJ Program Kerja: <?= e($progja['kode_progja']) ?> — <?= e($progja['nama_progja']) ?></div>
        <div class="doc-toolbar-actions">
            <button type="button" onclick="window.print()" class="doc-btn doc-btn-primary">🖨️ Cetak / Simpan PDF</button>
            <a href="proposal_lpj.php?id=<?= $idProgja ?>&format=doc" class="doc-btn doc-btn-success">📄 Unduh Word (.doc)</a>
            <a href="detail.php?id=<?= $idProgja ?>" class="doc-btn doc-btn-outline">&larr; Kembali ke Detail</a>
        </div>
    </div>
    <?php endif; ?>

    <div class="doc-sheet">
        <?= renderKopSuratDoc($logoSrc) ?>

        <div class="doc-heading">
            <h1>LAPORAN PERTANGGUNGJAWABAN (LPJ) PROGRAM KERJA</h1>
            <p><?= e(strtoupper((string)$progja['nama_progja'])) ?></p>
            <div style="font-size:10.5pt;color:#334155;margin-top:4px;">
                <?= e($progja['nama_periode'] ?? 'Kepengurusan UKM Olahraga') ?>
                (<?= e((string)($progja['tahun_mulai'] ?? date('Y'))) ?>/<?= e((string)($progja['tahun_selesai'] ?? (date('Y') + 1))) ?>)
            </div>
        </div>

        <div class="doc-bab">BAB I. IDENTITAS &amp; REALISASI PROGRAM KERJA</div>
        <table class="doc-meta-table">
            <tr>
                <td>Kode Program Kerja</td>
                <td>:</td>
                <td><strong><?= e($progja['kode_progja']) ?></strong></td>
            </tr>
            <tr>
                <td>Divisi Pengampu</td>
                <td>:</td>
                <td><?= e($progja['nama_divisi'] ?: 'Umum (Semua Divisi UKM Olahraga)') ?></td>
            </tr>
            <tr>
                <td>Penanggung Jawab (PJ)</td>
                <td>:</td>
                <td><?= e($progja['penanggung_jawab']) ?></td>
            </tr>
            <tr>
                <td>Waktu Pelaksanaan</td>
                <td>:</td>
                <td>
                    <?= format_tanggal($progja['tanggal_mulai']) ?>
                    <?php if ($progja['tanggal_selesai'] !== $progja['tanggal_mulai']): ?>
                        s/d <?= format_tanggal($progja['tanggal_selesai']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Lokasi Kegiatan</td>
                <td>:</td>
                <td><?= e($progja['lokasi']) ?></td>
            </tr>
            <tr>
                <td>Status Realisasi</td>
                <td>:</td>
                <td><strong><?= e($progja['status']) ?></strong></td>
            </tr>
        </table>

        <p style="margin:8px 0 4px;font-weight:bold;">A. Uraian Pelaksanaan Kegiatan</p>
        <p class="doc-paragraph">
            <?= !empty($progja['deskripsi'])
                ? nl2br(e($progja['deskripsi']))
                : 'Program kerja "' . e($progja['nama_progja']) . '" telah selesai dilaksanakan dengan tertib sesuai rencana kerja UKM Olahraga Politeknik Negeri Lampung.' ?>
        </p>

        <p style="margin:8px 0 4px;font-weight:bold;">B. Capaian Target &amp; Evaluasi</p>
        <p class="doc-paragraph">
            <?= !empty($progja['target_kegiatan']) ? nl2br(e($progja['target_kegiatan'])) : 'Target pelaksanaan dan partisipasi anggota telah tercapai.' ?>
            <?php if (!empty($progja['keterangan'])): ?>
                <br>Catatan pelaksanaan: <?= nl2br(e($progja['keterangan'])) ?>
            <?php endif; ?>
        </p>

        <div class="doc-bab">BAB II. REKAPITULASI ABSENSI PESERTA &amp; PANITIA</div>
        <table class="summary-boxes">
            <tr>
                <td class="summary-box">
                    <div class="summary-num"><?= $totalAbsen ?></div>
                    <div class="summary-lbl">Total Tercatat</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#059669;"><?= $cntHadir ?></div>
                    <div class="summary-lbl">Hadir</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#d97706;"><?= $cntIzin ?></div>
                    <div class="summary-lbl">Izin</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#0284c7;"><?= $cntSakit ?></div>
                    <div class="summary-lbl">Sakit</div>
                </td>
                <td class="summary-box">
                    <div class="summary-num" style="color:#dc2626;"><?= $cntAlpa ?></div>
                    <div class="summary-lbl">Alpa</div>
                </td>
            </tr>
        </table>

        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th>NPM</th>
                    <th>Nama Lengkap</th>
                    <th>Divisi / Jabatan</th>
                    <th style="width:76px;">Kehadiran</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absensiList)): ?>
                    <tr>
                        <td colspan="6" class="text-center">Belum ada catatan absensi yang direkam pada program kerja ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($absensiList as $i => $ab): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= e($ab['npm']) ?></td>
                            <td><strong><?= e($ab['nama_lengkap']) ?></strong></td>
                            <td><?= e(($ab['nama_divisi'] ?: 'Umum') . ' — ' . ($ab['nama_jabatan'] ?: 'Anggota')) ?></td>
                            <td class="text-center"><strong><?= e($ab['status_kehadiran']) ?></strong></td>
                            <td><?= !empty($ab['keterangan']) ? e($ab['keterangan']) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="doc-bab">BAB III. LAMPIRAN DOKUMENTASI FOTO KEGIATAN</div>
        <p class="doc-paragraph">
            Berikut dokumentasi resmi pelaksanaan kegiatan beserta keterangan masing-masing foto (total <?= count($fotoList) ?> foto terlampir):
        </p>

        <table class="foto-grid">
            <?php foreach (array_chunk($fotoList, 2) as $pairIdx => $pair): ?>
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
                            <?php else: ?>
                                <div style="padding:30px;text-align:center;color:#64748b;">[File foto tidak ditemukan]</div>
                            <?php endif; ?>
                            <div class="foto-caption">
                                <strong>Foto <?= $numFoto ?>:</strong> <?= nl2br(e($f['keterangan_foto'])) ?>
                            </div>
                        </td>
                    <?php endforeach; ?>
                    <?php if (count($pair) === 1): ?>
                        <td style="width:50%;"></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="doc-bab">BAB IV. PENUTUP &amp; LEMBAR PENGESAHAN LPJ</div>
        <p class="doc-paragraph">
            Demikian Laporan Pertanggungjawaban (LPJ) Program Kerja "<?= e($progja['nama_progja']) ?>" ini dibuat dengan sebenar-benarnya sebagai bentuk pertanggungjawaban kepengurusan UKM Olahraga Politeknik Negeri Lampung.
        </p>

        <div style="text-align:right;margin:14px 0 6px;">
            Bandar Lampung, <?= format_tanggal(date('Y-m-d')) ?>
        </div>

        <table class="ttd-table">
            <tr>
                <td>
                    <div>Penanggung Jawab Program Kerja,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($progja['penanggung_jawab']) ?></div>
                </td>
                <td>
                    <div>Sekretaris Umum,</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= e($pengesahan['sekretaris_umum']) ?></div>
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
