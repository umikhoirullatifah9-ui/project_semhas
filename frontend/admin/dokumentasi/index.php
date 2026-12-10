<?php
/**
 * Manajemen Dokumentasi Kegiatan UKM Olahraga (Upload Foto, Galeri, Filter Kategori & Hapus)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Dokumentasi Kegiatan';
$activeMenu = 'dokumentasi';

// Proses Upload Dokumentasi Baru atau Hapus Dokumentasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $judul    = trim($_POST['judul_dokumentasi'] ?? '');
        $id_keg   = !empty($_POST['id_kegiatan']) ? (int)$_POST['id_kegiatan'] : null;
        $kategori = $_POST['kategori_kegiatan'] ?? 'Latihan Rutin';
        $tanggal  = $_POST['tanggal_kegiatan'] ?? date('Y-m-d');
        $desk     = trim($_POST['deskripsi'] ?? '');

        if ($judul === '') {
            set_flash('danger', 'Judul dokumentasi wajib diisi.');
        } elseif (empty($_FILES['file_foto']['name'])) {
            set_flash('danger', 'Silakan pilih file foto dokumentasi yang akan diunggah.');
        } else {
            $up = upload_file($_FILES['file_foto'], 'dokumentasi', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 3);
            if (!$up['status']) {
                set_flash('danger', $up['message']);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO dokumentasi (id_kegiatan, judul_dokumentasi, kategori_kegiatan, tanggal_kegiatan, deskripsi, file_foto, uploaded_by)
                    VALUES (:keg, :judul, :kat, :tgl, :desk, :foto, :uid)
                ");
                $stmt->execute([
                    ':keg'   => $id_keg,
                    ':judul' => $judul,
                    ':kat'   => $kategori,
                    ':tgl'   => $tanggal,
                    ':desk'  => $desk,
                    ':foto'  => $up['filename'],
                    ':uid'   => $_SESSION['user_id'] ?? null
                ]);
                set_flash('success', 'Dokumentasi "' . $judul . '" berhasil diunggah ke galeri.');
            }
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $idHapus = (int)($_POST['id_dokumentasi'] ?? 0);
        if ($idHapus > 0) {
            $st = $pdo->prepare("SELECT file_foto, judul_dokumentasi FROM dokumentasi WHERE id_dokumentasi = :id");
            $st->execute([':id' => $idHapus]);
            $row = $st->fetch();
            if ($row) {
                if (!empty($row['file_foto']) && file_exists(ROOT_PATH . '/uploads/dokumentasi/' . $row['file_foto'])) {
                    @unlink(ROOT_PATH . '/uploads/dokumentasi/' . $row['file_foto']);
                }
                $del = $pdo->prepare("DELETE FROM dokumentasi WHERE id_dokumentasi = :id");
                $del->execute([':id' => $idHapus]);
                set_flash('success', 'Dokumentasi "' . $row['judul_dokumentasi'] . '" berhasil dihapus.');
            }
        }
        header('Location: index.php');
        exit;
    }
}

$kategoriFilter = trim($_GET['kategori'] ?? '');
$kegiatanOptions = $pdo->query("SELECT id_kegiatan, nama_kegiatan, tanggal FROM kegiatan ORDER BY tanggal DESC")->fetchAll();

$whereSql = '';
$params = [];
if ($kategoriFilter !== '') {
    $whereSql = 'WHERE dk.kategori_kegiatan = :kat';
    $params[':kat'] = $kategoriFilter;
}

$stmt = $pdo->prepare("
    SELECT dk.*, k.nama_kegiatan
    FROM dokumentasi dk
    LEFT JOIN kegiatan k ON dk.id_kegiatan = k.id_kegiatan
    {$whereSql}
    ORDER BY dk.tanggal_kegiatan DESC, dk.id_dokumentasi DESC
");
$stmt->execute($params);
$dokumentasiList = $stmt->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen &amp; Galeri Dokumentasi</h2>
        <p>Unggah dan kelola dokumentasi foto latihan rutin, program kerja, maupun turnamen UKM Olahraga.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 1fr 1.8fr; align-items: start;">
    <!-- Form Upload Dokumentasi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Upload Dokumentasi Baru</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">

                <div class="form-group">
                    <label for="judul_dokumentasi">Judul Dokumentasi *</label>
                    <input type="text" id="judul_dokumentasi" name="judul_dokumentasi" class="form-control" placeholder="Contoh: Latihan Sparring Futsal Putra" required>
                </div>

                <div class="form-group">
                    <label for="kategori_kegiatan">Kategori Kegiatan *</label>
                    <select id="kategori_kegiatan" name="kategori_kegiatan" class="form-control" required>
                        <option value="Latihan Rutin">Latihan Rutin</option>
                        <option value="Program Kerja">Program Kerja</option>
                        <option value="Kompetisi & Turnamen">Kompetisi &amp; Turnamen</option>
                        <option value="Kegiatan Lainnya">Kegiatan Lainnya</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_kegiatan">Kaitkan dengan Agenda Kegiatan (Opsional)</label>
                    <select id="id_kegiatan" name="id_kegiatan" class="form-control">
                        <option value="">-- Tanpa Agenda Spesifik --</option>
                        <?php foreach ($kegiatanOptions as $keg): ?>
                            <option value="<?= (int)$keg['id_kegiatan'] ?>">
                                <?= e($keg['nama_kegiatan']) ?> (<?= format_tanggal($keg['tanggal']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_kegiatan">Tanggal Kegiatan *</label>
                    <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="file_foto">Pilih Foto Kegiatan (JPG, PNG, WEBP, SVG - Maks 3MB) *</label>
                    <input type="file" id="file_foto" name="file_foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg" data-preview="previewDok" required>
                    <img id="previewDok" src="" alt="Preview" style="display:none;margin-top:10px;width:100%;max-height:160px;object-fit:cover;border-radius:8px;">
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Foto</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Keterangan singkat dokumentasi..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">+ Unggah Dokumentasi</button>
            </form>
        </div>
    </div>

    <!-- Galeri Dokumentasi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Galeri Dokumentasi (<?= count($dokumentasiList) ?> Foto)</h3>
            <form method="GET" action="" style="display:flex;gap:8px;">
                <select name="kategori" class="form-control" onchange="this.form.submit()" style="padding:6px 10px;font-size:12.5px;">
                    <option value="">Semua Kategori</option>
                    <?php foreach (['Latihan Rutin', 'Program Kerja', 'Kompetisi & Turnamen', 'Kegiatan Lainnya'] as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $kategoriFilter === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="card-body">
            <?php if (empty($dokumentasiList)): ?>
                <div style="text-align:center;padding:32px;color:#94a3b8;">Belum ada dokumentasi pada kategori ini.</div>
            <?php else: ?>
                <div class="gallery-grid">
                    <?php foreach ($dokumentasiList as $dok): ?>
                        <div class="gallery-card">
                            <div class="gallery-img-wrap">
                                <img src="<?= BASE_URL ?>/uploads/dokumentasi/<?= e($dok['file_foto']) ?>" alt="<?= e($dok['judul_dokumentasi']) ?>">
                            </div>
                            <div class="gallery-body">
                                <div style="display:flex;justify-content:space-between;align-items:center;">
                                    <span class="badge badge-primary"><?= e($dok['kategori_kegiatan']) ?></span>
                                    <span style="font-size:11.5px;color:#94a3b8;"><?= format_tanggal($dok['tanggal_kegiatan']) ?></span>
                                </div>
                                <h4 class="gallery-title"><?= e($dok['judul_dokumentasi']) ?></h4>
                                <p class="gallery-desc"><?= e($dok['deskripsi'] ?: '-') ?></p>
                                <div class="action-btns" style="justify-content:space-between;border-top:1px solid rgba(255,255,255,0.08);padding-top:10px;">
                                    <a href="<?= BASE_URL ?>/uploads/dokumentasi/<?= e($dok['file_foto']) ?>" target="_blank" class="btn btn-sm btn-outline">Buka Penuh</a>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Hapus foto dokumentasi ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_dokumentasi" value="<?= (int)$dok['id_dokumentasi'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

