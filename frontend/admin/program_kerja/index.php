<?php
/**
 * Manajemen Program Kerja Kepengurusan UKM Olahraga
 * Khusus Periode Kepengurusan Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/progja_mode_helper.php';

$pm = resolve_progja_mode($PROKER_MODE ?? null);
$pageTitle  = $pm['is_agenda']
    ? 'Agenda UKM Olahraga (Sparing & Kegiatan Eksternal)'
    : 'Program Kerja Kepengurusan Angkatan 2024';
$activeMenu = $pm['active_menu'];

// Ambil Data Periode Kepengurusan Aktif
$stmtPeriode = $pdo->query("SELECT * FROM periode_kepengurusan ORDER BY (status = 'Aktif') DESC, id_periode DESC LIMIT 1");
$periodeAktif = $stmtPeriode->fetch();
if (!$periodeAktif) {
    // Fallback jika belum ada
    $periodeAktif = [
        'id_periode'    => 1,
        'nama_periode'  => 'Kepengurusan Periode Angkatan 2024',
        'angkatan'      => '2024',
        'tahun_mulai'   => 2024,
        'tahun_selesai' => 2025,
        'status'        => 'Aktif',
        'deskripsi'     => 'Kepengurusan aktif UKM Olahraga Politeknik Negeri Lampung periode Angkatan 2024.'
    ];
}

// Handler: Ubah Status Cepat (dengan verifikasi CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verify_csrf();
    $idProgja  = (int)($_POST['id_progja'] ?? 0);
    $statusNew = trim($_POST['status'] ?? '');

    $allowedStatus = ['Belum Terlaksana', 'Sedang Terlaksana', 'Terlaksana'];
    if ($idProgja > 0 && in_array($statusNew, $allowedStatus, true)) {
        // Ambil data proker/agenda sesuai kategori
        $stmtP = $pdo->prepare("SELECT * FROM program_kerja WHERE id_progja = :id AND kategori = :kat");
        $stmtP->execute([':id' => $idProgja, ':kat' => $pm['kategori']]);
        $currProgja = $stmtP->fetch();

        if ($currProgja) {
            $stmtUp = $pdo->prepare("UPDATE program_kerja SET status = :st WHERE id_progja = :id AND kategori = :kat");
            $stmtUp->execute([':st' => $statusNew, ':id' => $idProgja, ':kat' => $pm['kategori']]);

            // Sinkronisasi dengan tabel kegiatan jika terhubung
            $idKegiatan = (int)($currProgja['id_kegiatan'] ?? 0);
            if ($idKegiatan > 0) {
                $statusKegiatanMap = [
                    'Belum Terlaksana'  => 'Direncanakan',
                    'Sedang Terlaksana' => 'Berlangsung',
                    'Terlaksana'        => 'Selesai'
                ];
                $stKeg = $statusKegiatanMap[$statusNew] ?? 'Direncanakan';
                $stmtKeg = $pdo->prepare("UPDATE kegiatan SET status_kegiatan = :st WHERE id_kegiatan = :id");
                $stmtKeg->execute([':st' => $stKeg, ':id' => $idKegiatan]);
            }

            set_flash('success', "Status {$pm['label_lower']} '{$currProgja['nama_progja']}' berhasil diubah menjadi: {$statusNew}.");
        }
    }
    header('Location: index.php');
    exit;
}

// Handler: Hapus Program Kerja (beserta kegiatan & dokumentasi LPJ terkait)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $idHapus = (int)($_POST['id_progja'] ?? 0);
    if ($idHapus > 0) {
        $stmtInfo = $pdo->prepare("SELECT id_progja, kode_progja, id_kegiatan FROM program_kerja WHERE id_progja = :id AND kategori = :kat LIMIT 1");
        $stmtInfo->execute([':id' => $idHapus, ':kat' => $pm['kategori']]);
        $rowInfo = $stmtInfo->fetch();

        if ($rowInfo) {
            $idKeg = (int)($rowInfo['id_kegiatan'] ?? 0);
            $kodeProgja = trim((string)($rowInfo['kode_progja'] ?? ''));

            // Ambil file dokumentasi LPJ sebelum menghapus record
            $fotoFiles = [];
            try {
                $stFotos = $pdo->prepare("SELECT file_foto FROM progja_dokumentasi_lpj WHERE id_progja = :pid");
                $stFotos->execute([':pid' => $idHapus]);
                $fotoFiles = $stFotos->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                $fotoFiles = [];
            }

            $pdo->beginTransaction();
            try {
                if ($idKeg > 0) {
                    $stAbs = $pdo->prepare("DELETE FROM absensi WHERE id_progja = :pid OR id_kegiatan = :kid");
                    $stAbs->execute([':pid' => $idHapus, ':kid' => $idKeg]);
                } else {
                    $stAbs = $pdo->prepare("DELETE FROM absensi WHERE id_progja = :pid");
                    $stAbs->execute([':pid' => $idHapus]);
                }

                try {
                    $stDoc = $pdo->prepare("DELETE FROM progja_dokumentasi_lpj WHERE id_progja = :pid");
                    $stDoc->execute([':pid' => $idHapus]);
                } catch (PDOException $e) {}

                try {
                    $stPanDel = $pdo->prepare("DELETE FROM progja_kepanitiaan WHERE id_progja = :pid");
                    $stPanDel->execute([':pid' => $idHapus]);
                } catch (PDOException $e) {}

                try {
                    $stAngDel = $pdo->prepare("DELETE FROM progja_anggaran WHERE id_progja = :pid");
                    $stAngDel->execute([':pid' => $idHapus]);
                } catch (PDOException $e) {}

                try {
                    $stRkDel = $pdo->prepare("DELETE FROM progja_rangkaian_kegiatan WHERE id_progja = :pid");
                    $stRkDel->execute([':pid' => $idHapus]);
                } catch (PDOException $e) {}

                $stmtDel = $pdo->prepare("DELETE FROM program_kerja WHERE id_progja = :id");
                $stmtDel->execute([':id' => $idHapus]);

                if ($idKeg > 0) {
                    $stKegDel = $pdo->prepare("DELETE FROM kegiatan WHERE id_kegiatan = :kid");
                    $stKegDel->execute([':kid' => $idKeg]);
                } elseif ($kodeProgja !== '') {
                    $stKegDel = $pdo->prepare("DELETE FROM kegiatan WHERE kode_kegiatan = :kode_keg AND jenis_kegiatan = :jns");
                    $stKegDel->execute([':kode_keg' => 'KEG-' . $kodeProgja, ':jns' => $pm['jenis_keg']]);
                }

                $pdo->commit();

                foreach ($fotoFiles as $fn) {
                    $fn = trim((string)$fn);
                    if ($fn !== '') {
                        foreach (['/uploads/lpj_progja/', '/uploads/progja_lpj/'] as $subDir) {
                            $pathFoto = ROOT_PATH . $subDir . basename($fn);
                            if (is_file($pathFoto)) {
                                @unlink($pathFoto);
                            }
                        }
                    }
                }
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
        }

        set_flash('success', 'Data ' . $pm['label_lower'] . ' dan kegiatan terkait berhasil dihapus.');
    }
    header('Location: index.php');
    exit;
}

// Filter Pencarian & Status
$keyword      = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = ["p.id_periode = :id_periode", "p.kategori = :kategori"];
$params = [':id_periode' => (int)$periodeAktif['id_periode'], ':kategori' => $pm['kategori']];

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
if ($statusFilter !== '') {
    $where[] = "p.status = :status";
    $params[':status'] = $statusFilter;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Ambil Daftar Program Kerja
$stmtList = $pdo->prepare("
    SELECT p.*, d.nama_divisi,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS total_absensi,
           (SELECT COUNT(*) FROM absensi ab JOIN anggota ag ON ab.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE (ab.id_progja = p.id_progja OR (p.id_kegiatan IS NOT NULL AND ab.id_kegiatan = p.id_kegiatan)) AND ab.status_kehadiran = 'Hadir' AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS total_hadir,
           (SELECT COUNT(*) FROM progja_dokumentasi_lpj fl WHERE fl.id_progja = p.id_progja AND TRIM(COALESCE(fl.keterangan_foto, '')) != '') AS total_foto_lpj,
           (SELECT COUNT(*) FROM progja_kepanitiaan pk WHERE pk.id_progja = p.id_progja) AS total_panitia
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    {$whereSql}
    ORDER BY p.tanggal_mulai ASC, p.id_progja ASC
");
$stmtList->execute($params);
$progjaList = $stmtList->fetchAll();

// Statistik Program Kerja / Agenda
$statStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_proker,
        SUM(CASE WHEN status = 'Belum Terlaksana' THEN 1 ELSE 0 END) AS belum_terlaksana,
        SUM(CASE WHEN status = 'Sedang Terlaksana' THEN 1 ELSE 0 END) AS sedang_terlaksana,
        SUM(CASE WHEN status = 'Terlaksana' THEN 1 ELSE 0 END) AS sudah_terlaksana
    FROM program_kerja
    WHERE id_periode = :id_periode AND kategori = :kategori
");
$statStmt->execute([':id_periode' => (int)$periodeAktif['id_periode'], ':kategori' => $pm['kategori']]);
$stats = $statStmt->fetch() ?: ['total_proker' => 0, 'belum_terlaksana' => 0, 'sedang_terlaksana' => 0, 'sudah_terlaksana' => 0];

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<style>
/* ==========================================================================
   STYLING KHUSUS HALAMAN PROGRAM KERJA (MINIMALIS, MODERN & PROFESIONAL)
   ========================================================================== */
