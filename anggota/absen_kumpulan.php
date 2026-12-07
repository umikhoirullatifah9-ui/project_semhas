<?php
/**
 * Halaman Absensi Kumpulan Mandiri & Riwayat Kehadiran Kumpulan Anggota
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once dirname(__DIR__) . '/includes/latihan_rutin_helper.php';

$pageTitle  = 'Absensi Kumpulan';
$activeMenu = 'absen_kumpulan';

$bulanList = daftar_bulan_indonesia();
$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);

$filterBulan = isset($_GET['bulan']) ? max(0, min(12, (int)$_GET['bulan'])) : 0;
$filterTahun = isset($_GET['tahun']) ? max(0, min(2100, (int)$_GET['tahun'])) : (int)date('Y');
$tahunList   = range((int)date('Y') - 2, (int)date('Y') + 2);
if ($filterTahun > 0 && !in_array($filterTahun, $tahunList, true)) {
    $tahunList[] = $filterTahun;
    sort($tahunList);
}

// ============================================================================
// PROSES PRESENSI MANDIRI KUMPULAN
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_presensi_kumpulan'])) {
    verify_csrf();

    $postBulan = max(0, min(12, (int)($_POST['bulan'] ?? $filterBulan)));
    $postTahun = max(0, min(2100, (int)($_POST['tahun'] ?? $filterTahun)));
    $retUrl    = 'absen_kumpulan.php?bulan=' . $postBulan . '&tahun=' . $postTahun;

    if (is_pembina_anggota($pdo, $idAnggota)) {
        set_flash('info', 'Jabatan Pembina tidak termasuk dalam pencatatan absensi.');
        header('Location: ' . $retUrl);
        exit;
    }

    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $statusKhd  = in_array($_POST['status_kehadiran'] ?? '', ['Hadir', 'Izin', 'Sakit'], true) ? $_POST['status_kehadiran'] : 'Hadir';
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));

    if ($idKegiatan > 0 && $idAnggota > 0) {
        $cekK = $pdo->prepare("SELECT id_kegiatan, nama_kegiatan, status_kegiatan FROM kegiatan WHERE id_kegiatan = :id AND jenis_kegiatan = 'Kumpulan'");
        $cekK->execute([':id' => $idKegiatan]);
        $keg = $cekK->fetch();

        if (!$keg) {
            set_flash('danger', 'Agenda kumpulan tidak ditemukan.');
            header('Location: ' . $retUrl);
            exit;
        }
        if ($keg['status_kegiatan'] !== 'Berlangsung') {
            set_flash('warning', 'Absensi kumpulan tersebut sudah ditutup.');
            header('Location: ' . $retUrl);
            exit;
        }

        $stmtAbs = $pdo->prepare("
            INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, keterangan, waktu_absen)
            VALUES (:id_keg, :id_agt, 'Kumpulan', :st, :ket, NOW())
            ON DUPLICATE KEY UPDATE
                tipe_absensi     = 'Kumpulan',
                status_kehadiran = VALUES(status_kehadiran),
                keterangan       = VALUES(keterangan),
                waktu_absen      = NOW()
        ");
        $stmtAbs->execute([
            ':id_keg' => $idKegiatan,
            ':id_agt' => $idAnggota,
            ':st'     => $statusKhd,
            ':ket'    => $keterangan !== '' ? $keterangan : 'Presensi mandiri agenda kumpulan',
        ]);
        set_flash('success', 'Presensi kumpulan berhasil disimpan!');
    }

    header('Location: ' . $retUrl);
    exit;
}

// ============================================================================
// AMBIL AGENDA KUMPULAN SEDANG DIBUKA
// ============================================================================
$kumpulanDibuka = [];
if ($idAnggota > 0) {
    $stOpen = $pdo->prepare("
        SELECT k.*, ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
        FROM kegiatan k
        LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
        WHERE k.jenis_kegiatan = 'Kumpulan'
          AND k.status_kegiatan = 'Berlangsung'
        ORDER BY k.tanggal DESC, k.waktu_mulai DESC, k.id_kegiatan DESC
    ");
    $stOpen->execute([':id_agt' => $idAnggota]);
    $kumpulanDibuka = $stOpen->fetchAll();
}

// ============================================================================
// AMBIL RIWAYAT KUMPULAN SESUAI FILTER BULAN & TAHUN
// ============================================================================
$riwayatKumpulan = [];
$totalKumpulan   = 0;
$totalHadir      = 0;
$totalIzin       = 0;
$totalSakit      = 0;
$totalAlpa       = 0;

if ($idAnggota > 0) {
    $whereRw  = ["k.jenis_kegiatan = 'Kumpulan'"];
    $paramsRw = [':id_agt' => $idAnggota];

    if ($filterBulan > 0) {
        $whereRw[] = "MONTH(k.tanggal) = :bln";
        $paramsRw[':bln'] = $filterBulan;
    }
    if ($filterTahun > 0) {
        $whereRw[] = "YEAR(k.tanggal) = :thn";
        $paramsRw[':thn'] = $filterTahun;
    }

    $stRw = $pdo->prepare("
        SELECT k.*, ab.status_kehadiran, ab.keterangan AS ket_absen, ab.waktu_absen
        FROM kegiatan k
        LEFT JOIN absensi ab ON k.id_kegiatan = ab.id_kegiatan AND ab.id_anggota = :id_agt
        WHERE " . implode(' AND ', $whereRw) . "
        ORDER BY k.tanggal DESC, k.waktu_mulai DESC, k.id_kegiatan DESC
    ");
    $stRw->execute($paramsRw);
    $riwayatKumpulan = $stRw->fetchAll();

    $totalKumpulan = count($riwayatKumpulan);
    foreach ($riwayatKumpulan as $rw) {
        $st = $rw['status_kehadiran'] ?? '';
        if ($st === 'Hadir') $totalHadir++;
        elseif ($st === 'Izin') $totalIzin++;
        elseif ($st === 'Sakit') $totalSakit++;
        elseif ($st === 'Alpa') $totalAlpa++;
    }
}

$persenHadir  = $totalKumpulan > 0 ? round(($totalHadir / $totalKumpulan) * 100, 1) : 0;
$periodeLabel = ($filterBulan > 0 ? ($bulanList[$filterBulan] ?? '') : 'Semua Bulan')
    . ($filterTahun > 0 ? ' ' . $filterTahun : ' (Semua Tahun)');

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Absensi Kumpulan</h2>
        <p>Presensi mandiri dan riwayat kehadiran pada agenda kumpulan atau rapat internal UKM Olahraga.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="absen_latihan.php" class="btn btn-outline"><i class="fa-solid fa-person-running"></i> Absensi Latihan Rutin</a>
        <a href="absen_kumpulan.php" class="btn btn-primary"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="absen_proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Absen Program Kerja</a>
    </div>
</div>

<!-- Kartu Statistik Kumpulan -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Kumpulan (<?= e(trim($periodeLabel)) ?>)</span>
            <span class="stat-value"><?= $totalKumpulan ?></span>
            <span class="stat-desc">Agenda kumpulan tercatat</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-users-rectangle"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Hadir</span>
            <span class="stat-value" style="color:#10b981;"><?= $totalHadir ?></span>
            <span class="stat-desc">Kehadiran kumpulan tercatat</span>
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
            <span class="stat-value" style="color:#38bdf8;"><?= $persenHadir ?>%</span>
            <span class="stat-desc">Partisipasi kumpulan</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-chart-pie"></i>
        </div>
    </div>
</div>

<!-- Agenda Kumpulan Sedang Dibuka -->
<?php if (!empty($kumpulanDibuka)): ?>
    <?php foreach ($kumpulanDibuka as $km): ?>
        <div class="card" style="margin-bottom:20px;border:1px solid rgba(16,185,129,0.45);background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
            <div class="card-body" style="padding:22px;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
                    <div style="flex:1;min-width:250px;">
                        <span class="badge badge-success" style="font-size:11.5px;padding:4px 10px;margin-bottom:8px;display:inline-block;">
                            Absensi Kumpulan Sedang Dibuka
                        </span>
                        <div style="font-size:13px;color:#cbd5e1;margin-bottom:8px;">
                            <i class="fa-solid fa-calendar"></i> <strong><?= format_tanggal($km['tanggal'], true) ?></strong> &bull;
                            <i class="fa-solid fa-clock"></i> <strong><?= substr($km['waktu_mulai'], 0, 5) ?> - <?= substr($km['waktu_selesai'], 0, 5) ?> WIB</strong> &bull;
                            <i class="fa-solid fa-location-dot"></i> <?= e($km['lokasi']) ?>
                        </div>
                        <div style="padding:10px 14px;border-radius:8px;background:rgba(15,23,42,0.7);border-left:4px solid #38bdf8;color:#f8fafc;font-size:13.5px;line-height:1.5;">
                            <strong style="color:#38bdf8;">Pembahasan Kumpulan:</strong><br>
                            <?= nl2br(e($km['deskripsi'] ?: $km['nama_kegiatan'])) ?>
                        </div>
                    </div>
                    <div>
                        <?php if (!empty($km['status_kehadiran'])): ?>
                            <span class="badge <?= $km['status_kehadiran'] === 'Hadir' ? 'badge-success' : 'badge-warning' ?>" style="font-size:13px;padding:6px 14px;">
                                Status Anda: <?= e($km['status_kehadiran']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" action="absen_kumpulan.php" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_presensi_kumpulan" value="1">
                    <input type="hidden" name="id_kegiatan" value="<?= (int)$km['id_kegiatan'] ?>">
                    <input type="hidden" name="bulan" value="<?= $filterBulan ?>">
                    <input type="hidden" name="tahun" value="<?= $filterTahun ?>">

                    <div style="flex:1;min-width:180px;">
                        <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Pilih Status Kehadiran</label>
                        <select name="status_kehadiran" class="form-control" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                            <option value="Hadir" <?= ($km['status_kehadiran'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir di Kumpulan</option>
                            <option value="Izin" <?= ($km['status_kehadiran'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin (Ada Keperluan)</option>
                            <option value="Sakit" <?= ($km['status_kehadiran'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                        </select>
                    </div>

                    <div style="flex:2;min-width:240px;">
                        <label style="font-size:12px;font-weight:600;color:#cbd5e1;display:block;margin-bottom:4px;">Keterangan Tambahan (Opsional)</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Hadir mengikuti rapat evaluasi" value="<?= e($km['ket_absen'] ?? '') ?>" style="background:#0f172a;color:#f8fafc;border-color:#334155;">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" style="height:42px;">
                            <i class="fa-solid fa-check"></i> Simpan Presensi Kumpulan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card" style="margin-bottom:20px;">
        <div class="card-body" style="color:#94a3b8;font-size:13.5px;">
            <i class="fa-regular fa-calendar" style="color:#38bdf8;margin-right:6px;"></i>
            Saat ini belum ada agenda kumpulan yang sedang dibuka untuk presensi mandiri.
        </div>
    </div>
<?php endif; ?>

<!-- Tabel Riwayat Absensi Kumpulan Saya -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title"><i class="fa-solid fa-list-check" style="color:#38bdf8;margin-right:8px;"></i> Riwayat Absensi Kumpulan Saya</h3>
            <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Periode: <?= e(trim($periodeLabel)) ?> &bull; Total: <?= $totalKumpulan ?> Agenda</div>
        </div>

        <form method="GET" action="absen_kumpulan.php" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0;">
            <select name="bulan" class="form-control" style="width:auto;min-width:140px;" onchange="this.form.submit()">
                <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>-- Semua Bulan --</option>
                <?php foreach ($bulanList as $bNum => $bNama): ?>
                    <option value="<?= $bNum ?>" <?= $filterBulan === $bNum ? 'selected' : '' ?>><?= e($bNama) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="tahun" class="form-control" style="width:auto;min-width:110px;" onchange="this.form.submit()">
                <option value="0" <?= $filterTahun === 0 ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach ($tahunList as $th): ?>
                    <option value="<?= $th ?>" <?= $filterTahun === $th ? 'selected' : '' ?>><?= $th ?></option>
                <?php endforeach; ?>
            </select>

            <a href="absen_kumpulan.php" class="btn btn-sm btn-outline">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Tanggal &amp; Jam</th>
                    <th>Pembahasan Kumpulan</th>
                    <th>Lokasi</th>
                    <th>Status Presensi</th>
                    <th>Waktu &amp; Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatKumpulan)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:28px;color:#94a3b8;">
                            Belum ada agenda kumpulan pada periode <?= e(trim($periodeLabel)) ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatKumpulan as $idx => $rw): ?>
                        <?php
                        $status     = $rw['status_kehadiran'] ?? 'Belum Hadir';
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
                                <div style="font-weight:600;color:#f8fafc;"><?= nl2br(e($rw['deskripsi'] ?: $rw['nama_kegiatan'])) ?></div>
                                <div style="font-size:11px;color:#38bdf8;margin-top:2px;"><?= e($rw['kode_kegiatan']) ?></div>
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
