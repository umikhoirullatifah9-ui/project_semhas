<?php
/**
 * Portal Depan / Landing Page UKM Olahraga Politeknik Negeri Lampung
 * Sesuai Konsep: Navy Blue, Minimalis, Modern, Bersih, dan Profesional
 * Dilengkapi Logo Resmi UKM Olahraga dan Integrasi Penuh Database MySQL (PDO).
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/struktur_helper.php';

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

    // Ambil kegiatan / agenda mendatang (maksimal 4)
    $kegiatanMendatang = $pdo->query("
        SELECT k.*, d.nama_divisi
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        ORDER BY k.tanggal DESC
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
$heroBgUrl = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/img/hero-ukm-olahraga.jpg' : 'assets/img/hero-ukm-olahraga.jpg';
$cssUrl    = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/css/style.css?v=' . time() : 'assets/css/style.css?v=' . time();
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
    <link rel="stylesheet" href="<?= $cssUrl ?>">
    <style>
        /* ==========================================================================
           LANDING PAGE MASTER STYLESHEET (UKM OLAHRAGA POLINELA)
           Tema: Navy Blue, Bersih, Modern, Terstruktur, Responsif
           ========================================================================== */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            scroll-behavior: smooth;
            overflow-x: clip;
        }
        section[id], div[id] {
            scroll-margin-top: 84px;
        }
        body.landing-body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            overflow-x: clip;
        }

        .landing-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            width: 100%;
        }

        /* 1. NAVBAR PORTAL */
        .landing-navbar {
            background: rgba(15, 23, 42, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .nav-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .landing-brand-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .landing-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #ffffff;
            text-decoration: none;
        }
        .landing-logo-img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            flex-shrink: 0;
            border-radius: 50%;
        }
        .brand-title {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.5px;
            color: #ffffff;
            line-height: 1.2;
        }
        .brand-sub {
            display: block;
            font-size: 11.5px;
            color: #93c5fd;
            font-weight: 500;
        }
        .landing-nav-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #ffffff;
            padding: 8px;
            border-radius: 8px;
            cursor: pointer;
        }
        .landing-links {
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .landing-links a:not(.btn) {
            color: #cbd5e1;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .landing-links a:not(.btn):hover {
            color: #38bdf8;
        }
        .btn-portal-login {
            background: #2563eb;
            color: #ffffff !important;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }
        .btn-portal-login:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.45);
        }

        /* 2. HERO SECTION */
        .landing-hero {
            background-color: #090d16;
            background-image:
                linear-gradient(105deg, rgba(9, 13, 22, 0.68) 0%, rgba(15, 23, 42, 0.45) 50%, rgba(15, 23, 42, 0.32) 100%),
                url('<?= $heroBgUrl ?>');
            background-size: cover;
            background-position: center 72%;
            background-repeat: no-repeat;
            color: #ffffff;
            padding: 68px 0 76px;
            position: relative;
            overflow: hidden;
        }
        .watermark-hero::before,
        .watermark-hero::after {
            display: none !important;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 48px;
            align-items: center;
            position: relative;
            z-index: 2;
        }
        .hero-brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(30, 58, 138, 0.5);
            border: 1px solid rgba(59, 130, 246, 0.45);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            color: #93c5fd;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
        }
        .hero-logo-mini {
            width: 22px;
            height: 22px;
            object-fit: contain;
            border-radius: 50%;
        }
        .hero-text h1 {
            font-family: 'Poppins', sans-serif;
            font-size: clamp(24px, 3.8vw, 40px);
            font-weight: 800;
            line-height: 1.22;
            color: #ffffff;
            margin: 0 0 18px;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 14px rgba(0, 0, 0, 0.45);
        }
        .hero-text p {
            font-size: 15px;
            color: #e2e8f0;
            line-height: 1.7;
            margin: 0 0 32px;
            max-width: 580px;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.45);
        }
        .hero-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .btn-hero-primary {
            background: #2563eb;
            color: #ffffff;
            padding: 13px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            border: 1px solid #3b82f6;
        }
        .btn-hero-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.5);
        }
        .btn-hero-outline {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.24);
            padding: 13px 22px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        .btn-hero-outline:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.45);
            transform: translateY(-2px);
        }

        /* 3. HERO STAT CARDS (4 CARDS) */
        .hero-stats-panel {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .hero-stat-card {
            background: rgba(15, 23, 42, 0.58);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 14px;
            padding: 20px 18px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: all 0.2s ease;
        }
        .hero-stat-card:hover {
            transform: translateY(-3px);
            background: rgba(15, 23, 42, 0.72);
            border-color: rgba(255, 255, 255, 0.34);
        }
        .hero-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: rgba(37, 99, 235, 0.3);
            border: 1px solid rgba(96, 165, 250, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .hero-stat-num {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.1;
        }
        .hero-stat-title {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #93c5fd;
            margin-top: 3px;
        }
        .hero-stat-desc {
            display: block;
            font-size: 11.5px;
            color: #cbd5e1;
            margin-top: 2px;
        }

        /* 4. SECTION HEADING & BADGES */
        .landing-section {
            padding: 72px 0;
        }
        .landing-section-alt {
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        .section-heading {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 46px;
        }
        .section-heading-left {
            margin-bottom: 24px;
        }
        .section-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            color: #2563eb;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 4px 12px;
            border-radius: 999px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .section-heading h2, .section-heading-left h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 10px;
        }
        .section-heading p, .section-heading-left p {
            font-size: 14.5px;
            color: #64748b;
            line-height: 1.6;
            margin: 0;
        }

        /* 5. CABOR CARD GRID (3 KOLOM DESKTOP) */
        .landing-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }
        .cabor-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 26px;
            box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.2s ease;
        }
        .cabor-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px -4px rgba(37, 99, 235, 0.14);
            border-color: #93c5fd;
        }
        .cabor-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .cabor-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        .cabor-title {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 8px;
        }
        .cabor-desc {
            font-size: 13.5px;
            color: #64748b;
            line-height: 1.6;
            margin: 0 0 20px;
            flex-grow: 1;
        }
        .cabor-schedule-box {
            padding: 10px 14px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #334155;
        }

        /* 6. AGENDA & PRESTASI SPLIT 2 */
        .landing-split-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 36px;
        }
        .agenda-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            gap: 16px;
            align-items: flex-start;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: all 0.15s ease;
        }
        .agenda-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
            border-color: #93c5fd;
        }
        .agenda-date-box {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #0f172a, #1e3a8a);
            color: #ffffff;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            text-align: center;
        }
        .agenda-date-box .day {
            font-size: 18px;
            font-weight: 700;
            line-height: 1;
        }
        .agenda-date-box .month {
            font-size: 10.5px;
            text-transform: uppercase;
            color: #93c5fd;
            margin-top: 3px;
        }
        .agenda-info h4 {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 3px;
        }
        .agenda-info p {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
        }

        .prestasi-item-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            gap: 16px;
            align-items: center;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            transition: all 0.15s ease;
        }
        .prestasi-item-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
            border-color: #93c5fd;
        }
        .prestasi-thumb {
            width: 64px;
            height: 64px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
        }
        .prestasi-trophy-placeholder {
            width: 64px;
            height: 64px;
            border-radius: 10px;
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }
        .prestasi-info {
            flex-grow: 1;
        }
        .prestasi-info h4 {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 4px 0 3px;
        }
        .prestasi-info p {
            font-size: 12.5px;
            color: #64748b;
            margin: 0;
        }

        /* BADGES */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .badge-primary {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
        }
        .badge-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .badge-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .badge-info {
            background: #f0f9ff;
            color: #0284c7;
            border: 1px solid #bae6fd;
        }

        /* 7. FOOTER PORTAL */
        .landing-footer {
            background: #0f172a;
            color: #94a3b8;
            padding: 32px 0;
            font-size: 13.5px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        /* 7b. STRUKTUR ORGANISASI PORTAL (TEMA NAVY BLUE & WHITE) */
        .porg-periode-tabs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
        }
        .porg-periode-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.16s ease;
        }
        .porg-periode-pill:hover {
            border-color: #2563eb;
            color: #1d4ed8;
            background: #eff6ff;
        }
        .porg-periode-pill.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }
        .portal-org-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 24px 18px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .porg-mobile-toolbar {
            display: none;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .porg-tool-btn {
            flex: 1 1 0;
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }
        .porg-tool-btn.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .porg-viewport {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 6px;
        }
        .porg-fit-spacer {
            margin: 0 auto;
        }
        .porg-scale-wrap {
            width: 820px;
            transform-origin: top left;
        }
        .porg-canvas {
            position: relative;
            width: 820px;
            padding: 6px 0 10px;
            margin: 0 auto;
        }
        #portalOrgLines {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
            overflow: visible;
        }
        .porg-layer {
            position: relative;
            z-index: 2;
        }
        .porg-box {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            overflow-wrap: break-word;
            word-break: normal;
        }
        .porg-box-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 12.5px;
            line-height: 1.25;
            padding: 7px 10px;
            color: #ffffff;
        }
        .porg-box-name {
            font-size: 12.5px;
            font-weight: 600;
            color: #0f172a;
            padding: 8px 10px;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.35;
        }
        .porg-box .empty-holder {
            color: #94a3b8;
            font-style: italic;
            font-weight: 500;
        }
        .porg-tone-navy { border-color: #1e3a8a; }
        .porg-tone-navy .porg-box-title { background: linear-gradient(135deg, #0f172a, #1e3a8a); }
        .porg-tone-blue { border-color: #2563eb; }
        .porg-tone-blue .porg-box-title { background: linear-gradient(135deg, #1d4ed8, #2563eb); }
        .porg-tone-sky { border-color: #0284c7; }
        .porg-tone-sky .porg-box-title { background: linear-gradient(135deg, #0369a1, #0284c7); }

        .porg-row-center {
            display: flex;
            justify-content: center;
            position: relative;
        }
        .porg-box-main { width: 224px; }
        .porg-row-pembina { margin-bottom: 42px; }
        .porg-demisioner {
            position: absolute;
            right: 44px;
            bottom: -31px;
            width: 132px;
            padding: 7px 12px;
            border: 1.5px dashed #64748b;
            border-radius: 10px;
            background: #f8fafc;
            color: #334155;
            font-size: 12.5px;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        }
        .porg-row-ketua { margin-bottom: 18px; }
        .porg-row-wakil { margin-bottom: 22px; }
        .porg-row-pair {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            padding: 0 56px;
            margin-bottom: 28px;
        }
        .porg-row-pair-staff { margin-bottom: 36px; }
        .porg-box-pair { width: 224px; }

        .porg-row-dept {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            align-items: stretch;
            margin-bottom: 34px;
        }
        .porg-dept {
            display: flex;
            flex-direction: column;
        }
        .porg-dept .porg-box-title {
            font-size: 11px;
            padding: 6px 6px;
            min-height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .porg-dept .porg-box-name {
            font-size: 11.5px;
            padding: 7px 6px;
            flex: 1;
        }

        .porg-row-kadiv {
            display: flex;
            align-items: stretch;
            justify-content: center;
            gap: 24px;
            padding: 0 4px;
            margin-bottom: 34px;
        }
        .porg-kadiv-side {
            flex: 1 1 0;
            display: grid;
            gap: 8px;
        }
        .porg-kadiv {
            display: flex;
            flex-direction: column;
        }
        .porg-kadiv .porg-box-title {
            font-size: 11.5px;
            padding: 6px 5px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .porg-kadiv .porg-box-name {
            font-size: 11.5px;
            padding: 8px 5px;
            min-height: 58px;
            flex: 1;
        }

        .porg-anggota-aktif {
            width: 360px;
            background: linear-gradient(135deg, #0f172a, #1e3a8a);
            color: #ffffff;
            border: 1.5px solid #0f172a;
            border-radius: 10px;
            padding: 10px 18px;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 13.5px;
            text-align: center;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.14);
        }
        .porg-extra-roles {
            margin-top: 18px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .porg-box-extra { width: 185px; }

        /* Daftar Hierarki Mobile */
        .porg-mobile-tree {
            display: none;
        }
        .porg-m-group {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #2563eb;
            margin: 14px 0 8px;
        }
        .porg-m-node {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1e3a8a;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            background: #f8fafc;
        }
        .porg-m-node.indent {
            margin-left: 14px;
            border-left-color: #2563eb;
            background: #ffffff;
        }
        .porg-m-node.demis {
            border-left-style: dashed;
            border-left-color: #64748b;
        }
        .porg-m-role {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
        }
        .porg-m-name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }

        @media (max-width: 860px) {
            .portal-org-card {
                padding: 14px 12px;
            }
            .porg-mobile-toolbar {
                display: flex;
            }
            body.porg-show-mobile .porg-viewport {
                display: none;
            }
            body.porg-show-mobile .porg-mobile-tree {
                display: block;
            }
            body.porg-show-mobile #btnPorgToggleZoom {
                display: none;
            }
        }

        /* 8. RESPONSIVE MEDIA QUERIES */
        @media (max-width: 992px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 36px;
            }
            .landing-grid-3 {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            .landing-split-2 {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .landing-links {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: flex-start;
                padding-top: 14px;
                gap: 12px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
            .landing-links.open {
                display: flex;
            }
            .landing-links a:not(.btn) {
                width: 100%;
                padding: 8px 0;
            }
            .landing-links .btn-portal-login {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
            .landing-nav-toggle {
                display: inline-flex;
            }
            .landing-hero {
                background-position: center 65%;
            }
        }

        @media (max-width: 768px) {
            .landing-section {
                padding: 48px 0;
            }
            .landing-hero {
                padding: 52px 0 60px;
            }
            .landing-grid-3 {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .hero-stats-panel {
                gap: 12px;
            }
            .section-heading {
                margin-bottom: 32px;
            }
            .section-heading h2, .section-heading-left h2 {
                font-size: 22px;
            }
        }

        @media (max-width: 576px) {
            .landing-container {
                padding: 0 16px;
            }
            .cabor-card {
                padding: 20px;
            }
            .footer-inner {
                justify-content: center;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .landing-hero {
                padding: 40px 0 48px;
            }
            .hero-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .btn-hero-primary, .btn-hero-outline {
                width: 100%;
                justify-content: center;
            }
            .hero-stat-card {
                padding: 15px 13px;
                gap: 10px;
            }
            .hero-stat-num {
                font-size: 23px;
            }
            .agenda-card {
                flex-direction: column;
            }
            .agenda-date-box {
                width: 100%;
                height: 42px;
                flex-direction: row;
                gap: 8px;
            }
        }

        @media (max-width: 380px) {
            .hero-stats-panel {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                <a href="#proker">Program Kerja</a>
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

    <!-- Agenda Kegiatan & Prestasi dengan Foto Dokumentasi -->
    <section class="landing-section" id="proker">
        <div class="landing-container">
            <div class="landing-split-2">
                <!-- Kolom Kiri: Agenda & Program Kerja -->
                <div>
                    <div class="section-heading-left">
                        <span class="section-badge">AGENDA &amp; PROGRAM KERJA</span>
                        <h2>Kegiatan &amp; Latihan Terbaru</h2>
                        <p>Aktivitas kepengurusan, latihan gabungan, dan turnamen mendatang.</p>
                    </div>
                    <div>
                        <?php if (empty($kegiatanMendatang)): ?>
                            <div class="empty-state" style="padding:32px 20px;text-align:center;color:#64748b;">
                                <div style="font-size:32px;margin-bottom:8px;">📅</div>
                                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Belum Ada Agenda Terdekat</div>
                                <div style="font-size:13px;">Agenda kegiatan baru akan segera diumumkan oleh pengurus.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($kegiatanMendatang as $keg): ?>
                                <div class="agenda-card">
                                    <div class="agenda-date-box">
                                        <span class="day"><?= date('d', strtotime($keg['tanggal'])) ?></span>
                                        <span class="month"><?= date('M Y', strtotime($keg['tanggal'])) ?></span>
                                    </div>
                                    <div class="agenda-info" style="flex-grow:1;">
                                        <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
                                            <span class="badge badge-primary"><?= e($keg['jenis_kegiatan']) ?></span>
                                            <span class="badge badge-secondary"><?= e($keg['nama_divisi'] ?? 'Semua Divisi') ?></span>
                                        </div>
                                        <h4><?= e($keg['nama_kegiatan']) ?></h4>
                                        <p>📍 <?= e($keg['lokasi']) ?> &bull; ⏰ <?= substr($keg['waktu_mulai'], 0, 5) ?> - <?= substr($keg['waktu_selesai'], 0, 5) ?> WIB</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Kolom Kanan: Prestasi Kejuaraan & Dokumentasi -->
                <div id="prestasi">
                    <div class="section-heading-left">
                        <span class="section-badge">HALL OF FAME</span>
                        <h2>Pencapaian &amp; Dokumentasi Prestasi</h2>
                        <p>Catatan medali dan torehan prestasi atlet mahasiswa UKM Olahraga.</p>
                    </div>
                    <div>
                        <?php if (empty($prestasiTerbaru)): ?>
                            <div class="empty-state" style="padding:32px 20px;text-align:center;color:#64748b;">
                                <div style="font-size:32px;margin-bottom:8px;">🏆</div>
                                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Belum Ada Data Prestasi</div>
                                <div style="font-size:13px;">Arsip prestasi kejuaraan akan ditampilkan di sini.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($prestasiTerbaru as $pres): ?>
                                <div class="prestasi-item-card">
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
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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

    <!-- Script Hamburger Toggle Responsive -->
    <script>
        const navToggle = document.getElementById('landingNavToggle');
        const navLinks = document.getElementById('landingLinks');
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function () {
                navLinks.classList.toggle('open');
            });
            navLinks.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    navLinks.classList.remove('open');
                });
            });
        }

        function gambarGarisPortal() {
            const canvas = document.getElementById('porgCanvas');
            const svg = document.getElementById('portalOrgLines');
            if (!canvas || !svg) return;

            const cRect = canvas.getBoundingClientRect();
            if (cRect.width === 0 || cRect.height === 0) return;

            const w = Math.max(1, Math.round(cRect.width));
            const h = Math.max(1, Math.round(cRect.height));
            svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
            svg.setAttribute('width', w);
            svg.setAttribute('height', h);
            while (svg.firstChild) {
                svg.removeChild(svg.firstChild);
            }

            function rectOf(el) {
                const r = el.getBoundingClientRect();
                return {
                    left: r.left - cRect.left,
                    right: r.right - cRect.left,
                    top: r.top - cRect.top,
                    bottom: r.bottom - cRect.top,
                    cx: (r.left + r.right) / 2 - cRect.left,
                    cy: (r.top + r.bottom) / 2 - cRect.top
                };
            }
            function box(id) {
                const el = document.getElementById(id);
                return el ? rectOf(el) : null;
            }
            function line(x1, y1, x2, y2, dashed) {
                const l = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                l.setAttribute('x1', x1.toFixed(1));
                l.setAttribute('y1', y1.toFixed(1));
                l.setAttribute('x2', x2.toFixed(1));
                l.setAttribute('y2', y2.toFixed(1));
                l.setAttribute('stroke', dashed ? '#64748b' : '#1e3a8a');
                l.setAttribute('stroke-width', dashed ? '1.4' : '1.8');
                if (dashed) {
                    l.setAttribute('stroke-dasharray', '4,3');
                }
                svg.appendChild(l);
            }

            const pembina = box('pbox-pembina');
            const demis   = box('pbox-demisioner');
            const ketua   = box('pbox-ketua');
            const wakil   = box('pbox-wakil');
            const sek     = box('pbox-sekretaris');
            const ben     = box('pbox-bendahara');
            const stSek   = box('pbox-staff-sek');
            const stBen   = box('pbox-staff-ben');
            const depts   = ['pbox-dept-sarpras', 'pbox-dept-pembinaan', 'pbox-kapuslitbang', 'pbox-dept-kompetisi', 'pbox-dept-kominfo']
                .map(box).filter(Boolean);
            const kapus   = box('pbox-kapuslitbang');
            const kadivs  = Array.from(canvas.querySelectorAll('.porg-kadiv-box')).map(rectOf);
            const anggota = box('pbox-anggota-aktif');

            if (!pembina || !ketua || !wakil || !kapus || !anggota) return;

            const axisX = kapus.cx;

            // 1. Sumbu vertikal komando utama (solid)
            line(axisX, pembina.bottom, axisX, ketua.top, false);
            line(axisX, ketua.bottom, axisX, wakil.top, false);
            line(axisX, wakil.bottom, axisX, kapus.top, false);
            line(axisX, kapus.bottom, axisX, anggota.top, false);

            // 2. Garis koordinasi ke Demisioner (putus-putus)
            if (demis) {
                line(axisX, demis.cy, demis.left, demis.cy, true);
            }

            // 3. Cabang siku dari Wakil Ketua Umum ke Sekretaris & Bendahara Umum (solid)
            if (sek && ben) {
                line(wakil.left, wakil.cy, sek.cx, wakil.cy, false);
                line(sek.cx, wakil.cy, sek.cx, sek.top, false);
                line(wakil.right, wakil.cy, ben.cx, wakil.cy, false);
                line(ben.cx, wakil.cy, ben.cx, ben.top, false);
                line(sek.right, sek.cy, ben.left, ben.cy, true);
            }

            // 4. Garis komando ke Staff & koordinasi antar Staff
            if (sek && stSek) line(sek.cx, sek.bottom, stSek.cx, stSek.top, false);
            if (ben && stBen) line(ben.cx, ben.bottom, stBen.cx, stBen.top, false);
            if (stSek && stBen) line(stSek.right, stSek.cy, stBen.left, stBen.cy, true);

            // 5. Garis koordinasi antar 5 kotak Departemen & Kapuslitbang (putus-putus)
            for (let i = 0; i < depts.length - 1; i++) {
                const leftBox = depts[i];
                const rightBox = depts[i + 1];
                const midY = (leftBox.cy + rightBox.cy) / 2;
                line(leftBox.right, midY, rightBox.left, midY, true);
            }

            // 6. Garis distributor atas & kolektor bawah untuk baris Kadiv (solid)
            if (kadivs.length > 0) {
                const minTop = Math.min(...kadivs.map(k => k.top));
                const maxBottom = Math.max(...kadivs.map(k => k.bottom));
                const distY = (kapus.bottom + minTop) / 2;
                const collY = (maxBottom + anggota.top) / 2;
                const firstX = kadivs[0].cx;
                const lastX = kadivs[kadivs.length - 1].cx;

                line(firstX, distY, lastX, distY, false);
                line(firstX, collY, lastX, collY, false);

                kadivs.forEach(function (k) {
                    line(k.cx, distY, k.cx, k.top, false);
                    line(k.cx, k.bottom, k.cx, collY, false);
                });
            }
        }

        let porgFitMode = true;
        function perbaruiSkalaPortal() {
            const viewport  = document.getElementById('porgViewport');
            const spacer    = document.getElementById('porgFitSpacer');
            const scaleWrap = document.getElementById('porgScaleWrap');
            const canvas    = document.getElementById('porgCanvas');
            if (!viewport || !spacer || !scaleWrap || !canvas) return;

            scaleWrap.style.transform = 'none';
            spacer.style.width = '';
            spacer.style.height = '';

            gambarGarisPortal();

            const availW = Math.max(240, viewport.clientWidth);
            const canvasW = canvas.offsetWidth;
            const canvasH = canvas.offsetHeight;

            if (porgFitMode && canvasW > 0 && availW < canvasW) {
                const scale = availW / canvasW;
                scaleWrap.style.transform = 'scale(' + scale.toFixed(4) + ')';
                spacer.style.width  = Math.ceil(canvasW * scale) + 'px';
                spacer.style.height = Math.ceil(canvasH * scale) + 'px';
            } else {
                spacer.style.width  = canvasW + 'px';
                spacer.style.height = canvasH + 'px';
            }
        }

        const btnPorgView = document.getElementById('btnPorgToggleView');
        const btnPorgZoom = document.getElementById('btnPorgToggleZoom');
        if (btnPorgView) {
            btnPorgView.addEventListener('click', function () {
                document.body.classList.toggle('porg-show-mobile');
                const isMob = document.body.classList.contains('porg-show-mobile');
                btnPorgView.textContent = isMob ? 'Tampilkan Bagan' : 'Tampilan Daftar Mobile';
                btnPorgView.classList.toggle('active', !isMob);
                if (!isMob) perbaruiSkalaPortal();
            });
        }
        if (btnPorgZoom) {
            btnPorgZoom.addEventListener('click', function () {
                porgFitMode = !porgFitMode;
                btnPorgZoom.textContent = porgFitMode ? 'Zoom: Pas Layar' : 'Zoom: 100% (Geser)';
                perbaruiSkalaPortal();
            });
        }

        document.addEventListener('DOMContentLoaded', perbaruiSkalaPortal);
        window.addEventListener('load', perbaruiSkalaPortal);
        window.addEventListener('resize', perbaruiSkalaPortal);
    </script>
</body>
</html>
