<?php
/**
 * Tambah Data Prestasi Anggota / UKM Olahraga
 * Dilengkapi upload Foto Dokumentasi Prestasi & Foto Sertifikat/Bukti Penghargaan dengan Preview
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Tambah Prestasi Baru';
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
    $tanggal_prestasi  = $_POST['tanggal_prestasi'] ?? date('Y-m-d');
    $deskripsi         = trim($_POST['deskripsi'] ?? '');

    if ($nama_prestasi === '' || $nama_peraih === '' || $nama_kompetisi === '' || $peringkat === '') {
        $errors[] = 'Nama prestasi, nama peraih, nama kompetisi, dan peringkat wajib diisi.';
    }

    $fotoDokumentasi = null;
    if (!empty($_FILES['foto_dokumentasi']['name'])) {
        $upDok = upload_file($_FILES['foto_dokumentasi'], 'prestasi', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 3);
        if (!$upDok['status']) {
            $errors[] = 'Foto dokumentasi: ' . $upDok['message'];
        } else {
            $fotoDokumentasi = $upDok['filename'];
        }
    }

    $fileBukti = null;
    if (!empty($_FILES['file_bukti']['name'])) {
        $up = upload_file($_FILES['file_bukti'], 'prestasi', ['jpg', 'jpeg', 'png', 'webp', 'svg', 'pdf'], 3);
        if (!$up['status']) {
            $errors[] = 'Sertifikat/bukti: ' . $up['message'];
        } else {
            $fileBukti = $up['filename'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO prestasi (nama_prestasi, kategori_peraih, id_anggota, nama_peraih, id_divisi, nama_kompetisi, tingkat_kompetisi, peringkat, tanggal_prestasi, deskripsi, foto_dokumentasi, file_bukti)
            VALUES (:np, :kat, :ida, :peraih, :idd, :komp, :tk, :rank, :tgl, :desk, :foto, :bukti)
        ");
        $stmt->execute([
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
            ':bukti'  => $fileBukti
        ]);

        set_flash('success', 'Prestasi "' . $nama_prestasi . '" beserta foto dokumentasi berhasil disimpan.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Catat Prestasi Baru</h2>
        <p>Tambahkan pencapaian kompetisi individu anggota maupun tim UKM Olahraga lengkap dengan foto dokumentasi.</p>
    </div>
    <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Prestasi</a>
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
                    <input type="text" id="nama_prestasi" name="nama_prestasi" class="form-control" placeholder="Contoh: Juara 1 Futsal Putra Antar Perguruan Tinggi" value="<?= e($_POST['nama_prestasi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="kategori_peraih">Kategori Peraih *</label>
                    <select id="kategori_peraih" name="kategori_peraih" class="form-control" required>
                        <option value="Individu" <?= ($_POST['kategori_peraih'] ?? '') === 'Individu' ? 'selected' : '' ?>>Individu Anggota</option>
                        <option value="Tim / UKM" <?= ($_POST['kategori_peraih'] ?? '') === 'Tim / UKM' ? 'selected' : '' ?>>Tim / Kontingen UKM</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_anggota">Pilih Anggota (Jika Individu / Perwakilan)</label>
                    <select id="id_anggota" name="id_anggota" class="form-control" onchange="syncNamaPeraih(this)">
                        <option value="">-- Pilih Anggota Terkait --</option>
                        <?php foreach ($anggotaList as $ag): ?>
                            <option value="<?= (int)$ag['id_anggota'] ?>" data-nama="<?= e($ag['nama_lengkap']) ?>" <?= ((int)($_POST['id_anggota'] ?? 0) === (int)$ag['id_anggota']) ? 'selected' : '' ?>>
                                <?= e($ag['nama_lengkap']) ?> (<?= e($ag['npm']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nama_peraih">Nama Peraih (Anggota atau Nama Tim UKM) *</label>
                    <input type="text" id="nama_peraih" name="nama_peraih" class="form-control" placeholder="Contoh: Kevin Sanjaya atau Tim Futsal UKM" value="<?= e($_POST['nama_peraih'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="">-- Pilih Divisi --</option>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= ((int)($_POST['id_divisi'] ?? 0) === (int)$div['id_divisi']) ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nama_kompetisi">Nama Kompetisi / Turnamen *</label>
                    <input type="text" id="nama_kompetisi" name="nama_kompetisi" class="form-control" placeholder="Contoh: Kejuaraan Nasional Antar Mahasiswa 2026" value="<?= e($_POST['nama_kompetisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="tingkat_kompetisi">Tingkat Kompetisi *</label>
                    <select id="tingkat_kompetisi" name="tingkat_kompetisi" class="form-control" required>
                        <?php foreach (['Kampus / Internal', 'Regional / Kota', 'Provinsi', 'Nasional', 'Internasional'] as $tk): ?>
                            <option value="<?= e($tk) ?>" <?= ($_POST['tingkat_kompetisi'] ?? 'Regional / Kota') === $tk ? 'selected' : '' ?>><?= e($tk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="peringkat">Peringkat / Pencapaian *</label>
                    <input type="text" id="peringkat" name="peringkat" class="form-control" placeholder="Contoh: Juara 1 (Medali Emas)" value="<?= e($_POST['peringkat'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_prestasi">Tanggal Diraih *</label>
                    <input type="date" id="tanggal_prestasi" name="tanggal_prestasi" class="form-control" value="<?= e($_POST['tanggal_prestasi'] ?? date('Y-m-d')) ?>" required>
                </div>

                <!-- Upload Foto Dokumentasi Prestasi dengan Preview -->
                <div class="form-group">
                    <label for="foto_dokumentasi">Foto Dokumentasi Prestasi (JPG, PNG, WEBP, SVG - Maks 3MB)</label>
                    <input type="file" id="foto_dokumentasi" name="foto_dokumentasi" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg" data-preview="previewFotoDok">
                    <span class="form-hint">Foto saat penerimaan piala, medali, atau seremoni penghargaan</span>
                    <img id="previewFotoDok" src="" alt="Preview Dokumentasi" style="display:none;margin-top:10px;width:100%;max-height:180px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
                </div>

                <!-- Upload Foto Sertifikat / Bukti Penghargaan dengan Preview -->
                <div class="form-group">
                    <label for="file_bukti">Foto Sertifikat / Piagam Penghargaan (JPG, PNG, SVG, PDF - Maks 3MB)</label>
                    <input type="file" id="file_bukti" name="file_bukti" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg,.pdf" data-preview="previewBukti">
                    <span class="form-hint">Scan sertifikat resmi atau piagam penghargaan kejuaraan</span>
                    <img id="previewBukti" src="" alt="Preview Sertifikat" style="display:none;margin-top:10px;width:100%;max-height:180px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi Pencapaian</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Catatan singkat jalannya kompetisi atau pencapaian..."><?= e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Data Prestasi</button>
                <a href="index.php" class="btn btn-outline btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function syncNamaPeraih(selectEl) {
    const selected = selectEl.options[selectEl.selectedIndex];
    const nama = selected.getAttribute('data-nama');
    const inputPeraih = document.getElementById('nama_peraih');
    if (nama && inputPeraih && inputPeraih.value.trim() === '') {
        inputPeraih.value = nama;
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