.proker-banner {
    margin-bottom: 24px;
    background: linear-gradient(135deg, #0f172a 0%, #172554 60%, #1e3a8a 100%);
    color: #ffffff;
    border: 1px solid rgba(59, 130, 246, 0.25);
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.35);
}

.proker-banner-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
}

.proker-banner-brand {
    display: flex;
    align-items: center;
    gap: 18px;
}

.proker-banner-logo {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255, 255, 255, 0.16);
    flex-shrink: 0;
}

.proker-banner-logo img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.proker-banner-subtitle {
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 0.9px;
    color: #93c5fd;
    font-weight: 700;
    margin-bottom: 3px;
}

.proker-banner-title {
    color: #ffffff;
    margin: 0 0 6px;
    font-size: 21px;
    font-weight: 700;
    letter-spacing: -0.2px;
}

.proker-banner-meta {
    font-size: 13px;
    color: #cbd5e1;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.proker-banner-dot {
    color: rgba(255, 255, 255, 0.35);
}

.proker-status-active-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(16, 185, 129, 0.18);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.35);
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
}

/* Tabel Program Kerja Rapi, Proporsional & Horizontal Scrollable */
.proker-table-card {
    max-width: 100%;
    overflow: hidden;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    padding: 0;
}

.proker-table-card .table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: auto !important;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    scrollbar-color: rgba(148, 163, 184, 0.35) rgba(11, 19, 38, 0.6);
}

