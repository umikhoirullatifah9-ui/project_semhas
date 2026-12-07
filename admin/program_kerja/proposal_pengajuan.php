<?php
/**
 * Unduh / Cetak Proposal Pengajuan Program Kerja
 * Mendukung Pratinjau Cetak / Save PDF dan Unduh Microsoft Word (.doc).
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

$idPeriode = (int)($progja['id_periode'] ?? 1);
$pengesahan = ambilPengurusPengesahan($pdo, $idPeriode);
$isDoc = (($_GET['format'] ?? '') === 'doc');
$isAgendaDoc = (($progja['kategori'] ?? 'Program Kerja') === 'Agenda');
$docLabel = $isAgendaDoc ? 'Agenda' : 'Program Kerja';
$docLabelUpper = strtoupper($docLabel);

// Ambil Susunan Kepanitiaan Program Kerja ini
$panitiaList = [];
try {
    $stPan = $pdo->prepare("
        SELECT pk.jabatan_panitia, a.nama_lengkap, a.npm, d.nama_divisi
        FROM progja_kepanitiaan pk
        JOIN anggota a ON pk.id_anggota = a.id_anggota
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        WHERE pk.id_progja = :pid
        ORDER BY pk.urutan ASC, pk.jabatan_panitia ASC, a.nama_lengkap ASC
    ");
    $stPan->execute([':pid' => $idProgja]);
    $panitiaList = $stPan->fetchAll();
} catch (PDOException $e) {
    $panitiaList = [];
}

// Ambil Rincian Anggaran Biaya (RAB) Program Kerja ini, kelompokkan per kategori
$anggaranList = [];
$anggaranGrouped = [];
$totalRab = 0;
try {
    $stAng = $pdo->prepare("SELECT * FROM progja_anggaran WHERE id_progja = :pid ORDER BY id_anggaran ASC");
    $stAng->execute([':pid' => $idProgja]);
    $anggaranList = $stAng->fetchAll();
    foreach ($anggaranList as $angRow) {
        $totalRab += (int)$angRow['subtotal'];
        $katKey = strtoupper(trim((string)($angRow['kategori_biaya'] ?? 'UMUM')));
        if ($katKey === '') {
            $katKey = 'UMUM';
        }
        $anggaranGrouped[$katKey][] = $angRow;
    }
} catch (PDOException $e) {
    $anggaranList = [];
    $anggaranGrouped = [];
}
$totalAnggaran = $totalRab > 0 ? $totalRab : (int)($progja['anggaran_biaya'] ?? 0);

// Ambil Rangkaian Kegiatan (Rundown Acara) Program Kerja ini
$rangkaianList = [];
try {
    $stRk = $pdo->prepare("SELECT * FROM progja_rangkaian_kegiatan WHERE id_progja = :pid ORDER BY urutan ASC, id_rangkaian ASC");
    $stRk->execute([':pid' => $idProgja]);
    $rangkaianList = $stRk->fetchAll();
} catch (PDOException $e) {
    $rangkaianList = [];
}
$rkSpans = hitung_rowspan_rangkaian($rangkaianList);

$logoAbs = ROOT_PATH . '/assets/img/logo-ukm-olahraga.png';
$logoSrc = $isDoc
    ? imageToDataUri($logoAbs)
    : (file_exists($logoAbs) ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : null);

$fileName = ($isAgendaDoc ? 'Proposal_Pengajuan_Agenda_' : 'Proposal_Pengajuan_') . slugFilename($progja['kode_progja'] . '_' . $progja['nama_progja']) . '.doc';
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
    <title>Proposal Pengajuan - <?= e($progja['nama_progja']) ?></title>
    <?= renderDocBaseStyles($isDoc) ?>
</head>
<body>
    <?php if (!$isDoc): ?>
    <div class="doc-toolbar no-print">
        <div class="doc-toolbar-title">Proposal Pengajuan: <?= e($progja['kode_progja']) ?> — <?= e($progja['nama_progja']) ?></div>
        <div class="doc-toolbar-actions">
            <button type="button" onclick="window.print()" class="doc-btn doc-btn-primary">🖨️ Cetak / Simpan PDF</button>
            <a href="proposal_pengajuan.php?id=<?= $idProgja ?>&format=doc" class="doc-btn doc-btn-success">📄 Unduh Word (.doc)</a>
            <a href="detail.php?id=<?= $idProgja ?>" class="doc-btn doc-btn-outline">&larr; Kembali ke Detail</a>
        </div>
    </div>
    <?php endif; ?>

    <div class="doc-sheet">
        <?= renderKopSuratDoc($logoSrc) ?>

        <div class="doc-heading">
            <h1>PROPOSAL PENGAJUAN <?= $docLabelUpper ?></h1>
            <p><?= e(strtoupper((string)$progja['nama_progja'])) ?></p>
            <?php if (!empty($progja['tema'])): ?>
                <div style="font-size:11pt;font-style:italic;color:#1e3a8a;margin-top:4px;">
                    &ldquo;<?= e($progja['tema']) ?>&rdquo;
                </div>
            <?php endif; ?>
            <div style="font-size:10.5pt;color:#334155;margin-top:4px;">
                <?= e($progja['nama_periode'] ?? 'Kepengurusan UKM Olahraga') ?>
                (<?= e((string)($progja['tahun_mulai'] ?? date('Y'))) ?>/<?= e((string)($progja['tahun_selesai'] ?? (date('Y') + 1))) ?>)
            </div>
        </div>

        <table class="doc-meta-table">
            <tr>
                <td>Kode <?= $docLabel ?></td>
                <td>:</td>
                <td><strong><?= e($progja['kode_progja']) ?></strong></td>
            </tr>
            <?php if (!empty($progja['tema'])): ?>
            <tr>
                <td>Tema Kegiatan</td>
                <td>:</td>
                <td><em>&ldquo;<?= e($progja['tema']) ?>&rdquo;</em></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td>Jumlah Sasaran Peserta</td>
                <td>:</td>
                <td><?= !empty($progja['sasaran_peserta']) ? e($progja['sasaran_peserta']) : 'Semua Anggota Aktif' ?></td>
            </tr>
            <tr>
                <td>Penanggung Jawab (PJ)</td>
                <td>:</td>
                <td><?= e($progja['penanggung_jawab']) ?></td>
            </tr>
            <tr>
                <td>Tanggal Pelaksanaan</td>
                <td>:</td>
                <td>
                    <?= format_tanggal($progja['tanggal_mulai']) ?>
                    <?php if ($progja['tanggal_selesai'] !== $progja['tanggal_mulai']): ?>
                        s/d <?= format_tanggal($progja['tanggal_selesai']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Lokasi Pelaksanaan</td>
                <td>:</td>
                <td><?= e($progja['lokasi']) ?></td>
            </tr>
            <tr>
                <td>Sumber Dana</td>
                <td>:</td>
                <td><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></td>
            </tr>
            <tr>
                <td>Anggaran Biaya</td>
                <td>:</td>
                <td><strong><?= $totalAnggaran > 0 ? e(format_rupiah($totalAnggaran)) : '-' ?></strong></td>
            </tr>
        </table>

        <div class="doc-bab">BAB I. PENDAHULUAN</div>
        <p style="margin:6px 0 4px;font-weight:bold;">A. Latar Belakang Kegiatan</p>
        <p class="doc-paragraph">
            Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung merencanakan pelaksanaan program kerja "<?= e($progja['nama_progja']) ?>" sebagai bagian dari penguatan pembinaan olahraga, sportivitas, dan solidaritas mahasiswa.
        </p>

        <p style="margin:10px 0 4px;font-weight:bold;">B. Tujuan &amp; Target Kegiatan</p>
        <p class="doc-paragraph">
            <?= !empty($progja['target_kegiatan'])
                ? nl2br(e($progja['target_kegiatan']))
                : 'Terlaksananya program kerja secara tertib, partisipatif, dan terukur untuk mendukung prestasi serta keaktifan anggota UKM Olahraga Politeknik Negeri Lampung.' ?>
        </p>

        <div class="doc-bab">BAB II. RENCANA PELAKSANAAN KEGIATAN</div>
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:32%;">Komponen Pelaksanaan</th>
                    <th>Rincian Rencana Program Kerja</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Nama <?= $docLabel ?></strong></td>
                    <td><?= e($progja['nama_progja']) ?></td>
                </tr>
                <?php if (!empty($progja['tema'])): ?>
                <tr>
                    <td><strong>Tema Kegiatan</strong></td>
                    <td><em>&ldquo;<?= e($progja['tema']) ?>&rdquo;</em></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td><strong>Kode <?= $docLabel ?></strong></td>
                    <td><?= e($progja['kode_progja']) ?></td>
                </tr>
                <tr>
                    <td><strong>Jumlah Sasaran Peserta</strong></td>
                    <td><?= !empty($progja['sasaran_peserta']) ? e($progja['sasaran_peserta']) : 'Semua Anggota Aktif' ?></td>
                </tr>
                <tr>
                    <td><strong>Penanggung Jawab</strong></td>
                    <td><?= e($progja['penanggung_jawab']) ?></td>
                </tr>
                <tr>
                    <td><strong>Jadwal Pelaksanaan</strong></td>
                    <td>
                        <?= format_tanggal($progja['tanggal_mulai'], true) ?>
                        <?php if ($progja['tanggal_selesai'] !== $progja['tanggal_mulai']): ?>
                            sampai dengan <?= format_tanggal($progja['tanggal_selesai'], true) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>Tempat / Lokasi</strong></td>
                    <td><?= e($progja['lokasi']) ?></td>
                </tr>
                <tr>
                    <td><strong>Sumber Dana</strong></td>
                    <td><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></td>
                </tr>
                <tr>
                    <td><strong>Anggaran Biaya</strong></td>
                    <td><strong><?= $totalAnggaran > 0 ? e(format_rupiah($totalAnggaran)) : '-' ?></strong></td>
                </tr>
            </tbody>
        </table>

        <div class="doc-bab">BAB III. SUSUNAN KEPANITIAAN PELAKSANA</div>
        <?php if (empty($panitiaList)): ?>
            <p class="doc-paragraph">
                Susunan kepanitiaan pelaksana dipimpin oleh Penanggung Jawab (<?= e($progja['penanggung_jawab']) ?>) bersama pengurus dan anggota UKM Olahraga Politeknik Negeri Lampung yang ditugaskan.
            </p>
        <?php else: ?>
            <table class="doc-table">
                <thead>
                    <tr>
                        <th style="width:36px;">No</th>
                        <th>Jabatan Kepanitiaan</th>
                        <th>Nama Lengkap</th>
                        <th style="width:105px;">NPM</th>
                        <th>Divisi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($panitiaList as $pIdx => $pan): ?>
                        <tr>
                            <td class="text-center"><?= $pIdx + 1 ?></td>
                            <td><strong><?= e($pan['jabatan_panitia']) ?></strong></td>
                            <td><?= e($pan['nama_lengkap']) ?></td>
                            <td><?= e($pan['npm'] ?: '-') ?></td>
                            <td><?= e($pan['nama_divisi'] ?: 'Umum') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="doc-bab">BAB IV. RENCANA ANGGARAN BIAYA (RAB)</div>
        <?php if (!empty($anggaranGrouped)): ?>
            <?php $katSummary = []; ?>
            <?php foreach ($anggaranGrouped as $katTitle => $katItems): ?>
                <?php $katSub = 0; ?>
                <table class="doc-table" style="margin-bottom:12px;">
                    <thead>
                        <tr>
                            <th colspan="6" style="text-align:center;font-weight:bold;font-size:10.5pt;background:#e2e8f0;color:#0f172a;"><?= e($katTitle) ?></th>
                        </tr>
                        <tr>
                            <th style="width:36px;text-align:center;">NO</th>
                            <th>KETERANGAN</th>
                            <th style="width:110px;text-align:center;">HARGA</th>
                            <th style="width:70px;text-align:center;">VOLUME</th>
                            <th style="width:80px;text-align:center;">SATUAN</th>
                            <th style="width:120px;text-align:center;">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($katItems as $aIdx => $ang): ?>
                            <?php $katSub += (int)$ang['subtotal']; ?>
                            <tr>
                                <td class="text-center"><?= $aIdx + 1 ?></td>
                                <td>
                                    <?= e($ang['uraian_kebutuhan']) ?>
                                    <?php if (!empty($ang['keterangan'])): ?>
                                        <div style="font-size:9pt;color:#475569;"><?= e($ang['keterangan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center;"><?= e(format_rupiah($ang['harga_satuan'])) ?></td>
                                <td class="text-center"><?= e((string)$ang['volume']) ?></td>
                                <td class="text-center"><?= e($ang['satuan']) ?></td>
                                <td style="text-align:right;"><?= e(format_rupiah($ang['subtotal'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="5" style="text-align:center;font-weight:bold;background:#f8fafc;">TOTAL <?= e($katTitle) ?></td>
                            <td style="text-align:right;font-weight:bold;background:#f8fafc;"><?= e(format_rupiah($katSub)) ?></td>
                        </tr>
                    </tbody>
                </table>
                <?php $katSummary[$katTitle] = $katSub; ?>
            <?php endforeach; ?>

            <table class="doc-table" style="margin-top:10px;">
                <thead>
                    <tr>
                        <th colspan="3" style="text-align:center;font-weight:bold;background:#e2e8f0;color:#0f172a;">REKAPITULASI TOTAL KESELURUHAN ANGGARAN BIAYA</th>
                    </tr>
                    <tr>
                        <th style="width:40px;text-align:center;">NO</th>
                        <th>KATEGORI KEBUTUHAN</th>
                        <th style="width:150px;text-align:right;">JUMLAH</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sNo = 1; ?>
                    <?php foreach ($katSummary as $kName => $kVal): ?>
                        <tr>
                            <td class="text-center"><?= $sNo++ ?></td>
                            <td><?= e($kName) ?></td>
                            <td style="text-align:right;"><?= e(format_rupiah($kVal)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="2" style="text-align:center;font-weight:bold;background:#f1f5f9;">TOTAL KESELURUHAN</td>
                        <td style="text-align:right;font-weight:bold;background:#f1f5f9;font-size:11pt;"><?= e(format_rupiah($totalAnggaran)) ?></td>
                    </tr>
                </tbody>
            </table>
            <p class="doc-paragraph" style="margin-top:6px;">
                Sumber Dana: <strong><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></strong>.
            </p>
        <?php elseif ($totalAnggaran > 0): ?>
            <table class="doc-table">
                <thead>
                    <tr>
                        <th style="width:36px;">No</th>
                        <th>Keterangan Anggaran</th>
                        <th style="width:180px;">Sumber Dana</th>
                        <th style="width:140px;">Estimasi Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center">1</td>
                        <td>Total Kebutuhan Anggaran Pelaksanaan <?= e($progja['nama_progja']) ?></td>
                        <td><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></td>
                        <td style="text-align:right;"><strong><?= e(format_rupiah($totalAnggaran)) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <p class="doc-paragraph">
                Sumber Dana: <strong><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></strong>. Rincian kebutuhan anggaran disusun dan disesuaikan dengan ketentuan administrasi keuangan UKM Olahraga Politeknik Negeri Lampung.
            </p>
        <?php endif; ?>

        <div class="doc-bab">BAB V. RANGKAIAN KEGIATAN</div>
        <?php if (!empty($rangkaianList)): ?>
            <div style="text-align:center;font-weight:bold;font-size:11pt;margin:8px 0 10px;line-height:1.4;">
                RANGKAIAN KEGIATAN<br>
                <?= e(strtoupper($progja['nama_progja'])) ?>
            </div>
            <table class="doc-table" border="1" cellspacing="0" cellpadding="6">
                <thead>
                    <tr>
                        <th style="width:15%;text-align:center;">Hari/Tanggal</th>
                        <th style="width:14%;text-align:center;">Tempat</th>
                        <th style="width:14%;text-align:center;">Waktu</th>
                        <th style="width:41%;text-align:center;">Acara</th>
                        <th style="width:16%;text-align:center;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rangkaianList as $rkIdx => $rkRow): ?>
                        <?php $sp = $rkSpans[$rkIdx] ?? ['hari' => 1, 'tempat' => 1, 'ket' => 1]; ?>
                        <tr>
                            <?php if ($sp['hari'] > 0): ?>
                                <td<?= $sp['hari'] > 1 ? ' rowspan="' . (int)$sp['hari'] . '"' : '' ?> style="vertical-align:middle;">
                                    <?= trim((string)$rkRow['hari_tanggal']) !== '' ? e($rkRow['hari_tanggal']) : '-' ?>
                                </td>
                            <?php endif; ?>
                            <?php if ($sp['tempat'] > 0): ?>
                                <td<?= $sp['tempat'] > 1 ? ' rowspan="' . (int)$sp['tempat'] . '"' : '' ?> style="vertical-align:middle;">
                                    <?= trim((string)$rkRow['tempat']) !== '' ? e($rkRow['tempat']) : '-' ?>
                                </td>
                            <?php endif; ?>
                            <td style="vertical-align:top;white-space:nowrap;">
                                <?= trim((string)$rkRow['waktu']) !== '' ? e($rkRow['waktu']) : '-' ?>
                            </td>
                            <td style="vertical-align:top;">
                                <?= format_acara_rangkaian_html($rkRow['acara']) ?>
                            </td>
                            <?php if ($sp['ket'] > 0): ?>
                                <td<?= $sp['ket'] > 1 ? ' rowspan="' . (int)$sp['ket'] . '"' : '' ?> style="vertical-align:middle;">
                                    <?= trim((string)($rkRow['keterangan'] ?? '')) !== '' ? e($rkRow['keterangan']) : '-' ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="doc-paragraph">
                Jadwal pelaksanaan dan susunan acara kegiatan akan dilaksanakan pada waktu yang telah ditentukan serta disesuaikan dengan ketetapan panitia pelaksana.
            </p>
        <?php endif; ?>

        <div class="doc-bab">BAB VI. PENUTUP &amp; LEMBAR PENGESAHAN</div>
        <p class="doc-paragraph">
            Demikian proposal pengajuan program kerja ini disusun sebagai acuan pelaksanaan kegiatan dan permohonan dukungan kepada pihak terkait. Atas perhatian dan persetujuan yang diberikan, kami ucapkan terima kasih.
        </p>

        <div style="text-align:right;margin:14px 0 6px;">
            Bandar Lampung, <?= format_tanggal(date('Y-m-d')) ?>
        </div>

        <table class="ttd-table">
            <tr>
                <td>
                    <div>Penanggung Jawab <?= $docLabel ?>,</div>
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
