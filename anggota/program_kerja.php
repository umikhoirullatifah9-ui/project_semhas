<?php
/**
 * Halaman Program Kerja Kepengurusan Angkatan 2024 (Portal Anggota)
 * Menampilkan daftar seluruh program kerja kepengurusan periode Angkatan 2024,
 * jadwal pelaksanaan, target kegiatan, status, serta rekap kehadiran & kontribusi pribadi anggota.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once dirname(__DIR__) . '/includes/progja_mode_helper.php';

$pm = resolve_progja_mode($PROKER_MODE ?? null);
$pageTitle  = $pm['is_agenda'] ? 'Agenda UKM Olahraga' : 'Program Kerja Angkatan 2024';
$activeMenu = $pm['active_menu'];

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);

// Ambil Periode Kepengurusan Angkatan 2024
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan WHERE angkatan = '2024' ORDER BY id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
$idPeriode = (int)($periodeAktif['id_periode'] ?? 1);

// Filter
$statusFilter = trim($_GET['status'] ?? '');
$keyword      = trim($_GET['q'] ?? '');

$where = ["p.id_periode = :id_periode", "p.kategori = :kategori"];
$params = [':id_periode' => $idPeriode, ':kategori' => $pm['kategori']];

if ($statusFilter !== '') {
    $where[] = "p.status = :status";
    $params[':status'] = $statusFilter;
}
if ($keyword !== '') {
    $where[] = "(p.nama_progja LIKE :kw1 OR p.kode_progja LIKE :kw2 OR p.penanggung_jawab LIKE :kw3 OR p.lokasi LIKE :kw4 OR COALESCE(p.sumber_dana, '') LIKE :kw5 OR COALESCE(p.sasaran_peserta, '') LIKE :kw6 OR COALESCE(p.tema, '') LIKE :kw7)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
    $params[':kw4'] = "%{$keyword}%";
    $params[':kw5'] = "%{$keyword}%";
    $params[':kw6'] = "%{$keyword}%";
    $params[':kw7'] = "%{$keyword}%";
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Ambil Daftar Program Kerja beserta status absensi anggota login
$stmtList = $pdo->prepare("
    SELECT p.*, d.nama_divisi,
           ab.status_kehadiran AS my_status_kehadiran,
           ab.keterangan AS my_keterangan,
           ab.waktu_absen AS my_waktu_absen
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN absensi ab ON ab.id_anggota = :id_agt
        AND (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan))
    {$whereSql}
    ORDER BY p.tanggal_mulai ASC, p.id_progja ASC
");
$params[':id_agt'] = $idAnggota;
$stmtList->execute($params);
$prokerList = $stmtList->fetchAll();

// Ambil Susunan Kepanitiaan per Program Kerja
$panitiaByProgja = [];
$myPanitiaRole   = [];
if (!empty($prokerList)) {
    try {
        $progjaIds = array_map(function ($r) { return (int)$r['id_progja']; }, $prokerList);
        $inList    = implode(',', array_unique(array_filter($progjaIds)));
        if ($inList !== '') {
            $stPanAll = $pdo->query("
                SELECT pk.id_progja, pk.id_anggota, pk.jabatan_panitia, a.nama_lengkap, d.nama_divisi
                FROM progja_kepanitiaan pk
                JOIN anggota a ON pk.id_anggota = a.id_anggota
                LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
                WHERE pk.id_progja IN ({$inList})
                ORDER BY pk.urutan ASC, pk.jabatan_panitia ASC, a.nama_lengkap ASC
            ");
            if ($stPanAll) {
                foreach ($stPanAll->fetchAll() as $panRow) {
                    $pid = (int)$panRow['id_progja'];
                    $panitiaByProgja[$pid][] = $panRow;
                    if ((int)$panRow['id_anggota'] === $idAnggota) {
                        $myPanitiaRole[$pid] = $panRow['jabatan_panitia'];
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $panitiaByProgja = [];
    }
}

// Ambil Rangkaian Kegiatan (Rundown Acara) per Program Kerja
$rangkaianByProgja = [];
if (!empty($prokerList)) {
    try {
        $progjaIdsRk = array_map(function ($r) { return (int)$r['id_progja']; }, $prokerList);
        $inListRk    = implode(',', array_unique(array_filter($progjaIdsRk)));
        if ($inListRk !== '') {
            $stRkAll = $pdo->query("
                SELECT id_progja, hari_tanggal, tempat, waktu, acara, keterangan
                FROM progja_rangkaian_kegiatan
                WHERE id_progja IN ({$inListRk})
                ORDER BY urutan ASC, id_rangkaian ASC
            ");
            if ($stRkAll) {
                foreach ($stRkAll->fetchAll() as $rkRow) {
                    $rangkaianByProgja[(int)$rkRow['id_progja']][] = $rkRow;
                }
            }
        }
    } catch (PDOException $e) {
        $rangkaianByProgja = [];
    }
}

// Hitung Statistik Kontribusi Pribadi Anggota Login
$stmtStat = $pdo->prepare("
    SELECT
        COUNT(DISTINCT p.id_progja) AS total_proker_evaluasi,
        SUM(CASE WHEN ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS my_hadir,
        SUM(CASE WHEN ab.status_kehadiran = 'Izin'  THEN 1 ELSE 0 END) AS my_izin,
        SUM(CASE WHEN ab.status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS my_sakit,
        SUM(CASE WHEN ab.status_kehadiran = 'Alpa'  THEN 1 ELSE 0 END) AS my_alpa
    FROM program_kerja p
    LEFT JOIN absensi ab ON ab.id_anggota = :id_agt
        AND (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan))
    WHERE p.id_periode = :id_per AND p.kategori = :kategori AND p.status IN ('Sedang Terlaksana', 'Terlaksana')
");
$stmtStat->execute([':id_agt' => $idAnggota, ':id_per' => $idPeriode, ':kategori' => $pm['kategori']]);
$myStats = $stmtStat->fetch() ?: ['total_proker_evaluasi' => 0, 'my_hadir' => 0, 'my_izin' => 0, 'my_sakit' => 0, 'my_alpa' => 0];

$totalEvaluasi = (int)$myStats['total_proker_evaluasi'];
$myHadir = (int)$myStats['my_hadir'];
$myPersen = $totalEvaluasi > 0 ? round(($myHadir / $totalEvaluasi) * 100, 1) : 0;

if ($totalEvaluasi === 0) {
    $myKategori = 'Belum Ada Kegiatan';
    $myKatBadge = 'badge-secondary';
} elseif ($myPersen >= 80) {
    $myKategori = 'Sangat Aktif';
    $myKatBadge = 'badge-success';
} elseif ($myPersen >= 60) {
    $myKategori = 'Aktif';
    $myKatBadge = 'badge-primary';
} elseif ($myPersen > 0 || ((int)$myStats['my_izin'] + (int)$myStats['my_sakit'] > 0)) {
    $myKategori = 'Kurang Aktif';
    $myKatBadge = 'badge-warning';
} else {
    $myKategori = 'Tidak Hadir';
    $myKatBadge = 'badge-danger';
}

include dirname(__DIR__) . '/includes/header.php';
?>

<!-- Banner Program Kerja Kepengurusan Angkatan 2024 -->
<div class="card" style="margin-bottom:24px;background:linear-gradient(135deg, #0f172a 0%, #172554 60%, #1e3a8a 100%);color:#ffffff;border:1px solid rgba(59,130,246,0.25);">
    <div class="card-body" style="padding:24px 28px;">
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <div style="width:54px;height:54px;border-radius:12px;background:rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,0.16);flex-shrink:0;">
                <img src="<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png" alt="Logo UKM" style="width:40px;height:40px;object-fit:contain;">
            </div>
            <div>
                <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.9px;color:#93c5fd;font-weight:700;"><?= $pm['is_agenda'] ? 'Agenda Non-Proker (Sparing, Undangan &amp; Event)' : 'Kepengurusan UKM Olahraga Polinela' ?></div>
                <h2 style="color:#ffffff;margin:2px 0 6px;font-size:21px;"><?= $pm['is_agenda'] ? 'Agenda Kegiatan UKM Olahraga' : e($periodeAktif['nama_periode'] ?? 'Program Kerja Angkatan 2024') ?></h2>
                <div style="font-size:13px;color:#cbd5e1;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span>Periode Angkatan: <strong>2024 (2026/2027)</strong></span>
                    <span style="color:rgba(255,255,255,0.35);">&bull;</span>
                    <span>Status: <strong>Aktif Berjalan</strong></span>
                    <span style="color:rgba(255,255,255,0.35);">&bull;</span>
                    <span class="badge badge-primary" style="padding:3px 10px;font-size:11.5px;">
                        <i class="fa-solid fa-chart-line"></i> Tingkat Keaktifan Anda: <?= $myKategori ?> (<?= $myPersen ?>%)
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kartu Statistik Kontribusi Pribadi Saya -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total <?= e($pm['label']) ?></span>
            <span class="stat-value"><?= count($prokerList) ?></span>
            <span class="stat-desc"><?= $totalEvaluasi ?> <?= e($pm['label_lower']) ?> telah/sedang berjalan</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Kehadiran Saya (Hadir)</span>
            <span class="stat-value" style="color:#34d399;"><?= $myHadir ?></span>
            <span class="stat-desc"><?= $myPersen ?>% dari <?= e($pm['label_lower']) ?> berjalan</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin &amp; Sakit Saya</span>
            <span class="stat-value" style="color:#fbbf24;"><?= (int)$myStats['my_izin'] + (int)$myStats['my_sakit'] ?></span>
            <span class="stat-desc">Izin: <?= (int)$myStats['my_izin'] ?> &bull; Sakit: <?= (int)$myStats['my_sakit'] ?></span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Status Keaktifan Saya</span>
            <span class="stat-value" style="font-size:18px;margin-top:4px;">
                <span class="badge <?= $myKatBadge ?>" style="font-size:13px;padding:6px 12px;"><?= $myKategori ?></span>
            </span>
            <span class="stat-desc">Berdasarkan arsip absensi resmi</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-award"></i>
        </div>
    </div>
</div>

<!-- Filter Program Kerja / Agenda -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <form method="GET" action="<?= $pm['is_agenda'] ? 'agenda.php' : 'program_kerja.php' ?>" class="filter-bar" style="margin-bottom:0;">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari <?= e($pm['label']) ?></label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Nama <?= e($pm['label_lower']) ?>, lokasi, PJ, atau sumber dana..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="status">Status Pelaksanaan</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua Status --</option>
                    <option value="Belum Terlaksana" <?= $statusFilter === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                    <option value="Sedang Terlaksana" <?= $statusFilter === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana</option>
                    <option value="Terlaksana" <?= $statusFilter === 'Terlaksana' ? 'selected' : '' ?>>Terlaksana (Selesai)</option>
                </select>
            </div>

            <div class="action-btns" style="align-self:flex-end;">
                <button type="submit" class="btn btn-navy">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
                <a href="<?= $pm['is_agenda'] ? 'agenda.php' : 'program_kerja.php' ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Program Kerja / Agenda -->
<div class="card" style="padding:0;">
    <div class="card-header" style="padding:20px 24px;margin-bottom:0;">
        <div>
            <h3 class="card-title">Daftar <?= e($pm['label']) ?> UKM Olahraga</h3>
            <p class="card-subtitle">Jadwal resmi, penanggung jawab, target pelaksanaan, dan status kehadiran Anda.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:48px;text-align:center;">No</th>
                    <th><?= e($pm['label']) ?> &amp; Target</th>
                    <th>Sasaran Peserta, PJ &amp; Dana</th>
                    <th>Jadwal Pelaksanaan</th>
                    <th>Lokasi</th>
                    <th>Status <?= e($pm['label']) ?></th>
                    <th>Status Kehadiran Saya</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prokerList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:36px;color:#94a3b8;">
                            Tidak ada <?= e($pm['label_lower']) ?> yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prokerList as $i => $pk): ?>
                        <?php
                        $stPrk = $pk['status'];
                        $badgePrk = 'badge-secondary';
                        if ($stPrk === 'Belum Terlaksana') $badgePrk = 'badge-warning';
                        elseif ($stPrk === 'Sedang Terlaksana') $badgePrk = 'badge-primary';
                        elseif ($stPrk === 'Terlaksana') $badgePrk = 'badge-success';

                        $mySt = $pk['my_status_kehadiran'];
                        ?>
                        <tr>
                            <td style="text-align:center;color:#94a3b8;font-weight:600;"><?= $i + 1 ?></td>
                            <td style="min-width:240px;">
                                <div style="font-size:11px;font-family:monospace;background:rgba(37,99,235,0.15);color:#60a5fa;border:1px solid rgba(59,130,246,0.3);padding:2px 8px;border-radius:5px;display:inline-block;font-weight:600;margin-bottom:5px;">
                                    <?= e($pk['kode_progja']) ?>
                                </div>
                                <div style="font-weight:700;color:#f8fafc;font-size:14px;">
                                    <?= e($pk['nama_progja']) ?>
                                </div>
                                <?php if (!empty($pk['tema'])): ?>
                                    <div style="font-size:12px;color:#93c5fd;font-style:italic;margin-top:3px;">
                                        Tema: &ldquo;<?= e($pk['tema']) ?>&rdquo;
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($pk['target_kegiatan'])): ?>
                                    <div style="font-size:12px;color:#94a3b8;margin-top:4px;display:flex;align-items:flex-start;gap:6px;">
                                        <i class="fa-solid fa-bullseye" style="color:#64748b;font-size:11px;margin-top:3px;"></i>
                                        <span><?= e($pk['target_kegiatan']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= !empty($pk['sasaran_peserta']) ? e($pk['sasaran_peserta']) : 'Semua Anggota Aktif' ?></span>
                                <div style="font-size:12px;color:#cbd5e1;margin-top:4px;">
                                    PJ: <strong><?= e($pk['penanggung_jawab']) ?></strong>
                                </div>
                                <?php if (!empty($pk['sumber_dana'])): ?>
                                    <div style="font-size:11.5px;color:#fbbf24;margin-top:2px;">
                                        Dana: <?= e($pk['sumber_dana']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ((int)($pk['anggaran_biaya'] ?? 0) > 0): ?>
                                    <div style="font-size:11.5px;color:#34d399;font-weight:600;margin-top:2px;">
                                        Anggaran: <?= e(format_rupiah($pk['anggaran_biaya'])) ?>
                                    </div>
                                <?php endif; ?>
                                <?php
                                $pidCur = (int)$pk['id_progja'];
                                $panItems = $panitiaByProgja[$pidCur] ?? [];
                                ?>
                                <?php if (!empty($myPanitiaRole[$pidCur])): ?>
                                    <div style="margin-top:4px;">
                                        <span class="badge badge-primary" style="font-size:11px;">Panitia Anda: <?= e($myPanitiaRole[$pidCur]) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($panItems)): ?>
                                    <details style="margin-top:5px;font-size:11.5px;color:#cbd5e1;">
                                        <summary style="cursor:pointer;color:#38bdf8;font-weight:600;">Susunan Panitia (<?= count($panItems) ?> orang)</summary>
                                        <ul style="margin:6px 0 0;padding-left:16px;line-height:1.45;">
                                            <?php foreach ($panItems as $pi): ?>
                                                <li><strong><?= e($pi['jabatan_panitia']) ?>:</strong> <?= e($pi['nama_lengkap']) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php endif; ?>
                                <?php $rkItemsAng = $rangkaianByProgja[$pidCur] ?? []; ?>
                                <?php if (!empty($rkItemsAng)): ?>
                                    <details style="margin-top:5px;font-size:11.5px;color:#cbd5e1;">
                                        <summary style="cursor:pointer;color:#c4b5fd;font-weight:600;">Rangkaian Kegiatan (<?= count($rkItemsAng) ?> agenda)</summary>
                                        <div style="margin-top:6px;overflow-x:auto;">
                                            <table style="width:100%;border-collapse:collapse;font-size:11px;background:rgba(15,23,42,0.55);">
                                                <thead>
                                                    <tr>
                                                        <th style="border:1px solid rgba(148,163,184,0.25);padding:4px 6px;color:#cbd5e1;">Hari/Tgl</th>
                                                        <th style="border:1px solid rgba(148,163,184,0.25);padding:4px 6px;color:#cbd5e1;">Tempat</th>
                                                        <th style="border:1px solid rgba(148,163,184,0.25);padding:4px 6px;color:#cbd5e1;">Waktu</th>
                                                        <th style="border:1px solid rgba(148,163,184,0.25);padding:4px 6px;color:#cbd5e1;">Acara</th>
                                                        <th style="border:1px solid rgba(148,163,184,0.25);padding:4px 6px;color:#cbd5e1;">Ket</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($rkItemsAng as $rka): ?>
                                                        <tr>
                                                            <td style="border:1px solid rgba(148,163,184,0.2);padding:4px 6px;vertical-align:top;"><?= e($rka['hari_tanggal'] ?: '-') ?></td>
                                                            <td style="border:1px solid rgba(148,163,184,0.2);padding:4px 6px;vertical-align:top;"><?= e($rka['tempat'] ?: '-') ?></td>
                                                            <td style="border:1px solid rgba(148,163,184,0.2);padding:4px 6px;vertical-align:top;white-space:nowrap;color:#38bdf8;"><?= e($rka['waktu'] ?: '-') ?></td>
                                                            <td style="border:1px solid rgba(148,163,184,0.2);padding:4px 6px;vertical-align:top;"><?= format_acara_rangkaian_html($rka['acara']) ?></td>
                                                            <td style="border:1px solid rgba(148,163,184,0.2);padding:4px 6px;vertical-align:top;"><?= e(($rka['keterangan'] ?? '') !== '' ? $rka['keterangan'] : '-') ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:13px;color:#f1f5f9;">
                                    <?= format_tanggal($pk['tanggal_mulai']) ?>
                                </div>
                                <?php if ($pk['tanggal_selesai'] !== $pk['tanggal_mulai']): ?>
                                    <div style="font-size:11.5px;color:#94a3b8;margin-top:2px;">
                                        s/d <?= format_tanggal($pk['tanggal_selesai']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size:13px;color:#cbd5e1;display:inline-flex;align-items:center;gap:6px;">
                                    <i class="fa-solid fa-location-dot" style="color:#64748b;font-size:12px;"></i>
                                    <span><?= e($pk['lokasi']) ?></span>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $badgePrk ?>">
                                    <?= e($stPrk) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($mySt === 'Hadir'): ?>
                                    <span class="badge badge-success" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-check"></i> Anda Hadir
                                    </span>
                                    <?php if (!empty($pk['my_keterangan'])): ?>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">
                                            Tugas: <?= e($pk['my_keterangan']) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php elseif ($mySt === 'Izin'): ?>
                                    <span class="badge badge-warning" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-envelope"></i> Izin
                                    </span>
                                <?php elseif ($mySt === 'Sakit'): ?>
                                    <span class="badge badge-info" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-notes-medical"></i> Sakit
                                    </span>
                                <?php elseif ($mySt === 'Alpa'): ?>
                                    <span class="badge badge-danger" style="font-size:12px;padding:4px 10px;">
                                        <i class="fa-solid fa-xmark"></i> Alpa
                                    </span>
                                <?php else: ?>
                                    <?php if ($stPrk === 'Belum Terlaksana'): ?>
                                        <span style="font-size:12px;color:#64748b;display:inline-flex;align-items:center;gap:5px;">
                                            <i class="fa-solid fa-clock"></i> Belum Berlangsung
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Belum Tercatat</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
