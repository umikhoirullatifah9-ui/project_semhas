<?php
/**
 * Helper Ketentuan Resmi SPT (Pasal 4 SANKSI ANGGOTA)
 * UKM Olahraga Politeknik Negeri Lampung
 */

/**
 * Daftar ketentuan resmi Pasal 4 SANKSI ANGGOTA.
 */
function daftar_ketentuan_spt(): array
{
    return [
        1 => [
            'level' => 1,
            'judul' => 'SPT 1',
            'poin'  => [
                '1a' => 'Apabila anggota tidak mengikuti maksimal 2 program kerja (tanpa keterangan) yang tersusun dalam satu periode kepemimpinan.',
                '1b' => 'Apabila anggota tidak menjalankan regulasi latihan sebanyak 5 kali (akumulasi) tanpa keterangan selama setengah periode kepemimpinan.',
            ],
        ],
        2 => [
            'level' => 2,
            'judul' => 'SPT 2',
            'poin'  => [
                '2a' => 'Apabila anggota tidak mengikuti maksimal 3 program kerja (tanpa keterangan) yang tersusun dalam satu periode kepemimpinan.',
                '2b' => 'Apabila anggota tidak menjalankan regulasi latihan sebanyak 7 kali (akumulasi) tanpa keterangan selama setengah periode kepemimpinan.',
            ],
        ],
        3 => [
            'level' => 3,
            'judul' => 'SPT 3 / Pemecatan',
            'poin'  => [
                '3a' => 'Apabila anggota tidak mengikuti maksimal 4 program kerja (tanpa keterangan) yang tersusun dalam satu periode kepemimpinan.',
                '3b' => 'Apabila anggota tidak menjalankan regulasi latihan sebanyak 10 kali (akumulasi) tanpa keterangan selama setengah periode kepemimpinan.',
                '3c' => 'Melakukan kesalahan fatal dan melanggar Anggaran Dasar (AD) / Anggaran Rumah Tangga (ART) UKM Olahraga Politeknik Negeri Lampung.',
            ],
        ],
    ];
}

/**
 * Opsi cepat dasar pelanggaran Pasal 4 untuk formulir penetapan/edit SPT.
 */
function opsi_alasan_spt_pasal4(): array
{
    return [
        '1a' => ['spt' => 1, 'label' => 'Pasal 4 (1a) — Tidak mengikuti 2 Program Kerja tanpa keterangan (Alpa)'],
        '1b' => ['spt' => 1, 'label' => 'Pasal 4 (1b) — Tidak menjalankan regulasi latihan 5 kali tanpa keterangan (Alpa)'],
        '2a' => ['spt' => 2, 'label' => 'Pasal 4 (2a) — Tidak mengikuti 3 Program Kerja tanpa keterangan (Alpa)'],
        '2b' => ['spt' => 2, 'label' => 'Pasal 4 (2b) — Tidak menjalankan regulasi latihan 7 kali tanpa keterangan (Alpa)'],
        '3a' => ['spt' => 3, 'label' => 'Pasal 4 (3a) — Tidak mengikuti 4 Program Kerja tanpa keterangan (Alpa)'],
        '3b' => ['spt' => 3, 'label' => 'Pasal 4 (3b) — Tidak menjalankan regulasi latihan 10 kali tanpa keterangan (Alpa)'],
        '3c' => ['spt' => 3, 'label' => 'Pasal 4 (3c) — Melakukan kesalahan fatal dan melanggar AD/ART UKM Olahraga Polinela'],
    ];
}

/**
 * Mengembalikan label teks tingkat SPT.
 */
function label_spt(?int $spt): string
{
    if ($spt === 1) {
        return 'SPT 1';
    }
    if ($spt === 2) {
        return 'SPT 2';
    }
    if ($spt === 3) {
        return 'SPT 3 / Pemecatan';
    }
    return 'Bebas SPT';
}

/**
 * Mengembalikan class & inline style badge konsisten untuk tingkat SPT.
 */
function badge_spt_attrs(?int $spt): array
{
    if ($spt === 1) {
        return [
            'class' => 'badge-warning',
            'style' => '',
            'label' => 'SPT 1',
        ];
    }
    if ($spt === 2) {
        return [
            'class' => 'badge-warning',
            'style' => 'background:rgba(249,115,22,0.18);color:#fb923c;border:1px solid rgba(249,115,22,0.45);',
            'label' => 'SPT 2',
        ];
    }
    if ($spt === 3) {
        return [
            'class' => 'badge-danger',
            'style' => '',
            'label' => 'SPT 3 / Pemecatan',
        ];
    }
    return [
        'class' => 'badge-success',
        'style' => '',
        'label' => 'Bebas SPT',
    ];
}

