<?php
/**
 * Dashboard Khusus Anggota UKM Olahraga
 * Menampilkan profil anggota, ringkasan kehadiran pribadi, informasi kegiatan terbaru,
 * daftar prestasi beserta foto dokumentasinya, dan dokumentasi kegiatan.
 * Sesuai Desain: Polinela Sport Hub (Midnight Navy & Electric Blue)
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once BACKEND_PATH . '/helpers/spt_helper.php';

$pageTitle  = 'Dashboard Anggota';
$activeMenu = 'dashboard';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idUser    = (int)($_SESSION['user_id'] ?? 0);

// Fallback penautan id_anggota dari tabel users bila sesi belum menyimpannya
if ($idAnggota <= 0 && $idUser > 0) {
    $stUserAgt = $pdo->prepare("SELECT id_anggota FROM users WHERE id_user = :uid LIMIT 1");
    $stUserAgt->execute([':uid' => $idUser]);
    $linkedId = (int)$stUserAgt->fetchColumn();
    if ($linkedId > 0) {
        $idAnggota = $linkedId;
        $_SESSION['id_anggota'] = $linkedId;
    }
}

// Ambil data profil lengkap anggota
$profil = null;
if ($idAnggota > 0) {
    $stP = $pdo->prepare("
        SELECT a.*, d.nama_divisi, d.kode_divisi, d.jadwal_rutin, j.nama_jabatan
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.id_anggota = :id
    ");
    $stP->execute([':id' => $idAnggota]);
    $profil = $stP->fetch();
}

// Notifikasi SPT belum dibaca terbaru untuk anggota
$notifSptUnread = [];
$notifSptUnreadTotal = 0;
if ($idAnggota > 0) {
    try {
        $notifSptUnreadTotal = hitung_notifikasi_spt_belum_dibaca($pdo, $idAnggota);
        if ($notifSptUnreadTotal > 0) {
            $stNs = $pdo->prepare("SELECT * FROM notifikasi_spt WHERE id_anggota = :id AND is_read = 0 ORDER BY created_at DESC, id_notif DESC LIMIT 3");
            $stNs->execute([':id' => $idAnggota]);
            $notifSptUnread = $stNs->fetchAll();
        }
    } catch (PDOException $e) {
        $notifSptUnread = [];
    }
}

// Rekap kehadiran pribadi anggota
$rekapSaya = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0, 'Total' => 0];
if ($idAnggota > 0) {
    $stR = $pdo->prepare("
        SELECT status_kehadiran, COUNT(*) AS jml
        FROM absensi
        WHERE id_anggota = :id
        GROUP BY status_kehadiran
    ");
    $stR->execute([':id' => $idAnggota]);
    foreach ($stR->fetchAll() as $r) {
        if (isset($rekapSaya[$r['status_kehadiran']])) {
            $rekapSaya[$r['status_kehadiran']] = (int)$r['jml'];
            $rekapSaya['Total'] += (int)$r['jml'];
        }
    }
}

$persenKehadiran = ($rekapSaya['Total'] > 0) ? round(($rekapSaya['Hadir'] / $rekapSaya['Total']) * 100) : 100;

// Cari Koordinator Divisi
$koordinatorDivisi = null;
if (!empty($profil['id_divisi'])) {
    $stK = $pdo->prepare("
        SELECT a.nama_lengkap, a.no_hp, j.nama_jabatan
        FROM anggota a
        JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.id_divisi = :id_div AND (j.nama_jabatan LIKE '%Koordinator%' OR j.nama_jabatan LIKE '%Ketua%')
        LIMIT 1
    ");
    $stK->execute([':id_div' => $profil['id_divisi']]);
    $koordinatorDivisi = $stK->fetch();
}

// 4 Kegiatan terbaru
$kegiatanTerbaru = $pdo->query("
    SELECT k.*, d.nama_divisi
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    ORDER BY k.tanggal DESC
    LIMIT 4
")->fetchAll();

// 4 Prestasi terbaru
$prestasiTerbaru = $pdo->query("
    SELECT p.*, d.nama_divisi
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    ORDER BY p.tanggal_prestasi DESC
    LIMIT 4
")->fetchAll();

// Helper Icon Divisi
function getDivisiEmoji($nama) {
    $t = strtolower($nama ?? '');
    if (strpos($t, 'futsal') !== false || strpos($t, 'sepak') !== false) return '⚽';
    if (strpos($t, 'basket') !== false) return '🏀';
    if (strpos($t, 'badminton') !== false || strpos($t, 'tangkis') !== false) return '🏸';
    if (strpos($t, 'voli') !== false) return '🏐';
    if (strpos($t, 'silat') !== false) return '🥋';
    return '🏅';
}

$namaAnggota = $profil['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? 'Anggota UKM');
$inisial = strtoupper(substr($namaAnggota, 0, 1));
$divisiNama = $profil['nama_divisi'] ?? ($_SESSION['nama_divisi'] ?? 'Olahraga');
$emojiCabor = getDivisiEmoji($divisiNama);

include dirname(__DIR__) . '/includes/header.php';
?>

<style>
/* CSS Tambahan Khusus Dashboard Anggota */
.dashboard-hero-banner {
    background: linear-gradient(135deg, rgba(19, 34, 56, 0.85) 0%, rgba(13, 24, 41, 0.95) 100%);
    border: 1px solid rgba(59, 130, 246, 0.25);
    border-radius: 16px;
    padding: 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
}
.dashboard-hero-banner::before {
    content: '';
    position: absolute;
    top: -50px;
    right: -50px;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.2) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.hero-badge-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.3);
    color: #34d399;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
}
.hero-title-text {
    font-family: 'Poppins', sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 8px;
    line-height: 1.25;
}
.hero-sub-text {
    font-size: 13.5px;
    color: #94a3b8;
    max-width: 680px;
    margin: 0 0 20px;
    line-height: 1.6;
}
.hero-action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

