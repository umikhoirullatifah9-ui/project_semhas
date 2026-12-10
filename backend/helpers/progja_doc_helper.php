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
        'pembina'              => '........................................',
        'pembina_nip'          => '........................................',
        'ketua_umum'           => '........................................',
        'ketua_umum_npm'       => '....................',
        'wakil_ketua_umum'     => '........................................',
        'wakil_ketua_umum_npm' => '....................',
        'sekretaris_umum'      => '........................................',
        'sekretaris_umum_npm'  => '....................',
        'bendahara_umum'       => '........................................',
        'bendahara_umum_npm'   => '....................',
    ];

    try {
        $st = $pdo->prepare("
            SELECT j.nama_jabatan, a.nama_lengkap, a.npm
            FROM struktur_jabatan_periode s
            JOIN jabatan j ON s.id_jabatan = j.id_jabatan
            JOIN anggota a ON s.id_anggota = a.id_anggota
            WHERE s.id_periode = :per
            ORDER BY j.level_urutan ASC, s.id_struktur ASC
        ");
        $st->execute([':per' => $idPeriode]);
        foreach ($st->fetchAll() as $row) {
            $jab  = strtolower(trim((string)$row['nama_jabatan']));
            $nama = trim((string)$row['nama_lengkap']);
            $npm  = trim((string)($row['npm'] ?? ''));
            if ($nama === '') {
                continue;
            }
            if ($jab === 'pembina' && strpos($hasil['pembina'], '...') !== false) {
                $hasil['pembina'] = $nama;
                if (stripos($nama, 'soleh ade kusuma') !== false && ($npm === '' || preg_match('/^2400/', $npm))) {
                    $hasil['pembina_nip'] = '199010052025211063';
                } elseif ($npm !== '') {
                    $hasil['pembina_nip'] = $npm;
                }
            } elseif ($jab === 'ketua umum' && strpos($hasil['ketua_umum'], '...') !== false) {
                $hasil['ketua_umum'] = $nama;
                if ($npm !== '') {
                    $hasil['ketua_umum_npm'] = $npm;
                }
            } elseif ($jab === 'wakil ketua umum' && strpos($hasil['wakil_ketua_umum'], '...') !== false) {
                $hasil['wakil_ketua_umum'] = $nama;
                if ($npm !== '') {
                    $hasil['wakil_ketua_umum_npm'] = $npm;
                }
            } elseif ((strpos($jab, 'sekretaris umum') !== false || strpos($jab, 'sekertaris umum') !== false) && strpos($hasil['sekretaris_umum'], '...') !== false) {
                $hasil['sekretaris_umum'] = $nama;
                if ($npm !== '') {
                    $hasil['sekretaris_umum_npm'] = $npm;
                }
            } elseif ($jab === 'bendahara umum' && strpos($hasil['bendahara_umum'], '...') !== false) {
                $hasil['bendahara_umum'] = $nama;
                if ($npm !== '') {
                    $hasil['bendahara_umum_npm'] = $npm;
                }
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

/**
 * Mengonversi bilangan bulat non-negatif ke kata terbilang Bahasa Indonesia.
 */
function terbilang_angka(int $angka): string
{
    if ($angka < 0) {
        return 'Minus ' . terbilang_angka(abs($angka));
    }
    if ($angka === 0) {
        return 'Nol';
    }

    $satuan = [
        '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
        'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
    ];

    if ($angka < 12) {
        return $satuan[$angka];
    }
    if ($angka < 20) {
        return $satuan[$angka - 10] . ' Belas';
    }
    if ($angka < 100) {
        $puluh = intdiv($angka, 10);
        $sisa  = $angka % 10;
        return $satuan[$puluh] . ' Puluh' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 200) {
        $sisa = $angka - 100;
        return 'Seratus' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 1000) {
        $ratus = intdiv($angka, 100);
        $sisa  = $angka % 100;
        return $satuan[$ratus] . ' Ratus' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 2000) {
        $sisa = $angka - 1000;
        return 'Seribu' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 1000000) {
        $ribu = intdiv($angka, 1000);
        $sisa = $angka % 1000;
        return terbilang_angka($ribu) . ' Ribu' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 1000000000) {
        $juta = intdiv($angka, 1000000);
        $sisa = $angka % 1000000;
        return terbilang_angka($juta) . ' Juta' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }
    if ($angka < 1000000000000) {
        $miliar = intdiv($angka, 1000000000);
        $sisa   = $angka % 1000000000;
        return terbilang_angka($miliar) . ' Miliar' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
    }

    $triliun = intdiv($angka, 1000000000000);
    $sisa    = $angka % 1000000000000;
    return terbilang_angka($triliun) . ' Triliun' . ($sisa > 0 ? ' ' . terbilang_angka($sisa) : '');
}

/**
 * Mengonversi nominal rupiah menjadi string terbilang resmi berakhiran "Rupiah".
 */
function terbilang_rupiah(int $angka): string
{
    return trim(terbilang_angka($angka)) . ' Rupiah';
}

/**
 * Membersihkan tanda kutip berlebih di awal/akhir teks tema kegiatan.
 */
function bersihkan_kutip_tema(?string $tema): string
{
    $clean = trim((string)($tema ?? ''));
    return (string)preg_replace('/^[\s"\'“”‘’]+|[\s"\'“”‘’]+$/u', '', $clean);
}

/**
 * Mengelompokkan data kepanitiaan proposal menjadi hierarki Pelindung, Penasehat, Pembina,
 * Penanggung Jawab, Panitia Pelaksana, serta Seksi-Seksi beserta Koordinator dan Anggota.
 */
function kelompokkan_panitia_proposal(array $panitiaList, array $progja, array $pengesahan, ?PDO $pdo = null): array
{
    $pembinaNama = (isset($pengesahan['pembina']) && strpos($pengesahan['pembina'], '...') === false)
        ? $pengesahan['pembina']
        : 'Soleh Ade Kusuma, S.Pt';

    $penanggungJawab = [
        [
            'nama'    => $pengesahan['ketua_umum'] ?? '........................................',
            'jabatan' => 'Ketua Umum UKM Olahraga',
            'npm'     => $pengesahan['ketua_umum_npm'] ?? '....................',
        ],
    ];
    if (!empty($pengesahan['wakil_ketua_umum']) && strpos($pengesahan['wakil_ketua_umum'], '...') === false) {
        $penanggungJawab[] = [
            'nama'    => $pengesahan['wakil_ketua_umum'],
            'jabatan' => 'Wakil Ketua Umum UKM Olahraga',
            'npm'     => $pengesahan['wakil_ketua_umum_npm'] ?? '....................',
        ];
    }

    $inti = [
        'Ketua Pelaksana'       => null,
        'Wakil Ketua Pelaksana' => null,
        'Sekretaris Pelaksana'  => null,
        'Bendahara Pelaksana'   => null,
    ];
    $seksi = [];

    foreach ($panitiaList as $row) {
        $jabRaw = trim((string)($row['jabatan_panitia'] ?? ''));
        $jabLow = strtolower($jabRaw);
        $entry  = [
            'nama'    => trim((string)($row['nama_lengkap'] ?? '')),
            'npm'     => trim((string)($row['npm'] ?? '')),
            'jabatan' => $jabRaw,
        ];
        if ($entry['nama'] === '') {
            continue;
        }

        if (strpos($jabLow, 'wakil ketua pelaksana') !== false && $inti['Wakil Ketua Pelaksana'] === null) {
            $inti['Wakil Ketua Pelaksana'] = $entry;
            continue;
        }
        if (strpos($jabLow, 'ketua pelaksana') !== false && $inti['Ketua Pelaksana'] === null) {
            $inti['Ketua Pelaksana'] = $entry;
            continue;
        }
        if ((strpos($jabLow, 'sekretaris pelaksana') !== false || strpos($jabLow, 'sekertaris pelaksana') !== false) && $inti['Sekretaris Pelaksana'] === null) {
            $inti['Sekretaris Pelaksana'] = $entry;
            continue;
        }
        if (strpos($jabLow, 'bendahara pelaksana') !== false && $inti['Bendahara Pelaksana'] === null) {
            $inti['Bendahara Pelaksana'] = $entry;
            continue;
        }

        $isKoordinator = (strpos($jabLow, 'koordinator') !== false || strpos($jabLow, 'koor ') === 0 || preg_match('/\bketua\b/', $jabLow));

        $seksiNama = trim((string)preg_replace('/\b(koordinator|koor|ketua|anggota|staff)\b/i', '', $jabRaw));
        $seksiNama = trim((string)preg_replace('/\b(?:sie|seksi)\b/i', '', $seksiNama));
        $seksiNama = trim((string)preg_replace('/\s+/', ' ', $seksiNama), " \t\n\r\0\x0B:-");
        $seksiKey  = $seksiNama !== '' ? ('Seksi ' . $seksiNama) : 'Seksi Pelaksana';

        if (!isset($seksi[$seksiKey])) {
            $seksi[$seksiKey] = [
                'koordinator' => [],
                'anggota'     => [],
            ];
        }
        if ($isKoordinator) {
            $seksi[$seksiKey]['koordinator'][] = $entry;
        } else {
            $seksi[$seksiKey]['anggota'][] = $entry;
        }
    }

    if ($inti['Ketua Pelaksana'] === null) {
        $pjNama = trim((string)($progja['penanggung_jawab'] ?? ''));
        $pjNpm  = '';
        if ($pjNama !== '' && $pdo !== null) {
            try {
                $stNpm = $pdo->prepare("SELECT npm FROM anggota WHERE LOWER(nama_lengkap) LIKE LOWER(:nm) ORDER BY id_anggota ASC LIMIT 1");
                $stNpm->execute([':nm' => '%' . $pjNama . '%']);
                $foundNpm = $stNpm->fetchColumn();
                if ($foundNpm) {
                    $pjNpm = trim((string)$foundNpm);
                }
            } catch (PDOException $e) {
                $pjNpm = '';
            }
        }
        $inti['Ketua Pelaksana'] = [
            'nama'    => $pjNama !== '' ? $pjNama : '........................................',
            'npm'     => $pjNpm !== '' ? $pjNpm : '....................',
            'jabatan' => 'Ketua Pelaksana',
        ];
    }

    if ($inti['Sekretaris Pelaksana'] === null) {
        $inti['Sekretaris Pelaksana'] = [
            'nama'    => (!empty($pengesahan['sekretaris_umum']) && strpos($pengesahan['sekretaris_umum'], '...') === false)
                ? $pengesahan['sekretaris_umum']
                : '........................................',
            'npm'     => $pengesahan['sekretaris_umum_npm'] ?? '....................',
            'jabatan' => 'Sekretaris Pelaksana',
        ];
    }

    if ($inti['Bendahara Pelaksana'] === null) {
        $inti['Bendahara Pelaksana'] = [
            'nama'    => (!empty($pengesahan['bendahara_umum']) && strpos($pengesahan['bendahara_umum'], '...') === false)
                ? $pengesahan['bendahara_umum']
                : '........................................',
            'npm'     => $pengesahan['bendahara_umum_npm'] ?? '....................',
            'jabatan' => 'Bendahara Pelaksana',
        ];
    }

    $panitiaPelaksana = [];
    foreach ($inti as $label => $data) {
        if ($data !== null) {
            $panitiaPelaksana[$label] = $data;
        }
    }

    return [
        'pelindung' => [
            'nama'    => 'Dr. Dwi Puji Hartono, S.Pi., M.Si.',
            'jabatan' => 'Direktur Politeknik Negeri Lampung',
        ],
        'penasehat' => [
            'nama'    => 'Agung Adi Candra, S.K.h., M.Si.',
            'jabatan' => 'Wakil Direktur Bidang Kemahasiswaan Politeknik Negeri Lampung',
            'nip'     => '198110212003121002',
        ],
        'pembina' => [
            'nama'    => $pembinaNama,
            'jabatan' => 'Pembina UKM Olahraga',
            'nip'     => $pengesahan['pembina_nip'] ?? '........................................',
        ],
        'penanggung_jawab'       => $penanggungJawab,
        'panitia_pelaksana'      => $panitiaPelaksana,
        'ketua_pelaksana_meta'   => [
            'nama' => $panitiaPelaksana['Ketua Pelaksana']['nama'],
            'npm'  => $panitiaPelaksana['Ketua Pelaksana']['npm'] !== '' ? $panitiaPelaksana['Ketua Pelaksana']['npm'] : '....................',
        ],
        'bendahara_pelaksana_meta' => [
            'nama' => $panitiaPelaksana['Bendahara Pelaksana']['nama'],
            'npm'  => $panitiaPelaksana['Bendahara Pelaksana']['npm'] !== '' ? $panitiaPelaksana['Bendahara Pelaksana']['npm'] : '....................',
        ],
        'seksi' => $seksi,
    ];
}

/**
 * Menyiapkan konten terstruktur Bab I - Bab III dari data program_kerja & rangkaian kegiatan.
 */
function ekstrak_konten_proposal(array $progja, array $rangkaianList): array
{
    $tglMulai = trim((string)($progja['tanggal_mulai'] ?? ''));
    $tglSelesai = trim((string)($progja['tanggal_selesai'] ?? ''));
    $tahun = preg_match('/^(\d{4})/', $tglMulai, $ym)
        ? $ym[1]
        : (string)($progja['tahun_mulai'] ?? date('Y'));

    $namaProgja  = trim((string)($progja['nama_progja'] ?? 'Kegiatan UKM Olahraga'));
    $temaBersih  = bersihkan_kutip_tema($progja['tema'] ?? '');
    $sasaranTeks = trim((string)($progja['sasaran_peserta'] ?? ''));
    if ($sasaranTeks === '') {
        $sasaranTeks = 'Seluruh Anggota Aktif UKM Olahraga Politeknik Negeri Lampung';
    }

    $tanggalTeks = function_exists('format_tanggal')
        ? format_tanggal($tglMulai, true)
        : $tglMulai;
    if ($tglSelesai !== '' && $tglSelesai !== $tglMulai) {
        $tanggalTeks .= ' s.d. ' . (function_exists('format_tanggal') ? format_tanggal($tglSelesai, true) : $tglSelesai);
    }

    $waktuTeks = '08.00 WIB s.d selesai';
    if (!empty($rangkaianList)) {
        $firstW = trim((string)($rangkaianList[0]['waktu'] ?? ''));
        if ($firstW !== '') {
            if (preg_match('/(\d{1,2}[:.]\d{2})/', $firstW, $wm)) {
                $waktuTeks = $wm[1] . ' WIB s.d selesai';
            } else {
                $waktuTeks = $firstW;
            }
        }
    }

    $deskRaw = trim((string)($progja['deskripsi'] ?? ''));
    $latarParagraphs = [];
    if ($deskRaw !== '') {
        $chunks = preg_split('/\r\n\s*\r\n|\n\s*\n/', $deskRaw);
        if (count($chunks) === 1) {
            $chunks = preg_split('/\r\n|\r|\n/', $deskRaw);
        }
        foreach ($chunks as $p) {
            $p = trim(preg_replace('/\s+/', ' ', (string)$p));
            if ($p !== '') {
                $latarParagraphs[] = $p;
            }
        }
    }
    if (empty($latarParagraphs)) {
        $latarParagraphs = [
            'Pola pendidikan di perguruan tinggi tidak akan berkembang secara optimal tanpa adanya usaha nyata dalam mengembangkan kreativitas, kepemimpinan, dan karakter mahasiswa. Bidang olahraga merupakan ruang pengembangan diri yang dinamis untuk menumbuhkan sportivitas, kesehatan jasmani, serta semangat berprestasi.',
            'Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung bermaksud menyelenggarakan kegiatan "' . $namaProgja . '" sebagai wadah pembinaan organisasi, penguatan solidaritas antaranggota, serta sarana pengembangan potensi mahasiswa di Politeknik Negeri Lampung.',
        ];
    }

    $targetRaw = trim((string)($progja['target_kegiatan'] ?? ''));
    $tujuanItems = [];
    if ($targetRaw !== '') {
        $lines = preg_split('/\r\n|\r|\n/', $targetRaw);
        foreach ($lines as $line) {
            $cleanLine = trim((string)preg_replace('/^\s*(?:\d+[.)]|[-*•])\s*/u', '', trim($line)));
            if ($cleanLine !== '') {
                $tujuanItems[] = $cleanLine;
            }
        }
    }
    if (empty($tujuanItems)) {
        $tujuanItems = [
            'Memberikan motivasi kepada mahasiswa Politeknik Negeri Lampung untuk terus bersemangat dan berprestasi di bidang olahraga.',
            'Meningkatkan hubungan silaturahmi, kekompakan, dan kolaborasi antarsesama anggota UKM Olahraga.',
            'Menumbuhkan sikap sportivitas, disiplin, dan tanggung jawab baik di dalam maupun di luar lapangan.',
            'Meningkatkan kualitas pengelolaan organisasi serta kaderisasi mahasiswa Politeknik Negeri Lampung.',
        ];
    }

    $tahunMulaiPeriode   = trim((string)($progja['tahun_mulai'] ?? $tahun));
    $tahunSelesaiPeriode = trim((string)($progja['tahun_selesai'] ?? ((int)$tahun + 1)));
    $dasarItems = [
        'SK. MENDIKBUD No.155/U/1998 tentang Pedoman Umum Keorganisasian di Perguruan Tinggi.',
        'SK. Direktur Politeknik Negeri Lampung No.35/1999 tentang Pedoman Pelaksanaan Kegiatan Kemahasiswaan di Politeknik Negeri Lampung.',
        'Program Kerja Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung Periode ' . $tahunMulaiPeriode . '/' . $tahunSelesaiPeriode . '.',
        'Hasil Rapat Pengurus Unit Kegiatan Mahasiswa (UKM) Olahraga Politeknik Negeri Lampung.',
    ];

    $ketRaw = trim((string)($progja['keterangan'] ?? ''));
    $bentukParagraphs = [];
    if ($ketRaw !== '') {
        $chunks = preg_split('/\r\n|\r|\n/', $ketRaw);
        foreach ($chunks as $p) {
            $p = trim($p);
            if ($p !== '') {
                $bentukParagraphs[] = $p;
            }
        }
    }
    if (empty($bentukParagraphs)) {
        $temaSentence = $temaBersih !== ''
            ? ' dengan mengusung tema "' . $temaBersih . '"'
            : '';
        $bentukParagraphs = [
            'Bentuk kegiatan ' . $namaProgja . ' UKM Olahraga Politeknik Negeri Lampung ini merupakan program kerja terstruktur untuk mengembangkan sumber daya manusia, efektivitas tata kelola organisasi, serta mempererat silaturahmi dan semangat sportivitas' . $temaSentence . '. Kegiatan ini diikuti oleh ' . $sasaranTeks . '.',
        ];
    }

    return [
        'tahun'                     => $tahun,
        'tema_bersih'               => $temaBersih,
        'tanggal_teks'              => $tanggalTeks,
        'waktu_teks'                => $waktuTeks,
        'latar_belakang_paragraphs' => $latarParagraphs,
        'tujuan_items'              => $tujuanItems,
        'dasar_items'               => $dasarItems,
        'bentuk_kegiatan_paragraphs'=> $bentukParagraphs,
        'sasaran_teks'              => $sasaranTeks,
    ];
}

/**
 * Menghasilkan SVG ornamen header biru bergaris pita kuning-hitam sesuai referensi Proposal KIO I.
 */
function renderProposalBlueHeaderSvg(bool $isCover = false): string
{
    static $hdrSeq = 0;
    $hdrSeq++;
    $patId = 'propHdrPat_' . $hdrSeq;

    if ($isCover) {
        return '<svg class="prop-ornament-svg" viewBox="0 0 794 142" preserveAspectRatio="none" aria-hidden="true">'
            . '<defs>'
            . '<pattern id="' . $patId . '" width="18" height="18" patternUnits="userSpaceOnUse">'
            . '<rect width="18" height="18" fill="#0077cc"/>'
            . '<path d="M9 1 L17 9 L9 17 L1 9 Z" fill="#0084de" fill-opacity="0.45"/>'
            . '</pattern>'
            . '</defs>'
            . '<rect width="794" height="142" fill="url(#' . $patId . ')"/>'
            . '<rect y="136" width="794" height="6" fill="#005fa3"/>'
            . '<rect y="133" width="794" height="3" fill="#fde047"/>'
            . '<polygon points="0,0 56,0 108,52 84,76 30,22 0,52" fill="#fde047" stroke="#0f172a" stroke-width="2.5" stroke-linejoin="miter"/>'
            . '<polygon points="44,14 68,38 44,62 20,38" fill="#0077cc" stroke="#0f172a" stroke-width="2"/>'
            . '<polygon points="724,0 794,0 794,72 752,30" fill="#fde047" stroke="#0f172a" stroke-width="2.5" stroke-linejoin="miter"/>'
            . '<polygon points="754,10 778,34 754,58 730,34" fill="#0077cc" stroke="#0f172a" stroke-width="2"/>'
            . '</svg>';
    }

    return '<svg class="prop-ornament-svg" viewBox="0 0 794 56" preserveAspectRatio="none" aria-hidden="true">'
        . '<defs>'
        . '<pattern id="' . $patId . '" width="14" height="14" patternUnits="userSpaceOnUse">'
        . '<rect width="14" height="14" fill="#0077cc"/>'
        . '<path d="M7 1 L13 7 L7 13 L1 7 Z" fill="#0084de" fill-opacity="0.45"/>'
        . '</pattern>'
        . '</defs>'
        . '<rect width="794" height="56" fill="url(#' . $patId . ')"/>'
        . '<polygon points="0,0 44,0 20,51 0,51" fill="#005fa3" opacity="0.7"/>'
        . '<polygon points="750,0 794,0 794,51 774,51" fill="#005fa3" opacity="0.7"/>'
        . '<rect y="51.5" width="794" height="3.5" fill="#fde047"/>'
        . '<line x1="0" y1="51.5" x2="794" y2="51.5" stroke="#0f172a" stroke-width="1"/>'
        . '</svg>';
}

/**
 * Menghasilkan SVG ornamen footer biru dengan pita geometris kuning-hitam di sisi kiri & garis aksen rapi tanpa bertabrakan teks.
 */
function renderProposalBlueFooterSvg(): string
{
    static $ftrSeq = 0;
    $ftrSeq++;
    $patId = 'propFtrPat_' . $ftrSeq;

    return '<svg class="prop-ornament-svg" viewBox="0 0 794 83" preserveAspectRatio="none" aria-hidden="true">'
        . '<defs>'
        . '<pattern id="' . $patId . '" width="16" height="16" patternUnits="userSpaceOnUse">'
        . '<rect width="16" height="16" fill="#0077cc"/>'
        . '<path d="M8 1 L15 8 L8 15 L1 8 Z" fill="#0084de" fill-opacity="0.45"/>'
        . '</pattern>'
        . '</defs>'
        . '<rect width="794" height="83" fill="url(#' . $patId . ')"/>'
        . '<rect width="794" height="2" fill="#005fa3"/>'
        . '<polygon points="0,18 46,0 118,72 86,83 42,39 0,78" fill="#fde047" stroke="#0f172a" stroke-width="2.2" stroke-linejoin="miter"/>'
        . '<polygon points="48,26 70,48 48,70 26,48" fill="#0077cc" stroke="#0f172a" stroke-width="1.8"/>'
        . '<rect x="108" y="72" width="686" height="6" fill="#fde047" stroke="#0f172a" stroke-width="1.2"/>'
        . '</svg>';
}
