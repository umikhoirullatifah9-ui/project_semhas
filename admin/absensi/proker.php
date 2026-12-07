<?php
/**
 * Manajemen Absensi Program Kerja UKM Olahraga
 * Mendukung integrasi langsung dengan Program Kerja Kepengurusan Angkatan 2024
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();
require_once dirname(__DIR__, 2) . '/includes/progja_mode_helper.php';

$reqMode      = strtolower(trim((string)($_REQUEST['mode'] ?? '')));
$paramProgja  = (int)($_REQUEST['id_progja'] ?? 0);
$linkedProgja = null;

if ($paramProgja > 0) {
    $stmtP = $pdo->prepare("SELECT * FROM program_kerja WHERE id_progja = :id");
    $stmtP->execute([':id' => $paramProgja]);
    $linkedProgja = $stmtP->fetch();
    if ($linkedProgja && ($linkedProgja['kategori'] ?? 'Program Kerja') === 'Agenda') {
        $reqMode = 'agenda';
    }
}

$pm = resolve_progja_mode($reqMode === 'agenda' ? 'agenda' : 'proker');
$pageTitle  = 'Manajemen Absensi ' . $pm['label'];
$activeMenu = 'absensi_proker';
$adminFolder = $pm['is_agenda'] ? 'agenda' : 'program_kerja';
$modeQuery   = $pm['is_agenda'] ? '&mode=agenda' : '';

// Handler Buka / Ubah Status Proker/Agenda dari Halaman Absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_status_proker') {
    verify_csrf();
    $idPrj = (int)($_POST['id_progja'] ?? 0);
    $newSt = trim($_POST['new_status'] ?? '');
    if ($idPrj > 0 && in_array($newSt, ['Belum Terlaksana', 'Sedang Terlaksana', 'Terlaksana'], true)) {
        $pdo->prepare("UPDATE program_kerja SET status = :st WHERE id_progja = :id")->execute([':st' => $newSt, ':id' => $idPrj]);
        set_flash('success', "Status {$pm['label_lower']} berhasil diubah menjadi: {$newSt}.");
    }
    header('Location: proker.php?id_progja=' . $idPrj . $modeQuery);
    exit;
}

// Simpan / Perbarui Data Absensi Program Kerja / Agenda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_absensi') {
    verify_csrf();

    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $idProgja   = (int)($_POST['id_progja'] ?? 0);
    $statusMap  = $_POST['status'] ?? [];
    $ketMap     = $_POST['keterangan'] ?? [];

    if ($idKegiatan > 0 && !empty($statusMap)) {
        if ($idProgja <= 0) {
            $stmtCekP = $pdo->prepare("SELECT id_progja FROM program_kerja WHERE id_kegiatan = :keg LIMIT 1");
            $stmtCekP->execute([':keg' => $idKegiatan]);
            $idProgja = (int)$stmtCekP->fetchColumn();
        }

        $pdo->beginTransaction();
        try {
            $stmtUpsert = $pdo->prepare("
                INSERT INTO absensi (id_kegiatan, id_progja, id_anggota, tipe_absensi, status_kehadiran, waktu_absen, keterangan)
                VALUES (:keg, :prj, :agt, :tipe_abs, :st, NOW(), :ket)
                ON DUPLICATE KEY UPDATE
                    id_progja        = COALESCE(VALUES(id_progja), id_progja),
                    tipe_absensi     = VALUES(tipe_absensi),
                    status_kehadiran = VALUES(status_kehadiran),
                    keterangan       = VALUES(keterangan),
                    waktu_absen      = NOW()
            ");

            foreach ($statusMap as $idAnggota => $stKehadiran) {
                $idAgt = (int)$idAnggota;
                if ($idAgt <= 0 || is_pembina_anggota($pdo, $idAgt)) {
                    continue;
                }
                $validSt = in_array($stKehadiran, ['Hadir', 'Izin', 'Sakit', 'Alpa'], true) ? $stKehadiran : 'Hadir';
                $ket = trim($ketMap[$idAgt] ?? '');

                $stmtUpsert->execute([
                    ':keg'      => $idKegiatan,
                    ':prj'      => $idProgja > 0 ? $idProgja : null,
                    ':agt'      => $idAgt,
                    ':tipe_abs' => $pm['tipe_absensi'],
                    ':st'       => $validSt,
                    ':ket'      => $ket
                ]);
            }

            $pdo->commit();
            set_flash('success', "Data absensi {$pm['label_lower']} berhasil disimpan dan diperbarui.");
        } catch (Exception $ex) {
            $pdo->rollBack();
            set_flash('danger', "Gagal menyimpan absensi {$pm['label_lower']}: " . $ex->getMessage());
        }
    }

    $retUrl = 'proker.php?id_kegiatan=' . $idKegiatan;
    if ($idProgja > 0) {
        $retUrl .= '&id_progja=' . $idProgja;
    }
    $retUrl .= $modeQuery;
    header('Location: ' . $retUrl);
    exit;
}

if ($linkedProgja && empty($linkedProgja['id_kegiatan'])) {
    // Jika proker/agenda belum punya kegiatan pendamping di tabel kegiatan, buat otomatis
    $stmtNewKeg = $pdo->prepare("
        INSERT INTO kegiatan (kode_kegiatan, nama_kegiatan, jenis_kegiatan, id_divisi, tanggal, waktu_mulai, waktu_selesai, lokasi, deskripsi, status_kegiatan)
        VALUES (:kode, :nama, :jenis_keg, :div, :tgl, '08:00:00', '17:00:00', :lok, :desk, :st)
    ");
    $stmtNewKeg->execute([
        ':kode'      => 'KEG-' . $linkedProgja['kode_progja'],
        ':nama'      => $linkedProgja['nama_progja'],
        ':jenis_keg' => $pm['jenis_keg'],
        ':div'       => $linkedProgja['id_divisi'],
        ':tgl'       => $linkedProgja['tanggal_mulai'],
        ':lok'       => $linkedProgja['lokasi'],
        ':desk'      => $linkedProgja['deskripsi'],
        ':st'        => $linkedProgja['status'] === 'Terlaksana' ? 'Selesai' : ($linkedProgja['status'] === 'Sedang Terlaksana' ? 'Berlangsung' : 'Direncanakan')
    ]);
    $newKegId = (int)$pdo->lastInsertId();
    $pdo->prepare("UPDATE program_kerja SET id_kegiatan = :keg WHERE id_progja = :id")->execute([':keg' => $newKegId, ':id' => $paramProgja]);
    $linkedProgja['id_kegiatan'] = $newKegId;
}

// Ambil seluruh kegiatan bertipe sesuai mode ('Program Kerja' atau 'Agenda')
$stProkList = $pdo->prepare("
    SELECT k.*, p.id_progja, p.status AS status_progja, p.kode_progja,
           (SELECT COUNT(*) FROM absensi a JOIN anggota ag ON a.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE a.id_kegiatan = k.id_kegiatan AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS total_tercatat
    FROM kegiatan k
    LEFT JOIN program_kerja p ON p.id_kegiatan = k.id_kegiatan
    WHERE k.jenis_kegiatan = :jenis_keg
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
");
$stProkList->execute([':jenis_keg' => $pm['jenis_keg']]);
$prokerList = $stProkList->fetchAll();

$selectedId = 0;
if ($linkedProgja && !empty($linkedProgja['id_kegiatan'])) {
    $selectedId = (int)$linkedProgja['id_kegiatan'];
} elseif (isset($_GET['id_kegiatan'])) {
    $selectedId = (int)$_GET['id_kegiatan'];
} elseif (!empty($prokerList)) {
    $selectedId = (int)$prokerList[0]['id_kegiatan'];
}

$selectedProker = null;
foreach ($prokerList as $item) {
    if ((int)$item['id_kegiatan'] === $selectedId) {
        $selectedProker = $item;
        break;
    }
}

// Jika linkedProgja belum diset dari URL, cari dari kegiatan terpilih
if (!$linkedProgja && $selectedProker && !empty($selectedProker['id_progja'])) {
    $stmtP = $pdo->prepare("SELECT * FROM program_kerja WHERE id_progja = :id");
    $stmtP->execute([':id' => $selectedProker['id_progja']]);
    $linkedProgja = $stmtP->fetch();
}

$anggotaAbsensi = [];
if ($selectedProker) {
    $stmtAgt = $pdo->prepare("
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi, j.nama_jabatan,
               ab.status_kehadiran, ab.keterangan, ab.waktu_absen
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.id_kegiatan = :keg
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
        ORDER BY j.level_urutan ASC, a.nama_lengkap ASC
    ");
    $stmtAgt->execute([':keg' => $selectedId]);
    $anggotaAbsensi = $stmtAgt->fetchAll();
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <div style="font-size:12.5px;color:#94a3b8;margin-bottom:4px;">
            <a href="<?= BASE_URL ?>/admin/<?= $adminFolder ?>/index.php" style="color:#60a5fa;"><?= $pm['is_agenda'] ? 'Agenda UKM Olahraga' : 'Program Kerja Angkatan 2024' ?></a>
            <span>/</span>
            <span>Absensi <?= e($pm['label']) ?></span>
        </div>
        <h2>Manajemen Absensi <?= e($pm['label']) ?></h2>
        <p>Catat dan kelola kehadiran panitia serta anggota pada kegiatan <?= e($pm['label_lower']) ?> UKM Olahraga.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="latihan.php" class="btn btn-outline"><i class="fa-solid fa-person-running"></i> Absensi Latihan Rutin</a>
        <a href="kumpulan.php" class="btn btn-outline"><i class="fa-solid fa-users-rectangle"></i> Absensi Kumpulan</a>
        <a href="proker.php" class="btn <?= !$pm['is_agenda'] ? 'btn-primary' : 'btn-outline' ?>"><i class="fa-solid fa-clipboard-check"></i> Absensi Program Kerja</a>
        <a href="proker.php?mode=agenda" class="btn <?= $pm['is_agenda'] ? 'btn-primary' : 'btn-outline' ?>"><i class="fa-solid fa-calendar-check"></i> Absensi Agenda</a>
        <?php if ($linkedProgja): ?>
            <a href="<?= BASE_URL ?>/admin/<?= $adminFolder ?>/detail.php?id=<?= (int)$linkedProgja['id_progja'] ?>" class="btn btn-navy">
                <i class="fa-solid fa-eye"></i>
                <span>Detail <?= e($pm['label']) ?></span>
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/admin/<?= $adminFolder ?>/rekap_keseluruhan.php" class="btn btn-outline">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Rekap Keseluruhan</span>
        </a>
    </div>
</div>

<!-- Pemilih Kegiatan Program Kerja / Agenda -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body">
        <form method="GET" action="proker.php" class="filter-bar" style="margin-bottom:0;">
            <?php if ($pm['is_agenda']): ?>
                <input type="hidden" name="mode" value="agenda">
            <?php endif; ?>
            <div class="filter-group" style="flex:3;">
                <label for="id_kegiatan">Pilih <?= e($pm['label']) ?>:</label>
                <select id="id_kegiatan" name="id_kegiatan" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($prokerList as $pk): ?>
                        <option value="<?= (int)$pk['id_kegiatan'] ?>" <?= (int)$pk['id_kegiatan'] === $selectedId ? 'selected' : '' ?>>
                            [<?= format_tanggal($pk['tanggal']) ?>] <?= e($pk['nama_kegiatan']) ?>
                            <?php if (!empty($pk['status_progja'])): ?>
                                &bull; (<?= e($pk['status_progja']) ?>)
                            <?php endif; ?>
                            - <?= (int)$pk['total_tercatat'] ?> Anggota Tercatat
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Tampilkan Absensi <?= e($pm['label']) ?></button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedProker): ?>
    <?php
    $curStatusProgja = $linkedProgja['status'] ?? ($selectedProker['status_progja'] ?? 'Sedang Terlaksana');
    ?>

    <!-- Status Lifecycle Alert Banner -->
    <?php if ($curStatusProgja === 'Belum Terlaksana'): ?>
        <div class="alert alert-warning" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size:22px;"></i>
                <div>
                    <strong style="font-size:14px;">Status Program Kerja: Belum Terlaksana</strong>
                    <div style="font-size:13px;color:#fde68a;margin-top:2px;">
                        Form absensi ini masih dalam tahap persiapan. Agar pengurus dapat membuka sesi pencatatan kehadiran secara resmi, ubah status ke <strong>Sedang Terlaksana</strong>.
                    </div>
                </div>
            </div>
            <?php if ($linkedProgja): ?>
                <form method="POST" action="proker.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_status_proker">
                    <input type="hidden" name="id_progja" value="<?= (int)$linkedProgja['id_progja'] ?>">
                    <input type="hidden" name="mode" value="<?= e($pm['mode']) ?>">
                    <input type="hidden" name="new_status" value="Sedang Terlaksana">
                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Mulai <?= e($pm['label_lower']) ?> dan buka absensi?')">
                        <i class="fa-solid fa-play"></i>
                        <span>Buka Absensi Sekarang</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php elseif ($curStatusProgja === 'Terlaksana'): ?>
        <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa-solid fa-circle-check" style="font-size:22px;"></i>
                <div>
                    <strong style="font-size:14px;">Status <?= e($pm['label']) ?>: Terlaksana (Selesai)</strong>
                    <div style="font-size:13px;color:#a7f3d0;margin-top:2px;">
                        <?= e($pm['label']) ?> telah sukses diselenggarakan. Data absensi di bawah ini telah dikunci untuk arsip rekapitulasi keaktifan organisasi. Anda tetap dapat memperbarui jika ada data susulan.
                    </div>
                </div>
            </div>
            <?php if ($linkedProgja): ?>
                <a href="<?= BASE_URL ?>/admin/<?= $adminFolder ?>/detail.php?id=<?= (int)$linkedProgja['id_progja'] ?>" class="btn btn-sm btn-success">
                    Lihat Rekapitulasi Lengkap
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa-solid fa-clipboard-check" style="font-size:22px;"></i>
                <div>
                    <strong style="font-size:14px;">Status: Sedang Terlaksana (Absensi Terbuka)</strong>
                    <div style="font-size:13px;color:#bae6fd;margin-top:2px;">
                        Silakan centang status kehadiran untuk masing-masing panitia atau peserta, kemudian klik Simpan.
                    </div>
                </div>
            </div>
            <?php if ($linkedProgja): ?>
                <form method="POST" action="proker.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_status_proker">
                    <input type="hidden" name="id_progja" value="<?= (int)$linkedProgja['id_progja'] ?>">
                    <input type="hidden" name="mode" value="<?= e($pm['mode']) ?>">
                    <input type="hidden" name="new_status" value="Terlaksana">
                    <button type="submit" class="btn btn-sm btn-navy" onclick="return confirm('Selesaikan kegiatan ini dan kunci absensi?')">
                        <i class="fa-solid fa-check"></i>
                        <span>Selesaikan &amp; Kunci Absensi</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <h3 class="card-title">Pencatatan Absensi: <?= e($selectedProker['nama_kegiatan']) ?></h3>
                <div style="font-size:12.5px;color:#94a3b8;margin-top:3px;">
                    Kode: <strong><?= e($selectedProker['kode_kegiatan']) ?></strong> &bull;
                    Tanggal: <strong><?= format_tanggal($selectedProker['tanggal'], true) ?></strong> &bull;
                    Lokasi: <strong><?= e($selectedProker['lokasi']) ?></strong>
                </div>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn btn-sm btn-outline" onclick="markAllHadir()">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Tandai Semua Hadir</span>
                </button>
            </div>
        </div>

        <form method="POST" action="proker.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_absensi">
            <input type="hidden" name="mode" value="<?= e($pm['mode']) ?>">
            <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedProker['id_kegiatan'] ?>">
            <input type="hidden" name="id_progja" value="<?= (int)($linkedProgja['id_progja'] ?? 0) ?>">

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width:40px;">No</th>
                            <th>NPM &amp; ID</th>
                            <th>Nama Anggota</th>
                            <th>Jabatan &amp; Divisi</th>
                            <th>Status Kehadiran</th>
                            <th>Tugas Kepanitiaan / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($anggotaAbsensi as $i => $ag): ?>
                            <?php
                            $idAgt = (int)$ag['id_anggota'];
                            $curSt = $ag['status_kehadiran'] ?? 'Hadir';
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= e($ag['npm']) ?></strong>
                                    <div style="font-size:11.5px;color:#64748b;"><?= e($ag['kode_anggota']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($ag['nama_lengkap']) ?></strong>
                                    <?php if ($ag['waktu_absen']): ?>
                                        <div style="font-size:11px;color:#059669;">Presensi: <?= date('d/m/Y H:i', strtotime($ag['waktu_absen'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?= e($ag['nama_jabatan'] ?? '-') ?></span>
                                    <div style="font-size:12px;color:#475569;margin-top:2px;"><?= e($ag['nama_divisi'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div class="absensi-status-group" style="display:flex;gap:8px;flex-wrap:wrap;">
                                        <label class="absensi-radio-label status-hadir">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Hadir" <?= $curSt === 'Hadir' ? 'checked' : '' ?>> Hadir
                                        </label>
                                        <label class="absensi-radio-label status-izin">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Izin" <?= $curSt === 'Izin' ? 'checked' : '' ?>> Izin
                                        </label>
                                        <label class="absensi-radio-label status-sakit">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Sakit" <?= $curSt === 'Sakit' ? 'checked' : '' ?>> Sakit
                                        </label>
                                        <label class="absensi-radio-label status-alpa">
                                            <input type="radio" name="status[<?= $idAgt ?>]" value="Alpa" <?= $curSt === 'Alpa' ? 'checked' : '' ?>> Alpa
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?= $idAgt ?>]" class="form-control" placeholder="Contoh: Sie Acara / Sie Perlengkapan / Peserta..." value="<?= e($ag['keterangan'] ?? '') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-footer" style="padding:16px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div style="font-size:13px;color:#64748b;">
                    Total: <strong><?= count($anggotaAbsensi) ?></strong> anggota aktif terdaftar
                </div>
                <div style="display:flex;gap:10px;">
                    <a href="<?= BASE_URL ?>/admin/program_kerja/index.php" class="btn btn-outline">Kembali ke Daftar Proker</a>
                    <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-weight:600;">
                        💾 Simpan &amp; Perbarui Absensi Proker
                    </button>
                </div>
            </div>
        </form>
    </div>
<?php endif; ?>

<script>
function markAllHadir() {
    const radios = document.querySelectorAll('input[type="radio"][value="Hadir"]');
    radios.forEach(r => r.checked = true);
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>
