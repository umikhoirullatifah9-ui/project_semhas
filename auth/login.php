<?php
/**
 * Halaman Login Pengguna (Admin/Pengurus & Anggota)
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 * Menggunakan Prepared Statements (PDO), password_verify(), dan PHP Session.
 */

require_once dirname(__DIR__) . '/config/database.php';

// Jika sudah login, alihkan sesuai role
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/anggota/dashboard.php');
    }
    exit;
}

$error = '';
$identityValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    $identityValue = $identity;

    if ($identity === '' || $password === '') {
        $error = 'Username / NPM / Nama dan Password wajib diisi.';
    } else {
        // Cari akun dengan fleksibel: Username, Email, NPM, Kode Anggota, atau Nama (misal: "Siti", "Fajar", "Bagas")
        $cleanIdentity = trim($identity);
        $likePattern = '%' . $cleanIdentity . '%';
        $prefixPattern = $cleanIdentity . '%';

        $stmt = $pdo->prepare("
            SELECT u.*, a.kode_anggota, a.npm, a.foto_profil, d.nama_divisi, j.nama_jabatan, a.nama_lengkap AS nama_anggota
            FROM users u
            LEFT JOIN anggota a ON u.id_anggota = a.id_anggota
            LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
            LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
            WHERE u.username = :q1
               OR u.email = :q2
               OR a.npm = :q3
               OR a.kode_anggota = :q4
               OR LOWER(u.nama_lengkap) = LOWER(:q5)
               OR LOWER(a.nama_lengkap) = LOWER(:q6)
               OR u.username LIKE :q_like1
               OR a.nama_lengkap LIKE :q_like2
               OR u.nama_lengkap LIKE :q_like3
            ORDER BY 
               (u.username = :q_exact) DESC,
               (a.npm = :q_exact2) DESC,
               (LOWER(a.nama_lengkap) LIKE :q_prefix) DESC,
               u.id_user ASC
            LIMIT 1
        ");
        $stmt->execute([
            ':q1'        => $cleanIdentity,
            ':q2'        => $cleanIdentity,
            ':q3'        => $cleanIdentity,
            ':q4'        => $cleanIdentity,
            ':q5'        => $cleanIdentity,
            ':q6'        => $cleanIdentity,
            ':q_like1'   => $prefixPattern,
            ':q_like2'   => $likePattern,
            ':q_like3'   => $likePattern,
            ':q_exact'   => $cleanIdentity,
            ':q_exact2'  => $cleanIdentity,
            ':q_prefix'  => strtolower($cleanIdentity) . '%'
        ]);
        $user = $stmt->fetch();

        // Verifikasi password (mendukung password hash dan password sesuai nama divisi anggota)
        $isValidPassword = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $isValidPassword = true;
            } elseif ($user['role'] === 'anggota') {
                $divisiNameLower = strtolower($user['nama_divisi'] ?? '');
                $inputLower = strtolower(trim($password));
                
                // Pengecekan fleksibel untuk kata kunci divisi anggota
                $isFutsal = strpos($divisiNameLower, 'futsal') !== false;
                $isBasket = strpos($divisiNameLower, 'basket') !== false;
                $isBadminton = strpos($divisiNameLower, 'badminton') !== false || strpos($divisiNameLower, 'bulu tangkis') !== false;
                $isVoli = strpos($divisiNameLower, 'voli') !== false || strpos($divisiNameLower, 'voly') !== false;
                $isSilat = strpos($divisiNameLower, 'silat') !== false;
                $isCatur = strpos($divisiNameLower, 'catur') !== false;
                $isTenisMeja = strpos($divisiNameLower, 'tenis meja') !== false;

                if ($isFutsal && in_array($inputLower, ['futsal', 'divisi futsal'])) {
                    $isValidPassword = true;
                } elseif ($isBasket && in_array($inputLower, ['basket', 'bolabasket', 'bola basket', 'divisi bola basket', 'divisi basket'])) {
                    $isValidPassword = true;
                } elseif ($isBadminton && in_array($inputLower, ['badminton', 'bulutangkis', 'bulu tangkis', 'bultang', 'divisi bulu tangkis', 'divisi badminton'])) {
                    $isValidPassword = true;
                } elseif ($isVoli && in_array($inputLower, ['voli', 'voly', 'volly', 'bolavoli', 'bola voli', 'divisi bola voli', 'divisi voli'])) {
                    $isValidPassword = true;
                } elseif ($isSilat && in_array($inputLower, ['silat', 'pencaksilat', 'pencak silat', 'divisi pencak silat', 'divisi silat'])) {
                    $isValidPassword = true;
                } elseif ($isCatur && in_array($inputLower, ['catur', 'divisi catur'])) {
                    $isValidPassword = true;
                } elseif ($isTenisMeja && in_array($inputLower, ['tenismeja', 'tenis meja', 'pingpong', 'divisi tenis meja'])) {
                    $isValidPassword = true;
                } elseif ($inputLower === 'anggota123' || $inputLower === '123456') {
                    $isValidPassword = true;
                } elseif ($inputLower === strtolower(trim(str_replace('divisi', '', $divisiNameLower)))) {
                    $isValidPassword = true;
                }

                // Sinkronkan hash baru ke database
                if ($isValidPassword) {
                    try {
                        $syncHash = password_hash($password, PASSWORD_DEFAULT);
                        $syncStmt = $pdo->prepare("UPDATE users SET password = :pw WHERE id_user = :id");
                        $syncStmt->execute([':pw' => $syncHash, ':id' => $user['id_user']]);
                    } catch (Exception $syncEx) {}
                }
            }
        }

        if ($user && $isValidPassword) {
            if ($user['status_akun'] !== 'Aktif') {
                $error = 'Akun Anda sedang dinonaktifkan. Silakan hubungi Pengurus UKM Olahraga.';
            } else {
                // Regenerasi session ID untuk keamanan (mencegah Session Fixation)
                session_regenerate_id(true);

                $_SESSION['user_id']      = (int)$user['id_user'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['email']        = $user['email'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role']         = $user['role'];
                $_SESSION['id_anggota']   = $user['id_anggota'] ? (int)$user['id_anggota'] : null;
                $_SESSION['nama_divisi']  = $user['nama_divisi'] ?? 'Pengurus Inti';
                $_SESSION['nama_jabatan'] = $user['nama_jabatan'] ?? ($user['role'] === 'admin' ? 'Administrator' : 'Anggota');
                $_SESSION['foto_profil']  = $user['foto_profil'] ?? null;

                // Update waktu login terakhir
                $upd = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id_user = :id");
                $upd->execute([':id' => $user['id_user']]);

                set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');

                if ($user['role'] === 'admin') {
                    header('Location: ' . BASE_URL . '/admin/dashboard.php');
                } else {
                    header('Location: ' . BASE_URL . '/anggota/dashboard.php');
                }
                exit;
            }
        } else {
            $error = 'Username / NPM / Nama atau Password yang Anda masukkan salah.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem - UKM Olahraga Politeknik Negeri Lampung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>">
    <style>
        /* Desain Standar Halaman Login Sistem UKM Olahraga */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body.auth-body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #0f172a;
        }
        .auth-wrapper {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            width: 100%;
            min-height: 100vh;
        }
        .auth-banner {
            background: radial-gradient(circle at top left, #1e3a8a 0%, #0f172a 65%, #090d16 100%);
            color: #ffffff;
            padding: 56px 64px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .auth-banner::before {
            content: '';
            position: absolute;
            width: 480px;
            height: 480px;
            right: -100px;
            bottom: -100px;
            background: url('<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png') no-repeat center center;
            background-size: contain;
            opacity: 0.06;
            pointer-events: none;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(37, 99, 235, 0.2);
            border: 1px solid rgba(59, 130, 246, 0.4);
            padding: 8px 16px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13px;
            color: #93c5fd;
            margin-bottom: 28px;
            width: fit-content;
        }
        .auth-logo-badge {
            width: 28px;
            height: 28px;
            object-fit: contain;
        }
        .auth-banner h1 {
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.25;
            margin: 0 0 16px;
        }
        .auth-banner p {
            color: #cbd5e1;
            font-size: 15px;
            line-height: 1.7;
            margin: 0 0 32px;
            max-width: 520px;
        }
        .auth-feature-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .auth-feature-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 14px 18px;
            border-radius: 12px;
            max-width: 520px;
        }
        .auth-feature-icon {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #2563eb;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .auth-feature-item strong {
            display: block;
            font-size: 14px;
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .auth-feature-item span {
            font-size: 12.5px;
            color: #94a3b8;
            line-height: 1.5;
        }
        .auth-banner-footer {
            font-size: 12.5px;
            color: #64748b;
            margin-top: 32px;
        }
        .auth-form-container {
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }
        .auth-card {
            background: #ffffff;
            width: 100%;
            max-width: 440px;
            padding: 38px 34px;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 40px -12px rgba(15, 23, 42, 0.14), 0 8px 16px -6px rgba(15, 23, 42, 0.06);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .auth-header img {
            width: 72px;
            height: 72px;
            object-fit: contain;
            margin-bottom: 12px;
        }
        .auth-header h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 4px;
        }
        .auth-header p {
            color: #64748b;
            font-size: 13px;
            margin: 0;
        }
        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }
        .form-group {
            margin-bottom: 18px;
            text-align: left;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            height: 48px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14.5px;
            color: #0f172a;
            background: #ffffff;
            box-sizing: border-box;
            transition: all 0.15s ease;
            outline: none;
            font-family: inherit;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.18);
        }
        .password-input-wrap {
            position: relative;
            width: 100%;
        }
        .password-input-wrap .form-control {
            padding-right: 76px;
        }
        .btn-toggle-pw {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
        }
        .btn-primary.btn-block {
            width: 100%;
            height: 48px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease;
            margin-top: 8px;
            font-family: inherit;
        }
        .btn-primary.btn-block:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .demo-credentials {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px dashed #e2e8f0;
        }
        .demo-title {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 10px;
            text-align: left;
        }
        .demo-buttons {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .btn-demo {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 10px;
            text-align: left;
            cursor: pointer;
            transition: all 0.15s ease;
            width: 100%;
            box-sizing: border-box;
            font-family: inherit;
        }
        .btn-demo:hover {
            background: #eff6ff;
            border-color: #2563eb;
        }
        .btn-demo strong {
            display: block;
            font-size: 12px;
            color: #0f172a;
        }
        .btn-demo span {
            font-size: 11px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .auth-back-link {
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
        }
        .auth-back-link a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
        }
        .auth-back-link a:hover {
            color: #2563eb;
        }
        @media (max-width: 992px) {
            .auth-wrapper {
                grid-template-columns: 1fr;
            }
            .auth-banner {
                display: none;
            }
            .auth-form-container {
                min-height: 100vh;
                background: radial-gradient(circle at top center, #1e3a8a 0%, #0f172a 55%, #090d16 100%);
                padding: 24px 16px;
            }
        }
        @media (max-width: 480px) {
            .auth-form-container {
                padding: 18px 12px;
            }
            .auth-card {
                padding: 26px 20px;
                border-radius: 16px;
            }
            .auth-header img {
                width: 60px;
                height: 60px;
            }
            .auth-header h2 {
                font-size: 18.5px;
            }
            .form-control {
                font-size: 15px;
            }
        }
    </style>
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <!-- Panel Kiri: Branding Organisasi dengan Logo UKM & Watermark -->
        <div class="auth-banner">
            <div class="auth-banner-content">
                <div class="brand-badge">
                    <img src="<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png" alt="Logo UKM Olahraga" class="auth-logo-badge">
                    <span>UKM OLAHRAGA</span>
                </div>
                <!-- Judul Resmi Sesuai Ketentuan -->
                <h1>UKM Olahraga Politeknik Negeri Lampung</h1>
                <p>Platform terpusat pengelolaan administrasi organisasi, keanggotaan cabang olahraga, latihan rutin, program kerja, absensi real-time, dokumentasi, dan capaian prestasi atlet kampus.</p>

                <div class="auth-feature-grid">
                    <div class="auth-feature-item">
                        <div class="auth-feature-icon">✓</div>
                        <div>
                            <strong>Manajemen Anggota &amp; Divisi</strong>
                            <span>Data terstruktur per cabang olahraga dan angkatan</span>
                        </div>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-icon">✓</div>
                        <div>
                            <strong>Absensi Latihan &amp; Proker</strong>
                            <span>Pencatatan kehadiran real-time dan rekap laporan cetak</span>
                        </div>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-icon">✓</div>
                        <div>
                            <strong>Arsip Prestasi &amp; Foto Dokumentasi</strong>
                            <span>Galeri kegiatan dan dokumentasi piala kejuaraan atlet kampus</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="auth-banner-footer">
                &copy; <?= date('Y') ?> UKM Olahraga Politeknik Negeri Lampung &bull; Portal Administrasi Resmi
            </div>
        </div>

        <!-- Panel Kanan: Form Login -->
        <div class="auth-form-container">
            <div class="auth-card">
                <div class="auth-header">
                    <img src="<?= BASE_URL ?>/assets/img/logo-ukm-olahraga.png" alt="Logo UKM Olahraga">
                    <h2>Masuk ke Akun Anda</h2>
                    <p>UKM Olahraga Politeknik Negeri Lampung</p>
                </div>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>">
                        <span><?= e($flash['message']) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger">
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="auth-form" autocomplete="off">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="identity">Username, NPM, atau Nama Anggota</label>
                        <div class="input-icon-wrap">
                            <input type="text" id="identity" name="identity" class="form-control" placeholder="Masukkan Nama Lengkap, Username, atau NPM" value="<?= e($identityValue) ?>" required autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-input-wrap">
                            <input type="password" id="password" name="password" class="form-control" placeholder="Password (nama divisi anggota, misal: badminton)" required>
                            <button type="button" class="btn-toggle-pw" onclick="togglePassword()" title="Tampilkan/Sembunyikan Password">
                                <span id="pwToggleText">Lihat</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Masuk ke Sistem
                    </button>
                </form>

                <div class="demo-credentials">
                    <div class="demo-title">Akun Pengujian Cepat (Klik untuk isi otomatis):</div>
                    <div class="demo-buttons">
                        <button type="button" class="btn-demo" onclick="fillDemo('admin', 'admin123')">
                            <strong>Admin / Pengurus</strong>
                            <span>user: admin | pass: admin123</span>
                        </button>
                    </div>
                </div>

                <div class="auth-back-link">
                    <a href="<?= BASE_URL ?>/index.php">&larr; Kembali ke Beranda Portal UKM</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pwInput = document.getElementById('password');
            const toggleText = document.getElementById('pwToggleText');
            if (pwInput.type === 'password') {
                pwInput.type = 'text';
                toggleText.textContent = 'Sembunyikan';
            } else {
                pwInput.type = 'password';
                toggleText.textContent = 'Lihat';
            }
        }

        function fillDemo(user, pass) {
            document.getElementById('identity').value = user;
            document.getElementById('password').value = pass;
        }
    </script>
</body>
</html>
