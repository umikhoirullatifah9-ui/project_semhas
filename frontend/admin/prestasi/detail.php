<?php
/**
 * Detail Prestasi UKM / Anggota (Tampilan Dokumentasi & Sertifikat Lengkap)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_login(); // Dapat diakses oleh Admin maupun Anggota

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, d.nama_divisi, d.kode_divisi, a.npm, a.kode_anggota
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    WHERE p.id_prestasi = :id
");
$stmt->execute([':id' => $id]);
$pres = $stmt->fetch();

if (!$pres) {
    set_flash('danger', 'Data prestasi tidak ditemukan.');
    $back = ($_SESSION['role'] === 'admin') ? 'index.php' : BASE_URL . '/anggota/prestasi.php';
    header('Location: ' . $back);
    exit;
}

$pageTitle  = 'Detail Prestasi: ' . $pres['nama_prestasi'];
$activeMenu = 'prestasi';

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2><?= e($pres['nama_prestasi']) ?></h2>
        <p>Tingkat <?= e($pres['tingkat_kompetisi']) ?> &bull; Raihan: <strong><?= e($pres['peringkat']) ?></strong></p>
    </div>
    <div class="action-btns">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="edit.php?id=<?= (int)$pres['id_prestasi'] ?>" class="btn btn-primary">Edit Prestasi</a>
            <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/anggota/prestasi.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 1fr 1.2fr; align-items: start;">
    <!-- Rincian Informasi Prestasi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informasi Penghargaan</h3>
            <span class="badge badge-success">🏆 <?= e($pres['peringkat']) ?></span>
        </div>
        <div class="card-body">
            <table class="table">
                <tbody>
                    <tr>
                        <th>Nama Prestasi</th>
                        <td><strong><?= e($pres['nama_prestasi']) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Kategori Peraih</th>
                        <td><span class="badge badge-primary"><?= e($pres['kategori_peraih']) ?></span></td>
                    </tr>
                    <tr>
                        <th>Nama Peraih</th>
                        <td>
                            <strong><?= e($pres['nama_peraih']) ?></strong>
                            <?php if (!empty($pres['npm'])): ?>
                                <div style="font-size:12px;color:#64748b;">NPM: <?= e($pres['npm']) ?> (<?= e($pres['kode_anggota']) ?>)</div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Cabang Olahraga</th>
                        <td><?= e($pres['nama_divisi'] ?? 'UKM Olahraga') ?></td>
                    </tr>
                    <tr>
                        <th>Nama Kompetisi</th>
                        <td><?= e($pres['nama_kompetisi']) ?></td>
                    </tr>
                    <tr>
                        <th>Tingkat</th>
                        <td><span class="badge badge-info"><?= e($pres['tingkat_kompetisi']) ?></span></td>
                    </tr>
                    <tr>
                        <th>Tanggal Diraih</th>
                        <td><?= format_tanggal($pres['tanggal_prestasi'], true) ?></td>
                    </tr>
                    <tr>
                        <th>Deskripsi</th>
                        <td><?= nl2br(e($pres['deskripsi'] ?: '-')) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tampilan Galeri Foto Dokumentasi & Sertifikat -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Foto Dokumentasi Prestasi -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Foto Dokumentasi Prestasi</h3>
            </div>
            <div class="card-body" style="text-align:center;">
                <?php if (!empty($pres['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['foto_dokumentasi'])): ?>
                    <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" alt="Foto Dokumentasi" style="width:100%;max-height:280px;object-fit:cover;border-radius:10px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
                    <div style="margin-top:12px;">
                        <a href="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" target="_blank" class="btn btn-sm btn-outline">Buka Foto Dokumentasi Penuh</a>
                    </div>
                <?php else: ?>
                    <div style="padding:32px;color:#94a3b8;background:rgba(15,23,42,0.65);border-radius:8px;border:1px dashed rgba(148,163,184,0.35);">
                        Belum ada foto dokumentasi untuk prestasi ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Foto Sertifikat / Piagam -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Foto Sertifikat / Piagam Penghargaan</h3>
            </div>
            <div class="card-body" style="text-align:center;">
                <?php if (!empty($pres['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['file_bukti'])): ?>
                    <?php $ext = strtolower(pathinfo($pres['file_bukti'], PATHINFO_EXTENSION)); ?>
                    <?php if ($ext === 'pdf'): ?>
                        <div style="padding:24px;background:rgba(15,23,42,0.65);border-radius:8px;border:1px solid rgba(255,255,255,0.08);">
                            <div style="font-size:36px;">📄</div>
                            <p style="margin:8px 0;">Dokumen Sertifikat dalam format PDF</p>
                            <a href="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['file_bukti']) ?>" target="_blank" class="btn btn-sm btn-primary">Buka Dokumen PDF</a>
                        </div>
                    <?php else: ?>
                        <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['file_bukti']) ?>" alt="Sertifikat" style="width:100%;max-height:280px;object-fit:contain;border-radius:10px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);background:#0f172a;">
                        <div style="margin-top:12px;">
                            <a href="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['file_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline">Buka Sertifikat Ukuran Penuh</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="padding:32px;color:#94a3b8;background:rgba(15,23,42,0.65);border-radius:8px;border:1px dashed rgba(148,163,184,0.35);">
                        Belum ada file sertifikat/piagam yang diunggah.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

