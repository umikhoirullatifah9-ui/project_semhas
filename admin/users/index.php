<?php
/**
 * Manajemen Akun Pengguna (Users) - Admin & Anggota
 * Menggunakan password_hash() untuk penyimpanan password baru / reset password.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Akun Pengguna';
$activeMenu = 'users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username     = trim($_POST['username'] ?? '');
        $password     = $_POST['password'] ?? '';
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role         = in_array($_POST['role'] ?? '', ['admin', 'anggota'], true) ? $_POST['role'] : 'anggota';
        $id_anggota   = !empty($_POST['id_anggota']) ? (int)$_POST['id_anggota'] : null;
        $status_akun  = in_array($_POST['status_akun'] ?? '', ['Aktif', 'Non-Aktif'], true) ? $_POST['status_akun'] : 'Aktif';

        if ($username === '' || $password === '' || $nama_lengkap === '') {
            set_flash('danger', 'Username, Password, dan Nama Lengkap wajib diisi.');
        } else {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
            $cek->execute([':u' => $username]);
            if ((int)$cek->fetchColumn() > 0) {
                set_flash('danger', 'Username sudah terdaftar.');
            } else {
                // Generate email internal unik untuk kompatibilitas skema DB
                $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '.', $username));
                $slug = trim(substr($slug, 0, 45), '.') ?: 'user';
                $email = $slug . '.' . date('His') . '@polinela.ac.id';
                $chkEm = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :e");
                $seqEm = 1;
                while (true) {
                    $chkEm->execute([':e' => $email]);
                    if ((int)$chkEm->fetchColumn() === 0) break;
                    $email = $slug . '.' . date('His') . '.' . $seqEm . '@polinela.ac.id';
                    $seqEm++;
                }

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password, nama_lengkap, role, id_anggota, status_akun)
                    VALUES (:u, :e, :p, :nama, :role, :agt, :st)
                ");
                $stmt->execute([
                    ':u'    => $username,
                    ':e'    => $email,
                    ':p'    => $hash,
                    ':nama' => $nama_lengkap,
                    ':role' => $role,
                    ':agt'  => $id_anggota,
                    ':st'   => $status_akun
                ]);
                set_flash('success', 'Akun pengguna "' . $username . '" berhasil ditambahkan.');
            }
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'update') {
        $id_user      = (int)($_POST['id_user'] ?? 0);
        $username     = trim($_POST['username'] ?? '');
        $password     = $_POST['password'] ?? '';
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role         = in_array($_POST['role'] ?? '', ['admin', 'anggota'], true) ? $_POST['role'] : 'anggota';
        $id_anggota   = !empty($_POST['id_anggota']) ? (int)$_POST['id_anggota'] : null;
        $status_akun  = in_array($_POST['status_akun'] ?? '', ['Aktif', 'Non-Aktif'], true) ? $_POST['status_akun'] : 'Aktif';

        if ($id_user > 0 && $username !== '') {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("
                    UPDATE users
                    SET username = :u, password = :p, nama_lengkap = :nama, role = :role, id_anggota = :agt, status_akun = :st
                    WHERE id_user = :id
                ");
                $upd->execute([
                    ':u' => $username, ':p' => $hash, ':nama' => $nama_lengkap,
                    ':role' => $role, ':agt' => $id_anggota, ':st' => $status_akun, ':id' => $id_user
                ]);
            } else {
                $upd = $pdo->prepare("
                    UPDATE users
                    SET username = :u, nama_lengkap = :nama, role = :role, id_anggota = :agt, status_akun = :st
                    WHERE id_user = :id
                ");
                $upd->execute([
                    ':u' => $username, ':nama' => $nama_lengkap,
                    ':role' => $role, ':agt' => $id_anggota, ':st' => $status_akun, ':id' => $id_user
                ]);
            }
            set_flash('success', 'Akun pengguna "' . $username . '" berhasil diperbarui.');
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $idHapus = (int)($_POST['id_user'] ?? 0);
        if ($idHapus === (int)($_SESSION['user_id'] ?? 0)) {
            set_flash('danger', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        } elseif ($idHapus > 0) {
            $del = $pdo->prepare("DELETE FROM users WHERE id_user = :id");
            $del->execute([':id' => $idHapus]);
            set_flash('success', 'Akun pengguna berhasil dihapus.');
        }
        header('Location: index.php');
        exit;
    }
}

$editRow = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM users WHERE id_user = :id");
    $st->execute([':id' => (int)$_GET['edit']]);
    $editRow = $st->fetch();
}

$anggotaOptions = $pdo->query("SELECT id_anggota, npm, nama_lengkap FROM anggota ORDER BY nama_lengkap ASC")->fetchAll();
$usersList = $pdo->query("
    SELECT u.*, a.kode_anggota, a.npm, d.nama_divisi
    FROM users u
    LEFT JOIN anggota a ON u.id_anggota = a.id_anggota
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    ORDER BY u.role ASC, u.id_user ASC
")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen Akun Pengguna</h2>
        <p>Kelola akun login pengurus (Admin) dan anggota UKM Olahraga serta pengaturan ulang password.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 1fr 1.7fr; align-items: start;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $editRow ? 'Edit Akun Pengguna' : 'Buat Akun Pengguna Baru' ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id_user" value="<?= (int)$editRow['id_user'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="id_anggota">Hubungkan dengan Data Anggota (Opsional)</label>
                    <select id="id_anggota" name="id_anggota" class="form-control" onchange="autoFillFromAnggota(this)">
                        <option value="">-- Tanpa Tautan Anggota / Admin Umum --</option>
                        <?php foreach ($anggotaOptions as $ag): ?>
                            <option value="<?= (int)$ag['id_anggota'] ?>"
                                    data-nama="<?= e($ag['nama_lengkap']) ?>"
                                    <?= ((int)($editRow['id_anggota'] ?? 0) === (int)$ag['id_anggota']) ? 'selected' : '' ?>>
                                <?= e($ag['nama_lengkap']) ?> (<?= e($ag['npm']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap Pengguna *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= e($editRow['nama_lengkap'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username Login *</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= e($editRow['username'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="password"><?= $editRow ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password *' ?></label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="<?= $editRow ? 'Biarkan kosong jika tetap' : 'Minimal 6 karakter' ?>" <?= $editRow ? '' : 'required' ?>>
                </div>

                <div class="form-group">
                    <label for="role">Hak Akses (Role) *</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="anggota" <?= ($editRow['role'] ?? '') === 'anggota' ? 'selected' : '' ?>>Anggota UKM</option>
                        <option value="admin" <?= ($editRow['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin / Pengurus</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status_akun">Status Akun *</label>
                    <select id="status_akun" name="status_akun" class="form-control" required>
                        <option value="Aktif" <?= ($editRow['status_akun'] ?? '') === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Non-Aktif" <?= ($editRow['status_akun'] ?? '') === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                    </select>
                </div>

                <div class="action-btns">
                    <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : '+ Buat Akun' ?></button>
                    <?php if ($editRow): ?>
                        <a href="index.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Akun Pengguna Terdaftar</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Lengkap &amp; Divisi</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td>
                                <strong><?= e($u['username']) ?></strong>
                            </td>
                            <td>
                                <strong><?= e($u['nama_lengkap']) ?></strong>
                                <div style="font-size:11.5px;color:#2563eb;"><?= e($u['nama_divisi'] ?? 'Pengurus / Umum') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : 'badge-info' ?>">
                                    <?= $u['role'] === 'admin' ? 'Admin / Pengurus' : 'Anggota' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $u['status_akun'] === 'Aktif' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e($u['status_akun']) ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:#64748b;"><?= e($u['last_login'] ?: 'Belum pernah') ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?edit=<?= (int)$u['id_user'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <?php if ((int)$u['id_user'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
                                        <form method="POST" action="index.php" onsubmit="return confirm('Hapus akun <?= e(addslashes($u['username'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function autoFillFromAnggota(sel) {
    const opt = sel.options[sel.selectedIndex];
    const nama = opt.getAttribute('data-nama');
    if (nama) document.getElementById('nama_lengkap').value = nama;
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

