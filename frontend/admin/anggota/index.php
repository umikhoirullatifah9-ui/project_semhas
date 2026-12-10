<?php
/**
 * Manajemen Anggota - Daftar, Pencarian, Filter Divisi, SPT & Angkatan, serta Hapus Anggota
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/spt_helper.php';

$pageTitle  = 'Manajemen Data Anggota';
$activeMenu = 'anggota';

// Proses Hapus Anggota (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $idHapus = (int)($_POST['id_anggota'] ?? 0);

    if ($idHapus > 0) {
        $stmtCek = $pdo->prepare("SELECT foto_profil, nama_lengkap FROM anggota WHERE id_anggota = :id");
        $stmtCek->execute([':id' => $idHapus]);
        $row = $stmtCek->fetch();

        if ($row) {
            if (!empty($row['foto_profil'])) {
                $filePath = ROOT_PATH . '/uploads/anggota/' . $row['foto_profil'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
            $del = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = :id");
            $del->execute([':id' => $idHapus]);
            set_flash('success', 'Data anggota "' . $row['nama_lengkap'] . '" berhasil dihapus.');
        }
    }
    header('Location: index.php');
    exit;
}

// Parameter Pencarian & Filter
$keyword   = trim($_GET['q'] ?? '');
$idDivisi  = (int)($_GET['divisi'] ?? 0);
$sptFilter = trim($_GET['spt'] ?? '');
$angkatan  = trim($_GET['angkatan'] ?? '');
$status    = trim($_GET['status'] ?? '');
$hpFilter  = trim($_GET['hp'] ?? '');

// Ringkasan Statistik Anggota & SPT
$statRow = $pdo->query("
    SELECT
        COUNT(*) AS total_semua,
        SUM(CASE WHEN spt = 3 THEN 1 ELSE 0 END) AS total_spt3,
        SUM(CASE WHEN spt = 2 THEN 1 ELSE 0 END) AS total_spt2,
        SUM(CASE WHEN spt = 1 THEN 1 ELSE 0 END) AS total_spt1,
        SUM(CASE WHEN TRIM(COALESCE(no_hp, '')) NOT IN ('', '-') THEN 1 ELSE 0 END) AS total_hp_terisi
    FROM anggota
")->fetch();

// Ambil daftar divisi dan angkatan untuk dropdown filter
$divisiOptions = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$angkatanOptions = $pdo->query("SELECT DISTINCT angkatan FROM anggota ORDER BY angkatan DESC")->fetchAll(PDO::FETCH_COLUMN);

// Query dinamis dengan Prepared Statement
$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(a.nama_lengkap LIKE :kw1 OR a.npm LIKE :kw2 OR a.kode_anggota LIKE :kw3 OR a.email LIKE :kw4 OR a.no_surat LIKE :kw5 OR a.no_hp LIKE :kw6 OR a.prodi LIKE :kw7)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
    $params[':kw4'] = "%{$keyword}%";
    $params[':kw5'] = "%{$keyword}%";
    $params[':kw6'] = "%{$keyword}%";
    $params[':kw7'] = "%{$keyword}%";
}
if ($idDivisi > 0) {
    $where[] = "a.id_divisi = :divisi";
    $params[':divisi'] = $idDivisi;
}
if ($sptFilter === 'none') {
    $where[] = "a.spt IS NULL";
} elseif (in_array($sptFilter, ['1', '2', '3'], true)) {
    $where[] = "a.spt = :spt";
    $params[':spt'] = (int)$sptFilter;
}
if ($angkatan !== '') {
    $where[] = "a.angkatan = :angkatan";
    $params[':angkatan'] = $angkatan;
}
if ($status !== '') {
    $where[] = "a.status_keanggotaan = :status";
    $params[':status'] = $status;
}
if ($hpFilter === 'terisi') {
    $where[] = "TRIM(COALESCE(a.no_hp, '')) NOT IN ('', '-')";
} elseif ($hpFilter === 'kosong') {
    $where[] = "TRIM(COALESCE(a.no_hp, '')) IN ('', '-')";
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT a.*, d.nama_divisi, j.nama_jabatan,
           (SELECT u.username FROM users u WHERE u.id_anggota = a.id_anggota AND u.role = 'anggota' ORDER BY u.id_user ASC LIMIT 1) AS login_username
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    {$whereSql}
    ORDER BY COALESCE(a.spt, 0) DESC, (a.no_surat IS NULL) ASC, a.no_surat ASC, a.nama_lengkap ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$anggotaList = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Daftar Anggota UKM Olahraga</h2>
        <p>Kelola data induk anggota, divisi cabang olahraga, tingkatan SPT, nomor surat, dan status aktif.</p>
    </div>
    <div class="action-btns">
        <a href="spt.php" class="btn btn-outline">Kelola Bagian SPT</a>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Anggota Baru</a>
    </div>
</div>

<!-- Kartu Ringkasan Cepat Anggota & SPT -->
<div class="stats-grid" style="margin-bottom:20px;">
    <a href="index.php" class="stat-card" style="text-decoration:none;<?= $sptFilter === '' ? 'border-color:#3b82f6;' : '' ?>">
        <div class="stat-icon blue">👥</div>
        <div>
            <div class="stat-label">Total Anggota</div>
            <div class="stat-value"><?= (int)($statRow['total_semua'] ?? 0) ?></div>
            <div class="stat-sub">Seluruh data terdaftar</div>
        </div>
    </a>
    <a href="index.php?spt=3" class="stat-card" style="text-decoration:none;<?= $sptFilter === '3' ? 'border-color:#ef4444;' : '' ?>">
        <div class="stat-icon" style="background:rgba(239,68,68,0.16);color:#f87171;">🚫</div>
        <div>
            <div class="stat-label">SPT 3 / Pemecatan</div>
            <div class="stat-value" style="color:#f87171;"><?= (int)($statRow['total_spt3'] ?? 0) ?></div>
            <div class="stat-sub">Sanksi terberat (Pasal 4)</div>
        </div>
    </a>
    <a href="index.php?spt=2" class="stat-card" style="text-decoration:none;<?= $sptFilter === '2' ? 'border-color:#f97316;' : '' ?>">
        <div class="stat-icon orange">⚡</div>
        <div>
            <div class="stat-label">Anggota SPT 2</div>
            <div class="stat-value" style="color:#fb923c;"><?= (int)($statRow['total_spt2'] ?? 0) ?></div>
            <div class="stat-sub">Peringatan 2 (Pasal 4)</div>
        </div>
    </a>
    <a href="index.php?spt=1" class="stat-card" style="text-decoration:none;<?= $sptFilter === '1' ? 'border-color:#f59e0b;' : '' ?>">
        <div class="stat-icon orange">⚠️</div>
        <div>
            <div class="stat-label">Anggota SPT 1</div>
            <div class="stat-value" style="color:#fbbf24;"><?= (int)($statRow['total_spt1'] ?? 0) ?></div>
            <div class="stat-sub">Peringatan 1 (Pasal 4)</div>
        </div>
    </a>
</div>

<div class="card">
    <div class="card-body">
        <!-- Filter & Pencarian -->
        <form method="GET" action="" class="filter-bar">
            <div class="filter-group" style="flex:2;">
                <label for="q">Pencarian (Nama / Prodi / No. HP / No. Surat / NPM / ID)</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik nama, prodi, no. HP, no. surat, NPM, atau ID..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="divisi">Filter Divisi</label>
                <select id="divisi" name="divisi" class="form-control">
                    <option value="0">-- Semua Divisi --</option>
                    <?php foreach ($divisiOptions as $div): ?>
                        <option value="<?= (int)$div['id_divisi'] ?>" <?= $idDivisi === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                            <?= e($div['nama_divisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="spt">Filter SPT</label>
                <select id="spt" name="spt" class="form-control">
                    <option value="">-- Semua SPT --</option>
                    <option value="3" <?= $sptFilter === '3' ? 'selected' : '' ?>>SPT 3 / Pemecatan</option>
                    <option value="2" <?= $sptFilter === '2' ? 'selected' : '' ?>>SPT 2</option>
                    <option value="1" <?= $sptFilter === '1' ? 'selected' : '' ?>>SPT 1</option>
                    <option value="none" <?= $sptFilter === 'none' ? 'selected' : '' ?>>Bebas SPT</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="angkatan">Angkatan</label>
                <select id="angkatan" name="angkatan" class="form-control">
                    <option value="">-- Semua --</option>
                    <?php foreach ($angkatanOptions as $thn): ?>
                        <option value="<?= e((string)$thn) ?>" <?= $angkatan === (string)$thn ? 'selected' : '' ?>>
                            <?= e((string)$thn) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">-- Semua --</option>
                    <option value="Aktif" <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="Non-Aktif" <?= $status === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                    <option value="Alumni" <?= $status === 'Alumni' ? 'selected' : '' ?>>Alumni</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="hp">Status No. HP</label>
                <select id="hp" name="hp" class="form-control">
                    <option value="">-- Semua --</option>
                    <option value="terisi" <?= $hpFilter === 'terisi' ? 'selected' : '' ?>>Sudah Isi No. HP</option>
                    <option value="kosong" <?= $hpFilter === 'kosong' ? 'selected' : '' ?>>Belum Isi No. HP</option>
                </select>
            </div>

            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Terapkan</button>
                <a href="index.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div style="margin-bottom:12px;font-size:13px;color:#94a3b8;">
            Menampilkan <strong style="color:#f8fafc;"><?= count($anggotaList) ?></strong> data anggota.
            &bull; <strong style="color:#34d399;"><?= (int)($statRow['total_hp_terisi'] ?? 0) ?></strong> / <?= (int)($statRow['total_semua'] ?? 0) ?> anggota sudah melengkapi No. HP (tersinkronisasi otomatis dari Profil Anggota).
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Profil &amp; Nama</th>
                        <th>No. HP / WA</th>
                        <th>Divisi &amp; Jabatan</th>
                        <th>SPT &amp; No. Surat</th>
                        <th>JK / Sebutan</th>
                        <th>ID, NPM &amp; Angkatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaList)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding: 28px;">Data anggota tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($anggotaList as $idx => $agt): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <?php if (!empty($agt['foto_profil']) && file_exists(ROOT_PATH . '/uploads/anggota/' . $agt['foto_profil'])): ?>
                                            <img src="<?= BASE_URL ?>/uploads/anggota/<?= e($agt['foto_profil']) ?>" alt="Foto" class="avatar-thumb">
                                        <?php else: ?>
                                            <div class="avatar-thumb"><?= e(strtoupper(substr($agt['nama_lengkap'], 0, 1))) ?></div>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= e($agt['nama_lengkap']) ?></strong>
                                            <?php if (!empty($agt['prodi'])): ?>
                                                <div style="font-size:12px;color:#cbd5e1;"><?= e($agt['prodi']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($agt['login_username'])): ?>
                                                <div style="font-size:11.5px;color:#94a3b8;">
                                                    Login: <code style="color:#93c5fd;"><?= e($agt['login_username']) ?></code>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (has_valid_no_hp($agt['no_hp'] ?? '')): ?>
                                        <?php $waUrl = format_wa_url($agt['no_hp']); ?>
                                        <div style="font-family:monospace;font-weight:600;color:#f8fafc;white-space:nowrap;"><?= e($agt['no_hp']) ?></div>
                                        <?php if ($waUrl): ?>
                                            <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener" style="display:inline-block;margin-top:3px;font-size:11.5px;color:#34d399;text-decoration:none;font-weight:600;">
                                                Chat WhatsApp &nearr;
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Belum diisi</span>
                                        <div style="font-size:11px;color:#64748b;margin-top:3px;">Menunggu isi di Profil</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= e($agt['nama_divisi'] ?? 'Belum Ditentukan') ?></span>
                                    <div style="font-size:12px;color:#94a3b8;margin-top:4px;"><?= e($agt['nama_jabatan'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <?php
                                    $agtSptVal = !empty($agt['spt']) ? (int)$agt['spt'] : null;
                                    $agtSptBadge = badge_spt_attrs($agtSptVal);
                                    ?>
                                    <span class="badge <?= e($agtSptBadge['class']) ?>" style="<?= e($agtSptBadge['style']) ?>">
                                        <?= e($agtSptBadge['label']) ?>
                                    </span>
                                    <?php if (!empty($agt['no_surat'])): ?>
                                        <div style="font-size:11.5px;color:#cbd5e1;margin-top:4px;font-family:monospace;"><?= e($agt['no_surat']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($agt['jenis_kelamin']) || !empty($agt['sebutan'])): ?>
                                        <?php $jkDisplay = strtoupper((string)($agt['sebutan'] ?: $agt['jenis_kelamin'])); ?>
                                        <span class="badge <?= ($agt['jenis_kelamin'] ?? $jkDisplay) === 'L' ? 'badge-primary' : 'badge-info' ?>"><?= e($jkDisplay) ?></span>
                                    <?php else: ?>
                                        <span style="color:#64748b;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-size:12px;color:#60a5fa;font-weight:600;"><?= e($agt['kode_anggota']) ?></div>
                                    <div style="font-size:12px;color:#cbd5e1;font-family:monospace;">NPM: <?= e($agt['npm']) ?></div>
                                    <div style="font-size:12px;color:#94a3b8;">Angkatan <?= e((string)$agt['angkatan']) ?></div>
                                </td>
                                <td>
                                    <?php
                                    $stClass = $agt['status_keanggotaan'] === 'Aktif' ? 'badge-success' : ($agt['status_keanggotaan'] === 'Alumni' ? 'badge-info' : 'badge-danger');
                                    ?>
                                    <span class="badge <?= $stClass ?>"><?= e($agt['status_keanggotaan']) ?></span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="edit.php?id=<?= (int)$agt['id_anggota'] ?>" class="btn btn-sm btn-outline" title="Edit Anggota">Edit</a>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus anggota <?= e(addslashes($agt['nama_lengkap'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_anggota" value="<?= (int)$agt['id_anggota'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">Hapus</button>
                                        </form>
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

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
