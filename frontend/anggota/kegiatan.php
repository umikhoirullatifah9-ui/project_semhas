<?php
/**
 * Halaman Informasi Kegiatan (Portal Anggota)
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Informasi Kegiatan';
$activeMenu = 'kegiatan';

$jenisFilter = trim($_GET['jenis'] ?? '');
$whereSql = '';
$params = [];

if ($jenisFilter !== '') {
    $whereSql = 'WHERE k.jenis_kegiatan = :j';
    $params[':j'] = $jenisFilter;
}

$stmt = $pdo->prepare("
    SELECT k.*, d.nama_divisi
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    {$whereSql}
    ORDER BY k.tanggal DESC, k.waktu_mulai DESC
");
$stmt->execute($params);
$kegiatanList = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Informasi Kegiatan &amp; Jadwal Latihan</h2>
        <p>Daftar lengkap agenda latihan rutin, program kerja, dan kegiatan UKM Olahraga.</p>
    </div>
    <div class="action-btns">
        <a href="kegiatan.php" class="btn <?= $jenisFilter === '' ? 'btn-navy' : 'btn-outline' ?>">Semua</a>
        <a href="kegiatan.php?jenis=Latihan+Rutin" class="btn <?= $jenisFilter === 'Latihan Rutin' ? 'btn-navy' : 'btn-outline' ?>">Latihan Rutin</a>
        <a href="kegiatan.php?jenis=Program+Kerja" class="btn <?= $jenisFilter === 'Program Kerja' ? 'btn-navy' : 'btn-outline' ?>">Program Kerja</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kegiatan &amp; Deskripsi</th>
                    <th>Jenis &amp; Divisi</th>
                    <th>Tanggal &amp; Waktu</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kegiatanList)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:24px;">Tidak ada informasi kegiatan.</td></tr>
                <?php else: ?>
                    <?php foreach ($kegiatanList as $k): ?>
                        <tr>
                            <td><strong><?= e($k['kode_kegiatan']) ?></strong></td>
                            <td>
                                <strong><?= e($k['nama_kegiatan']) ?></strong>
                                <div style="font-size:12.5px;color:#64748b;margin-top:3px;"><?= e($k['deskripsi']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= e($k['jenis_kegiatan']) ?></span>
                                <div style="font-size:12px;color:#2563eb;margin-top:4px;"><?= e($k['nama_divisi'] ?? 'Semua Divisi') ?></div>
                            </td>
                            <td>
                                <div><?= format_tanggal($k['tanggal'], true) ?></div>
                                <div style="font-size:12px;color:#64748b;"><?= substr($k['waktu_mulai'], 0, 5) ?> - <?= substr($k['waktu_selesai'], 0, 5) ?> WIB</div>
                            </td>
                            <td><?= e($k['lokasi']) ?></td>
                            <td><span class="badge badge-success"><?= e($k['status_kegiatan']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