/**
 * Mengevaluasi rekomendasi sanksi SPT berdasarkan ketentuan Pasal 4:
 * - SPT 3 / Pemecatan: alpa_proker >= 4 OR alpa_latihan >= 10 OR kesalahan_fatal
 * - SPT 2: alpa_proker >= 3 OR alpa_latihan >= 7
 * - SPT 1: alpa_proker >= 2 OR alpa_latihan >= 5
 * - Bebas SPT (0): di bawah seluruh ambang
 */
function evaluasi_rekomendasi_spt(int $alpaProker, int $alpaLatihan, bool $kesalahanFatal = false): array
{
    $alpaProker  = max(0, $alpaProker);
    $alpaLatihan = max(0, $alpaLatihan);

    $level = 0;
    $alasanList = [];

    if ($kesalahanFatal || $alpaProker >= 4 || $alpaLatihan >= 10) {
        $level = 3;
        if ($alpaProker >= 4) {
            $alasanList[] = "Pasal 4 (3a): Tidak mengikuti {$alpaProker} program kerja tanpa keterangan (batas maks 4)";
        }
        if ($alpaLatihan >= 10) {
            $alasanList[] = "Pasal 4 (3b): Akumulasi tidak mengikuti latihan rutin {$alpaLatihan} kali tanpa keterangan (batas 10 kali)";
        }
        if ($kesalahanFatal) {
            $alasanList[] = 'Pasal 4 (3c): Melakukan kesalahan fatal dan melanggar AD/ART UKM Olahraga Polinela';
        }
    } elseif ($alpaProker >= 3 || $alpaLatihan >= 7) {
        $level = 2;
        if ($alpaProker >= 3) {
            $alasanList[] = "Pasal 4 (2a): Tidak mengikuti {$alpaProker} program kerja tanpa keterangan (batas maks 3)";
        }
        if ($alpaLatihan >= 7) {
            $alasanList[] = "Pasal 4 (2b): Akumulasi tidak mengikuti latihan rutin {$alpaLatihan} kali tanpa keterangan (batas 7 kali)";
        }
    } elseif ($alpaProker >= 2 || $alpaLatihan >= 5) {
        $level = 1;
        if ($alpaProker >= 2) {
            $alasanList[] = "Pasal 4 (1a): Tidak mengikuti {$alpaProker} program kerja tanpa keterangan (batas maks 2)";
        }
        if ($alpaLatihan >= 5) {
            $alasanList[] = "Pasal 4 (1b): Akumulasi tidak mengikuti latihan rutin {$alpaLatihan} kali tanpa keterangan (batas 5 kali)";
        }
    }

    return [
        'level'          => $level,
        'label'          => label_spt($level > 0 ? $level : null),
        'alasan_list'    => $alasanList,
        'alasan_ringkas' => implode('; ', $alasanList),
    ];
}

/**
 * Menentukan rentang tanggal setengah periode kepemimpinan untuk akumulasi Alpa Latihan Rutin.
 */
function rentang_setengah_periode_spt(string $mode = '6bulan', ?int $tahun = null): array
{
    $th = $tahun ?: (int)date('Y');
    $mode = strtolower(trim($mode));

    if ($mode === 'paruh1') {
        return [
            'mode'  => 'paruh1',
            'start' => sprintf('%04d-01-01', $th),
            'end'   => sprintf('%04d-06-30', $th),
            'label' => "Setengah Periode Paruh 1 (Jan–Jun {$th})",
        ];
    }
    if ($mode === 'paruh2') {
        return [
            'mode'  => 'paruh2',
            'start' => sprintf('%04d-07-01', $th),
            'end'   => sprintf('%04d-12-31', $th),
            'label' => "Setengah Periode Paruh 2 (Jul–Des {$th})",
        ];
    }
    if ($mode === 'penuh') {
        return [
            'mode'  => 'penuh',
            'start' => sprintf('%04d-01-01', $th),
            'end'   => sprintf('%04d-12-31', $th),
            'label' => "Satu Tahun Penuh ({$th})",
        ];
    }

    $today = date('Y-m-d');
    $sixMonthsAgo = date('Y-m-d', strtotime('-6 months'));
    return [
        'mode'  => '6bulan',
        'start' => $sixMonthsAgo,
        'end'   => $today,
        'label' => '6 Bulan Terakhir (' . format_tanggal($sixMonthsAgo) . ' s/d ' . format_tanggal($today) . ')',
    ];
}

/**
 * Menghitung jumlah Alpa Program Kerja (1 periode) dan Alpa Latihan Rutin (setengah periode)
 * untuk seluruh anggota aktif (atau 1 anggota tertentu), mengecualikan Pembina.
 */
