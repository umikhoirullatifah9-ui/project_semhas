<?php
/**
 * Edit Data Prestasi Anggota / UKM Olahraga
 * Admin dapat melihat, mengganti, atau menghapus Foto Dokumentasi Prestasi & Sertifikat
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM prestasi WHERE id_prestasi = :id");
$stmt->execute([':id' => $id]);
$pres = $stmt->fetch();

if (!$pres) {
    set_flash('danger', 'Data prestasi tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Edit Data Prestasi';
$activeMenu = 'prestasi';

$anggotaList = $pdo->query("SELECT id_anggota, npm, nama_lengkap FROM anggota ORDER BY nama_lengkap ASC")->fetchAll();
$divisiList  = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nama_prestasi     = trim($_POST['nama_prestasi'] ?? '');
    $kategori_peraih   = $_POST['kategori_peraih'] ?? 'Individu';
    $id_anggota        = !empty($_POST['id_anggota']) ? (int)$_POST['id_anggota'] : null;
    $nama_peraih       = trim($_POST['nama_peraih'] ?? '');
    $id_divisi         = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
    $nama_kompetisi    = trim($_POST['nama_kompetisi'] ?? '');
    $tingkat_kompetisi = $_POST['tingkat_kompetisi'] ?? 'Regional / Kota';
    $peringkat         = trim($_POST['peringkat'] ?? '');
    $tanggal_prestasi  = $_POST['tanggal_prestasi'] ?? $pres['tanggal_prestasi'];
    $deskripsi         = trim($_POST['deskripsi'] ?? '');
    $hapusFotoDok      = isset($_POST['hapus_foto_dok']);
    $hapusFileBukti    = isset($_POST['hapus_file_bukti']);

    if ($nama_prestasi === '' || $nama_peraih === '' || $nama_kompetisi === '' || $peringkat === '') {
        $errors[] = 'Nama prestasi, nama peraih, nama kompetisi, dan peringkat wajib diisi.';
    }

    // Kelola Foto Dokumentasi Prestasi
    $fotoDokumentasi = $pres['foto_dokumentasi'];
    if ($hapusFotoDok && !empty($fotoDokumentasi)) {
        $pathOldDok = ROOT_PATH . '/uploads/prestasi/' . $fotoDokumentasi;
        if (file_exists($pathOldDok)) {
            @unlink($pathOldDok);
        }
        $fotoDokumentasi = null;
    }
    if (!empty($_FILES['foto_dokumentasi']['name'])) {
        $upDok = upload_file($_FILES['foto_dokumentasi'], 'prestasi', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 3);
        if (!$upDok['status']) {
            $errors[] = 'Foto dokumentasi: ' . $upDok['message'];
        } else {
            if (!empty($pres['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['foto_dokumentasi'])) {
                @unlink(ROOT_PATH . '/uploads/prestasi/' . $pres['foto_dokumentasi']);
            }
            $fotoDokumentasi = $upDok['filename'];
        }
    }

    // Kelola Foto Sertifikat / Bukti Penghargaan
    $fileBukti = $pres['file_bukti'];
    if ($hapusFileBukti && !empty($fileBukti)) {
        $pathOldBukti = ROOT_PATH . '/uploads/prestasi/' . $fileBukti;
        if (file_exists($pathOldBukti)) {
            @unlink($pathOldBukti);
        }
        $fileBukti = null;
    }
    if (!empty($_FILES['file_bukti']['name'])) {
        $up = upload_file($_FILES['file_bukti'], 'prestasi', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 3);
        if (!$up['status']) {
            $errors[] = 'Sertifikat/bukti: ' . $up['message'];
        } else {
            if (!empty($pres['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['file_bukti'])) {
                @unlink(ROOT_PATH . '/uploads/prestasi/' . $pres['file_bukti']);
            }
            $fileBukti = $up['filename'];
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE prestasi
            SET nama_prestasi = :np,
                kategori_peraih = :kat,
                id_anggota = :ida,
                nama_peraih = :peraih,
                id_divisi = :idd,
                nama_kompetisi = :komp,
                tingkat_kompetisi = :tk,
                peringkat = :rank,
                tanggal_prestasi = :tgl,
                deskripsi = :desk,
                foto_dokumentasi = :foto,
                file_bukti = :bukti
            WHERE id_prestasi = :id
        ");
        $upd->execute([
            ':np'     => $nama_prestasi,
            ':kat'    => $kategori_peraih,
            ':ida'    => $id_anggota,
            ':peraih' => $nama_peraih,
            ':idd'    => $id_divisi,
            ':komp'   => $nama_kompetisi,
            ':tk'     => $tingkat_kompetisi,
            ':rank'   => $peringkat,
            ':tgl'    => $tanggal_prestasi,
            ':desk'   => $deskripsi,
            ':foto'   => $fotoDokumentasi,
            ':bukti'  => $fileBukti,
            ':id'     => $id
        ]);

        set_flash('success', 'Data prestasi berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Edit Data Prestasi</h2>
        <p>Perbarui rincian pencapaian kompetisi, ganti atau hapus foto dokumentasi dan bukti penghargaan.</p>
    </div>
    <div class="action-btns">
        <a href="detail.php?id=<?= (int)$pres['id_prestasi'] ?>" class="btn btn-outline">Lihat Detail Prestasi</a>
        <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div>&bull; <?= e($e) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="nama_prestasi">Judul / Nama Prestasi *</label>
                    <input type="text" id="nama_prestasi" name="nama_prestasi" class="form-control" value="<?= e($pres['nama_prestasi']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="kategori_peraih">Kategori Peraih *</label>
                    <select id="kategori_peraih" name="kategori_peraih" class="form-control" required>
                        <option value="Individu" <?= $pres['kategori_peraih'] === 'Individu' ? 'selected' : '' ?>>Individu Anggota</option>
                        <option value="Tim / UKM" <?= $pres['kategori_peraih'] === 'Tim / UKM' ? 'selected' : '' ?>>Tim / Kontingen UKM</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_anggota">Anggota Terkait</label>
                    <select id="id_anggota" name="id_anggota" class="form-control">
                        <option value="">-- Pilih Anggota --</option>
                        <?php foreach ($anggotaList as $ag): ?>
                            <option value="<?= (int)$ag['id_anggota'] ?>" <?= (int)$pres['id_anggota'] === (int)$ag['id_anggota'] ? 'selected' : '' ?>>
                                <?= e($ag['nama_lengkap']) ?> (<?= e($ag['npm']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nama_peraih">Nama Peraih *</label>
                    <input type="text" id="nama_peraih" name="nama_peraih" class="form-control" value="<?= e($pres['nama_peraih']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="">-- Pilih Divisi --</option>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= (int)$pres['id_divisi'] === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nama_kompetisi">Nama Kompetisi *</label>
                    <input type="text" id="nama_kompetisi" name="nama_kompetisi" class="form-control" value="<?= e($pres['nama_kompetisi']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="tingkat_kompetisi">Tingkat Kompetisi *</label>
                    <select id="tingkat_kompetisi" name="tingkat_kompetisi" class="form-control" required>
                        <?php foreach (['Kampus / Internal', 'Regional / Kota', 'Provinsi', 'Nasional', 'Internasional'] as $tk): ?>
                            <option value="<?= e($tk) ?>" <?= $pres['tingkat_kompetisi'] === $tk ? 'selected' : '' ?>><?= e($tk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="peringkat">Peringkat / Pencapaian *</label>
                    <input type="text" id="peringkat" name="peringkat" class="form-control" value="<?= e($pres['peringkat']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_prestasi">Tanggal Diraih *</label>
                    <input type="date" id="tanggal_prestasi" name="tanggal_prestasi" class="form-control" value="<?= e($pres['tanggal_prestasi']) ?>" required>
                </div>

                <!-- Foto Dokumentasi Prestasi -->
                <div class="form-group">
                    <label for="foto_dokumentasi">Ganti Foto Dokumentasi Prestasi (Opsional)</label>
                    <input type="file" id="foto_dokumentasi" name="foto_dokumentasi" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg" data-preview="previewFotoDok">
                    <span class="form-hint">Kosongkan jika foto dokumentasi tidak diubah</span>
                    <?php if (!empty($pres['foto_dokumentasi']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['foto_dokumentasi'])): ?>
                        <div style="margin-top:10px;">
                            <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['foto_dokumentasi']) ?>" alt="Dokumentasi Saat Ini" style="width:100%;max-height:160px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
                            <label style="display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12.5px;color:#e11d48;cursor:pointer;">
                                <input type="checkbox" name="hapus_foto_dok" value="1"> Hapus foto dokumentasi ini
                            </label>
                        </div>
                    <?php endif; ?>
                    <img id="previewFotoDok" src="" alt="Preview Baru" style="display:none;margin-top:10px;width:100%;max-height:160px;object-fit:cover;border-radius:8px;border:2px dashed #3b82f6;">
                </div>

                <!-- Foto Sertifikat / Bukti -->
                <div class="form-group">
                    <label for="file_bukti">Ganti Foto Sertifikat / Piagam (Opsional)</label>
                    <input type="file" id="file_bukti" name="file_bukti" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg,.pdf" data-preview="previewBukti">
                    <span class="form-hint">Kosongkan jika bukti/sertifikat tidak diubah</span>
                    <?php if (!empty($pres['file_bukti']) && file_exists(ROOT_PATH . '/uploads/prestasi/' . $pres['file_bukti'])): ?>
                        <div style="margin-top:10px;">
                            <img src="<?= BASE_URL ?>/uploads/prestasi/<?= e($pres['file_bukti']) ?>" alt="Sertifikat Saat Ini" style="width:100%;max-height:160px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
                            <label style="display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12.5px;color:#e11d48;cursor:pointer;">
                                <input type="checkbox" name="hapus_file_bukti" value="1"> Hapus sertifikat ini
                            </label>
                        </div>
                    <?php endif; ?>
                    <img id="previewBukti" src="" alt="Preview Baru" style="display:none;margin-top:10px;width:100%;max-height:160px;object-fit:cover;border-radius:8px;border:2px dashed #3b82f6;">
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi Pencapaian</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control"><?= e($pres['deskripsi']) ?></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Perubahan Prestasi</button>
                <a href="index.php" class="btn btn-outline btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
