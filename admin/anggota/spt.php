<?php
/**
 * Bagian Data SPT Anggota (SPT 1, SPT 2, SPT 3 & Nomor Surat)
 * Menampilkan rekap dan daftar resmi SPT anggota UKM Olahraga serta pembaruan SPT cepat.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Data SPT Anggota';
$activeMenu = 'spt';

// Proses Update Cepat SPT & No. Surat (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_spt') {
    verify_csrf();
    $idAnggota = (int)($_POST['id_anggota'] ?? 0);
    $sptBaru   = ($_POST['spt'] ?? '') !== '' ? (int)$_POST['spt'] : null;
    $noSurat   = trim($_POST['no_surat'] ?? '');
    $jk        = in_array($_POST['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $_POST['jenis_kelamin'] : null;
    $sebutan   = trim($_POST['sebutan'] ?? '');

    if ($sebutan === '' && $jk !== null) {
        $sebutan = $jk;
    }

    if ($idAnggota > 0) {
        $stOld = $pdo->prepare("SELECT spt, no_surat FROM anggota WHERE id_anggota = :id");
        $stOld->execute([':id' => $idAnggota]);
        $oldRow = $stOld->fetch();
        $sptLama = ($oldRow && $oldRow['spt'] !== null) ? (int)$oldRow['spt'] : null;
        $noSuratLama = $oldRow ? ($oldRow['no_surat'] ?? null) : null;

        $upd = $pdo->prepare("
            UPDATE anggota
            SET spt = :spt,
                no_surat = :no_surat,
                jenis_kelamin = :jk,
                sebutan = :sebutan
            WHERE id_anggota = :id
        ");
        $upd->execute([
            ':spt'      => $sptBaru,
            ':no_surat' => $noSurat !== '' ? $noSurat : null,
            ':jk'       => $jk,
            ':sebutan'  => $sebutan !== '' ? $sebutan : null,
            ':id'       => $idAnggota
        ]);

        $notifCreated = buat_notifikasi_spt($pdo, $idAnggota, $sptLama, $sptBaru, $noSuratLama, $noSurat !== '' ? $noSurat : null);
        set_flash('success', 'Data SPT anggota berhasil diperbarui' . ($notifCreated ? ' dan notifikasi otomatis dikirim ke anggota.' : '.'));
    }

    $redirectQuery = $_POST['redirect_query'] ?? '';
    header('Location: spt.php' . ($redirectQuery !== '' ? '?' . $redirectQuery : ''));
    exit;
}

// Proses Kirim Pengumuman / Notifikasi SPT ke Anggota Target (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kirim_notif_spt') {
    verify_csrf();
    $target = trim($_POST['target'] ?? 'all');
    $judul  = trim($_POST['judul'] ?? '');
    $pesan  = trim($_POST['pesan'] ?? '');

    if ($judul === '' || $pesan === '') {
        set_flash('danger', 'Judul dan isi pesan notifikasi SPT wajib diisi.');
        header('Location: spt.php');
        exit;
    }

    $whereTarget = ["status_keanggotaan = 'Aktif'"];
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

    $sqlTarget = "SELECT id_anggota, spt, no_surat FROM anggota WHERE " . implode(' AND ', $whereTarget);
    $stTarget = $pdo->prepare($sqlTarget);
    $stTarget->execute($paramsTarget);
    $recipients = $stTarget->fetchAll();

    if (empty($recipients)) {
        set_flash('danger', 'Tidak ada anggota aktif pada target penerima yang dipilih.');
        header('Location: spt.php');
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

    header('Location: spt.php');
    exit;
}

// Parameter Filter
$sptTab   = trim($_GET['spt'] ?? 'all'); // all, 3, 2, 1
$idDivisi = (int)($_GET['divisi'] ?? 0);
$jkFilter = trim($_GET['jk'] ?? '');
$keyword  = trim($_GET['q'] ?? '');

// Statistik SPT
$stats = $pdo->query("
    SELECT
        SUM(CASE WHEN spt IS NOT NULL THEN 1 ELSE 0 END) AS total_spt,
        SUM(CASE WHEN spt = 3 THEN 1 ELSE 0 END) AS spt3,
        SUM(CASE WHEN spt = 2 THEN 1 ELSE 0 END) AS spt2,
        SUM(CASE WHEN spt = 1 THEN 1 ELSE 0 END) AS spt1,
        SUM(CASE WHEN spt >= 2 THEN 1 ELSE 0 END) AS lulus_spt2
    FROM anggota
")->fetch();

// Rekap per Divisi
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

// Query Daftar Anggota SPT
$where = ["a.spt IS NOT NULL"];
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
    $where[] = "(a.nama_lengkap LIKE :kw1 OR a.no_surat LIKE :kw2 OR d.nama_divisi LIKE :kw3)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
}

$sql = "
    SELECT a.id_anggota, a.kode_anggota, a.no_surat, a.nama_lengkap, a.jenis_kelamin, a.sebutan, a.spt, a.id_divisi, d.nama_divisi
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.spt DESC, (a.no_surat IS NULL) ASC, a.no_surat ASC, d.nama_divisi ASC, a.nama_lengkap ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sptList = $stmt->fetchAll();

$currentQuery = http_build_query(array_filter([
    'spt'    => $sptTab !== 'all' ? $sptTab : '',
    'divisi' => $idDivisi > 0 ? $idDivisi : '',
    'jk'     => $jkFilter,
    'q'      => $keyword
]));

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
    }
    .spt-modal-backdrop.open {
        display: flex;
    }
    .spt-modal-box {
        width: 100%;
        max-width: 460px;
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
        <h2>Data SPT Anggota UKM Olahraga</h2>
        <p>Rekap resmi tingkatan SPT 1, SPT 2, dan SPT 3 beserta nomor surat dan sebutan anggota per cabang olahraga.</p>
    </div>
    <div class="action-btns no-print">
        <button type="button" onclick="openNotifSptModal()" class="btn btn-navy">🔔 + Kirim Notifikasi SPT</button>
        <button type="button" onclick="window.print()" class="btn btn-outline">🖨️ Cetak Daftar SPT</button>
        <a href="index.php" class="btn btn-primary">Daftar Anggota Lengkap</a>
    </div>
</div>

<!-- Ringkasan Statistik SPT -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon green">🏅</div>
        <div>
            <div class="stat-label">SPT 3 (Bernomor Surat)</div>
            <div class="stat-value"><?= (int)($stats['spt3'] ?? 0) ?></div>
            <div class="stat-sub">No. Surat 390–508/Olahraga/A/2026</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">📋</div>
        <div>
            <div class="stat-label">SPT 2 (Aktif di SPT 2)</div>
            <div class="stat-value"><?= (int)($stats['spt2'] ?? 0) ?></div>
            <div class="stat-sub">Total lulus SPT 2: <?= (int)($stats['lulus_spt2'] ?? 0) ?> anggota</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">🌱</div>
        <div>
            <div class="stat-label">SPT 1</div>
            <div class="stat-value"><?= (int)($stats['spt1'] ?? 0) ?></div>
            <div class="stat-sub">Anggota tahap SPT 1</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">👥</div>
        <div>
            <div class="stat-label">Total Anggota Ber-SPT</div>
            <div class="stat-value"><?= (int)($stats['total_spt'] ?? 0) ?></div>
            <div class="stat-sub">Data unik tanpa duplikasi</div>
        </div>
    </div>
</div>

<!-- Rekap Ringkas Per Divisi -->
<div class="card no-print" style="margin-bottom:20px;">
    <div class="card-header">
        <h3 class="card-title">Rekap SPT per Divisi Cabang Olahraga</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Divisi Cabang Olahraga</th>
                        <th style="text-align:center;">SPT 3</th>
                        <th style="text-align:center;">SPT 2</th>
                        <th style="text-align:center;">SPT 1</th>
                        <th style="text-align:center;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($divisiRekap as $dr): ?>
                        <tr>
                            <td>
                                <a href="spt.php?divisi=<?= (int)$dr['id_divisi'] ?>" style="color:#93c5fd;font-weight:600;text-decoration:none;">
                                    <?= e($dr['nama_divisi']) ?>
                                </a>
                            </td>
                            <td style="text-align:center;"><span class="badge badge-success"><?= (int)$dr['spt3'] ?></span></td>
                            <td style="text-align:center;"><span class="badge badge-info"><?= (int)$dr['spt2'] ?></span></td>
                            <td style="text-align:center;"><span class="badge badge-warning"><?= (int)$dr['spt1'] ?></span></td>
                            <td style="text-align:center;"><strong><?= (int)$dr['total'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Daftar Detail SPT -->
<div class="card">
    <div class="card-body">
        <!-- Tab Filter SPT -->
        <div class="spt-tabs no-print">
            <a href="spt.php?spt=all<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === 'all' ? 'active' : '' ?>">
                Semua SPT <span class="spt-tab-count"><?= (int)($stats['total_spt'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=3<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '3' ? 'active' : '' ?>">
                SPT 3 <span class="spt-tab-count"><?= (int)($stats['spt3'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=2<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '2' ? 'active' : '' ?>">
                SPT 2 <span class="spt-tab-count"><?= (int)($stats['spt2'] ?? 0) ?></span>
            </a>
            <a href="spt.php?spt=1<?= $idDivisi ? '&divisi=' . $idDivisi : '' ?><?= $jkFilter ? '&jk=' . e($jkFilter) : '' ?>" class="spt-tab-btn <?= $sptTab === '1' ? 'active' : '' ?>">
                SPT 1 <span class="spt-tab-count"><?= (int)($stats['spt1'] ?? 0) ?></span>
            </a>
        </div>

        <!-- Bar Filter -->
        <form method="GET" action="" class="filter-bar no-print">
            <input type="hidden" name="spt" value="<?= e($sptTab) ?>">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Nama / No. Surat / Divisi</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Contoh: Adam Raidhani atau 390/Olahraga/A/2026..." value="<?= e($keyword) ?>">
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
            Menampilkan <strong style="color:#f8fafc;"><?= count($sptList) ?></strong> data anggota SPT.
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Surat</th>
                        <th>Nama Anggota</th>
                        <th>Divisi</th>
                        <th>SPT</th>
                        <th>JK</th>
                        <th>Sebutan</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sptList)): ?>
                        <tr>
                            <td colspan="8" style="text-align:center;padding:28px;">Tidak ada data SPT yang sesuai filter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sptList as $i => $row): ?>
                            <?php
                            $sptVal = (int)$row['spt'];
                            $sptCls = $sptVal === 3 ? 'badge-success' : ($sptVal === 2 ? 'badge-info' : 'badge-warning');
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td style="font-family:monospace;font-size:12.5px;">
                                    <?= !empty($row['no_surat']) ? e($row['no_surat']) : '<span style="color:#64748b;">-</span>' ?>
                                </td>
                                <td><strong><?= e($row['nama_lengkap']) ?></strong></td>
                                <td><span class="badge badge-primary"><?= e($row['nama_divisi'] ?? '-') ?></span></td>
                                <td><span class="badge <?= $sptCls ?>">SPT <?= $sptVal ?></span></td>
                                <td><?= e($row['jenis_kelamin'] ?? '-') ?></td>
                                <td><?= e($row['sebutan'] ?? '-') ?></td>
                                <td class="no-print">
                                    <div class="action-btns">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline"
                                            onclick="openSptModal(<?= (int)$row['id_anggota'] ?>, '<?= e(addslashes($row['nama_lengkap'])) ?>', '<?= e(addslashes((string)($row['no_surat'] ?? ''))) ?>', '<?= (int)$row['spt'] ?>', '<?= e((string)($row['jenis_kelamin'] ?? 'L')) ?>', '<?= e(addslashes((string)($row['sebutan'] ?? ($row['jenis_kelamin'] ?? 'L')))) ?>')"
                                        >Ubah SPT</button>
                                        <a href="edit.php?id=<?= (int)$row['id_anggota'] ?>" class="btn btn-sm btn-outline">Edit</a>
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

<!-- Modal Ubah SPT Cepat -->
<div class="spt-modal-backdrop no-print" id="sptModal">
    <div class="spt-modal-box">
        <h3 style="margin:0 0 6px;color:#f8fafc;">Perbarui Data SPT Anggota</h3>
        <p id="sptModalNama" style="margin:0 0 18px;color:#93c5fd;font-size:14px;font-weight:600;"></p>
        <form method="POST" action="spt.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_spt">
            <input type="hidden" name="id_anggota" id="modalIdAnggota" value="">
            <input type="hidden" name="redirect_query" value="<?= e($currentQuery) ?>">

            <div class="form-group">
                <label for="modalSpt">Tingkat SPT</label>
                <select id="modalSpt" name="spt" class="form-control">
                    <option value="">-- Belum SPT --</option>
                    <option value="1">SPT 1</option>
                    <option value="2">SPT 2</option>
                    <option value="3">SPT 3</option>
                </select>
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
        <h3 style="margin:0 0 6px;color:#f8fafc;">Kirim Notifikasi SPT ke Anggota</h3>
        <p style="margin:0 0 18px;color:#94a3b8;font-size:13px;">Kirim informasi jadwal pembagian, seleksi, atau pengumuman SPT ke portal notifikasi anggota.</p>
        <form method="POST" action="spt.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="kirim_notif_spt">

            <div class="form-group">
                <label for="notifTarget">Target Penerima (Anggota Aktif)</label>
                <select id="notifTarget" name="target" class="form-control">
                    <option value="all">Semua Anggota Aktif</option>
                    <option value="none">Anggota Belum SPT</option>
                    <option value="1">Anggota SPT 1</option>
                    <option value="2">Anggota SPT 2</option>
                    <option value="3">Anggota SPT 3</option>
                    <option value="angkatan_2024">Anggota Angkatan 2024</option>
                    <option value="angkatan_2025">Anggota Angkatan 2025</option>
                    <option value="angkatan_2026">Anggota Angkatan 2026</option>
                </select>
            </div>

            <div class="form-group">
                <label for="notifJudul">Judul Notifikasi *</label>
                <input type="text" id="notifJudul" name="judul" class="form-control" maxlength="160" placeholder="Contoh: Jadwal Verifikasi Berkas SPT 2" required>
            </div>

            <div class="form-group">
                <label for="notifPesan">Isi Pesan / Pengumuman SPT *</label>
                <textarea id="notifPesan" name="pesan" class="form-control" rows="4" placeholder="Tuliskan detail jadwal, lokasi, atau informasi SPT untuk anggota..." required></textarea>
            </div>

            <div class="action-btns" style="margin-top:16px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeNotifSptModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Notifikasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function openSptModal(id, nama, noSurat, spt, jk, sebutan) {
    document.getElementById('modalIdAnggota').value = id;
    document.getElementById('sptModalNama').textContent = nama;
    document.getElementById('modalNoSurat').value = noSurat;
    document.getElementById('modalSpt').value = spt;
    document.getElementById('modalJk').value = jk || 'L';
    document.getElementById('modalSebutan').value = sebutan || (jk === 'P' ? 'P' : 'L');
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
