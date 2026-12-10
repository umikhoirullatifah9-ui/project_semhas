<?php
/**
 * Halaman Informasi Prestasi (Portal Anggota)
 * Menampilkan daftar prestasi beserta galeri foto dokumentasi dan bukti penghargaan.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Informasi Prestasi';
$activeMenu = 'prestasi';

$prestasiList = $pdo->query("
    SELECT p.*, d.nama_divisi
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    ORDER BY p.tanggal_prestasi DESC
")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Informasi Prestasi UKM &amp; Anggota</h2>
        <p>Daftar perolehan gelar juara, medali, foto dokumentasi seremoni, dan pencapaian kompetisi mahasiswa UKM Olahraga.</p>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto Dokumentasi</th>
                    <th>Nama Prestasi &amp; Deskripsi</th>
                    <th>Peraih &amp; Divisi</th>
                    <th>Kompetisi &amp; Tingkat</th>
                    <th>Pencapaian</th>
                    <th>Tanggal</th>
                    <th>Detail &amp; Bukti</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prestasiList as $i => $pr): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <?php if (!empty($pr['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pr['foto_dokumentasi'])): ?>
                                <a href="<?= BASE_URL ?>/admin/prestasi/detail.php?id=<?= (int)$pr['id_prestasi'] ?>" title="Lihat Foto Dokumentasi">
                                    <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pr['foto_dokumentasi']) ?>" alt="Foto" style="width:72px;height:52px;object-fit:cover;border-radius:6px;border:1px solid rgba(255,255,255,0.18);">
                                </a>
                            <?php else: ?>
                                <div style="width:72px;height:52px;border-radius:6px;background:rgba(15,23,42,0.65);display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:10px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.35);text-align:center;line-height:1.2;padding:2px;">
                                    <span style="font-size:14px;">🏆</span>
                                    <span>Belum ada foto</span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/prestasi/detail.php?id=<?= (int)$pr['id_prestasi'] ?>" style="font-weight:700;color:#f8fafc;">
                                <?= e($pr['nama_prestasi']) ?>
                            </a>
                            <div style="font-size:12px;color:#94a3b8;margin-top:4px;line-height:1.5;"><?= e($pr['deskripsi']) ?></div>
                        </td>
                        <td>
                            <strong style="color:#f8fafc;"><?= e($pr['nama_peraih']) ?></strong>
                            <div style="font-size:12px;color:#38bdf8;margin-top:2px;"><?= e($pr['nama_divisi'] ?? 'UKM Olahraga') ?></div>
                        </td>
                        <td>
                            <div><?= e($pr['nama_kompetisi']) ?></div>
                            <span class="badge badge-primary" style="margin-top:4px;"><?= e($pr['tingkat_kompetisi']) ?></span>
                        </td>
                        <td><span class="badge badge-success">🏆 <?= e($pr['peringkat']) ?></span></td>
                        <td><?= format_tanggal($pr['tanggal_prestasi']) ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="<?= BASE_URL ?>/admin/prestasi/detail.php?id=<?= (int)$pr['id_prestasi'] ?>" class="btn btn-sm btn-outline">Lihat Detail &amp; Foto</a>
                                <?php if (!empty($pr['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pr['file_bukti'])): ?>
                                    <a href="<?= BASE_URL ?>/uploads/prestasi/<?= e($pr['file_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline">Sertifikat</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
