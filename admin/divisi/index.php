<?php
/**
 * Manajemen Divisi Cabang Olahraga (CRUD Divisi + Lihat Anggota per Divisi)
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/latihan_rutin_helper.php';

$pageTitle  = 'Manajemen Divisi Olahraga';
$activeMenu = 'divisi';

$daftarHari = daftar_hari_latihan();

// Proses Tambah / Edit / Hapus Divisi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id          = (int)($_POST['id_divisi'] ?? 0);
        $kode        = strtoupper(trim($_POST['kode_divisi'] ?? ''));
        $nama        = trim($_POST['nama_divisi'] ?? '');
        $desk        = trim($_POST['deskripsi'] ?? '');
        $lokasiLat   = trim($_POST['lokasi_latihan'] ?? '');
        $jamMulaiIn  = trim($_POST['jam_mulai_latihan'] ?? '');
        $jamSelesaiIn = trim($_POST['jam_selesai_latihan'] ?? '');
        $hariPost    = $_POST['hari_latihan'] ?? [];
        $jadwalText  = trim($_POST['jadwal_rutin'] ?? '');

        $hariNums = [];
        if (is_array($hariPost)) {
            foreach ($hariPost as $hp) {
                $num = (int)$hp;
                if ($num >= 1 && $num <= 7) {
                    $hariNums[$num] = $num;
                }
            }
            ksort($hariNums);
            $hariNums = array_values($hariNums);
        }

        if (!empty($hariNums)) {
            $jamMulai   = normalisasi_jam_latihan($jamMulaiIn, '16:00:00');
            $jamSelesai = normalisasi_jam_latihan($jamSelesaiIn, '18:00:00');
            if ($jamSelesai <= $jamMulai) {
                $jamSelesai = date('H:i:s', min(strtotime('2000-01-01 23:59:00'), strtotime('2000-01-01 ' . $jamMulai) + 7200));
            }
            $hariStr = implode(',', $hariNums);
            $jadwal  = format_jadwal_rutin_string($hariNums, $jamMulai, $jamSelesai);
        } elseif ($jadwalText !== '') {
            $parsedFallback = parse_jadwal_rutin_divisi([
                'jadwal_rutin'        => $jadwalText,
                'jam_mulai_latihan'   => $jamMulaiIn,
                'jam_selesai_latihan' => $jamSelesaiIn,
                'lokasi_latihan'      => $lokasiLat,
            ]);
            $hariStr    = !empty($parsedFallback['hari_nums']) ? implode(',', $parsedFallback['hari_nums']) : null;
            $jamMulai   = $parsedFallback['jam_mulai'];
            $jamSelesai = $parsedFallback['jam_selesai'];
            $jadwal     = $jadwalText;
        } else {
            $hariStr    = null;
            $jamMulai   = $jamMulaiIn !== '' ? normalisasi_jam_latihan($jamMulaiIn, '16:00:00') : null;
            $jamSelesai = $jamSelesaiIn !== '' ? normalisasi_jam_latihan($jamSelesaiIn, '18:00:00') : null;
            $jadwal     = '';
        }

        if ($action === 'create') {
            if ($kode === '' || $nama === '') {
                set_flash('danger', 'Kode divisi dan nama divisi wajib diisi.');
            } else {
                $cek = $pdo->prepare("SELECT COUNT(*) FROM divisi WHERE kode_divisi = :kode");
                $cek->execute([':kode' => $kode]);
                if ((int)$cek->fetchColumn() > 0) {
                    set_flash('danger', 'Kode divisi sudah digunakan.');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO divisi (kode_divisi, nama_divisi, jadwal_rutin, hari_latihan, jam_mulai_latihan, jam_selesai_latihan, lokasi_latihan, deskripsi)
                        VALUES (:k, :n, :j, :hari, :jm, :js, :lok, :d)
                    ");
                    $stmt->execute([
                        ':k'    => $kode,
                        ':n'    => $nama,
                        ':j'    => $jadwal,
                        ':hari' => $hariStr,
                        ':jm'   => $jamMulai,
                        ':js'   => $jamSelesai,
                        ':lok'  => $lokasiLat !== '' ? $lokasiLat : null,
                        ':d'    => $desk,
                    ]);
                    set_flash('success', 'Divisi "' . $nama . '" berhasil ditambahkan.');
                }
            }
            header('Location: index.php');
            exit;
        }

        if ($action === 'update') {
            if ($id > 0 && $kode !== '' && $nama !== '') {
                $stmt = $pdo->prepare("
                    UPDATE divisi
                    SET kode_divisi = :k,
                        nama_divisi = :n,
                        jadwal_rutin = :j,
                        hari_latihan = :hari,
                        jam_mulai_latihan = :jm,
                        jam_selesai_latihan = :js,
                        lokasi_latihan = :lok,
                        deskripsi = :d
                    WHERE id_divisi = :id
                ");
                $stmt->execute([
                    ':k'    => $kode,
                    ':n'    => $nama,
                    ':j'    => $jadwal,
                    ':hari' => $hariStr,
                    ':jm'   => $jamMulai,
                    ':js'   => $jamSelesai,
                    ':lok'  => $lokasiLat !== '' ? $lokasiLat : null,
                    ':d'    => $desk,
                    ':id'   => $id,
                ]);
                set_flash('success', 'Data divisi "' . $nama . '" berhasil diperbarui.');
            }
            header('Location: index.php');
            exit;
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id_divisi'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM divisi WHERE id_divisi = :id");
            $del->execute([':id' => $id]);
            set_flash('success', 'Divisi berhasil dihapus.');
        }
        header('Location: index.php');
        exit;
    }
}

// Mode Edit
$editRow = null;
$editParsed = [
    'hari_nums'    => [],
    'jam_mulai'    => '16:00:00',
    'jam_selesai'  => '18:00:00',
    'lokasi'       => '',
    'label_jadwal' => '',
];
if (!empty($_GET['edit'])) {
    $stmtEdit = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id");
    $stmtEdit->execute([':id' => (int)$_GET['edit']]);
    $editRow = $stmtEdit->fetch();
    if ($editRow) {
        $editParsed = parse_jadwal_rutin_divisi($editRow);
        if (empty($editRow['lokasi_latihan'])) {
            $editParsed['lokasi'] = '';
        }
    }
}

// Mode Lihat Anggota Berdasarkan Divisi
$viewDivisi = null;
$anggotaDivisi = [];
if (!empty($_GET['lihat_anggota'])) {
    $idLihat = (int)$_GET['lihat_anggota'];
    $stDiv = $pdo->prepare("SELECT * FROM divisi WHERE id_divisi = :id");
    $stDiv->execute([':id' => $idLihat]);
    $viewDivisi = $stDiv->fetch();

    if ($viewDivisi) {
        $stAgt = $pdo->prepare("
            SELECT a.*, j.nama_jabatan
            FROM anggota a
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE a.id_divisi = :id
            ORDER BY j.level_urutan ASC, a.nama_lengkap ASC
        ");
        $stAgt->execute([':id' => $idLihat]);
        $anggotaDivisi = $stAgt->fetchAll();
    }
}

$divisiList = $pdo->query("
    SELECT d.*, COUNT(a.id_anggota) AS total_anggota
    FROM divisi d
    LEFT JOIN anggota a ON d.id_divisi = a.id_divisi
    GROUP BY d.id_divisi
    ORDER BY d.id_divisi ASC
")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen Divisi Cabang Olahraga</h2>
        <p>Kelola daftar cabang olahraga UKM, jadwal latihan rutin, dan lihat daftar anggota di setiap divisi.</p>
    </div>
</div>

<?php if ($viewDivisi): ?>
    <div class="card" style="border-color:#3b82f6;">
        <div class="card-header">
            <h3 class="card-title">Daftar Anggota: <?= e($viewDivisi['nama_divisi']) ?> (<?= count($anggotaDivisi) ?> Orang)</h3>
            <a href="index.php" class="btn btn-sm btn-outline">Tutup Tampilan Anggota</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Anggota</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan</th>
                        <th>Angkatan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($anggotaDivisi)): ?>
                        <tr><td colspan="7" style="text-align:center;">Belum ada anggota pada divisi ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($anggotaDivisi as $i => $ag): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($ag['kode_anggota']) ?></td>
                                <td><?= e($ag['npm']) ?></td>
                                <td><strong><?= e($ag['nama_lengkap']) ?></strong></td>
                                <td><span class="badge badge-info"><?= e($ag['nama_jabatan'] ?? '-') ?></span></td>
                                <td><?= e((string)$ag['angkatan']) ?></td>
                                <td><span class="badge badge-success"><?= e($ag['status_keanggotaan']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.6fr; align-items: start;">
    <!-- Form Tambah / Edit Divisi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $editRow ? 'Ubah Data Divisi' : 'Tambah Divisi Baru' ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id_divisi" value="<?= (int)$editRow['id_divisi'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="kode_divisi">Kode Divisi *</label>
                    <input type="text" id="kode_divisi" name="kode_divisi" class="form-control" placeholder="Contoh: DIV-ATLETIK" value="<?= e($editRow['kode_divisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_divisi">Nama Divisi Cabang Olahraga *</label>
                    <input type="text" id="nama_divisi" name="nama_divisi" class="form-control" placeholder="Contoh: Divisi Atletik" value="<?= e($editRow['nama_divisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Hari Latihan Rutin (Otomatis di Absensi Rutin)</label>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px;">
                        <?php foreach ($daftarHari as $hNum => $hNama): ?>
                            <?php $isChecked = in_array($hNum, $editParsed['hari_nums'], true); ?>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;border:1px solid rgba(148,163,184,0.25);background:rgba(15,23,42,0.55);font-size:12.5px;cursor:pointer;margin:0;">
                                <input type="checkbox" name="hari_latihan[]" value="<?= $hNum ?>" <?= $isChecked ? 'checked' : '' ?>>
                                <span><?= e($hNama) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <small style="color:#94a3b8;font-size:11.5px;display:block;margin-top:4px;">Pilih hari agar jadwal otomatis muncul di menu Absensi Latihan Rutin setiap minggu.</small>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label for="jam_mulai_latihan">Jam Mulai (Buka Absen)</label>
                        <input type="time" id="jam_mulai_latihan" name="jam_mulai_latihan" class="form-control" value="<?= e(substr($editParsed['jam_mulai'], 0, 5)) ?>">
                    </div>
                    <div class="form-group">
                        <label for="jam_selesai_latihan">Jam Selesai (Tutup Absen)</label>
                        <input type="time" id="jam_selesai_latihan" name="jam_selesai_latihan" class="form-control" value="<?= e(substr($editParsed['jam_selesai'], 0, 5)) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="lokasi_latihan">Lokasi Latihan Rutin</label>
                    <input type="text" id="lokasi_latihan" name="lokasi_latihan" class="form-control" placeholder="Contoh: GOR Badminton Polinela" value="<?= e($editRow['lokasi_latihan'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="jadwal_rutin">Catatan Jadwal (Otomatis Terisi)</label>
                    <input type="text" id="jadwal_rutin" name="jadwal_rutin" class="form-control" placeholder="Contoh: Selasa & Jumat, 16:00 - 18:00 WIB" value="<?= e($editRow['jadwal_rutin'] ?? '') ?>">
                    <small style="color:#94a3b8;font-size:11.5px;display:block;margin-top:4px;">Jika hari di atas dicentang, teks jadwal otomatis disusun dari pilihan hari &amp; jam.</small>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Divisi</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Keterangan singkat cabang olahraga..."><?= e($editRow['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="action-btns">
                    <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Divisi' ?></button>
                    <?php if ($editRow): ?>
                        <a href="index.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Divisi -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Divisi UKM Olahraga</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Divisi &amp; Jadwal</th>
                        <th>Jumlah Anggota</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($divisiList as $div): ?>
                        <?php $pDiv = parse_jadwal_rutin_divisi($div); ?>
                        <tr>
                            <td><span class="badge badge-info"><?= e($div['kode_divisi']) ?></span></td>
                            <td>
                                <strong><?= e($div['nama_divisi']) ?></strong>
                                <div style="font-size:12px;color:#38bdf8;margin-top:2px;">
                                    Jadwal: <?= e($pDiv['label_jadwal']) ?>
                                </div>
                                <div style="font-size:11.5px;color:#94a3b8;">
                                    Absen: <?= e(substr($pDiv['jam_mulai'], 0, 5)) ?> - <?= e(substr($pDiv['jam_selesai'], 0, 5)) ?> WIB &bull; Lokasi: <?= e($pDiv['lokasi']) ?>
                                </div>
                                <div style="font-size:12px;color:#64748b;margin-top:2px;"><?= e($div['deskripsi']) ?></div>
                            </td>
                            <td>
                                <a href="index.php?lihat_anggota=<?= (int)$div['id_divisi'] ?>" class="badge badge-primary">
                                    <?= (int)$div['total_anggota'] ?> Anggota (Lihat)
                                </a>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="<?= BASE_URL ?>/admin/absensi/latihan.php?id_divisi=<?= (int)$div['id_divisi'] ?>" class="btn btn-sm btn-primary">Absensi Rutin</a>
                                    <a href="index.php?edit=<?= (int)$div['id_divisi'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Hapus divisi <?= e(addslashes($div['nama_divisi'])) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_divisi" value="<?= (int)$div['id_divisi'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