.proker-table-card .table-responsive::-webkit-scrollbar {
    height: 8px;
}

.proker-table-card .table-responsive::-webkit-scrollbar-track {
    background: rgba(11, 19, 38, 0.6);
}

.proker-table-card .table-responsive::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.3);
    border-radius: 999px;
}

.proker-table-card .table-responsive::-webkit-scrollbar-thumb:hover {
    background: rgba(148, 163, 184, 0.5);
}

.proker-table-card .card-header {
    padding: 20px 24px;
    margin-bottom: 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    flex-wrap: wrap;
    gap: 12px;
}

.proker-table {
    width: 100%;
    min-width: 980px;
    border-collapse: collapse;
}

.proker-table th {
    padding: 13px 14px;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #94a3b8;
    background: rgba(11, 19, 38, 0.65);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    white-space: nowrap;
    text-align: left;
}

.proker-table td {
    padding: 15px 14px;
    vertical-align: middle;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    color: #dae2fd;
    font-size: 13.5px;
}

.proker-table tbody tr {
    transition: background-color 0.15s ease;
}

.proker-table tbody tr:hover td {
    background-color: rgba(37, 99, 235, 0.06) !important;
}

.proker-code-badge {
    display: inline-flex;
    align-items: center;
    font-size: 11px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    background: rgba(37, 99, 235, 0.15);
    color: #60a5fa;
    border: 1px solid rgba(59, 130, 246, 0.3);
    padding: 2px 8px;
    border-radius: 5px;
    font-weight: 600;
    margin-bottom: 5px;
}

.proker-name-link {
    display: block;
    font-weight: 700;
    color: #f8fafc;
    font-size: 14px;
    line-height: 1.35;
    text-decoration: none;
    transition: color 0.15s ease;
}

.proker-name-link:hover {
    color: #60a5fa;
}

.proker-target-text {
    font-size: 12px;
    color: #94a3b8;
    margin-top: 4px;
    line-height: 1.45;
    display: flex;
    align-items: flex-start;
    gap: 6px;
}

.proker-target-text i {
    color: #64748b;
    font-size: 11px;
    margin-top: 3px;
    flex-shrink: 0;
}

.proker-pj-meta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #cbd5e1;
    margin-top: 5px;
}

.proker-pj-meta i {
    color: #60a5fa;
    font-size: 11px;
}

.proker-pj-name {
    font-weight: 600;
    color: #f1f5f9;
}

