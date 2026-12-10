<?php
/**
 * Unduh / Cetak Proposal Pengajuan Program Kerja
 * Desain resmi A4 Portrait menyerupai Proposal KIO I UKM Olahraga 2026.
 * Mendukung Preview Interaktif A4 (Semua Halaman / Satu per Satu / Zoom),
 * Cetak / Simpan PDF, dan Unduh Microsoft Word (.doc).
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/progja_doc_helper.php';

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

$isDoc = (($_GET['format'] ?? '') === 'doc');
$isAgendaDoc = (($progja['kategori'] ?? 'Program Kerja') === 'Agenda');
if ($isAgendaDoc || strtolower(trim((string)($PROKER_MODE ?? ''))) === 'agenda') {
    set_flash('warning', 'Fitur Proposal Pengajuan hanya tersedia untuk Program Kerja, tidak untuk Agenda.');
    header('Location: index.php');
    exit;
}

$idPeriode   = (int)($progja['id_periode'] ?? 1);
$pengesahan  = ambilPengurusPengesahan($pdo, $idPeriode);
$docLabel    = 'Program Kerja';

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
$anggaranList    = [];
$anggaranGrouped = [];
$totalRab        = 0;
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
    $anggaranList    = [];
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

$panitiaStruct  = kelompokkan_panitia_proposal($panitiaList, $progja, $pengesahan, $pdo);
$konten         = ekstrak_konten_proposal($progja, $rangkaianList);
$terbilangBiaya = terbilang_rupiah($totalAnggaran);
$tahunKegiatan  = $konten['tahun'];
$namaKegiatan   = trim((string)($progja['nama_progja'] ?? ''));
$namaUpper      = function_exists('mb_strtoupper') ? mb_strtoupper($namaKegiatan, 'UTF-8') : strtoupper($namaKegiatan);
$tglCetak       = format_tanggal(date('Y-m-d'));

$logoAbs          = ROOT_PATH . '/assets/img/logo-ukm-olahraga.png';
$kopBannerAbs     = ROOT_PATH . '/assets/img/proposal/kop-banner.png';
$footerBannerAbs  = ROOT_PATH . '/assets/img/proposal/footer-banner.png';
$coverLogoAbs     = ROOT_PATH . '/assets/img/proposal/logo-ukm-cover.jpg';
$watermarkAbs     = ROOT_PATH . '/assets/img/proposal/watermark-ukm.jpg';

$logoSrc = $isDoc
    ? imageToDataUri($logoAbs)
    : (file_exists($logoAbs) ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : null);

$kopBannerSrc = $isDoc
    ? imageToDataUri(file_exists($kopBannerAbs) ? $kopBannerAbs : $logoAbs)
    : (file_exists($kopBannerAbs) ? BASE_URL . '/assets/img/proposal/kop-banner.png' : $logoSrc);

$footerBannerSrc = $isDoc
    ? imageToDataUri(file_exists($footerBannerAbs) ? $footerBannerAbs : $logoAbs)
    : (file_exists($footerBannerAbs) ? BASE_URL . '/assets/img/proposal/footer-banner.png' : $logoSrc);

$coverLogoSrc = $isDoc
    ? imageToDataUri(file_exists($coverLogoAbs) ? $coverLogoAbs : $logoAbs)
    : (file_exists($coverLogoAbs) ? BASE_URL . '/assets/img/proposal/logo-ukm-cover.jpg' : $logoSrc);

$watermarkSrc = $isDoc
    ? imageToDataUri(file_exists($watermarkAbs) ? $watermarkAbs : $logoAbs)
    : (file_exists($watermarkAbs) ? BASE_URL . '/assets/img/proposal/watermark-ukm.jpg' : $logoSrc);

$fileName = 'Proposal_Pengajuan_' . slugFilename($progja['kode_progja'] . '_' . $namaKegiatan) . '.doc';
if ($isDoc) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/**
 * Helper lokal untuk merender satu baris Susunan Panitia pada tampilan preview A4.
 */
function renderPanitiaBarisHtml(string $no, string $jabatan, string $nama, bool $boldJab = true, bool $sectionStart = false, string $extraHtml = ''): string
{
    $cls = 'p-block panitia-row' . ($sectionStart ? ' is-section-start' : '');
    $jabCls = 'panitia-col-jab' . ($boldJab ? ' panitia-jab-bold' : '');
    return '<div class="' . $cls . '">'
        . '<span class="panitia-col-no">' . e($no) . '</span>'
        . '<span class="' . $jabCls . '">' . e($jabatan) . '</span>'
        . '<span class="panitia-col-sep">' . ($jabatan !== '' ? ':' : '') . '</span>'
        . '<span class="panitia-col-nama">' . e($nama) . $extraHtml . '</span>'
        . '</div>';
}

/* ==========================================================================
   MODE B: EXPORT MICROSOFT WORD (.doc)
   ========================================================================== */
