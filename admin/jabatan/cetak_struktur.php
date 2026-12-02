<?php
/**
 * Cetak Bagan Struktur Kepengurusan UKM Olahraga (Format Resmi A4 Portrait / PDF + Mobile Responsive)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/struktur_helper.php';

$baganData         = ambilDataBaganStruktur($pdo, (int)($_GET['periode'] ?? 0));
$periodeList       = $baganData['periodeList'];
$selectedPeriode   = $baganData['selectedPeriode'];
$selectedPeriodeId = $baganData['selectedPeriodeId'];
$slots             = $baganData['slots'];
$kadivList         = $baganData['kadivList'];
$kadivLeft         = $baganData['kadivLeft'];
$kadivRight        = $baganData['kadivRight'];
$customRoles       = $baganData['customRoles'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struktur Kepengurusan<?= $selectedPeriode ? ' - ' . e($selectedPeriode['nama_periode']) : '' ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #000000;
            font-family: 'Times New Roman', Georgia, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            overflow-x: hidden;
        }

        /* Toolbar Layar */
        .toolbar-wrap {
            padding: 12px 12px 0;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px;
            padding: 12px 16px;
            background: #0f172a;
            color: #f8fafc;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-family: 'Segoe UI', system-ui, sans-serif;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.22);
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
        }
        .toolbar select {
            padding: 8px 10px;
            border-radius: 7px;
            border: 1px solid #334155;
            background: #1e293b;
            color: #f8fafc;
            font-size: 13px;
            max-width: 100%;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            white-space: nowrap;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #1d4ed8;
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.16);
        }
        .btn-mobile-only {
            display: none;
        }
        .btn-zoom-toggle {
            display: none;
        }

        /* Viewport & Skala Kertas A4 */
        .sheet-viewport {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding: 4px 12px 28px;
        }
        .sheet-fit-spacer {
            margin: 0 auto;
        }
        .sheet-scale-wrap {
            width: 210mm;
            transform-origin: top left;
        }

        /* Kertas A4 */
        .sheet {
            width: 210mm;
            min-height: 277mm;
            margin: 0 auto;
            padding: 12mm 10mm;
            background: #ffffff;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.18);
        }
        .doc-header {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .doc-header h1 {
            margin: 0;
            font-size: 13.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .doc-header p {
            margin: 4px 0 0;
            font-size: 10.5pt;
            font-weight: 700;
        }

        /* Kanvas Bagan Organisasi */
        .org-canvas {
            position: relative;
            width: 100%;
            padding: 4px 0 8px;
        }
        #orgLines {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
            overflow: visible;
        }
        .org-layer {
            position: relative;
            z-index: 2;
        }

        .org-box {
            border: 1.4px solid #000000;
            background: #ffffff;
            text-align: center;
            overflow-wrap: break-word;
            word-break: normal;
            hyphens: none;
        }
        .org-box-title {
            font-weight: 700;
            font-size: 10pt;
            line-height: 1.25;
            padding: 5px 8px;
            border-bottom: 1px solid #000000;
        }
        .org-box-name {
            font-size: 9.5pt;
            line-height: 1.28;
            padding: 5px 8px;
            min-height: 24px;
        }
        .org-box-single {
            font-weight: 700;
            font-size: 10pt;
            padding: 6px 12px;
        }
        .empty-holder {
            color: #64748b;
            font-style: italic;
        }

        .row-center {
            display: flex;
            justify-content: center;
            position: relative;
        }
        .box-main {
            width: 214px;
        }
        .row-pembina {
            margin-bottom: 42px;
        }
        .box-demisioner {
            position: absolute;
            right: 54px;
            bottom: -29px;
            width: 120px;
            font-size: 9.5pt;
            font-weight: 400;
            padding: 5px 10px;
        }
        .row-ketua {
            margin-bottom: 18px;
        }
        .row-wakil {
            margin-bottom: 22px;
        }
        .row-pair {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            padding: 0 56px;
            margin-bottom: 28px;
        }
        .row-pair-staff {
            margin-bottom: 36px;
        }
        .box-pair {
            width: 214px;
        }

        /* Baris 6: 5 Kotak Departemen & Kapuslitbang */
        .row-dept {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            align-items: stretch;
            margin-bottom: 34px;
        }
        .box-dept {
            display: flex;
            flex-direction: column;
        }
        .box-dept .org-box-title {
            font-size: 8.5pt;
            padding: 4px 5px;
            min-height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .box-dept .org-box-name {
            font-size: 8.3pt;
            padding: 5px 5px;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Baris 7: 6 Kotak Kadiv mengapit sumbu tengah */
        .row-kadiv {
            display: flex;
            align-items: stretch;
            justify-content: center;
            gap: 22px;
            padding: 0 4px;
            margin-bottom: 34px;
        }
        .kadiv-side {
            flex: 1 1 0;
            display: grid;
            gap: 6px;
        }
        .box-kadiv {
            display: flex;
            flex-direction: column;
        }
        .box-kadiv .org-box-title {
            font-size: 8.8pt;
            padding: 5px 4px;
            min-height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .box-kadiv .org-box-name {
            font-size: 8.3pt;
            padding: 6px 4px;
            min-height: 52px;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Baris 8: Anggota Aktif */
        .box-anggota-aktif {
            width: 340px;
        }

        .extra-roles {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px dashed #64748b;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
        }
        .box-extra {
            width: 170px;
        }

        /* Tampilan Daftar Hierarki Khusus Mobile */
        .mobile-tree {
            display: none;
            max-width: 640px;
            margin: 0 auto 24px;
            padding: 0 12px;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .mobile-sheet-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.1);
        }
        .mobile-header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .mobile-header h2 {
            margin: 0;
            font-size: 15px;
            color: #0f172a;
        }
        .mobile-header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }
        .mobile-section-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #2563eb;
            margin: 14px 0 8px;
        }
        .mobile-node {
            border: 1px solid #cbd5e1;
            border-left: 4px solid #0f172a;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 8px;
            background: #f8fafc;
        }
        .mobile-node.indent-1 {
            margin-left: 14px;
            border-left-color: #2563eb;
            background: #ffffff;
        }
        .mobile-node.note {
            border-left-style: dashed;
            border-left-color: #64748b;
        }
        .mobile-node-role {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }
        .mobile-node-name {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
            margin-top: 2px;
        }

        @media (max-width: 840px) {
            .btn-zoom-toggle {
                display: inline-flex;
            }
        }
        @media (max-width: 768px) {
            .toolbar {
                padding: 12px;
            }
            .toolbar-group {
                width: 100%;
            }
            .toolbar-group form {
                width: 100%;
            }
            .toolbar select {
                width: 100%;
            }
            .toolbar-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                width: 100%;
            }
            .toolbar-actions .btn {
                width: 100%;
                padding: 9px 10px;
                font-size: 12.5px;
            }
            .btn-mobile-only {
                display: inline-flex;
            }
            body.show-mobile-tree .sheet-viewport {
                display: none;
            }
            body.show-mobile-tree .mobile-tree {
                display: block;
            }
            body.show-mobile-tree #btnToggleZoom {
                display: none;
            }
        }

        @media print {
            html, body {
                background: #ffffff !important;
                overflow: visible !important;
            }
            .no-print, .mobile-tree {
                display: none !important;
            }
            .sheet-viewport {
                display: block !important;
                overflow: visible !important;
                padding: 0 !important;
            }
            .sheet-fit-spacer {
                width: 100% !important;
                height: auto !important;
                margin: 0 !important;
            }
            .sheet-scale-wrap {
                width: 100% !important;
                height: auto !important;
                transform: none !important;
            }
            .sheet {
                width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 2mm 0 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="mode-fit">
    <div class="toolbar-wrap no-print">
        <div class="toolbar">
            <div class="toolbar-group">
                <span class="toolbar-title">Lembar Struktural</span>
                <?php if (!empty($periodeList)): ?>
                    <form method="GET" action="cetak_struktur.php" style="margin:0;">
                        <select name="periode" onchange="this.form.submit()">
                            <?php foreach ($periodeList as $per): ?>
                                <option value="<?= (int)$per['id_periode'] ?>"<?= (int)$per['id_periode'] === $selectedPeriodeId ? ' selected' : '' ?>>
                                    <?= e($per['nama_periode']) ?> (<?= $per['status'] === 'Aktif' ? 'Aktif' : 'Arsip' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>
            <div class="toolbar-group toolbar-actions">
                <button type="button" class="btn btn-outline btn-mobile-only" id="btnToggleView">Tampilan Mobile</button>
                <button type="button" class="btn btn-outline btn-zoom-toggle" id="btnToggleZoom">Zoom: Pas Layar</button>
                <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / PDF</button>
                <a href="index.php<?= $selectedPeriodeId > 0 ? '?periode=' . $selectedPeriodeId : '' ?>" class="btn btn-outline">Kembali</a>
            </div>
        </div>
    </div>

    <!-- Tampilan Hierarki Nyaman Dibaca di Layar HP -->
    <div class="mobile-tree no-print">
        <div class="mobile-sheet-card">
            <div class="mobile-header">
                <h2>STRUKTUR KEPENGURUSAN UKM OLAHRAGA</h2>
                <p>
                    POLITEKNIK NEGERI LAMPUNG
                    <?php if ($selectedPeriode): ?>
                        &bull; <?= e($selectedPeriode['nama_periode']) ?> (<?= e((string)$selectedPeriode['tahun_mulai']) ?>/<?= e((string)$selectedPeriode['tahun_selesai']) ?>)
                    <?php endif; ?>
                </p>
            </div>

            <div class="mobile-section-title">Pimpinan &amp; Pengurus Inti</div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['pembina']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['pembina']['pemegang']) ?></div>
            </div>
            <div class="mobile-node indent-1 note">
                <div class="mobile-node-role">Demisioner</div>
                <div class="mobile-node-name" style="font-size:12.5px;color:#64748b;font-weight:400;">Garis Koordinasi</div>
            </div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['ketua_umum']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['ketua_umum']['pemegang']) ?></div>
            </div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['wakil_ketua']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['wakil_ketua']['pemegang']) ?></div>
            </div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['sekretaris_umum']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['sekretaris_umum']['pemegang']) ?></div>
            </div>
            <div class="mobile-node indent-1">
                <div class="mobile-node-role"><?= e($slots['staff_sekretaris']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['staff_sekretaris']['pemegang']) ?></div>
            </div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['bendahara_umum']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['bendahara_umum']['pemegang']) ?></div>
            </div>
            <div class="mobile-node indent-1">
                <div class="mobile-node-role"><?= e($slots['staff_bendahara']['title']) ?></div>
                <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots['staff_bendahara']['pemegang']) ?></div>
            </div>

            <div class="mobile-section-title">Kapuslitbang &amp; Departemen</div>
            <?php foreach (['kapuslitbang', 'dept_sarpras', 'dept_pembinaan', 'dept_kompetisi', 'dept_kominfo'] as $dKey): ?>
                <div class="mobile-node">
                    <div class="mobile-node-role"><?= e($slots[$dKey]['title']) ?></div>
                    <div class="mobile-node-name"><?= formatNamaPemegangHtml($slots[$dKey]['pemegang']) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="mobile-section-title">Kepala Divisi</div>
            <?php foreach ($kadivList as $kd): ?>
                <div class="mobile-node">
                    <div class="mobile-node-role"><?= e($kd['title']) ?></div>
                    <div class="mobile-node-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="mobile-section-title">Keanggotaan</div>
            <div class="mobile-node">
                <div class="mobile-node-role"><?= e($slots['anggota_aktif']['title']) ?></div>
                <div class="mobile-node-name"><?= (int)$slots['anggota_aktif']['total'] ?> Anggota Terdaftar</div>
            </div>

            <?php if (!empty($customRoles)): ?>
                <div class="mobile-section-title">Jabatan Tambahan</div>
                <?php foreach ($customRoles as $cr): ?>
                    <div class="mobile-node">
                        <div class="mobile-node-role"><?= e($cr['title']) ?></div>
                        <div class="mobile-node-name"><?= formatNamaPemegangHtml($cr['pemegang']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lembar Bagan A4 Portrait Resmi -->
    <div class="sheet-viewport" id="sheetViewport">
        <div class="sheet-fit-spacer" id="sheetFitSpacer">
            <div class="sheet-scale-wrap" id="sheetScaleWrap">
                <div class="sheet" id="printSheet">
                    <div class="doc-header">
                        <h1>STRUKTUR KEPENGURUSAN UKM OLAHRAGA</h1>
                        <p>
                            POLITEKNIK NEGERI LAMPUNG
                            <?php if ($selectedPeriode): ?>
                                &bull; <?= e($selectedPeriode['nama_periode']) ?> (<?= e((string)$selectedPeriode['tahun_mulai']) ?>/<?= e((string)$selectedPeriode['tahun_selesai']) ?>)
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="org-canvas" id="orgCanvas">
                        <svg id="orgLines" xmlns="http://www.w3.org/2000/svg"></svg>

                        <div class="org-layer">
                            <!-- Baris 1: Pembina & Demisioner -->
                            <div class="row-center row-pembina">
                                <div class="org-box box-main" id="box-pembina">
                                    <div class="org-box-title"><?= e($slots['pembina']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['pembina']['pemegang']) ?></div>
                                </div>
                                <div class="org-box org-box-single box-demisioner" id="box-demisioner">Demisioner</div>
                            </div>

                            <!-- Baris 2: Ketua Umum -->
                            <div class="row-center row-ketua">
                                <div class="org-box box-main" id="box-ketua">
                                    <div class="org-box-title"><?= e($slots['ketua_umum']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['ketua_umum']['pemegang']) ?></div>
                                </div>
                            </div>

                            <!-- Baris 3: Wakil Ketua Umum -->
                            <div class="row-center row-wakil">
                                <div class="org-box box-main" id="box-wakil">
                                    <div class="org-box-title"><?= e($slots['wakil_ketua']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['wakil_ketua']['pemegang']) ?></div>
                                </div>
                            </div>

                            <!-- Baris 4: Sekretaris Umum & Bendahara Umum -->
                            <div class="row-pair">
                                <div class="org-box box-pair" id="box-sekretaris">
                                    <div class="org-box-title"><?= e($slots['sekretaris_umum']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['sekretaris_umum']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-pair" id="box-bendahara">
                                    <div class="org-box-title"><?= e($slots['bendahara_umum']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['bendahara_umum']['pemegang']) ?></div>
                                </div>
                            </div>

                            <!-- Baris 5: Staff Kesekretariatan & Staff Bendahara -->
                            <div class="row-pair row-pair-staff">
                                <div class="org-box box-pair" id="box-staff-sek">
                                    <div class="org-box-title"><?= e($slots['staff_sekretaris']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['staff_sekretaris']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-pair" id="box-staff-ben">
                                    <div class="org-box-title"><?= e($slots['staff_bendahara']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['staff_bendahara']['pemegang']) ?></div>
                                </div>
                            </div>

                            <!-- Baris 6: 4 Departemen & Kapuslitbang di tengah -->
                            <div class="row-dept">
                                <div class="org-box box-dept" id="box-dept-sarpras">
                                    <div class="org-box-title"><?= e($slots['dept_sarpras']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['dept_sarpras']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-dept" id="box-dept-pembinaan">
                                    <div class="org-box-title"><?= e($slots['dept_pembinaan']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['dept_pembinaan']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-dept" id="box-kapuslitbang">
                                    <div class="org-box-title"><?= e($slots['kapuslitbang']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['kapuslitbang']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-dept" id="box-dept-kompetisi">
                                    <div class="org-box-title"><?= e($slots['dept_kompetisi']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['dept_kompetisi']['pemegang']) ?></div>
                                </div>
                                <div class="org-box box-dept" id="box-dept-kominfo">
                                    <div class="org-box-title"><?= e($slots['dept_kominfo']['title']) ?></div>
                                    <div class="org-box-name"><?= formatNamaPemegangHtml($slots['dept_kominfo']['pemegang']) ?></div>
                                </div>
                            </div>

                            <!-- Baris 7: Kepala Divisi (3 Kiri & 3 Kanan Mengapit Sumbu Tengah) -->
                            <div class="row-kadiv">
                                <div class="kadiv-side" style="grid-template-columns: repeat(<?= max(1, count($kadivLeft)) ?>, minmax(0, 1fr));">
                                    <?php foreach ($kadivLeft as $kd): ?>
                                        <div class="org-box box-kadiv kadiv-box">
                                            <div class="org-box-title"><?= e($kd['title']) ?></div>
                                            <div class="org-box-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="kadiv-side" style="grid-template-columns: repeat(<?= max(1, count($kadivRight)) ?>, minmax(0, 1fr));">
                                    <?php foreach ($kadivRight as $kd): ?>
                                        <div class="org-box box-kadiv kadiv-box">
                                            <div class="org-box-title"><?= e($kd['title']) ?></div>
                                            <div class="org-box-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Baris 8: Anggota Aktif UKM Olahraga -->
                            <div class="row-center">
                                <div class="org-box org-box-single box-anggota-aktif" id="box-anggota-aktif">
                                    <?= e($slots['anggota_aktif']['title']) ?>
                                </div>
                            </div>

                            <?php if (!empty($customRoles)): ?>
                                <div class="extra-roles">
                                    <?php foreach ($customRoles as $cr): ?>
                                        <div class="org-box box-extra">
                                            <div class="org-box-title"><?= e($cr['title']) ?></div>
                                            <div class="org-box-name"><?= formatNamaPemegangHtml($cr['pemegang']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function gambarGarisBagan() {
        const canvas = document.getElementById('orgCanvas');
        const svg = document.getElementById('orgLines');
        if (!canvas || !svg) return;

        const cRect = canvas.getBoundingClientRect();
        if (cRect.width === 0 || cRect.height === 0) return;

        const w = Math.max(1, Math.round(cRect.width));
        const h = Math.max(1, Math.round(cRect.height));
        svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
        svg.setAttribute('width', w);
        svg.setAttribute('height', h);
        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }

        function box(id) {
            const el = document.getElementById(id);
            if (!el) return null;
            return rectOf(el);
        }
        function rectOf(el) {
            const r = el.getBoundingClientRect();
            return {
                left: r.left - cRect.left,
                right: r.right - cRect.left,
                top: r.top - cRect.top,
                bottom: r.bottom - cRect.top,
                cx: (r.left + r.right) / 2 - cRect.left,
                cy: (r.top + r.bottom) / 2 - cRect.top
            };
        }
        function line(x1, y1, x2, y2, dashed) {
            const l = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            l.setAttribute('x1', x1.toFixed(1));
            l.setAttribute('y1', y1.toFixed(1));
            l.setAttribute('x2', x2.toFixed(1));
            l.setAttribute('y2', y2.toFixed(1));
            l.setAttribute('stroke', '#000000');
            l.setAttribute('stroke-width', dashed ? '1.3' : '1.6');
            if (dashed) {
                l.setAttribute('stroke-dasharray', '3,2.5');
            }
            svg.appendChild(l);
        }

        const pembina = box('box-pembina');
        const demis   = box('box-demisioner');
        const ketua   = box('box-ketua');
        const wakil   = box('box-wakil');
        const sek     = box('box-sekretaris');
        const ben     = box('box-bendahara');
        const stSek   = box('box-staff-sek');
        const stBen   = box('box-staff-ben');
        const depts   = ['box-dept-sarpras', 'box-dept-pembinaan', 'box-kapuslitbang', 'box-dept-kompetisi', 'box-dept-kominfo']
            .map(box).filter(Boolean);
        const kapus   = box('box-kapuslitbang');
        const kadivs  = Array.from(canvas.querySelectorAll('.kadiv-box')).map(rectOf);
        const anggota = box('box-anggota-aktif');

        if (!pembina || !ketua || !wakil || !kapus || !anggota) return;

        const axisX = kapus.cx;

        // 1. Sumbu vertikal komando utama (solid)
        line(axisX, pembina.bottom, axisX, ketua.top, false);
        line(axisX, ketua.bottom, axisX, wakil.top, false);
        line(axisX, wakil.bottom, axisX, kapus.top, false);
        line(axisX, kapus.bottom, axisX, anggota.top, false);

        // 2. Garis koordinasi ke Demisioner (putus-putus)
        if (demis) {
            line(axisX, demis.cy, demis.left, demis.cy, true);
        }

        // 3. Cabang siku dari Wakil Ketua Umum ke Sekretaris Umum & Bendahara Umum (solid)
        if (sek && ben) {
            line(wakil.left, wakil.cy, sek.cx, wakil.cy, false);
            line(sek.cx, wakil.cy, sek.cx, sek.top, false);
            line(wakil.right, wakil.cy, ben.cx, wakil.cy, false);
            line(ben.cx, wakil.cy, ben.cx, ben.top, false);

            // Koordinasi Sekretaris Umum <-> Bendahara Umum (putus-putus)
            line(sek.right, sek.cy, ben.left, ben.cy, true);
        }

        // 4. Garis komando ke Staff & koordinasi antar Staff
        if (sek && stSek) {
            line(sek.cx, sek.bottom, stSek.cx, stSek.top, false);
        }
        if (ben && stBen) {
            line(ben.cx, ben.bottom, stBen.cx, stBen.top, false);
        }
        if (stSek && stBen) {
            line(stSek.right, stSek.cy, stBen.left, stBen.cy, true);
        }

        // 5. Garis koordinasi horizontal antar 5 kotak Departemen & Kapuslitbang (putus-putus)
        for (let i = 0; i < depts.length - 1; i++) {
            const leftBox = depts[i];
            const rightBox = depts[i + 1];
            const midY = (leftBox.cy + rightBox.cy) / 2;
            line(leftBox.right, midY, rightBox.left, midY, true);
        }

        // 6. Garis distributor atas & kolektor bawah untuk baris Kadiv (solid)
        if (kadivs.length > 0) {
            const minTop = Math.min(...kadivs.map(k => k.top));
            const maxBottom = Math.max(...kadivs.map(k => k.bottom));
            const distY = (kapus.bottom + minTop) / 2;
            const collY = (maxBottom + anggota.top) / 2;
            const firstX = kadivs[0].cx;
            const lastX = kadivs[kadivs.length - 1].cx;

            line(firstX, distY, lastX, distY, false);
            line(firstX, collY, lastX, collY, false);

            kadivs.forEach(function (k) {
                line(k.cx, distY, k.cx, k.top, false);
                line(k.cx, k.bottom, k.cx, collY, false);
            });
        }
    }

    function perbaruiSkalaBagan() {
        const viewport  = document.getElementById('sheetViewport');
        const spacer    = document.getElementById('sheetFitSpacer');
        const scaleWrap = document.getElementById('sheetScaleWrap');
        const sheet     = document.getElementById('printSheet');
        if (!viewport || !spacer || !scaleWrap || !sheet) return;

        // Lepas transform sementara agar pengukuran kotak & garis SVG 100% presisi
        scaleWrap.style.transform = 'none';
        spacer.style.width = '';
        spacer.style.height = '';

        gambarGarisBagan();

        const isFitMode = document.body.classList.contains('mode-fit');
        const availW = Math.max(240, viewport.clientWidth - 24);
        const sheetW = sheet.offsetWidth;
        const sheetH = sheet.offsetHeight;

        if (isFitMode && sheetW > 0 && availW < sheetW) {
            const scale = availW / sheetW;
            scaleWrap.style.transform = 'scale(' + scale.toFixed(4) + ')';
            spacer.style.width  = Math.ceil(sheetW * scale) + 'px';
            spacer.style.height = Math.ceil(sheetH * scale) + 'px';
        } else {
            spacer.style.width  = sheetW + 'px';
            spacer.style.height = sheetH + 'px';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const btnZoom = document.getElementById('btnToggleZoom');
        const btnView = document.getElementById('btnToggleView');

        if (btnZoom) {
            btnZoom.addEventListener('click', function () {
                document.body.classList.toggle('mode-fit');
                const fit = document.body.classList.contains('mode-fit');
                btnZoom.textContent = fit ? 'Zoom: Pas Layar' : 'Zoom: 100%';
                perbaruiSkalaBagan();
            });
        }

        if (btnView) {
            btnView.addEventListener('click', function () {
                document.body.classList.toggle('show-mobile-tree');
                const isMobileTree = document.body.classList.contains('show-mobile-tree');
                btnView.textContent = isMobileTree ? 'Bagan PDF' : 'Tampilan Mobile';
                if (!isMobileTree) {
                    perbaruiSkalaBagan();
                }
            });
        }

        perbaruiSkalaBagan();
    });

    window.addEventListener('load', perbaruiSkalaBagan);
    window.addEventListener('resize', perbaruiSkalaBagan);
    window.addEventListener('beforeprint', function () {
        const spacer    = document.getElementById('sheetFitSpacer');
        const scaleWrap = document.getElementById('sheetScaleWrap');
        if (scaleWrap) scaleWrap.style.transform = 'none';
        if (spacer) {
            spacer.style.width = '100%';
            spacer.style.height = 'auto';
        }
        gambarGarisBagan();
    });
    window.addEventListener('afterprint', perbaruiSkalaBagan);
    </script>
</body>
</html>