.proker-schedule-main {
    font-weight: 600;
    font-size: 13px;
    color: #f1f5f9;
    white-space: nowrap;
}

.proker-schedule-sub {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 2px;
    white-space: nowrap;
}

.proker-location-text {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #cbd5e1;
}

.proker-location-text i {
    color: #64748b;
    font-size: 12px;
}

/* Status Cell & Select Minimalis */
.proker-status-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    min-width: 148px;
}

.proker-status-select {
    width: 100%;
    height: 30px;
    padding: 3px 8px;
    font-size: 11.5px;
    font-weight: 500;
    color: #cbd5e1;
    background-color: rgba(15, 23, 42, 0.75);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 6px;
    cursor: pointer;
    outline: none;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.proker-status-select:hover,
.proker-status-select:focus {
    border-color: #3b82f6;
    background-color: #0f172a;
}

/* Absensi Cell */
.absen-locked {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #64748b;
    white-space: nowrap;
}

.btn-absen-proker {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 7px;
    background: #2563eb;
    color: #ffffff;
    text-decoration: none;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
    transition: all 0.15s ease;
}

.btn-absen-proker:hover {
    background: #1d4ed8;
    color: #ffffff;
    transform: translateY(-1px);
}

.absen-summary-box {
    display: flex;
    flex-direction: column;
    gap: 3px;
    white-space: nowrap;
}

.absen-summary-count {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    font-weight: 600;
    color: #34d399;
}

.absen-summary-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11.5px;
    font-weight: 500;
    color: #60a5fa;
    text-decoration: none;
}

.absen-summary-link:hover {
    color: #93c5fd;
    text-decoration: underline;
}

/* ==========================================================================
   TOMBOL MENU TITIK TIGA (⋮) & DROPDOWN AKSI (BODY-PORTALED FIXED MENU)
   ========================================================================== */
.proker-table tbody tr.dropdown-active-row td {
    background-color: rgba(37, 99, 235, 0.08) !important;
}

.proker-action-cell {
    text-align: center;
    width: 60px;
}

.proker-dropdown {
    position: relative;
    display: inline-block;
    text-align: left;
}

.btn-kebab-trigger {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: transparent;
    border: 1px solid transparent;
    color: #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 15px;
    transition: all 0.15s ease;
}

.btn-kebab-trigger i {
    pointer-events: none;
}

.btn-kebab-trigger:hover,
.btn-kebab-trigger.active {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.14);
    color: #ffffff;
}

.proker-dropdown-menu {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 99999;
    min-width: 170px;
    background: #172036;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    padding: 6px;
    box-shadow: 0 12px 28px -4px rgba(0, 0, 0, 0.6), 0 4px 10px -2px rgba(0, 0, 0, 0.4);
    opacity: 0;
    visibility: hidden;
    transform: scale(0.95) translateY(-4px);
    transform-origin: top right;
    transition: opacity 0.15s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.15s cubic-bezier(0.16, 1, 0.3, 1),
                visibility 0.15s;
    pointer-events: none;
}

.proker-dropdown-menu.drop-up {
    transform-origin: bottom right;
}

.proker-dropdown-menu.open {
    opacity: 1;
    visibility: visible;
    transform: scale(1) translateY(0);
    pointer-events: auto;
}

.proker-dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    color: #e2e8f0;
    text-decoration: none;
    background: transparent;
    border: none;
    cursor: pointer;
    text-align: left;
    font-family: inherit;
    transition: background-color 0.12s ease, color 0.12s ease;
}

.proker-dropdown-item i {
    width: 16px;
    text-align: center;
    font-size: 13px;
    color: #94a3b8;
    transition: color 0.12s ease;
}

.proker-dropdown-item:hover {
    background: rgba(59, 130, 246, 0.14);
    color: #ffffff;
}

.proker-dropdown-item:hover i {
    color: #60a5fa;
}

.proker-dropdown-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.08);
    margin: 5px 4px;
}

.proker-dropdown-form {
    margin: 0;
    padding: 0;
}

.proker-dropdown-item.item-danger {
    color: #f87171;
}

.proker-dropdown-item.item-danger i {
    color: #f87171;
}

.proker-dropdown-item.item-danger:hover {
    background: rgba(239, 68, 68, 0.15);
    color: #fecaca;
}

.proker-dropdown-item.item-danger:hover i {
    color: #fecaca;
}

