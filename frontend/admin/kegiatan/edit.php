<?php
/**
 * Edit Data Kegiatan UKM Olahraga
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id_kegiatan = :id");
$stmt->execute([':id' => $id]);
$keg = $stmt->fetch();

if (!$keg) {
    set_flash('danger', 'Data kegiatan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Edit Kegiatan UKM';
$activeMenu = 'kegiatan';

$divisiList = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $kode_kegiatan   = trim($_POST['kode_kegiatan'] ?? '');
    $nama_kegiatan   = trim($_POST['nama_kegiatan'] ?? '');
    $jenis_kegiatan  = $_POST['jenis_kegiatan'] ?? 'Latihan Rutin';
    $id_divisi       = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
    $tanggal         = $_POST['tanggal'] ?? $keg['tanggal'];
    $waktu_mulai     = $_POST['waktu_mulai'] ?? $keg['waktu_mulai'];
    $waktu_selesai   = $_POST['waktu_selesai'] ?? $keg['waktu_selesai'];
    $lokasi          = trim($_POST['lokasi'] ?? '');
    $deskripsi       = trim($_POST['deskripsi'] ?? '');
    $status_kegiatan = $_POST['status_kegiatan'] ?? 'Direncanakan';

    if ($nama_kegiatan === '' || $lokasi === '') {
        $errors[] = 'Nama kegiatan dan lokasi wajib diisi.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE kegiatan
            SET kode_kegiatan = :kode,
                nama_kegiatan = :nama,
                jenis_kegiatan = :jenis,
                id_divisi = :divisi,
                tanggal = :tgl,
                waktu_mulai = :mulai,
                waktu_selesai = :selesai,
                lokasi = :lokasi,
                deskripsi = :desk,
                status_kegiatan = :status
            WHERE id_kegiatan = :id
        ");
        $upd->execute([
            ':kode'    => $kode_kegiatan,
            ':nama'    => $nama_kegiatan,
            ':jenis'   => $jenis_kegiatan,
            ':divisi'  => $id_divisi,
            ':tgl'     => $tanggal,
            ':mulai'   => $waktu_mulai,
            ':selesai' => $waktu_selesai,
            ':lokasi'  => $lokasi,
            ':desk'    => $deskripsi,
            ':status'  => $status_kegiatan,
            ':id'      => $id
        ]);

        set_flash('success', 'Kegiatan "' . $nama_kegiatan . '" berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Edit Data Kegiatan</h2>
        <p>Perbarui jadwal, lokasi, deskripsi, atau status pelaksanaan kegiatan UKM.</p>
    </div>
    <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Kegiatan</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_kegiatan">ID / Kode Kegiatan *</label>
                    <input type="text" id="kode_kegiatan" name="kode_kegiatan" class="form-control" value="<?= e($keg['kode_kegiatan']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="jenis_kegiatan">Jenis Kegiatan *</label>
                    <select id="jenis_kegiatan" name="jenis_kegiatan" class="form-control" required>
                        <?php foreach (['Latihan Rutin', 'Program Kerja', 'Kegiatan Lainnya'] as $jn): ?>
                            <option value="<?= e($jn) ?>" <?= $keg['jenis_kegiatan'] === $jn ? 'selected' : '' ?>><?= e($jn) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="nama_kegiatan">Nama Kegiatan *</label>
                    <input type="text" id="nama_kegiatan" name="nama_kegiatan" class="form-control" value="<?= e($keg['nama_kegiatan']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="">-- Seluruh Divisi / Umum --</option>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= (int)$keg['id_divisi'] === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Pelaksanaan *</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= e($keg['tanggal']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="waktu_mulai">Waktu Mulai *</label>
                    <input type="time" id="waktu_mulai" name="waktu_mulai" class="form-control" value="<?= e(substr($keg['waktu_mulai'], 0, 5)) ?>" required>
                </div>

                <div class="form-group">
                    <label for="waktu_selesai">Waktu Selesai *</label>
                    <input type="time" id="waktu_selesai" name="waktu_selesai" class="form-control" value="<?= e(substr($keg['waktu_selesai'], 0, 5)) ?>" required>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Kegiatan *</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="<?= e($keg['lokasi']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="status_kegiatan">Status Kegiatan *</label>
                    <select id="status_kegiatan" name="status_kegiatan" class="form-control" required>
                        <?php foreach (['Direncanakan', 'Berlangsung', 'Selesai', 'Dibatalkan'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $keg['status_kegiatan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi Kegiatan</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control"><?= e($keg['deskripsi']) ?></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Perubahan</button>
                <a href="index.php" class="btn btn-outline btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

