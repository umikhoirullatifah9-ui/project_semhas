<?php
/**
 * Helper Bersama Dokumen Proposal Pengajuan, LPJ Program Kerja, dan LPJ Akhir Periode
 * Mendukung pratinjau cetak A4 Portrait (Save as PDF) maupun unduhan Microsoft Word (.doc).
 */

/**
 * Mengambil nama pengurus inti untuk blok lembar pengesahan resmi berdasarkan periode.
 */
function ambilPengurusPengesahan(PDO $pdo, int $idPeriode): array
{
    $hasil = [
        'pembina'         => '........................................',
        'ketua_umum'      => '........................................',
        'sekretaris_umum' => '........................................',
        'bendahara_umum'  => '........................................',
    ];

    try {
        $st = $pdo->prepare("
            SELECT j.nama_jabatan, a.nama_lengkap
            FROM struktur_jabatan_periode s
            JOIN jabatan j ON s.id_jabatan = j.id_jabatan
            JOIN anggota a ON s.id_anggota = a.id_anggota
            WHERE s.id_periode = :per
            ORDER BY j.level_urutan ASC, s.id_struktur ASC
        ");
        $st->execute([':per' => $idPeriode]);
        foreach ($st->fetchAll() as $row) {
            $jab = strtolower(trim((string)$row['nama_jabatan']));
            $nama = trim((string)$row['nama_lengkap']);
            if ($nama === '') {
                continue;
            }
            if ($jab === 'pembina' && strpos($hasil['pembina'], '...') !== false) {
                $hasil['pembina'] = $nama;
            } elseif ($jab === 'ketua umum' && strpos($hasil['ketua_umum'], '...') !== false) {
                $hasil['ketua_umum'] = $nama;
            } elseif ((strpos($jab, 'sekretaris umum') !== false || strpos($jab, 'sekertaris umum') !== false) && strpos($hasil['sekretaris_umum'], '...') !== false) {
                $hasil['sekretaris_umum'] = $nama;
            } elseif ($jab === 'bendahara umum' && strpos($hasil['bendahara_umum'], '...') !== false) {
                $hasil['bendahara_umum'] = $nama;
            }
        }
    } catch (PDOException $e) {
        // Gunakan fallback titik-titik bila tabel struktur belum siap
    }

    return $hasil;
}

/**
 * Mengubah file gambar lokal menjadi data URI base64 agar tertanam mandiri saat diunduh ke .doc.
 */
function imageToDataUri(string $absPath): ?string
{
    if (!is_file($absPath) || !is_readable($absPath)) {
        return null;
    }
    $raw = @file_get_contents($absPath);
    if ($raw === false || $raw === '') {
        return null;
    }
    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mimeMap = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
    ];
    $mime = $mimeMap[$ext] ?? 'image/png';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = finfo_file($finfo, $absPath);
            finfo_close($finfo);
            if (is_string($detected) && strpos($detected, 'image/') === 0) {
                $mime = $detected;
            }
        }
    }
    return 'data:' . $mime . ';base64,' . base64_encode($raw);
}

/**
 * Membersihkan teks menjadi nama file unduhan yang aman.
 */
function slugFilename(string $text): string
{
    $clean = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim($text));
    $clean = trim((string)$clean, '_');
    return $clean !== '' ? substr($clean, 0, 60) : 'Dokumen_UKM';
}

/**
 * Merender Kop Surat resmi UKM Olahraga Politeknik Negeri Lampung.
 */
function renderKopSuratDoc(?string $logoSrc): string
{
    $logoHtml = '';
    if (!empty($logoSrc)) {
        $logoHtml = '<td class="kop-logo-cell"><img src="' . e($logoSrc) . '" alt="Logo UKM Olahraga" class="kop-logo-img"></td>';
    }
    return '
    <table class="kop-table">
        <tr>
            ' . $logoHtml . '
            <td class="kop-text-cell">
                <div class="kop-instansi">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                <div class="kop-kampus">POLITEKNIK NEGERI LAMPUNG</div>
                <div class="kop-ukm">UNIT KEGIATAN MAHASISWA (UKM) OLAHRAGA</div>
                <div class="kop-alamat">
                    Alamat Jalan.Soekarno-Hata No.10 Rajabasa Bandar Lampung Telepon 0721 703995, Faxcimile 0721 787309<br>
                    Laman : <a href="http://www.polinela.ac.id/" style="color:#1d4ed8;text-decoration:underline;">www.polinela.ac.id</a><br>
                    Komplek Politeknik Negeri Lampung, Telp. (082178483020), Kode Pos 35144
                </div>
            </td>
        </tr>
    </table>
    <div class="kop-garis"></div>';
}