@media (max-width: 768px) {
    .proker-banner {
        padding: 18px 20px;
    }
    .proker-banner-title {
        font-size: 18px;
    }
    .proker-table-card .card-header {
        padding: 16px 18px;
    }
    .proker-table th,
    .proker-table td {
        padding: 12px 10px;
        font-size: 13px;
    }
}
</style>

<!-- Banner Informasi Kepengurusan -->
<div class="proker-banner">
    <div class="proker-banner-inner">
        <div class="proker-banner-brand">
            <div class="proker-banner-logo">
                <img src="<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png" alt="Logo UKM">
            </div>
            <div>
                <div class="proker-banner-subtitle"><?= $pm['is_agenda'] ? 'Agenda Non-Proker (Sparing Antar Kampus, Undangan &amp; Event)' : 'Sistem Informasi Manajemen Kepengurusan' ?></div>
                <h2 class="proker-banner-title"><?= $pm['is_agenda'] ? 'Agenda Kegiatan UKM Olahraga' : e($periodeAktif['nama_periode']) ?></h2>
                <div class="proker-banner-meta">
                    <span>Organisasi: <strong>UKM Olahraga Polinela</strong></span>
                    <span class="proker-banner-dot">&bull;</span>
                    <span>Angkatan: <strong><?= e($periodeAktif['angkatan']) ?></strong></span>
                    <span class="proker-banner-dot">&bull;</span>
                    <span>Periode: <strong><?= e($periodeAktif['tahun_mulai']) ?>/<?= e($periodeAktif['tahun_selesai']) ?></strong></span>
                    <span class="proker-banner-dot">&bull;</span>
                    <span class="proker-status-active-pill">
                        <i class="fa-solid fa-circle-check"></i> Status: <?= e($periodeAktif['status']) ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="action-btns" style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="tambah.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah <?= e($pm['label']) ?></span>
            </a>
            <?php if (!$pm['is_agenda']): ?>
                <a href="lpj_periode.php?id_periode=<?= (int)$periodeAktif['id_periode'] ?>" class="btn btn-success">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>LPJ Akhir Periode</span>
                </a>
            <?php endif; ?>
            <a href="rekap_keseluruhan.php" class="btn btn-outline" style="background:rgba(255,255,255,0.08);color:#ffffff;border-color:rgba(255,255,255,0.22);">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Rekap &amp; Kontribusi Anggota</span>
            </a>
        </div>
    </div>
</div>

<!-- Kartu Statistik Program Kerja -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Jumlah Seluruh <?= e($pm['label']) ?></span>
            <span class="stat-value"><?= (int)$stats['total_proker'] ?></span>
            <span class="stat-desc"><?= $pm['is_agenda'] ? 'Sparing, undangan &amp; event' : 'Periode Angkatan ' . e($periodeAktif['angkatan']) ?></span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Belum Terlaksana</span>
            <span class="stat-value" style="color:#fbbf24;"><?= (int)$stats['belum_terlaksana'] ?></span>
            <span class="stat-desc">Dalam tahap perencanaan</span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-clock"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Sedang Terlaksana</span>
            <span class="stat-value" style="color:#60a5fa;"><?= (int)$stats['sedang_terlaksana'] ?></span>
            <span class="stat-desc">Absensi sedang berlangsung</span>
        </div>
        <div class="stat-icon stat-icon-blue">
            <i class="fa-solid fa-spinner"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Sudah Terlaksana</span>
            <span class="stat-value" style="color:#34d399;"><?= (int)$stats['sudah_terlaksana'] ?></span>
            <span class="stat-desc">Kegiatan sukses diselesaikan</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    </div>
</div>

<!-- Filter & Pencarian Program Kerja -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <form method="GET" action="" class="filter-bar" style="margin-bottom:0;">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari <?= e($pm['label']) ?> / PJ / Lokasi / Sumber Dana</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik nama <?= e($pm['label_lower']) ?>, PJ, sasaran, atau sumber dana..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="status">Status Pelaksanaan</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua Status --</option>
                    <option value="Belum Terlaksana" <?= $statusFilter === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                    <option value="Sedang Terlaksana" <?= $statusFilter === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana</option>
                    <option value="Terlaksana" <?= $statusFilter === 'Terlaksana' ? 'selected' : '' ?>>Sudah Terlaksana</option>
                </select>
            </div>

            <div class="action-btns" style="align-self:flex-end;">
                <button type="submit" class="btn btn-navy">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
                <a href="index.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Daftar Program Kerja -->
