<?php
/**
 * Detail Program Kerja & Rekap Kontribusi Anggota
 * Kepengurusan Periode Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$idProgja = (int)($_GET['id'] ?? 0);
if ($idProgja <= 0) {
    header('Location: index.php');
    exit;
}

// Handler: Update Status Langsung dari Halaman Detail
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verify_csrf();
    $statusNew = trim($_POST['status'] ?? '');
    $allowed = ['Belum Terlaksana', 'Sedang Terlaksana', 'Terlaksana'];

    if (in_array($statusNew, $allowed, true)) {
        $stmtUp = $pdo->prepare("UPDATE program_kerja SET status = :st WHERE id_progja = :id");
        $stmtUp->execute([':st' => $statusNew, ':id' => $idProgja]);

        // Ambil data kegiatan
        $idKeg = (int)$pdo->query("SELECT id_kegiatan FROM program_kerja WHERE id_progja = {$idProgja}")->fetchColumn();
        if ($idKeg > 0) {
            $statusKegiatanMap = [
                'Belum Terlaksana'  => 'Direncanakan',
                'Sedang Terlaksana' => 'Berlangsung',
                'Terlaksana'        => 'Selesai'
            ];
            $stKeg = $statusKegiatanMap[$statusNew] ?? 'Direncanakan';
            $pdo->prepare("UPDATE kegiatan SET status_kegiatan = :st WHERE id_kegiatan = :id")->execute([':st' => $stKeg, ':id' => $idKeg]);
        }

        set_flash('success', "Status program kerja berhasil diubah menjadi: {$statusNew}.");
    }
    header('Location: detail.php?id=' . $idProgja);
    exit;
}

// Handler: Unggah Foto & Keterangan Wajib LPJ Program Kerja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_foto_lpj') {
    verify_csrf();
    $keteranganFoto = trim($_POST['keterangan_foto'] ?? '');

    if ($keteranganFoto === '') {
        set_flash('danger', 'Keterangan foto dokumentasi LPJ wajib diisi.');
        header('Location: detail.php?id=' . $idProgja . '#dokumentasi-lpj');
        exit;
    }

    $upload = upload_file($_FILES['foto_lpj'] ?? [], 'lpj_progja', ['jpg', 'jpeg', 'png', 'webp'], 5);
    if (!$upload['status']) {
        set_flash('danger', $upload['message']);
        header('Location: detail.php?id=' . $idProgja . '#dokumentasi-lpj');
        exit;
    }

    $insFoto = $pdo->prepare("
        INSERT INTO progja_dokumentasi_lpj (id_progja, file_foto, keterangan_foto, uploaded_by)
        VALUES (:id_progja, :foto, :ket, :uid)
    ");
    $insFoto->execute([
        ':id_progja' => $idProgja,
        ':foto'      => $upload['filename'],
        ':ket'       => $keteranganFoto,
        ':uid'       => !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
    ]);

    set_flash('success', 'Foto dokumentasi beserta keterangan LPJ berhasil diunggah.');
    header('Location: detail.php?id=' . $idProgja . '#dokumentasi-lpj');
    exit;
}

// Handler: Hapus Foto LPJ Program Kerja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_foto_lpj') {
    verify_csrf();
    $idFotoLpj = (int)($_POST['id_foto_lpj'] ?? 0);
    if ($idFotoLpj > 0) {
        $stCekF = $pdo->prepare("SELECT file_foto FROM progja_dokumentasi_lpj WHERE id_foto_lpj = :fid AND id_progja = :pid");
        $stCekF->execute([':fid' => $idFotoLpj, ':pid' => $idProgja]);
        $fotoRow = $stCekF->fetch();
        if ($fotoRow) {
            $absPath = ROOT_PATH . '/uploads/lpj_progja/' . $fotoRow['file_foto'];
            if (is_file($absPath)) {
                @unlink($absPath);
            }
            $pdo->prepare("DELETE FROM progja_dokumentasi_lpj WHERE id_foto_lpj = :fid AND id_progja = :pid")
                ->execute([':fid' => $idFotoLpj, ':pid' => $idProgja]);
            set_flash('success', 'Foto dokumentasi LPJ berhasil dihapus.');
        }
    }
    header('Location: detail.php?id=' . $idProgja . '#dokumentasi-lpj');
    exit;
}

// Ambil Detail Program Kerja
$stmt = $pdo->prepare("
    SELECT p.*, d.nama_divisi, pk.nama_periode, pk.angkatan, pk.tahun_mulai, pk.tahun_selesai
    FROM program_kerja p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    LEFT JOIN periode_kepengurusan pk ON p.id_periode = pk.id_periode
    WHERE p.id_progja = :id
");
$stmt->execute([':id' => $idProgja]);
$progja = $stmt->fetch();

if (!$progja) {
    set_flash('danger', 'Program kerja tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle  = 'Detail: ' . $progja['nama_progja'];
$activeMenu = 'progja';

// Ambil Seluruh Data Anggota Aktif & Status Absensi pada Proker ini
$idKegiatan = (int)($progja['id_kegiatan'] ?? 0);

$stmtAbs = $pdo->prepare("
    SELECT
        a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.angkatan,
        d.nama_divisi, j.nama_jabatan, j.level_urutan,
        ab.id_absensi, ab.status_kehadiran, ab.waktu_absen, ab.keterangan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota
        AND (ab.id_progja = :id_progja OR (:id_keg > 0 AND ab.id_kegiatan = :id_keg2))
    WHERE a.status_keanggotaan = 'Aktif'
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    ORDER BY j.level_urutan ASC, a.nama_lengkap ASC
");
$stmtAbs->execute([
    ':id_progja' => $idProgja,
    ':id_keg'    => $idKegiatan,
    ':id_keg2'   => $idKegiatan
]);
$rekapAnggota = $stmtAbs->fetchAll();

// Hitung Statistik Kehadiran
$totalAnggota = count($rekapAnggota);
$jmlHadir = 0;
$jmlIzin  = 0;
$jmlSakit = 0;
$jmlAlpa  = 0;
$jmlBelum = 0;

foreach ($rekapAnggota as $row) {
    $stKehadiran = $row['status_kehadiran'];
    if ($stKehadiran === 'Hadir') {
        $jmlHadir++;
    } elseif ($stKehadiran === 'Izin') {
        $jmlIzin++;
    } elseif ($stKehadiran === 'Sakit') {
        $jmlSakit++;
    } elseif ($stKehadiran === 'Alpa') {
        $jmlAlpa++;
    } else {
        $jmlBelum++;
    }
}

$totalAbsenTercatat = $jmlHadir + $jmlIzin + $jmlSakit + $jmlAlpa;
$persenHadir = $totalAnggota > 0 ? round(($jmlHadir / $totalAnggota) * 100, 1) : 0;

// Ambil Foto & Keterangan LPJ Program Kerja
$stFotoLpj = $pdo->prepare("SELECT * FROM progja_dokumentasi_lpj WHERE id_progja = :id ORDER BY id_foto_lpj ASC");
$stFotoLpj->execute([':id' => $idProgja]);
$fotoLpjList = $stFotoLpj->fetchAll();
$lpjSyaratStatus = ($progja['status'] === 'Terlaksana');
$lpjSyaratFoto   = count($fotoLpjList) > 0;
$lpjSiapUnduh    = $lpjSyaratStatus && $lpjSyaratFoto;

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Header & Navigasi -->
<div class="page-header-bar">
    <div>
        <div style="font-size:12.5px;color:#94a3b8;margin-bottom:4px;display:flex;align-items:center;gap:6px;">
            <a href="index.php" style="color:#60a5fa;">Program Kerja Angkatan 2024</a>
            <span>/</span>
            <span>Detail Program Kerja</span>
        </div>
        <h2><?= e($progja['nama_progja']) ?></h2>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="proposal_pengajuan.php?id=<?= $idProgja ?>" class="btn btn-primary">
            <i class="fa-solid fa-file-lines"></i>
            <span>Proposal Pengajuan</span>
        </a>
        <?php if ($lpjSiapUnduh): ?>
            <a href="proposal_lpj.php?id=<?= $idProgja ?>" class="btn btn-success">
                <i class="fa-solid fa-file-circle-check"></i>
                <span>Unduh LPJ Progja</span>
            </a>
            <a href="proposal_lpj.php?id=<?= $idProgja ?>&format=doc" class="btn btn-outline">
                <i class="fa-solid fa-file-word"></i>
                <span>LPJ (.doc)</span>
            </a>
        <?php else: ?>
            <a href="#dokumentasi-lpj" class="btn btn-outline" style="border-color:rgba(245,158,11,0.5);color:#fbbf24;" title="Syarat LPJ: Status Terlaksana & minimal 1 foto + keterangan">
                <i class="fa-solid fa-camera"></i>
                <span>Lengkapi Syarat LPJ (<?= count($fotoLpjList) ?> Foto)</span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-outline" onclick="window.print()">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Rekap</span>
        </button>
        <a href="edit.php?id=<?= $idProgja ?>" class="btn btn-navy">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Edit Data</span>
        </a>
        <a href="index.php" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>
</div>

<!-- Kartu Informasi Lengkap Program Kerja -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-family:monospace;font-size:13px;font-weight:700;background:rgba(37,99,235,0.18);color:#60a5fa;border:1px solid rgba(59,130,246,0.3);padding:4px 10px;border-radius:6px;">
                <?= e($progja['kode_progja']) ?>
            </span>
            <span class="badge <?= $progja['status'] === 'Terlaksana' ? 'badge-success' : ($progja['status'] === 'Sedang Terlaksana' ? 'badge-primary' : 'badge-warning') ?>" style="font-size:12px;padding:5px 12px;">
                Status: <?= e($progja['status']) ?>
            </span>
        </div>

        <!-- Tombol Aksi Status Cepat -->
        <div style="display:flex;align-items:center;gap:8px;">
            <span style="font-size:12.5px;color:#94a3b8;font-weight:600;">Ubah Status:</span>
            <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;display:flex;gap:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <?php if ($progja['status'] === 'Belum Terlaksana'): ?>
                    <button type="submit" name="status" value="Sedang Terlaksana" class="btn btn-sm btn-primary" onclick="return confirm('Mulai program kerja ini dan BUKA absensi peserta?')">
                        <i class="fa-solid fa-play"></i>
                        <span>Mulai Kegiatan &amp; Buka Absensi</span>
                    </button>
                    <button type="submit" name="status" value="Terlaksana" class="btn btn-sm btn-success" onclick="return confirm('Tandai program kerja ini langsung SELESAI (Terlaksana)?')">
                        <i class="fa-solid fa-check"></i>
                        <span>Tandai Terlaksana</span>
                    </button>
                <?php elseif ($progja['status'] === 'Sedang Terlaksana'): ?>
                    <button type="submit" name="status" value="Terlaksana" class="btn btn-sm btn-success" onclick="return confirm('Selesaikan program kerja ini dan KUNCI absensi?')">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Selesaikan Kegiatan (Terlaksana)</span>
                    </button>
                    <button type="submit" name="status" value="Belum Terlaksana" class="btn btn-sm btn-outline" onclick="return confirm('Kembalikan status ke Belum Terlaksana?')">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Batalkan Mulai</span>
                    </button>
                <?php else: ?>
                    <button type="submit" name="status" value="Sedang Terlaksana" class="btn btn-sm btn-outline" onclick="return confirm('Buka kembali absensi program kerja ini?')">
                        <i class="fa-solid fa-lock-open"></i>
                        <span>Buka Kembali Absensi</span>
                    </button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(240px, 1fr));gap:20px;margin-bottom:20px;">
            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Periode Kepengurusan</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;">
                    <?= e($progja['nama_periode'] ?? 'Angkatan 2024') ?> (<?= e($progja['tahun_mulai'] ?? 2024) ?>/<?= e($progja['tahun_selesai'] ?? 2025) ?>)
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Penanggung Jawab (PJ)</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-user-tie" style="color:#60a5fa;font-size:13px;"></i>
                    <span><?= e($progja['penanggung_jawab']) ?></span>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Divisi Cabang Olahraga</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;">
                    <?= $progja['nama_divisi'] ? e($progja['nama_divisi']) : 'Tingkat UKM (Semua Cabor)' ?>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Jadwal Pelaksanaan</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-regular fa-calendar" style="color:#38bdf8;font-size:13px;"></i>
                    <span>
                        <?= format_tanggal($progja['tanggal_mulai']) ?>
                        <?php if ($progja['tanggal_selesai'] !== $progja['tanggal_mulai']): ?>
                            s/d <?= format_tanggal($progja['tanggal_selesai']) ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Lokasi Pelaksanaan</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-location-dot" style="color:#38bdf8;font-size:13px;"></i>
                    <span><?= e($progja['lokasi']) ?></span>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Status Absensi</div>
                <div style="font-weight:700;margin-top:4px;">
                    <?php if ($progja['status'] === 'Belum Terlaksana'): ?>
                        <span style="color:#fbbf24;display:inline-flex;align-items:center;gap:6px;">
                            <i class="fa-solid fa-lock"></i> Belum Dibuka
                        </span>
                    <?php elseif ($progja['status'] === 'Sedang Terlaksana'): ?>
                        <span style="color:#38bdf8;display:inline-flex;align-items:center;gap:6px;">
                            <i class="fa-solid fa-clipboard-check"></i> Terbuka (Sedang Berlangsung)
                        </span>
                    <?php else: ?>
                        <span style="color:#34d399;display:inline-flex;align-items:center;gap:6px;">
                            <i class="fa-solid fa-circle-check"></i> Ditutup (Terekapitulasi)
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($progja['target_kegiatan'])): ?>
            <div style="background:rgba(15,23,42,0.65);border-left:4px solid #3b82f6;padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:14px;">
                <div style="font-size:12px;font-weight:700;color:#60a5fa;text-transform:uppercase;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-bullseye"></i>
                    <span>Target &amp; Tujuan Kegiatan</span>
                </div>
                <div style="color:#e2e8f0;font-size:13.5px;margin-top:4px;"><?= nl2br(e($progja['target_kegiatan'])) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($progja['deskripsi'])): ?>
            <div style="margin-bottom:14px;">
                <div style="font-size:12.5px;font-weight:700;color:#94a3b8;margin-bottom:4px;">Deskripsi Program Kerja:</div>
                <div style="color:#e2e8f0;line-height:1.6;font-size:13.5px;"><?= nl2br(e($progja['deskripsi'])) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($progja['keterangan'])): ?>
            <div style="background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);padding:10px 14px;border-radius:8px;font-size:13px;color:#fde68a;">
                <strong>Catatan Tambahan:</strong> <?= nl2br(e($progja['keterangan'])) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Alert Notifikasi Status Absensi -->
<?php if ($progja['status'] === 'Belum Terlaksana'): ?>
    <div class="alert alert-warning" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-lock" style="font-size:20px;"></i>
            <div>
                <strong>Absensi Belum Dibuka:</strong>
                Status program kerja masih <em>Belum Terlaksana</em>. Ubah status ke <strong>Sedang Terlaksana</strong> saat kegiatan dimulai untuk membuka formulir absensi kehadiran panitia dan anggota.
            </div>
        </div>
        <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="status" value="Sedang Terlaksana">
            <button type="submit" class="btn btn-sm btn-navy">Buka Absensi Sekarang</button>
        </form>
    </div>
<?php elseif ($progja['status'] === 'Sedang Terlaksana'): ?>
    <div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-clipboard-check" style="font-size:20px;"></i>
            <div>
                <strong>Absensi Sedang Berlangsung:</strong>
                Program kerja berstatus aktif. Anda dapat mencatat kehadiran panitia, koordinator, dan peserta sekarang juga.
            </div>
        </div>
        <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?>" class="btn btn-primary" style="font-weight:600;">
            <i class="fa-solid fa-clipboard-check"></i>
            <span>Kelola Absensi Proker</span>
        </a>
    </div>
<?php else: ?>
    <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-circle-check" style="font-size:20px;"></i>
            <div>
                <strong>Program Kerja Telah Selesai (Terlaksana):</strong>
                Seluruh rangkaian kegiatan telah tuntas. Rekapitulasi kontribusi anggota telah dikunci dan tercatat permanen pada arsip kepengurusan Angkatan 2024.
            </div>
        </div>
        <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?>" class="btn btn-outline">
            Periksa Absensi
        </a>
    </div>
<?php endif; ?>

<!-- DOKUMENTASI FOTO & KETERANGAN WAJIB UNTUK LPJ PROGJA -->
<div id="dokumentasi-lpj" class="card no-print" style="margin-top:24px;margin-bottom:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-camera-retro" style="color:#38bdf8;"></i>
                <span>Dokumentasi Foto &amp; Keterangan Wajib LPJ Program Kerja</span>
            </h3>
            <p class="card-subtitle">Syarat mengunduh Proposal/Laporan LPJ Program Kerja adalah status <strong>Terlaksana</strong> dan memiliki minimal <strong>1 foto + keterangan foto</strong>.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <span class="badge <?= $lpjSyaratStatus ? 'badge-success' : 'badge-warning' ?>">
                <?= $lpjSyaratStatus ? '✓ Status Terlaksana' : '⏳ Belum Terlaksana' ?>
            </span>
            <span class="badge <?= $lpjSyaratFoto ? 'badge-success' : 'badge-warning' ?>">
                <?= $lpjSyaratFoto ? '✓ ' . count($fotoLpjList) . ' Foto LPJ Siap' : '⚠ Belum Ada Foto LPJ' ?>
            </span>
            <?php if ($lpjSiapUnduh): ?>
                <a href="proposal_lpj.php?id=<?= $idProgja ?>" class="btn btn-sm btn-success">Buka / Unduh LPJ &rarr;</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="detail.php?id=<?= $idProgja ?>" enctype="multipart/form-data" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:18px;margin-bottom:20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_foto_lpj">

            <div class="form-grid">
                <div class="form-group">
                    <label for="foto_lpj">Pilih Foto Dokumentasi LPJ * (JPG / PNG / WEBP, Maks 5MB)</label>
                    <input type="file" id="foto_lpj" name="foto_lpj" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                </div>

                <div class="form-group">
                    <label for="keterangan_foto">Keterangan Foto Kegiatan *</label>
                    <textarea id="keterangan_foto" name="keterangan_foto" class="form-control" rows="2" placeholder="Contoh: Pembukaan turnamen futsal oleh Pembina UKM Olahraga di GOR Polinela..." required></textarea>
                </div>
            </div>

            <div class="action-btns" style="margin-top:10px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>Unggah Foto &amp; Keterangan LPJ</span>
                </button>
            </div>
        </form>

        <?php if (empty($fotoLpjList)): ?>
            <div style="text-align:center;padding:24px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.25);border-radius:10px;">
                Belum ada foto dokumentasi LPJ yang diunggah untuk program kerja ini.
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(230px, 1fr));gap:16px;">
                <?php foreach ($fotoLpjList as $fIdx => $fItem): ?>
                    <div style="background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,0.1);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;">
                        <?php if (file_exists(ROOT_PATH . '/uploads/lpj_progja/' . $fItem['file_foto'])): ?>
                            <img src="<?= BASE_URL ?>/uploads/lpj_progja/<?= e($fItem['file_foto']) ?>" alt="Foto LPJ <?= $fIdx + 1 ?>" style="width:100%;height:165px;object-fit:cover;background:#0f172a;">
                        <?php endif; ?>
                        <div style="padding:12px;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:10px;">
                            <div>
                                <div style="font-size:11px;font-weight:700;color:#38bdf8;margin-bottom:4px;">FOTO LPJ #<?= $fIdx + 1 ?></div>
                                <div style="font-size:13px;color:#e2e8f0;line-height:1.45;"><?= nl2br(e($fItem['keterangan_foto'])) ?></div>
                            </div>
                            <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;" onsubmit="return confirm('Hapus foto dokumentasi LPJ ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_foto_lpj">
                                <input type="hidden" name="id_foto_lpj" value="<?= (int)$fItem['id_foto_lpj'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" style="width:100%;">
                                    <i class="fa-solid fa-trash"></i> Hapus Foto
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- REKAP KONTRIBUSI ANGGOTA PADA PROGRAM KERJA INI -->
<div id="rekap" style="margin-top:24px;"></div>

<!-- Statistik Ringkasan Kehadiran -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Total Anggota Terdaftar</span>
            <span class="stat-value"><?= $totalAnggota ?></span>
            <span class="stat-desc">Anggota aktif UKM</span>
        </div>
        <div class="stat-icon stat-icon-navy">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Anggota Hadir</span>
            <span class="stat-value" style="color:#34d399;"><?= $jmlHadir ?></span>
            <span class="stat-desc"><?= $persenHadir ?>% dari total anggota</span>
        </div>
        <div class="stat-icon stat-icon-emerald">
            <i class="fa-solid fa-user-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Izin / Sakit</span>
            <span class="stat-value" style="color:#fbbf24;"><?= $jmlIzin + $jmlSakit ?></span>
            <span class="stat-desc">Izin: <?= $jmlIzin ?> &bull; Sakit: <?= $jmlSakit ?></span>
        </div>
        <div class="stat-icon stat-icon-amber">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <span class="stat-label">Alpa / Belum Hadir</span>
            <span class="stat-value" style="color:#f87171;"><?= $jmlAlpa + $jmlBelum ?></span>
            <span class="stat-desc">Alpa: <?= $jmlAlpa ?> &bull; Belum: <?= $jmlBelum ?></span>
        </div>
        <div class="stat-icon" style="background:rgba(239,68,68,0.15);color:#f87171;">
            <i class="fa-solid fa-user-xmark"></i>
        </div>
    </div>
</div>

<!-- Tabel Kontribusi Seluruh Anggota -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">Rekap Anggota Aktif Berkontribusi: <?= e($progja['nama_progja']) ?></h3>
            <p class="card-subtitle">Daftar kehadiran dan peran kontribusi masing-masing anggota UKM Olahraga pada program kerja ini.</p>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
            <input type="text" id="filterMember" class="form-control" placeholder="Cari nama atau NPM..." style="width:240px;font-size:13px;" onkeyup="filterMemberTable()">
            <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?>" class="btn btn-navy" style="font-size:12.5px;">
                <i class="fa-solid fa-clipboard-check"></i>
                <span>Update Absensi</span>
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="memberTable">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>NPM &amp; ID</th>
                    <th>Nama Anggota</th>
                    <th>Jabatan &amp; Divisi</th>
                    <th>Status Kehadiran</th>
                    <th>Kategori Kontribusi</th>
                    <th>Tugas / Keterangan</th>
                    <th>Waktu Presensi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekapAnggota)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:32px;color:#94a3b8;">
                            Belum ada data anggota aktif.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rekapAnggota as $idx => $m): ?>
                        <?php
                        $stK = $m['status_kehadiran'] ?? 'Belum Presensi';
                        $kategori = 'Belum Ada';
                        $kategoriClass = 'badge-secondary';

                        if ($stK === 'Hadir') {
                            $kategori = 'Sangat Aktif / Hadir';
                            $kategoriClass = 'badge-success';
                        } elseif ($stK === 'Izin') {
                            $kategori = 'Izin Dispensasi';
                            $kategoriClass = 'badge-warning';
                        } elseif ($stK === 'Sakit') {
                            $kategori = 'Keterangan Sakit';
                            $kategoriClass = 'badge-info';
                        } elseif ($stK === 'Alpa') {
                            $kategori = 'Tidak Hadir (Alpa)';
                            $kategoriClass = 'badge-danger';
                        }
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= e($m['npm']) ?></strong>
                                <div style="font-size:11px;color:#94a3b8;"><?= e($m['kode_anggota']) ?></div>
                            </td>
                            <td>
                                <strong><?= e($m['nama_lengkap']) ?></strong>
                                <div style="font-size:11.5px;color:#94a3b8;">Angkatan <?= e($m['angkatan']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-info" style="font-size:11px;"><?= e($m['nama_jabatan'] ?? 'Anggota') ?></span>
                                <div style="font-size:11.5px;color:#94a3b8;margin-top:2px;"><?= e($m['nama_divisi'] ?? 'Umum') ?></div>
                            </td>
                            <td>
                                <?php if ($stK === 'Hadir'): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-check"></i> Hadir</span>
                                <?php elseif ($stK === 'Izin'): ?>
                                    <span class="badge badge-warning"><i class="fa-solid fa-envelope"></i> Izin</span>
                                <?php elseif ($stK === 'Sakit'): ?>
                                    <span class="badge badge-info"><i class="fa-solid fa-notes-medical"></i> Sakit</span>
                                <?php elseif ($stK === 'Alpa'): ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-xmark"></i> Alpa</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Belum Absen</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $kategoriClass ?>">
                                    <?= $kategori ?>
                                </span>
                            </td>
                            <td>
                                <?= !empty($m['keterangan']) ? e($m['keterangan']) : '<span style="color:#64748b;font-style:italic;">-</span>' ?>
                            </td>
                            <td>
                                <span style="font-size:12px;color:#94a3b8;">
                                    <?= $m['waktu_absen'] ? date('d/m/Y H:i', strtotime($m['waktu_absen'])) : '-' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function filterMemberTable() {
    const input = document.getElementById('filterMember');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('memberTable');
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        const rowText = tr[i].innerText.toLowerCase();
        if (rowText.indexOf(filter) > -1) {
            tr[i].style.display = '';
        } else {
            tr[i].style.display = 'none';
        }
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
