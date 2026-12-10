<?php
/**
 * Detail Program Kerja & Rekap Kontribusi Anggota
 * Kepengurusan Periode Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/progja_mode_helper.php';

$pm = resolve_progja_mode($PROKER_MODE ?? null);

$idProgja = (int)($_GET['id'] ?? 0);
if ($idProgja <= 0) {
    header('Location: index.php');
    exit;
}

// Pastikan ID cocok dengan kategori (Program Kerja atau Agenda)
$stCheckCat = $pdo->prepare("SELECT id_progja FROM program_kerja WHERE id_progja = :id AND kategori = :kat");
$stCheckCat->execute([':id' => $idProgja, ':kat' => $pm['kategori']]);
if (!$stCheckCat->fetchColumn()) {
    set_flash('danger', 'Data ' . $pm['label_lower'] . ' tidak ditemukan.');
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

// Handler: Tambah / Perbarui Anggota Kepanitiaan Program Kerja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_panitia') {
    verify_csrf();
    $idAnggotaPan  = (int)($_POST['id_anggota'] ?? 0);
    $jabatanPan    = trim($_POST['jabatan_panitia'] ?? '');

    if ($idAnggotaPan <= 0 || $jabatanPan === '') {
        set_flash('danger', 'Anggota dan jabatan kepanitiaan wajib dipilih/diisi.');
        header('Location: detail.php?id=' . $idProgja . '#kepanitiaan');
        exit;
    }

    $urutanPan = urutan_jabatan_panitia($jabatanPan);
    $stPan = $pdo->prepare("
        INSERT INTO progja_kepanitiaan (id_progja, id_anggota, jabatan_panitia, urutan)
        VALUES (:pid, :aid, :jab, :urt)
        ON DUPLICATE KEY UPDATE
            jabatan_panitia = VALUES(jabatan_panitia),
            urutan = VALUES(urutan)
    ");
    $stPan->execute([
        ':pid' => $idProgja,
        ':aid' => $idAnggotaPan,
        ':jab' => $jabatanPan,
        ':urt' => $urutanPan,
    ]);

    set_flash('success', 'Anggota kepanitiaan berhasil disimpan (' . $jabatanPan . ').');
    header('Location: detail.php?id=' . $idProgja . '#kepanitiaan');
    exit;
}

// Handler: Hapus Anggota Kepanitiaan Program Kerja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_panitia') {
    verify_csrf();
    $idPanitia = (int)($_POST['id_panitia'] ?? 0);
    if ($idPanitia > 0) {
        $stDelPan = $pdo->prepare("DELETE FROM progja_kepanitiaan WHERE id_panitia = :pan_id AND id_progja = :pid");
        $stDelPan->execute([':pan_id' => $idPanitia, ':pid' => $idProgja]);
        set_flash('success', 'Anggota kepanitiaan berhasil dihapus dari program kerja.');
    }
    header('Location: detail.php?id=' . $idProgja . '#kepanitiaan');
    exit;
}

// Handler: Tambah Item Rincian Anggaran Biaya (RAB) Program Kerja
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_anggaran') {
    verify_csrf();
    $kategoriBiaya = strtoupper(trim($_POST['kategori_biaya'] ?? 'UMUM'));
    if ($kategoriBiaya === '') {
        $kategoriBiaya = 'UMUM';
    }
    $uraian      = trim($_POST['uraian_kebutuhan'] ?? '');
    $volume      = trim((string)($_POST['volume'] ?? '1'));
    if ($volume === '') {
        $volume = '1';
    }
    $satuan      = trim($_POST['satuan'] ?? 'Buah');
    $hargaSatuan = parse_rupiah($_POST['harga_satuan'] ?? '');
    $ketAnggaran = trim($_POST['keterangan_anggaran'] ?? '');

    if ($uraian === '') {
        set_flash('danger', 'Uraian kebutuhan anggaran wajib diisi.');
        header('Location: detail.php?id=' . $idProgja . '#anggaran');
        exit;
    }
    if ($satuan === '') {
        $satuan = 'Buah';
    }

    $subtotal = (int)round(parse_volume_numeric($volume) * $hargaSatuan);
    $insAng = $pdo->prepare("
        INSERT INTO progja_anggaran (id_progja, kategori_biaya, uraian_kebutuhan, volume, satuan, harga_satuan, subtotal, keterangan)
        VALUES (:pid, :kat, :uraian, :vol, :sat, :hrg, :sub, :ket)
    ");
    $insAng->execute([
        ':pid'    => $idProgja,
        ':kat'    => $kategoriBiaya,
        ':uraian' => $uraian,
        ':vol'    => $volume,
        ':sat'    => $satuan,
        ':hrg'    => $hargaSatuan,
        ':sub'    => $subtotal,
        ':ket'    => $ketAnggaran !== '' ? $ketAnggaran : null,
    ]);

    $stSum = $pdo->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM progja_anggaran WHERE id_progja = :pid");
    $stSum->execute([':pid' => $idProgja]);
    $totalRabBaru = (int)$stSum->fetchColumn();
    $pdo->prepare("UPDATE program_kerja SET anggaran_biaya = :tot WHERE id_progja = :pid")
        ->execute([':tot' => $totalRabBaru > 0 ? $totalRabBaru : null, ':pid' => $idProgja]);

    set_flash('success', 'Item anggaran biaya berhasil ditambahkan (' . format_rupiah($subtotal) . ').');
    header('Location: detail.php?id=' . $idProgja . '#anggaran');
    exit;
}

// Handler: Hapus Item Rincian Anggaran Biaya (RAB)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_anggaran') {
    verify_csrf();
    $idAnggaran = (int)($_POST['id_anggaran'] ?? 0);
    if ($idAnggaran > 0) {
        $pdo->prepare("DELETE FROM progja_anggaran WHERE id_anggaran = :aid AND id_progja = :pid")
            ->execute([':aid' => $idAnggaran, ':pid' => $idProgja]);

        $stSum = $pdo->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM progja_anggaran WHERE id_progja = :pid");
        $stSum->execute([':pid' => $idProgja]);
        $totalRabBaru = (int)$stSum->fetchColumn();
        $pdo->prepare("UPDATE program_kerja SET anggaran_biaya = :tot WHERE id_progja = :pid")
            ->execute([':tot' => $totalRabBaru > 0 ? $totalRabBaru : null, ':pid' => $idProgja]);

        set_flash('success', 'Item anggaran biaya berhasil dihapus.');
    }
    header('Location: detail.php?id=' . $idProgja . '#anggaran');
    exit;
}

// Handler: Tambah Baris Rangkaian Kegiatan (Rundown Acara)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_rangkaian') {
    verify_csrf();
    $rkHari   = trim($_POST['hari_tanggal'] ?? '');
    $rkTempat = trim($_POST['tempat'] ?? '');
    $rkWaktu  = trim($_POST['waktu'] ?? '');
    $rkAcara  = trim($_POST['acara'] ?? '');
    $rkKet    = trim($_POST['keterangan_rangkaian'] ?? '');

    if ($rkAcara === '') {
        set_flash('danger', 'Kolom Acara pada Rangkaian Kegiatan wajib diisi.');
        header('Location: detail.php?id=' . $idProgja . '#rangkaian');
        exit;
    }

    $stMaxUrut = $pdo->prepare("SELECT COALESCE(MAX(urutan), 0) + 1 FROM progja_rangkaian_kegiatan WHERE id_progja = :pid");
    $stMaxUrut->execute([':pid' => $idProgja]);
    $nextUrut = (int)$stMaxUrut->fetchColumn();

    $insRk = $pdo->prepare("
        INSERT INTO progja_rangkaian_kegiatan (id_progja, hari_tanggal, tempat, waktu, acara, keterangan, urutan)
        VALUES (:pid, :hari, :tempat, :waktu, :acara, :ket, :urut)
    ");
    $insRk->execute([
        ':pid'    => $idProgja,
        ':hari'   => $rkHari,
        ':tempat' => $rkTempat,
        ':waktu'  => $rkWaktu,
        ':acara'  => $rkAcara,
        ':ket'    => $rkKet !== '' ? $rkKet : null,
        ':urut'   => $nextUrut,
    ]);

    set_flash('success', 'Agenda rangkaian kegiatan berhasil ditambahkan.');
    header('Location: detail.php?id=' . $idProgja . '#rangkaian');
    exit;
}

// Handler: Hapus Baris Rangkaian Kegiatan (Rundown Acara)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_rangkaian') {
    verify_csrf();
    $idRangkaian = (int)($_POST['id_rangkaian'] ?? 0);
    if ($idRangkaian > 0) {
        $pdo->prepare("DELETE FROM progja_rangkaian_kegiatan WHERE id_rangkaian = :rid AND id_progja = :pid")
            ->execute([':rid' => $idRangkaian, ':pid' => $idProgja]);
        set_flash('success', 'Agenda rangkaian kegiatan berhasil dihapus.');
    }
    header('Location: detail.php?id=' . $idProgja . '#rangkaian');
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

$pageTitle  = 'Detail ' . $pm['label'] . ': ' . $progja['nama_progja'];
$activeMenu = $pm['active_menu'];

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

// Ambil Susunan Kepanitiaan Program Kerja ini
$panitiaList = [];
$panitiaByAnggota = [];
try {
    $stPanList = $pdo->prepare("
        SELECT pk.id_panitia, pk.id_anggota, pk.jabatan_panitia, pk.urutan,
               a.kode_anggota, a.npm, a.nama_lengkap, a.angkatan, a.no_hp,
               d.nama_divisi, j.nama_jabatan AS jabatan_ukm
        FROM progja_kepanitiaan pk
        JOIN anggota a ON pk.id_anggota = a.id_anggota
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        WHERE pk.id_progja = :pid
        ORDER BY pk.urutan ASC, pk.jabatan_panitia ASC, a.nama_lengkap ASC
    ");
    $stPanList->execute([':pid' => $idProgja]);
    $panitiaList = $stPanList->fetchAll();
    foreach ($panitiaList as $panItem) {
        $panitiaByAnggota[(int)$panItem['id_anggota']] = $panItem['jabatan_panitia'];
    }
} catch (PDOException $e) {
    $panitiaList = [];
}

// Ambil Rincian Anggaran Biaya (RAB) Program Kerja ini, kelompokkan per kategori
$anggaranList = [];
$anggaranGrouped = [];
$totalRab = 0;
try {
    $stAngList = $pdo->prepare("SELECT * FROM progja_anggaran WHERE id_progja = :pid ORDER BY id_anggaran ASC");
    $stAngList->execute([':pid' => $idProgja]);
    $anggaranList = $stAngList->fetchAll();
    foreach ($anggaranList as $angRow) {
        $totalRab += (int)$angRow['subtotal'];
        $katKey = strtoupper(trim((string)($angRow['kategori_biaya'] ?? 'UMUM')));
        if ($katKey === '') {
            $katKey = 'UMUM';
        }
        $anggaranGrouped[$katKey][] = $angRow;
    }
} catch (PDOException $e) {
    $anggaranList = [];
    $anggaranGrouped = [];
}
$nominalAnggaranTampil = $totalRab > 0 ? $totalRab : (int)($progja['anggaran_biaya'] ?? 0);

// Ambil Rangkaian Kegiatan (Rundown Acara) Program Kerja ini
$rangkaianList = [];
try {
    $stRkList = $pdo->prepare("SELECT * FROM progja_rangkaian_kegiatan WHERE id_progja = :pid ORDER BY urutan ASC, id_rangkaian ASC");
    $stRkList->execute([':pid' => $idProgja]);
    $rangkaianList = $stRkList->fetchAll();
} catch (PDOException $e) {
    $rangkaianList = [];
}
$rkSpans = hitung_rowspan_rangkaian($rangkaianList);
$lastRkRow = !empty($rangkaianList) ? end($rangkaianList) : null;
$defaultRkHari   = ($lastRkRow && trim((string)$lastRkRow['hari_tanggal']) !== '')
    ? trim((string)$lastRkRow['hari_tanggal'])
    : (!empty($progja['tanggal_mulai']) ? format_tanggal($progja['tanggal_mulai'], true) : '');
$defaultRkTempat = ($lastRkRow && trim((string)$lastRkRow['tempat']) !== '')
    ? trim((string)$lastRkRow['tempat'])
    : trim((string)($progja['lokasi'] ?? ''));

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Header & Navigasi -->
<div class="page-header-bar">
    <div>
        <div style="font-size:12.5px;color:#94a3b8;margin-bottom:4px;display:flex;align-items:center;gap:6px;">
            <a href="index.php" style="color:#60a5fa;"><?= $pm['is_agenda'] ? 'Agenda UKM Olahraga' : 'Program Kerja Angkatan 2024' ?></a>
            <span>/</span>
            <span>Detail <?= e($pm['label']) ?></span>
        </div>
        <h2><?= e($progja['nama_progja']) ?></h2>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="#kepanitiaan" class="btn btn-outline" style="border-color:rgba(56,189,248,0.45);color:#38bdf8;">
            <i class="fa-solid fa-people-group"></i>
            <span>Kepanitiaan (<?= count($panitiaList) ?>)</span>
        </a>
        <a href="#anggaran" class="btn btn-outline" style="border-color:rgba(16,185,129,0.45);color:#34d399;">
            <i class="fa-solid fa-money-bill-wave"></i>
            <span>Anggaran / RAB</span>
        </a>
        <a href="#rangkaian" class="btn btn-outline" style="border-color:rgba(167,139,250,0.45);color:#c4b5fd;">
            <i class="fa-solid fa-list-check"></i>
            <span>Rangkaian Kegiatan (<?= count($rangkaianList) ?>)</span>
        </a>
        <?php if (!$pm['is_agenda']): ?>
            <a href="proposal_pengajuan.php?id=<?= $idProgja ?>" class="btn btn-primary">
                <i class="fa-solid fa-file-lines"></i>
                <span>Proposal Pengajuan</span>
            </a>
        <?php endif; ?>
        <?php if ($lpjSiapUnduh): ?>
            <a href="proposal_lpj.php?id=<?= $idProgja ?>" class="btn btn-success">
                <i class="fa-solid fa-file-circle-check"></i>
                <span>Unduh LPJ <?= $pm['is_agenda'] ? 'Agenda' : 'Progja' ?></span>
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
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Jumlah Sasaran Peserta</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-users" style="color:#38bdf8;font-size:13px;"></i>
                    <span><?= !empty($progja['sasaran_peserta']) ? e($progja['sasaran_peserta']) : 'Semua Anggota Aktif' ?></span>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Sumber Dana</div>
                <div style="font-weight:700;color:#f8fafc;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-wallet" style="color:#fbbf24;font-size:13px;"></i>
                    <span><?= !empty($progja['sumber_dana']) ? e($progja['sumber_dana']) : '-' ?></span>
                </div>
            </div>

            <div>
                <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Anggaran Biaya</div>
                <div style="font-weight:700;color:#34d399;font-size:14px;margin-top:4px;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-money-bill-wave" style="color:#34d399;font-size:13px;"></i>
                    <span><?= $nominalAnggaranTampil > 0 ? e(format_rupiah($nominalAnggaranTampil)) : '-' ?></span>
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

        <?php if (!empty($progja['tema'])): ?>
            <div style="background:rgba(56,189,248,0.1);border-left:4px solid #38bdf8;padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:14px;">
                <div style="font-size:12px;font-weight:700;color:#38bdf8;text-transform:uppercase;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-quote-left"></i>
                    <span>Tema Program Kerja</span>
                </div>
                <div style="color:#f8fafc;font-size:14px;font-style:italic;font-weight:600;margin-top:4px;">&ldquo;<?= e($progja['tema']) ?>&rdquo;</div>
            </div>
        <?php endif; ?>

        <?php if (!empty($progja['target_kegiatan'])): ?>
            <div style="background:rgba(15,23,42,0.65);border-left:4px solid #3b82f6;padding:12px 16px;border-radius:0 8px 8px 0;margin-bottom:14px;">
                <div style="font-size:12px;font-weight:700;color:#60a5fa;text-transform:uppercase;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-bullseye"></i>
                    <span>Target &amp; Tujuan Kegiatan</span>
                </div>
                <div style="color:#e2e8f0;font-size:13.5px;margin-top:4px;"><?= nl2br(e($progja['target_kegiatan'])) ?></div>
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
        <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?><?= $pm['is_agenda'] ? '&mode=agenda' : '' ?>" class="btn btn-primary" style="font-weight:600;">
            <i class="fa-solid fa-clipboard-check"></i>
            <span>Kelola Absensi <?= e($pm['label']) ?></span>
        </a>
    </div>
<?php else: ?>
    <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-circle-check" style="font-size:20px;"></i>
            <div>
                <strong><?= e($pm['label']) ?> Telah Selesai (Terlaksana):</strong>
                Seluruh rangkaian kegiatan telah tuntas. Rekapitulasi kontribusi anggota telah dikunci dan tercatat permanen.
            </div>
        </div>
        <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?><?= $pm['is_agenda'] ? '&mode=agenda' : '' ?>" class="btn btn-outline">
            Periksa Absensi
        </a>
    </div>
<?php endif; ?>

<!-- SUSUNAN KEPANITIAAN PROGRAM KERJA -->
<div id="kepanitiaan" class="card" style="margin-top:24px;margin-bottom:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-people-group" style="color:#38bdf8;"></i>
                <span>Susunan Kepanitiaan Program Kerja (<?= count($panitiaList) ?> Orang)</span>
            </h3>
            <p class="card-subtitle"><?= $pm['is_agenda'] ? 'Tambahkan anggota sebagai panitia pelaksana sejak tahap perencanaan; otomatis tercantum di LPJ Agenda.' : 'Tambahkan anggota sebagai panitia pelaksana sejak tahap perencanaan; otomatis tercantum di Proposal Pengajuan &amp; Proposal LPJ.' ?></p>
        </div>
        <span class="badge <?= count($panitiaList) > 0 ? 'badge-info' : 'badge-secondary' ?>">
            <?= count($panitiaList) > 0 ? count($panitiaList) . ' Panitia Terdaftar' : 'Belum Ada Panitia' ?>
        </span>
    </div>

    <div class="card-body">
        <form method="POST" action="detail.php?id=<?= $idProgja ?>" class="no-print" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:18px;margin-bottom:20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_panitia">

            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="cariAnggotaPanitia">Cari Cepat Anggota (Filter Nama / NPM / Divisi)</label>
                    <input type="text" id="cariAnggotaPanitia" class="form-control" placeholder="Ketik nama, NPM, atau divisi..." onkeyup="filterPanitiaSelect()">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="panitia_id_anggota">Pilih Anggota Panitia <span style="color:#e11d48;">*</span></label>
                    <select id="panitia_id_anggota" name="id_anggota" class="form-control" required>
                        <option value="">-- Pilih Anggota UKM Aktif --</option>
                        <?php foreach ($rekapAnggota as $agtOpt): ?>
                            <?php
                            $idAgtOpt = (int)$agtOpt['id_anggota'];
                            $sudahPan = isset($panitiaByAnggota[$idAgtOpt]);
                            $labelDivOpt = $agtOpt['nama_divisi'] ? $agtOpt['nama_divisi'] : 'Umum';
                            ?>
                            <option value="<?= $idAgtOpt ?>" data-search="<?= e(strtolower($agtOpt['nama_lengkap'] . ' ' . $agtOpt['npm'] . ' ' . $labelDivOpt)) ?>">
                                <?= e($agtOpt['nama_lengkap']) ?> (<?= e($agtOpt['npm'] ?: $agtOpt['kode_anggota']) ?> &bull; <?= e($labelDivOpt) ?>)<?= $sudahPan ? ' [Panitia: ' . e($panitiaByAnggota[$idAgtOpt]) . ']' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="jabatan_panitia">Jabatan / Sie Kepanitiaan <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="jabatan_panitia" name="jabatan_panitia" list="jabatanPanitiaList" class="form-control" required placeholder="Contoh: Ketua Pelaksana / Sie Acara">
                    <datalist id="jabatanPanitiaList">
                        <option value="Ketua Pelaksana">
                        <option value="Wakil Ketua Pelaksana">
                        <option value="Sekretaris Pelaksana">
                        <option value="Bendahara Pelaksana">
                        <option value="Koordinator Sie Acara">
                        <option value="Anggota Sie Acara">
                        <option value="Koordinator Sie Kesekretariatan">
                        <option value="Anggota Sie Kesekretariatan">
                        <option value="Koordinator Sie Perlengkapan">
                        <option value="Anggota Sie Perlengkapan">
                        <option value="Koordinator Sie Humas">
                        <option value="Anggota Sie Humas">
                        <option value="Koordinator Sie PDD / Dokumentasi">
                        <option value="Anggota Sie PDD / Dokumentasi">
                        <option value="Koordinator Sie Konsumsi">
                        <option value="Anggota Sie Konsumsi">
                        <option value="Koordinator Sie Keamanan &amp; P3K">
                        <option value="Anggota Sie Keamanan &amp; P3K">
                    </datalist>
                </div>
            </div>

            <div class="action-btns" style="margin-top:14px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>+ Tambahkan / Perbarui Panitia</span>
                </button>
            </div>
        </form>

        <?php if (empty($panitiaList)): ?>
            <div style="text-align:center;padding:24px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.25);border-radius:10px;">
                Belum ada anggota kepanitiaan yang ditetapkan. Gunakan form di atas untuk menyusun panitia pelaksana.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width:45px;">No</th>
                            <th>Jabatan Kepanitiaan</th>
                            <th>Nama Lengkap</th>
                            <th>NPM</th>
                            <th>Divisi &amp; Angkatan</th>
                            <th class="no-print" style="width:110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($panitiaList as $pIdx => $pan): ?>
                            <?php $isInti = ((int)$pan['urutan'] <= 4); ?>
                            <tr>
                                <td><?= $pIdx + 1 ?></td>
                                <td>
                                    <span class="badge <?= $isInti ? 'badge-primary' : 'badge-info' ?>">
                                        <?= e($pan['jabatan_panitia']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= e($pan['nama_lengkap']) ?></strong>
                                    <?php if (!empty($pan['jabatan_ukm'])): ?>
                                        <div style="font-size:11.5px;color:#94a3b8;"><?= e($pan['jabatan_ukm']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($pan['npm'] ?: '-') ?></td>
                                <td>
                                    <span><?= e($pan['nama_divisi'] ?: 'Umum') ?></span>
                                    <div style="font-size:11.5px;color:#94a3b8;">Angkatan <?= e((string)$pan['angkatan']) ?></div>
                                </td>
                                <td class="no-print">
                                    <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;" onsubmit="return confirm('Hapus <?= e(addslashes($pan['nama_lengkap'])) ?> dari kepanitiaan ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_panitia">
                                        <input type="hidden" name="id_panitia" value="<?= (int)$pan['id_panitia'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- RENCANA ANGGARAN BIAYA (RAB) PROGRAM KERJA -->
<div id="anggaran" class="card" style="margin-top:24px;margin-bottom:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-money-bill-wave" style="color:#34d399;"></i>
                <span>Rencana Anggaran Biaya (RAB) Program Kerja</span>
            </h3>
            <p class="card-subtitle"><?= $pm['is_agenda'] ? 'Rincian kebutuhan biaya per item; otomatis dijumlahkan dan dicetak dalam LPJ Agenda.' : 'Rincian kebutuhan biaya per item; otomatis dijumlahkan dan dicetak dalam Proposal Pengajuan &amp; Proposal LPJ.' ?></p>
        </div>
        <span class="badge <?= $nominalAnggaranTampil > 0 ? 'badge-success' : 'badge-secondary' ?>" style="font-size:12.5px;padding:6px 12px;">
            Total Anggaran: <?= $nominalAnggaranTampil > 0 ? e(format_rupiah($nominalAnggaranTampil)) : 'Rp 0' ?>
        </span>
    </div>

    <div class="card-body">
        <form method="POST" action="detail.php?id=<?= $idProgja ?>" class="no-print" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:18px;margin-bottom:20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_anggaran">

            <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap:14px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="kategori_biaya">Kategori / Nama Tabel <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="kategori_biaya" name="kategori_biaya" list="kategoriRabDetailList" class="form-control" value="PDD" required placeholder="Contoh: PDD / BELANJA SEWA" style="text-transform:uppercase;font-weight:700;color:#38bdf8;">
                    <datalist id="kategoriRabDetailList">
                        <?php foreach (array_unique(array_merge(['PDD', 'BELANJA SEWA', 'KESEKRETARIATAN', 'KONSUMSI', 'PERLENGKAPAN', 'ACARA', 'HUMAS', 'KEAMANAN & P3K'], array_keys($anggaranGrouped))) as $katOpt): ?>
                            <option value="<?= e($katOpt) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="uraian_kebutuhan">Keterangan / Nama Item <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="uraian_kebutuhan" name="uraian_kebutuhan" class="form-control" required placeholder="Contoh: Banner / Kamera / Isi Pena">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="rab_harga_satuan">Harga (Rp) <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="rab_harga_satuan" name="harga_satuan" class="form-control" required placeholder="Contoh: 85.000" oninput="updateRabPreview()">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="rab_volume">Volume <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="rab_volume" name="volume" class="form-control" value="1" placeholder="1 / 1/4 / 0, 5" required oninput="updateRabPreview()">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="rab_satuan">Satuan <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="rab_satuan" name="satuan" list="satuanRabList" class="form-control" value="Buah" required placeholder="Buah / Pcs / Paket">
                    <datalist id="satuanRabList">
                        <option value="Buah">
                        <option value="Paket">
                        <option value="Unit">
                        <option value="Pcs">
                        <option value="Kotak">
                        <option value="Orang">
                        <option value="Hari">
                        <option value="Set">
                        <option value="Lembar">
                        <option value="Rim">
                    </datalist>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="rab_keterangan">Catatan (Opsional)</label>
                    <input type="text" id="rab_keterangan" name="keterangan_anggaran" class="form-control" placeholder="Opsional">
                </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:14px;">
                <div style="font-size:13px;color:#cbd5e1;">
                    Perkiraan Subtotal Item: <strong id="rabSubtotalPreview" style="color:#34d399;">Rp 0</strong>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    <span>+ Tambah Item ke Tabel</span>
                </button>
            </div>
        </form>

        <?php if (empty($anggaranList)): ?>
            <div style="text-align:center;padding:24px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.25);border-radius:10px;">
                <?php if ($nominalAnggaranTampil > 0): ?>
                    Estimasi total anggaran tercatat sebesar <strong style="color:#34d399;"><?= e(format_rupiah($nominalAnggaranTampil)) ?></strong>. Tambahkan rincian item di atas bila ingin menampilkan tabel RAB detail per kategori di <?= $pm['is_agenda'] ? 'LPJ Agenda' : 'proposal' ?>.
                <?php else: ?>
                    Belum ada rincian item anggaran biaya. Gunakan form di atas untuk menambahkan kebutuhan biaya per kategori (misal PDD, BELANJA SEWA, KESEKRETARIATAN).
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($anggaranGrouped as $katTitle => $katItems): ?>
                <?php
                $katSubTotal = 0;
                foreach ($katItems as $ki) {
                    $katSubTotal += (int)$ki['subtotal'];
                }
                ?>
                <div style="background:rgba(11,19,38,0.55);border:1px solid rgba(148,163,184,0.2);border-radius:12px;overflow:hidden;margin-bottom:18px;">
                    <div style="background:rgba(37,99,235,0.16);border-bottom:1px solid rgba(59,130,246,0.3);padding:10px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <strong style="color:#ffffff;font-size:14px;letter-spacing:0.5px;">
                            <i class="fa-solid fa-folder-open" style="color:#38bdf8;margin-right:6px;"></i><?= e($katTitle) ?>
                        </strong>
                        <span class="badge badge-info"><?= count($katItems) ?> Item &bull; <?= e(format_rupiah($katSubTotal)) ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table" style="margin:0;">
                            <thead>
                                <tr>
                                    <th style="width:45px;">No</th>
                                    <th>Keterangan</th>
                                    <th>Harga</th>
                                    <th>Volume</th>
                                    <th>Satuan</th>
                                    <th>Total</th>
                                    <th class="no-print" style="width:100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($katItems as $aIdx => $ang): ?>
                                    <tr>
                                        <td><?= $aIdx + 1 ?></td>
                                        <td>
                                            <strong><?= e($ang['uraian_kebutuhan']) ?></strong>
                                            <?php if (!empty($ang['keterangan'])): ?>
                                                <div style="font-size:11.5px;color:#94a3b8;"><?= e($ang['keterangan']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(format_rupiah($ang['harga_satuan'])) ?></td>
                                        <td><?= e((string)$ang['volume']) ?></td>
                                        <td><?= e($ang['satuan']) ?></td>
                                        <td><strong style="color:#34d399;"><?= e(format_rupiah($ang['subtotal'])) ?></strong></td>
                                        <td class="no-print">
                                            <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;" onsubmit="return confirm('Hapus item <?= e(addslashes($ang['uraian_kebutuhan'])) ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_anggaran">
                                                <input type="hidden" name="id_anggaran" value="<?= (int)$ang['id_anggaran'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background:rgba(56,189,248,0.08) !important;">
                                    <th colspan="5" style="text-align:right;color:#e2e8f0;">TOTAL <?= e($katTitle) ?></th>
                                    <th colspan="2" style="color:#38bdf8;font-size:14px;"><?= e(format_rupiah($katSubTotal)) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>

            <div style="background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.35);border-radius:12px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <span style="font-weight:700;color:#ffffff;font-size:14px;">
                    <i class="fa-solid fa-calculator" style="color:#34d399;margin-right:6px;"></i>
                    TOTAL KESELURUHAN ANGGARAN BIAYA (<?= count($anggaranGrouped) ?> KATEGORI)
                </span>
                <strong style="font-family:'Poppins',sans-serif;font-size:18px;color:#34d399;"><?= e(format_rupiah($totalRab)) ?></strong>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- RANGKAIAN KEGIATAN (RUNDOWN ACARA) -->
<div id="rangkaian" class="card" style="margin-top:24px;margin-bottom:24px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-list-check" style="color:#c4b5fd;"></i>
                <span>Rangkaian Kegiatan (Rundown Acara)</span>
            </h3>
            <p class="card-subtitle">Jadwal detail per sesi &mdash; sel Hari/Tanggal, Tempat, dan Keterangan yang sama berurutan otomatis digabung seperti tabel <?= $pm['is_agenda'] ? 'dokumen LPJ' : 'proposal' ?>.</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;" class="no-print">
            <span class="badge badge-info"><?= count($rangkaianList) ?> Agenda</span>
            <a href="edit.php?id=<?= $idProgja ?>" class="btn btn-sm btn-outline">Edit Lengkap</a>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="detail.php?id=<?= $idProgja ?>" class="no-print" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:16px;margin-bottom:20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_rangkaian">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:12px;align-items:end;margin-bottom:12px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="rk_hari_tanggal">Hari / Tanggal</label>
                    <input type="text" id="rk_hari_tanggal" name="hari_tanggal" class="form-control" value="<?= e($defaultRkHari) ?>" placeholder="Sabtu, 28 Maret 2026">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="rk_tempat">Tempat</label>
                    <input type="text" id="rk_tempat" name="tempat" class="form-control" value="<?= e($defaultRkTempat) ?>" placeholder="Gedung Sakura">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="rk_waktu">Waktu</label>
                    <input type="text" id="rk_waktu" name="waktu" class="form-control" placeholder="07.30 - 08.00">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="rk_ket_input">Keterangan / Penanggung Jawab</label>
                    <input type="text" id="rk_ket_input" name="keterangan_rangkaian" class="form-control" placeholder="Panitia &amp; Peserta / Seluruh Peserta">
                </div>
            </div>
            <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin-bottom:0;flex:1;min-width:260px;">
                    <label for="rk_acara_input">Acara <span style="color:#e11d48;">*</span> <small style="color:#94a3b8;font-weight:400;">(Awali baris baru dengan <code>- </code> untuk membuat poin bullet)</small></label>
                    <textarea id="rk_acara_input" name="acara" class="form-control" rows="2" placeholder="Pembukaan&#10;- Menyanyikan lagu Indonesia Raya&#10;- Sambutan Pembina" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="height:42px;white-space:nowrap;">
                    <i class="fa-solid fa-plus"></i> Tambah Agenda
                </button>
            </div>
        </form>

        <?php if (empty($rangkaianList)): ?>
            <div style="text-align:center;padding:24px;color:#94a3b8;border:1px dashed rgba(148,163,184,0.25);border-radius:10px;">
                Belum ada rangkaian kegiatan yang tercatat. Gunakan form di atas untuk menambahkan jadwal acara.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="margin:0;border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:15%;border:1px solid rgba(148,163,184,0.22);">Hari/Tanggal</th>
                            <th style="width:14%;border:1px solid rgba(148,163,184,0.22);">Tempat</th>
                            <th style="width:14%;border:1px solid rgba(148,163,184,0.22);">Waktu</th>
                            <th style="width:39%;border:1px solid rgba(148,163,184,0.22);">Acara</th>
                            <th style="width:18%;border:1px solid rgba(148,163,184,0.22);">Keterangan</th>
                            <th class="no-print" style="width:90px;border:1px solid rgba(148,163,184,0.22);">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rangkaianList as $rkIdx => $rkRow): ?>
                            <?php $sp = $rkSpans[$rkIdx] ?? ['hari' => 1, 'tempat' => 1, 'ket' => 1]; ?>
                            <tr>
                                <?php if ($sp['hari'] > 0): ?>
                                    <td<?= $sp['hari'] > 1 ? ' rowspan="' . (int)$sp['hari'] . '"' : '' ?> style="vertical-align:middle;border:1px solid rgba(148,163,184,0.22);font-weight:600;color:#f8fafc;">
                                        <?= trim((string)$rkRow['hari_tanggal']) !== '' ? e($rkRow['hari_tanggal']) : '-' ?>
                                    </td>
                                <?php endif; ?>
                                <?php if ($sp['tempat'] > 0): ?>
                                    <td<?= $sp['tempat'] > 1 ? ' rowspan="' . (int)$sp['tempat'] . '"' : '' ?> style="vertical-align:middle;border:1px solid rgba(148,163,184,0.22);color:#e2e8f0;">
                                        <?= trim((string)$rkRow['tempat']) !== '' ? e($rkRow['tempat']) : '-' ?>
                                    </td>
                                <?php endif; ?>
                                <td style="vertical-align:top;border:1px solid rgba(148,163,184,0.22);white-space:nowrap;color:#38bdf8;font-weight:600;">
                                    <?= trim((string)$rkRow['waktu']) !== '' ? e($rkRow['waktu']) : '-' ?>
                                </td>
                                <td style="vertical-align:top;border:1px solid rgba(148,163,184,0.22);color:#f1f5f9;">
                                    <?= format_acara_rangkaian_html($rkRow['acara']) ?>
                                </td>
                                <?php if ($sp['ket'] > 0): ?>
                                    <td<?= $sp['ket'] > 1 ? ' rowspan="' . (int)$sp['ket'] . '"' : '' ?> style="vertical-align:middle;border:1px solid rgba(148,163,184,0.22);color:#cbd5e1;">
                                        <?= trim((string)($rkRow['keterangan'] ?? '')) !== '' ? e($rkRow['keterangan']) : '-' ?>
                                    </td>
                                <?php endif; ?>
                                <td class="no-print" style="vertical-align:middle;border:1px solid rgba(148,163,184,0.22);">
                                    <form method="POST" action="detail.php?id=<?= $idProgja ?>" style="margin:0;" onsubmit="return confirm('Hapus agenda rangkaian kegiatan ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_rangkaian">
                                        <input type="hidden" name="id_rangkaian" value="<?= (int)$rkRow['id_rangkaian'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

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
            <a href="<?= BASE_URL ?>/admin/absensi/proker.php?id_progja=<?= $idProgja ?><?= $pm['is_agenda'] ? '&mode=agenda' : '' ?>" class="btn btn-navy" style="font-size:12.5px;">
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
                                <?php if (!empty($panitiaByAnggota[(int)$m['id_anggota']])): ?>
                                    <div style="margin-bottom:4px;">
                                        <span class="badge badge-primary" style="font-size:10.5px;">Panitia: <?= e($panitiaByAnggota[(int)$m['id_anggota']]) ?></span>
                                    </div>
                                <?php endif; ?>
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
function parseVolumeJs(raw) {
    const s = String(raw || '').trim().replace(/\s+/g, ' ');
    if (!s) return 0;
    let m = s.match(/^(\d+(?:[.,]\d+)?)\s*(?:,|\s)\s*(\d+)\s*\/\s*(\d+)$/);
    if (m) {
        const whole = parseFloat(m[1].replace(',', '.')) || 0;
        const num = parseFloat(m[2]) || 0;
        const den = parseFloat(m[3]) || 0;
        return den > 0 ? (whole + (num / den)) : whole;
    }
    m = s.match(/^(\d+(?:\s*[.,]\s*\d+)?)\s*\/\s*(\d+(?:\s*[.,]\s*\d+)?)$/);
    if (m) {
        const num = parseFloat(m[1].replace(/\s+/g, '').replace(',', '.')) || 0;
        const den = parseFloat(m[2].replace(/\s+/g, '').replace(',', '.')) || 0;
        return den > 0 ? (num / den) : 0;
    }
    const norm = s.replace(/\s*([.,])\s*/g, '$1').replace(',', '.');
    if (/^\d+(?:\.\d+)?$/.test(norm)) {
        return Math.max(0, parseFloat(norm));
    }
    return 0;
}

