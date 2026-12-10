<?php
/**
 * Portal Depan / Landing Page UKM Olahraga Politeknik Negeri Lampung
 * Sesuai Konsep: Navy Blue, Minimalis, Modern, Bersih, dan Profesional
 * Dilengkapi Logo Resmi UKM Olahraga dan Integrasi Penuh Database MySQL (PDO).
 */

require_once dirname(__DIR__) . '/backend/config/database.php';
require_once BACKEND_PATH . '/helpers/struktur_helper.php';

// Ambil ringkasan statistik nyata dari database untuk ditampilkan di halaman beranda
try {
    $totalAnggota  = (int)$pdo->query("SELECT COUNT(*) FROM anggota WHERE status_keanggotaan = 'Aktif'")->fetchColumn();
    $totalDivisi   = (int)$pdo->query("SELECT COUNT(*) FROM divisi")->fetchColumn();
    $totalKegiatan = (int)$pdo->query("SELECT COUNT(*) FROM kegiatan")->fetchColumn();
    $totalPrestasi = (int)$pdo->query("SELECT COUNT(*) FROM prestasi")->fetchColumn();

    // Ambil daftar divisi dan hitung anggota aktif per divisi
    $divisiList = $pdo->query("
        SELECT d.*, COUNT(a.id_anggota) AS jumlah_anggota
        FROM divisi d
        LEFT JOIN anggota a ON d.id_divisi = a.id_divisi AND a.status_keanggotaan = 'Aktif'
        GROUP BY d.id_divisi
        ORDER BY d.id_divisi ASC
    ")->fetchAll();

    // Ambil prestasi terbaru (maksimal 4)
    $prestasiTerbaru = $pdo->query("
        SELECT p.*, d.nama_divisi
        FROM prestasi p
        LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
        ORDER BY p.tanggal_prestasi DESC
        LIMIT 4
    ")->fetchAll();

    // Ambil data struktur kepengurusan untuk portal beranda
    $baganData               = ambilDataBaganStruktur($pdo, (int)($_GET['periode_struktur'] ?? 0));
    $strukturPeriodeList     = $baganData['periodeList'];
    $strukturSelectedPeriode = $baganData['selectedPeriode'];
    $strukturSelectedId      = $baganData['selectedPeriodeId'];
    $strukturSlots           = $baganData['slots'];
    $strukturKadivList       = $baganData['kadivList'];
    $strukturKadivLeft       = $baganData['kadivLeft'];
    $strukturKadivRight      = $baganData['kadivRight'];
    $strukturCustomRoles     = $baganData['customRoles'];
} catch (PDOException $e) {
    die(renderDatabaseErrorPage($e->getMessage()));
}

// Helper untuk icon emoji cabang olahraga berdasarkan nama/kode divisi
function getCaborIcon($kode, $nama) {
    $text = strtolower($kode . ' ' . $nama);
    if (strpos($text, 'futsal') !== false || strpos($text, 'sepak') !== false) {
        return '⚽';
    } elseif (strpos($text, 'basket') !== false) {
        return '🏀';
    } elseif (strpos($text, 'badminton') !== false || strpos($text, 'bulu tangkis') !== false) {
        return '🏸';
    } elseif (strpos($text, 'voli') !== false) {
        return '🏐';
    } elseif (strpos($text, 'silat') !== false || strpos($text, 'bela diri') !== false) {
        return '🥋';
    } elseif (strpos($text, 'tenis meja') !== false || strpos($text, 'pingpong') !== false) {
        return '🏓';
    } elseif (strpos($text, 'catur') !== false) {
        return '♟️';
    }
    return '🏅';
}

$logoUrl   = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/img/logo-ukm-olahraga.png' : 'assets/img/logo-ukm-olahraga.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UKM OLAHRAGA - Politeknik Negeri Lampung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/landing.css') ?>">
</head>
<body class="landing-body">
    <!-- Navbar Beranda -->
    <header class="landing-navbar">
        <div class="landing-container nav-flex">
            <div class="landing-brand-wrap">
                <a href="<?= BASE_URL ?>/index.php" class="landing-brand">
                    <img src="<?= $logoUrl ?>" alt="Logo UKM Olahraga" class="landing-logo-img">
                    <div>
                        <span class="brand-title">UKM OLAHRAGA</span>
                        <span class="brand-sub">Politeknik Negeri Lampung</span>
                    </div>
                </a>
                <button type="button" class="landing-nav-toggle" id="landingNavToggle" aria-label="Menu Navigasi">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
            </div>

            <nav class="landing-links" id="landingLinks">
                <a href="#beranda">Beranda</a>
                <a href="#struktur">Struktur Organisasi</a>
                <a href="#divisi">Divisi Olahraga</a>
                <a href="#prestasi">Prestasi</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php $dashUrl = ($_SESSION['role'] === 'admin') ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/anggota/dashboard.php'; ?>
                    <a href="<?= $dashUrl ?>" class="btn-portal-login">Dashboard Saya &rarr;</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-portal-login">Login Sistem &rarr;</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Hero Section dengan Background Navy Gradient & Watermark Logo UKM Olahraga Transparan -->
    <section class="landing-hero watermark-hero" id="beranda">
        <div class="landing-container hero-grid">
            <div class="hero-text">
                <div class="hero-brand-badge">
                    <img src="<?= $logoUrl ?>" alt="Logo UKM" class="hero-logo-mini">
                    <span>UKM OLAHRAGA POLITEKNIK NEGERI LAMPUNG</span>
                </div>
                <h1>Wadah Prestasi, Solidaritas, &amp; Sportivitas Mahasiswa Kampus</h1>
                <p>Sistem Informasi Manajemen terintegrasi untuk mengelola data anggota per cabang olahraga, jadwal latihan rutin, kepanitiaan program kerja, pencatatan absensi, dokumentasi, dan arsip prestasi kejuaraan.</p>
                <div class="hero-actions">
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        <?php $dashUrl = ($_SESSION['role'] === 'admin') ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/anggota/dashboard.php'; ?>
                        <a href="<?= $dashUrl ?>" class="btn-hero-primary">
                            <span>Buka Dashboard Saya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn-hero-primary">
                            <span>Masuk Sebagai Pengurus / Anggota</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    <?php endif; ?>
                    <a href="#divisi" class="btn-hero-outline">
                        <span>Jelajahi Divisi Cabang Olahraga</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    </a>
                </div>
            </div>

            <!-- 4 Kartu Statistik Beranda -->
            <div class="hero-stats-panel" id="statistik">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">👥</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalAnggota ?></span>
                        <span class="hero-stat-title">Anggota Aktif</span>
                        <span class="hero-stat-desc">Mahasiswa Terdaftar</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">🏆</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalDivisi ?></span>
                        <span class="hero-stat-title">Divisi Cabor</span>
                        <span class="hero-stat-desc">Cabang Binaan Kampus</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">📅</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalKegiatan ?></span>
                        <span class="hero-stat-title">Program Kerja &amp; Agenda</span>
                        <span class="hero-stat-desc">Kegiatan Terjadwal</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">🥇</div>
                    <div>
                        <span class="hero-stat-num"><?= $totalPrestasi ?></span>
                        <span class="hero-stat-title">Prestasi Kejuaraan</span>
                        <span class="hero-stat-desc">Pencapaian Mahasiswa</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Struktur Kepengurusan Organisasi (Tema Portal Navy Blue & White) -->
    <section class="landing-section" id="struktur">
        <div class="landing-container">
            <div class="section-heading">
                <span class="section-badge">STRUKTUR KEPENGURUSAN</span>
                <h2>Struktur Organisasi UKM Olahraga</h2>
                <p>
                    <?php if (!empty($strukturSelectedPeriode)): ?>
                        <?= e($strukturSelectedPeriode['nama_periode']) ?> &bull; Tahun <?= e((string)$strukturSelectedPeriode['tahun_mulai']) ?>/<?= e((string)$strukturSelectedPeriode['tahun_selesai']) ?>
                    <?php else: ?>
                        Susunan hierarki kepengurusan UKM Olahraga Politeknik Negeri Lampung.
                    <?php endif; ?>
                </p>
                <?php if (count($strukturPeriodeList) > 1): ?>
                    <div class="porg-periode-tabs">
                        <?php foreach ($strukturPeriodeList as $per): ?>
                            <a href="?periode_struktur=<?= (int)$per['id_periode'] ?>#struktur" class="porg-periode-pill<?= (int)$per['id_periode'] === $strukturSelectedId ? ' active' : '' ?>">
                                <span><?= e($per['nama_periode']) ?></span>
                                <span>(<?= $per['status'] === 'Aktif' ? 'Aktif' : 'Arsip' ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="portal-org-card">
                <div class="porg-mobile-toolbar">
                    <button type="button" class="porg-tool-btn active" id="btnPorgToggleView">Tampilan Daftar Mobile</button>
                    <button type="button" class="porg-tool-btn" id="btnPorgToggleZoom">Zoom: Pas Layar</button>
                </div>

                <!-- Tampilan Daftar Hierarki Khusus Layar Kecil -->
                <div class="porg-mobile-tree">
                    <div class="porg-m-group">Pimpinan &amp; Pengurus Inti</div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['pembina']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['pembina']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node indent demis">
                        <div class="porg-m-role">Demisioner</div>
                        <div class="porg-m-name" style="font-size:12.5px;font-weight:500;color:#64748b;">Garis Koordinasi</div>
                    </div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['ketua_umum']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['ketua_umum']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['wakil_ketua']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['wakil_ketua']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['sekretaris_umum']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['sekretaris_umum']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node indent">
                        <div class="porg-m-role"><?= e($strukturSlots['staff_sekretaris']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['staff_sekretaris']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['bendahara_umum']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['bendahara_umum']['pemegang']) ?></div>
                    </div>
                    <div class="porg-m-node indent">
                        <div class="porg-m-role"><?= e($strukturSlots['staff_bendahara']['title']) ?></div>
                        <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots['staff_bendahara']['pemegang']) ?></div>
                    </div>

                    <div class="porg-m-group">Kapuslitbang &amp; Departemen</div>
                    <?php foreach (['kapuslitbang', 'dept_sarpras', 'dept_pembinaan', 'dept_kompetisi', 'dept_kominfo'] as $dKey): ?>
                        <div class="porg-m-node">
                            <div class="porg-m-role"><?= e($strukturSlots[$dKey]['title']) ?></div>
                            <div class="porg-m-name"><?= formatNamaPemegangHtml($strukturSlots[$dKey]['pemegang']) ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="porg-m-group">Kepala Divisi</div>
                    <?php foreach ($strukturKadivList as $kd): ?>
                        <div class="porg-m-node">
                            <div class="porg-m-role"><?= e($kd['title']) ?></div>
                            <div class="porg-m-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="porg-m-group">Keanggotaan</div>
                    <div class="porg-m-node">
                        <div class="porg-m-role"><?= e($strukturSlots['anggota_aktif']['title']) ?></div>
                        <div class="porg-m-name"><?= (int)$strukturSlots['anggota_aktif']['total'] ?> Anggota Terdaftar</div>
                    </div>

                    <?php if (!empty($strukturCustomRoles)): ?>
                        <div class="porg-m-group">Jabatan Tambahan</div>
                        <?php foreach ($strukturCustomRoles as $cr): ?>
                            <div class="porg-m-node">
                                <div class="porg-m-role"><?= e($cr['title']) ?></div>
                                <div class="porg-m-name"><?= formatNamaPemegangHtml($cr['pemegang']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Bagan Visual Organisasi -->
                <div class="porg-viewport" id="porgViewport">
                    <div class="porg-fit-spacer" id="porgFitSpacer">
                        <div class="porg-scale-wrap" id="porgScaleWrap">
                            <div class="porg-canvas" id="porgCanvas">
                                <svg id="portalOrgLines" xmlns="http://www.w3.org/2000/svg"></svg>

                                <div class="porg-layer">
                                    <!-- Baris 1: Pembina & Demisioner -->
                                    <div class="porg-row-center porg-row-pembina">
                                        <div class="porg-box porg-tone-navy porg-box-main" id="pbox-pembina">
                                            <div class="porg-box-title"><?= e($strukturSlots['pembina']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['pembina']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-demisioner" id="pbox-demisioner">Demisioner</div>
                                    </div>

                                    <!-- Baris 2: Ketua Umum -->
                                    <div class="porg-row-center porg-row-ketua">
                                        <div class="porg-box porg-tone-navy porg-box-main" id="pbox-ketua">
                                            <div class="porg-box-title"><?= e($strukturSlots['ketua_umum']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['ketua_umum']['pemegang']) ?></div>
                                        </div>
                                    </div>

                                    <!-- Baris 3: Wakil Ketua Umum -->
                                    <div class="porg-row-center porg-row-wakil">
                                        <div class="porg-box porg-tone-navy porg-box-main" id="pbox-wakil">
                                            <div class="porg-box-title"><?= e($strukturSlots['wakil_ketua']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['wakil_ketua']['pemegang']) ?></div>
                                        </div>
                                    </div>

                                    <!-- Baris 4: Sekretaris Umum & Bendahara Umum -->
                                    <div class="porg-row-pair">
                                        <div class="porg-box porg-tone-blue porg-box-pair" id="pbox-sekretaris">
                                            <div class="porg-box-title"><?= e($strukturSlots['sekretaris_umum']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['sekretaris_umum']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-blue porg-box-pair" id="pbox-bendahara">
                                            <div class="porg-box-title"><?= e($strukturSlots['bendahara_umum']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['bendahara_umum']['pemegang']) ?></div>
                                        </div>
                                    </div>

                                    <!-- Baris 5: Staff Kesekretariatan & Staff Bendahara -->
                                    <div class="porg-row-pair porg-row-pair-staff">
                                        <div class="porg-box porg-tone-blue porg-box-pair" id="pbox-staff-sek">
                                            <div class="porg-box-title"><?= e($strukturSlots['staff_sekretaris']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['staff_sekretaris']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-blue porg-box-pair" id="pbox-staff-ben">
                                            <div class="porg-box-title"><?= e($strukturSlots['staff_bendahara']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['staff_bendahara']['pemegang']) ?></div>
                                        </div>
                                    </div>

                                    <!-- Baris 6: 4 Departemen & Kapuslitbang di tengah -->
                                    <div class="porg-row-dept">
                                        <div class="porg-box porg-tone-blue porg-dept" id="pbox-dept-sarpras">
                                            <div class="porg-box-title"><?= e($strukturSlots['dept_sarpras']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['dept_sarpras']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-blue porg-dept" id="pbox-dept-pembinaan">
                                            <div class="porg-box-title"><?= e($strukturSlots['dept_pembinaan']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['dept_pembinaan']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-navy porg-dept" id="pbox-kapuslitbang">
                                            <div class="porg-box-title"><?= e($strukturSlots['kapuslitbang']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['kapuslitbang']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-blue porg-dept" id="pbox-dept-kompetisi">
                                            <div class="porg-box-title"><?= e($strukturSlots['dept_kompetisi']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['dept_kompetisi']['pemegang']) ?></div>
                                        </div>
                                        <div class="porg-box porg-tone-blue porg-dept" id="pbox-dept-kominfo">
                                            <div class="porg-box-title"><?= e($strukturSlots['dept_kominfo']['title']) ?></div>
                                            <div class="porg-box-name"><?= formatNamaPemegangHtml($strukturSlots['dept_kominfo']['pemegang']) ?></div>
                                        </div>
                                    </div>

                                    <!-- Baris 7: Kepala Divisi (3 Kiri & 3 Kanan Mengapit Sumbu Tengah) -->
                                    <div class="porg-row-kadiv">
                                        <div class="porg-kadiv-side" style="grid-template-columns: repeat(<?= max(1, count($strukturKadivLeft)) ?>, minmax(0, 1fr));">
                                            <?php foreach ($strukturKadivLeft as $kd): ?>
                                                <div class="porg-box porg-tone-sky porg-kadiv porg-kadiv-box">
                                                    <div class="porg-box-title"><?= e($kd['title']) ?></div>
                                                    <div class="porg-box-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="porg-kadiv-side" style="grid-template-columns: repeat(<?= max(1, count($strukturKadivRight)) ?>, minmax(0, 1fr));">
                                            <?php foreach ($strukturKadivRight as $kd): ?>
                                                <div class="porg-box porg-tone-sky porg-kadiv porg-kadiv-box">
                                                    <div class="porg-box-title"><?= e($kd['title']) ?></div>
                                                    <div class="porg-box-name"><?= formatNamaPemegangHtml($kd['pemegang']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Baris 8: Anggota Aktif UKM Olahraga -->
                                    <div class="porg-row-center">
                                        <div class="porg-anggota-aktif" id="pbox-anggota-aktif">
                                            <?= e($strukturSlots['anggota_aktif']['title']) ?>
                                            <?php if ((int)$strukturSlots['anggota_aktif']['total'] > 0): ?>
                                                <span style="font-weight:500;font-size:12px;color:#93c5fd;">(<?= (int)$strukturSlots['anggota_aktif']['total'] ?> Anggota)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($strukturCustomRoles)): ?>
                                        <div class="porg-extra-roles">
                                            <?php foreach ($strukturCustomRoles as $cr): ?>
                                                <div class="porg-box porg-tone-blue porg-box-extra">
                                                    <div class="porg-box-title"><?= e($cr['title']) ?></div>
                                                    <div class="porg-box-name"><?= formatNamaPemegangHtml($cr['pemegang']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Divisi Cabang Olahraga (Grid 3 Kolom) -->
    <section class="landing-section landing-section-alt" id="divisi">
        <div class="landing-container">
            <div class="section-heading">
                <span class="section-badge">DIVISI CABANG OLAHRAGA</span>
                <h2>Cabang Olahraga Binaan UKM</h2>
                <p>Setiap divisi memiliki jadwal latihan rutin terstruktur dan koordinator pengurus masing-masing.</p>
            </div>
            <div class="landing-grid-3">
                <?php foreach ($divisiList as $div): ?>
                    <div class="cabor-card">
                        <div>
                            <div class="cabor-card-header">
                                <div class="cabor-icon-box">
                                    <?= getCaborIcon($div['kode_divisi'], $div['nama_divisi']) ?>
                                </div>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <span class="badge badge-info"><?= e($div['kode_divisi']) ?></span>
                                    <span class="badge badge-primary"><?= (int)$div['jumlah_anggota'] ?> Anggota</span>
                                </div>
                            </div>
                            <h3 class="cabor-title"><?= e($div['nama_divisi']) ?></h3>
                            <p class="cabor-desc"><?= e($div['deskripsi'] ?: 'Divisi pembinaan prestasi dan kebugaran mahasiswa.') ?></p>
                        </div>
                        <div class="cabor-schedule-box">
                            <span>📅</span>
                            <span><strong>Jadwal:</strong> <?= e($div['jadwal_rutin'] ?: 'Menyesuaikan agenda pengurus') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Prestasi Kejuaraan & Dokumentasi -->
    <section class="landing-section" id="prestasi">
        <div class="landing-container">
            <div class="section-heading">
                <span class="section-badge">HALL OF FAME</span>
                <h2>Pencapaian &amp; Dokumentasi Prestasi</h2>
                <p>Catatan medali dan torehan prestasi atlet mahasiswa UKM Olahraga Politeknik Negeri Lampung.</p>
            </div>

            <?php if (empty($prestasiTerbaru)): ?>
                <div class="empty-state" style="padding:36px 20px;text-align:center;color:#64748b;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;">
                    <div style="font-size:32px;margin-bottom:8px;">🏆</div>
                    <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Belum Ada Data Prestasi</div>
                    <div style="font-size:13px;">Arsip prestasi kejuaraan akan ditampilkan di sini.</div>
                </div>
            <?php else: ?>
                <div class="landing-split-2" style="gap:20px;">
                    <?php foreach ($prestasiTerbaru as $pres): ?>
                        <div class="prestasi-item-card" style="margin-bottom:0;">
                            <?php if (!empty($pres['foto_dokumentasi']) && file_exists(__DIR__ . '/uploads/prestasi/' . $pres['foto_dokumentasi'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" alt="Dokumentasi Prestasi" class="prestasi-thumb">
                            <?php else: ?>
                                <div class="prestasi-trophy-placeholder">🏆</div>
                            <?php endif; ?>
                            <div class="prestasi-info">
                                <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
                                    <span class="badge badge-success"><?= e($pres['peringkat']) ?></span>
                                    <span class="badge badge-info">Tingkat <?= e($pres['tingkat_kompetisi']) ?></span>
                                    <?php if (!empty($pres['nama_divisi'])): ?>
                                        <span class="badge badge-secondary"><?= e($pres['nama_divisi']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h4><?= e($pres['nama_prestasi']) ?></h4>
                                <p><strong><?= e($pres['nama_peraih']) ?></strong> &bull; <?= e($pres['nama_kompetisi']) ?> (<?= format_tanggal($pres['tanggal_prestasi']) ?>)</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer Landing -->
    <footer class="landing-footer">
        <div class="landing-container footer-inner">
            <div style="display:flex;align-items:center;gap:12px;">
                <img src="<?= $logoUrl ?>" alt="Logo UKM Olahraga" style="width:36px;height:36px;object-fit:contain;">
                <div>
                    <strong style="color:#ffffff;display:block;font-size:14px;">UKM OLAHRAGA POLITEKNIK NEGERI LAMPUNG</strong>
                    <span style="font-size:12.5px;color:#94a3b8;">&copy; <?= date('Y') ?> UKM Olahraga Polinela. Hak Cipta Dilindungi.</span>
                </div>
            </div>
            <div style="font-size:12.5px;color:#64748b;">
                PHP Native &bull; MySQL &bull; Vanilla JavaScript
            </div>
        </div>
    </footer>

    <!-- Script Portal Beranda & Bagan Struktur -->
    <script src="<?= asset_url('assets/js/landing.js') ?>"></script>
</body>
</html>
