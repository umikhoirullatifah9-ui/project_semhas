<?php
/**
 * Helper Bersama Data Bagan Struktur Kepengurusan UKM Olahraga
 * Digunakan oleh portal beranda (index.php) dan halaman cetak resmi (admin/jabatan/cetak_struktur.php).
 */

/**
 * Format baris nama pemegang jabatan secara aman (escaped HTML).
 */
function formatNamaPemegangHtml(?string $raw): string
{
    $raw = trim((string)$raw);
    if ($raw === '') {
        return '<span class="empty-holder">-</span>';
    }
    $lines = array_filter(array_map('trim', explode("\n", $raw)), static fn($v) => $v !== '');
    return implode('<br>', array_map(static fn($line) => e($line), $lines));
}

/**
 * Mengambil seluruh data periode, jabatan, dan pemetaan slot bagan organisasi.
 */
function ambilDataBaganStruktur(PDO $pdo, int $reqPeriodeId = 0): array
{
    try {
        $periodeList = $pdo->query("
            SELECT * FROM periode_kepengurusan
            ORDER BY (status = 'Aktif') DESC, tahun_mulai DESC, id_periode DESC
        ")->fetchAll();
    } catch (PDOException $e) {
        $periodeList = [];
    }

    $selectedPeriode = null;
    if ($reqPeriodeId > 0) {
        foreach ($periodeList as $perItem) {
            if ((int)$perItem['id_periode'] === $reqPeriodeId) {
                $selectedPeriode = $perItem;
                break;
            }
        }
    }
    if (!$selectedPeriode && !empty($periodeList)) {
        foreach ($periodeList as $perItem) {
            if ($perItem['status'] === 'Aktif') {
                $selectedPeriode = $perItem;
                break;
            }
        }
        if (!$selectedPeriode) {
            $selectedPeriode = $periodeList[0];
        }
    }
    $selectedPeriodeId = (int)($selectedPeriode['id_periode'] ?? 0);

    try {
        $pdo->exec("SET SESSION group_concat_max_len = 8192");
        $stJab = $pdo->prepare("
            SELECT j.*,
                   COUNT(s.id_anggota) AS total_anggota,
                   GROUP_CONCAT(a.nama_lengkap ORDER BY a.nama_lengkap ASC SEPARATOR '\n') AS pemegang
            FROM jabatan j
            LEFT JOIN struktur_jabatan_periode s
                ON j.id_jabatan = s.id_jabatan AND s.id_periode = :id_per
            LEFT JOIN anggota a ON s.id_anggota = a.id_anggota
            GROUP BY j.id_jabatan
            ORDER BY j.level_urutan ASC, j.id_jabatan ASC
        ");
        $stJab->execute([':id_per' => $selectedPeriodeId]);
        $jabatanRows = $stJab->fetchAll();
    } catch (PDOException $e) {
        $jabatanRows = [];
    }

    $slots = [
        'pembina'          => ['title' => 'Pembina', 'pemegang' => ''],
        'ketua_umum'       => ['title' => 'Ketua Umum', 'pemegang' => ''],
        'wakil_ketua'      => ['title' => 'Wakil Ketua Umum', 'pemegang' => ''],
        'sekretaris_umum'  => ['title' => 'Sekretaris Umum', 'pemegang' => ''],
        'staff_sekretaris' => ['title' => 'Staff Kesekretariatan', 'pemegang' => ''],
        'bendahara_umum'   => ['title' => 'Bendahara Umum', 'pemegang' => ''],
        'staff_bendahara'  => ['title' => 'Staff Bendahara', 'pemegang' => ''],
        'dept_sarpras'     => ['title' => 'Departemen Sarana & Prasarana', 'pemegang' => ''],
        'dept_pembinaan'   => ['title' => 'Departemen Pembinaan', 'pemegang' => ''],
        'kapuslitbang'     => ['title' => 'Kapuslitbang', 'pemegang' => ''],
        'dept_kompetisi'   => ['title' => 'Departemen Kompetisi', 'pemegang' => ''],
        'dept_kominfo'     => ['title' => 'Departemen Kominfo', 'pemegang' => ''],
        'anggota_aktif'    => ['title' => 'Anggota Aktif UKM Olahraga', 'total' => 0],
    ];

    $kadivDefaultOrder = [
        'badminton'  => ['title' => 'Kadiv Badminton', 'pemegang' => ''],
        'futsal'     => ['title' => 'Kadiv Futsal', 'pemegang' => ''],
        'catur'      => ['title' => 'Kadiv Catur', 'pemegang' => ''],
        'tenis meja' => ['title' => 'Kadiv Tenis meja', 'pemegang' => ''],
        'basket'     => ['title' => 'Kadiv Basket', 'pemegang' => ''],
        'voli'       => ['title' => 'Kadiv Voli', 'pemegang' => ''],
    ];
    $kadivExtra  = [];
    $customRoles = [];

    foreach ($jabatanRows as $row) {
        $namaRaw = trim((string)$row['nama_jabatan']);
        $lower   = strtolower($namaRaw);
        $pem     = (string)($row['pemegang'] ?? '');
        $cnt     = (int)($row['total_anggota'] ?? 0);

        if (strpos($lower, 'pembina') !== false && strpos($lower, 'departemen') === false) {
            $slots['pembina'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'wakil') !== false && strpos($lower, 'ketua') !== false) {
            $slots['wakil_ketua'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'ketua umum') !== false) {
            $slots['ketua_umum'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'sekretaris') !== false || strpos($lower, 'sekertaris') !== false) {
            if (strpos($lower, 'staff') !== false) {
                $slots['staff_sekretaris'] = ['title' => $namaRaw, 'pemegang' => $pem];
            } else {
                $slots['sekretaris_umum'] = ['title' => $namaRaw, 'pemegang' => $pem];
            }
        } elseif (strpos($lower, 'kesekretariatan') !== false || strpos($lower, 'kesektariatan') !== false) {
            $slots['staff_sekretaris'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'bendahara') !== false) {
            if (strpos($lower, 'staff') !== false) {
                $slots['staff_bendahara'] = ['title' => $namaRaw, 'pemegang' => $pem];
            } else {
                $slots['bendahara_umum'] = ['title' => $namaRaw, 'pemegang' => $pem];
            }
        } elseif (strpos($lower, 'kapuslitbang') !== false) {
            $slots['kapuslitbang'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'sarana') !== false || strpos($lower, 'prasarana') !== false) {
            $slots['dept_sarpras'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'departemen pembinaan') !== false || strpos($lower, 'pembinaan') !== false) {
            $slots['dept_pembinaan'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'kompetisi') !== false) {
            $slots['dept_kompetisi'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'kominfo') !== false) {
            $slots['dept_kominfo'] = ['title' => $namaRaw, 'pemegang' => $pem];
        } elseif (strpos($lower, 'kadiv') !== false || strpos($lower, 'kepala divisi') !== false) {
            $matched = false;
            foreach ($kadivDefaultOrder as $key => $def) {
                if (strpos($lower, $key) !== false) {
                    $kadivDefaultOrder[$key] = ['title' => $namaRaw, 'pemegang' => $pem];
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $kadivExtra[] = ['title' => $namaRaw, 'pemegang' => $pem];
            }
        } elseif (strpos($lower, 'anggota aktif') !== false) {
            $slots['anggota_aktif'] = ['title' => 'Anggota Aktif UKM Olahraga', 'total' => $cnt];
        } elseif ($cnt > 0) {
            $customRoles[] = ['title' => $namaRaw, 'pemegang' => $pem];
        }
    }

    $kadivList  = array_merge(array_values($kadivDefaultOrder), $kadivExtra);
    $halfKadiv  = (int)ceil(count($kadivList) / 2);
    $kadivLeft  = array_slice($kadivList, 0, $halfKadiv);
    $kadivRight = array_slice($kadivList, $halfKadiv);

    return [
        'periodeList'       => $periodeList,
        'selectedPeriode'   => $selectedPeriode,
        'selectedPeriodeId' => $selectedPeriodeId,
        'slots'             => $slots,
        'kadivList'         => $kadivList,
        'kadivLeft'         => $kadivLeft,
        'kadivRight'        => $kadivRight,
        'customRoles'       => $customRoles,
    ];
}
