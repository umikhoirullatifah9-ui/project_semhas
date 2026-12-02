<?php
/**
 * Halaman Profil Anggota UKM Olahraga
 * Anggota dapat melihat informasi profil lengkapnya dan memperbarui nomor HP, alamat, atau password.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Profil Saya';
$activeMenu = 'profil';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idUser    = (int)($_SESSION['user_id'] ?? 0);

// Fallback penautan id_anggota dari tabel users bila sesi belum menyimpannya
if ($idAnggota <= 0 && $idUser > 0) {
    $stUserAgt = $pdo->prepare("SELECT id_anggota FROM users WHERE id_user = :uid LIMIT 1");
    $stUserAgt->execute([':uid' => $idUser]);
    $linkedId = (int)$stUserAgt->fetchColumn();
    if ($linkedId > 0) {
        $idAnggota = $linkedId;
        $_SESSION['id_anggota'] = $linkedId;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($idAnggota <= 0) {
        set_flash('danger', 'Akun Anda belum ditautkan dengan data induk anggota. Silakan hubungi Admin/Pengurus UKM.');
        header('Location: profil.php');
        exit;
    }

    $npm     = preg_replace('/\s+/', '', trim((string)($_POST['npm'] ?? '')));
    $hpRes   = normalize_no_hp((string)($_POST['no_hp'] ?? ''));
    $alamat  = trim($_POST['alamat'] ?? '');
    $pw_baru = $_POST['password_baru'] ?? '';

    if (!preg_match('/^[0-9]{6,25}$/', (string)$npm)) {
        set_flash('danger', 'NPM harus berupa angka 6–25 digit sesuai KTM kampus.');
        header('Location: profil.php');
        exit;
    }

    $cekNpm = $pdo->prepare("SELECT COUNT(*) FROM anggota WHERE npm = :npm AND id_anggota != :id");
    $cekNpm->execute([':npm' => $npm, ':id' => $idAnggota]);
    if ((int)$cekNpm->fetchColumn() > 0) {
        set_flash('danger', 'NPM tersebut sudah digunakan oleh anggota lain. Periksa kembali NPM Anda.');
        header('Location: profil.php');
        exit;
    }

    if (!$hpRes['valid']) {
        set_flash('danger', $hpRes['message']);
        header('Location: profil.php');
        exit;
    }

    if ($pw_baru !== '' && strlen($pw_baru) < 4) {
        set_flash('danger', 'Password baru minimal 4 karakter.');
        header('Location: profil.php');
        exit;
    }

    try {
        $upd = $pdo->prepare("UPDATE anggota SET npm = :npm, no_hp = :hp, alamat = :al WHERE id_anggota = :id");
        $upd->execute([':npm' => $npm, ':hp' => $hpRes['value'], ':al' => $alamat, ':id' => $idAnggota]);

        if ($pw_baru !== '' && $idUser > 0) {
            $hash = password_hash($pw_baru, PASSWORD_BCRYPT);
            $updPw = $pdo->prepare("UPDATE users SET password = :p WHERE id_user = :id");
            $updPw->execute([':p' => $hash, ':id' => $idUser]);
        }

        set_flash('success', 'Data profil, NPM (' . $npm . '), & Nomor HP (' . $hpRes['value'] . ') berhasil diperbarui dan otomatis tersinkronisasi ke data Admin.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menyimpan perubahan profil ke database. Silakan coba lagi.');
    }

    header('Location: profil.php');
    exit;
}

$profil = null;
if ($idAnggota > 0) {
    $stmt = $pdo->prepare("
        SELECT a.*, d.kode_divisi, d.nama_divisi, d.jadwal_rutin, j.nama_jabatan
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE a.id_anggota = :id
    ");
    $stmt->execute([':id' => $idAnggota]);
    $profil = $stmt->fetch();
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Profil Anggota UKM Olahraga</h2>
        <p>Informasi kartu identitas keanggotaan, divisi cabang olahraga, dan pembaruan kontak.</p>
    </div>
</div>

<?php if (!$profil): ?>
    <div class="alert alert-warning">Akun Anda belum ditautkan dengan data induk anggota. Silakan hubungi Admin/Pengurus UKM.</div>
<?php else: ?>
    <div class="grid-2" style="grid-template-columns: 1fr 1.4fr; align-items: start;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Kartu Identitas Anggota</h3>
            </div>
            <div class="card-body" style="text-align:center;">
                <div style="width:92px;height:92px;border-radius:50%;background:linear-gradient(135deg,#0f172a,#2563eb);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:34px;font-weight:700;margin-bottom:14px;">
                    <?= e(strtoupper(substr($profil['nama_lengkap'], 0, 1))) ?>
                </div>
                <h3 style="margin-bottom:4px;"><?= e($profil['nama_lengkap']) ?></h3>
                <div style="color:#2563eb;font-weight:600;margin-bottom:16px;"><?= e($profil['kode_anggota']) ?></div>

                <table class="table" style="text-align:left;">
                    <tbody>
                        <tr>
                            <th>NPM</th>
                            <td><strong><?= e($profil['npm']) ?></strong></td>
                        </tr>
                        <?php if (!empty($profil['prodi'])): ?>
                        <tr>
                            <th>Program Studi</th>
                            <td><?= e($profil['prodi']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Divisi Cabor</th>
                            <td><span class="badge badge-primary"><?= e($profil['nama_divisi'] ?? '-') ?></span></td>
                        </tr>
                        <tr>
                            <th>Jabatan</th>
                            <td><?= e($profil['nama_jabatan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Tingkat SPT</th>
                            <td>
                                <?php if (!empty($profil['spt'])): ?>
                                    <?php
                                    $sptBadge = (int)$profil['spt'] === 3 ? 'badge-success' : ((int)$profil['spt'] === 2 ? 'badge-primary' : 'badge-warning');
                                    ?>
                                    <span class="badge <?= $sptBadge ?>">SPT <?= (int)$profil['spt'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Belum SPT</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($profil['no_surat'])): ?>
                        <tr>
                            <th>No. Surat SPT</th>
                            <td><strong><?= e($profil['no_surat']) ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($profil['jenis_kelamin']) || !empty($profil['sebutan'])): ?>
                        <?php $jkDisplay = strtoupper((string)($profil['sebutan'] ?: $profil['jenis_kelamin'])); ?>
                        <tr>
                            <th>JK / Sebutan</th>
                            <td><span class="badge <?= ($profil['jenis_kelamin'] ?? $jkDisplay) === 'L' ? 'badge-primary' : 'badge-info' ?>"><?= e($jkDisplay) ?></span></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Angkatan</th>
                            <td><?= e((string)$profil['angkatan']) ?></td>
                        </tr>
                        <tr>
                            <th>No. HP / WA</th>
                            <td>
                                <?php if (has_valid_no_hp($profil['no_hp'] ?? '')): ?>
                                    <strong><?= e($profil['no_hp']) ?></strong>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum diisi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><span class="badge badge-success"><?= e($profil['status_keanggotaan']) ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Perbarui Kontak &amp; Keamanan Akun</h3>
            </div>
            <div class="card-body">
                <?php $hasValidHp = has_valid_no_hp($profil['no_hp'] ?? ''); ?>
                <?php if (!$hasValidHp): ?>
                    <div class="alert alert-warning" style="margin-bottom:16px;">
                        Nomor HP / WhatsApp Anda belum tercatat. Silakan isi nomor aktif di bawah ini agar otomatis masuk ke data Pengurus/Admin.
                    </div>
                <?php endif; ?>
                <form method="POST" action="profil.php">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>Nama Lengkap (Sesuai Data Induk)</label>
                        <input type="text" class="form-control" value="<?= e($profil['nama_lengkap']) ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="npm">NPM (Nomor Pokok Mahasiswa) *</label>
                        <input type="text" inputmode="numeric" maxlength="25" id="npm" name="npm" class="form-control" placeholder="Masukkan NPM sesuai KTM kampus (contoh: 24753012)" value="<?= e($profil['npm']) ?>" required>
                        <small style="display:block;margin-top:5px;color:#94a3b8;">Sesuaikan dengan NPM resmi kampus Anda. Perubahan otomatis tersinkronisasi ke data Admin &amp; dapat dipakai untuk login.</small>
                    </div>

                    <div class="form-group">
                        <label for="no_hp">Nomor HP / WhatsApp Aktif *</label>
                        <?php $noHpValue = $hasValidHp ? (string)$profil['no_hp'] : ''; ?>
                        <input type="tel" inputmode="tel" maxlength="20" id="no_hp" name="no_hp" class="form-control" placeholder="Contoh: 081234567890" value="<?= e($noHpValue) ?>" required>
                        <small style="display:block;margin-top:5px;color:#94a3b8;">Nomor yang disimpan akan otomatis muncul di halaman Data Anggota &amp; Laporan Admin.</small>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Domisili</label>
                        <textarea id="alamat" name="alamat" class="form-control"><?= e($profil['alamat']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="password_baru">Ganti Password Login (Kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" id="password_baru" name="password_baru" class="form-control" placeholder="Masukkan password baru...">
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

