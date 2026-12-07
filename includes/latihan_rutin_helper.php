<?php
/**
 * Helper Jadwal & Absensi Latihan Rutin Otomatis per Divisi
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

/**
 * Daftar hari ISO-8601 (1 = Senin .. 7 = Minggu).
 */
function daftar_hari_latihan(): array
{
    return [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];
}

/**
 * Daftar bulan dalam Bahasa Indonesia (1..12).
 */
function daftar_bulan_indonesia(): array
{
    return [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
}

/**
 * Menormalkan string jam menjadi format TIME MySQL (HH:MM:SS).
 */
function normalisasi_jam_latihan(?string $jamRaw, string $fallback = '16:00:00'): string
{
    $jam = trim((string)$jamRaw);
    if ($jam === '') {
        return $fallback;
    }
    if (preg_match('/^(\d{1,2})[:.](\d{2})(?::(\d{2}))?$/', $jam, $m)) {
        $h = max(0, min(23, (int)$m[1]));
        $i = max(0, min(59, (int)$m[2]));
        $s = isset($m[3]) ? max(0, min(59, (int)$m[3])) : 0;
        return sprintf('%02d:%02d:%02d', $h, $i, $s);
    }
    return $fallback;
}

/**
 * Mengekstrak daftar nomor hari ISO (1..7) dari string hari atau teks jadwal.
 */
function parse_hari_latihan_string(string $text): array
{
    $hariNums = [];
    $trimmed = trim($text);
    if ($trimmed === '') {
        return [];
    }

    // Cek angka ISO yang dipisahkan koma/spasi (misal "2,5")
    if (preg_match('/^[1-7](\s*,\s*[1-7])*$/', $trimmed)) {
        foreach (explode(',', $trimmed) as $p) {
            $num = (int)trim($p);
            if ($num >= 1 && $num <= 7) {
                $hariNums[$num] = $num;
            }
        }
        ksort($hariNums);
        return array_values($hariNums);
    }

    $lower = strtolower($trimmed);
    $map = [
        1 => ['senin'],
        2 => ['selasa'],
        3 => ['rabu'],
        4 => ['kamis'],
        5 => ["jum'at", 'jumat'],
        6 => ['sabtu'],
        7 => ['minggu', 'ahad'],
    ];
    foreach ($map as $num => $aliases) {
        foreach ($aliases as $alias) {
            if (strpos($lower, $alias) !== false) {
                $hariNums[$num] = $num;
                break;
            }
        }
    }

    ksort($hariNums);
    return array_values($hariNums);
}

/**
 * Menyusun label teks jadwal rutin dari daftar hari dan rentang jam.
 */
function format_jadwal_rutin_string(array $hariNums, string $jamMulai, string $jamSelesai): string
{
    $hariMap = daftar_hari_latihan();
    $names = [];
    foreach ($hariNums as $n) {
        $num = (int)$n;
        if (isset($hariMap[$num])) {
            $names[] = $hariMap[$num];
        }
    }
    $names = array_values(array_unique($names));

    $jamStr = substr(normalisasi_jam_latihan($jamMulai, '16:00:00'), 0, 5)
        . ' - '
        . substr(normalisasi_jam_latihan($jamSelesai, '18:00:00'), 0, 5)
        . ' WIB';

    if (empty($names)) {
        return $jamStr;
    }

    $cnt = count($names);
    if ($cnt === 1) {
        $hariLabel = $names[0];
    } elseif ($cnt === 2) {
        $hariLabel = $names[0] . ' & ' . $names[1];
    } else {
        $last = array_pop($names);
        $hariLabel = implode(', ', $names) . ' & ' . $last;
    }

    return $hariLabel . ', ' . $jamStr;
}

/**
 * Mem-parsing jadwal rutin divisi (prioritas kolom terstruktur, fallback teks jadwal_rutin).
 */
function parse_jadwal_rutin_divisi(array $divisi): array
{
    $hariMap = daftar_hari_latihan();
    $hariRaw = trim((string)($divisi['hari_latihan'] ?? ''));
    $jadwalText = trim((string)($divisi['jadwal_rutin'] ?? ''));

    $hariNums = [];
    if ($hariRaw !== '') {
        $hariNums = parse_hari_latihan_string($hariRaw);
    }
    if (empty($hariNums) && $jadwalText !== '') {
        $hariNums = parse_hari_latihan_string($jadwalText);
    }

    $hariNames = [];
    foreach ($hariNums as $n) {
        if (isset($hariMap[$n])) {
            $hariNames[] = $hariMap[$n];
        }
    }

    $jamMulaiRaw = trim((string)($divisi['jam_mulai_latihan'] ?? ''));
    $jamSelesaiRaw = trim((string)($divisi['jam_selesai_latihan'] ?? ''));

    $jamMulai = '';
    $jamSelesai = '';

    if ($jamMulaiRaw !== '') {
        $jamMulai = normalisasi_jam_latihan($jamMulaiRaw, '16:00:00');
    }
    if ($jamSelesaiRaw !== '') {
        $jamSelesai = normalisasi_jam_latihan($jamSelesaiRaw, '18:00:00');
    }

    if (($jamMulai === '' || $jamSelesai === '') && $jadwalText !== '') {
        if (preg_match('/(\d{1,2})[:.](\d{2})\s*(?:-|–|—|s\/d|sd|sampai)\s*(\d{1,2})[:.](\d{2})/i', $jadwalText, $m)) {
            if ($jamMulai === '') {
                $jamMulai = sprintf('%02d:%02d:00', max(0, min(23, (int)$m[1])), max(0, min(59, (int)$m[2])));
            }
            if ($jamSelesai === '') {
                $jamSelesai = sprintf('%02d:%02d:00', max(0, min(23, (int)$m[3])), max(0, min(59, (int)$m[4])));
            }
        } elseif (preg_match('/(\d{1,2})[:.](\d{2})/', $jadwalText, $m)) {
            $h1 = max(0, min(23, (int)$m[1]));
            $i1 = max(0, min(59, (int)$m[2]));
            if ($jamMulai === '') {
                $jamMulai = sprintf('%02d:%02d:00', $h1, $i1);
            }
            if ($jamSelesai === '') {
                $h2 = min(23, $h1 + 2);
                $jamSelesai = sprintf('%02d:%02d:00', $h2, $i1);
            }
        }
    }

    if ($jamMulai === '') {
        $jamMulai = '16:00:00';
    }
    if ($jamSelesai === '') {
        $jamSelesai = '18:00:00';
    }
    if ($jamSelesai <= $jamMulai) {
        $mulaiTs = strtotime('2000-01-01 ' . $jamMulai);
        if ($mulaiTs !== false) {
            $jamSelesai = date('H:i:s', min(strtotime('2000-01-01 23:59:00'), $mulaiTs + 7200));
        } else {
            $jamSelesai = '18:00:00';
        }
    }

    $lokasi = trim((string)($divisi['lokasi_latihan'] ?? ''));
    if ($lokasi === '') {
        $lokasi = 'Lapangan / GOR UKM Olahraga Polinela';
    }

    $labelJadwal = !empty($hariNums)
        ? format_jadwal_rutin_string($hariNums, $jamMulai, $jamSelesai)
        : ($jadwalText !== '' ? $jadwalText : 'Belum diatur');

    return [
        'hari_nums'    => $hariNums,
        'hari_names'   => $hariNames,
        'jam_mulai'    => $jamMulai,
        'jam_selesai'  => $jamSelesai,
        'lokasi'       => $lokasi,
        'label_jadwal' => $labelJadwal,
    ];
}

/**
 * Menghasilkan kode kegiatan unik untuk sesi latihan rutin otomatis per divisi & tanggal.
 */
function kode_sesi_latihan_rutin(int $idDivisi, string $tanggal): string
{
    $tglClean = preg_replace('/[^0-9]/', '', $tanggal);
    return 'LTR-' . $idDivisi . '-' . $tglClean;
}

/**
 * Menutup otomatis sesi Latihan Rutin yang masih Berlangsung jika sudah melewati jam selesai.
 */
function auto_tutup_sesi_latihan_lewat_waktu(PDO $pdo, ?string $nowDateTime = null): void
{
    $now = $nowDateTime ?: date('Y-m-d H:i:s');
    try {
        $st = $pdo->prepare("
            UPDATE kegiatan
            SET status_kegiatan = 'Selesai'
            WHERE jenis_kegiatan = 'Latihan Rutin'
              AND status_kegiatan = 'Berlangsung'
              AND CONCAT(tanggal, ' ', waktu_selesai) < :now
        ");
        $st->execute([':now' => $now]);
    } catch (PDOException $e) {
        // Abaikan jika tabel belum siap
    }
}

/**
 * Memastikan record sesi Latihan Rutin tersedia di tabel `kegiatan` saat dibuka atau diabsen.
 */
function ensure_sesi_latihan_rutin(PDO $pdo, array $divisi, string $tanggal, ?string $statusOverride = null): array
{
    $idDivisi = (int)($divisi['id_divisi'] ?? 0);
    $parsed   = parse_jadwal_rutin_divisi($divisi);
    $kode     = kode_sesi_latihan_rutin($idDivisi, $tanggal);

    $stFind = $pdo->prepare("
        SELECT *
        FROM kegiatan
        WHERE jenis_kegiatan = 'Latihan Rutin'
          AND (kode_kegiatan = :kode OR (id_divisi = :div AND tanggal = :tgl))
        ORDER BY (kode_kegiatan = :kode2) DESC, id_kegiatan ASC
        LIMIT 1
    ");
    $stFind->execute([
        ':kode'  => $kode,
        ':div'   => $idDivisi,
        ':tgl'   => $tanggal,
        ':kode2' => $kode,
    ]);
    $existing = $stFind->fetch();

    if ($existing) {
        if ($statusOverride !== null) {
            if ($statusOverride === 'Berlangsung') {
                $stUp = $pdo->prepare("
                    UPDATE kegiatan
                    SET status_kegiatan = :st,
                        waktu_mulai     = :wm,
                        waktu_selesai   = :ws,
                        lokasi          = :lok
                    WHERE id_kegiatan = :id
                ");
                $stUp->execute([
                    ':st'  => $statusOverride,
                    ':wm'  => $parsed['jam_mulai'],
                    ':ws'  => $parsed['jam_selesai'],
                    ':lok' => $parsed['lokasi'],
                    ':id'  => (int)$existing['id_kegiatan'],
                ]);
            } else {
                $stUp = $pdo->prepare("UPDATE kegiatan SET status_kegiatan = :st WHERE id_kegiatan = :id");
                $stUp->execute([
                    ':st' => $statusOverride,
                    ':id' => (int)$existing['id_kegiatan'],
                ]);
            }
            $stRef = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id");
            $stRef->execute([':id' => (int)$existing['id_kegiatan']]);
            return $stRef->fetch() ?: $existing;
        }
        return $existing;
    }

    $namaDivisi = trim((string)($divisi['nama_divisi'] ?? 'UKM Olahraga'));
    $namaKeg    = 'Latihan Rutin ' . $namaDivisi;
    $statusInit = $statusOverride ?? 'Berlangsung';
    $deskripsi  = 'Absensi latihan rutin otomatis (' . $parsed['label_jadwal'] . ')';

    $stIns = $pdo->prepare("
        INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
        VALUES (:kode, :nama, 'Latihan Rutin', :div, :tgl, :wm, :ws, :lok, :desk, :st)
    ");
    $stIns->execute([
        ':kode' => $kode,
        ':nama' => $namaKeg,
        ':div'  => $idDivisi > 0 ? $idDivisi : null,
        ':tgl'  => $tanggal,
        ':wm'   => $parsed['jam_mulai'],
        ':ws'   => $parsed['jam_selesai'],
        ':lok'  => $parsed['lokasi'],
        ':desk' => $deskripsi,
        ':st'   => $statusInit,
    ]);
    $newId = (int)$pdo->lastInsertId();

    $stRef = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id");
    $stRef->execute([':id' => $newId]);
    return $stRef->fetch() ?: [
        'id_kegiatan'     => $newId,
        'kode_kegiatan'   => $kode,
        'nama_kegiatan'   => $namaKeg,
        'jenis_kegiatan'  => 'Latihan Rutin',
        'id_divisi'       => $idDivisi,
        'tanggal'         => $tanggal,
        'waktu_mulai'     => $parsed['jam_mulai'],
        'waktu_selesai'   => $parsed['jam_selesai'],
        'lokasi'          => $parsed['lokasi'],
        'deskripsi'       => $deskripsi,
        'status_kegiatan' => $statusInit,
    ];
}

/**
 * Mengevaluasi status buka/tutup absensi sesi latihan rutin berdasarkan waktu sekarang & status DB.
 */
function evaluasi_status_sesi_latihan(
    string $tanggal,
    string $jamMulai,
    string $jamSelesai,
    ?array $existingKegiatan = null,
    ?string $nowDateTime = null
): array {
    $nowTs   = $nowDateTime !== null ? strtotime($nowDateTime) : time();
    $today   = date('Y-m-d', $nowTs);
    $nowTime = date('H:i:s', $nowTs);

    $jm = normalisasi_jam_latihan($jamMulai, '16:00:00');
    $js = normalisasi_jam_latihan($jamSelesai, '18:00:00');

    $isToday    = ($tanggal === $today);
    $isPast     = ($tanggal < $today) || ($isToday && $nowTime > $js);
    $isInWindow = ($isToday && $nowTime >= $jm && $nowTime <= $js);
    $dbStatus   = $existingKegiatan['status_kegiatan'] ?? null;

    $jmShort = substr($jm, 0, 5);
    $jsShort = substr($js, 0, 5);

    if ($dbStatus === 'Berlangsung' && !$isPast) {
        return [
            'state'             => 'dibuka',
            'label'             => 'Absen Dibuka s/d ' . $jsShort . ' WIB',
            'badge'             => 'badge-success',
            'member_can_attend' => true,
            'can_close'         => true,
            'can_open'          => false,
            'is_today'          => $isToday,
            'is_past'           => $isPast,
            'is_in_window'      => $isInWindow,
        ];
    }

    if ($dbStatus === 'Selesai' || $dbStatus === 'Dibatalkan') {
        return [
            'state'             => 'ditutup',
            'label'             => 'Ditutup / Selesai',
            'badge'             => 'badge-secondary',
            'member_can_attend' => false,
            'can_close'         => false,
            'can_open'          => (!$isPast && $isToday),
            'is_today'          => $isToday,
            'is_past'           => $isPast,
            'is_in_window'      => $isInWindow,
        ];
    }

    if ($isInWindow) {
        return [
            'state'             => 'jadwal_aktif',
            'label'             => 'Jadwal Aktif (s/d ' . $jsShort . ' WIB)',
            'badge'             => 'badge-primary',
            'member_can_attend' => true,
            'can_close'         => false,
            'can_open'          => true,
            'is_today'          => $isToday,
            'is_past'           => $isPast,
            'is_in_window'      => $isInWindow,
        ];
    }

    if ($isPast) {
        return [
            'state'             => 'lewat',
            'label'             => 'Selesai (Lewat Jam ' . $jsShort . ')',
            'badge'             => 'badge-secondary',
            'member_can_attend' => false,
            'can_close'         => false,
            'can_open'          => false,
            'is_today'          => $isToday,
            'is_past'           => $isPast,
            'is_in_window'      => $isInWindow,
        ];
    }

    return [
        'state'             => 'terjadwal',
        'label'             => $isToday ? ('Terjadwal Hari Ini (' . $jmShort . '-' . $jsShort . ')') : 'Terjadwal',
        'badge'             => 'badge-warning',
        'member_can_attend' => false,
        'can_close'         => false,
        'can_open'          => $isToday,
        'is_today'          => $isToday,
        'is_past'           => $isPast,
        'is_in_window'      => $isInWindow,
    ];
}

/**
 * Menghasilkan daftar jadwal latihan rutin otomatis untuk bulan & rentang tanggal tertentu.
 */
function generate_jadwal_latihan_bulanan(
    PDO $pdo,
    int $tahun,
    int $bulan,
    int $filterDivisiId = 0,
    ?string $tglDari = null,
    ?string $tglSampai = null,
    ?string $nowDateTime = null
): array {
    $hariMap = daftar_hari_latihan();
    $startOfMonth = sprintf('%04d-%02d-01', $tahun, $bulan);
    $endOfMonth   = date('Y-m-t', strtotime($startOfMonth));

    $rangeStart = ($tglDari !== null && $tglDari !== '') ? $tglDari : $startOfMonth;
    $rangeEnd   = ($tglSampai !== null && $tglSampai !== '') ? $tglSampai : $endOfMonth;
    if ($rangeEnd < $rangeStart) {
        $rangeEnd = $rangeStart;
    }

    // Ambil daftar divisi
    if ($filterDivisiId > 0) {
        $stDiv = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id ORDER BY id_divisi ASC");
        $stDiv->execute([':id' => $filterDivisiId]);
        $divisiRows = $stDiv->fetchAll();
    } else {
        $divisiRows = $pdo->query("SELECT * FROM divisi ORDER BY id_divisi ASC")->fetchAll();
    }

    $parsedDivisi = [];
    foreach ($divisiRows as $dv) {
        $parsedDivisi[(int)$dv['id_divisi']] = [
            'divisi' => $dv,
            'parsed' => parse_jadwal_rutin_divisi($dv),
        ];
    }

    // Ambil seluruh sesi Latihan Rutin di DB pada rentang tanggal ini beserta hitungan absensi
    $kegSql = "
        SELECT k.*, d.nama_divisi,
               COALESCE(SUM(CASE WHEN ab.id_absensi IS NOT NULL AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS total_tercatat,
               COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Hadir' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_hadir,
               COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Izin' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_izin,
               COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Sakit' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_sakit,
               COALESCE(SUM(CASE WHEN ab.status_kehadiran = 'Alpa' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina' THEN 1 ELSE 0 END), 0) AS jml_alpa
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        LEFT JOIN absensi ab ON ab.id_kegiatan = k.id_kegiatan
        LEFT JOIN anggota ag ON ab.id_anggota = ag.id_anggota
        LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan
        WHERE k.jenis_kegiatan = 'Latihan Rutin'
          AND k.tanggal BETWEEN :d1 AND :d2
    ";
    $kegParams = [':d1' => $rangeStart, ':d2' => $rangeEnd];
    if ($filterDivisiId > 0) {
        $kegSql .= " AND k.id_divisi = :div";
        $kegParams[':div'] = $filterDivisiId;
    }
    $kegSql .= " GROUP BY k.id_kegiatan ORDER BY k.tanggal ASC, k.waktu_mulai ASC";
    $stKeg = $pdo->prepare($kegSql);
    $stKeg->execute($kegParams);
    $kegRows = $stKeg->fetchAll();

    $kegByKey = [];
    $usedKegIds = [];
    foreach ($kegRows as $kr) {
        $kDiv = (int)($kr['id_divisi'] ?? 0);
        $kTgl = (string)$kr['tanggal'];
        $key  = $kDiv . '|' . $kTgl;
        if (!isset($kegByKey[$key])) {
            $kegByKey[$key] = $kr;
        }
    }

    $slots = [];
    $curTs = strtotime($rangeStart);
    $endTs = strtotime($rangeEnd);

    while ($curTs !== false && $curTs <= $endTs) {
        $tglStr  = date('Y-m-d', $curTs);
        $hariIso = (int)date('N', $curTs);
        $hariNm  = $hariMap[$hariIso] ?? '';

        foreach ($parsedDivisi as $idDiv => $info) {
            $p = $info['parsed'];
            if (!in_array($hariIso, $p['hari_nums'], true)) {
                continue;
            }
            $dv = $info['divisi'];
            $key = $idDiv . '|' . $tglStr;
            $existing = $kegByKey[$key] ?? null;
            if ($existing) {
                $usedKegIds[(int)$existing['id_kegiatan']] = true;
            }

            $jamMulai   = $existing ? normalisasi_jam_latihan($existing['waktu_mulai'] ?? '', $p['jam_mulai']) : $p['jam_mulai'];
            $jamSelesai = $existing ? normalisasi_jam_latihan($existing['waktu_selesai'] ?? '', $p['jam_selesai']) : $p['jam_selesai'];
            $lokasi     = ($existing && trim((string)$existing['lokasi']) !== '') ? $existing['lokasi'] : $p['lokasi'];
            $eval       = evaluasi_status_sesi_latihan($tglStr, $jamMulai, $jamSelesai, $existing, $nowDateTime);

            $slots[] = [
                'tanggal'        => $tglStr,
                'hari_iso'       => $hariIso,
                'hari_nama'      => $hariNm,
                'id_divisi'      => $idDiv,
                'nama_divisi'    => $dv['nama_divisi'],
                'kode_divisi'    => $dv['kode_divisi'],
                'nama_sesi'      => $existing ? $existing['nama_kegiatan'] : ('Latihan Rutin ' . $dv['nama_divisi']),
                'jam_mulai'      => $jamMulai,
                'jam_selesai'    => $jamSelesai,
                'lokasi'         => $lokasi,
                'id_kegiatan'    => $existing ? (int)$existing['id_kegiatan'] : 0,
                'existing'       => $existing,
                'eval'           => $eval,
                'total_tercatat' => $existing ? (int)$existing['total_tercatat'] : 0,
                'jml_hadir'      => $existing ? (int)$existing['jml_hadir'] : 0,
                'jml_izin'       => $existing ? (int)$existing['jml_izin'] : 0,
                'jml_sakit'      => $existing ? (int)$existing['jml_sakit'] : 0,
                'jml_alpa'       => $existing ? (int)$existing['jml_alpa'] : 0,
                'is_auto'        => true,
            ];
        }

        $curTs = strtotime('+1 day', $curTs);
    }

    // Sertakan sesi Latihan Rutin historis/tambahan di rentang tanggal yang belum terpasang ke slot otomatis
    foreach ($kegRows as $kr) {
        $idK = (int)$kr['id_kegiatan'];
        if (isset($usedKegIds[$idK])) {
            continue;
        }
        $tglStr  = (string)$kr['tanggal'];
        $hariIso = (int)date('N', strtotime($tglStr));
        $hariNm  = $hariMap[$hariIso] ?? '';
        $jm      = normalisasi_jam_latihan($kr['waktu_mulai'] ?? '', '16:00:00');
        $js      = normalisasi_jam_latihan($kr['waktu_selesai'] ?? '', '18:00:00');
        $eval    = evaluasi_status_sesi_latihan($tglStr, $jm, $js, $kr, $nowDateTime);

        $slots[] = [
            'tanggal'        => $tglStr,
            'hari_iso'       => $hariIso,
            'hari_nama'      => $hariNm,
            'id_divisi'      => (int)($kr['id_divisi'] ?? 0),
            'nama_divisi'    => $kr['nama_divisi'] ?? 'Semua Divisi',
            'kode_divisi'    => '',
            'nama_sesi'      => $kr['nama_kegiatan'],
            'jam_mulai'      => $jm,
            'jam_selesai'    => $js,
            'lokasi'         => $kr['lokasi'] ?: 'Lapangan / GOR UKM Olahraga Polinela',
            'id_kegiatan'    => $idK,
            'existing'       => $kr,
            'eval'           => $eval,
            'total_tercatat' => (int)$kr['total_tercatat'],
            'jml_hadir'      => (int)$kr['jml_hadir'],
            'jml_izin'       => (int)$kr['jml_izin'],
            'jml_sakit'      => (int)$kr['jml_sakit'],
            'jml_alpa'       => (int)$kr['jml_alpa'],
            'is_auto'        => false,
        ];
    }

    usort($slots, function ($a, $b) {
        if ($a['tanggal'] !== $b['tanggal']) {
            return strcmp($a['tanggal'], $b['tanggal']);
        }
        if ($a['jam_mulai'] !== $b['jam_mulai']) {
            return strcmp($a['jam_mulai'], $b['jam_mulai']);
        }
        return strcmp($a['nama_divisi'], $b['nama_divisi']);
    });

    return $slots;
}