/**
 * Mengembalikan stylesheet bersama dokumen resmi A4 Portrait untuk Print/PDF dan Word (.doc).
 */
function renderDocBaseStyles(bool $isDoc = false): string
{
    $bodyBg = $isDoc ? '#ffffff' : '#0f172a';
    $sheetWrap = $isDoc
        ? 'width: 100%; margin: 0; padding: 0; background: #ffffff; box-shadow: none;'
        : 'width: 210mm; max-width: 100%; min-height: 297mm; margin: 20px auto 36px; padding: 18mm 20mm; background: #ffffff; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45); border-radius: 6px;';

    return '
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background: ' . $bodyBg . ';
            color: #0f172a;
            font-family: "Times New Roman", Georgia, serif;
            font-size: 11.5pt;
            line-height: 1.5;
        }
        .doc-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #131b2e;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            color: #f8fafc;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-family: "Inter", system-ui, sans-serif;
        }
        .doc-toolbar-title {
            font-weight: 700;
            font-size: 14px;
            color: #ffffff;
        }
        .doc-toolbar-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .doc-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            font-family: "Inter", system-ui, sans-serif;
        }
        .doc-btn-primary { background: #2563eb; color: #ffffff; }
        .doc-btn-success { background: #059669; color: #ffffff; }
        .doc-btn-outline { background: rgba(255,255,255,0.08); color: #e2e8f0; border-color: rgba(255,255,255,0.2); }
        .doc-sheet {
            ' . $sheetWrap . '
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo-cell {
            width: 78px;
            vertical-align: middle;
            text-align: center;
            padding-right: 10px;
        }
        .kop-logo-img {
            width: 68px;
            height: 68px;
            object-fit: contain;
        }
        .kop-text-cell {
            text-align: center;
            vertical-align: middle;
        }
        .kop-instansi { font-size: 10.5pt; font-weight: bold; letter-spacing: 0.4px; }
        .kop-kampus   { font-size: 13pt; font-weight: bold; letter-spacing: 0.5px; }
        .kop-ukm      { font-size: 12pt; font-weight: bold; color: #1e3a8a; }
        .kop-alamat   { font-size: 8.5pt; color: #334155; margin-top: 2px; line-height: 1.35; }
        .kop-garis    { border-top: 3px solid #0f172a; border-bottom: 1px solid #0f172a; height: 4px; margin: 10px 0 18px; }
        .doc-heading {
            text-align: center;
            margin-bottom: 20px;
        }
        .doc-heading h1 {
            margin: 0 0 4px;
            font-size: 14pt;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .doc-heading p {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
        }
        .doc-bab {
            margin: 18px 0 8px;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
        }
        .doc-paragraph {
            text-align: justify;
            margin: 6px 0 10px;
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 16px;
            font-size: 10.5pt;
        }
        .doc-table th, .doc-table td {
            border: 1px solid #334155;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
        }
        .doc-table th {
            background: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .doc-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 14px;
            font-size: 11pt;
        }
        .doc-meta-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .doc-meta-table td:first-child {
            width: 190px;
            font-weight: bold;
        }
        .doc-meta-table td:nth-child(2) {
            width: 16px;
            text-align: center;
        }
        .foto-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px;
            margin: 10px 0 16px;
        }
        .foto-card {
            border: 1px solid #94a3b8;
            padding: 8px;
            vertical-align: top;
            width: 50%;
            background: #f8fafc;
        }
        .foto-card img {
            width: 100%;
            max-height: 220px;
            object-fit: contain;
            display: block;
            margin-bottom: 6px;
            background: #ffffff;
        }
        .foto-caption {
            font-size: 10pt;
            color: #0f172a;
        }
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 10px 12px;
        }
        .ttd-space {
            height: 62px;
        }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .summary-boxes {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin: 8px 0 14px;
        }
        .summary-box {
            border: 1px solid #64748b;
            background: #f8fafc;
            padding: 8px 10px;
            text-align: center;
        }
        .summary-num {
            font-size: 15pt;
            font-weight: bold;
            color: #1e3a8a;
        }
        .summary-lbl {
            font-size: 9.5pt;
            color: #334155;
        }
        .text-center { text-align: center !important; }
        .page-break { page-break-before: always; }
        @media (max-width: 820px) {
            .doc-sheet {
                width: 100%;
                margin: 0;
                padding: 16px;
                border-radius: 0;
            }
        }
        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print, .doc-toolbar {
                display: none !important;
            }
            .doc-sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>';
}
