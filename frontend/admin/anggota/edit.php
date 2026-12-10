<?php
/**
 * Edit Data Anggota UKM Olahraga
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM anggota WHERE id_anggota = :id");
$stmt->execute([':id' => $id]);
$anggota = $stmt->fetch();

if (!$anggota) {
    set_flash('danger', 'Data anggota tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Edit Data Anggota';
$activeMenu = 'anggota';

$divisiList  = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$jabatanList = $pdo->query("SELECT id_jabatan, nama_jabatan FROM jabatan ORDER BY level_urutan ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $kode_anggota = trim($_POST['kode_anggota'] ?? '');
    $no_surat     = trim($_POST['no_surat'] ?? '');
    $npm          = trim($_POST['npm'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $prodi        = trim($_POST['prodi'] ?? '');
    $jenis_kelamin = in_array($_POST['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $_POST['jenis_kelamin'] : null;
    $sebutan      = trim($_POST['sebutan'] ?? '');
    if ($sebutan === '' && $jenis_kelamin !== null) {
        $sebutan = $jenis_kelamin;
    }
    $rawNoHp      = trim($_POST['no_hp'] ?? '');
    if ($rawNoHp === '' || $rawNoHp === '-') {
        $no_hp = '-';
    } else {
        $hpRes = normalize_no_hp($rawNoHp);
        if (!$hpRes['valid']) {
            $errors[] = $hpRes['message'];
            $no_hp = $rawNoHp;
        } else {
            $no_hp = $hpRes['value'];
        }
    }
    $id_divisi    = !empty($_POST['id_divisi']) ? (int)$_POST['id_divisi'] : null;
    $id_jabatan   = !empty($_POST['id_jabatan']) ? (int)$_POST['id_jabatan'] : null;
    $spt          = ($_POST['spt'] ?? '') !== '' ? (int)$_POST['spt'] : null;
    $alasan_spt   = trim($_POST['alasan_spt'] ?? '');
    $angkatan     = (int)($_POST['angkatan'] ?? date('Y'));
    $alamat       = trim($_POST['alamat'] ?? '');
    $status       = $_POST['status_keanggotaan'] ?? 'Aktif';

    if ($npm === '' || $nama_lengkap === '') {
        $errors[] = 'Nama lengkap dan NPM wajib diisi.';
    }

    $cek = $pdo->prepare("SELECT COUNT(*) FROM anggota WHERE (npm = :npm OR kode_anggota = :kode) AND id_anggota != :id");
    $cek->execute([':npm' => $npm, ':kode' => $kode_anggota, ':id' => $id]);
    if ((int)$cek->fetchColumn() > 0) {
        $errors[] = 'NPM atau Kode Anggota sudah digunakan oleh anggota lain.';
    }

    $fotoFilename = $anggota['foto_profil'];
    if (!empty($_FILES['foto_profil']['name'])) {
        $upload = upload_file($_FILES['foto_profil'], 'anggota', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 2);
        if (!$upload['status']) {
            $errors[] = $upload['message'];
        } else {
            if (!empty($anggota['foto_profil']) && file_exists(ROOT_PATH . '/uploads/anggota/' . $anggota['foto_profil'])) {
                @unlink(ROOT_PATH . '/uploads/anggota/' . $anggota['foto_profil']);
            }
            $fotoFilename = $upload['filename'];
        }
    }

    if (empty($errors)) {
        $sptLama = $anggota['spt'] !== null ? (int)$anggota['spt'] : null;
        $tglSptUpd = null;
        if ($spt !== null) {
            $tglSptUpd = ($sptLama !== $spt || empty($anggota['tanggal_spt']))
                ? date('Y-m-d')
                : $anggota['tanggal_spt'];
        }
        $alasanFinal = ($spt !== null && $alasan_spt !== '') ? mb_strimwidth($alasan_spt, 0, 250, '...') : null;

        $upd = $pdo->prepare("
            UPDATE anggota
            SET kode_anggota = :kode,
                no_surat = :no_surat,
                alasan_spt = :alasan_spt,
                tanggal_spt = :tgl_spt,
                npm = :npm,
                nama_lengkap = :nama,
                prodi = :prodi,
                jenis_kelamin = :jk,
                sebutan = :sebutan,
                no_hp = :hp,
                id_divisi = :divisi,
                id_jabatan = :jabatan,
                spt = :spt,
                angkatan = :angkatan,
                alamat = :alamat,
                foto_profil = :foto,
                status_keanggotaan = :status
            WHERE id_anggota = :id
        ");
        $upd->execute([
            ':kode'       => $kode_anggota,
            ':no_surat'   => $no_surat !== '' ? $no_surat : null,
            ':alasan_spt' => $alasanFinal,
            ':tgl_spt'    => $tglSptUpd,
            ':npm'        => $npm,
            ':nama'       => $nama_lengkap,
            ':prodi'      => $prodi !== '' ? $prodi : null,
            ':jk'         => $jenis_kelamin,
            ':sebutan'    => $sebutan !== '' ? $sebutan : null,
            ':hp'         => $no_hp,
            ':divisi'     => $id_divisi,
            ':jabatan'    => $id_jabatan,
            ':spt'        => $spt,
            ':angkatan'   => $angkatan,
            ':alamat'     => $alamat,
            ':foto'       => $fotoFilename,
            ':status'     => $status,
            ':id'         => $id
        ]);

        // Sinkronisasi nama_lengkap pada tabel users jika terhubung
        $updUser = $pdo->prepare("UPDATE users SET nama_lengkap = :nama WHERE id_anggota = :id");
        $updUser->execute([':nama' => $nama_lengkap, ':id' => $id]);

        // Catat notifikasi SPT otomatis bila tingkat SPT atau No. Surat berubah
        buat_notifikasi_spt($pdo, $id, $sptLama, $spt, $anggota['no_surat'] ?? null, $no_surat !== '' ? $no_surat : null, $alasanFinal);

        set_flash('success', 'Data anggota "' . $nama_lengkap . '" berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Edit Data Anggota</h2>
        <p>Perbarui informasi pribadi, divisi cabang olahraga, jabatan, dan status keanggotaan.</p>
    </div>
    <a href="index.php" class="btn btn-outline">&larr; Kembali ke Daftar Anggota</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <div>
            <?php foreach ($errors as $err): ?>
                <div>&bull; <?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_anggota">ID / Kode Anggota *</label>
                    <input type="text" id="kode_anggota" name="kode_anggota" class="form-control" value="<?= e($_POST['kode_anggota'] ?? $anggota['kode_anggota']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="npm">NPM *</label>
                    <input type="text" id="npm" name="npm" class="form-control" value="<?= e($_POST['npm'] ?? $anggota['npm']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= e($_POST['nama_lengkap'] ?? $anggota['nama_lengkap']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="prodi">Program Studi (Opsional)</label>
                    <input type="text" id="prodi" name="prodi" class="form-control" placeholder="Contoh: Teknologi Rekayasa Perangkat Lunak" value="<?= e($_POST['prodi'] ?? ($anggota['prodi'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp (Opsional)</label>
                    <?php
                    $noHpDisplay = array_key_exists('no_hp', $_POST)
                        ? (string)$_POST['no_hp']
                        : (has_valid_no_hp($anggota['no_hp'] ?? '') ? (string)$anggota['no_hp'] : '');
                    ?>
                    <input type="tel" inputmode="tel" maxlength="20" id="no_hp" name="no_hp" class="form-control" placeholder="Contoh: 081234567890" value="<?= e($noHpDisplay) ?>">
                    <small style="display:block;margin-top:4px;color:#94a3b8;">Tersinkronisasi otomatis saat anggota mengisi atau memperbarui No. HP di menu Profil.</small>
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <?php $curJk = $_POST['jenis_kelamin'] ?? ($anggota['jenis_kelamin'] ?? ''); ?>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" onchange="document.getElementById('sebutan').value = this.value">
                        <option value="">-- Pilih --</option>
                        <option value="L" <?= $curJk === 'L' ? 'selected' : '' ?>>L (Laki-laki)</option>
                        <option value="P" <?= $curJk === 'P' ? 'selected' : '' ?>>P (Perempuan)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sebutan">Sebutan</label>
                    <input type="text" id="sebutan" name="sebutan" class="form-control" placeholder="L / P" value="<?= e($_POST['sebutan'] ?? ($anggota['sebutan'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label for="spt">Status Sanksi SPT</label>
                    <?php $curSpt = (string)($_POST['spt'] ?? ($anggota['spt'] ?? '')); ?>
                    <select id="spt" name="spt" class="form-control">
                        <option value="">-- Bebas SPT --</option>
                        <option value="1" <?= $curSpt === '1' ? 'selected' : '' ?>>SPT 1</option>
                        <option value="2" <?= $curSpt === '2' ? 'selected' : '' ?>>SPT 2</option>
                        <option value="3" <?= $curSpt === '3' ? 'selected' : '' ?>>SPT 3 / Pemecatan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_surat">No. Surat SPT (Opsional)</label>
                    <input type="text" id="no_surat" name="no_surat" class="form-control" placeholder="Contoh: 390/Olahraga/A/2026" value="<?= e($_POST['no_surat'] ?? ($anggota['no_surat'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label for="alasan_spt">Dasar / Alasan SPT Pasal 4 (Opsional)</label>
                    <input type="text" id="alasan_spt" name="alasan_spt" class="form-control" maxlength="250" placeholder="Contoh: Pasal 4 (1a) Tidak mengikuti 2 program kerja tanpa keterangan" value="<?= e($_POST['alasan_spt'] ?? ($anggota['alasan_spt'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label for="angkatan">Tahun Angkatan *</label>
                    <input type="number" id="angkatan" name="angkatan" class="form-control" min="2018" max="2030" value="<?= e((string)($_POST['angkatan'] ?? $anggota['angkatan'])) ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_divisi">Divisi Cabang Olahraga *</label>
                    <select id="id_divisi" name="id_divisi" class="form-control" required>
                        <option value="">-- Pilih Divisi --</option>
                        <?php $curDiv = (int)($_POST['id_divisi'] ?? $anggota['id_divisi']); ?>
                        <?php foreach ($divisiList as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= $curDiv === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_jabatan">Jabatan di UKM *</label>
                    <select id="id_jabatan" name="id_jabatan" class="form-control" required>
                        <?php $curJab = (int)($_POST['id_jabatan'] ?? $anggota['id_jabatan']); ?>
                        <?php foreach ($jabatanList as $jab): ?>
                            <option value="<?= (int)$jab['id_jabatan'] ?>" <?= $curJab === (int)$jab['id_jabatan'] ? 'selected' : '' ?>>
                                <?= e($jab['nama_jabatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status_keanggotaan">Status Keanggotaan *</label>
                    <?php $curSt = $_POST['status_keanggotaan'] ?? $anggota['status_keanggotaan']; ?>
                    <select id="status_keanggotaan" name="status_keanggotaan" class="form-control" required>
                        <option value="Aktif" <?= $curSt === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Non-Aktif" <?= $curSt === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                        <option value="Alumni" <?= $curSt === 'Alumni' ? 'selected' : '' ?>>Alumni</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto_profil">Ganti Foto Profil (Kosongkan jika tidak diubah)</label>
                    <input type="file" id="foto_profil" name="foto_profil" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg" data-preview="previewFoto">
                    <?php if (!empty($anggota['foto_profil']) && file_exists(ROOT_PATH . '/uploads/anggota/' . $anggota['foto_profil'])): ?>
                        <img id="previewFoto" src="<?= BASE_URL ?>/uploads/anggota/<?= e($anggota['foto_profil']) ?>" alt="Foto Saat Ini" style="margin-top:10px;width:72px;height:72px;border-radius:50%;object-fit:cover;">
                    <?php else: ?>
                        <img id="previewFoto" src="" alt="Preview" style="display:none;margin-top:10px;width:72px;height:72px;border-radius:50%;object-fit:cover;">
                    <?php endif; ?>
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat Domisili</label>
                    <textarea id="alamat" name="alamat" class="form-control"><?= e($_POST['alamat'] ?? $anggota['alamat']) ?></textarea>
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

