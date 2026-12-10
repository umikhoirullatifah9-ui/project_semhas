<?php
/**
 * Sidebar Navigasi Berdasarkan Role Pengguna (Admin / Anggota)
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

$role = $_SESSION['role'] ?? 'anggota';
$activeMenu = $activeMenu ?? 'dashboard';
$baseUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/ukm-olahraga';
$logoUrl = $baseUrl . '/assets/img/logo-ukm-olahraga.png';
$namaUser = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$inisial = strtoupper(substr($namaUser, 0, 1));
$divisiUser = $_SESSION['nama_divisi'] ?? ($role === 'admin' ? 'Pengurus Inti' : 'Anggota UKM');
$unreadSptCount = 0;
if ($role !== 'admin' && function_exists('hitung_notifikasi_spt_belum_dibaca')) {
    $__pdoSb = (isset($pdo) && $pdo instanceof PDO) ? $pdo : (function_exists('getDBConnection') ? getDBConnection() : null);
    if ($__pdoSb) {
        $unreadSptCount = hitung_notifikasi_spt_belum_dibaca($__pdoSb, (int)($_SESSION['id_anggota'] ?? 0));
    }
}
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <a href="<?= $role === 'admin' ? $baseUrl . '/admin/dashboard.php' : $baseUrl . '/anggota/dashboard.php' ?>" class="sidebar-brand-link">
            <img src="<?= $logoUrl ?>" alt="Logo UKM" style="width:38px;height:38px;object-fit:contain;flex-shrink:0;border-radius:50%;background:rgba(37,99,235,0.2);padding:2px;">
            <div class="sidebar-brand-text">
                <span class="sidebar-title">UKM OLAHRAGA</span>
                <span class="sidebar-subtitle"><?= $role === 'admin' ? 'Polinela • Admin/Pengurus' : 'Polinela • Anggota' ?></span>
            </div>
        </a>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Tutup Menu">&times;</button>
    </div>

    <div class="sidebar-menu-wrap">
        <?php if ($role === 'admin'): ?>
            <div class="sidebar-section-label">RINGKASAN UTAMA</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/dashboard.php" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Dashboard Admin</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-label">MASTER ORGANISASI</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/anggota/index.php" class="sidebar-link <?= $activeMenu === 'anggota' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Data Anggota</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/anggota/spt.php" class="sidebar-link <?= $activeMenu === 'spt' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                        <span>Data SPT Anggota</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/divisi/index.php" class="sidebar-link <?= $activeMenu === 'divisi' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                        <span>Divisi Olahraga</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/jabatan/index.php" class="sidebar-link <?= $activeMenu === 'jabatan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
                        <span>Struktur Jabatan</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-label">KEGIATAN &amp; PRESTASI</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/program_kerja/index.php" class="sidebar-link <?= $activeMenu === 'progja' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="M9 14l2 2 4-4"/></svg>
                        <span>Program Kerja</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/agenda/index.php" class="sidebar-link <?= $activeMenu === 'agenda' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Agenda</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/prestasi/index.php" class="sidebar-link <?= $activeMenu === 'prestasi' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        <span>Manajemen Prestasi</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/dokumentasi/index.php" class="sidebar-link <?= $activeMenu === 'dokumentasi' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Galeri Dokumentasi</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-label">MANAJEMEN ABSENSI</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/absensi/latihan.php" class="sidebar-link <?= $activeMenu === 'absensi_latihan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>Absensi Latihan Rutin</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/absensi/kumpulan.php" class="sidebar-link <?= $activeMenu === 'absensi_kumpulan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Absensi Kumpulan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/absensi/proker.php" class="sidebar-link <?= $activeMenu === 'absensi_proker' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Absensi Program Kerja</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-label">LAPORAN &amp; AKUN</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/laporan/index.php" class="sidebar-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        <span>Laporan &amp; Rekap Data</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/admin/users/index.php" class="sidebar-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span>Kelola Pengguna</span>
                    </a>
                </li>
            </ul>
        <?php else: ?>
            <div class="sidebar-section-label">PORTAL ANGGOTA</div>
            <ul class="sidebar-nav">
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/dashboard.php" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Dashboard Utama</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/profil.php" class="sidebar-link <?= $activeMenu === 'profil' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Profil Atlet Saya</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/notifikasi_spt.php" class="sidebar-link <?= $activeMenu === 'notifikasi_spt' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span style="flex:1;">Notifikasi SPT</span>
                        <?php if ($unreadSptCount > 0): ?>
                            <span style="background:#ef4444;color:#ffffff;font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:999px;line-height:1.2;"><?= $unreadSptCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/agenda.php" class="sidebar-link <?= $activeMenu === 'agenda' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Agenda</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/program_kerja.php" class="sidebar-link <?= $activeMenu === 'progja' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="M9 14l2 2 4-4"/></svg>
                        <span>Program Kerja</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/prestasi.php" class="sidebar-link <?= $activeMenu === 'prestasi' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        <span>Prestasi Mahasiswa</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/dokumentasi.php" class="sidebar-link <?= $activeMenu === 'dokumentasi' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Galeri Kegiatan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/absen_latihan.php" class="sidebar-link <?= $activeMenu === 'absen_latihan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>
                        <span>Absensi Latihan Rutin</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/absen_kumpulan.php" class="sidebar-link <?= $activeMenu === 'absen_kumpulan' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Absensi Kumpulan</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="<?= $baseUrl ?>/anggota/absen_proker.php" class="sidebar-link <?= $activeMenu === 'absen_proker' ? 'active' : '' ?>">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>Absen Program Kerja</span>
                    </a>
                </li>
            </ul>
        <?php endif; ?>
    </div>

    <!-- User Profile & Logout Bottom Box -->
    <div class="sidebar-footer">
        <div class="sidebar-user-chip">
            <div class="user-avatar-small"><?= e($inisial) ?></div>
            <div class="user-meta-small">
                <span class="user-name-small truncate"><?= e($namaUser) ?></span>
                <span class="user-sub-small truncate"><span class="online-dot"></span> <?= e($divisiUser) ?></span>
            </div>
            <a href="<?= $baseUrl ?>/auth/logout.php" class="sidebar-logout-icon" title="Keluar / Logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
