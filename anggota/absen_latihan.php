<?php
/**
 * Halaman Absen Latihan Rutin Mandiri & Riwayat Kehadiran Anggota
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Absen Latihan Rutin';
$activeMenu = 'absen_latihan';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idDivisi = 0;

// Ambil info divisi anggota
if ($idAnggota > 0) {
    $stmtAgt = $pdo->prepare("SELECT id_divisi, nama_lengkap FROM anggota WHERE id_anggota = :id");
    $stmtAgt->execute([':id' => $idAnggota]);
    $agtData = $stmtAgt->fetch();
    $idDivisi = (int)($agtData['id_divisi'] ?? 0);
}

// Proses Presensi Mandiri Latihan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_presensi'])) {
    if (is_pembina_anggota($pdo, $idAnggota)) {
        set_flash('info', 'Jabatan Pembina tidak termasuk dalam pencatatan absensi.');
        header('Location: absen_latihan.php');
        exit;
    }
    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $statusKhd  = in_array($_POST['status_kehadiran'] ?? '', ['Hadir', 'Izin', 'Sakit']) ? $_POST['status_kehadiran'] : 'Hadir';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($idKegiatan > 0 && $idAnggota > 0) {
        // Cek apakah kegiatan benar tipe Latihan Rutin
        $cekKeg = $pdo->prepare("SELECT id_kegiatan, nama_kegiatan FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Latihan Rutin'");
        $cekKeg->execute([':id' => $idKegiatan]);
        $keg = $cekKeg->fetch();

        if ($keg) {
            $stmtAbs = $pdo->prepare("
                INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, keterangan, waktu_absen)
                VALUES (:id_keg, :id_agt, 'Latihan Rutin', :st, :ket, NOW())
                ON DUPLICATE KEY UPDATE 
                    status_kehadiran = VALUES(status_kehadiran),
                    keterangan = VALUES(keterangan),
                    waktu_absen = NOW()
            ");
            $stmtAbs->execute([
                ':id_keg' => $idKegiatan,
                ':id_agt' => $idAnggota,
                ':st'     => $statusKhd,
                ':ket'    => $keterangan !== '' ? $keterangan : 'Presensi mandiri oleh anggota'
            ]);
            set_flash('success', 'Presensi latihan untuk kegiatan "' . htmlspecialchars($keg['nama_kegiatan']) . '" berhasil disimpan!');
        } else {
            set_flash('danger', 'Sesi kegiatan latihan tidak ditemukan.');
        }
    }
    header('Location: absen_latihan.php');
    exit;
}

// Ambil daftar riwayat sesi latihan khusus anggota ini
$riwayatLatihan = [];
$totalSesiLatihan = 0;
$totalHadir = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;

if ($idAnggota > 0) {
    // Ambil semua sesi latihan rutin (khusus divisi anggota atau latihan umum)
    $stmtSesi = $pdo->prepare("
        SELECT k.*, d.nama_divisi, ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
        WHERE k.jenis_kegiatan = 'Latihan Rutin'
          AND (k.id_divisi = :id_div OR k.id_divisi IS NULL OR :id_div2 = 0)
        ORDER BY k.tanggal DESC, k.id_kegiatan DESC
    ");
    $stmtSesi->execute([
        ':id_agt'  => $idAnggota,
        ':id_div'  => $idDivisi,
        ':id_div2' => $idDivisi
    ]);
    $riwayatLatihan = $stmtSesi->fetchAll();

    $totalSesiLatihan = count($riwayatLatihan);
    foreach ($riwayatLatihan as $rw) {
        $st = $rw['status_kehadiran'] ?? '';
        if ($st === 'Hadir') $totalHadir++;
        elseif ($st === 'Izin') $totalIzin++;
        elseif ($st === 'Sakit') $totalSakit++;
        elseif ($st === 'Alpa') $totalAlpa++;
    }
}

$persenKehadiran = $totalSesiLatihan > 0 ? round(($totalHadir / $totalSesiLatihan) * 100, 1) : 0;

// Cari apakah ada sesi latihan aktif / hari ini yang bisa diabsen
$today = date('Y-m-d');
$sesiHariIni = array_filter($riwayatLatihan, function($item) use ($today) {
    return $item['tanggal'] === $today || $item['status_kegiatan'] === 'Mendatang' || empty($item['status_kehadiran']);
});

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Absen Latihan Rutin</h2>
        <p>Catatan kehadiran dan presensi mandiri khusus sesi latihan rutin cabang olahraga Anda.</p>
    </div>
    <div class="action-btns">
        <a href="absen_latihan.php" class="btn btn-primary"><i class="fa-solid fa-person-running"></i> Absen Latihan</a>
        <a href="absen_proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Beralih ke Absen Proker</a>
    </div>
</div>

<!-- Kartu Statistik Kehadiran Latihan Rutin -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Sesi Latihan</span>
            <span class="stat-value"><?= $totalSesiLatihan ?></span>
            <span class="stat-desc">Sesi latihan divisi Anda</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Hadir Latihan</span>
            <span class="stat-value" style="color:#10b981;"><?= $totalHadir ?></span>
            <span class="stat-desc">Kehadiran fisik tercatat</span>
        </div>
        <div class="stat-icon stat-icon-green">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin &amp; Sakit</span>
            <span class="stat-value" style="color:#f59e0b;"><?= $totalIzin + $totalSakit ?></span>
            <span class="stat-desc">Izin: <?= $totalIzin ?> &bull; Sakit: <?= $totalSakit ?></span>
        </div>
        <div class="stat-icon stat-icon-yellow">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Persentase Kehadiran</span>
            <span class="stat-value" style="color:#38bdf8;"><?= $persenKehadiran ?>%</span>
            <span class="stat-desc">Tingkat disiplin latihan</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-chart-pie"></i>
        </div>
    </div>
</div>

<!-- Modal / Form Presensi Sesi Latihan Cepat -->
<?php if (!empty($sesiHariIni)): ?>
    <?php $sesiTersedia = reset($sesiHariIni); ?>
    <div class="card" style="margin-bottom:24px;border:1px solid rgba(56,189,248,0.3);background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
        <div class="card-body" style="padding:22px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:16px;">
                <div>
                    <span class="badge badge-primary" style="font-size:11px;padding:3px 8px;margin-bottom:6px;display:inline-block;">Sesi Latihan Tersedia</span>
                    <h3 style="margin:0;font-size:17px;color:#f8fafc;"><?= e($sesiTersedia['nama_kegiatan']) ?></h3>
                    <p style="margin:4px 0 0;font-size:12.5px;color:#94a3b8;">
                        <i class="fa-solid fa-calendar"></i> <?= format_tanggal($sesiTersedia['tanggal'], true) ?> &bull; 
                        <i class="fa-solid fa-clock"></i> <?= substr($sesiTersedia['waktu_mulai'], 0, 5) ?> - <?= substr($sesiTersedia['waktu_selesai'], 0, 5) ?> WIB &bull; 
                        <i class="fa-solid fa-location-dot"></i> <?= e($sesiTersedia['lokasi']) ?>
                    </p>
                </div>
                <div>
                    <?php if (!empty($sesiTersedia['status_kehadiran'])): ?>
                        <span class="badge <?= $sesiTersedia['status_kehadiran'] === 'Hadir' ? 'badge-success' : 'badge-warning' ?>" style="font-size:13px;padding:6px 14px;">
                            Status Anda: <?= e($sesiTersedia['status_kehadiran']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <form method="POST" action="" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                <input type="hidden" name="action_presensi" value="1">
                <input type="hidden" name="id_kegiatan" value="<?= (int)$sesiTersedia['id_kegiatan'] ?>">
                
                <div style="flex:1;min-width:180px;">
                    <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Pilih Status Kehadiran</label>
                    <select name="status_kehadiran" class="form-control" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                        <option value="Hadir" <?= ($sesiTersedia['status_kehadiran'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir di Lapangan</option>
                        <option value="Izin" <?= ($sesiTersedia['status_kehadiran'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin (Ada Keperluan)</option>
                        <option value="Sakit" <?= ($sesiTersedia['status_kehadiran'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                    </select>
                </div>

                <div style="flex:2;min-width:240px;">
                    <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Keterangan Tambahan (Opsional)</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Mengikuti sesi pemanasan dan drill" value="<?= e($sesiTersedia['ket_absen'] ?? '') ?>" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                </div>

                <div>
                    <button type="submit" class="btn btn-primary" style="height:42px;">
                        <i class="fa-solid fa-check"></i> Simpan Presensi Latihan
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Tabel Riwayat Kehadiran Khusus Latihan Rutin -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title"><i class="fa-solid fa-list-check" style="color:#38bdf8;margin-right:8px;"></i> Rekap Presensi Latihan Rutin Saya</h3>
        <span style="font-size:12px;color:#94a3b8;">Total: <?= $totalSesiLatihan ?> Sesi</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Tanggal Sesi</th>
                    <th>Nama Sesi Latihan</th>
                    <th>Cabang Olahraga</th>
                    <th>Lokasi</th>
                    <th>Status Presensi</th>
                    <th>Waktu &amp; Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatLatihan)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                            Belum ada agenda sesi latihan rutin yang tercatat untuk cabang olahraga Anda.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatLatihan as $idx => $rw): ?>
                        <?php
                            $status = $rw['status_kehadiran'] ?? 'Belum Hadir';
                            $badgeClass = 'badge-secondary';
                            if ($status === 'Hadir') $badgeClass = 'badge-success';
                            elseif ($status === 'Izin') $badgeClass = 'badge-warning';
                            elseif ($status === 'Sakit') $badgeClass = 'badge-info';
                            elseif ($status === 'Alpa') $badgeClass = 'badge-danger';
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <div style="font-weight:600;color:#f8fafc;"><?= format_tanggal($rw['tanggal'], true) ?></div>
                                <div style="font-size:11.5px;color:#94a3b8;"><?= substr($rw['waktu_mulai'], 0, 5) ?> - <?= substr($rw['waktu_selesai'], 0, 5) ?> WIB</div>
                            </td>
                            <td>
                                <strong style="color:#f8fafc;"><?= e($rw['nama_kegiatan']) ?></strong>
                                <div style="font-size:11.5px;color:#38bdf8;"><?= e($rw['kode_kegiatan']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-outline" style="font-size:11px;"><?= e($rw['nama_divisi'] ?? 'Umum') ?></span>
                            </td>
                            <td style="color:#cbd5e1;"><?= e($rw['lokasi']) ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>" style="padding:4px 10px;font-size:12px;">
                                    <?= e($status) ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:#cbd5e1;">
                                <?php if (!empty($rw['waktu_absen'])): ?>
                                    <div style="color:#64748b;font-size:11px;"><i class="fa-regular fa-clock"></i> Diabsen: <?= substr($rw['waktu_absen'], 11, 5) ?> WIB</div>
                                <?php endif; ?>
                                <div><?= e($rw['ket_absen'] ?: '-') ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
