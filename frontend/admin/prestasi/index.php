<?php
/**
 * Manajemen Prestasi Anggota & UKM Olahraga (CRUD + Upload Foto Dokumentasi & Sertifikat)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Prestasi';
$activeMenu = 'prestasi';

// Proses Hapus Prestasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $idHapus = (int)($_POST['id_prestasi'] ?? 0);
    if ($idHapus > 0) {
        $st = $pdo->prepare("SELECT foto_dokumentasi, file_bukti, nama_prestasi FROM prestasi WHERE id_prestasi = :id");
        $st->execute([':id' => $idHapus]);
        $row = $st->fetch();
        if ($row) {
            if (!empty($row['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $row['foto_dokumentasi'])) {
                @unlink(ROOT_PATH . '/uploads/prestasi/' . $row['foto_dokumentasi']);
            }
            if (!empty($row['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $row['file_bukti'])) {
                @unlink(ROOT_PATH . '/uploads/prestasi/' . $row['file_bukti']);
            }
            $del = $pdo->prepare("DELETE FROM prestasi WHERE id_prestasi = :id");
            $del->execute([':id' => $idHapus]);
            set_flash('success', 'Data prestasi "' . $row['nama_prestasi'] . '" berhasil dihapus.');
        }
    }
    header('Location: index.php');
    exit;
}

$tingkatFilter = trim($_GET['tingkat'] ?? '');
$keyword       = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(p.nama_prestasi LIKE :kw1 OR p.nama_peraih LIKE :kw2 OR p.nama_kompetisi LIKE :kw3)";
    $params[':kw1'] = "%{$keyword}%";
    $params[':kw2'] = "%{$keyword}%";
    $params[':kw3'] = "%{$keyword}%";
}
if ($tingkatFilter !== '') {
    $where[] = "p.tingkat_kompetisi = :tingkat";
    $params[':tingkat'] = $tingkatFilter;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT p.*, d.nama_divisi
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    {$whereSql}
    ORDER BY p.tanggal_prestasi DESC
");
$stmt->execute($params);
$prestasiList = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Daftar Prestasi Anggota &amp; UKM</h2>
        <p>Rekam jejak kejuaraan, medali, foto dokumentasi seremoni, dan sertifikat prestasi mahasiswa UKM Olahraga.</p>
    </div>
    <div class="action-btns">
        <a href="tambah.php" class="btn btn-primary">+ Catat Prestasi Baru</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="" class="filter-bar">
            <div class="filter-group" style="flex:2;">
                <label for="q">Cari Nama Prestasi / Peraih / Nama Kompetisi</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Ketik kata kunci..." value="<?= e($keyword) ?>">
            </div>

            <div class="filter-group">
                <label for="tingkat">Tingkat Kompetisi</label>
                <select id="tingkat" name="tingkat" class="form-control">
                    <option value="">-- Semua Tingkat --</option>
                    <?php foreach (['Kampus / Internal', 'Regional / Kota', 'Provinsi', 'Nasional', 'Internasional'] as $tk): ?>
                        <option value="<?= e($tk) ?>" <?= $tingkatFilter === $tk ? 'selected' : '' ?>><?= e($tk) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Filter</button>
                <a href="index.php" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto Dokumentasi</th>
                        <th>Nama Prestasi &amp; Kompetisi</th>
                        <th>Peraih &amp; Divisi</th>
                        <th>Tingkat</th>
                        <th>Peringkat / Capaian</th>
                        <th>Tanggal</th>
                        <th>Sertifikat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prestasiList)): ?>
                        <tr><td colspan="9" style="text-align:center;padding:24px;">Belum ada data prestasi yang sesuai.</td></tr>
                    <?php else: ?>
                        <?php foreach ($prestasiList as $idx => $pres): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <?php if (!empty($pres['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['foto_dokumentasi'])): ?>
                                        <a href="detail.php?id=<?= (int)$pres['id_prestasi'] ?>" title="Lihat Foto Dokumentasi">
                                            <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" alt="Foto" style="width:72px;height:52px;object-fit:cover;border-radius:6px;border:1px solid rgba(255,255,255,0.18);">
                                        </a>
                                    <?php else: ?>
                                        <div style="width:72px;height:52px;border-radius:6px;background:rgba(15,23,42,0.65);display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:10px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.35);text-align:center;line-height:1.2;padding:2px;">
                                            <span style="font-size:14px;">🏆</span>
                                            <span>Belum ada foto</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="detail.php?id=<?= (int)$pres['id_prestasi'] ?>" style="font-weight:700;color:#f8fafc;">
                                        <?= e($pres['nama_prestasi']) ?>
                                    </a>
                                    <div style="font-size:12px;color:#94a3b8;margin-top:2px;"><?= e($pres['nama_kompetisi']) ?></div>
                                </td>
                                <td>
                                    <strong style="color:#f8fafc;"><?= e($pres['nama_peraih']) ?></strong>
                                    <div style="font-size:11.5px;color:#38bdf8;"><?= e($pres['kategori_peraih']) ?> &bull; <?= e($pres['nama_divisi'] ?? 'UKM Olahraga') ?></div>
                                </td>
                                <td><span class="badge badge-primary"><?= e($pres['tingkat_kompetisi']) ?></span></td>
                                <td><span class="badge badge-success">🏆 <?= e($pres['peringkat']) ?></span></td>
                                <td><?= format_tanggal($pres['tanggal_prestasi']) ?></td>
                                <td>
                                    <?php if (!empty($pres['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['file_bukti'])): ?>
                                        <a href="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['file_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline">Lihat Bukti</a>
                                    <?php else: ?>
                                        <span style="font-size:12px;color:#94a3b8;">Belum diunggah</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="detail.php?id=<?= (int)$pres['id_prestasi'] ?>" class="btn btn-sm btn-outline" title="Lihat Detail & Foto">Detail</a>
                                        <a href="edit.php?id=<?= (int)$pres['id_prestasi'] ?>" class="btn btn-sm btn-outline" title="Edit">Edit</a>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus prestasi <?= e(addslashes($pres['nama_prestasi'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_prestasi" value="<?= (int)$pres['id_prestasi'] ?>">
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
