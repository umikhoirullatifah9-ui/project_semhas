<?php
/**
 * Bagian Data & Sanksi SPT Anggota UKM Olahraga (Pasal 4 Sanksi Anggota)
 * Evaluasi otomatis berdasarkan Alpa Program Kerja (1 periode) & Alpa Latihan Rutin (setengah periode),
 * penetapan manual (termasuk pelanggaran fatal AD/ART), notifikasi sanksi, dan rekap resmi.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/spt_helper.php';

$pageTitle  = 'Data & Sanksi SPT Anggota';
$activeMenu = 'spt';

$ketentuanPasal4 = daftar_ketentuan_spt();
$opsiAlasanSpt   = opsi_alasan_spt_pasal4();

$paruhMode  = trim((string)($_REQUEST['paruh'] ?? '6bulan'));
if (!in_array($paruhMode, ['6bulan', 'paruh1', 'paruh2', 'penuh'], true)) {
    $paruhMode = '6bulan';
}
$paruhTahun = max(2020, min(2100, (int)($_REQUEST['tahun_eval'] ?? date('Y'))));
$rentangEval = rentang_setengah_periode_spt($paruhMode, $paruhTahun);

// ============================================================================
// HANDLER POST
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $redirectQuery = trim((string)($_POST['redirect_query'] ?? ''));
    $retBase = 'spt.php' . ($redirectQuery !== '' ? '?' . $redirectQuery : '');

    // 1. Penetapan / Pembaruan / Pencabutan SPT Manual (termasuk kasus 3c AD/ART)
    if ($action === 'update_spt') {
        $idAnggota   = (int)($_POST['id_anggota'] ?? 0);
        $sptBaru     = ($_POST['spt'] ?? '') !== '' ? (int)$_POST['spt'] : null;
        if ($sptBaru !== null && !in_array($sptBaru, [1, 2, 3], true)) {
            $sptBaru = null;
        }
        $noSurat     = trim((string)($_POST['no_surat'] ?? ''));
        $alasanSpt   = trim((string)($_POST['alasan_spt'] ?? ''));
        $jk          = in_array($_POST['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $_POST['jenis_kelamin'] : null;
        $sebutan     = trim((string)($_POST['sebutan'] ?? ''));
        $nonaktifkan = (($_POST['nonaktifkan_anggota'] ?? '0') === '1');

        if ($idAnggota > 0) {
            $stOld = $pdo->prepare("SELECT spt, no_surat, alasan_spt, tanggal_spt, jenis_kelamin, sebutan FROM anggota WHERE id_anggota = :id");
            $stOld->execute([':id' => $idAnggota]);
            $oldRow = $stOld->fetch();

            if ($oldRow) {
                $sptLama     = $oldRow['spt'] !== null ? (int)$oldRow['spt'] : null;
                $noSuratLama = $oldRow['no_surat'] ?? null;
                if ($jk === null) {
                    $jk = $oldRow['jenis_kelamin'] ?? null;
                }
                if ($sebutan === '') {
                    $sebutan = $oldRow['sebutan'] ?? $jk;
                }

                $tglSpt = null;
                if ($sptBaru !== null) {
                    $tglSpt = ($sptLama !== $sptBaru || empty($oldRow['tanggal_spt']))
                        ? date('Y-m-d')
                        : $oldRow['tanggal_spt'];
                } else {
                    $alasanSpt = '';
                }

                $sqlUpd = "
                    UPDATE anggota
                    SET spt = :spt,
                        no_surat = :no_surat,
                        alasan_spt = :alasan,
                        tanggal_spt = :tgl_spt,
                        jenis_kelamin = :jk,
                        sebutan = :sebutan
                ";
                $paramsUpd = [
                    ':spt'      => $sptBaru,
                    ':no_surat' => $noSurat !== '' ? $noSurat : null,
                    ':alasan'   => $alasanSpt !== '' ? mb_strimwidth($alasanSpt, 0, 250, '...') : null,
                    ':tgl_spt'  => $tglSpt,
                    ':jk'       => $jk,
                    ':sebutan'  => $sebutan !== '' ? $sebutan : null,
                    ':id'       => $idAnggota,
                ];
                if ($sptBaru === 3 && $nonaktifkan) {
                    $sqlUpd .= ", status_keanggotaan = 'Nonaktif'";
                }
                $sqlUpd .= " WHERE id_anggota = :id";

                $pdo->prepare($sqlUpd)->execute($paramsUpd);

                $notifCreated = buat_notifikasi_spt(
                    $pdo,
                    $idAnggota,
                    $sptLama,
                    $sptBaru,
                    $noSuratLama,
                    $noSurat !== '' ? $noSurat : null,
                    $alasanSpt !== '' ? $alasanSpt : null
                );

                $msg = $sptBaru === null
                    ? 'Status SPT anggota berhasil dicabut (Bebas SPT).'
                    : 'Sanksi ' . label_spt($sptBaru) . ' berhasil disimpan' . ($notifCreated ? ' dan notifikasi otomatis dikirim ke anggota.' : '.');
                if ($sptBaru === 3 && $nonaktifkan) {
                    $msg .= ' Keanggotaan telah dinonaktifkan (Pemecatan).';
                }
                set_flash('success', $msg);
            }
        } else {
            set_flash('danger', 'Silakan pilih anggota terlebih dahulu.');
        }

        header('Location: ' . $retBase);
        exit;
    }

    // 2. Terapkan Rekomendasi SPT dari Evaluasi Otomatis (1 Anggota)
    if ($action === 'terapkan_rekomendasi') {
        $idAnggota = (int)($_POST['id_anggota'] ?? 0);
        $sptRekom  = (int)($_POST['spt_rekomendasi'] ?? 0);
        $alasanSpt = trim((string)($_POST['alasan_spt'] ?? ''));

        if ($idAnggota > 0 && in_array($sptRekom, [1, 2, 3], true)) {
            $stOld = $pdo->prepare("SELECT nama_lengkap, spt, no_surat FROM anggota WHERE id_anggota = :id");
            $stOld->execute([':id' => $idAnggota]);
            $oldRow = $stOld->fetch();

            if ($oldRow) {
                $sptLama = $oldRow['spt'] !== null ? (int)$oldRow['spt'] : null;
                $noLama  = $oldRow['no_surat'] ?? null;

                $pdo->prepare("
                    UPDATE anggota
                    SET spt = :spt,
                        alasan_spt = :alasan,
                        tanggal_spt = :tgl
                    WHERE id_anggota = :id
                ")->execute([
                    ':spt'    => $sptRekom,
                    ':alasan' => $alasanSpt !== '' ? mb_strimwidth($alasanSpt, 0, 250, '...') : null,
                    ':tgl'    => date('Y-m-d'),
                    ':id'     => $idAnggota,
                ]);

                buat_notifikasi_spt($pdo, $idAnggota, $sptLama, $sptRekom, $noLama, $noLama, $alasanSpt);
                set_flash('success', label_spt($sptRekom) . ' berhasil diterapkan untuk ' . $oldRow['nama_lengkap'] . ' dan notifikasi sanksi telah dikirim.');
            }
        }

        header('Location: ' . $retBase);
        exit;
    }

    // 3. Terapkan Semua Rekomendasi Evaluasi Pasal 4 Sekaligus
    if ($action === 'terapkan_semua_rekomendasi') {
        $evalAll = hitung_pelanggaran_spt_anggota($pdo, null, $paruhMode, $paruhTahun);
        $applied = 0;

        $pdo->beginTransaction();
        try {
            $stUp = $pdo->prepare("
                UPDATE anggota
                SET spt = :spt,
                    alasan_spt = :alasan,
                    tanggal_spt = :tgl
                WHERE id_anggota = :id
            ");
            foreach ($evalAll as $aid => $evRow) {
                if (empty($evRow['perlu_tindak'])) {
                    continue;
                }
                $newLvl  = (int)$evRow['rekomendasi']['level'];
                $alasan  = (string)$evRow['rekomendasi']['alasan_ringkas'];
                $sptLama = $evRow['spt'] !== null ? (int)$evRow['spt'] : null;
                $noLama  = $evRow['no_surat'] ?? null;

                $stUp->execute([
                    ':spt'    => $newLvl,
                    ':alasan' => $alasan !== '' ? mb_strimwidth($alasan, 0, 250, '...') : null,
                    ':tgl'    => date('Y-m-d'),
                    ':id'     => $aid,
                ]);
                buat_notifikasi_spt($pdo, $aid, $sptLama, $newLvl, $noLama, $noLama, $alasan);
                $applied++;
            }
            $pdo->commit();
            if ($applied > 0) {
                set_flash('success', "Berhasil menerapkan rekomendasi Pasal 4 dan mengirim notifikasi ke {$applied} anggota.");
            } else {
                set_flash('info', 'Seluruh anggota sudah sesuai dengan hasil evaluasi Pasal 4.');
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal menerapkan rekomendasi massal: ' . $e->getMessage());
        }

        header('Location: ' . $retBase);
        exit;
    }

    // 4. Kirim Pengumuman / Notifikasi Pembinaan SPT
    if ($action === 'kirim_notif_spt') {
        $target = trim($_POST['target'] ?? 'all');
        $judul  = trim($_POST['judul'] ?? '');
        $pesan  = trim($_POST['pesan'] ?? '');

        if ($judul === '' || $pesan === '') {
            set_flash('danger', 'Judul dan isi pesan notifikasi SPT wajib diisi.');
            header('Location: ' . $retBase);
            exit;
        }

        $whereTarget  = ["status_keanggotaan = 'Aktif'"];
        $paramsTarget = [];

        if ($target === 'none') {
            $whereTarget[] = "spt IS NULL";
        } elseif (in_array($target, ['1', '2', '3'], true)) {
            $whereTarget[] = "spt = :tspt";
            $paramsTarget[':tspt'] = (int)$target;
        } elseif (preg_match('/^angkatan_(20[0-9]{2})$/', $target, $mAng)) {
            $whereTarget[] = "angkatan = :tang";
            $paramsTarget[':tang'] = $mAng[1];
        }

        $stTarget = $pdo->prepare("SELECT id_anggota, spt, no_surat FROM anggota WHERE " . implode(' AND ', $whereTarget));
        $stTarget->execute($paramsTarget);
        $recipients = $stTarget->fetchAll();

        if (empty($recipients)) {
            set_flash('danger', 'Tidak ada anggota aktif pada target penerima yang dipilih.');
            header('Location: ' . $retBase);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $insNotif = $pdo->prepare("
                INSERT INTO notifikasi_spt (id_anggota, spt_sebelumnya, spt_baru, no_surat, judul, pesan, is_read)
                VALUES (:id_agt, :spt_lama, :spt_baru, :no_surat, :judul, :pesan, 0)
            ");
            foreach ($recipients as $rec) {
                $curSpt = $rec['spt'] !== null ? (int)$rec['spt'] : null;
                $insNotif->execute([
                    ':id_agt'   => (int)$rec['id_anggota'],
                    ':spt_lama' => $curSpt,
                    ':spt_baru' => $curSpt,
                    ':no_surat' => $rec['no_surat'] ?? null,
                    ':judul'    => $judul,
                    ':pesan'    => $pesan,
                ]);
            }
            $pdo->commit();
            set_flash('success', 'Notifikasi SPT "' . $judul . '" berhasil dikirim ke ' . count($recipients) . ' anggota.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Gagal mengirim notifikasi SPT. Silakan coba lagi.');
        }

        header('Location: ' . $retBase);
        exit;
    }
}

// ============================================================================
// DATA STATISTIK, EVALUASI PASAL 4 & DAFTAR ANGGOTA SPT
// ============================================================================
$sptTab   = trim($_GET['spt'] ?? 'all'); // all, 1, 2, 3
$idDivisi = (int)($_GET['divisi'] ?? 0);
$jkFilter = trim($_GET['jk'] ?? '');
$keyword  = trim($_GET['q'] ?? '');

$evaluasiMap = hitung_pelanggaran_spt_anggota($pdo, null, $paruhMode, $paruhTahun);
$perluTindakList = [];
foreach ($evaluasiMap as $evItem) {
    if (!empty($evItem['perlu_tindak'])) {
        $perluTindakList[] = $evItem;
    }
}
usort($perluTindakList, function ($a, $b) {
    if ($b['rekomendasi']['level'] !== $a['rekomendasi']['level']) {
        return $b['rekomendasi']['level'] <=> $a['rekomendasi']['level'];
    }
    return ($b['alpa_proker'] + $b['alpa_latihan']) <=> ($a['alpa_proker'] + $a['alpa_latihan']);
});

$stats = $pdo->query("
    SELECT
        SUM(CASE WHEN spt IS NOT NULL THEN 1 ELSE 0 END) AS total_spt,
        SUM(CASE WHEN spt = 3 THEN 1 ELSE 0 END) AS spt3,
        SUM(CASE WHEN spt = 2 THEN 1 ELSE 0 END) AS spt2,
        SUM(CASE WHEN spt = 1 THEN 1 ELSE 0 END) AS spt1
    FROM anggota
")->fetch();

$divisiRekap = $pdo->query("
    SELECT d.id_divisi, d.nama_divisi,
           SUM(CASE WHEN a.spt = 3 THEN 1 ELSE 0 END) AS spt3,
           SUM(CASE WHEN a.spt = 2 THEN 1 ELSE 0 END) AS spt2,
           SUM(CASE WHEN a.spt = 1 THEN 1 ELSE 0 END) AS spt1,
           SUM(CASE WHEN a.spt IS NOT NULL THEN 1 ELSE 0 END) AS total
    FROM divisi d
    LEFT JOIN anggota a ON d.id_divisi = a.id_divisi
    GROUP BY d.id_divisi
    ORDER BY d.nama_divisi ASC
")->fetchAll();

// Daftar anggota aktif untuk dropdown penetapan SPT manual (kasus 3c / manual lainnya)
$allAktifDropdown = $pdo->query("
    SELECT a.id_anggota, a.npm, a.nama_lengkap, a.spt, a.no_surat, a.alasan_spt, a.jenis_kelamin, a.sebutan, d.nama_divisi
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    WHERE a.status_keanggotaan = 'Aktif'
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    ORDER BY a.nama_lengkap ASC
")->fetchAll();

$where  = ["a.spt IS NOT NULL"];
$params = [];
if (in_array($sptTab, ['1', '2', '3'], true)) {
    $where[] = "a.spt = :spt";
    $params[':spt'] = (int)$sptTab;
}
if ($idDivisi > 0) {
    $where[] = "a.id_divisi = :divisi";
    $params[':divisi'] = $idDivisi;
}
if (in_array($jkFilter, ['L', 'P'], true)) {
    $where[] = "a.jenis_kelamin = :jk";
    $params[':jk'] = $jkFilter;
}
if ($keyword !== '') {
    $where[] = "(a.nama_lengkap LIKE :kw1 OR a.no_surat LIKE :kw2 OR d.nama_divisi LIKE :kw3 OR COALESCE(a.alasan_spt, '') LIKE :kw4)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
    $params[':kw4'] = "%{$keyword}%";
}

$sql = "
    SELECT a.id_anggota, a.kode_anggota, a.no_surat, a.nama_lengkap, a.jenis_kelamin, a.sebutan,
           a.spt, a.alasan_spt, a.tanggal_spt, a.status_keanggotaan, a.id_divisi, d.nama_divisi
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.spt DESC, (a.no_surat IS NULL) ASC, a.no_surat ASC, d.nama_divisi ASC, a.nama_lengkap ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sptList = $stmt->fetchAll();

$currentQuery = http_build_query(array_filter([
    'spt'        => $sptTab !== 'all' ? $sptTab : '',
    'divisi'     => $idDivisi > 0 ? $idDivisi : '',
    'jk'         => $jkFilter,
    'q'          => $keyword,
    'paruh'      => $paruhMode !== '6bulan' ? $paruhMode : '',
    'tahun_eval' => $paruhTahun !== (int)date('Y') ? $paruhTahun : '',
]));

$tahunEvalList = range((int)date('Y') - 2, (int)date('Y') + 1);

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<style>
    .spt-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }
    .spt-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 10px;
        background: rgba(30, 41, 59, 0.75);
        border: 1px solid rgba(148, 163, 184, 0.22);
        color: #cbd5e1;
        text-decoration: none;
        font-size: 13.5px;
        font-weight: 600;
        transition: all 0.18s ease;
    }
    .spt-tab-btn:hover {
        border-color: #3b82f6;
        color: #ffffff;
    }
    .spt-tab-btn.active {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border-color: #60a5fa;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
    }
    .spt-tab-count {
        background: rgba(255, 255, 255, 0.16);
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .spt-rules-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 14px;
    }
    .spt-rule-box {
        background: rgba(15, 23, 42, 0.65);
        border-radius: 12px;
        padding: 16px;
        border: 1px solid rgba(148, 163, 184, 0.2);
    }
    .spt-rule-box.lvl-1 { border-color: rgba(245, 158, 11, 0.45); }
    .spt-rule-box.lvl-2 { border-color: rgba(249, 115, 22, 0.5); }
    .spt-rule-box.lvl-3 { border-color: rgba(239, 68, 68, 0.5); }
    .spt-rule-list {
        margin: 10px 0 0;
        padding-left: 18px;
        color: #cbd5e1;
        font-size: 12.8px;
        line-height: 1.55;
    }
    .spt-rule-list li { margin-bottom: 6px; }
    .spt-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.76);
        backdrop-filter: blur(4px);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
        overflow-y: auto;
    }
    .spt-modal-backdrop.open {
        display: flex;
    }
    .spt-modal-box {
        width: 100%;
        max-width: 520px;
        background: #0f172a;
        border: 1px solid rgba(148, 163, 184, 0.25);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.55);
    }
    @media print {
        .app-sidebar, .app-navbar, .no-print { display: none !important; }
        .app-main { margin-left: 0 !important; padding: 0 !important; }
        body, .card { background: #fff !important; color: #000 !important; box-shadow: none !important; }
        .table th, .table td { color: #000 !important; border-color: #cbd5e1 !important; }
    }
</style>

<div class="page-header-bar">
    <div>
        <h2>Data &amp; Sanksi SPT Anggota UKM Olahraga</h2>
        <p>Pengelolaan Surat Peringatan Tertulis (SPT 1, SPT 2, dan SPT 3 / Pemecatan) sesuai Pasal 4 Sanksi Anggota.</p>
    </div>
    <div class="action-btns no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" onclick="openAssignSptModal()" class="btn btn-primary">+ Tetapkan SPT Manual</button>
        <button type="button" onclick="openNotifSptModal()" class="btn btn-navy">🔔 Kirim Notifikasi SPT</button>
        <button type="button" onclick="window.print()" class="btn btn-outline">🖨️ Cetak Daftar SPT</button>
        <a href="index.php" class="btn btn-outline">Daftar Anggota Lengkap</a>
    </div>
</div>

<!-- Kartu Ketentuan Resmi Pasal 4 Sanksi Anggota -->
<div class="card no-print" style="margin-bottom:20px;border-color:rgba(59,130,246,0.28);">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <h3 class="card-title"><i class="fa-solid fa-scale-balanced" style="color:#38bdf8;margin-right:6px;"></i> Pasal 4 — Sanksi Anggota (Ketentuan SPT)</h3>
            <p class="card-subtitle">Anggota diberikan SPT apabila melanggar salah satu sub-poin berikut:</p>
        </div>
        <span class="badge badge-info">AD / ART UKM Olahraga Polinela</span>
    </div>
    <div class="card-body">
        <div class="spt-rules-grid">
            <?php foreach ($ketentuanPasal4 as $lvl => $rule): ?>
                <?php $bAttr = badge_spt_attrs($lvl); ?>
                <div class="spt-rule-box lvl-<?= $lvl ?>">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <span class="badge <?= e($bAttr['class']) ?>" style="font-size:12.5px;padding:4px 10px;<?= e($bAttr['style']) ?>">
                            <?= $lvl ?>. <?= e($rule['judul']) ?>
                        </span>
                    </div>
                    <ol class="spt-rule-list" type="a">
                        <?php foreach ($rule['poin'] as $subTeks): ?>
                            <li><?= e($subTeks) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Ringkasan Statistik Sanksi SPT -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon orange">⚠️</div>
        <div>
            <div class="stat-label">SPT 1 (Peringatan 1)</div>
            <div class="stat-value" style="color:#fbbf24;"><?= (int)($stats['spt1'] ?? 0) ?></div>
            <div class="stat-sub">Alpa 2 proker / 5x latihan</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">⚡</div>
        <div>
            <div class="stat-label">SPT 2 (Peringatan 2)</div>
            <div class="stat-value" style="color:#fb923c;"><?= (int)($stats['spt2'] ?? 0) ?></div>
            <div class="stat-sub">Alpa 3 proker / 7x latihan</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,0.16);color:#f87171;">🚫</div>
        <div>
            <div class="stat-label">SPT 3 / Pemecatan</div>
            <div class="stat-value" style="color:#f87171;"><?= (int)($stats['spt3'] ?? 0) ?></div>
            <div class="stat-sub">Alpa 4 proker / 10x latihan / AD-ART</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">🔎</div>
        <div>
            <div class="stat-label">Perlu Tindak Lanjut</div>
            <div class="stat-value" style="color:#38bdf8;"><?= count($perluTindakList) ?></div>
            <div class="stat-sub">Total ber-SPT: <?= (int)($stats['total_spt'] ?? 0) ?> anggota</div>
        </div>
    </div>
</div>

<!-- Evaluasi Otomatis Absensi Berdasarkan Pasal 4 -->
<div class="card no-print" style="margin-bottom:20px;border-color:<?= count($perluTindakList) > 0 ? 'rgba(245,158,11,0.45)' : 'rgba(16,185,129,0.3)' ?>;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title"><i class="fa-solid fa-magnifying-glass-chart" style="color:#fbbf24;margin-right:6px;"></i> Evaluasi Otomatis Absensi Berdasarkan Pasal 4</h3>
            <p class="card-subtitle">
                Menghitung Alpa Program Kerja (1 periode) &amp; Alpa Latihan Rutin pada <strong><?= e($rentangEval['label']) ?></strong>.
            </p>
        </div>

        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <form method="GET" action="spt.php" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:0;">
                <input type="hidden" name="spt" value="<?= e($sptTab) ?>">
                <input type="hidden" name="divisi" value="<?= $idDivisi ?>">
                <input type="hidden" name="jk" value="<?= e($jkFilter) ?>">
                <input type="hidden" name="q" value="<?= e($keyword) ?>">
                <select name="paruh" class="form-control" style="width:auto;" onchange="this.form.submit()" aria-label="Rentang Setengah Periode">
                    <option value="6bulan" <?= $paruhMode === '6bulan' ? 'selected' : '' ?>>6 Bulan Terakhir</option>
                    <option value="paruh1" <?= $paruhMode === 'paruh1' ? 'selected' : '' ?>>Paruh 1 (Jan–Jun)</option>
                    <option value="paruh2" <?= $paruhMode === 'paruh2' ? 'selected' : '' ?>>Paruh 2 (Jul–Des)</option>
                    <option value="penuh" <?= $paruhMode === 'penuh' ? 'selected' : '' ?>>1 Tahun Penuh</option>
                </select>
                <?php if ($paruhMode !== '6bulan'): ?>
                    <select name="tahun_eval" class="form-control" style="width:auto;" onchange="this.form.submit()" aria-label="Tahun Evaluasi">
                        <?php foreach ($tahunEvalList as $thE): ?>
                            <option value="<?= $thE ?>" <?= $thE === $paruhTahun ? 'selected' : '' ?>><?= $thE ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </form>

            <?php if (!empty($perluTindakList)): ?>
                <form method="POST" action="spt.php" style="margin:0;" onsubmit="return confirm('Terapkan rekomendasi SPT Pasal 4 untuk seluruh <?= count($perluTindakList) ?> anggota dan kirim notifikasi otomatis?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="terapkan_semua_rekomendasi">
                    <input type="hidden" name="paruh" value="<?= e($paruhMode) ?>">
                    <input type="hidden" name="tahun_eval" value="<?= $paruhTahun ?>">
                    <input type="hidden" name="redirect_query" value="<?= e($currentQuery) ?>">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-bolt"></i> Terapkan Semua Rekomendasi (<?= count($perluTindakList) ?>)
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <?php if (empty($perluTindakList)): ?>
            <div style="padding:16px;border-radius:10px;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.25);color:#34d399;font-size:13.5px;">
                <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i>
                Tidak ada anggota yang melampaui ambang pelanggaran absensi Pasal 4 tanpa status SPT yang sesuai pada periode evaluasi ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Anggota &amp; Divisi</th>
                            <th style="text-align:center;">Alpa Proker (1 Periode)</th>
                            <th style="text-align:center;">Alpa Latihan (½ Periode)</th>
                            <th>SPT Saat Ini</th>
                            <th>Rekomendasi Pasal 4</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perluTindakList as $eIdx => $ev): ?>
                            <?php
                            $curB = badge_spt_attrs($ev['spt'] !== null ? (int)$ev['spt'] : null);
                            $rekB = badge_spt_attrs((int)$ev['rekomendasi']['level']);
                            ?>
                            <tr>
                                <td><?= $eIdx + 1 ?></td>
                                <td>
                                    <strong><?= e($ev['nama_lengkap']) ?></strong>
                                    <div style="font-size:11.5px;color:#94a3b8;"><?= e($ev['npm']) ?> &bull; <?= e($ev['nama_divisi'] ?? 'Umum') ?></div>
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge <?= (int)$ev['alpa_proker'] >= 2 ? 'badge-danger' : 'badge-secondary' ?>">
                                        <?= (int)$ev['alpa_proker'] ?>x
                                    </span>
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge <?= (int)$ev['alpa_latihan'] >= 5 ? 'badge-danger' : 'badge-secondary' ?>">
                                        <?= (int)$ev['alpa_latihan'] ?>x
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= e($curB['class']) ?>" style="<?= e($curB['style']) ?>"><?= e($curB['label']) ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= e($rekB['class']) ?>" style="<?= e($rekB['style']) ?>"><?= e($rekB['label']) ?></span>
                                    <div style="font-size:11.5px;color:#cbd5e1;margin-top:4px;"><?= e($ev['rekomendasi']['alasan_ringkas']) ?></div>
                                </td>
                                <td>
                                    <form method="POST" action="spt.php" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="terapkan_rekomendasi">
                                        <input type="hidden" name="id_anggota" value="<?= (int)$ev['id_anggota'] ?>">
                                        <input type="hidden" name="spt_rekomendasi" value="<?= (int)$ev['rekomendasi']['level'] ?>">
                                        <input type="hidden" name="alasan_spt" value="<?= e($ev['rekomendasi']['alasan_ringkas']) ?>">
                                        <input type="hidden" name="redirect_query" value="<?= e($currentQuery) ?>">
                                        <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Terapkan <?= e($rekB['label']) ?> untuk <?= e(addslashes($ev['nama_lengkap'])) ?>?')">
                                            Terapkan SPT
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Rekap Ringkas Per Divisi -->
<div class="card no-print" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 class="card-title">Rekap Sanksi SPT per Divisi Cabang Olahraga</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Divisi Cabang Olahraga</th>
                        <th style="text-align:center;">SPT 1</th>
                        <th style="text-align:center;">SPT 2</th>
                        <th style="text-align:center;">SPT 3 / Pemecatan</th>
                        <th style="text-align:center;">Total Ber-SPT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($divisiRekap as $dr): ?>
                        <?php $bSpt2 = badge_spt_attrs(2); ?>
                        <tr>
                            <td>
                                <a href="spt.php?divisi=<?= (int)$dr['id_divisi'] ?>" style="color:#93c5fd;font-weight:600;text-decoration:none;">
                                    <?= e($dr['nama_divisi']) ?>
                                </a>
                            </td>
                            <td style="text-align:center;"><span class="badge badge-warning"><?= (int)$dr['spt1'] ?></span></td>
                            <td style="text-align:center;"><span class="badge <?= e($bSpt2['class']) ?>" style="<?= e($bSpt2['style']) ?>"><?= (int)$dr['spt2'] ?></span></td>
                            <td style="text-align:center;"><span class="badge badge-danger"><?= (int)$dr['spt3'] ?></span></td>
                            <td style="text-align:center;"><strong><?= (int)$dr['total'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Daftar Detail Penerima SPT -->
<div class="card">
    <div class="card-body">
        <!-- Tab Filter SPT -->
        <div class="spt-tabs no-print">
            <a href="spt.php?spt=all<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === 'all' ? 'active' : '' ?>">
                Semua SPT <span class="spt-tab-count"><?= (int)($stats['total_spt'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=1<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '1' ? 'active' : '' ?>">
                SPT 1 <span class="spt-tab-count"><?= (int)($stats['spt1'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=2<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '2' ? 'active' : '' ?>">
                SPT 2 <span class="spt-tab-count"><?= (int)($stats['spt2'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=3<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '3' ? 'active' : '' ?>">
                SPT 3 / Pemecatan <span class="spt-tab-count"><?= (int)($stats['spt3'] ?? 0) ?></span>
            </a>
        </div>

        <!-- Bar Filter -->
        <form method="GET" action="spt.php" class="filter-bar no-print">
            <input type="hidden" name="spt" value="<?= e($sptTab) ?>">
            <input type="hidden" name="paruh" value="<?= e($paruhMode) ?>">
            <input type="hidden" name="tahun_eval" value="<?= $paruhTahun ?>">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Nama / No. Surat / Alasan / Divisi</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik nama anggota, nomor surat, atau alasan sanksi..." value="<?= e($keyword) ?>">
            </div>
            <div class="filter-group">
                <label for="divisi">Divisi</label>
                <select id="divisi" name="divisi" class="form-control">
                    <option value="0">-- Semua Divisi --</option>
                    <?php foreach ($divisiRekap as $dr): ?>
                        <option value="<?= (int)$dr['id_divisi'] ?>" <?= $idDivisi === (int)$dr['id_divisi'] ? 'selected' : '' ?>>
                            <?= e($dr['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="jk">Jenis Kelamin</label>
                <select id="jk" name="jk" class="form-control">
                    <option value="">-- Semua --</option>
                    <option value="L" <?= $jkFilter === 'L' ? 'selected' : '' ?>>L (Laki-laki)</option>
                    <option value="P" <?= $jkFilter === 'P' ? 'selected' : '' ?>>P (Perempuan)</option>
                </select>
            </div>
            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Terapkan</button>
                <a href="spt.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div style="margin-bottom:12px;font-size:13px;color:#94a3b8;">
            Menampilkan <strong style="color:#f8fafc;"><?= count($sptList) ?></strong> data anggota penerima SPT.
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Surat</th>
                        <th>Nama Anggota &amp; Divisi</th>
                        <th>Tingkat SPT</th>
                        <th>Alpa (Proker / Latihan)</th>
                        <th>Dasar / Alasan SPT (Pasal 4)</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sptList)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;">Tidak ada data SPT yang sesuai filter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sptList as $i => $row): ?>
                            <?php
                            $aid    = (int)$row['id_anggota'];
                            $sptVal = (int)$row['spt'];
                            $bAttr  = badge_spt_attrs($sptVal);
                            $evAgt  = $evaluasiMap[$aid] ?? null;
                            $aPrk   = $evAgt ? (int)$evAgt['alpa_proker'] : 0;
                            $aLat   = $evAgt ? (int)$evAgt['alpa_latihan'] : 0;
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td style="font-family:monospace;font-size:12.5px;">
                                    <?= !empty($row['no_surat']) ? e($row['no_surat']) : '<span style="color:#64748b;">-</span>' ?>
                                </td>
                                <td>
                                    <strong><?= e($row['nama_lengkap']) ?></strong>
                                    <div style="margin-top:3px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        <span class="badge badge-primary"><?= e($row['nama_divisi'] ?? '-') ?></span>
                                        <?php if (($row['status_keanggotaan'] ?? '') === 'Nonaktif'): ?>
                                            <span class="badge badge-danger">Nonaktif (Dipecat)</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= e($bAttr['class']) ?>" style="<?= e($bAttr['style']) ?>"><?= e($bAttr['label']) ?></span>
                                    <?php if (!empty($row['tanggal_spt'])): ?>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;"><?= format_tanggal($row['tanggal_spt']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px;color:#cbd5e1;white-space:nowrap;">
                                    Proker: <strong><?= $aPrk ?>x</strong><br>
                                    Latihan: <strong><?= $aLat ?>x</strong>
                                </td>
                                <td style="font-size:12.5px;color:#cbd5e1;max-width:290px;">
                                    <?= !empty($row['alasan_spt']) ? e($row['alasan_spt']) : '<span style="color:#64748b;">Belum dicatat</span>' ?>
                                </td>
                                <td class="no-print">
                                    <div class="action-btns">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline"
                                            onclick="openEditSptModal(<?= $aid ?>, '<?= e(addslashes($row['nama_lengkap'])) ?>', '<?= e(addslashes((string)($row['no_surat'] ?? ''))) ?>', '<?= $sptVal ?>', '<?= e((string)($row['jenis_kelamin'] ?? 'L')) ?>', '<?= e(addslashes((string)($row['sebutan'] ?? ($row['jenis_kelamin'] ?? 'L')))) ?>', '<?= e(addslashes((string)($row['alasan_spt'] ?? ''))) ?>')"
                                        >Ubah / Cabut</button>
                                        <a href="edit.php?id=<?= $aid ?>" class="btn btn-sm btn-outline">Edit</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tetapkan / Ubah / Cabut SPT -->
<div class="spt-modal-backdrop no-print" id="sptModal">
    <div class="spt-modal-box">
        <h3 id="sptModalTitle" style="margin:0 0 6px;color:#f8fafc;">Perbarui Sanksi SPT Anggota</h3>
        <p id="sptModalNama" style="margin:0 0 16px;color:#93c5fd;font-size:14px;font-weight:600;"></p>
        <form method="POST" action="spt.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_spt">
            <input type="hidden" name="id_anggota" id="modalIdAnggota" value="">
            <input type="hidden" name="redirect_query" value="<?= e($currentQuery) ?>">

            <div class="form-group" id="modalSelectMemberWrap" style="display:none;">
                <label for="modalSelectMember">Pilih Anggota Aktif *</label>
                <select id="modalSelectMember" class="form-control" onchange="syncSelectedMember(this)">
                    <option value="">-- Pilih Anggota --</option>
                    <?php foreach ($allAktifDropdown as $mOpt): ?>
                        <option
                            value="<?= (int)$mOpt['id_anggota'] ?>"
                            data-spt="<?= $mOpt['spt'] !== null ? (int)$mOpt['spt'] : '' ?>"
                            data-nosurat="<?= e((string)($mOpt['no_surat'] ?? '')) ?>"
                            data-jk="<?= e((string)($mOpt['jenis_kelamin'] ?? 'L')) ?>"
                            data-sebutan="<?= e((string)($mOpt['sebutan'] ?? ($mOpt['jenis_kelamin'] ?? 'L'))) ?>"
                            data-alasan="<?= e((string)($mOpt['alasan_spt'] ?? '')) ?>"
                        >
                            <?= e($mOpt['nama_lengkap']) ?> (<?= e($mOpt['npm']) ?> &bull; <?= e($mOpt['nama_divisi'] ?? 'Umum') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="modalSpt">Tingkat Sanksi SPT (Pasal 4)</label>
                <select id="modalSpt" name="spt" class="form-control" onchange="togglePemecatanOption()">
                    <option value="">-- Bebas SPT (Cabut Sanksi) --</option>
                    <option value="1">SPT 1</option>
                    <option value="2">SPT 2</option>
                    <option value="3">SPT 3 / Pemecatan</option>
                </select>
            </div>

            <div class="form-group">
                <label for="modalPresetPasal4">Pilih Cepat Dasar Pelanggaran (Pasal 4)</label>
                <select id="modalPresetPasal4" class="form-control" onchange="applyPresetPasal4(this)">
                    <option value="">-- Pilih Poin Pasal 4 (Opsional) --</option>
                    <?php foreach ($opsiAlasanSpt as $kodeP => $infoP): ?>
                        <option value="<?= e($kodeP) ?>" data-spt="<?= (int)$infoP['spt'] ?>" data-text="<?= e($infoP['label']) ?>">
                            <?= e($infoP['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="modalAlasanSpt">Alasan / Dasar Sanksi SPT</label>
                <textarea id="modalAlasanSpt" name="alasan_spt" class="form-control" rows="2" maxlength="250" placeholder="Contoh: Pasal 4 (3c) — Melakukan kesalahan fatal dan melanggar AD/ART UKM Olahraga Polinela"></textarea>
            </div>

            <div class="form-group" id="modalNonaktifWrap" style="display:none;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.35);border-radius:10px;padding:10px 12px;">
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:#fca5a5;font-size:13px;cursor:pointer;">
                    <input type="checkbox" name="nonaktifkan_anggota" id="modalNonaktifkan" value="1">
                    <span>Nonaktifkan keanggotaan sekaligus (Pemecatan sesuai SPT 3)</span>
                </label>
            </div>

            <div class="form-group">
                <label for="modalNoSurat">No. Surat (Opsional, contoh: 390/Olahraga/A/2026)</label>
                <input type="text" id="modalNoSurat" name="no_surat" class="form-control" placeholder="Kosongkan jika belum ada nomor surat">
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="modalJk">Jenis Kelamin</label>
                    <select id="modalJk" name="jenis_kelamin" class="form-control" onchange="document.getElementById('modalSebutan').value = this.value">
                        <option value="L">L (Laki-laki)</option>
                        <option value="P">P (Perempuan)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="modalSebutan">Sebutan</label>
                    <input type="text" id="modalSebutan" name="sebutan" class="form-control" placeholder="L / P" value="L">
                </div>
            </div>

            <div class="action-btns" style="margin-top:16px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeSptModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kirim Notifikasi / Pengumuman SPT ke Anggota -->
<div class="spt-modal-backdrop no-print" id="notifSptModal">
    <div class="spt-modal-box">
        <h3 style="margin:0 0 6px;color:#f8fafc;">Kirim Notifikasi Sanksi / Pembinaan SPT</h3>
        <p style="margin:0 0 18px;color:#94a3b8;font-size:13px;">Kirim pemberitahuan evaluasi kehadiran, surat peringatan, atau pemanggilan pembinaan ke portal notifikasi anggota.</p>
        <form method="POST" action="spt.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="kirim_notif_spt">
            <input type="hidden" name="redirect_query" value="<?= e($currentQuery) ?>">

            <div class="form-group">
                <label for="notifTarget">Target Penerima (Anggota Aktif)</label>
                <select id="notifTarget" name="target" class="form-control">
                    <option value="all">Semua Anggota Aktif</option>
                    <option value="none">Anggota Bebas SPT</option>
                    <option value="1">Anggota SPT 1</option>
                    <option value="2">Anggota SPT 2</option>
                    <option value="3">Anggota SPT 3 / Pemecatan</option>
                    <option value="angkatan_2024">Anggota Angkatan 2024</option>
                    <option value="angkatan_2025">Anggota Angkatan 2025</option>
                    <option value="angkatan_2026">Anggota Angkatan 2026</option>
                </select>
            </div>

            <div class="form-group">
                <label for="notifJudul">Judul Notifikasi *</label>
                <input type="text" id="notifJudul" name="judul" class="form-control" maxlength="160" placeholder="Contoh: Peringatan Evaluasi Kehadiran Latihan Rutin (Pasal 4)" required>
            </div>

            <div class="form-group">
                <label for="notifPesan">Isi Pesan / Pemberitahuan SPT *</label>
                <textarea id="notifPesan" name="pesan" class="form-control" rows="4" placeholder="Tuliskan detail evaluasi kehadiran, jadwal pemanggilan, atau sanksi sesuai Pasal 4..." required></textarea>
            </div>

            <div class="action-btns" style="margin-top:16px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeNotifSptModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Notifikasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePemecatanOption() {
    var sptVal = document.getElementById('modalSpt').value;
    var wrap = document.getElementById('modalNonaktifWrap');
    var chk = document.getElementById('modalNonaktifkan');
    if (sptVal === '3') {
        wrap.style.display = 'block';
    } else {
        wrap.style.display = 'none';
        if (chk) chk.checked = false;
    }
}

function applyPresetPasal4(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    var sptLvl = opt.getAttribute('data-spt');
    var text = opt.getAttribute('data-text');
    if (sptLvl) {
        document.getElementById('modalSpt').value = sptLvl;
        togglePemecatanOption();
    }
    if (text) {
        document.getElementById('modalAlasanSpt').value = text;
    }
}

function syncSelectedMember(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
        document.getElementById('modalIdAnggota').value = '';
        return;
    }
    document.getElementById('modalIdAnggota').value = opt.value;
    document.getElementById('modalSpt').value = opt.getAttribute('data-spt') || '';
    document.getElementById('modalNoSurat').value = opt.getAttribute('data-nosurat') || '';
    document.getElementById('modalJk').value = opt.getAttribute('data-jk') || 'L';
    document.getElementById('modalSebutan').value = opt.getAttribute('data-sebutan') || 'L';
    document.getElementById('modalAlasanSpt').value = opt.getAttribute('data-alasan') || '';
    togglePemecatanOption();
}

function openAssignSptModal() {
    document.getElementById('sptModalTitle').textContent = 'Tetapkan Sanksi SPT Manual (Pasal 4)';
    document.getElementById('sptModalNama').textContent = 'Pilih anggota untuk menetapkan sanksi SPT (termasuk kasus 3c pelanggaran AD/ART).';
    document.getElementById('modalSelectMemberWrap').style.display = 'block';
    document.getElementById('modalSelectMember').value = '';
    document.getElementById('modalIdAnggota').value = '';
    document.getElementById('modalSpt').value = '1';
    document.getElementById('modalPresetPasal4').value = '';
    document.getElementById('modalAlasanSpt').value = '';
    document.getElementById('modalNoSurat').value = '';
    document.getElementById('modalJk').value = 'L';
    document.getElementById('modalSebutan').value = 'L';
    togglePemecatanOption();
    document.getElementById('sptModal').classList.add('open');
}

function openEditSptModal(id, nama, noSurat, spt, jk, sebutan, alasan) {
    document.getElementById('sptModalTitle').textContent = 'Perbarui / Cabut Sanksi SPT Anggota';
    document.getElementById('sptModalNama').textContent = nama;
    document.getElementById('modalSelectMemberWrap').style.display = 'none';
    document.getElementById('modalIdAnggota').value = id;
    document.getElementById('modalNoSurat').value = noSurat;
    document.getElementById('modalSpt').value = spt;
    document.getElementById('modalJk').value = jk || 'L';
    document.getElementById('modalSebutan').value = sebutan || (jk === 'P' ? 'P' : 'L');
    document.getElementById('modalPresetPasal4').value = '';
    document.getElementById('modalAlasanSpt').value = alasan || '';
    togglePemecatanOption();
    document.getElementById('sptModal').classList.add('open');
}

function closeSptModal() {
    document.getElementById('sptModal').classList.remove('open');
}
document.getElementById('sptModal').addEventListener('click', function(e) {
    if (e.target === this) closeSptModal();
});
function openNotifSptModal() {
    document.getElementById('notifSptModal').classList.add('open');
}
function closeNotifSptModal() {
    document.getElementById('notifSptModal').classList.remove('open');
}
document.getElementById('notifSptModal').addEventListener('click', function(e) {
    if (e.target === this) closeNotifSptModal();
});
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
