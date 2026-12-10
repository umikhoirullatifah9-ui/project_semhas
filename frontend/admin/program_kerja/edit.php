<?php
/**
 * Edit Program Kerja Kepengurusan Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once BACKEND_PATH . '/helpers/progja_mode_helper.php';

$pm = resolve_progja_mode($PROKER_MODE ?? null);
$pageTitle  = 'Edit ' . $pm['label'];
$activeMenu = $pm['active_menu'];

$idProgja = (int)($_GET['id'] ?? 0);
if ($idProgja <= 0) {
    header('Location: index.php');
    exit;
}

$stmtP = $pdo->prepare("SELECT * FROM program_kerja WHERE id_progja = :id AND kategori = :kat");
$stmtP->execute([':id' => $idProgja, ':kat' => $pm['kategori']]);
$progja = $stmtP->fetch();

if (!$progja) {
    set_flash('danger', 'Data ' . $pm['label_lower'] . ' tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$totalAnggotaAktif = hitung_anggota_aktif_peserta($pdo);
$labelSemuaAktif   = 'Semua Anggota Aktif (' . $totalAnggotaAktif . ' orang)';

$existingSasaran = trim((string)($progja['sasaran_peserta'] ?? ''));
if ($existingSasaran === '' || stripos($existingSasaran, 'Semua Anggota Aktif') === 0) {
    $sasaranMode   = 'semua_aktif';
    $sasaranCustom = '';
} else {
    $sasaranMode   = 'custom';
    $sasaranCustom = $existingSasaran;
}

$errors = [];
$namaProgja      = $progja['nama_progja'];
$tema            = $progja['tema'] ?? '';
$kodeProgja      = $progja['kode_progja'];
$penanggungJawab = $progja['penanggung_jawab'];
$tanggalMulai    = $progja['tanggal_mulai'];
$tanggalSelesai  = $progja['tanggal_selesai'];
$lokasi          = $progja['lokasi'];
$sumberDana      = $progja['sumber_dana'] ?? '';
$targetKegiatan  = $progja['target_kegiatan'] ?? '';
$statusProgja    = $progja['status'];

// Muat rincian anggaran biaya (RAB) yang tersimpan dan kelompokkan per kategori
$rabSections = [];
try {
    $stRabLoad = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(kategori_biaya), ''), 'UMUM') AS kategori, uraian_kebutuhan AS uraian, harga_satuan AS harga, volume, satuan FROM progja_anggaran WHERE id_progja = :pid ORDER BY id_anggaran ASC");
    $stRabLoad->execute([':pid' => $idProgja]);
    foreach ($stRabLoad->fetchAll() as $rowRab) {
        $k = strtoupper(trim((string)$rowRab['kategori']));
        $rabSections[$k][] = [
            'uraian' => $rowRab['uraian'],
            'harga'  => (int)$rowRab['harga'],
            'volume' => (string)$rowRab['volume'],
            'satuan' => $rowRab['satuan'],
        ];
    }
} catch (PDOException $e) {
    $rabSections = [];
}
if (empty($rabSections)) {
    if ((int)($progja['anggaran_biaya'] ?? 0) > 0) {
        $rabSections = [
            'UMUM' => [
                ['uraian' => 'Kebutuhan Pelaksanaan Kegiatan', 'harga' => (int)$progja['anggaran_biaya'], 'volume' => 1, 'satuan' => 'Paket']
            ]
        ];
    } else {
        $rabSections = [
            'PDD' => [['uraian' => 'Banner', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
            'BELANJA SEWA' => [['uraian' => 'Kamera', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
            'KESEKRETARIATAN' => [['uraian' => 'Isi Pena', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
        ];
    }
}

// Muat rangkaian kegiatan (rundown acara) yang tersimpan dan kelompokkan berdasarkan Hari/Tanggal + Tempat
$rkGroups = [];
try {
    $stRkLoad = $pdo->prepare("SELECT hari_tanggal, tempat, waktu, acara, keterangan FROM progja_rangkaian_kegiatan WHERE id_progja = :pid ORDER BY urutan ASC, id_rangkaian ASC");
    $stRkLoad->execute([':pid' => $idProgja]);
    foreach ($stRkLoad->fetchAll() as $rowRk) {
        $h = trim((string)($rowRk['hari_tanggal'] ?? ''));
        $t = trim((string)($rowRk['tempat'] ?? ''));
        $lastIdx = count($rkGroups) - 1;
        if ($lastIdx < 0 || $rkGroups[$lastIdx]['hari'] !== $h || $rkGroups[$lastIdx]['tempat'] !== $t) {
            $rkGroups[] = ['hari' => $h, 'tempat' => $t, 'items' => []];
            $lastIdx = count($rkGroups) - 1;
        }
        $rkGroups[$lastIdx]['items'][] = [
            'waktu'      => trim((string)($rowRk['waktu'] ?? '')),
            'acara'      => (string)($rowRk['acara'] ?? ''),
            'keterangan' => trim((string)($rowRk['keterangan'] ?? '')),
        ];
    }
} catch (PDOException $e) {
    $rkGroups = [];
}
if (empty($rkGroups)) {
    $rkGroups = [
        [
            'hari'   => $tanggalMulai !== '' ? format_tanggal($tanggalMulai, true) : '',
            'tempat' => $lokasi,
            'items'  => [['waktu' => '', 'acara' => '', 'keterangan' => '']],
        ],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $namaProgja      = trim($_POST['nama_progja'] ?? '');
    $tema            = trim($_POST['tema'] ?? '');
    $kodeProgja      = strtoupper(trim($_POST['kode_progja'] ?? ''));
    $penanggungJawab = trim($_POST['penanggung_jawab'] ?? '');
    $sasaranMode     = ($_POST['sasaran_mode'] ?? 'semua_aktif') === 'custom' ? 'custom' : 'semua_aktif';
    $sasaranCustom   = trim($_POST['sasaran_peserta_custom'] ?? '');
    $sasaranPeserta  = $sasaranMode === 'custom' ? $sasaranCustom : $labelSemuaAktif;
    $tanggalMulai    = trim($_POST['tanggal_mulai'] ?? '');
    $tanggalSelesai  = trim($_POST['tanggal_selesai'] ?? '');
    $lokasi          = trim($_POST['lokasi'] ?? '');
    $sumberDana      = trim($_POST['sumber_dana'] ?? '');
    $targetKegiatan  = trim($_POST['target_kegiatan'] ?? '');
    $statusProgja    = trim($_POST['status'] ?? 'Belum Terlaksana');

    $postKat    = $_POST['rab_kategori'] ?? [];
    $postUraian = $_POST['rab_uraian'] ?? [];
    $postVol    = $_POST['rab_volume'] ?? [];
    $postSat    = $_POST['rab_satuan'] ?? [];
    $postHarga  = $_POST['rab_harga'] ?? [];
    $rabSections   = [];
    $rabValidRows  = [];
    $totalAnggaran = 0;

    if (is_array($postUraian)) {
        foreach ($postUraian as $idx => $uRaw) {
            $k = strtoupper(trim((string)($postKat[$idx] ?? 'UMUM')));
            if ($k === '') {
                $k = 'UMUM';
            }
            $u = trim((string)$uRaw);
            $v = trim((string)($postVol[$idx] ?? '1'));
            if ($v === '') {
                $v = '1';
            }
            $s = trim((string)($postSat[$idx] ?? 'Buah'));
            if ($s === '') {
                $s = 'Buah';
            }
            $h = parse_rupiah($postHarga[$idx] ?? '');
            if ($u === '' && $h === 0) {
                continue;
            }
            $rabSections[$k][] = ['uraian' => $u, 'harga' => $h, 'volume' => $v, 'satuan' => $s];
            if ($u === '' && $h > 0) {
                $errors[] = 'Keterangan / nama kebutuhan wajib diisi untuk setiap item yang memiliki harga.';
                continue;
            }
            $sub = (int)round(parse_volume_numeric($v) * $h);
            $totalAnggaran += $sub;
            $rabValidRows[] = [
                'kategori' => $k,
                'uraian'   => $u,
                'volume'   => $v,
                'satuan'   => $s,
                'harga'    => $h,
                'sub'      => $sub,
            ];
        }
    }
    if (empty($rabSections)) {
        $rabSections = [
            'PDD' => [['uraian' => 'Banner', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
            'BELANJA SEWA' => [['uraian' => 'Kamera', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
            'KESEKRETARIATAN' => [['uraian' => 'Isi Pena', 'harga' => 0, 'volume' => 1, 'satuan' => 'Buah']],
        ];
    }

    $postRkHari   = $_POST['rk_hari'] ?? [];
    $postRkTempat = $_POST['rk_tempat'] ?? [];
    $postRkWaktu  = $_POST['rk_waktu'] ?? [];
    $postRkAcara  = $_POST['rk_acara'] ?? [];
    $postRkKet    = $_POST['rk_keterangan'] ?? [];
    $rkGroups     = [];
    $rkValidRows  = [];

    if (is_array($postRkAcara)) {
        foreach ($postRkAcara as $rIdx => $rAcaraRaw) {
            $rHari   = trim((string)($postRkHari[$rIdx] ?? ''));
            $rTempat = trim((string)($postRkTempat[$rIdx] ?? ''));
            $rWaktu  = trim((string)($postRkWaktu[$rIdx] ?? ''));
            $rAcara  = trim((string)$rAcaraRaw);
            $rKet    = trim((string)($postRkKet[$rIdx] ?? ''));

            if ($rWaktu === '' && $rAcara === '' && $rKet === '') {
                continue;
            }
            if ($rAcara === '' && $rWaktu !== '') {
                $errors[] = 'Kolom Acara pada Rangkaian Kegiatan wajib diisi untuk setiap baris yang memiliki waktu.';
            }

            $lastIdx = count($rkGroups) - 1;
            if ($lastIdx < 0 || $rkGroups[$lastIdx]['hari'] !== $rHari || $rkGroups[$lastIdx]['tempat'] !== $rTempat) {
                $rkGroups[] = ['hari' => $rHari, 'tempat' => $rTempat, 'items' => []];
                $lastIdx = count($rkGroups) - 1;
            }
            $rkGroups[$lastIdx]['items'][] = [
                'waktu'      => $rWaktu,
                'acara'      => $rAcara,
                'keterangan' => $rKet,
            ];

            if ($rAcara !== '') {
                $rkValidRows[] = [
                    'hari'       => $rHari,
                    'tempat'     => $rTempat,
                    'waktu'      => $rWaktu,
                    'acara'      => $rAcara,
                    'keterangan' => $rKet,
                ];
            }
        }
    }
    if (empty($rkGroups)) {
        $rkGroups = [
            ['hari' => '', 'tempat' => '', 'items' => [['waktu' => '', 'acara' => '', 'keterangan' => '']]],
        ];
    }

    if ($namaProgja === '') {
        $errors[] = 'Nama program kerja wajib diisi.';
    }
    if ($kodeProgja === '') {
        $errors[] = 'Kode program kerja wajib diisi.';
    }
    if ($penanggungJawab === '') {
        $errors[] = 'Penanggung jawab kegiatan wajib diisi.';
    }
    if ($sasaranMode === 'custom' && $sasaranCustom === '') {
        $errors[] = 'Jumlah sasaran peserta custom wajib diisi.';
    }
    if ($tanggalMulai === '' || $tanggalSelesai === '') {
        $errors[] = 'Tanggal mulai dan selesai wajib ditentukan.';
    } elseif ($tanggalSelesai < $tanggalMulai) {
        $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
    }
    if ($lokasi === '') {
        $errors[] = 'Lokasi kegiatan wajib diisi.';
    }
    if ($sumberDana === '') {
        $errors[] = 'Sumber dana program kerja wajib diisi.';
    }

    // Cek duplikasi kode_progja selain ID ini
    $cekKode = $pdo->prepare("SELECT COUNT(*) FROM program_kerja WHERE kode_progja = :kd AND id_progja != :id");
    $cekKode->execute([':kd' => $kodeProgja, ':id' => $idProgja]);
    if ($cekKode->fetchColumn() > 0) {
        $errors[] = "Kode program kerja '{$kodeProgja}' sudah digunakan oleh kegiatan lain.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $statusKegiatanMap = [
                'Belum Terlaksana'  => 'Direncanakan',
                'Sedang Terlaksana' => 'Berlangsung',
                'Terlaksana'        => 'Selesai'
            ];
            $stKeg = $statusKegiatanMap[$statusProgja] ?? 'Direncanakan';

            // Update atau buat kegiatan pendamping
            $idKegiatan = (int)($progja['id_kegiatan'] ?? 0);
            if ($idKegiatan > 0) {
                $stmtKeg = $pdo->prepare("
                    UPDATE kegiatan
                    SET nama_kegiatan = :nama,
                        id_divisi     = NULL,
                        tanggal       = :tgl,
                        lokasi        = :lok,
                        deskripsi     = '',
                        status_kegiatan = :st
                    WHERE id_kegiatan = :id
                ");
                $stmtKeg->execute([
                    ':nama' => $namaProgja,
                    ':tgl'  => $tanggalMulai,
                    ':lok'  => $lokasi,
                    ':st'   => $stKeg,
                    ':id'   => $idKegiatan
                ]);
            } else {
                // Buat jika belum terhubung
                $stmtKeg = $pdo->prepare("
                    INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
                    VALUES (:kode, :nama, :jenis_keg, NULL, :tgl, '08:00:00', '17:00:00', :lok, '', :st)
                ");
                $stmtKeg->execute([
                    ':kode'      => 'KEG-' . $kodeProgja,
                    ':nama'      => $namaProgja,
                    ':jenis_keg' => $pm['jenis_keg'],
                    ':tgl'       => $tanggalMulai,
                    ':lok'       => $lokasi,
                    ':st'        => $stKeg
                ]);
                $idKegiatan = (int)$pdo->lastInsertId();
            }

            // Update Program Kerja
            $stmtUp = $pdo->prepare("
                UPDATE program_kerja
                SET kode_progja      = :kode,
                    nama_progja      = :nama,
                    tema             = :tema,
                    deskripsi        = '',
                    penanggung_jawab = :pj,
                    sasaran_peserta  = :sasaran,
                    id_divisi        = NULL,
                    tanggal_mulai    = :tm,
                    tanggal_selesai  = :ts,
                    lokasi           = :lok,
                    sumber_dana      = :dana,
                    anggaran_biaya   = :anggaran,
                    target_kegiatan  = :tgt,
                    keterangan       = '',
                    status           = :st,
                    id_kegiatan      = :id_keg
                WHERE id_progja = :id
            ");
            $stmtUp->execute([
                ':kode'     => $kodeProgja,
                ':nama'     => $namaProgja,
                ':tema'     => $tema !== '' ? $tema : null,
                ':pj'       => $penanggungJawab,
                ':sasaran'  => $sasaranPeserta,
                ':tm'       => $tanggalMulai,
                ':ts'       => $tanggalSelesai,
                ':lok'      => $lokasi,
                ':dana'     => $sumberDana,
                ':anggaran' => $totalAnggaran > 0 ? $totalAnggaran : null,
                ':tgt'      => $targetKegiatan,
                ':st'       => $statusProgja,
                ':id_keg'   => $idKegiatan,
                ':id'       => $idProgja
            ]);

            // Sinkronisasi ulang rincian item anggaran biaya (RAB) per kategori
            $pdo->prepare("DELETE FROM progja_anggaran WHERE id_progja = :pid")->execute([':pid' => $idProgja]);
            if (!empty($rabValidRows)) {
                $stmtRab = $pdo->prepare("
                    INSERT INTO progja_anggaran (id_progja, kategori_biaya, uraian_kebutuhan, volume, satuan, harga_satuan, subtotal, keterangan)
                    VALUES (:pid, :kat, :uraian, :vol, :sat, :hrg, :sub, NULL)
                ");
                foreach ($rabValidRows as $rr) {
                    if ($rr['harga'] <= 0 && $rr['uraian'] !== '') {
                        continue;
                    }
                    $stmtRab->execute([
                        ':pid'    => $idProgja,
                        ':kat'    => $rr['kategori'],
                        ':uraian' => $rr['uraian'],
                        ':vol'    => $rr['volume'],
                        ':sat'    => $rr['satuan'],
                        ':hrg'    => $rr['harga'],
                        ':sub'    => $rr['sub'],
                    ]);
                }
            }

            // Sinkronisasi ulang Rangkaian Kegiatan (Rundown Acara)
            $pdo->prepare("DELETE FROM progja_rangkaian_kegiatan WHERE id_progja = :pid")->execute([':pid' => $idProgja]);
            if (!empty($rkValidRows)) {
                $stmtRk = $pdo->prepare("
                    INSERT INTO progja_rangkaian_kegiatan (id_progja, hari_tanggal, tempat, waktu, acara, keterangan, urutan)
                    VALUES (:pid, :hari, :tempat, :waktu, :acara, :ket, :urut)
                ");
                foreach ($rkValidRows as $rIdx => $rkRow) {
                    $stmtRk->execute([
                        ':pid'    => $idProgja,
                        ':hari'   => $rkRow['hari'],
                        ':tempat' => $rkRow['tempat'],
                        ':waktu'  => $rkRow['waktu'],
                        ':acara'  => $rkRow['acara'],
                        ':ket'    => $rkRow['keterangan'] !== '' ? $rkRow['keterangan'] : null,
                        ':urut'   => $rIdx + 1,
                    ]);
                }
            }

            $pdo->commit();
            set_flash('success', $pm['label'] . " '{$namaProgja}' berhasil diperbarui.");
            header('Location: detail.php?id=' . $idProgja);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memperbarui program kerja: ' . $e->getMessage();
        }
    }
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Edit <?= e($pm['label']) ?></h2>
        <p>Perbarui informasi rencana atau pelaksanaan <?= e($pm['label_lower']) ?> UKM Olahraga.</p>
    </div>
    <div class="action-btns">
        <a href="detail.php?id=<?= $idProgja ?>" class="btn btn-outline">&larr; Kembali ke Detail</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <ul style="margin:0;padding-left:20px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Edit <?= e($pm['label']) ?>: <?= e($progja['nama_progja']) ?></h3>
    </div>
    <div class="card-body">
        <form method="POST" action="edit.php?id=<?= $idProgja ?>">
            <?= csrf_field() ?>

            <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:18px;">
                <div class="form-group">
                    <label for="kode_progja">Kode <?= e($pm['label']) ?> <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="kode_progja" name="kode_progja" class="form-control" value="<?= e($kodeProgja) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_progja">Nama <?= e($pm['label']) ?> <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="nama_progja" name="nama_progja" class="form-control" value="<?= e($namaProgja) ?>" required>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="tema">Tema Kegiatan</label>
                    <input type="text" id="tema" name="tema" class="form-control" value="<?= e($tema) ?>" placeholder="Contoh: Membangun Solidaritas dan Sportivitas Menuju UKM Olahraga Berprestasi">
                    <small style="color:#94a3b8;font-size:11.5px;display:block;margin-top:4px;">Opsional — tema resmi kegiatan yang akan tercantum pada <?= $pm['is_agenda'] ? 'daftar agenda dan LPJ Agenda' : 'daftar proker, proposal pengajuan, dan LPJ' ?>.</small>
                </div>

                <div class="form-group">
                    <label for="penanggung_jawab">Penanggung Jawab (PJ) <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="penanggung_jawab" name="penanggung_jawab" class="form-control" value="<?= e($penanggungJawab) ?>" required>
                </div>

                <div class="form-group">
                    <label for="sasaran_mode">Jumlah Sasaran Peserta <span style="color:#e11d48;">*</span></label>
                    <select id="sasaran_mode" name="sasaran_mode" class="form-control" onchange="toggleSasaranCustom()">
                        <option value="semua_aktif" <?= $sasaranMode === 'semua_aktif' ? 'selected' : '' ?>>
                            <?= e($labelSemuaAktif) ?>
                        </option>
                        <option value="custom" <?= $sasaranMode === 'custom' ? 'selected' : '' ?>>
                            Custom (Ketik Sendiri)
                        </option>
                    </select>
                    <div id="sasaranCustomWrap" style="margin-top:8px;display:<?= $sasaranMode === 'custom' ? 'block' : 'none' ?>;">
                        <input
                            type="text"
                            id="sasaran_peserta_custom"
                            name="sasaran_peserta_custom"
                            class="form-control"
                            value="<?= e($sasaranCustom) ?>"
                            placeholder="Contoh: 150 orang / Pengurus &amp; Delegasi UKM"
                            <?= $sasaranMode === 'custom' ? 'required' : '' ?>
                        >
                    </div>
                    <small style="color:#94a3b8;font-size:11.5px;display:block;margin-top:4px;">Pilih seluruh anggota aktif atau ketik target jumlah/kelompok peserta secara custom.</small>
                </div>

                <div class="form-group">
                    <label for="tanggal_mulai">Tanggal Mulai <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="<?= e($tanggalMulai) ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_selesai">Tanggal Selesai <span style="color:#e11d48;">*</span></label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="<?= e($tanggalSelesai) ?>" required>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Kegiatan <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="<?= e($lokasi) ?>" required>
                </div>

                <div class="form-group">
                    <label for="sumber_dana">Sumber Dana <span style="color:#e11d48;">*</span></label>
                    <input type="text" id="sumber_dana" name="sumber_dana" list="sumberDanaOptions" class="form-control" value="<?= e($sumberDana) ?>" required placeholder="Contoh: Kas UKM Olahraga / Dana Kemahasiswaan Polinela">
                    <datalist id="sumberDanaOptions">
                        <option value="Kas UKM Olahraga">
                        <option value="Dana Kemahasiswaan / DIPA Polinela">
                        <option value="Kas UKM Olahraga &amp; Iuran Peserta">
                        <option value="Iuran Peserta / Kontribusi Anggota">
                        <option value="Sponsor &amp; Donatur">
                    </datalist>
                </div>

                <!-- Builder Rincian Anggaran Biaya Multi-Tabel Kategori + Total Keseluruhan -->
                <div class="form-group" style="grid-column: 1 / -1;">
                    <style>
                        .rab-builder-box {
                            background: rgba(15, 23, 42, 0.58);
                            border: 1px solid rgba(56, 189, 248, 0.25);
                            border-radius: 12px;
                            padding: 16px;
                        }
                        .rab-builder-head {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 10px;
                            margin-bottom: 14px;
                        }
                        .rab-section-card {
                            background: rgba(11, 19, 38, 0.65);
                            border: 1px solid rgba(148, 163, 184, 0.22);
                            border-radius: 12px;
                            padding: 14px;
                            margin-bottom: 14px;
                        }
                        .rab-section-head {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 10px;
                            padding-bottom: 10px;
                            margin-bottom: 10px;
                            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                        }
                        .rab-section-title-wrap {
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            flex: 1;
                            min-width: 200px;
                        }
                        .rab-kat-input {
                            max-width: 280px;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: 0.4px;
                            color: #38bdf8 !important;
                            height: 38px !important;
                        }
                        .rab-row-header {
                            display: grid;
                            grid-template-columns: 2.1fr 1.25fr 96px 100px 130px 40px;
                            gap: 8px;
                            padding: 0 4px 6px;
                            font-size: 11px;
                            font-weight: 700;
                            color: #94a3b8;
                            text-transform: uppercase;
                        }
                        .rab-row-grid {
                            display: grid;
                            grid-template-columns: 2.1fr 1.25fr 96px 100px 130px 40px;
                            gap: 8px;
                            align-items: center;
                            margin-bottom: 8px;
                        }
                        .rab-sub-cell {
                            font-size: 13px;
                            font-weight: 700;
                            color: #34d399;
                            text-align: right;
                            padding: 0 6px;
                            white-space: nowrap;
                        }
                        .rab-del-btn {
                            width: 38px;
                            height: 40px;
                            padding: 0;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            border-radius: 8px;
                        }
                        .rab-section-footer {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 8px;
                            margin-top: 8px;
                            padding-top: 10px;
                            border-top: 1px dashed rgba(255, 255, 255, 0.12);
                            font-size: 13px;
                            font-weight: 700;
                            color: #e2e8f0;
                        }
                        .rab-total-bar {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 10px;
                            margin-top: 14px;
                            padding: 13px 16px;
                            border-radius: 10px;
                            background: rgba(16, 185, 129, 0.14);
                            border: 1px solid rgba(16, 185, 129, 0.35);
                        }
                        @media (max-width: 768px) {
                            .rab-row-header {
                                display: none;
                            }
                            .rab-row-grid {
                                grid-template-columns: 1fr 1fr;
                                background: rgba(15, 23, 42, 0.72);
                                border: 1px solid rgba(255, 255, 255, 0.08);
                                border-radius: 10px;
                                padding: 10px;
                            }
                            .rab-col-uraian,
                            .rab-col-harga {
                                grid-column: 1 / -1;
                            }
                            .rab-sub-cell {
                                text-align: left;
                                padding-left: 2px;
                            }
                            .rab-del-btn {
                                justify-self: end;
                            }
                        }
                        .rk-group-card {
                            background: rgba(15, 23, 42, 0.78);
                            border: 1px solid rgba(56, 189, 248, 0.25);
                            border-radius: 10px;
                            padding: 12px 14px;
                            margin-bottom: 12px;
                        }
                        .rk-group-head {
                            display: grid;
                            grid-template-columns: 1fr 1fr auto;
                            gap: 10px;
                            align-items: end;
                            padding-bottom: 10px;
                            margin-bottom: 10px;
                            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                        }
                        .rk-row-header {
                            display: grid;
                            grid-template-columns: 150px 1fr 200px 40px;
                            gap: 8px;
                            padding: 0 4px 6px;
                            font-size: 11px;
                            font-weight: 700;
                            color: #94a3b8;
                            text-transform: uppercase;
                        }
                        .rk-row-grid {
                            display: grid;
                            grid-template-columns: 150px 1fr 200px 40px;
                            gap: 8px;
                            align-items: start;
                            margin-bottom: 8px;
                        }
                        @media (max-width: 768px) {
                            .rk-group-head {
                                grid-template-columns: 1fr;
                            }
                            .rk-row-header {
                                display: none;
                            }
                            .rk-row-grid {
                                grid-template-columns: 1fr;
                                background: rgba(15, 23, 42, 0.72);
                                border: 1px solid rgba(255, 255, 255, 0.08);
                                border-radius: 10px;
                                padding: 10px;
                            }
                        }
                    </style>

                    <div class="rab-builder-box">
                        <div class="rab-builder-head">
                            <div>
                                <label style="margin:0;color:#f8fafc;font-size:13.5px;">Rincian Anggaran Biaya per Tabel Kategori (PDD, Belanja Sewa, dll.)</label>
                                <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Isi kebutuhan biaya di tiap tabel kategori &mdash; otomatis menghitung Total per Kategori dan Total Keseluruhan di <?= $pm['is_agenda'] ? 'LPJ Agenda' : 'Proposal' ?>.</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary" onclick="addRabCategory()">
                                <i class="fa-solid fa-table"></i> + Tambah Tabel Kategori
                            </button>
                        </div>

                        <div id="rabSectionsContainer">
                            <?php foreach ($rabSections as $katNama => $items): ?>
                                <?php $secTot = 0; ?>
                                <div class="rab-section-card">
                                    <div class="rab-section-head">
                                        <div class="rab-section-title-wrap">
                                            <span style="font-size:11.5px;color:#94a3b8;font-weight:700;white-space:nowrap;">NAMA TABEL:</span>
                                            <input type="text" class="form-control rab-kat-input" list="rabKategoriSuggestions" value="<?= e($katNama) ?>" placeholder="Contoh: PDD / BELANJA SEWA" oninput="syncSectionKategori(this)">
                                        </div>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <button type="button" class="btn btn-sm btn-outline" onclick="addRabRowToSection(this)">
                                                <i class="fa-solid fa-plus"></i> Tambah Item
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="removeRabSection(this)" title="Hapus Tabel Kategori">
                                                <i class="fa-solid fa-trash"></i> Hapus Tabel
                                            </button>
                                        </div>
                                    </div>

                                    <div class="rab-row-header">
                                        <div>Keterangan</div>
                                        <div>Harga (Rp)</div>
                                        <div>Volume</div>
                                        <div>Satuan</div>
                                        <div style="text-align:right;">Total</div>
                                        <div></div>
                                    </div>

                                    <div class="rab-section-rows">
                                        <?php foreach ($items as $rr): ?>
                                            <?php
                                            $rSub = (int)round(parse_volume_numeric($rr['volume']) * (int)$rr['harga']);
                                            $secTot += $rSub;
                                            ?>
                                            <div class="rab-row-grid">
                                                <input type="hidden" name="rab_kategori[]" class="rab-kat-hidden" value="<?= e($katNama) ?>">
                                                <div class="rab-col-uraian">
                                                    <input type="text" name="rab_uraian[]" list="rabUraianSuggestions" class="form-control" value="<?= e($rr['uraian']) ?>" placeholder="Misal: Banner / Sertif / Kamera">
                                                </div>
                                                <div class="rab-col-harga">
                                                    <input type="text" name="rab_harga[]" class="form-control rab-harga" value="<?= (int)$rr['harga'] > 0 ? number_format((int)$rr['harga'], 0, ',', '.') : '' ?>" placeholder="Harga Rp (misal: 85.000)" oninput="recalcRabTotals()">
                                                </div>
                                                <div>
                                                    <input type="text" name="rab_volume[]" class="form-control rab-vol" value="<?= e((string)$rr['volume']) ?>" oninput="recalcRabTotals()" placeholder="1 / 1/4" title="Volume (bisa koma spasi atau /)">
                                                </div>
                                                <div>
                                                    <input type="text" name="rab_satuan[]" list="rabSatuanSuggestions" class="form-control" value="<?= e($rr['satuan']) ?>" placeholder="Buah">
                                                </div>
                                                <div class="rab-sub-cell rab-row-sub"><?= format_rupiah($rSub) ?></div>
                                                <button type="button" class="btn btn-sm btn-danger rab-del-btn" onclick="removeRabRow(this)" title="Hapus Item">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="rab-section-footer">
                                        <span>TOTAL <span class="rab-sec-label"><?= e($katNama) ?></span></span>
                                        <span class="rab-sec-total" style="color:#38bdf8;font-size:15px;"><?= format_rupiah($secTot) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <datalist id="rabKategoriSuggestions">
                            <option value="PDD">
                            <option value="BELANJA SEWA">
                            <option value="KESEKRETARIATAN">
                            <option value="KONSUMSI">
                            <option value="PERLENGKAPAN">
                            <option value="ACARA">
                            <option value="HUMAS">
                            <option value="KEAMANAN &amp; P3K">
                        </datalist>
                        <datalist id="rabUraianSuggestions">
                            <option value="Banner">
                            <option value="Sertif">
                            <option value="Bingkai">
                            <option value="Kamera">
                            <option value="Sound Sistem">
                            <option value="Isi Pena">
                            <option value="Kertas A4">
                            <option value="Konsumsi Panitia">
                            <option value="Air Mineral">
                        </datalist>
                        <datalist id="rabSatuanSuggestions">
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

                        <div class="rab-total-bar">
                            <div style="font-size:13.5px;font-weight:700;color:#f8fafc;">
                                <i class="fa-solid fa-calculator" style="color:#34d399;"></i>
                                <span>TOTAL KESELURUHAN ANGGARAN BIAYA</span>
                            </div>
                            <div id="rabGrandTotal" style="font-family:'Poppins',sans-serif;font-size:18.5px;font-weight:800;color:#34d399;">
                                Rp 0
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RANGKAIAN KEGIATAN (RUNDOWN ACARA) -->
                <div class="form-group" style="grid-column: 1 / -1;">
                    <div class="rab-builder-box">
                        <div class="rab-builder-head">
                            <div>
                                <label style="margin:0;color:#f8fafc;font-size:13.5px;">Rangkaian Kegiatan (Rundown Acara)</label>
                                <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Susun tabel jadwal Hari/Tanggal, Tempat, Waktu, Acara, dan Keterangan. Awali baris baru dengan <code>- </code> di kolom Acara untuk membuat poin bullet di <?= $pm['is_agenda'] ? 'LPJ Agenda' : 'Proposal' ?>.</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary" onclick="addRkGroup()">
                                <i class="fa-solid fa-calendar-plus"></i> + Tambah Hari / Tempat
                            </button>
                        </div>

                        <div id="rkGroupsContainer">
                            <?php foreach ($rkGroups as $rkGrp): ?>
                                <div class="rk-group-card">
                                    <div class="rk-group-head">
                                        <div>
                                            <label style="font-size:11px;color:#94a3b8;font-weight:700;display:block;margin-bottom:4px;">HARI / TANGGAL</label>
                                            <input type="text" class="form-control rk-hari-input" value="<?= e($rkGrp['hari']) ?>" placeholder="Contoh: Sabtu, 28 Maret 2026" oninput="syncRkGroupHeader(this)">
                                        </div>
                                        <div>
                                            <label style="font-size:11px;color:#94a3b8;font-weight:700;display:block;margin-bottom:4px;">TEMPAT</label>
                                            <input type="text" class="form-control rk-tempat-input" value="<?= e($rkGrp['tempat']) ?>" placeholder="Contoh: Gedung Sakura" oninput="syncRkGroupHeader(this)">
                                        </div>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <button type="button" class="btn btn-sm btn-outline" onclick="addRkRow(this)">
                                                <i class="fa-solid fa-plus"></i> Tambah Acara
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="removeRkGroup(this)" title="Hapus Sesi Hari/Tempat">
                                                <i class="fa-solid fa-trash"></i> Hapus Sesi
                                            </button>
                                        </div>
                                    </div>

                                    <div class="rk-row-header">
                                        <div>Waktu</div>
                                        <div>Acara (Enter / &quot;- &quot; untuk bullet)</div>
                                        <div>Keterangan</div>
                                        <div></div>
                                    </div>

                                    <div class="rk-section-rows">
                                        <?php foreach ($rkGrp['items'] as $rkIt): ?>
                                            <div class="rk-row-grid">
                                                <input type="hidden" name="rk_hari[]" class="rk-hari-hidden" value="<?= e($rkGrp['hari']) ?>">
                                                <input type="hidden" name="rk_tempat[]" class="rk-tempat-hidden" value="<?= e($rkGrp['tempat']) ?>">
                                                <div>
                                                    <input type="text" name="rk_waktu[]" class="form-control" value="<?= e($rkIt['waktu']) ?>" placeholder="07.30 - 08.00">
                                                </div>
                                                <div>
                                                    <textarea name="rk_acara[]" class="form-control" rows="2" placeholder="Pembukaan&#10;- Menyanyikan lagu Indonesia Raya&#10;- Sambutan Pembina"><?= e($rkIt['acara']) ?></textarea>
                                                </div>
                                                <div>
                                                    <input type="text" name="rk_keterangan[]" class="form-control" value="<?= e($rkIt['keterangan']) ?>" placeholder="Panitia &amp; Peserta">
                                                </div>
                                                <button type="button" class="btn btn-sm btn-danger rab-del-btn" onclick="removeRkRow(this)" title="Hapus Baris Acara">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="target_kegiatan">Target atau Tujuan Kegiatan</label>
                    <textarea id="target_kegiatan" name="target_kegiatan" rows="2" class="form-control"><?= e($targetKegiatan) ?></textarea>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="status">Status <?= e($pm['label']) ?> <span style="color:#e11d48;">*</span></label>
                    <select id="status" name="status" class="form-control" style="max-width:320px;">
                        <option value="Belum Terlaksana" <?= $statusProgja === 'Belum Terlaksana' ? 'selected' : '' ?>>Belum Terlaksana</option>
                        <option value="Sedang Terlaksana" <?= $statusProgja === 'Sedang Terlaksana' ? 'selected' : '' ?>>Sedang Terlaksana (Buka Absensi)</option>
                        <option value="Terlaksana" <?= $statusProgja === 'Terlaksana' ? 'selected' : '' ?>>Terlaksana (Selesai)</option>
                    </select>
                </div>
            </div>

            <div class="form-actions" style="margin-top:24px;display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:600;">
                    Simpan Perubahan
                </button>
                <a href="detail.php?id=<?= $idProgja ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSasaranCustom() {
    const modeEl = document.getElementById('sasaran_mode');
    const wrapEl = document.getElementById('sasaranCustomWrap');
    const inputEl = document.getElementById('sasaran_peserta_custom');
    if (!modeEl || !wrapEl || !inputEl) return;
    const isCustom = modeEl.value === 'custom';
    wrapEl.style.display = isCustom ? 'block' : 'none';
    inputEl.required = isCustom;
    if (isCustom && inputEl.value.trim() === '') {
        inputEl.focus();
    }
}
document.addEventListener('DOMContentLoaded', function () {
    toggleSasaranCustom();
    recalcRabTotals();
});

function formatRpJs(num) {
    return 'Rp ' + (num || 0).toLocaleString('id-ID');
}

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

function buildRabRowElement(katVal) {
    const row = document.createElement('div');
    row.className = 'rab-row-grid';
    row.innerHTML =
        '<input type="hidden" name="rab_kategori[]" class="rab-kat-hidden" value="">' +
        '<div class="rab-col-uraian"><input type="text" name="rab_uraian[]" list="rabUraianSuggestions" class="form-control" placeholder="Misal: Banner / Sertif / Kamera"></div>' +
        '<div class="rab-col-harga"><input type="text" name="rab_harga[]" class="form-control rab-harga" placeholder="Harga Rp (misal: 85.000)" oninput="recalcRabTotals()"></div>' +
        '<div><input type="text" name="rab_volume[]" class="form-control rab-vol" value="1" oninput="recalcRabTotals()" placeholder="1 / 1/4" title="Volume (bisa koma spasi atau /)"></div>' +
        '<div><input type="text" name="rab_satuan[]" list="rabSatuanSuggestions" class="form-control" value="Buah" placeholder="Buah"></div>' +
        '<div class="rab-sub-cell rab-row-sub">Rp 0</div>' +
        '<button type="button" class="btn btn-sm btn-danger rab-del-btn" onclick="removeRabRow(this)" title="Hapus Item"><i class="fa-solid fa-trash"></i></button>';
    row.querySelector('.rab-kat-hidden').value = katVal || 'UMUM';
    return row;
}

function syncSectionKategori(inputEl) {
    const card = inputEl.closest('.rab-section-card');
    if (!card) return;
    const val = (inputEl.value || '').trim().toUpperCase() || 'UMUM';
    const lbl = card.querySelector('.rab-sec-label');
    if (lbl) lbl.textContent = val;
    card.querySelectorAll('.rab-kat-hidden').forEach(function (h) {
        h.value = val;
    });
}

function recalcRabTotals() {
    const cards = document.querySelectorAll('#rabSectionsContainer .rab-section-card');
    let grand = 0;
    cards.forEach(function (card) {
        let secTotal = 0;
        const katInput = card.querySelector('.rab-kat-input');
        const katVal = ((katInput && katInput.value) || 'UMUM').trim().toUpperCase() || 'UMUM';
        card.querySelectorAll('.rab-row-grid').forEach(function (row) {
            const katHidden = row.querySelector('.rab-kat-hidden');
            if (katHidden) katHidden.value = katVal;
            const volEl = row.querySelector('.rab-vol');
            const hrgEl = row.querySelector('.rab-harga');
            const subEl = row.querySelector('.rab-row-sub');
            const vol = parseVolumeJs(volEl ? volEl.value : '1');
            const digits = ((hrgEl && hrgEl.value) || '').replace(/[^0-9]/g, '');
            const hrg = digits ? parseInt(digits, 10) : 0;
            const sub = Math.round(vol * hrg);
            secTotal += sub;
            if (subEl) subEl.textContent = formatRpJs(sub);
        });
        const secTotEl = card.querySelector('.rab-sec-total');
        if (secTotEl) secTotEl.textContent = formatRpJs(secTotal);
        grand += secTotal;
    });
    const totalEl = document.getElementById('rabGrandTotal');
    if (totalEl) totalEl.textContent = formatRpJs(grand);
}

function addRabRowToSection(btn) {
    const card = btn.closest('.rab-section-card');
    if (!card) return;
    const katInput = card.querySelector('.rab-kat-input');
    const katVal = ((katInput && katInput.value) || 'UMUM').trim().toUpperCase() || 'UMUM';
    const rowsWrap = card.querySelector('.rab-section-rows');
    const row = buildRabRowElement(katVal);
    rowsWrap.appendChild(row);
    recalcRabTotals();
    row.querySelector('input[name="rab_uraian[]"]').focus();
}

function addRabCategory(defaultKat) {
    const container = document.getElementById('rabSectionsContainer');
    if (!container) return;
    const katVal = (defaultKat || 'KATEGORI BARU').toUpperCase();
    const card = document.createElement('div');
    card.className = 'rab-section-card';
    card.innerHTML =
        '<div class="rab-section-head">' +
            '<div class="rab-section-title-wrap">' +
                '<span style="font-size:11.5px;color:#94a3b8;font-weight:700;white-space:nowrap;">NAMA TABEL:</span>' +
                '<input type="text" class="form-control rab-kat-input" list="rabKategoriSuggestions" placeholder="Contoh: KONSUMSI / PERLENGKAPAN" oninput="syncSectionKategori(this)">' +
            '</div>' +
            '<div style="display:flex;gap:8px;flex-wrap:wrap;">' +
                '<button type="button" class="btn btn-sm btn-outline" onclick="addRabRowToSection(this)"><i class="fa-solid fa-plus"></i> Tambah Item</button>' +
                '<button type="button" class="btn btn-sm btn-danger" onclick="removeRabSection(this)" title="Hapus Tabel Kategori"><i class="fa-solid fa-trash"></i> Hapus Tabel</button>' +
            '</div>' +
        '</div>' +
        '<div class="rab-row-header"><div>Keterangan</div><div>Harga (Rp)</div><div>Volume</div><div>Satuan</div><div style="text-align:right;">Total</div><div></div></div>' +
        '<div class="rab-section-rows"></div>' +
        '<div class="rab-section-footer"><span>TOTAL <span class="rab-sec-label"></span></span><span class="rab-sec-total" style="color:#38bdf8;font-size:15px;">Rp 0</span></div>';
    const katInput = card.querySelector('.rab-kat-input');
    katInput.value = katVal;
    card.querySelector('.rab-sec-label').textContent = katVal;
    card.querySelector('.rab-section-rows').appendChild(buildRabRowElement(katVal));
    container.appendChild(card);
    recalcRabTotals();
    katInput.focus();
    katInput.select();
}

function removeRabRow(btn) {
    const card = btn.closest('.rab-section-card');
    const row = btn.closest('.rab-row-grid');
    if (!card || !row) return;
    const rowsWrap = card.querySelector('.rab-section-rows');
    if (rowsWrap.querySelectorAll('.rab-row-grid').length <= 1) {
        row.querySelector('input[name="rab_uraian[]"]').value = '';
        row.querySelector('input[name="rab_harga[]"]').value = '';
        row.querySelector('input[name="rab_volume[]"]').value = '1';
        row.querySelector('input[name="rab_satuan[]"]').value = 'Buah';
    } else {
        row.remove();
    }
    recalcRabTotals();
}

function removeRabSection(btn) {
    const container = document.getElementById('rabSectionsContainer');
    const card = btn.closest('.rab-section-card');
    if (!container || !card) return;
    if (container.querySelectorAll('.rab-section-card').length <= 1) {
        const rowsWrap = card.querySelector('.rab-section-rows');
        while (rowsWrap.children.length > 1) rowsWrap.lastElementChild.remove();
        const first = rowsWrap.querySelector('.rab-row-grid');
        if (first) {
            first.querySelector('input[name="rab_uraian[]"]').value = '';
            first.querySelector('input[name="rab_harga[]"]').value = '';
            first.querySelector('input[name="rab_volume[]"]').value = '1';
            first.querySelector('input[name="rab_satuan[]"]').value = 'Buah';
        }
    } else {
        card.remove();
    }
    recalcRabTotals();
}

function buildRkRowElement(hariVal, tempatVal) {
    const row = document.createElement('div');
    row.className = 'rk-row-grid';
    row.innerHTML =
        '<input type="hidden" name="rk_hari[]" class="rk-hari-hidden">' +
        '<input type="hidden" name="rk_tempat[]" class="rk-tempat-hidden">' +
        '<div><input type="text" name="rk_waktu[]" class="form-control" placeholder="07.30 - 08.00"></div>' +
        '<div><textarea name="rk_acara[]" class="form-control" rows="2" placeholder="Pembukaan\n- Menyanyikan lagu Indonesia Raya\n- Sambutan Pembina"></textarea></div>' +
        '<div><input type="text" name="rk_keterangan[]" class="form-control" placeholder="Panitia &amp; Peserta"></div>' +
        '<button type="button" class="btn btn-sm btn-danger rab-del-btn" onclick="removeRkRow(this)" title="Hapus Baris Acara"><i class="fa-solid fa-trash"></i></button>';
    row.querySelector('.rk-hari-hidden').value = hariVal || '';
    row.querySelector('.rk-tempat-hidden').value = tempatVal || '';
    return row;
}

function syncRkGroupHeader(input) {
    const card = input.closest('.rk-group-card');
    if (!card) return;
    const hVal = ((card.querySelector('.rk-hari-input') || {}).value || '').trim();
    const tVal = ((card.querySelector('.rk-tempat-input') || {}).value || '').trim();
    card.querySelectorAll('.rk-hari-hidden').forEach(el => { el.value = hVal; });
    card.querySelectorAll('.rk-tempat-hidden').forEach(el => { el.value = tVal; });
}

function addRkRow(btn) {
    const card = btn.closest('.rk-group-card');
    if (!card) return;
    const hVal = ((card.querySelector('.rk-hari-input') || {}).value || '').trim();
    const tVal = ((card.querySelector('.rk-tempat-input') || {}).value || '').trim();
    const row = buildRkRowElement(hVal, tVal);
    card.querySelector('.rk-section-rows').appendChild(row);
    row.querySelector('input[name="rk_waktu[]"]').focus();
}

function removeRkRow(btn) {
    const card = btn.closest('.rk-group-card');
    const row = btn.closest('.rk-row-grid');
    if (!card || !row) return;
    const rowsWrap = card.querySelector('.rk-section-rows');
    if (rowsWrap.querySelectorAll('.rk-row-grid').length <= 1) {
        row.querySelector('input[name="rk_waktu[]"]').value = '';
        row.querySelector('textarea[name="rk_acara[]"]').value = '';
        row.querySelector('input[name="rk_keterangan[]"]').value = '';
    } else {
        row.remove();
    }
}

function addRkGroup() {
    const container = document.getElementById('rkGroupsContainer');
    if (!container) return;
    const lokasiEl = document.getElementById('lokasi');
    const defTempat = lokasiEl ? lokasiEl.value.trim() : '';
    const card = document.createElement('div');
    card.className = 'rk-group-card';
    card.innerHTML =
        '<div class="rk-group-head">' +
            '<div><label style="font-size:11px;color:#94a3b8;font-weight:700;display:block;margin-bottom:4px;">HARI / TANGGAL</label>' +
                '<input type="text" class="form-control rk-hari-input" placeholder="Contoh: Sabtu, 28 Maret 2026" oninput="syncRkGroupHeader(this)"></div>' +
            '<div><label style="font-size:11px;color:#94a3b8;font-weight:700;display:block;margin-bottom:4px;">TEMPAT</label>' +
                '<input type="text" class="form-control rk-tempat-input" placeholder="Contoh: Gedung Sakura" oninput="syncRkGroupHeader(this)"></div>' +
            '<div style="display:flex;gap:8px;flex-wrap:wrap;">' +
                '<button type="button" class="btn btn-sm btn-outline" onclick="addRkRow(this)"><i class="fa-solid fa-plus"></i> Tambah Acara</button>' +
                '<button type="button" class="btn btn-sm btn-danger" onclick="removeRkGroup(this)" title="Hapus Sesi Hari/Tempat"><i class="fa-solid fa-trash"></i> Hapus Sesi</button>' +
            '</div>' +
        '</div>' +
        '<div class="rk-row-header"><div>Waktu</div><div>Acara (Enter / &quot;- &quot; untuk bullet)</div><div>Keterangan</div><div></div></div>' +
        '<div class="rk-section-rows"></div>';
    card.querySelector('.rk-tempat-input').value = defTempat;
    card.querySelector('.rk-section-rows').appendChild(buildRkRowElement('', defTempat));
    container.appendChild(card);
    card.querySelector('.rk-hari-input').focus();
}

function removeRkGroup(btn) {
    const container = document.getElementById('rkGroupsContainer');
    const card = btn.closest('.rk-group-card');
    if (!container || !card) return;
    if (container.querySelectorAll('.rk-group-card').length <= 1) {
        const rowsWrap = card.querySelector('.rk-section-rows');
        while (rowsWrap.children.length > 1) rowsWrap.lastElementChild.remove();
        card.querySelector('.rk-hari-input').value = '';
        card.querySelector('.rk-tempat-input').value = '';
        const first = rowsWrap.querySelector('.rk-row-grid');
        if (first) {
            first.querySelector('.rk-hari-hidden').value = '';
            first.querySelector('.rk-tempat-hidden').value = '';
            first.querySelector('input[name="rk_waktu[]"]').value = '';
            first.querySelector('textarea[name="rk_acara[]"]').value = '';
            first.querySelector('input[name="rk_keterangan[]"]').value = '';
        }
    } else {
        card.remove();
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

