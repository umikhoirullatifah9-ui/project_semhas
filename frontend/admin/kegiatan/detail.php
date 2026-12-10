<?php
/**
 * Detail Kegiatan UKM beserta Rekapitulasi Kehadiran & Pintasan Absensi
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT k.*, d.nama_divisi
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    WHERE k.id_kegiatan = :id
");
$stmt->execute([':id' => $id]);
$keg = $stmt->fetch();

if (!$keg) {
    set_flash('danger', 'Data kegiatan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Detail Kegiatan';
$activeMenu = 'kegiatan';

// Ambil daftar absensi pada kegiatan ini
$stAbs = $pdo->prepare("
    SELECT ab.*, a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi
    FROM absensi ab
    INNER JOIN anggota a ON ab.id_anggota = a.id_anggota
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    WHERE ab.id_kegiatan = :id
    ORDER BY a.nama_lengkap ASC
");
$stAbs->execute([':id' => $id]);
$absensiList = $stAbs->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2><?= e($keg['nama_kegiatan']) ?></h2>
        <p>Kode Kegiatan: <strong><?= e($keg['kode_kegiatan']) ?></strong> &bull; Jenis: <strong><?= e($keg['jenis_kegiatan']) ?></strong></p>
    </div>
    <div class="action-btns">
        <?php if ($keg['jenis_kegiatan'] === 'Latihan Rutin'): ?>
            <a href="<?= BASE_URL ?>/admin/absensi/latihan.php?id_kegiatan=<?= (int)$keg['id_kegiatan'] ?>" class="btn btn-primary">Kelola Absensi Latihan</a>
        <?php elseif ($keg['jenis_kegiatan'] === 'Program Kerja'): ?>
            <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_kegiatan=<?= (int)$keg['id_kegiatan'] ?>" class="btn btn-primary">Kelola Absensi Proker</a>
        <?php endif; ?>
        <a href="edit.php?id=<?= (int)$keg['id_kegiatan'] ?>" class="btn btn-outline">Edit Kegiatan</a>
        <a href="index.php" class="btn btn-outline">&larr; Kembali</a>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 1fr 1.6fr; align-items: start;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informasi Lengkap Kegiatan</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tbody>
                    <tr>
                        <th>ID / Kode</th>
                        <td><strong><?= e($keg['kode_kegiatan']) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Jenis Kegiatan</th>
                        <td><span class="badge badge-info"><?= e($keg['jenis_kegiatan']) ?></span></td>
                    </tr>
                    <tr>
                        <th>Divisi Terkait</th>
                        <td><?= e($keg['nama_divisi'] ?? 'Seluruh Divisi UKM') ?></td>
                    </tr>
                    <tr>
                        <th>Tanggal</th>
                        <td><?= format_tanggal($keg['tanggal'], true) ?></td>
                    </tr>
                    <tr>
                        <th>Waktu</th>
                        <td><?= substr($keg['waktu_mulai'], 0, 5) ?> - <?= substr($keg['waktu_selesai'], 0, 5) ?> WIB</td>
                    </tr>
                    <tr>
                        <th>Lokasi</th>
                        <td><?= e($keg['lokasi']) ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><span class="badge badge-success"><?= e($keg['status_kegiatan']) ?></span></td>
                    </tr>
                    <tr>
                        <th>Deskripsi</th>
                        <td><?= nl2br(e($keg['deskripsi'] ?: '-')) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Kehadiran Anggota (<?= count($absensiList) ?> Tercatat)</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NPM &amp; Nama Anggota</th>
                        <th>Divisi</th>
                        <th>Status Kehadiran</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($absensiList)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:22px;">Belum ada data absensi yang dicatat untuk kegiatan ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($absensiList as $idx => $ab): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td>
                                    <strong><?= e($ab['nama_lengkap']) ?></strong>
                                    <div style="font-size:12px;color:#64748b;"><?= e($ab['npm']) ?></div>
                                </td>
                                <td><?= e($ab['nama_divisi'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    $b = 'badge-secondary';
                                    if ($ab['status_kehadiran'] === 'Hadir') $b = 'badge-success';
                                    elseif ($ab['status_kehadiran'] === 'Izin') $b = 'badge-info';
                                    elseif ($ab['status_kehadiran'] === 'Sakit') $b = 'badge-warning';
                                    elseif ($ab['status_kehadiran'] === 'Alpa') $b = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $b ?>"><?= e($ab['status_kehadiran']) ?></span>
                                </td>
                                <td><?= e($ab['keterangan'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

