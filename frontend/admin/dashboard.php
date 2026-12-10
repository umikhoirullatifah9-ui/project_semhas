<?php
/**
 * Dashboard Admin / Pengurus UKM Olahraga
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 * Tema: Polinela Sport Hub (Midnight Navy & Royal Blue Glassmorphism)
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Dashboard Admin';
$activeMenu = 'dashboard';

// 1. Statistik Kartu Utama
$totalAnggota     = (int)$pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$anggotaAktif     = (int)$pdo->query("SELECT COUNT(*) FROM anggota WHERE status_keanggotaan = 'Aktif'")->fetchColumn();
$totalDivisi      = (int)$pdo->query("SELECT COUNT(*) FROM divisi")->fetchColumn();
$totalJabatan     = (int)$pdo->query("SELECT COUNT(*) FROM jabatan")->fetchColumn();
$totalKegiatan    = (int)$pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn();
$kegiatanSelesai  = (int)$pdo->query("SELECT COUNT(*) FROM kegiatan WHERE status_kegiatan = 'Selesai'")->fetchColumn();
$totalPrestasi    = (int)$pdo->query("SELECT COUNT(*) FROM prestasi")->fetchColumn();
$totalDokumentasi = (int)$pdo->query("SELECT COUNT(*) FROM dokumentasi")->fetchColumn();

$totalProgja = 0;
$progjaTerlaksana = 0;
try {
    $totalProgja = (int)$pdo->query("SELECT COUNT(*) FROM program_kerja")->fetchColumn();
    $progjaTerlaksana = (int)$pdo->query("SELECT COUNT(*) FROM program_kerja WHERE status = 'Terlaksana'")->fetchColumn();
} catch (Exception $e) {
    // Abaikan jika tabel belum ada
}

$absenStats = $pdo->query("
    SELECT
        COUNT(*) AS total_catatan,
        SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
        SUM(CASE WHEN status_kehadiran = 'Izin'  THEN 1 ELSE 0 END) AS total_izin,
        SUM(CASE WHEN status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
        SUM(CASE WHEN status_kehadiran = 'Alpa'  THEN 1 ELSE 0 END) AS total_alpa
    FROM absensi
")->fetch();

$totalAbsenCatatan = (int)($absenStats['total_catatan'] ?? 0);
$totalHadir        = (int)($absenStats['total_hadir'] ?? 0);
$totalIzin         = (int)($absenStats['total_izin'] ?? 0);
$totalSakit        = (int)($absenStats['total_sakit'] ?? 0);
$totalAlpa         = (int)($absenStats['total_alpa'] ?? 0);
$persenHadir       = $totalAbsenCatatan > 0 ? round(($totalHadir / $totalAbsenCatatan) * 100, 1) : 0;

// 2. Data Grafik Anggota per Divisi
$divisiChartRows = $pdo->query("
    SELECT d.nama_divisi, COUNT(a.id_anggota) AS jumlah
    FROM divisi d
    LEFT JOIN anggota a ON a.id_divisi = d.id_divisi
    GROUP BY d.id_divisi, d.nama_divisi
    ORDER BY jumlah DESC, d.nama_divisi ASC
")->fetchAll();

// 3. Data Sebaran Anggota per Angkatan
$angkatanRows = $pdo->query("
    SELECT angkatan, COUNT(*) AS jumlah
    FROM anggota
    GROUP BY angkatan
    ORDER BY angkatan ASC
")->fetchAll();

// 4. Informasi Kegiatan & Agenda Terbaru
$kegiatanTerbaru = $pdo->query("
    SELECT k.*, d.nama_divisi, p.id_progja, p.kategori AS progja_kategori
    FROM kegiatan k
    LEFT JOIN divisi d ON d.id_divisi = k.id_divisi
    LEFT JOIN program_kerja p ON p.id_kegiatan = k.id_kegiatan
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
    LIMIT 5
")->fetchAll();

// 5. Daftar Prestasi Terbaru
$prestasiTerbaru = $pdo->query("
    SELECT p.*, d.nama_divisi
    FROM prestasi p
    LEFT JOIN divisi d ON d.id_divisi = p.id_divisi
    ORDER BY p.tanggal_prestasi DESC, p.id_prestasi DESC
    LIMIT 5
")->fetchAll();

// 6. Ringkasan Sesi Absensi Terbaru
$ringkasanAbsensi = $pdo->query("
    SELECT
        k.id_kegiatan,
        k.nama_kegiatan,
        k.jenis_kegiatan,
        k.tanggal,
        COUNT(ab.id_absensi) AS total_peserta,
        SUM(CASE WHEN ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir
    FROM absensi ab
    JOIN kegiatan k ON k.id_kegiatan = ab.id_kegiatan
    GROUP BY k.id_kegiatan, k.nama_kegiatan, k.jenis_kegiatan, k.tanggal
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
    LIMIT 4
")->fetchAll();

$namaAdmin = $_SESSION['nama_lengkap'] ?? 'Administrator';

include dirname(__DIR__) . '/includes/header.php';
?>

<style>
.admin-hero-banner {
    background: linear-gradient(135deg, rgba(19, 34, 56, 0.9) 0%, rgba(13, 24, 41, 0.98) 100%);
    border: 1px solid rgba(59, 130, 246, 0.28);
    border-radius: 16px;
    padding: 26px 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
}
.admin-hero-banner::before {
    content: '';
    position: absolute;
    top: -60px;
    right: -40px;
    width: 260px;
    height: 260px;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.22) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.admin-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    border-radius: 999px;
    background: rgba(37, 99, 235, 0.2);
    border: 1px solid rgba(59, 130, 246, 0.4);
    color: #93c5fd;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    margin-bottom: 10px;
}
.chart-box {
    position: relative;
    height: 250px;
    width: 100%;
}
.progress-bar-wrap {
    width: 100%;
    height: 8px;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 999px;
    overflow: hidden;
}
.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #2563eb, #38bdf8);
    border-radius: 999px;
}
@media (max-width: 768px) {
    .admin-hero-banner {
        padding: 18px;
        gap: 16px;
        margin-bottom: 18px;
    }
    .admin-hero-banner h2 {
        font-size: 19px !important;
    }
    .chart-box {
        height: 220px;
    }
}
@media (max-width: 576px) {
    .admin-hero-banner .action-btns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        width: 100%;
    }
    .admin-hero-banner .action-btns .btn {
        width: 100%;
        padding: 9px 10px;
        font-size: 12px;
        justify-content: center;
    }
}
</style>

<!-- 1. EXECUTIVE CONTROL BANNER -->
<div class="admin-hero-banner">
    <div style="max-width:680px;position:relative;z-index:1;">
        <div class="admin-hero-badge">
            <span class="online-dot"></span>
            <span>PUSAT KENDALI EKSEKUTIF &bull; SISTEM AKTIF &amp; TERHUBUNG</span>
        </div>
        <h2 style="font-family:'Poppins',sans-serif;font-size:23px;font-weight:800;color:#ffffff;margin:0 0 6px;">
            Selamat Bertugas, <?= e($namaAdmin) ?>!
        </h2>
        <p style="font-size:13.5px;color:#94a3b8;margin:0;line-height:1.6;">
            Kelola data induk anggota, <?= $totalDivisi ?> divisi cabang olahraga, program kerja kepengurusan, absensi latihan, serta arsip prestasi mahasiswa Politeknik Negeri Lampung.
        </p>
    </div>

    <div class="action-btns" style="position:relative;z-index:1;">
        <a href="<?= BASE_URL ?>/admin/program_kerja/index.php" class="btn btn-primary">
            <i class="fa-solid fa-list-check"></i> Program Kerja
        </a>
        <a href="<?= BASE_URL ?>/admin/agenda/tambah.php" class="btn btn-navy">
            <i class="fa-solid fa-calendar-plus"></i> + Tambah Agenda
        </a>
        <a href="<?= BASE_URL ?>/admin/absensi/latihan.php" class="btn btn-outline">
            <i class="fa-solid fa-clipboard-check"></i> Absensi Latihan Rutin
        </a>
        <a href="<?= BASE_URL ?>/admin/laporan/index.php" class="btn btn-outline">
            <i class="fa-solid fa-print"></i> Laporan
        </a>
    </div>
</div>

<!-- 2. 6 KARTU STATISTIK UTAMA -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Anggota</span>
            <span class="stat-value"><?= $totalAnggota ?></span>
            <span class="stat-desc" style="color:#34d399;"><?= $anggotaAktif ?> anggota berstatus aktif</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Divisi &amp; Jabatan</span>
            <span class="stat-value"><?= $totalDivisi ?></span>
            <span class="stat-desc"><?= $totalJabatan ?> struktur jabatan organisasi</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-sitemap"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Program Kerja 2024</span>
            <span class="stat-value"><?= $totalProgja ?></span>
            <span class="stat-desc" style="color:#38bdf8;"><?= $progjaTerlaksana ?> proker telah terlaksana</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Agenda Kegiatan</span>
            <span class="stat-value"><?= $totalKegiatan ?></span>
            <span class="stat-desc"><?= $kegiatanSelesai ?> kegiatan selesai</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Prestasi Kejuaraan</span>
            <span class="stat-value"><?= $totalPrestasi ?></span>
            <span class="stat-desc"><?= $totalDokumentasi ?> arsip foto dokumentasi</span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-trophy"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Kehadiran Latihan</span>
            <span class="stat-value"><?= $persenHadir ?>%</span>
            <span class="stat-desc"><?= $totalHadir ?> hadir dari <?= $totalAbsenCatatan ?> presensi</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>
</div>

<!-- 3. GRAFIK STATISTIK DIVISI & ABSENSI -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-chart-column" style="color:#38bdf8;"></i>
                <span>Statistik Anggota per Divisi Olahraga</span>
            </h3>
            <a href="<?= BASE_URL ?>/admin/divisi/index.php" class="btn btn-sm btn-outline">Kelola Divisi</a>
        </div>
        <div class="card-body">
            <div class="chart-box">
                <canvas id="chartDivisi"></canvas>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-chart-pie" style="color:#34d399;"></i>
                <span>Rekapitulasi Status Kehadiran Anggota</span>
            </h3>
            <a href="<?= BASE_URL ?>/admin/absensi/latihan.php" class="btn btn-sm btn-outline">Detail Absensi</a>
        </div>
        <div class="card-body">
            <div class="chart-box" style="height:215px;">
                <canvas id="chartAbsensi"></canvas>
            </div>
            <div style="display:flex;justify-content:center;gap:18px;flex-wrap:wrap;margin-top:12px;font-size:12.5px;">
                <span><strong style="color:#34d399;">Hadir:</strong> <?= $totalHadir ?></span>
                <span><strong style="color:#38bdf8;">Izin:</strong> <?= $totalIzin ?></span>
                <span><strong style="color:#fbbf24;">Sakit:</strong> <?= $totalSakit ?></span>
                <span><strong style="color:#f87171;">Alpa:</strong> <?= $totalAlpa ?></span>
            </div>
        </div>
    </div>
</div>

<!-- 4. TABEL KEGIATAN TERBARU & PRESTASI TERBARU -->
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-calendar-days" style="color:#60a5fa;"></i>
                <span>Informasi Kegiatan Terbaru</span>
            </h3>
            <a href="<?= BASE_URL ?>/admin/agenda/index.php" class="btn btn-sm btn-outline">Lihat Agenda</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Kegiatan</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kegiatanTerbaru)): ?>
                        <tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data kegiatan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kegiatanTerbaru as $k): ?>
                            <?php
                            $kUrl = BASE_URL . '/admin/agenda/index.php';
                            if (!empty($k['id_progja'])) {
                                $kFolder = (($k['progja_kategori'] ?? 'Program Kerja') === 'Agenda') ? 'agenda' : 'program_kerja';
                                $kUrl = BASE_URL . '/admin/' . $kFolder . '/detail.php?id=' . (int)$k['id_progja'];
                            } elseif ($k['jenis_kegiatan'] === 'Kumpulan') {
                                $kUrl = BASE_URL . '/admin/absensi/kumpulan.php?id_kegiatan=' . (int)$k['id_kegiatan'];
                            } elseif ($k['jenis_kegiatan'] === 'Latihan Rutin') {
                                $kUrl = BASE_URL . '/admin/absensi/latihan.php?id_kegiatan=' . (int)$k['id_kegiatan'];
                            }
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= e($kUrl) ?>" style="font-weight:700;color:#f8fafc;">
                                        <?= e($k['nama_kegiatan']) ?>
                                    </a>
                                    <div style="font-size:12px;color:#94a3b8;margin-top:2px;">
                                        <?= e($k['nama_divisi'] ?: 'Seluruh Divisi') ?> &bull; <?= e($k['lokasi']) ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-info"><?= e($k['jenis_kegiatan']) ?></span></td>
                                <td style="font-size:12.5px;"><?= format_tanggal($k['tanggal']) ?></td>
                                <td>
                                    <span class="badge <?= $k['status_kegiatan'] === 'Selesai' ? 'badge-success' : 'badge-primary' ?>">
                                        <?= e($k['status_kegiatan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-medal" style="color:#fbbf24;"></i>
                <span>Daftar Prestasi Terbaru</span>
            </h3>
            <a href="<?= BASE_URL ?>/admin/prestasi/index.php" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Prestasi &amp; Kompetisi</th>
                        <th>Peraih</th>
                        <th>Tingkat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prestasiTerbaru)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada catatan prestasi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($prestasiTerbaru as $p): ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/admin/prestasi/detail.php?id=<?= (int)$p['id_prestasi'] ?>" style="font-weight:700;color:#f8fafc;">
                                        <?= e($p['nama_prestasi']) ?>
                                    </a>
                                    <div style="font-size:12px;color:#34d399;margin-top:2px;">
                                        🏆 <?= e($p['peringkat']) ?> &bull; <span style="color:#94a3b8;"><?= format_tanggal($p['tanggal_prestasi']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <strong style="color:#f8fafc;"><?= e($p['nama_peraih']) ?></strong>
                                    <div style="font-size:12px;color:#38bdf8;"><?= e($p['nama_divisi'] ?: 'UKM Olahraga') ?></div>
                                </td>
                                <td><span class="badge badge-primary"><?= e($p['tingkat_kompetisi']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 5. RINGKASAN ABSENSI & SEBARAN ANGKATAN -->
<div class="grid-2">
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-clipboard-check" style="color:#34d399;"></i>
                <span>Ringkasan Sesi Absensi Terbaru</span>
            </h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ringkasanAbsensi)): ?>
                        <tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada catatan absensi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ringkasanAbsensi as $ra): ?>
                            <?php $rate = $ra['total_peserta'] > 0 ? round(($ra['jml_hadir'] / $ra['total_peserta']) * 100) : 0; ?>
                            <tr>
                                <td><strong style="color:#f8fafc;"><?= e($ra['nama_kegiatan']) ?></strong></td>
                                <td><span class="badge badge-info"><?= e($ra['jenis_kegiatan']) ?></span></td>
                                <td style="font-size:12.5px;"><?= format_tanggal($ra['tanggal']) ?></td>
                                <td>
                                    <strong style="color:#34d399;"><?= (int)$ra['jml_hadir'] ?>/<?= (int)$ra['total_peserta'] ?></strong>
                                    <span style="font-size:12px;color:#94a3b8;">(<?= $rate ?>% Hadir)</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-layer-group" style="color:#818cf8;"></i>
                <span>Sebaran Anggota Berdasarkan Angkatan</span>
            </h3>
        </div>
        <div class="card-body">
            <?php if (empty($angkatanRows)): ?>
                <p style="color:#94a3b8;">Belum ada data anggota.</p>
            <?php else: ?>
                <?php foreach ($angkatanRows as $ang): ?>
                    <?php $pctAng = $totalAnggota > 0 ? round(($ang['jumlah'] / $totalAnggota) * 100) : 0; ?>
                    <div style="margin-bottom:16px;">
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:6px;color:#dae2fd;">
                            <span>Angkatan <strong style="color:#ffffff;"><?= e((string)$ang['angkatan']) ?></strong></span>
                            <span><strong style="color:#38bdf8;"><?= (int)$ang['jumlah'] ?></strong> anggota (<?= $pctAng ?>%)</span>
                        </div>
                        <div class="progress-bar-wrap">
                            <div class="progress-bar-fill" style="width:<?= $pctAng ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$divisiLabels = json_encode(array_column($divisiChartRows, 'nama_divisi'), JSON_UNESCAPED_UNICODE);
$divisiValues = json_encode(array_map('intval', array_column($divisiChartRows, 'jumlah')));
$absenValues  = json_encode([$totalHadir, $totalIzin, $totalSakit, $totalAlpa]);
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.color = '#94a3b8';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.07)';

    const ctxDiv = document.getElementById('chartDivisi');
    if (ctxDiv) {
        new Chart(ctxDiv, {
            type: 'bar',
            data: {
                labels: <?= $divisiLabels ?>,
                datasets: [{
                    label: 'Jumlah Anggota',
                    data: <?= $divisiValues ?>,
                    backgroundColor: ['#2563eb', '#38bdf8', '#10b981', '#f59e0b', '#6366f1', '#ec4899'],
                    borderRadius: 8,
                    maxBarThickness: 44
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#94a3b8' } },
                    x: { ticks: { color: '#cbd5e1' } }
                }
            }
        });
    }

    const ctxAbs = document.getElementById('chartAbsensi');
    if (ctxAbs) {
        new Chart(ctxAbs, {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Izin', 'Sakit', 'Alpa'],
                datasets: [{
                    data: <?= $absenValues ?>,
                    backgroundColor: ['#10b981', '#38bdf8', '#f59e0b', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#131b2e'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#cbd5e1', padding: 14 } }
                }
            }
        });
    }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
