<?php
/**
 * Manajemen Absensi Latihan Rutin UKM Olahraga
 * Memilih kegiatan latihan rutin, mencatat status kehadiran (Hadir, Izin, Sakit, Alpa),
 * menyimpan/memperbarui ke MySQL, melihat riwayat absensi & rekap kehadiran anggota.
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Manajemen Absensi Latihan Rutin';
$activeMenu = 'absensi_latihan';

// Simpan / Perbarui Data Absensi Latihan Rutin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_absensi') {
    verify_csrf();

    $idKegiatan = (int)($_POST['id_kegiatan'] ?? 0);
    $statusMap  = $_POST['status'] ?? [];
    $ketMap     = $_POST['keterangan'] ?? [];

    if ($idKegiatan > 0 && !empty($statusMap)) {
        $pdo->beginTransaction();
        try {
            $stmtUpsert = $pdo->prepare("
                INSERT INTO absensi (id_kegiatan, id_anggota, tipe_absensi, status_kehadiran, waktu_absen, keterangan)
                VALUES (:keg, :agt, 'Latihan Rutin', :st, NOW(), :ket)
                ON DUPLICATE KEY UPDATE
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
                    ':keg' => $idKegiatan,
                    ':agt' => $idAgt,
                    ':st'  => $validSt,
                    ':ket' => $ket
                ]);
            }

            $pdo->commit();
            set_flash('success', 'Data absensi latihan rutin berhasil disimpan ke database MySQL.');
        } catch (Exception $ex) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal menyimpan absensi: ' . $ex->getMessage());
        }
    }

    header('Location: latihan.php?id_kegiatan=' . $idKegiatan);
    exit;
}

// Ambil seluruh kegiatan bertipe 'Latihan Rutin'
$latihanList = $pdo->query("
    SELECT k.*, d.nama_divisi,
           (SELECT COUNT(*) FROM absensi a JOIN anggota ag ON a.id_anggota = ag.id_anggota LEFT JOIN jabatan j ON ag.id_jabatan = j.id_jabatan WHERE a.id_kegiatan = k.id_kegiatan AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina') AS total_tercatat
    FROM kegiatan k
    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
    WHERE k.jenis_kegiatan = 'Latihan Rutin'
    ORDER BY k.tanggal DESC, k.id_kegiatan DESC
")->fetchAll();

$selectedId = (int)($_GET['id_kegiatan'] ?? ($latihanList[0]['id_kegiatan'] ?? 0));
$selectedKegiatan = null;

foreach ($latihanList as $item) {
    if ((int)$item['id_kegiatan'] === $selectedId) {
        $selectedKegiatan = $item;
        break;
    }
}

// Ambil daftar anggota aktif beserta status absensinya pada latihan yang dipilih
$anggotaAbsensi = [];
if ($selectedKegiatan) {
    $stmtAgt = $pdo->prepare("
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.id_divisi, d.nama_divisi,
               ab.status_kehadiran, ab.keterangan, ab.waktu_absen
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.id_kegiatan = :keg
        WHERE a.status_keanggotaan = 'Aktif'
          AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
        ORDER BY (a.id_divisi = :div_prio) DESC, a.nama_lengkap ASC
    ");
    $stmtAgt->execute([
        ':keg'      => $selectedId,
        ':div_prio' => (int)($selectedKegiatan['id_divisi'] ?? 0)
    ]);
    $anggotaAbsensi = $stmtAgt->fetchAll();
}

// Rekap Kehadiran Anggota khusus Latihan Rutin (tanpa Pembina)
$rekapAnggota = $pdo->query("
    SELECT a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi,
           SUM(CASE WHEN ab.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
           SUM(CASE WHEN ab.status_kehadiran = 'Izin'  THEN 1 ELSE 0 END) AS jml_izin,
           SUM(CASE WHEN ab.status_kehadiran = 'Sakit' THEN 1 ELSE 0 END) AS jml_sakit,
           SUM(CASE WHEN ab.status_kehadiran = 'Alpa'  THEN 1 ELSE 0 END) AS jml_alpa,
           COUNT(ab.id_absensi) AS total_sesi
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON ab.id_anggota = a.id_anggota AND ab.tipe_absensi = 'Latihan Rutin'
    WHERE a.status_keanggotaan = 'Aktif'
      AND LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'
    GROUP BY a.id_anggota
    ORDER BY jml_hadir DESC, a.nama_lengkap ASC
")->fetchAll();

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Manajemen Absensi Latihan Rutin</h2>
        <p>Pilih sesi latihan rutin, catat kehadiran anggota (Hadir, Izin, Sakit, Alpa), dan lihat rekapitulasi kehadiran.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="latihan.php" class="btn btn-primary"><i class="fa-solid fa-person-running"></i> Absensi Latihan</a>
        <a href="proker.php" class="btn btn-outline"><i class="fa-solid fa-clipboard-check"></i> Absensi Program Kerja</a>
        <a href="<?= BASE_URL ?>/admin/kegiatan/tambah.php" class="btn btn-outline">+ Jadwal Latihan</a>
        <a href="<?= BASE_URL ?>/admin/laporan/index.php?jenis=absensi_latihan" class="btn btn-navy">Cetak Rekap</a>
    </div>
</div>

<!-- Pemilih Kegiatan Latihan Rutin -->
<div class="card">
    <div class="card-body">
        <form method="GET" action="latihan.php" class="filter-bar" style="margin-bottom:0;">
            <div class="filter-group" style="flex:3;">
                <label for="id_kegiatan">Pilih Kegiatan Latihan Rutin:</label>
                <select id="id_kegiatan" name="id_kegiatan" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($latihanList as $lat): ?>
                        <option value="<?= (int)$lat['id_kegiatan'] ?>" <?= (int)$lat['id_kegiatan'] === $selectedId ? 'selected' : '' ?>>
                            [<?= format_tanggal($lat['tanggal']) ?>] <?= e($lat['nama_kegiatan']) ?> — <?= e($lat['nama_divisi'] ?? 'Semua Divisi') ?> (<?= (int)$lat['total_tercatat'] ?> Tercatat)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Tampilkan Daftar Anggota</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedKegiatan): ?>
    <!-- Form Input / Update Absensi Latihan Rutin -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulir Pencatatan Kehadiran: <?= e($selectedKegiatan['nama_kegiatan']) ?></h3>
                <div style="font-size:12.5px;color:#94a3b8;margin-top:3px;">
                    Tanggal: <strong><?= format_tanggal($selectedKegiatan['tanggal'], true) ?></strong> &bull;
                    Lokasi: <strong><?= e($selectedKegiatan['lokasi']) ?></strong> &bull;
                    Divisi Utama: <span class="badge badge-info"><?= e($selectedKegiatan['nama_divisi'] ?? 'Semua Divisi') ?></span>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline" onclick="markAllHadir()">✓ Tandai Semua Hadir</button>
        </div>

        <form method="POST" action="latihan.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_absensi">
            <input type="hidden" name="id_kegiatan" value="<?= (int)$selectedKegiatan['id_kegiatan'] ?>">

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NPM &amp; ID Anggota</th>
                            <th>Nama Lengkap Anggota</th>
                            <th>Divisi</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan / Catatan</th>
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
                                    <div style="font-size:11.5px;color:#94a3b8;"><?= e($ag['kode_anggota']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($ag['nama_lengkap']) ?></strong>
                                    <?php if ($ag['waktu_absen']): ?>
                                        <div style="font-size:11px;color:#059669;">Tercatat: <?= e($ag['waktu_absen']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-primary"><?= e($ag['nama_divisi'] ?? '-') ?></span></td>
                                <td>
                                    <div class="absensi-status-group">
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
                                    <input type="text" name="keterangan[<?= $idAgt ?>]" class="form-control" style="padding:6px 10px;font-size:12.5px;" placeholder="Catatan kehadiran..." value="<?= e($ag['keterangan'] ?? '') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-body" style="border-top:1px solid rgba(255,255,255,0.08);display:flex;justify-content:flex-end;">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Absensi Latihan Rutin</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Tabel Rekapitulasi Kehadiran Latihan Rutin per Anggota -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Rekap Kehadiran Anggota (Khusus Latihan Rutin)</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Anggota</th>
                    <th>Nama Anggota</th>
                    <th>Divisi</th>
                    <th>Hadir</th>
                    <th>Izin</th>
                    <th>Sakit</th>
                    <th>Alpa</th>
                    <th>Total Sesi</th>
                    <th>Persentase Hadir</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapAnggota as $idx => $rk): ?>
                    <?php
                    $tot = (int)$rk['total_sesi'];
                    $hdr = (int)$rk['jml_hadir'];
                    $pct = $tot > 0 ? round(($hdr / $tot) * 100) : 0;
                    ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= e($rk['kode_anggota']) ?></td>
                        <td><strong><?= e($rk['nama_lengkap']) ?></strong></td>
                        <td><?= e($rk['nama_divisi'] ?? '-') ?></td>
                        <td><span class="badge badge-success"><?= $hdr ?></span></td>
                        <td><span class="badge badge-info"><?= (int)$rk['jml_izin'] ?></span></td>
                        <td><span class="badge badge-warning"><?= (int)$rk['jml_sakit'] ?></span></td>
                        <td><span class="badge badge-danger"><?= (int)$rk['jml_alpa'] ?></span></td>
                        <td><strong><?= $tot ?></strong></td>
                        <td><strong><?= $pct ?>%</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