/* 4-Column Metric Cards */
.metrics-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}
.metrics-row > * {
    min-width: 0;
    max-width: 100%;
}
.metric-box {
    background: var(--surface-container-low);
    border: 1px solid var(--border-glass);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.2s ease;
}
.metric-box:hover {
    border-color: rgba(59, 130, 246, 0.4);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
}
.metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
}
.metric-title {
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    color: #94a3b8;
    letter-spacing: 0.6px;
}
.metric-icon-bubble {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.metric-value {
    font-family: 'Poppins', sans-serif;
    font-size: 26px;
    font-weight: 800;
    color: #ffffff;
    line-height: 1.1;
    margin-bottom: 4px;
}
.metric-note {
    font-size: 11.5px;
    color: #94a3b8;
}

/* Bento Split Grid */
.bento-grid {
    display: grid;
    grid-template-columns: 1.45fr 1fr;
    gap: 22px;
    align-items: flex-start;
    width: 100%;
    max-width: 100%;
}
.bento-grid > *,
.bento-left,
.bento-right {
    display: flex;
    flex-direction: column;
    gap: 22px;
    min-width: 0;
    max-width: 100%;
}

/* Schedule Card Item */
.schedule-item {
    background: rgba(11, 19, 38, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 12px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 10px;
    max-width: 100%;
    transition: background 0.15s ease;
}
.schedule-item:last-child {
    margin-bottom: 0;
}
.schedule-item:hover {
    background: rgba(255, 255, 255, 0.04);
}
.schedule-main {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
    flex: 1;
}
.schedule-info {
    min-width: 0;
    flex: 1;
}
.schedule-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 4px;
}
.schedule-title {
    font-size: 14px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.35;
    word-break: break-word;
}
.schedule-meta {
    font-size: 12px;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 6px 12px;
    flex-wrap: wrap;
    line-height: 1.45;
}
.schedule-status {
    flex-shrink: 0;
}
.schedule-date-box {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background: rgba(37, 99, 235, 0.15);
    border: 1px solid rgba(59, 130, 246, 0.3);
    color: #60a5fa;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    line-height: 1.1;
}
.schedule-date-box strong {
    font-size: 16px;
    font-weight: 800;
}
.schedule-date-box span {
    font-size: 9px;
    text-transform: uppercase;
    font-weight: 700;
}

/* Profile Bento Card */
.profile-bento-card {
    text-align: center;
    padding: 26px 20px;
}
.profile-avatar-large {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    margin: 0 auto 14px;
    background: linear-gradient(135deg, #2563eb, #38bdf8);
    border: 3px solid rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 800;
    color: #ffffff;
    box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
}
.profile-name-text {
    font-family: 'Poppins', sans-serif;
    font-size: 17px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 4px;
}
.profile-meta-chips {
    display: flex;
    justify-content: center;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.profile-info-table {
    width: 100%;
    table-layout: fixed;
    text-align: left;
    font-size: 12.5px;
    border-top: 1px solid var(--border-glass);
    padding-top: 14px;
}
.profile-info-table tr td {
    padding: 6px 0;
    color: var(--text-main);
    word-break: break-word;
    overflow-wrap: anywhere;
    vertical-align: top;
}
.profile-info-table tr td:first-child {
    color: #94a3b8;
    width: 38%;
}

@media (max-width: 992px) {
    .metrics-row {
        grid-template-columns: repeat(2, 1fr);
    }
    .bento-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .dashboard-hero-banner {
        padding: 20px 18px;
        margin-bottom: 18px;
    }
}
@media (max-width: 576px) {
    .metrics-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .hero-title-text {
        font-size: 19px;
    }
    .hero-action-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        width: 100%;
    }
    .hero-action-buttons .btn {
        width: 100%;
        min-height: 42px;
        padding: 8px 10px;
        font-size: 12px;
        white-space: normal;
        text-align: center;
        line-height: 1.25;
        justify-content: center;
    }
    .schedule-item {
        flex-direction: column;
        align-items: flex-start;
        padding: 12px;
        gap: 10px;
    }
    .schedule-title {
        font-size: 13.5px;
    }
}
</style>

<!-- 1. HERO WELCOME BANNER (POLINELA SPORT HUB) -->
<div class="dashboard-hero-banner">
    <div class="hero-badge-wrap">
        <span class="online-dot"></span>
        <span>STATUS ANGGOTA: AKTIF &bull; DIVISI <?= e(strtoupper($divisiNama)) ?> <?= $emojiCabor ?></span>
    </div>
    <h2 class="hero-title-text">
        Selamat Datang kembali, <?= e($namaAnggota) ?>!
    </h2>
    <p class="hero-sub-text">
        Portal Informasi Terpadu UKM Olahraga Politeknik Negeri Lampung. Pantau jadwal latihan rutin, rekapitulasi kehadiran mandiri, kegiatan program kerja, dan arsip kejuaraan civitas kampus.
    </p>
    <div class="hero-action-buttons">
        <a href="absen_latihan.php" class="btn btn-primary">
            <i class="fa-solid fa-person-running"></i>
            <span>Absensi Latihan Rutin</span>
        </a>
        <a href="absen_kumpulan.php" class="btn btn-outline" style="border-color:rgba(16,185,129,0.45);color:#34d399;">
            <i class="fa-solid fa-users-rectangle"></i>
            <span>Absensi Kumpulan</span>
        </a>
        <a href="absen_proker.php" class="btn btn-outline" style="border-color:rgba(56,189,248,0.4);color:#38bdf8;">
            <i class="fa-solid fa-clipboard-check"></i>
            <span>Absen Program Kerja</span>
        </a>
        <a href="program_kerja.php" class="btn btn-navy">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Program Kerja 2024</span>
        </a>
        <a href="profil.php" class="btn btn-outline">
            <i class="fa-solid fa-id-card"></i>
            <span>Profil Atlet</span>
        </a>
    </div>
</div>

<?php if ($notifSptUnreadTotal > 0 && !empty($notifSptUnread)): ?>
<div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:16px;background:rgba(37,99,235,0.16);border:1px solid rgba(59,130,246,0.5);color:#e2e8f0;">
    <div>
        <strong><i class="fa-solid fa-bell" style="color:#fbbf24;"></i> <?= $notifSptUnreadTotal ?> Notifikasi SPT Baru: <?= e($notifSptUnread[0]['judul']) ?></strong>
        <span style="display:block;font-size:13px;color:#cbd5e1;margin-top:2px;"><?= e($notifSptUnread[0]['pesan']) ?></span>
    </div>
    <a href="notifikasi_spt.php" class="btn btn-sm btn-primary">Buka Notifikasi SPT &rarr;</a>
</div>
<?php endif; ?>

<?php if ($profil && !has_valid_no_hp($profil['no_hp'] ?? '')): ?>
<div class="alert alert-warning" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px;">
    <div>
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Nomor HP / WhatsApp Anda belum diisi.</strong>
        <span style="display:block;font-size:13px;margin-top:2px;">Lengkapi sekarang agar otomatis tersinkronisasi ke data Pengurus/Admin.</span>
    </div>
    <a href="profil.php#no_hp" class="btn btn-sm btn-primary">Lengkapi No. HP &rarr;</a>
</div>
<?php endif; ?>

<!-- 2. 4-COLUMN STATISTIC METRIC CARDS -->
<div class="metrics-row">
    <!-- Card 1: Kehadiran -->
    <div class="metric-box">
        <div class="metric-top">
            <span class="metric-title">Kehadiran Latihan</span>
            <div class="metric-icon-bubble" style="background:rgba(16, 185, 129, 0.15);color:#34d399;">
                <i class="fa-solid fa-person-running"></i>
            </div>
        </div>
        <div>
            <div class="metric-value"><?= $persenKehadiran ?>%</div>
            <div style="background:rgba(255,255,255,0.08);height:6px;border-radius:999px;margin:8px 0;overflow:hidden;">
                <div style="background:#10b981;height:100%;width:<?= $persenKehadiran ?>%;border-radius:999px;"></div>
            </div>
            <span class="metric-note"><?= $rekapSaya['Hadir'] ?> dari <?= max($rekapSaya['Total'], 1) ?> sesi latihan terekam</span>
        </div>
    </div>

    <!-- Card 2: Jadwal Rutin Cabor -->
    <div class="metric-box">
        <div class="metric-top">
            <span class="metric-title">Jadwal Rutin Divisi</span>
            <div class="metric-icon-bubble" style="background:rgba(56, 189, 248, 0.15);color:#38bdf8;">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>
        <div>
            <div style="font-size:15px;font-weight:700;color:#ffffff;line-height:1.3;margin-bottom:6px;">
                <?= e($profil['jadwal_rutin'] ?: 'Selasa & Kamis, 16:00') ?>
            </div>
            <span class="metric-note" style="color:#38bdf8;">
                <i class="fa-solid fa-location-dot"></i> Lapangan Polinela
            </span>
        </div>
    </div>

    <!-- Card 3: Izin & Sakit -->
    <div class="metric-box">
        <div class="metric-top">
            <span class="metric-title">Izin &amp; Sakit</span>
            <div class="metric-icon-bubble" style="background:rgba(245, 158, 11, 0.15);color:#fbbf24;">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
        </div>
        <div>
            <div class="metric-value"><?= (int)$rekapSaya['Izin'] + (int)$rekapSaya['Sakit'] ?></div>
            <span class="metric-note"><?= $rekapSaya['Izin'] ?> Izin resmi &bull; <?= $rekapSaya['Sakit'] ?> Keterangan sakit</span>
        </div>
    </div>

    <!-- Card 4: Total Prestasi -->
    <div class="metric-box">
        <div class="metric-top">
            <span class="metric-title">Prestasi Kejuaraan</span>
            <div class="metric-icon-bubble" style="background:rgba(239, 68, 68, 0.15);color:#f87171;">
                <i class="fa-solid fa-trophy"></i>
            </div>
        </div>
        <div>
            <div class="metric-value"><?= count($prestasiTerbaru) ?></div>
            <span class="metric-note">Pencapaian mahasiswa terarsip</span>
        </div>
    </div>
</div>

<!-- 3. BENTO SPLIT GRID (8-COL / 4-COL) -->
<div class="bento-grid">
    <!-- LEFT COLUMN: JADWAL & PRESTASI -->
    <div class="bento-left">
        <!-- Section: Jadwal & Kegiatan Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fa-solid fa-calendar-check" style="color:#38bdf8;"></i>
                    <span>Informasi Kegiatan &amp; Latihan Terkini</span>
                </h3>
                <a href="kegiatan.php" class="btn btn-sm btn-outline">Lihat Semua</a>
            </div>

            <?php if (empty($kegiatanTerbaru)): ?>
                <div style="text-align:center;padding:24px;color:#94a3b8;">
                    <i class="fa-regular fa-calendar-xmark" style="font-size:32px;margin-bottom:8px;display:block;"></i>
                    Belum ada agenda kegiatan yang dijadwalkan saat ini.
                </div>
            <?php else: ?>
                <?php foreach ($kegiatanTerbaru as $keg): ?>
                    <div class="schedule-item">
                        <div class="schedule-main">
                            <div class="schedule-date-box">
                                <strong><?= date('d', strtotime($keg['tanggal'])) ?></strong>
                                <span><?= date('M', strtotime($keg['tanggal'])) ?></span>
                            </div>
                            <div class="schedule-info">
                                <div class="schedule-title-row">
                                    <span class="schedule-title">
                                        <?= e($keg['nama_kegiatan']) ?>
                                    </span>
                                    <span class="badge badge-info"><?= e($keg['jenis_kegiatan']) ?></span>
                                </div>
                                <div class="schedule-meta">
                                    <span><i class="fa-solid fa-location-dot" style="color:#38bdf8;"></i> <?= e($keg['lokasi']) ?></span>
                                    <span><i class="fa-solid fa-users" style="color:#60a5fa;"></i> <?= e($keg['nama_divisi'] ?? 'Semua Divisi') ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="schedule-status">
                            <span class="badge badge-success">
                                <i class="fa-solid fa-circle-check"></i> <?= e($keg['status_kegiatan']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Section: Daftar Prestasi Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fa-solid fa-medal" style="color:#fbbf24;"></i>
                    <span>Prestasi Kejuaraan Mahasiswa Polinela</span>
                </h3>
                <a href="prestasi.php" class="btn btn-sm btn-outline">Arsip Lengkap</a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width:70px;">Dokumentasi</th>
                            <th>Prestasi &amp; Turnamen</th>
                            <th>Peraih</th>
                            <th>Peringkat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($prestasiTerbaru)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">
                                    Belum ada data prestasi kejuaraan yang tercatat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prestasiTerbaru as $pr): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($pr['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pr['foto_dokumentasi'])): ?>
                                            <img src="<?= $baseUrl ?>/uploads/prestasi/<?= e($pr['foto_dokumentasi']) ?>" alt="Foto" style="width:54px;height:40px;object-fit:cover;border-radius:8px;border:1px solid rgba(255,255,255,0.1);">
                                        <?php else: ?>
                                            <div style="width:54px;height:40px;border-radius:8px;background:rgba(245,158,11,0.12);color:#fbbf24;display:flex;align-items:center;justify-content:center;font-size:18px;">
                                                🏆
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:#ffffff;font-size:13.5px;"><?= e($pr['nama_prestasi']) ?></div>
                                        <div style="font-size:11.5px;color:#94a3b8;"><?= e($pr['nama_kompetisi']) ?> (<?= date('Y', strtotime($pr['tanggal_prestasi'])) ?>)</div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600;color:#ffffff;font-size:12.5px;"><?= e($pr['nama_peraih']) ?></div>
                                        <div style="font-size:11.5px;color:#38bdf8;"><?= e($pr['nama_divisi'] ?? 'UKM Olahraga') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-success">
                                            <i class="fa-solid fa-trophy text-xs"></i> <?= e($pr['peringkat']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: PROFIL ATLET & KOORDINATOR -->
    <div class="bento-right">
        <!-- Kartu Profil Atlet -->
        <div class="card profile-bento-card">
            <?php if (!empty($profil['foto_profil']) && file_exists(ROOT_PATH . '/uploads/anggota/' . $profil['foto_profil'])): ?>
                <img src="<?= $baseUrl ?>/uploads/anggota/<?= e($profil['foto_profil']) ?>" alt="Foto Profil" class="profile-avatar-large" style="object-fit:cover;">
            <?php else: ?>
                <div class="profile-avatar-large">
                    <?= $inisial ?>
                </div>
            <?php endif; ?>

            <h3 class="profile-name-text"><?= e($namaAnggota) ?></h3>
            <div class="profile-meta-chips">
                <span class="badge badge-primary"><?= e($profil['kode_anggota'] ?? 'AGT-2024') ?></span>
                <span class="badge badge-info">NPM: <?= e($profil['npm'] ?? '-') ?></span>
            </div>

            <table class="profile-info-table">
                <tr>
                    <td>Divisi Cabor</td>
                    <td><strong><?= e($divisiNama) ?></strong> <?= $emojiCabor ?></td>
                </tr>
                <tr>
                    <td>Jabatan</td>
                    <td><?= e($profil['nama_jabatan'] ?? 'Anggota Aktif') ?></td>
                </tr>
                <tr>
                    <td>Status SPT</td>
                    <td>
                        <?php
                        $dashSptVal = !empty($profil['spt']) ? (int)$profil['spt'] : null;
                        $dashSptBadge = badge_spt_attrs($dashSptVal);
                        ?>
                        <span class="badge <?= e($dashSptBadge['class']) ?>" style="<?= e($dashSptBadge['style']) ?>">
                            <?= e($dashSptBadge['label']) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>Angkatan</td>
                    <td><?= e((string)($profil['angkatan'] ?? '2024')) ?></td>
                </tr>
                <tr>
                    <td>No. HP / WA</td>
                    <td>
                        <?php if (has_valid_no_hp($profil['no_hp'] ?? '')): ?>
                            <strong><?= e($profil['no_hp']) ?></strong>
                        <?php else: ?>
                            <span class="badge badge-warning">Belum diisi</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>Status Akun</td>
                    <td><span class="badge badge-success"><i class="fa-solid fa-check"></i> Aktif Terverifikasi</span></td>
                </tr>
            </table>

            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border-glass);">
                <a href="profil.php" class="btn btn-outline" style="width:100%;font-size:12.5px;">
                    <i class="fa-solid fa-user-pen"></i> Edit Profil Saya
                </a>
            </div>
        </div>

        <!-- Kotak Koordinator Divisi -->
        <div class="card" style="padding:20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <h4 style="font-size:13.5px;font-weight:700;color:#ffffff;margin:0;">Koordinator Divisi</h4>
                <span class="online-dot" title="Aktif Siap Koordinasi"></span>
            </div>

            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div style="width:40px;height:40px;border-radius:10px;background:rgba(37,99,235,0.2);color:#60a5fa;display:flex;align-items:center;justify-content:center;font-size:16px;">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div>
                    <strong style="color:#ffffff;font-size:13.5px;display:block;">
                        <?= e($koordinatorDivisi['nama_lengkap'] ?? 'Pengurus ' . $divisiNama) ?>
                    </strong>
                    <span style="font-size:11.5px;color:#94a3b8;">
                        <?= e($koordinatorDivisi['nama_jabatan'] ?? 'Penanggung Jawab Divisi') ?>
                    </span>
                </div>
            </div>

            <?php
            $waNo = preg_replace('/[^0-9]/', '', $koordinatorDivisi['no_hp'] ?? '');
            if (!empty($waNo) && substr($waNo, 0, 1) === '0') {
                $waNo = '62' . substr($waNo, 1);
            }
            ?>
            <?php if (!empty($waNo)): ?>
                <a href="https://wa.me/<?= $waNo ?>" target="_blank" class="btn btn-primary" style="width:100%;font-size:12px;background:#059669;">
                    <i class="fa-brands fa-whatsapp"></i> Hubungi via WhatsApp
                </a>
            <?php else: ?>
                <div style="font-size:12px;color:#94a3b8;background:rgba(255,255,255,0.04);padding:10px;border-radius:8px;text-align:center;">
                    <i class="fa-solid fa-building-columns"></i> Sekretariat PKM Polinela Lantai 2
                </div>
            <?php endif; ?>
        </div>

        <!-- Info Dispensasi Akademik -->
        <div class="card" style="padding:16px;background:rgba(56,189,248,0.06);border-color:rgba(56,189,248,0.2);">
            <div style="display:flex;align-items:flex-start;gap:10px;">
                <i class="fa-solid fa-circle-info" style="color:#38bdf8;font-size:16px;margin-top:2px;"></i>
                <div style="font-size:12px;line-height:1.5;">
                    <strong style="color:#ffffff;display:block;margin-bottom:2px;">Dispensasi Kejuaraan &amp; Latihan</strong>
                    Surat izin latihan intensif dapat diajukan kepada pembina UKM bila persentase kehadiran berada di atas 80%.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
