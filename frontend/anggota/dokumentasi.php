<?php
/**
 * Halaman Galeri Dokumentasi Kegiatan (Portal Anggota)
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Dokumentasi Kegiatan';
$activeMenu = 'dokumentasi';

$dokumentasiList = $pdo->query("
    SELECT dk.*, k.nama_kegiatan
    FROM dokumentasi dk
    LEFT JOIN kegiatan k ON dk.id_kegiatan = k.id_kegiatan
    ORDER BY dk.tanggal_kegiatan DESC, dk.id_dokumentasi DESC
")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Galeri Dokumentasi Kegiatan UKM</h2>
        <p>Kumpulan arsip foto kegiatan latihan rutin, program kerja, dan kejuaraan UKM Olahraga.</p>
    </div>
</div>

<div class="gallery-grid">
    <?php foreach ($dokumentasiList as $dok): ?>
        <div class="gallery-card">
            <div class="gallery-img-wrap">
                <img src="<?= BASE_URL ?>/uploads/dokumentasi/<?= e($dok['file_foto']) ?>" alt="<?= e($dok['judul_dokumentasi']) ?>">
            </div>
            <div class="gallery-body">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span class="badge badge-primary"><?= e($dok['kategori_kegiatan']) ?></span>
                    <span style="font-size:11.5px;color:#64748b;"><?= format_tanggal($dok['tanggal_kegiatan']) ?></span>
                </div>
                <h4 class="gallery-title"><?= e($dok['judul_dokumentasi']) ?></h4>
                <p class="gallery-desc"><?= e($dok['deskripsi'] ?: '-') ?></p>
                <a href="<?= BASE_URL ?>/uploads/dokumentasi/<?= e($dok['file_foto']) ?>" target="_blank" class="btn btn-sm btn-outline">Lihat Foto Penuh</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

