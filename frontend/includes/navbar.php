<?php
/**
 * Navbar Bagian Atas (Topbar) Dashboard
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

$namaUser = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$roleUser = ($_SESSION['role'] ?? 'anggota') === 'admin' ? 'Admin / Pengurus' : 'Anggota UKM';
$divisiUser = $_SESSION['nama_divisi'] ?? '';
$inisial = strtoupper(substr($namaUser, 0, 1));
$baseUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/ukm-olahraga';

// Format tanggal hari ini dalam bahasa Indonesia
$hariIndo = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$namaHari = $hariIndo[date('l')] ?? date('l');
$bulanIndo = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun',
    '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
];
$tglFormat = $namaHari . ', ' . date('d') . ' ' . ($bulanIndo[date('m')] ?? date('M')) . ' ' . date('Y');
$navUnreadSpt = 0;
if (($_SESSION['role'] ?? '') === 'anggota' && function_exists('hitung_notifikasi_spt_belum_dibaca')) {
    $__pdoNb = (isset($pdo) && $pdo instanceof PDO) ? $pdo : (function_exists('getDBConnection') ? getDBConnection() : null);
    if ($__pdoNb) {
        $navUnreadSpt = hitung_notifikasi_spt_belum_dibaca($__pdoNb, (int)($_SESSION['id_anggota'] ?? 0));
    }
}
?>
<header class="app-navbar no-print">
    <div class="navbar-left">
        <button type="button" class="btn-sidebar-toggle" id="sidebarToggleBtn" aria-label="Buka Navigasi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="navbar-page-info">
            <h1 class="navbar-page-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
            <span class="navbar-date"><?= $tglFormat ?> &bull; <span class="tag-semester">TA 2026/2027 (Ganjil)</span></span>
        </div>
    </div>

    <div class="navbar-right">
        <?php if (($_SESSION['role'] ?? '') === 'anggota'): ?>
            <a href="<?= $baseUrl ?>/anggota/notifikasi_spt.php" class="navbar-notif-btn" title="Notifikasi SPT<?= $navUnreadSpt > 0 ? ' (' . $navUnreadSpt . ' belum dibaca)' : '' ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if ($navUnreadSpt > 0): ?>
                    <span class="navbar-notif-badge"><?= $navUnreadSpt ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <?php if (!empty($divisiUser)): ?>
            <span class="navbar-cabor-badge">
                <span class="pulse-indicator"></span> <?= e($divisiUser) ?>
            </span>
        <?php endif; ?>

        <span class="role-pill <?= ($_SESSION['role'] ?? '') === 'admin' ? 'role-pill-admin' : 'role-pill-anggota' ?>">
            <?= e($roleUser) ?>
        </span>

        <div class="user-profile-chip">
            <div class="user-avatar">
                <?= e($inisial) ?>
            </div>
            <div class="user-meta">
                <span class="user-name"><?= e($namaUser) ?></span>
                <span class="user-sub"><?= e($divisiUser ?: $roleUser) ?></span>
            </div>
        </div>
    </div>
</header>