function hitung_pelanggaran_spt_anggota(
    PDO $pdo,
    ?int $onlyAnggotaId = null,
    string $paruhMode = '6bulan',
    ?int $tahun = null
): array {
    $rentang = rentang_setengah_periode_spt($paruhMode, $tahun);

    $idPeriode = 1;
    try {
        $stPer = $pdo->query("SELECT id_periode FROM periode_kepengurusan WHERE status = 'Aktif' ORDER BY id_periode DESC LIMIT 1");
        if ($stPer) {
            $pid = (int)$stPer->fetchColumn();
            if ($pid > 0) {
                $idPeriode = $pid;
            }
        }
    } catch (PDOException $e) {
        $idPeriode = 1;
    }

    // 1. Hitung Alpa Program Kerja dalam 1 periode aktif
    $prokerMap = [];
    try {
        $sqlPrk = "
            SELECT ab.id_anggota, COUNT(DISTINCT p.id_progja) AS cnt
            FROM absensi ab
            JOIN program_kerja p ON (
                ab.id_progja = p.id_progja
                OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)
            )
            WHERE ab.status_kehadiran = 'Alpa'
              AND p.kategori = 'Program Kerja'
              AND p.id_periode = :id_per
        ";
        $prkParams = [':id_per' => $idPeriode];
        if ($onlyAnggotaId !== null && $onlyAnggotaId > 0) {
            $sqlPrk .= " AND ab.id_anggota = :aid";
            $prkParams[':aid'] = $onlyAnggotaId;
        }
        $sqlPrk .= " GROUP BY ab.id_anggota";
        $stPrk = $pdo->prepare($sqlPrk);
        $stPrk->execute($prkParams);
        foreach ($stPrk->fetchAll() as $r) {
            $prokerMap[(int)$r['id_anggota']] = (int)$r['cnt'];
        }
    } catch (PDOException $e) {
        $prokerMap = [];
    }

    // 2. Hitung Alpa Latihan Rutin dalam rentang setengah periode
    $latMap = [];
    try {
        $sqlLat = "
            SELECT ab.id_anggota, COUNT(DISTINCT ab.id_kegiatan) AS cnt
            FROM absensi ab
            JOIN kegiatan k ON ab.id_kegiatan = k.id_kegiatan
            WHERE ab.status_kehadiran = 'Alpa'
              AND ab.tipe_absensi = 'Latihan Rutin'
              AND k.jenis_kegiatan = 'Latihan Rutin'
              AND k.tanggal BETWEEN :d1 AND :d2
        ";
        $latParams = [':d1' => $rentang['start'], ':d2' => $rentang['end']];
        if ($onlyAnggotaId !== null && $onlyAnggotaId > 0) {
            $sqlLat .= " AND ab.id_anggota = :aid";
            $latParams[':aid'] = $onlyAnggotaId;
        }
        $sqlLat .= " GROUP BY ab.id_anggota";
        $stLat = $pdo->prepare($sqlLat);
        $stLat->execute($latParams);
        foreach ($stLat->fetchAll() as $r) {
            $latMap[(int)$r['id_anggota']] = (int)$r['cnt'];
        }
    } catch (PDOException $e) {
        $latMap = [];
    }

    // 3. Ambil daftar anggota aktif (kecuali Pembina)
    $sqlAgt = "
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.spt, a.no_surat,
               a.alasan_spt, a.tanggal_spt, a.jenis_kelamin, a.sebutan, a.id_divisi, d.nama_divisi
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    ";
    $agtParams = [];
    if ($onlyAnggotaId !== null && $onlyAnggotaId > 0) {
        $sqlAgt .= " AND a.id_anggota = :aid";
        $agtParams[':aid'] = $onlyAnggotaId;
    }
    $sqlAgt .= " ORDER BY a.nama_lengkap ASC";

    $stAgt = $pdo->prepare($sqlAgt);
    $stAgt->execute($agtParams);

    $hasil = [];
    foreach ($stAgt->fetchAll() as $row) {
        $aid  = (int)$row['id_anggota'];
        $aPrk = $prokerMap[$aid] ?? 0;
        $aLat = $latMap[$aid] ?? 0;
        $eval = evaluasi_rekomendasi_spt($aPrk, $aLat);

        $row['alpa_proker']  = $aPrk;
        $row['alpa_latihan'] = $aLat;
        $row['spt_sekarang'] = $row['spt'] !== null ? (int)$row['spt'] : 0;
        $row['rekomendasi']  = $eval;
        $row['perlu_tindak'] = ($eval['level'] > $row['spt_sekarang']);
        $hasil[$aid] = $row;
    }

    return $hasil;
}
