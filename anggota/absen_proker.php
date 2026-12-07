<?php
/**
 * Halaman Absen Program Kerja & Riwayat Kontribusi Organisasi Anggota
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once dirname(__DIR__) . '/includes/progja_mode_helper.php';

$pm = resolve_progja_mode($_REQUEST['mode'] ?? null);
$pageTitle  = 'Absen ' . $pm['label'];
$activeMenu = 'absen_proker';
$modeQuery  = $pm['is_agenda'] ? '?mode=agenda' : '';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);

// Ambil periode kepengurusan aktif
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan WHERE status = 'Aktif' ORDER BY id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
$idPeriode = (int)($periodeAktif['id_periode'] ?? 1);

// Proses Presensi Mandiri Proker / Agenda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_presensi_proker'])) {
    verify_csrf();
    if (is_pembina_anggota($pdo, $idAnggota)) {
        set_flash('info', 'Jabatan Pembina tidak termasuk dalam pencatatan absensi.');
        header('Location: absen_proker.php' . $modeQuery);
        exit;
    }
    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $idProgja   = (int)($_POST['id_progja'] ?? 0);
    $statusKhd  = in_array($_POST['status_kehadiran'] ?? '', ['Hadir', 'Izin', 'Sakit']) ? $_POST['status_kehadiran'] : 'Hadir';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($idKegiatan > 0 && $idAnggota > 0) {
        $stmtAbs = $pdo->prepare("
            INSERT INTO absensi (id_kegiatan, id_progja, id_anggota, tipe_absensi, status_kehadiran, keterangan, waktu_absen)
            VALUES (:id_keg, :id_prj, :id_agt, :tipe_abs, :st, :ket, NOW())
            ON DUPLICATE KEY UPDATE 
                tipe_absensi     = VALUES(tipe_absensi),
                status_kehadiran = VALUES(status_kehadiran),
                keterangan       = VALUES(keterangan),
                id_progja        = VALUES(id_progja),
                waktu_absen      = NOW()
        ");
        $stmtAbs->execute([
            ':id_keg'   => $idKegiatan,
            ':id_prj'   => $idProgja > 0 ? $idProgja : null,
            ':id_agt'   => $idAnggota,
            ':tipe_abs' => $pm['tipe_absensi'],
            ':st'       => $statusKhd,
            ':ket'      => $keterangan !== '' ? $keterangan : ('Presensi mandiri kegiatan ' . $pm['label_lower'])
        ]);
        set_flash('success', 'Presensi ' . $pm['label_lower'] . ' berhasil dicatat!');
    }
    header('Location: absen_proker.php' . $modeQuery);
    exit;
}

// Ambil seluruh program kerja / agenda kepengurusan periode aktif beserta status absensi anggota ini
$stmtProker = $pdo->prepare("
    SELECT p.*, d.nama_divisi, k.id_kegiatan, k.status_kegiatan,
           ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN kegiatan k ON p.id_kegiatan = k.id_kegiatan OR (k.jenis_kegiatan = :jenis_keg AND k.nama_kegiatan LIKE CONCAT('%', p.nama_progja, '%'))
    LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
    WHERE p.id_periode = :id_per AND p.kategori = :kategori
    ORDER BY p.tanggal_mulai DESC, p.id_progja DESC
");
$stmtProker->execute([
    ':jenis_keg' => $pm['jenis_keg'],
    ':id_agt'    => $idAnggota,
    ':id_per'    => $idPeriode,
    ':kategori'  => $pm['kategori']
]);
$prokerList = $stmtProker->fetchAll();

// Hitung statistik kontribusi anggota
$totalProker = count($prokerList);
$totalHadir = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;
$prokerBerjalan = 0;

foreach ($prokerList as $pk) {
    if ($pk['status'] === 'Sedang Terlaksana' || $pk['status'] === 'Terlaksana') {
        $prokerBerjalan++;
    }
    $st = $pk['status_kehadiran'] ?? '';
    if ($st === 'Hadir') $totalHadir++;
    elseif ($st === 'Izin') $totalIzin++;
    elseif ($st === 'Sakit') $totalSakit++;
    elseif ($st === 'Alpa') $totalAlpa++;
}

$persenKeaktifan = $totalProker > 0 ? round(($totalHadir / $totalProker) * 100, 1) : 0;
$kategoriKeaktifan = 'Belum Ada Data';
$badgeKeaktifan = 'badge-secondary';

if ($persenKeaktifan >= 80) {
    $kategoriKeaktifan = 'Sangat Aktif';
    $badgeKeaktifan = 'badge-success';
} elseif ($persenKeaktifan >= 60) {
    $kategoriKeaktifan = 'Aktif';
    $badgeKeaktifan = 'badge-primary';
} elseif ($persenKeaktifan >= 40) {
    $kategoriKeaktifan = 'Cukup Aktif';
    $badgeKeaktifan = 'badge-info';
} elseif ($totalProker > 0) {
    $kategoriKeaktifan = 'Kurang Aktif';
    $badgeKeaktifan = 'badge-warning';
}

// Proker yang sedang dibuka / bisa diabsen
$prokerAktif = array_filter($prokerList, function($item) {
    return $item['status'] === 'Sedang Terlaksana' || ($item['status'] === 'Belum Terlaksana' && !empty($item['id_kegiatan']));
});

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Absen <?= e($pm['label']) ?></h2>
        <p>Catatan kehadiran dan evaluasi kontribusi Anda pada <?= e($pm['label']) ?> UKM Olahraga.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="absen_latihan.php" class="btn btn-outline"><i class="fa-solid fa-person-running"></i> Absensi Latihan Rutin</a>
        <a href="absen_kumpulan.php" class="btn btn-outline"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="absen_proker.php" class="btn <?= !$pm['is_agenda'] ? 'btn-primary' : 'btn-outline' ?>"><i class="fa-solid fa-clipboard-check"></i> Absen Program Kerja</a>
        <a href="absen_proker.php?mode=agenda" class="btn <?= $pm['is_agenda'] ? 'btn-primary' : 'btn-outline' ?>"><i class="fa-solid fa-calendar-check"></i> Absen Agenda</a>
    </div>
</div>

<!-- Banner Evaluasi Keaktifan Organisasi -->
<div class="card" style="margin-bottom:24px;background:linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);color:#ffffff;border:1px solid rgba(59,130,246,0.3);">
    <div class="card-body" style="padding:22px 26px;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
            <div>
                <span class="badge badge-primary" style="font-size:11px;padding:3px 8px;margin-bottom:6px;display:inline-block;">Evaluasi Kepengurusan UKM</span>
                <h3 style="color:#ffffff;margin:0 0 4px;font-size:19px;">Kepengurusan Periode Angkatan 2024 (2026/2027)</h3>
                <p style="margin:0;font-size:13px;color:#cbd5e1;">
                    Tingkat Keaktifan Anda: <strong style="color:#38bdf8;"><?= $kategoriKeaktifan ?></strong> (<?= $persenKeaktifan ?>% dari seluruh agenda proker)
                </p>
            </div>
            <div>
                <span class="badge <?= $badgeKeaktifan ?>" style="font-size:14px;padding:8px 16px;">
                    <i class="fa-solid fa-award"></i> <?= $kategoriKeaktifan ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Kartu Statistik Kontribusi Proker -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Agenda Proker</span>
            <span class="stat-value"><?= $totalProker ?></span>
            <span class="stat-desc"><?= $prokerBerjalan ?> proker telah/sedang berjalan</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Kehadiran Proker (Hadir)</span>
            <span class="stat-value" style="color:#10b981;"><?= $totalHadir ?></span>
            <span class="stat-desc">Partisipasi aktif kepanitiaan</span>
        </div>
        <div class="stat-icon stat-icon-green">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin &amp; Sakit Proker</span>
            <span class="stat-value" style="color:#f59e0b;"><?= $totalIzin + $totalSakit ?></span>
            <span class="stat-desc">Izin: <?= $totalIzin ?> &bull; Sakit: <?= $totalSakit ?></span>
        </div>
        <div class="stat-icon stat-icon-yellow">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Status Keaktifan</span>
            <span class="stat-value" style="color:#38bdf8;font-size:20px;"><?= $kategoriKeaktifan ?></span>
            <span class="stat-desc">Berdasarkan rekap absensi</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-medal"></i>
        </div>
    </div>
</div>

<!-- Form Presensi Mandiri Proker Sedang Berjalan (Jika Ada) -->
<?php if (!empty($prokerAktif)): ?>
    <?php $prokerSaatIni = reset($prokerAktif); ?>
    <?php if (!empty($prokerSaatIni['id_kegiatan'])): ?>
        <div class="card" style="margin-bottom:24px;border:1px solid rgba(16,185,129,0.3);background:linear-gradient(135deg, #064e3b 0%, #0f172a 100%);">
            <div class="card-body" style="padding:22px;">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
                    <div>
                        <span class="badge badge-success" style="font-size:11px;padding:3px 8px;margin-bottom:6px;display:inline-block;">Proker Sedang Berlangsung</span>
                        <h3 style="margin:0;font-size:17px;color:#f8fafc;"><?= e($prokerSaatIni['nama_progja']) ?></h3>
                        <p style="margin:4px 0 0;font-size:12.5px;color:#cbd5e1;">
                            <i class="fa-solid fa-location-dot"></i> <?= e($prokerSaatIni['lokasi']) ?> &bull; 
                            <i class="fa-solid fa-calendar"></i> <?= format_tanggal($prokerSaatIni['tanggal_mulai']) ?> s/d <?= format_tanggal($prokerSaatIni['tanggal_selesai']) ?>
                        </p>
                    </div>
                    <?php if (!empty($prokerSaatIni['status_kehadiran'])): ?>
                        <span class="badge <?= $prokerSaatIni['status_kehadiran'] === 'Hadir' ? 'badge-success' : 'badge-warning' ?>" style="font-size:13px;padding:6px 14px;">
                            Kehadiran Anda: <?= e($prokerSaatIni['status_kehadiran']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <form method="POST" action="absen_proker.php<?= $modeQuery ?>" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_presensi_proker" value="1">
                    <input type="hidden" name="mode" value="<?= e($pm['mode']) ?>">
                    <input type="hidden" name="id_kegiatan" value="<?= (int)$prokerSaatIni['id_kegiatan'] ?>">
                    <input type="hidden" name="id_progja" value="<?= (int)$prokerSaatIni['id_progja'] ?>">
                    
                    <div style="flex:1;min-width:180px;">
                        <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Status Partisipasi</label>
                        <select name="status_kehadiran" class="form-control" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                            <option value="Hadir" <?= ($prokerSaatIni['status_kehadiran'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir / Panitia Bertugas</option>
                            <option value="Izin" <?= ($prokerSaatIni['status_kehadiran'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin Resmi</option>
                            <option value="Sakit" <?= ($prokerSaatIni['status_kehadiran'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                        </select>
                    </div>

                    <div style="flex:2;min-width:240px;">
                        <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Peran / Keterangan Kontribusi</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Panitia Sie Perlengkapan &amp; Dokumentasi" value="<?= e($prokerSaatIni['ket_absen'] ?? '') ?>" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" style="height:42px;">
                            <i class="fa-solid fa-check"></i> Simpan Presensi Proker
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Tabel Rekapitulasi Presensi Program Kerja -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title"><i class="fa-solid fa-tasks" style="color:#38bdf8;margin-right:8px;"></i> Daftar Presensi &amp; Rekap Partisipasi <?= e($pm['label']) ?> Saya</h3>
        <span style="font-size:12px;color:#94a3b8;">Total: <?= $totalProker ?> <?= e($pm['label']) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Kode &amp; Nama Program Kerja</th>
                    <th>Divisi Pelaksana</th>
                    <th>Jadwal Pelaksanaan</th>
                    <th>Status Proker</th>
                    <th>Presensi Saya</th>
                    <th>Peran / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prokerList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                            Belum ada program kerja yang terdaftar pada kepengurusan periode ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($prokerList as $idx => $pk): ?>
                        <?php
                            $statusAbsen = $pk['status_kehadiran'] ?? 'Belum Hadir';
                            $badgeAbsenClass = 'badge-secondary';
                            if ($statusAbsen === 'Hadir') $badgeAbsenClass = 'badge-success';
                            elseif ($statusAbsen === 'Izin') $badgeAbsenClass = 'badge-warning';
                            elseif ($statusAbsen === 'Sakit') $badgeAbsenClass = 'badge-info';
                            elseif ($statusAbsen === 'Alpa') $badgeAbsenClass = 'badge-danger';

                            $badgeProker = 'badge-warning';
                            if ($pk['status'] === 'Terlaksana') $badgeProker = 'badge-success';
                            elseif ($pk['status'] === 'Sedang Terlaksana') $badgeProker = 'badge-primary';
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong style="color:#f8fafc;"><?= e($pk['nama_progja']) ?></strong>
                                <div style="font-size:11.5px;color:#38bdf8;"><?= e($pk['kode_progja']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-outline" style="font-size:11px;"><?= e($pk['nama_divisi'] ?? 'Lintas Divisi / Umum') ?></span>
                            </td>
                            <td>
                                <div style="font-weight:600;color:#f8fafc;"><?= format_tanggal($pk['tanggal_mulai']) ?></div>
                                <div style="font-size:11.5px;color:#94a3b8;">s/d <?= format_tanggal($pk['tanggal_selesai']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $badgeProker ?>" style="padding:4px 8px;font-size:11px;">
                                    <?= e($pk['status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $badgeAbsenClass ?>" style="padding:4px 10px;font-size:12px;">
                                    <?= e($statusAbsen) ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:#cbd5e1;">
                                <?php if (!empty($pk['waktu_absen'])): ?>
                                    <div style="color:#64748b;font-size:11px;"><i class="fa-regular fa-clock"></i> Tercatat: <?= substr($pk['waktu_absen'], 11, 5) ?> WIB</div>
                                <?php endif; ?>
                                <div><?= e($pk['ket_absen'] ?: '-') ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