<div class="card proker-table-card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Daftar <?= e($pm['label']) ?> <?= $pm['is_agenda'] ? 'UKM Olahraga' : 'Kepengurusan Angkatan 2024' ?></h3>
            <p class="card-subtitle"><?= $pm['is_agenda'] ? 'Menampilkan agenda kegiatan di luar program kerja (seperti sparing antar kampus, laga persahabatan, atau undangan eksternal).' : 'Menampilkan seluruh program kerja organisasi yang direncanakan dan dilaksanakan pada periode ini.' ?></p>
        </div>
        <div style="font-size:12.5px;color:#94a3b8;">
            Total: <strong style="color:#ffffff;"><?= count($progjaList) ?></strong> <?= e($pm['label_lower']) ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="proker-table">
            <thead>
                <tr>
                    <th style="min-width:240px;max-width:310px;">Nama <?= e($pm['label']) ?></th>
                    <th style="min-width:170px;">Sasaran &amp; Sumber Dana</th>
                    <th style="min-width:135px;">Tanggal Pelaksanaan</th>
                    <th style="min-width:145px;">Lokasi</th>
                    <th style="min-width:155px;">Status</th>
                    <th style="min-width:145px;">Absensi</th>
                    <th style="width:60px;text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($progjaList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:42px 20px;color:#94a3b8;">
                            Belum ada <?= e($pm['label_lower']) ?> yang ditemukan untuk kriteria filter ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($progjaList as $index => $row): ?>
                        <?php
                        $st = $row['status'];
                        $badgeClass = 'badge-secondary';
                        if ($st === 'Belum Terlaksana') {
                            $badgeClass = 'badge-warning';
                        } elseif ($st === 'Sedang Terlaksana') {
                            $badgeClass = 'badge-primary';
                        } elseif ($st === 'Terlaksana') {
                            $badgeClass = 'badge-success';
                        }
                        ?>
                        <tr>
                            <td style="min-width:240px;max-width:310px;">
                                <span class="proker-code-badge"><?= e($row['kode_progja']) ?></span>
                                <a href="detail.php?id=<?= (int)$row['id_progja'] ?>" class="proker-name-link">
                                    <?= e($row['nama_progja']) ?>
                                </a>
                                <?php if (!empty($row['tema'])): ?>
                                    <div style="font-size:12px;color:#93c5fd;font-style:italic;margin:2px 0 4px;">
                                        Tema: &ldquo;<?= e($row['tema']) ?>&rdquo;
                                    </div>
                                <?php endif; ?>
                                <div class="proker-pj-meta">
                                    <i class="fa-solid fa-user-tie"></i>
                                    <span>PJ: <strong class="proker-pj-name"><?= e($row['penanggung_jawab']) ?></strong></span>
                                    &bull;
                                    <a href="detail.php?id=<?= (int)$row['id_progja'] ?>#kepanitiaan" style="color:#38bdf8;font-weight:600;text-decoration:none;" title="Kelola Susunan Kepanitiaan">
                                        <i class="fa-solid fa-people-group"></i> Panitia: <?= (int)($row['total_panitia'] ?? 0) ?>
                                    </a>
                                </div>
                                <?php if (!empty($row['target_kegiatan'])): ?>
                                    <div class="proker-target-text">
                                        <i class="fa-solid fa-bullseye"></i>
                                        <span><?= e(mb_strimwidth($row['target_kegiatan'], 0, 72, '...')) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="min-width:170px;">
                                <span class="badge badge-info">
                                    <?= !empty($row['sasaran_peserta']) ? e($row['sasaran_peserta']) : 'Semua Anggota Aktif' ?>
                                </span>
                                <div style="font-size:12px;color:#cbd5e1;margin-top:6px;display:flex;align-items:flex-start;gap:6px;">
                                    <i class="fa-solid fa-wallet" style="color:#fbbf24;margin-top:2px;"></i>
                                    <span><?= !empty($row['sumber_dana']) ? e($row['sumber_dana']) : '-' ?></span>
                                </div>
                                <div style="font-size:12px;margin-top:4px;">
                                    <a href="detail.php?id=<?= (int)$row['id_progja'] ?>#anggaran" style="color:#34d399;font-weight:600;text-decoration:none;" title="Kelola Anggaran / RAB">
                                        <i class="fa-solid fa-money-bill-wave"></i>
                                        <?= (int)($row['anggaran_biaya'] ?? 0) > 0 ? e(format_rupiah($row['anggaran_biaya'])) : 'Atur RAB' ?>
                                    </a>
                                </div>
                            </td>
                            <td style="min-width:135px;">
                                <div class="proker-schedule-main">
                                    <?= format_tanggal($row['tanggal_mulai']) ?>
                                </div>
                                <?php if ($row['tanggal_selesai'] !== $row['tanggal_mulai']): ?>
                                    <div class="proker-schedule-sub">
                                        s/d <?= format_tanggal($row['tanggal_selesai']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="min-width:145px;">
                                <span class="proker-location-text">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <span><?= e($row['lokasi']) ?></span>
                                </span>
                            </td>
                            <td style="min-width:155px;">
                                <div class="proker-status-wrap">
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= e($st) ?>
                                    </span>
                                    <!-- Form Cepat Ubah Status -->
                                    <form method="POST" action="index.php" style="margin:0;width:100%;" onsubmit="return confirmChangeStatus(this, '<?= e(addslashes($row['nama_progja'])) ?>')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id_progja" value="<?= (int)$row['id_progja'] ?>">
                                        <select name="status" class="proker-status-select" aria-label="Ubah Status Program Kerja" onchange="this.form.submit()">
                                            <option value="Belum Terlaksana" <?= $st === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                                            <option value="Sedang Terlaksana" <?= $st === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana</option>
                                            <option value="Terlaksana" <?= $st === 'Terlaksana' ? 'selected' : '' ?>>Terlaksana</option>
                                        </select>
                                    </form>
                                </div>
                            </td>
                            <td style="min-width:145px;">
                                <?php if ($st === 'Belum Terlaksana'): ?>
                                    <span class="absen-locked">
                                        <i class="fa-solid fa-lock"></i>
                                        <span>Belum Dibuka</span>
                                    </span>
                                <?php elseif ($st === 'Sedang Terlaksana'): ?>
                                    <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= (int)$row['id_progja'] ?><?= $pm['is_agenda'] ? '&mode=agenda' : '' ?>" class="btn-absen-proker">
                                        <i class="fa-solid fa-clipboard-check"></i>
                                        <span>Catat Absensi (<?= (int)$row['total_absensi'] ?>)</span>
                                    </a>
                                <?php else: ?>
                                    <div class="absen-summary-box">
                                        <span class="absen-summary-count">
                                            <i class="fa-solid fa-circle-check"></i>
                                            <span><?= (int)$row['total_hadir'] ?> / <?= (int)$row['total_absensi'] ?> Hadir</span>
                                        </span>
                                        <a href="detail.php?id=<?= (int)$row['id_progja'] ?>#rekap" class="absen-summary-link">
                                            <span>Lihat Rekap</span>
                                            <i class="fa-solid fa-arrow-right" style="font-size:10px;"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="proker-action-cell">
                                <div class="proker-dropdown">
                                    <button type="button" class="btn-kebab-trigger" data-dropdown-id="proker-menu-<?= (int)$row['id_progja'] ?>" title="Menu Aksi" aria-label="Menu Aksi" aria-haspopup="true" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <div id="proker-menu-<?= (int)$row['id_progja'] ?>" class="proker-dropdown-menu" role="menu">
                                        <a href="detail.php?id=<?= (int)$row['id_progja'] ?>" class="proker-dropdown-item" role="menuitem">
                                            <i class="fa-solid fa-circle-info"></i>
                                            <span>Detail</span>
                                        </a>
                                        <?php if (!$pm['is_agenda']): ?>
                                            <a href="proposal_pengajuan.php?id=<?= (int)$row['id_progja'] ?>" class="proker-dropdown-item" role="menuitem">
                                                <i class="fa-solid fa-file-lines"></i>
                                                <span>Proposal Pengajuan</span>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($st === 'Terlaksana' && (int)$row['total_foto_lpj'] > 0): ?>
                                            <a href="proposal_lpj.php?id=<?= (int)$row['id_progja'] ?>" class="proker-dropdown-item" role="menuitem">
                                                <i class="fa-solid fa-file-circle-check"></i>
                                                <span>LPJ <?= $pm['is_agenda'] ? 'Agenda' : 'Progja' ?> (<?= (int)$row['total_foto_lpj'] ?> Foto)</span>
                                            </a>
                                        <?php elseif ($st === 'Terlaksana'): ?>
                                            <a href="detail.php?id=<?= (int)$row['id_progja'] ?>#dokumentasi-lpj" class="proker-dropdown-item" role="menuitem">
                                                <i class="fa-solid fa-camera"></i>
                                                <span>Upload Foto LPJ</span>
                                            </a>
                                        <?php endif; ?>
                                        <a href="edit.php?id=<?= (int)$row['id_progja'] ?>" class="proker-dropdown-item" role="menuitem">
                                            <i class="fa-solid fa-pen"></i>
                                            <span>Edit</span>
                                        </a>
                                        <div class="proker-dropdown-divider"></div>
                                        <form method="POST" action="index.php" class="proker-dropdown-form" data-nama="<?= e($row['nama_progja']) ?>" onsubmit="return confirmDeleteProker(this)">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_progja" value="<?= (int)$row['id_progja'] ?>">
                                            <button type="submit" class="proker-dropdown-item item-danger" role="menuitem">
                                                <i class="fa-solid fa-trash"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function confirmChangeStatus(form, progjaName) {
    const sel = form.querySelector('select[name="status"]');
    const newStatus = sel.value;
    let message = `Ubah status <?= e($pm['label_lower']) ?> "${progjaName}" menjadi "${newStatus}"?`;

    if (newStatus === 'Sedang Terlaksana') {
        message += "\n\nCatatan: Status ini akan MEMBUKA absensi <?= e($pm['label_lower']) ?> sehingga pengurus dapat mencatat kehadiran panitia dan anggota.";
    } else if (newStatus === 'Terlaksana') {
        message += "\n\nCatatan: Status ini menandakan kegiatan SELESAI. Absensi akan ditutup dan rekapitulasi kontribusi anggota otomatis dihitung.";
    } else if (newStatus === 'Belum Terlaksana') {
        message += "\n\nCatatan: Mengubah ke Belum Terlaksana akan mengunci kembali form absensi.";
    }

    return confirm(message);
}

function confirmDeleteProker(form) {
    closeAllProkerDropdowns();
    const progjaName = form.getAttribute('data-nama') || 'ini';
    return confirm(`Apakah Anda yakin ingin menghapus <?= e($pm['label_lower']) ?> "${progjaName}"?`);
}

function closeAllProkerDropdowns() {
    document.querySelectorAll('.proker-dropdown-menu.open').forEach(function(menu) {
        menu.classList.remove('open', 'drop-up');
    });
    document.querySelectorAll('.btn-kebab-trigger.active').forEach(function(btn) {
        btn.classList.remove('active');
        btn.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('.proker-table tbody tr.dropdown-active-row').forEach(function(row) {
        row.classList.remove('dropdown-active-row');
    });
}

function positionProkerDropdown(button, menu) {
    const rect = button.getBoundingClientRect();
    const menuWidth = menu.offsetWidth || 170;
    const menuHeight = menu.offsetHeight || 136;

    let leftPos = rect.right - menuWidth;
    if (leftPos < 12) {
        leftPos = 12;
    }
    if (leftPos + menuWidth > window.innerWidth - 12) {
        leftPos = Math.max(12, window.innerWidth - menuWidth - 12);
    }

    let topPos = rect.bottom + 6;
    if (window.innerHeight - rect.bottom < menuHeight + 16 && rect.top > menuHeight + 16) {
        topPos = rect.top - menuHeight - 6;
        menu.classList.add('drop-up');
    } else {
        menu.classList.remove('drop-up');
    }

    menu.style.top = topPos + 'px';
    menu.style.left = leftPos + 'px';
}

function toggleProkerDropdown(button) {
    const dropdownId = button.getAttribute('data-dropdown-id');
    const menu = dropdownId ? document.getElementById(dropdownId) : null;
    const row = button.closest('tr');
    if (!menu) return;

    const isOpen = menu.classList.contains('open');
    closeAllProkerDropdowns();

    if (!isOpen) {
        if (menu.parentElement !== document.body) {
            document.body.appendChild(menu);
        }
        if (row) {
            row.classList.add('dropdown-active-row');
        }
        button.classList.add('active');
        button.setAttribute('aria-expanded', 'true');
        positionProkerDropdown(button, menu);
        menu.classList.add('open');
    }
}

document.addEventListener('click', function(event) {
    const trigger = event.target.closest('.btn-kebab-trigger');
    if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        toggleProkerDropdown(trigger);
        return;
    }

    const menuLink = event.target.closest('a.proker-dropdown-item');
    if (menuLink) {
        closeAllProkerDropdowns();
        return;
    }

    if (!event.target.closest('.proker-dropdown') && !event.target.closest('.proker-dropdown-menu')) {
        closeAllProkerDropdowns();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeAllProkerDropdowns();
    }
});

window.addEventListener('scroll', function() {
    closeAllProkerDropdowns();
}, true);

window.addEventListener('resize', function() {
    closeAllProkerDropdowns();
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