if ($isDoc):
?>
<!DOCTYPE html>
<html lang="id" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <title>Proposal Kegiatan - <?= e($namaKegiatan) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 30mm 30mm 30mm 40mm;
        }
        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .doc-word-cover-kop {
            width: 100%;
            border-collapse: collapse;
            background: #0077cc;
            color: #ffffff;
            border-bottom: 4px solid #fde047;
        }
        .doc-word-cover-kop td {
            padding: 10px 12px;
            vertical-align: middle;
        }
        .doc-bab-title {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 8px 0 12px;
        }
        .doc-sub-title {
            font-size: 12pt;
            font-weight: bold;
            margin: 10px 0 4px;
        }
        .doc-p {
            text-align: justify;
            text-indent: 10mm;
            margin: 0 0 6px;
        }
        .doc-meta {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px;
        }
        .doc-meta td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 12px;
            font-size: 10.5pt;
        }
        .doc-table th, .doc-table td {
            border: 1px solid #0f172a;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .doc-table th {
            background: #dbeafe;
            color: #0b3b75;
            font-weight: bold;
            text-align: center;
        }
        .doc-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .doc-ttd td {
            vertical-align: top;
            padding: 4px 10px 8px 0;
        }
        .doc-ttd td:first-child {
            width: 62%;
        }
        .doc-ttd td:last-child {
            width: 38%;
            padding-right: 0;
        }
        .doc-footer-banner {
            width: 100%;
            border-collapse: collapse;
            background: #0077cc;
            color: #ffffff;
            border-top: 3px solid #fde047;
            margin-top: 24px;
        }
        .doc-footer-banner td {
            padding: 8px 12px;
            vertical-align: middle;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <!-- COVER -->
    <table class="doc-word-cover-kop" style="background-image:none;">
        <tr>
            <?php if (!empty($coverLogoSrc)): ?>
                <td style="width:76px;text-align:center;">
                    <img src="<?= e($coverLogoSrc) ?>" alt="Logo UKM Olahraga" width="66" height="66" style="border-radius:50%;">
                </td>
            <?php endif; ?>
            <td style="text-align:center;line-height:1.25;color:#000000;">
                <div style="font-size:11pt;font-weight:bold;">KEMENTERIAN PENDIDIKAN TINGGI, SAINS,<br>DAN TEKNOLOGI</div>
                <div style="font-size:13pt;font-weight:bold;">POLITEKNIK NEGERI LAMPUNG</div>
                <div style="font-size:12pt;font-weight:bold;">UKM OLAHRAGA</div>
                <div style="font-size:9pt;margin-top:2px;">
                    Alamat Jalan.Soekarno-Hata No.10 Rajabasa Bandar Lampung Telepon 0721 703995, Faxcimile 0721 787309<br>
                    Laman : <span style="color:#0000ff;text-decoration:underline;font-weight:bold;">www.polinela.ac.id</span><br>
                    Komplek Politeknik Negeri Lampung, Telp. (082178483020), Kode Pos 35144
                </div>
            </td>
        </tr>
    </table>

    <div style="text-align:center;margin-top:46px;">
        <div style="font-size:14pt;font-weight:bold;text-transform:uppercase;">PROPOSAL KEGIATAN</div>
        <div style="font-size:15pt;font-weight:bold;text-transform:uppercase;margin-top:8px;"><?= e($namaUpper) ?></div>
    </div>

    <div style="text-align:center;margin:64px 0;">
        <?php if (!empty($coverLogoSrc)): ?>
            <img src="<?= e($coverLogoSrc) ?>" alt="Logo UKM Olahraga" width="260" height="250">
        <?php endif; ?>
    </div>

    <div style="text-align:center;font-size:13.5pt;font-weight:bold;text-transform:uppercase;line-height:1.45;margin-top:40px;">
        UKM OLAHRAGA<br>
        POLITEKNIK NEGERI LAMPUNG<br>
        <?= e($tahunKegiatan) ?>
    </div>

    <table class="doc-footer-banner">
        <tr>
            <?php if (!empty($coverLogoSrc)): ?>
                <td style="width:68px;text-align:center;">
                    <img src="<?= e($coverLogoSrc) ?>" alt="Logo UKM" width="52" height="52" style="border-radius:50%;">
                </td>
            <?php endif; ?>
            <td style="text-align:right;font-size:9.5pt;font-weight:bold;line-height:1.25;color:#000000;">
                Salam Olahraga!<br>
                SALAM SATU JIWA SEMANGAT SPORTIFITAS<br>
                Cerdas, Disiplin, Sportif dan Bertanggung Jawab<br>
                UKM Olahraga <?= e($tahunKegiatan) ?>
            </td>
        </tr>
    </table>

    <!-- LEMBAR PENGESAHAN -->
    <div class="page-break"></div>
    <div class="doc-bab-title">LEMBAR PENGESAHAN</div>
    <table class="doc-meta">
        <tr><td style="width:170px;">Nama Kegiatan</td><td style="width:14px;">:</td><td><?= e($namaKegiatan) ?></td></tr>
        <tr><td>Tema</td><td>:</td><td><?= $konten['tema_bersih'] !== '' ? '&ldquo;' . e($konten['tema_bersih']) . '&rdquo;' : '-' ?></td></tr>
        <tr><td>Pelaksanaan</td><td>:</td><td>UKM Olahraga Politeknik Negeri Lampung</td></tr>
        <tr><td>Waktu Pelaksanaan</td><td>:</td><td><?= e($konten['tanggal_teks']) ?></td></tr>
        <tr><td>Tempat Pelaksanaan</td><td>:</td><td><?= e($progja['lokasi']) ?></td></tr>
        <tr><td>Target Sasaran</td><td>:</td><td><?= e($konten['sasaran_teks']) ?></td></tr>
        <tr><td>Total Biaya</td><td>:</td><td><strong><?= $totalAnggaran > 0 ? e(format_rupiah($totalAnggaran)) : 'Rp 0' ?></strong></td></tr>
        <tr><td>Terbilang</td><td>:</td><td><em><?= e($terbilangBiaya) ?></em></td></tr>
    </table>

    <div style="text-align:right;margin:12px 0 4px;">Bandar Lampung, <?= e($tglCetak) ?></div>
    <table class="doc-ttd">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div>Ketua Umum UKM Olahraga</div>
                <div style="height:56px;"></div>
                <div><?= e($pengesahan['ketua_umum']) ?></div>
                <div>NPM <?= e($pengesahan['ketua_umum_npm']) ?></div>
            </td>
            <td>
                <div>&nbsp;</div>
                <div>Ketua Pelaksana</div>
                <div style="height:56px;"></div>
                <div><?= e($panitiaStruct['ketua_pelaksana_meta']['nama']) ?></div>
                <div>NPM <?= e($panitiaStruct['ketua_pelaksana_meta']['npm']) ?></div>
            </td>
        </tr>
        <tr>
            <td style="padding-top:16px;">
                <div>Pembina UKM Olahraga</div>
                <div style="height:56px;"></div>
                <div><?= e($panitiaStruct['pembina']['nama']) ?></div>
                <div>NIP <?= e($panitiaStruct['pembina']['nip']) ?></div>
            </td>
            <td style="padding-top:16px;">
                <div>Presiden Mahasiswa</div>
                <div style="height:56px;"></div>
                <div>........................................</div>
                <div>NPM ....................</div>
            </td>
        </tr>
    </table>
    <div style="text-align:center;margin-top:14px;">
        <div>Wakil Direktur Bidang Kemahasiswaan</div>
        <div>Politeknik Negeri Lampung</div>
        <div style="height:56px;"></div>
        <div><?= e($panitiaStruct['penasehat']['nama']) ?></div>
        <div>NIP <?= e($panitiaStruct['penasehat']['nip']) ?></div>
    </div>

    <!-- BAB I -->
    <div class="page-break"></div>
    <div class="doc-bab-title">I. PENDAHULUAN</div>
    <div class="doc-sub-title">1.1 Latar Belakang</div>
    <?php foreach ($konten['latar_belakang_paragraphs'] as $lbPara): ?>
        <p class="doc-p"><?= e($lbPara) ?></p>
    <?php endforeach; ?>

    <div class="doc-sub-title">1.2 Tujuan Kegiatan</div>
    <p style="margin:0 0 4px 28px;">Tujuan dari kegiatan ini adalah :</p>
    <?php foreach ($konten['tujuan_items'] as $idx => $tItem): ?>
        <div style="margin:0 0 4px 28px;text-align:justify;"><?= ($idx + 1) ?>. <?= e($tItem) ?></div>
    <?php endforeach; ?>

    <div class="doc-sub-title">1.3 Dasar Kegiatan</div>
    <?php foreach ($konten['dasar_items'] as $idx => $dItem): ?>
        <div style="margin:0 0 4px 28px;text-align:justify;"><?= ($idx + 1) ?>. <?= e($dItem) ?></div>
    <?php endforeach; ?>

    <!-- BAB II -->
    <div class="page-break"></div>
    <div class="doc-bab-title">II. PELAKSANAAN KEGIATAN</div>
    <div class="doc-sub-title">2.1 Nama Kegiatan</div>
    <p class="doc-p">Kegiatan ini diberi nama &ldquo;<?= e($namaKegiatan) ?>&rdquo;.</p>

    <div class="doc-sub-title">2.2 Tema Kegiatan</div>
    <p class="doc-p">
        <?= $konten['tema_bersih'] !== ''
            ? 'Adapun tema kegiatan ini adalah <strong>&ldquo;' . e($konten['tema_bersih']) . '&rdquo;</strong>.'
            : 'Tema kegiatan diselaraskan dengan visi pembinaan sportivitas dan solidaritas UKM Olahraga Politeknik Negeri Lampung.' ?>
    </p>

    <div class="doc-sub-title">2.3 Bentuk Kegiatan</div>
    <?php foreach ($konten['bentuk_kegiatan_paragraphs'] as $bPara): ?>
        <p class="doc-p"><?= e($bPara) ?></p>
    <?php endforeach; ?>

    <div class="doc-sub-title">2.4 Sasaran Kegiatan</div>
    <p class="doc-p">Sasaran peserta pada kegiatan ini yaitu <?= e($konten['sasaran_teks']) ?>.</p>

    <div class="doc-sub-title">2.5 Pelaksanaan Kegiatan</div>
    <p class="doc-p">Kegiatan ini diselenggarakan oleh Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung.</p>

    <div class="doc-sub-title">2.6 Waktu dan Tempat Kegiatan</div>
    <p style="margin:0 0 4px 28px;">Penyelenggaraan kegiatan ini diadakan pada :</p>
    <table class="doc-meta" style="margin-left:28px;width:92%;">
        <tr><td style="width:130px;">Hari, tanggal</td><td style="width:14px;">:</td><td><?= e($konten['tanggal_teks']) ?></td></tr>
        <tr><td>Waktu</td><td>:</td><td><?= e($konten['waktu_teks']) ?></td></tr>
        <tr><td>Tempat</td><td>:</td><td><?= e($progja['lokasi']) ?></td></tr>
    </table>

    <div class="doc-sub-title">2.7 Susunan Panitia</div>
    <div style="margin-left:28px;">(Susunan Panitia Terlampir)</div>
    <div class="doc-sub-title">2.8 Rangkaian Kegiatan</div>
    <div style="margin-left:28px;">(Rangkaian Kegiatan Terlampir)</div>
    <div class="doc-sub-title">2.9 Estimasi Dana</div>
    <div style="margin-left:28px;">(Estimasi Dana Terlampir)</div>
    <div class="doc-sub-title">2.10 Rekapitulasi Dana</div>
    <div style="margin-left:28px;">(Rekapitulasi Dana Terlampir)</div>

    <!-- BAB III -->
    <div class="page-break"></div>
    <div class="doc-bab-title">III. PENUTUP</div>
    <p class="doc-p">
        Demikian proposal ini kami susun sebagai pedoman dan acuan dasar dalam pelaksanaan kegiatan <?= e($namaKegiatan) ?> Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung. Proposal ini diajukan sebagai bahan pertimbangan bagi pihak-pihak yang berkenan memberikan dukungan dan bantuan demi terselenggaranya kegiatan ini dengan lancar dan sukses. Hal-hal yang bersifat mendesak serta diperlukan dalam pelaksanaan kegiatan akan diatur dan disesuaikan dengan kebutuhan.
    </p>
    <p class="doc-p">
        Atas perhatian, dukungan, serta kerja sama yang diberikan, kami selaku panitia dan keluarga besar UKM Olahraga Politeknik Negeri Lampung mengucapkan terima kasih.
    </p>
    <table style="width:100%;margin-top:24px;">
        <tr>
            <td style="width:55%;"></td>
            <td>
                <div>Ketua Umum UKM Olahraga,</div>
                <div style="height:60px;"></div>
                <div><strong><u><?= e($pengesahan['ketua_umum']) ?></u></strong></div>
                <div>NPM <?= e($pengesahan['ketua_umum_npm']) ?></div>
            </td>
        </tr>
    </table>

    <!-- LAMPIRAN 1: SUSUNAN PANITIA -->
    <div class="page-break"></div>
    <div class="doc-bab-title">SUSUNAN PANITIA<br><?= e($namaUpper) ?></div>
    <table style="width:100%;border-collapse:collapse;">
        <tr>
            <td style="width:32px;font-weight:bold;vertical-align:top;">1)</td>
            <td style="width:185px;font-weight:bold;vertical-align:top;">Pelindung</td>
            <td style="width:16px;vertical-align:top;">:</td>
            <td style="vertical-align:top;"><?= e($panitiaStruct['pelindung']['nama']) ?><br><strong><?= e($panitiaStruct['pelindung']['jabatan']) ?></strong></td>
        </tr>
        <tr>
            <td style="font-weight:bold;vertical-align:top;">2)</td>
            <td style="font-weight:bold;vertical-align:top;">Penasehat</td>
            <td style="vertical-align:top;">:</td>
            <td style="vertical-align:top;"><?= e($panitiaStruct['penasehat']['nama']) ?><br><strong><?= e($panitiaStruct['penasehat']['jabatan']) ?></strong></td>
        </tr>
        <tr>
            <td style="font-weight:bold;vertical-align:top;">3)</td>
            <td style="font-weight:bold;vertical-align:top;">Pembina</td>
            <td style="vertical-align:top;">:</td>
            <td style="vertical-align:top;"><?= e($panitiaStruct['pembina']['nama']) ?><br><strong><?= e($panitiaStruct['pembina']['jabatan']) ?></strong></td>
        </tr>
        <tr>
            <td style="font-weight:bold;vertical-align:top;">4)</td>
            <td style="font-weight:bold;vertical-align:top;">Penanggung Jawab</td>
            <td style="vertical-align:top;">:</td>
            <td style="vertical-align:top;">
                <?php foreach ($panitiaStruct['penanggung_jawab'] as $pjIdx => $pjRow): ?>
                    <?= $pjIdx > 0 ? '<br>' : '' ?><?= e($pjRow['nama']) ?><br><strong><?= e($pjRow['jabatan']) ?></strong>
                <?php endforeach; ?>
            </td>
        </tr>
        <tr>
            <td style="font-weight:bold;vertical-align:top;padding-top:8px;">5)</td>
            <td colspan="3" style="font-weight:bold;vertical-align:top;padding-top:8px;">Panitia Pelaksana</td>
        </tr>
        <?php foreach ($panitiaStruct['panitia_pelaksana'] as $jabLbl => $jRow): ?>
            <tr>
                <td></td>
                <td style="vertical-align:top;"><?= e($jabLbl) ?></td>
                <td style="vertical-align:top;">:</td>
                <td style="vertical-align:top;"><?= e($jRow['nama']) ?></td>
            </tr>
        <?php endforeach; ?>

        <?php $sNo = 6; ?>
        <?php foreach ($panitiaStruct['seksi'] as $seksiNama => $sData): ?>
            <tr>
                <td style="font-weight:bold;vertical-align:top;padding-top:8px;"><?= $sNo++ ?>)</td>
                <td colspan="3" style="font-weight:bold;vertical-align:top;padding-top:8px;"><?= e($seksiNama) ?></td>
            </tr>
            <?php if (!empty($sData['koordinator'])): ?>
                <?php foreach ($sData['koordinator'] as $kIdx => $kRow): ?>
                    <tr>
                        <td></td>
                        <td style="vertical-align:top;"><?= $kIdx === 0 ? 'Koordinator' : '' ?></td>
                        <td style="vertical-align:top;"><?= $kIdx === 0 ? ':' : '' ?></td>
                        <td style="vertical-align:top;"><?= e($kRow['nama']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!empty($sData['anggota'])): ?>
                <?php foreach ($sData['anggota'] as $aIdx => $aRow): ?>
                    <tr>
                        <td></td>
                        <td style="vertical-align:top;"><?= $aIdx === 0 ? 'Anggota' : '' ?></td>
                        <td style="vertical-align:top;"><?= $aIdx === 0 ? ':' : '' ?></td>
                        <td style="vertical-align:top;"><?= e($aRow['nama']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>

    <!-- LAMPIRAN 2: ESTIMASI & REKAPITULASI DANA -->
    <div class="page-break"></div>
    <div class="doc-bab-title">ESTIMASI DANA<br><?= e($namaUpper) ?></div>
    <?php if (!empty($anggaranGrouped)): ?>
        <?php $katSummary = []; ?>
        <?php foreach ($anggaranGrouped as $katTitle => $katItems): ?>
            <?php $katSub = 0; ?>
            <table class="doc-table">
                <thead>
                    <tr><th colspan="6"><?= e($katTitle) ?></th></tr>
                    <tr>
                        <th style="width:7%;">NO</th>
                        <th style="width:35%;">KETERANGAN</th>
                        <th style="width:17%;">HARGA</th>
                        <th style="width:10%;">VOLUME</th>
                        <th style="width:12%;">SATUAN</th>
                        <th style="width:19%;">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($katItems as $aIdx => $ang): ?>
                        <?php $katSub += (int)$ang['subtotal']; ?>
                        <tr>
                            <td style="text-align:center;"><?= $aIdx + 1 ?></td>
                            <td>
                                <?= e($ang['uraian_kebutuhan']) ?>
                                <?php if (!empty($ang['keterangan'])): ?>
                                    <div style="font-size:9pt;color:#475569;"><?= e($ang['keterangan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;"><?= e(format_rupiah($ang['harga_satuan'])) ?></td>
                            <td style="text-align:center;"><?= e((string)$ang['volume']) ?></td>
                            <td style="text-align:center;"><?= e($ang['satuan']) ?></td>
                            <td style="text-align:right;"><?= e(format_rupiah($ang['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background:#eff6ff;font-weight:bold;">
                        <td colspan="5" style="text-align:center;">TOTAL <?= e($katTitle) ?></td>
                        <td style="text-align:right;"><?= e(format_rupiah($katSub)) ?></td>
                    </tr>
                </tbody>
            </table>
            <?php $katSummary[$katTitle] = $katSub; ?>
        <?php endforeach; ?>

        <div class="doc-bab-title" style="margin-top:16px;">REKAPITULASI DANA<br><?= e($namaUpper) ?></div>
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:8%;">NO</th>
                    <th>KATEGORI ANGGARAN</th>
                    <th style="width:26%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php $sNo = 1; ?>
                <?php foreach ($katSummary as $kName => $kVal): ?>
                    <tr>
                        <td style="text-align:center;"><?= $sNo++ ?></td>
                        <td><?= e($kName) ?></td>
                        <td style="text-align:right;"><?= e(format_rupiah($kVal)) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:#dbeafe;font-weight:bold;">
                    <td colspan="2" style="text-align:left;">TOTAL PENGELUARAN <?= e($namaUpper) ?></td>
                    <td style="text-align:right;"><?= e(format_rupiah($totalAnggaran)) ?></td>
                </tr>
            </tbody>
        </table>
    <?php elseif ($totalAnggaran > 0): ?>
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:8%;">NO</th>
                    <th>KETERANGAN ANGGARAN</th>
                    <th style="width:24%;">SUMBER DANA</th>
                    <th style="width:22%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align:center;">1</td>
                    <td>Total Kebutuhan Anggaran <?= e($namaKegiatan) ?></td>
                    <td><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></td>
                    <td style="text-align:right;"><strong><?= e(format_rupiah($totalAnggaran)) ?></strong></td>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <p class="doc-p">Rincian kebutuhan anggaran disusun sesuai ketentuan administrasi keuangan UKM Olahraga Politeknik Negeri Lampung.</p>
    <?php endif; ?>
    <p style="margin:6px 0 0;">
        <strong>Terbilang:</strong> <em><?= e($terbilangBiaya) ?></em><br>
        <strong>Sumber Dana:</strong> <?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?>
    </p>
    <table style="width:100%;margin-top:20px;">
        <tr>
            <td style="width:55%;"></td>
            <td>
                <div>Bandar Lampung, <?= e($tglCetak) ?></div>
                <div>Bendahara Pelaksana,</div>
                <div style="height:56px;"></div>
                <div><strong><u><?= e($panitiaStruct['bendahara_pelaksana_meta']['nama']) ?></u></strong></div>
                <div>NPM <?= e($panitiaStruct['bendahara_pelaksana_meta']['npm']) ?></div>
            </td>
        </tr>
    </table>

    <!-- LAMPIRAN 3: RANGKAIAN KEGIATAN -->
    <div class="page-break"></div>
    <div class="doc-bab-title">RANGKAIAN KEGIATAN<br><?= e($namaUpper) ?></div>
    <?php if (!empty($rangkaianList)): ?>
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width:16%;">Hari/Tanggal</th>
                    <th style="width:15%;">Tempat</th>
                    <th style="width:15%;">Waktu</th>
                    <th style="width:37%;">Acara</th>
                    <th style="width:17%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rangkaianList as $rkIdx => $rkRow): ?>
                    <?php $sp = $rkSpans[$rkIdx] ?? ['hari' => 1, 'tempat' => 1, 'ket' => 1]; ?>
                    <tr>
                        <?php if ($sp['hari'] > 0): ?>
                            <td<?= $sp['hari'] > 1 ? ' rowspan="' . (int)$sp['hari'] . '"' : '' ?>><?= trim((string)$rkRow['hari_tanggal']) !== '' ? e($rkRow['hari_tanggal']) : '-' ?></td>
                        <?php endif; ?>
                        <?php if ($sp['tempat'] > 0): ?>
                            <td<?= $sp['tempat'] > 1 ? ' rowspan="' . (int)$sp['tempat'] . '"' : '' ?>><?= trim((string)$rkRow['tempat']) !== '' ? e($rkRow['tempat']) : '-' ?></td>
                        <?php endif; ?>
                        <td style="vertical-align:top;"><?= trim((string)$rkRow['waktu']) !== '' ? e($rkRow['waktu']) : '-' ?></td>
                        <td style="vertical-align:top;"><?= format_acara_rangkaian_html($rkRow['acara']) ?></td>
                        <?php if ($sp['ket'] > 0): ?>
                            <td<?= $sp['ket'] > 1 ? ' rowspan="' . (int)$sp['ket'] . '"' : '' ?>><?= trim((string)($rkRow['keterangan'] ?? '')) !== '' ? e($rkRow['keterangan']) : '-' ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="doc-p">Jadwal pelaksanaan dan susunan acara kegiatan akan dilaksanakan pada waktu yang telah ditentukan sesuai ketetapan panitia pelaksana.</p>
    <?php endif; ?>
</body>
</html>
<?php
    exit;
endif;

/* ==========================================================================
   MODE A: PREVIEW INTERAKTIF A4 & CETAK / EXPORT PDF
   ========================================================================== */
$cssFile = ROOT_PATH . '/assets/css/proposal-doc.css';
$cssVer  = file_exists($cssFile) ? filemtime($cssFile) : time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposal Kegiatan - <?= e($namaKegiatan) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/proposal-doc.css?v=<?= (int)$cssVer ?>">
</head>
<body>
    <!-- Toolbar Preview Interaktif -->
    <div class="prop-toolbar no-print">
        <div class="prop-toolbar-left">
            <span class="prop-toolbar-title"><?= e($progja['kode_progja']) ?> &mdash; <?= e($namaKegiatan) ?></span>
            <span id="propPageBadge" class="prop-page-badge">Memuat A4...</span>
        </div>

        <div class="prop-toolbar-center">
            <div class="prop-ctrl-group" role="group" aria-label="Mode Tampilan Halaman">
                <button type="button" id="btnModeAll" class="prop-ctrl-btn is-active">Semua Halaman</button>
                <button type="button" id="btnModeSingle" class="prop-ctrl-btn">Satu per Satu</button>
            </div>

            <div class="prop-ctrl-group" id="singlePageNav" style="display:none;">
                <button type="button" id="btnPrevPage" class="prop-ctrl-btn" title="Halaman Sebelumnya">&#9664;</button>
                <span id="singlePageText" style="font-size:12px;font-weight:600;color:#e2e8f0;padding:0 6px;">1 / 1</span>
                <button type="button" id="btnNextPage" class="prop-ctrl-btn" title="Halaman Berikutnya">&#9654;</button>
            </div>

            <div class="prop-ctrl-group" role="group" aria-label="Kontrol Zoom">
                <button type="button" id="btnZoomOut" class="prop-ctrl-btn" title="Perkecil">&minus;</button>
                <select id="zoomSelect" class="prop-zoom-select" aria-label="Pilih Skala Zoom">
                    <option value="fit" selected>Sesuai Layar</option>
                    <option value="0.5">50%</option>
                    <option value="0.75">75%</option>
                    <option value="1">100% (A4)</option>
                    <option value="1.25">125%</option>
                </select>
                <button type="button" id="btnZoomIn" class="prop-ctrl-btn" title="Perbesar">+</button>
            </div>
        </div>

        <div class="prop-toolbar-right">
            <button type="button" onclick="window.print()" class="prop-btn prop-btn-primary">&#128424; Cetak / Simpan PDF</button>
            <a href="proposal_pengajuan.php?id=<?= $idProgja ?>&format=doc" class="prop-btn prop-btn-success">&#128196; Unduh Word (.doc)</a>
            <a href="detail.php?id=<?= $idProgja ?>" class="prop-btn prop-btn-outline">&larr; Kembali ke Detail</a>
        </div>
    </div>

    <!-- Stage Kertas A4 -->
    <div id="a4Stage" class="a4-stage">
        <div id="a4ZoomOuter" class="a4-zoom-outer">
            <div id="a4ZoomWrap" class="a4-zoom-wrap">
                <!-- Halaman Cover (Page 1) dirender langsung sesuai desain asli KIO I -->
                <div class="a4-page a4-page--cover" data-page-type="cover">
                    <div class="cover-kop-header">
                        <?php if (!empty($kopBannerSrc)): ?>
                            <img src="<?= e($kopBannerSrc) ?>" alt="" class="cover-kop-bg">
                        <?php endif; ?>
                        <div class="cover-kop-text">
                            <div class="cover-kop-instansi">KEMENTERIAN PENDIDIKAN TINGGI, SAINS,<br>DAN TEKNOLOGI</div>
                            <div class="cover-kop-kampus">POLITEKNIK NEGERI LAMPUNG</div>
                            <div class="cover-kop-ukm">UKM OLAHRAGA</div>
                            <div class="cover-kop-alamat">
                                Alamat Jalan.Soekarno-Hata No.10 Rajabasa Bandar Lampung<br>
                                Telepon 0721 703995, Faxcimile 0721 787309<br>
                                Laman : <a href="http://www.polinela.ac.id/">www.polinela.ac.id</a><br>
                                Komplek Politeknik Negeri Lampung, Telp. (082178483020), Kode Pos 35144
                            </div>
                        </div>
                    </div>

                    <div class="cover-body">
                        <div class="cover-title-block">
                            <h1 class="cover-doc-type">PROPOSAL KEGIATAN</h1>
                            <h2 class="cover-activity-name"><?= e($namaUpper) ?></h2>
                        </div>

                        <div class="cover-center-logo">
                            <?php if (!empty($coverLogoSrc)): ?>
                                <img src="<?= e($coverLogoSrc) ?>" alt="Logo UKM Olahraga Politeknik Negeri Lampung">
                            <?php endif; ?>
                        </div>

                        <div class="cover-org-footer">
                            UKM OLAHRAGA<br>
                            POLITEKNIK NEGERI LAMPUNG<br>
                            <?= e($tahunKegiatan) ?>
                        </div>
                    </div>

                    <div class="page-footer">
                        <?php if (!empty($footerBannerSrc)): ?>
                            <img src="<?= e($footerBannerSrc) ?>" alt="" class="page-footer-bg">
                        <?php endif; ?>
                        <div class="page-footer-slogan">
                            <div>Salam Olahraga!</div>
                            <div>SALAM SATU JIWA SEMANGAT SPORTIFITAS</div>
                            <div>Cerdas, Disiplin, Sportif dan Bertanggung Jawab</div>
                            <div>UKM Olahraga <?= e($tahunKegiatan) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Template Halaman Isi untuk Kloning JS -->
    <template id="tplContentPage">
        <div class="a4-page a4-page--content">
            <?php if (!empty($watermarkSrc)): ?>
                <div class="page-watermark" aria-hidden="true">
                    <img src="<?= e($watermarkSrc) ?>" alt="">
                </div>
            <?php endif; ?>

            <div class="page-content">
                <div class="page-body-flow"></div>
            </div>

            <div class="page-footer">
                <?php if (!empty($footerBannerSrc)): ?>
                    <img src="<?= e($footerBannerSrc) ?>" alt="" class="page-footer-bg">
                <?php endif; ?>
                <div class="page-footer-num-wrap">
                    <span class="page-footer-num"></span>
                </div>
                <div class="page-footer-slogan">
                    <div>Salam Olahraga!</div>
                    <div>SALAM SATU JIWA SEMANGAT SPORTIFITAS</div>
                    <div>Cerdas, Disiplin, Sportif dan Bertanggung Jawab</div>
                    <div>UKM Olahraga <?= e($tahunKegiatan) ?></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Sumber Blok Semantik untuk Paginasi Otomatis A4 -->
    <div id="propSourcePool" class="prop-source-pool" aria-hidden="true">
        <!-- SECTION: LEMBAR PENGESAHAN -->
        <div class="prop-section" data-section="pengesahan">
            <div class="p-block prop-bab-title" data-keep-with-next="true">LEMBAR PENGESAHAN</div>
            <div class="p-block">
                <table class="pengesahan-meta">
                    <tr><td>Nama Kegiatan</td><td>:</td><td><?= e($namaKegiatan) ?></td></tr>
                    <tr><td>Tema</td><td>:</td><td><?= $konten['tema_bersih'] !== '' ? '&ldquo;' . e($konten['tema_bersih']) . '&rdquo;' : '-' ?></td></tr>
                    <tr><td>Pelaksanaan</td><td>:</td><td>UKM Olahraga Politeknik Negeri Lampung</td></tr>
                    <tr><td>Waktu Pelaksanaan</td><td>:</td><td><?= e($konten['tanggal_teks']) ?></td></tr>
                    <tr><td>Tempat Pelaksanaan</td><td>:</td><td><?= e($progja['lokasi']) ?></td></tr>
                    <tr><td>Target Sasaran</td><td>:</td><td><?= e($konten['sasaran_teks']) ?></td></tr>
                    <tr><td>Total Biaya</td><td>:</td><td><strong><?= $totalAnggaran > 0 ? e(format_rupiah($totalAnggaran)) : 'Rp 0' ?></strong></td></tr>
                    <tr><td>Terbilang</td><td>:</td><td><em><?= e($terbilangBiaya) ?></em></td></tr>
                </table>
            </div>
            <div class="p-block pengesahan-date">Bandar Lampung, <?= e($tglCetak) ?></div>
            <div class="p-block">
                <table class="pengesahan-ttd-grid">
                    <tr>
                        <td>
                            <div>Mengetahui,</div>
                            <div>Ketua Umum UKM Olahraga</div>
                            <div class="pengesahan-ttd-space"></div>
                            <div class="pengesahan-ttd-name"><?= e($pengesahan['ketua_umum']) ?></div>
                            <div>NPM <?= e($pengesahan['ketua_umum_npm']) ?></div>
                        </td>
                        <td>
                            <div>&nbsp;</div>
                            <div>Ketua Pelaksana</div>
                            <div class="pengesahan-ttd-space"></div>
                            <div class="pengesahan-ttd-name"><?= e($panitiaStruct['ketua_pelaksana_meta']['nama']) ?></div>
                            <div>NPM <?= e($panitiaStruct['ketua_pelaksana_meta']['npm']) ?></div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top:12pt;">
                            <div>Pembina UKM Olahraga</div>
                            <div class="pengesahan-ttd-space"></div>
                            <div class="pengesahan-ttd-name"><?= e($panitiaStruct['pembina']['nama']) ?></div>
                            <div>NIP <?= e($panitiaStruct['pembina']['nip']) ?></div>
                        </td>
                        <td style="padding-top:12pt;">
                            <div>Presiden Mahasiswa</div>
                            <div class="pengesahan-ttd-space"></div>
                            <div class="pengesahan-ttd-name">........................................</div>
                            <div>NPM ....................</div>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="p-block pengesahan-ttd-center">
                <div>Wakil Direktur Bidang Kemahasiswaan</div>
                <div>Politeknik Negeri Lampung</div>
                <div class="pengesahan-ttd-space"></div>
                <div class="pengesahan-ttd-center-sign">
                    <div class="pengesahan-ttd-name"><?= e($panitiaStruct['penasehat']['nama']) ?></div>
                    <div>NIP <?= e($panitiaStruct['penasehat']['nip']) ?></div>
                </div>
            </div>
        </div>

        <!-- SECTION: BAB I PENDAHULUAN -->
        <div class="prop-section" data-section="bab1">
            <div class="p-block prop-bab-title" data-keep-with-next="true">I. &nbsp;&nbsp; PENDAHULUAN</div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">1.1 Latar Belakang</div>
            <?php foreach ($konten['latar_belakang_paragraphs'] as $lbPara): ?>
                <p class="p-block prop-para"><?= e($lbPara) ?></p>
            <?php endforeach; ?>

            <div class="p-block prop-sub-title" data-keep-with-next="true">1.2 Tujuan Kegiatan</div>
            <p class="p-block prop-para-plain" data-keep-with-next="true">Tujuan dari kegiatan ini adalah :</p>
            <?php foreach ($konten['tujuan_items'] as $tIdx => $tItem): ?>
                <div class="p-block prop-list-item">
                    <span class="prop-list-num"><?= ($tIdx + 1) ?>.</span>
                    <span><?= e($tItem) ?></span>
                </div>
            <?php endforeach; ?>

            <div class="p-block prop-sub-title" data-keep-with-next="true">1.3 Dasar Kegiatan</div>
            <?php foreach ($konten['dasar_items'] as $dIdx => $dItem): ?>
                <div class="p-block prop-list-item">
                    <span class="prop-list-num"><?= ($dIdx + 1) ?>.</span>
                    <span><?= e($dItem) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- SECTION: BAB II PELAKSANAAN KEGIATAN -->
        <div class="prop-section" data-section="bab2">
            <div class="p-block prop-bab-title" data-keep-with-next="true">II. &nbsp;&nbsp; PELAKSANAAN KEGIATAN</div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.1 Nama Kegiatan</div>
            <p class="p-block prop-para">Kegiatan ini diberi nama &ldquo;<?= e($namaKegiatan) ?>&rdquo;.</p>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.2 Tema Kegiatan</div>
            <p class="p-block prop-para">
                <?= $konten['tema_bersih'] !== ''
                    ? 'Adapun tema kegiatan ini adalah <strong>&ldquo;' . e($konten['tema_bersih']) . '&rdquo;</strong>.'
                    : 'Tema kegiatan diselaraskan dengan nilai sportivitas dan kebersamaan UKM Olahraga Politeknik Negeri Lampung.' ?>
            </p>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.3 Bentuk Kegiatan</div>
            <?php foreach ($konten['bentuk_kegiatan_paragraphs'] as $bPara): ?>
                <p class="p-block prop-para"><?= e($bPara) ?></p>
            <?php endforeach; ?>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.4 Sasaran Kegiatan</div>
            <p class="p-block prop-para">Sasaran peserta pada kegiatan ini yaitu <?= e($konten['sasaran_teks']) ?>.</p>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.5 Pelaksanaan Kegiatan</div>
            <p class="p-block prop-para">Kegiatan ini diselenggarakan oleh Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung.</p>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.6 Waktu dan Tempat Kegiatan</div>
            <div class="p-block">
                <p class="prop-para-plain" style="margin-bottom:2px;">Penyelenggaraan <?= e($namaKegiatan) ?> ini diadakan pada :</p>
                <table class="prop-kv-table">
                    <tr><td>Hari, tanggal</td><td>:</td><td><?= e($konten['tanggal_teks']) ?></td></tr>
                    <tr><td>Waktu</td><td>:</td><td><?= e($konten['waktu_teks']) ?></td></tr>
                    <tr><td>Tempat</td><td>:</td><td><?= e($progja['lokasi']) ?></td></tr>
                </table>
            </div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.7 Susunan Panitia</div>
            <div class="p-block prop-para-plain">(Susunan Panitia Terlampir)</div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.8 Rangkaian Kegiatan</div>
            <div class="p-block prop-para-plain">(Rangkaian Kegiatan Terlampir)</div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.9 Estimasi Dana</div>
            <div class="p-block prop-para-plain">(Estimasi Dana Terlampir)</div>

            <div class="p-block prop-sub-title" data-keep-with-next="true">2.10 Rekapitulasi Dana</div>
            <div class="p-block prop-para-plain">(Rekapitulasi Dana Terlampir)</div>
        </div>

        <!-- SECTION: BAB III PENUTUP -->
        <div class="prop-section" data-section="bab3">
            <div class="p-block prop-bab-title" data-keep-with-next="true">III. &nbsp;&nbsp; PENUTUP</div>
            <p class="p-block prop-para">
                Demikian proposal ini kami susun sebagai pedoman dan acuan dasar dalam pelaksanaan kegiatan <?= e($namaKegiatan) ?> Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung. Proposal ini diajukan sebagai bahan pertimbangan bagi pihak-pihak yang berkenan memberikan dukungan dan bantuan demi terselenggaranya kegiatan ini dengan lancar dan sukses. Hal-hal yang bersifat mendesak serta diperlukan dalam pelaksanaan kegiatan akan diatur dan disesuaikan dengan kebutuhan.
            </p>
            <p class="p-block prop-para">
                Atas perhatian, dukungan, serta kerja sama yang diberikan, kami selaku panitia dan keluarga besar UKM Olahraga Politeknik Negeri Lampung mengucapkan terima kasih.
            </p>
            <div class="p-block penutup-ttd-wrap">
                <div class="penutup-ttd-box">
                    <div>Ketua Umum UKM Olahraga,</div>
                    <div class="pengesahan-ttd-space"></div>
                    <div class="pengesahan-ttd-name"><?= e($pengesahan['ketua_umum']) ?></div>
                    <div>NPM <?= e($pengesahan['ketua_umum_npm']) ?></div>
                </div>
            </div>
        </div>

        <!-- SECTION: LAMPIRAN SUSUNAN PANITIA -->
        <div class="prop-section" data-section="panitia">
            <div class="p-block prop-bab-title" data-keep-with-next="true">SUSUNAN PANITIA<br><?= e($namaUpper) ?></div>

            <?= renderPanitiaBarisHtml('1)', 'Pelindung', $panitiaStruct['pelindung']['nama'], true, true, '<br><strong>' . e($panitiaStruct['pelindung']['jabatan']) . '</strong>') ?>
            <?= renderPanitiaBarisHtml('2)', 'Penasehat', $panitiaStruct['penasehat']['nama'], true, true, '<br><strong>' . e($panitiaStruct['penasehat']['jabatan']) . '</strong>') ?>
            <?= renderPanitiaBarisHtml('3)', 'Pembina', $panitiaStruct['pembina']['nama'], true, true, '<br><strong>' . e($panitiaStruct['pembina']['jabatan']) . '</strong>') ?>

            <?php foreach ($panitiaStruct['penanggung_jawab'] as $pjIdx => $pjRow): ?>
                <?= renderPanitiaBarisHtml(
                    $pjIdx === 0 ? '4)' : '',
                    $pjIdx === 0 ? 'Penanggung Jawab' : '',
                    $pjRow['nama'],
                    $pjIdx === 0,
                    $pjIdx === 0,
                    '<br><strong>' . e($pjRow['jabatan']) . '</strong>'
                ) ?>
            <?php endforeach; ?>

            <div class="p-block panitia-row is-section-start" data-keep-with-next="true">
                <span class="panitia-col-no">5)</span>
                <span class="panitia-col-jab panitia-jab-bold">Panitia Pelaksana</span>
                <span class="panitia-col-sep"></span>
                <span class="panitia-col-nama"></span>
            </div>
            <?php foreach ($panitiaStruct['panitia_pelaksana'] as $jabLbl => $jRow): ?>
                <?= renderPanitiaBarisHtml('', $jabLbl, $jRow['nama'], false, false) ?>
            <?php endforeach; ?>

            <?php $sNo = 6; ?>
            <?php foreach ($panitiaStruct['seksi'] as $seksiNama => $sData): ?>
                <div class="p-block panitia-row is-section-start" data-keep-with-next="true">
                    <span class="panitia-col-no"><?= $sNo++ ?>)</span>
                    <span class="panitia-col-jab panitia-jab-bold"><?= e($seksiNama) ?></span>
                    <span class="panitia-col-sep"></span>
                    <span class="panitia-col-nama"></span>
                </div>
                <?php if (!empty($sData['koordinator'])): ?>
                    <?php foreach ($sData['koordinator'] as $kIdx => $kRow): ?>
                        <?= renderPanitiaBarisHtml('', $kIdx === 0 ? 'Koordinator' : '', $kRow['nama'], false, false) ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($sData['anggota'])): ?>
                    <?php foreach ($sData['anggota'] as $aIdx => $aRow): ?>
                        <?= renderPanitiaBarisHtml('', $aIdx === 0 ? 'Anggota' : '', $aRow['nama'], false, false) ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- SECTION: LAMPIRAN ESTIMASI DANA & REKAPITULASI DANA -->
        <div class="prop-section" data-section="dana">
            <div class="p-block prop-bab-title" data-keep-with-next="true">ESTIMASI DANA<br><?= e($namaUpper) ?></div>

            <?php if (!empty($anggaranGrouped)): ?>
                <?php $katSummary = []; ?>
                <?php foreach ($anggaranGrouped as $katTitle => $katItems): ?>
                    <?php $katSub = 0; ?>
                    <div class="p-block">
                        <table class="prop-rab-table" data-splittable-table="rab">
                            <colgroup>
                                <col style="width:7%;">
                                <col style="width:30%;">
                                <col style="width:18%;">
                                <col style="width:12%;">
                                <col style="width:13%;">
                                <col style="width:20%;">
                            </colgroup>
                            <thead>
                                <tr class="rab-cat-banner"><th colspan="6"><?= e($katTitle) ?></th></tr>
                                <tr>
                                    <th class="col-no">NO</th>
                                    <th class="col-ket" style="text-align:center;">KETERANGAN</th>
                                    <th class="col-harga" style="text-align:center;">HARGA</th>
                                    <th class="col-vol">VOLUME</th>
                                    <th class="col-sat">SATUAN</th>
                                    <th class="col-total" style="text-align:center;">TOTAL</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($katItems as $aIdx => $ang): ?>
                                    <?php $katSub += (int)$ang['subtotal']; ?>
                                    <tr>
                                        <td class="col-no"><?= $aIdx + 1 ?></td>
                                        <td class="col-ket">
                                            <?= e($ang['uraian_kebutuhan']) ?>
                                            <?php if (!empty($ang['keterangan'])): ?>
                                                <div style="font-size:9pt;color:#475569;"><?= e($ang['keterangan']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="col-harga"><?= e(format_rupiah($ang['harga_satuan'])) ?></td>
                                        <td class="col-vol"><?= e((string)$ang['volume']) ?></td>
                                        <td class="col-sat"><?= e($ang['satuan']) ?></td>
                                        <td class="col-total"><?= e(format_rupiah($ang['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="rab-total-row">
                                    <td colspan="5" style="text-align:center;">TOTAL <?= e($katTitle) ?></td>
                                    <td class="col-total"><?= e(format_rupiah($katSub)) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php $katSummary[$katTitle] = $katSub; ?>
                <?php endforeach; ?>

                <div class="p-block prop-sub-title" data-keep-with-next="true" style="text-align:center;margin-top:12px;">
                    REKAPITULASI DANA <?= e($namaUpper) ?>
                </div>
                <div class="p-block">
                    <table class="prop-rab-table" data-splittable-table="rab">
                        <colgroup>
                            <col style="width:9%;">
                            <col style="width:65%;">
                            <col style="width:26%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="col-no" style="width:9%;">NO</th>
                                <th style="width:65%;text-align:left;">KATEGORI ANGGARAN</th>
                                <th class="col-total" style="width:26%;text-align:center;">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sNo = 1; ?>
                            <?php foreach ($katSummary as $kName => $kVal): ?>
                                <tr>
                                    <td class="col-no"><?= $sNo++ ?></td>
                                    <td style="text-align:left;"><?= e($kName) ?></td>
                                    <td class="col-total"><?= e(format_rupiah($kVal)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="rab-total-row">
                                <td colspan="2" style="text-align:left;">TOTAL PENGELUARAN <?= e($namaUpper) ?></td>
                                <td class="col-total"><?= e(format_rupiah($totalAnggaran)) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php elseif ($totalAnggaran > 0): ?>
                <div class="p-block">
                    <table class="prop-rab-table">
                        <thead>
                            <tr>
                                <th class="col-no">NO</th>
                                <th style="text-align:left;">KETERANGAN ANGGARAN</th>
                                <th style="width:24%;text-align:left;">SUMBER DANA</th>
                                <th class="col-total" style="text-align:center;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="col-no">1</td>
                                <td>Total Kebutuhan Anggaran <?= e($namaKegiatan) ?></td>
                                <td><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></td>
                                <td class="col-total"><strong><?= e(format_rupiah($totalAnggaran)) ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="p-block prop-para">Rincian kebutuhan anggaran disusun dan disesuaikan dengan ketentuan administrasi keuangan UKM Olahraga Politeknik Negeri Lampung.</p>
            <?php endif; ?>

            <div class="p-block" style="margin-top:6px;font-size:11pt;line-height:1.45;">
                <div><strong>Terbilang :</strong> <em><?= e($terbilangBiaya) ?></em></div>
                <div><strong>Sumber Dana :</strong> <?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></div>
            </div>

            <div class="p-block dana-ttd-wrap">
                <div class="dana-ttd-box">
                    <div>Bandar Lampung, <?= e($tglCetak) ?></div>
                    <div>Bendahara Pelaksana,</div>
                    <div class="pengesahan-ttd-space"></div>
                    <div class="pengesahan-ttd-name"><?= e($panitiaStruct['bendahara_pelaksana_meta']['nama']) ?></div>
                    <div>NPM <?= e($panitiaStruct['bendahara_pelaksana_meta']['npm']) ?></div>
                </div>
            </div>
        </div>

        <!-- SECTION: LAMPIRAN RANGKAIAN KEGIATAN -->
        <div class="prop-section" data-section="rangkaian">
            <div class="p-block prop-bab-title" data-keep-with-next="true">RANGKAIAN KEGIATAN<br><?= e($namaUpper) ?></div>
            <?php if (!empty($rangkaianList)): ?>
                <div class="p-block">
                    <table class="prop-rk-table" data-splittable-table="rangkaian">
                        <colgroup>
                            <col style="width:18%;">
                            <col style="width:15%;">
                            <col style="width:16%;">
                            <col style="width:35%;">
                            <col style="width:16%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="rk-col-hari">Hari/Tanggal</th>
                                <th class="rk-col-tempat">Tempat</th>
                                <th class="rk-col-waktu">Waktu</th>
                                <th class="rk-col-acara">Acara</th>
                                <th class="rk-col-ket">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rangkaianList as $rkRow): ?>
                                <?php
                                $hVal = trim((string)($rkRow['hari_tanggal'] ?? ''));
                                $tVal = trim((string)($rkRow['tempat'] ?? ''));
                                $kVal = trim((string)($rkRow['keterangan'] ?? ''));
                                ?>
                                <tr data-hari="<?= e($hVal) ?>" data-tempat="<?= e($tVal) ?>" data-ket="<?= e($kVal) ?>">
                                    <td class="rk-col-hari"><?= $hVal !== '' ? e($hVal) : '-' ?></td>
                                    <td class="rk-col-tempat"><?= $tVal !== '' ? e($tVal) : '-' ?></td>
                                    <td class="rk-col-waktu"><?= trim((string)($rkRow['waktu'] ?? '')) !== '' ? e($rkRow['waktu']) : '-' ?></td>
                                    <td class="rk-col-acara"><?= format_acara_rangkaian_html($rkRow['acara']) ?></td>
                                    <td class="rk-col-ket"><?= $kVal !== '' ? e($kVal) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="p-block prop-para">Jadwal pelaksanaan dan susunan acara kegiatan akan dilaksanakan pada waktu yang telah ditentukan serta disesuaikan dengan ketetapan panitia pelaksana.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var stage = document.getElementById('a4Stage');
        var zoomOuter = document.getElementById('a4ZoomOuter');
        var zoomWrap = document.getElementById('a4ZoomWrap');
        var sourcePool = document.getElementById('propSourcePool');
        var tplPage = document.getElementById('tplContentPage');

        var badgeEl = document.getElementById('propPageBadge');
        var btnModeAll = document.getElementById('btnModeAll');
        var btnModeSingle = document.getElementById('btnModeSingle');
        var singleNav = document.getElementById('singlePageNav');
        var btnPrev = document.getElementById('btnPrevPage');
        var btnNext = document.getElementById('btnNextPage');
        var singleText = document.getElementById('singlePageText');
        var zoomSelect = document.getElementById('zoomSelect');
        var btnZoomOut = document.getElementById('btnZoomOut');
        var btnZoomIn = document.getElementById('btnZoomIn');

        var pages = [];
        var activePageIdx = 0;
        var viewMode = 'all'; // 'all' | 'single'
        var zoomLevels = [0.5, 0.75, 1, 1.25];
        var currentZoomMode = 'fit';
        var hasPaginated = false;

        function createContentPage() {
            var frag = tplPage.content.cloneNode(true);
            var pageEl = frag.querySelector('.a4-page');
            zoomWrap.appendChild(pageEl);
            return pageEl;
        }

        function createPageState(maxFlowH) {
            var pageEl = createContentPage();
            return {
                page: pageEl,
                flow: pageEl.querySelector('.page-body-flow'),
                maxFlowH: maxFlowH
            };
        }

        function measureUsableHeight(contentEl) {
            // Mengukur tinggi nyata kotak .page-content (297mm - 30mm atas - 30mm bawah = 237mm)
            // saat zoomWrap belum diberi transform scale.
            var rect = contentEl.getBoundingClientRect();
            var h = rect && rect.height ? Math.floor(rect.height) : contentEl.clientHeight;
            return Math.max(200, h - 2);
        }

        function fitsInside(flowEl, maxFlowH) {
            // Mengukur tinggi alami .page-body-flow (height: auto) sehingga akurat per blok.
            return flowEl.offsetHeight <= maxFlowH;
        }

        function mergePageRowspans(tbody) {
            var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
            var n = rows.length;
            if (n === 0) return;

            var spans = [];
            for (var i = 0; i < n; i++) {
                spans.push({
                    hariVal: (rows[i].getAttribute('data-hari') || '').trim(),
                    tempatVal: (rows[i].getAttribute('data-tempat') || '').trim(),
                    ketVal: (rows[i].getAttribute('data-ket') || '').trim(),
                    hari: 1,
                    tempat: 1,
                    ket: 1
                });
            }

            var idx = 0;
            while (idx < n) {
                if (spans[idx].hariVal !== '') {
                    var len = 1;
                    while (idx + len < n && spans[idx + len].hariVal === spans[idx].hariVal) {
                        spans[idx + len].hari = 0;
                        len++;
                    }
                    spans[idx].hari = len;
                    idx += len;
                } else {
                    idx++;
                }
            }

            idx = 0;
            while (idx < n) {
                if (spans[idx].tempatVal !== '') {
                    var lenT = 1;
                    while (
                        idx + lenT < n &&
                        spans[idx + lenT].tempatVal === spans[idx].tempatVal &&
                        spans[idx + lenT].hariVal === spans[idx].hariVal
                    ) {
                        spans[idx + lenT].tempat = 0;
                        lenT++;
                    }
                    spans[idx].tempat = lenT;
                    idx += lenT;
                } else {
                    idx++;
                }
            }

            idx = 0;
            while (idx < n) {
                if (spans[idx].ketVal !== '') {
                    var lenK = 1;
                    while (
                        idx + lenK < n &&
                        spans[idx + lenK].ketVal === spans[idx].ketVal &&
                        spans[idx + lenK].hariVal === spans[idx].hariVal &&
                        spans[idx + lenK].tempatVal === spans[idx].tempatVal
                    ) {
                        spans[idx + lenK].ket = 0;
                        lenK++;
                    }
                    spans[idx].ket = lenK;
                    idx += lenK;
                } else {
                    idx++;
                }
            }

            for (var r = 0; r < n; r++) {
                var cells = rows[r].querySelectorAll('td');
                if (cells.length < 5) continue;
                var tdHari = cells[0];
                var tdTempat = cells[1];
                var tdKet = cells[4];

                if (spans[r].hari > 1) {
                    tdHari.rowSpan = spans[r].hari;
                    tdHari.style.verticalAlign = 'middle';
                }
                if (spans[r].tempat > 1) {
                    tdTempat.rowSpan = spans[r].tempat;
                    tdTempat.style.verticalAlign = 'middle';
                }
                if (spans[r].ket > 1) {
                    tdKet.rowSpan = spans[r].ket;
                    tdKet.style.verticalAlign = 'middle';
                }

                // Hapus sel yang tertutup rowspan dari kanan ke kiri agar indeks tetap aman
                if (spans[r].ket === 0) tdKet.parentNode.removeChild(tdKet);
                if (spans[r].tempat === 0) tdTempat.parentNode.removeChild(tdTempat);
                if (spans[r].hari === 0) tdHari.parentNode.removeChild(tdHari);
            }
        }

        function moveToFreshPage(state) {
            var next = createPageState(state.maxFlowH);
            state.page = next.page;
            state.flow = next.flow;
        }

        function paginateSplittableTable(blockEl, state) {
            var origTable = blockEl.querySelector('table[data-splittable-table]');
            if (!origTable) return false;
            var tableType = origTable.getAttribute('data-splittable-table');

            // 1. Coba muatkan tabel secara utuh pada halaman saat ini
            var wholeClone = blockEl.cloneNode(true);
            state.flow.appendChild(wholeClone);
            if (fitsInside(state.flow, state.maxFlowH)) {
                if (tableType === 'rangkaian') {
                    var tbWhole = wholeClone.querySelector('tbody');
                    if (tbWhole) mergePageRowspans(tbWhole);
                }
                return true;
            }
            state.flow.removeChild(wholeClone);

            // 2. Jika halaman saat ini sudah ada isinya, coba taruh utuh di halaman baru;
            //    bila di halaman baru tetap tidak muat (tabel panjang yang harus dipecah),
            //    kembalikan ke halaman saat ini agar judul di atasnya tidak tertinggal yatim.
            if (state.flow.children.length > 0) {
                var prevPage = state.page;
                var prevFlow = state.flow;
                moveToFreshPage(state);
                var wholeNext = blockEl.cloneNode(true);
                state.flow.appendChild(wholeNext);
                if (fitsInside(state.flow, state.maxFlowH)) {
                    if (tableType === 'rangkaian') {
                        var tbNext = wholeNext.querySelector('tbody');
                        if (tbNext) mergePageRowspans(tbNext);
                    }
                    return true;
                }
                // Tetap tidak muat utuh di halaman baru: hapus halaman baru sementara dan lanjut pecah di halaman asal
                if (state.page.parentNode) {
                    state.page.parentNode.removeChild(state.page);
                }
                state.page = prevPage;
                state.flow = prevFlow;
            }

            // 3. Pecah baris <tbody> lintas halaman dengan mengulang <thead>
            var origColgroup = origTable.querySelector('colgroup');
            var origThead = origTable.querySelector('thead');
            var origTbody = origTable.querySelector('tbody');
            var origTfoot = origTable.querySelector('tfoot');
            var allRows = origTbody ? Array.prototype.slice.call(origTbody.querySelectorAll('tr')) : [];

            var cursor = 0;
            while (cursor < allRows.length) {
                if (state.flow.children.length > 0 && cursor > 0) {
                    moveToFreshPage(state);
                }

                var sliceWrap = document.createElement('div');
                sliceWrap.className = 'p-block';
                var sliceTable = document.createElement('table');
                sliceTable.className = origTable.className;
                if (origColgroup) sliceTable.appendChild(origColgroup.cloneNode(true));
                if (origThead) sliceTable.appendChild(origThead.cloneNode(true));
                var sliceTbody = document.createElement('tbody');
                sliceTable.appendChild(sliceTbody);
                sliceWrap.appendChild(sliceTable);
                state.flow.appendChild(sliceWrap);

                var addedInSlice = 0;
                while (cursor < allRows.length) {
                    var rowClone = allRows[cursor].cloneNode(true);
                    sliceTbody.appendChild(rowClone);

                    var isLastOverall = (cursor === allRows.length - 1);
                    if (isLastOverall && origTfoot) {
                        sliceTable.appendChild(origTfoot.cloneNode(true));
                    }

                    if (!fitsInside(state.flow, state.maxFlowH) && addedInSlice > 0) {
                        if (isLastOverall && origTfoot) {
                            var tf = sliceTable.querySelector('tfoot');
                            if (tf) sliceTable.removeChild(tf);
                        }
                        sliceTbody.removeChild(rowClone);
                        break;
                    }

                    addedInSlice++;
                    cursor++;
                }

                if (tableType === 'rangkaian') {
                    mergePageRowspans(sliceTbody);
                }

                if (cursor < allRows.length) {
                    moveToFreshPage(state);
                }
            }
            return true;
        }

        function checkKeepWithNextOverflow(blocks, startIdx, state) {
            var probes = [];
            var j = startIdx + 1;
            var limit = 0;
            while (j < blocks.length && limit < 3) {
                var candidate = blocks[j];
                var tbl = candidate.querySelector('table[data-splittable-table]');
                if (tbl) {
                    var tblType = tbl.getAttribute('data-splittable-table');
                    var tbodyRows = tbl.querySelectorAll('tbody tr');
                    if (tblType === 'rab' && tbodyRows.length <= 12) {
                        // Untuk tabel ringkas (seperti Rekapitulasi Dana), uji kesatuan judul + seluruh tabel
                        var wholePr = candidate.cloneNode(true);
                        state.flow.appendChild(wholePr);
                        probes.push(wholePr);
                        break;
                    }
                    // Uji judul bersama header + baris pertama tabel agar judul tidak yatim di bawah halaman
                    var miniWrap = document.createElement('div');
                    miniWrap.className = 'p-block';
                    var miniTbl = document.createElement('table');
                    miniTbl.className = tbl.className;
                    var cg = tbl.querySelector('colgroup');
                    var th = tbl.querySelector('thead');
                    var firstRow = tbodyRows.length > 0 ? tbodyRows[0] : null;
                    if (cg) miniTbl.appendChild(cg.cloneNode(true));
                    if (th) miniTbl.appendChild(th.cloneNode(true));
                    if (firstRow) {
                        var tb = document.createElement('tbody');
                        tb.appendChild(firstRow.cloneNode(true));
                        miniTbl.appendChild(tb);
                    }
                    miniWrap.appendChild(miniTbl);
                    state.flow.appendChild(miniWrap);
                    probes.push(miniWrap);
                    break;
                }
                var pr = candidate.cloneNode(true);
                state.flow.appendChild(pr);
                probes.push(pr);
                limit++;
                if (candidate.getAttribute('data-keep-with-next') !== 'true') {
                    break;
                }
                j++;
            }
            var overflowed = !fitsInside(state.flow, state.maxFlowH);
            for (var p = probes.length - 1; p >= 0; p--) {
                state.flow.removeChild(probes[p]);
            }
            return overflowed;
        }

        function buildPaginatedDocument() {
            if (hasPaginated) return;
            var sections = Array.prototype.slice.call(sourcePool.querySelectorAll('.prop-section'));
            if (sections.length === 0) return;
            hasPaginated = true;

            // Reset transform sementara agar pengukuran kotak A4 1:1 tepat
            zoomWrap.style.transform = 'none';
            zoomOuter.style.width = 'auto';
            zoomOuter.style.height = 'auto';

            var existingContentPages = zoomWrap.querySelectorAll('.a4-page--content');
            Array.prototype.forEach.call(existingContentPages, function (el) {
                el.parentNode.removeChild(el);
            });

            var templateProbe = createContentPage();
            var probeContent = templateProbe.querySelector('.page-content');
            var maxFlowH = measureUsableHeight(probeContent);
            zoomWrap.removeChild(templateProbe);

            sections.forEach(function (sec) {
                var blocks = Array.prototype.slice.call(sec.children);
                if (blocks.length === 0) return;

                var state = createPageState(maxFlowH);

                for (var i = 0; i < blocks.length; i++) {
                    var block = blocks[i];

                    if (block.querySelector('table[data-splittable-table]')) {
                        paginateSplittableTable(block, state);
                        continue;
                    }

                    var hadPriorContent = (state.flow.children.length > 0);
                    var clone = block.cloneNode(true);
                    state.flow.appendChild(clone);

                    var overflow = !fitsInside(state.flow, state.maxFlowH);
                    if (overflow && hadPriorContent) {
                        state.flow.removeChild(clone);
                        moveToFreshPage(state);
                        state.flow.appendChild(clone);
                        continue;
                    }

                    // Cegah judul BAB / subbab / seksi yatim di bagian paling bawah halaman
                    if (!overflow && hadPriorContent && block.getAttribute('data-keep-with-next') === 'true') {
                        if (checkKeepWithNextOverflow(blocks, i, state)) {
                            state.flow.removeChild(clone);
                            moveToFreshPage(state);
                            state.flow.appendChild(clone);
                        }
                    }
                }

                // Hapus halaman kosong jika tidak ada elemen tersisa
                if (state.flow.children.length === 0 && state.page.parentNode) {
                    state.page.parentNode.removeChild(state.page);
                }
            });

            // Bersihkan pool sumber setelah seluruh halaman terbentuk
            sourcePool.innerHTML = '';

            // Beri nomor halaman berurutan pada seluruh halaman isi
            pages = Array.prototype.slice.call(zoomWrap.querySelectorAll('.a4-page'));
            var totalPages = pages.length;
            pages.forEach(function (pg, idx) {
                pg.classList.toggle('is-active', idx === activePageIdx);
                var numBadge = pg.querySelector('.page-footer-num');
                if (numBadge) {
                    numBadge.textContent = 'Halaman ' + (idx + 1) + ' / ' + totalPages;
                }
            });

            updateControls();
            applyZoom();
        }

        function getEffectiveScale() {
            if (currentZoomMode === 'fit') {
                var pageW = 794; // 210mm @ 96dpi
                var availW = Math.max(280, stage.clientWidth - 28);
                return Math.min(1, availW / pageW);
            }
            var parsed = parseFloat(currentZoomMode);
            return isNaN(parsed) ? 1 : parsed;
        }

        function applyZoom() {
            var scale = getEffectiveScale();
            zoomWrap.style.transform = 'scale(' + scale + ')';
            var naturalW = zoomWrap.offsetWidth || 794;
            var naturalH = zoomWrap.offsetHeight || 1122;
            zoomOuter.style.width = Math.round(naturalW * scale) + 'px';
            zoomOuter.style.height = Math.round(naturalH * scale) + 'px';
        }

        function updateControls() {
            var total = pages.length || 1;
            if (activePageIdx >= total) activePageIdx = total - 1;
            if (activePageIdx < 0) activePageIdx = 0;

            if (viewMode === 'single') {
                stage.classList.add('single-page-mode');
                btnModeSingle.classList.add('is-active');
                btnModeAll.classList.remove('is-active');
                singleNav.style.display = 'inline-flex';
                pages.forEach(function (pg, idx) {
                    pg.classList.toggle('is-active', idx === activePageIdx);
                });
                singleText.textContent = (activePageIdx + 1) + ' / ' + total;
                badgeEl.textContent = 'Hal ' + (activePageIdx + 1) + ' dari ' + total;
                btnPrev.disabled = (activePageIdx === 0);
                btnNext.disabled = (activePageIdx === total - 1);
            } else {
                stage.classList.remove('single-page-mode');
                btnModeAll.classList.add('is-active');
                btnModeSingle.classList.remove('is-active');
                singleNav.style.display = 'none';
                badgeEl.textContent = total + ' Halaman A4';
            }
            applyZoom();
        }

        btnModeAll.addEventListener('click', function () {
            viewMode = 'all';
            updateControls();
        });

        btnModeSingle.addEventListener('click', function () {
            viewMode = 'single';
            updateControls();
        });

        btnPrev.addEventListener('click', function () {
            if (activePageIdx > 0) {
                activePageIdx--;
                updateControls();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        btnNext.addEventListener('click', function () {
            if (activePageIdx < pages.length - 1) {
                activePageIdx++;
                updateControls();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        zoomSelect.addEventListener('change', function () {
            currentZoomMode = zoomSelect.value;
            applyZoom();
        });

        btnZoomOut.addEventListener('click', function () {
            var cur = getEffectiveScale();
            var next = zoomLevels[0];
            for (var i = zoomLevels.length - 1; i >= 0; i--) {
                if (zoomLevels[i] < cur - 0.03) {
                    next = zoomLevels[i];
                    break;
                }
            }
            currentZoomMode = String(next);
            zoomSelect.value = currentZoomMode;
            applyZoom();
        });

        btnZoomIn.addEventListener('click', function () {
            var cur = getEffectiveScale();
            var next = zoomLevels[zoomLevels.length - 1];
            for (var i = 0; i < zoomLevels.length; i++) {
                if (zoomLevels[i] > cur + 0.03) {
                    next = zoomLevels[i];
                    break;
                }
            }
            currentZoomMode = String(next);
            zoomSelect.value = currentZoomMode;
            applyZoom();
        });

        document.addEventListener('keydown', function (ev) {
            if (viewMode !== 'single') return;
            if (ev.key === 'ArrowLeft' && activePageIdx > 0) {
                activePageIdx--;
                updateControls();
            } else if (ev.key === 'ArrowRight' && activePageIdx < pages.length - 1) {
                activePageIdx++;
                updateControls();
            }
        });

        window.addEventListener('resize', applyZoom);

        window.addEventListener('beforeprint', function () {
            zoomWrap.style.transform = 'none';
            zoomOuter.style.width = 'auto';
            zoomOuter.style.height = 'auto';
        });

        window.addEventListener('afterprint', function () {
            applyZoom();
        });

        function initProposalPagination() {
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(buildPaginatedDocument);
                setTimeout(buildPaginatedDocument, 250);
            } else {
                buildPaginatedDocument();
            }
        }

        if (document.readyState === 'loading') {
            window.addEventListener('DOMContentLoaded', initProposalPagination);
        } else {
            initProposalPagination();
        }
    })();
    </script>
</body>
</html>
