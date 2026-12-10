<?php
/**
 * Tambah Kegiatan Baru UKM Olahraga
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Tambah Kegiatan Baru';
$activeMenu = 'kegiatan';

$divisiList = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$nextId = (int)$pdo->query("SELECT COALESCE(MAX(id_kegiatan), 0) + 1 FROM kegiatan")->fetchColumn();
$defaultKode = 'KEG-' . date('Y') . '-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $kode_kegiatan   = trim($_POST['kode_kegiatan'] ?? $defaultKode);
    $nama_kegiatan   = trim($_POST['nama_kegiatan'] ?? '');
    $jenis_kegiatan  = $_POST['jenis_kegiatan'] ?? 'Latihan Rutin';
    $id_divisi       = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
    $tanggal         = $_POST['tanggal'] ?? date('Y-m-d');
    $waktu_mulai     = $_POST['waktu_mulai'] ?? '16:00';
    $waktu_selesai   = $_POST['waktu_selesai'] ?? '18:00';
    $lokasi          = trim($_POST['lokasi'] ?? '');
    $deskripsi       = trim($_POST['deskripsi'] ?? '');
    $status_kegiatan = $_POST['status_kegiatan'] ?? 'Direncanakan';

    if ($nama_kegiatan === '' || $lokasi === '') {
        $errors[] = 'Nama kegiatan dan lokasi wajib diisi.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
            VALUES (:kode, :nama, :jenis, :divisi, :tgl, :mulai, :selesai, :lokasi, :desk, :status)
        ");
        $stmt->execute([
            ':kode'    => $kode_kegiatan,
            ':nama'    => $nama_kegiatan,
            ':jenis'   => $jenis_kegiatan,
            ':divisi'  => $id_divisi,
            ':tgl'     => $tanggal,
            ':mulai'   => $waktu_mulai,
            ':selesai' => $waktu_selesai,
            ':lokasi'  => $lokasi,
            ':desk'    => $deskripsi,
            ':status'  => $status_kegiatan
        ]);

        set_flash('success', 'Kegiatan "' . $nama_kegiatan . '" berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Tambah Kegiatan UKM</h2>
        <p>Buat jadwal latihan rutin, agenda program kerja, atau kegiatan organisasi lainnya.</p>
    </div>
    <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Kegiatan</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div>&bull; <?= e($e) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_kegiatan">ID / Kode Kegiatan *</label>
                    <input type="text" id="kode_kegiatan" name="kode_kegiatan" class="form-control" value="<?= e($_POST['kode_kegiatan'] ?? $defaultKode) ?>" required>
                </div>

                <div class="form-group">
                    <label for="jenis_kegiatan">Jenis Kegiatan *</label>
                    <select id="jenis_kegiatan" name="jenis_kegiatan" class="form-control" required>
                        <option value="Latihan Rutin">Latihan Rutin</option>
                        <option value="Program Kerja">Program Kerja</option>
                        <option value="Kegiatan Lainnya">Kegiatan Lainnya</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="nama_kegiatan">Nama Kegiatan *</label>
                    <input type="text" id="nama_kegiatan" name="nama_kegiatan" class="form-control" placeholder="Contoh: Latihan Rutin Fisik & Sparring Divisi Futsal" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga (Kosongkan jika seluruh UKM)</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="">-- Seluruh Divisi / Umum --</option>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>"><?= e($div['nama_divisi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Pelaksanaan *</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="waktu_mulai">Waktu Mulai *</label>
                    <input type="time" id="waktu_mulai" name="waktu_mulai" class="form-control" value="16:00" required>
                </div>

                <div class="form-group">
                    <label for="waktu_selesai">Waktu Selesai *</label>
                    <input type="time" id="waktu_selesai" name="waktu_selesai" class="form-control" value="18:00" required>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Kegiatan *</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" placeholder="Contoh: GOR Kampus Utama" required>
                </div>

                <div class="form-group">
                    <label for="status_kegiatan">Status Kegiatan *</label>
                    <select id="status_kegiatan" name="status_kegiatan" class="form-control" required>
                        <option value="Direncanakan">Direncanakan</option>
                        <option value="Berlangsung">Berlangsung</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi / Agenda Kegiatan</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Tuliskan rincian materi latihan atau susunan acara kegiatan..."></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Kegiatan</button>
                <a href="index.php" class="btn btn-outline btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

