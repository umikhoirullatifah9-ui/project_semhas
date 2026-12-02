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

$logoAbs = ROOT_PATH . '/assets/img/logo-ukm-olahraga.png';
$logoSrc = $isDoc
    ? imageToDataUri($logoAbs)
    : (file_exists($logoAbs) ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : null);

$fileName = 'Proposal_Pengajuan_' . slugFilename($progja['kode_progja'] . '_' . $progja['nama_progja']) . '.doc';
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
            <h1>PROPOSAL PENGAJUAN PROGRAM KERJA</h1>
            <p><?= e(strtoupper((string)$progja['nama_progja'])) ?></p>
            <div style="font-size:10.5pt;color:#334155;margin-top:4px;">
                <?= e($progja['nama_periode'] ?? 'Kepengurusan UKM Olahraga') ?>
                (<?= e((string)($progja['tahun_mulai'] ?? date('Y'))) ?>/<?= e((string)($progja['tahun_selesai'] ?? (date('Y') + 1))) ?>)
            </div>
        </div>

        <table class="doc-meta-table">
            <tr>
                <td>Kode Program Kerja</td>
                <td>:</td>
                <td><strong><?= e($progja['kode_progja']) ?></strong></td>
            </tr>
            <tr>
                <td>Divisi / Penyelenggara</td>
                <td>:</td>
                <td><?= e($progja['nama_divisi'] ?: 'Umum (Semua Divisi UKM Olahraga)') ?></td>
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
        </table>

        <div class="doc-bab">BAB I. PENDAHULUAN</div>
        <p style="margin:6px 0 4px;font-weight:bold;">A. Latar Belakang &amp; Deskripsi Kegiatan</p>
        <p class="doc-paragraph">
            <?= !empty($progja['deskripsi'])
                ? nl2br(e($progja['deskripsi']))
                : 'Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung merencanakan pelaksanaan program kerja "' . e($progja['nama_progja']) . '" sebagai bagian dari penguatan pembinaan olahraga, sportivitas, dan solidaritas mahasiswa.' ?>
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
                    <td><strong>Nama Program Kerja</strong></td>
                    <td><?= e($progja['nama_progja']) ?></td>
                </tr>
                <tr>
                    <td><strong>Kode Program Kerja</strong></td>
                    <td><?= e($progja['kode_progja']) ?></td>
                </tr>
                <tr>
                    <td><strong>Divisi Pengampu</strong></td>
                    <td><?= e($progja['nama_divisi'] ?: 'Tingkat UKM (Semua Cabang Olahraga)') ?></td>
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
                    <td><strong>Catatan / Keterangan</strong></td>
                    <td><?= !empty($progja['keterangan']) ? nl2br(e($progja['keterangan'])) : 'Kegiatan dilaksanakan sesuai jadwal dan prosedur UKM Olahraga Politeknik Negeri Lampung.' ?></td>
                </tr>
            </tbody>
        </table>

        <div class="doc-bab">BAB III. PENUTUP &amp; LEMBAR PENGESAHAN</div>
        <p class="doc-paragraph">
            Demikian proposal pengajuan program kerja ini disusun sebagai acuan pelaksanaan kegiatan dan permohonan dukungan kepada pihak terkait. Atas perhatian dan persetujuan yang diberikan, kami ucapkan terima kasih.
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