function updateRabPreview() {
    const volEl = document.getElementById('rab_volume');
    const hrgEl = document.getElementById('rab_harga_satuan');
    const outEl = document.getElementById('rabSubtotalPreview');
    if (!volEl || !hrgEl || !outEl) return;
    const vol = parseVolumeJs(volEl.value || '0');
    const digits = (hrgEl.value || '').replace(/[^0-9]/g, '');
    const hrg = digits ? parseInt(digits, 10) : 0;
    const total = Math.round(vol * hrg);
    outEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function filterPanitiaSelect() {
    const searchEl = document.getElementById('cariAnggotaPanitia');
    const selectEl = document.getElementById('panitia_id_anggota');
    if (!searchEl || !selectEl) return;
    const kw = searchEl.value.toLowerCase().trim();
    const opts = selectEl.options;
    let firstMatch = -1;
    for (let i = 1; i < opts.length; i++) {
        const hay = opts[i].getAttribute('data-search') || opts[i].text.toLowerCase();
        const visible = (kw === '' || hay.indexOf(kw) !== -1);
        opts[i].hidden = !visible;
        opts[i].style.display = visible ? '' : 'none';
        if (visible && firstMatch === -1) {
            firstMatch = i;
        }
    }
    if (kw !== '' && firstMatch !== -1 && (selectEl.selectedIndex === 0 || opts[selectEl.selectedIndex].hidden)) {
        selectEl.selectedIndex = firstMatch;
    }
}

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
