<?php
/**
 * Modul Laporan & Rekap Data Terpadu (Dilengkapi Filter Tanggal/Kegiatan & Cetak Print-Friendly)
 * Menampilkan:
 * 1. Laporan Data Anggota
 * 2. Laporan Kegiatan
 * 3. Laporan Prestasi
 * 4. Laporan Absensi Latihan Rutin
 * 5. Laporan Absensi Program Kerja
 */

require_once dirname(__DIR__, 2) . '/auth/auth_check.php';
require_admin();

$pageTitle  = 'Laporan & Rekap Data';
$activeMenu = 'laporan';

$jenisLaporan = $_GET['jenis'] ?? 'anggota';
$tglMulai     = $_GET['tgl_mulai'] ?? '';
$tglSelesai   = $_GET['tgl_selesai'] ?? '';
$idDivisi     = (int)($_GET['id_divisi'] ?? 0);
$idKegiatan   = (int)($_GET['id_kegiatan'] ?? 0);

$divisiOptions   = $pdo->query("SELECT id_divisi, nama_divisi FROM divisi ORDER BY nama_divisi ASC")->fetchAll();
$kegiatanOptions = $pdo->query("SELECT id_kegiatan, nama_kegiatan, jenis_kegiatan, tanggal FROM kegiatan ORDER BY tanggal DESC")->fetchAll();

$judulCetak = 'LAPORAN DATA ANGGOTA UKM OLAHRAGA';
$rows = [];

if ($jenisLaporan === 'anggota') {
    $judulCetak = 'LAPORAN DATA ANGGOTA UKM OLAHRAGA';
    $where = [];
    $params = [];
    if ($idDivisi > 0) {
        $where[] = "a.id_divisi = :div";
        $params[':div'] = $idDivisi;
    }
    $wSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("
        SELECT a.*, d.nama_divisi, j.nama_jabatan
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        {$wSql}
        ORDER BY a.angkatan DESC, a.nama_lengkap ASC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

} elseif ($jenisLaporan === 'kegiatan') {
    $judulCetak = 'LAPORAN PELAKSANAAN KEGIATAN UKM OLAHRAGA';
    $where = [];
    $params = [];
    if ($tglMulai !== '') {
        $where[] = "k.tanggal >= :m";
        $params[':m'] = $tglMulai;
    }
    if ($tglSelesai !== '') {
        $where[] = "k.tanggal <= :s";
        $params[':s'] = $tglSelesai;
    }
    if ($idDivisi > 0) {
        $where[] = "k.id_divisi = :div";
        $params[':div'] = $idDivisi;
    }
    $wSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("
        SELECT k.*, d.nama_divisi
        FROM kegiatan k
        LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
        {$wSql}
        ORDER BY k.tanggal DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

} elseif ($jenisLaporan === 'prestasi') {
    $judulCetak = 'LAPORAN REKAPITULASI PRESTASI UKM OLAHRAGA';
    $where = [];
    $params = [];
    if ($tglMulai !== '') {
        $where[] = "p.tanggal_prestasi >= :m";
        $params[':m'] = $tglMulai;
    }
    if ($tglSelesai !== '') {
        $where[] = "p.tanggal_prestasi <= :s";
        $params[':s'] = $tglSelesai;
    }
    if ($idDivisi > 0) {
        $where[] = "p.id_divisi = :div";
        $params[':div'] = $idDivisi;
    }
    $wSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("
        SELECT p.*, d.nama_divisi
        FROM prestasi p
        LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
        {$wSql}
        ORDER BY p.tanggal_prestasi DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

} elseif (in_array($jenisLaporan, ['absensi_latihan', 'absensi_kumpulan', 'absensi_proker'], true)) {
    $tipeAbs = $jenisLaporan === 'absensi_latihan'
        ? 'Latihan Rutin'
        : ($jenisLaporan === 'absensi_kumpulan' ? 'Kumpulan' : 'Program Kerja');
    $judulCetak = 'LAPORAN ABSENSI ' . strtoupper($tipeAbs) . ' UKM OLAHRAGA';

    $where = [
        "ab.tipe_absensi = :tipe",
        "LOWER(COALESCE(j.nama_jabatan, '')) != 'pembina'"
    ];
    $params = [':tipe' => $tipeAbs];

    if ($idKegiatan > 0) {
        $where[] = "ab.id_kegiatan = :keg";
        $params[':keg'] = $idKegiatan;
    }
    if ($idDivisi > 0) {
        $where[] = "(a.id_divisi = :div OR k.id_divisi = :div2)";
        $params[':div']  = $idDivisi;
        $params[':div2'] = $idDivisi;
    }
    if ($tglMulai !== '') {
        $where[] = "k.tanggal >= :m";
        $params[':m'] = $tglMulai;
    }
    if ($tglSelesai !== '') {
        $where[] = "k.tanggal <= :s";
        $params[':s'] = $tglSelesai;
    }

    $wSql = 'WHERE ' . implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT ab.*, k.kode_kegiatan, k.nama_kegiatan, k.deskripsi AS deskripsi_kegiatan, k.tanggal, a.kode_anggota, a.npm, a.nama_lengkap, d.nama_divisi
        FROM absensi ab
        INNER JOIN kegiatan k ON ab.id_kegiatan = k.id_kegiatan
        INNER JOIN anggota a ON ab.id_anggota = a.id_anggota
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
        {$wSql}
        ORDER BY k.tanggal DESC, a.nama_lengkap ASC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

include dirname(__DIR__, 2) . '/includes/header.php';
?>

<style>
@media print {
    .report-table {
        table-layout: fixed !important;
        width: 100% !important;
    }
    .report-table th:first-child,
    .report-table td:first-child {
        text-align: center !important;
    }
    /* 1. Data Anggota (9 kolom = 100%) */
    .report-anggota th:nth-child(1), .report-anggota td:nth-child(1) { width: 4% !important; }
    .report-anggota th:nth-child(2), .report-anggota td:nth-child(2) { width: 11% !important; }
    .report-anggota th:nth-child(3), .report-anggota td:nth-child(3) { width: 10% !important; }
    .report-anggota th:nth-child(4), .report-anggota td:nth-child(4) { width: 18% !important; }
    .report-anggota th:nth-child(5), .report-anggota td:nth-child(5) { width: 13% !important; }
    .report-anggota th:nth-child(6), .report-anggota td:nth-child(6) { width: 14% !important; }
    .report-anggota th:nth-child(7), .report-anggota td:nth-child(7) { width: 7% !important; text-align: center !important; }
    .report-anggota th:nth-child(8), .report-anggota td:nth-child(8) { width: 13% !important; }
    .report-anggota th:nth-child(9), .report-anggota td:nth-child(9) { width: 10% !important; }
    /* 2. Kegiatan (9 kolom = 100%) */
    .report-kegiatan th:nth-child(1), .report-kegiatan td:nth-child(1) { width: 4% !important; }
    .report-kegiatan th:nth-child(2), .report-kegiatan td:nth-child(2) { width: 10% !important; }
    .report-kegiatan th:nth-child(3), .report-kegiatan td:nth-child(3) { width: 18% !important; }
    .report-kegiatan th:nth-child(4), .report-kegiatan td:nth-child(4) { width: 11% !important; }
    .report-kegiatan th:nth-child(5), .report-kegiatan td:nth-child(5) { width: 12% !important; }
    .report-kegiatan th:nth-child(6), .report-kegiatan td:nth-child(6) { width: 11% !important; }
    .report-kegiatan th:nth-child(7), .report-kegiatan td:nth-child(7) { width: 10% !important; }
    .report-kegiatan th:nth-child(8), .report-kegiatan td:nth-child(8) { width: 15% !important; }
    .report-kegiatan th:nth-child(9), .report-kegiatan td:nth-child(9) { width: 9% !important; }
    /* 3. Prestasi (8 kolom = 100%) */
    .report-prestasi th:nth-child(1), .report-prestasi td:nth-child(1) { width: 4% !important; }
    .report-prestasi th:nth-child(2), .report-prestasi td:nth-child(2) { width: 18% !important; }
    .report-prestasi th:nth-child(3), .report-prestasi td:nth-child(3) { width: 17% !important; }
    .report-prestasi th:nth-child(4), .report-prestasi td:nth-child(4) { width: 12% !important; }
    .report-prestasi th:nth-child(5), .report-prestasi td:nth-child(5) { width: 18% !important; }
    .report-prestasi th:nth-child(6), .report-prestasi td:nth-child(6) { width: 10% !important; }
    .report-prestasi th:nth-child(7), .report-prestasi td:nth-child(7) { width: 11% !important; }
    .report-prestasi th:nth-child(8), .report-prestasi td:nth-child(8) { width: 10% !important; }
    /* 4 & 5. Absensi Latihan / Proker (8 kolom = 100%) */
    .report-absensi th:nth-child(1), .report-absensi td:nth-child(1) { width: 4% !important; }
    .report-absensi th:nth-child(2), .report-absensi td:nth-child(2) { width: 11% !important; }
    .report-absensi th:nth-child(3), .report-absensi td:nth-child(3) { width: 18% !important; }
    .report-absensi th:nth-child(4), .report-absensi td:nth-child(4) { width: 10% !important; }
    .report-absensi th:nth-child(5), .report-absensi td:nth-child(5) { width: 17% !important; }
    .report-absensi th:nth-child(6), .report-absensi td:nth-child(6) { width: 12% !important; }
    .report-absensi th:nth-child(7), .report-absensi td:nth-child(7) { width: 10% !important; }
    .report-absensi th:nth-child(8), .report-absensi td:nth-child(8) { width: 18% !important; }
}
</style>

<div class="page-header-bar no-print">
    <div>
        <h2>Laporan &amp; Rekapitulasi Data</h2>
        <p>Pilih jenis laporan, saring berdasarkan rentang tanggal atau kegiatan, dan cetak dokumen resmi organisasi.</p>
    </div>
    <div class="action-btns">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">
            🖨️ Cetak Laporan (Print-Friendly)
        </button>
    </div>
</div>

<!-- Tab Navigasi Jenis Laporan -->
<div class="action-btns no-print" style="margin-bottom:18px;flex-wrap:wrap;">
    <a href="?jenis=anggota" class="btn <?= $jenisLaporan === 'anggota' ? 'btn-navy' : 'btn-outline' ?>">1. Data Anggota</a>
    <a href="?jenis=kegiatan" class="btn <?= $jenisLaporan === 'kegiatan' ? 'btn-navy' : 'btn-outline' ?>">2. Kegiatan</a>
    <a href="?jenis=prestasi" class="btn <?= $jenisLaporan === 'prestasi' ? 'btn-navy' : 'btn-outline' ?>">3. Prestasi</a>
    <a href="?jenis=absensi_latihan" class="btn <?= $jenisLaporan === 'absensi_latihan' ? 'btn-navy' : 'btn-outline' ?>">4. Absensi Latihan Rutin</a>
    <a href="?jenis=absensi_kumpulan" class="btn <?= $jenisLaporan === 'absensi_kumpulan' ? 'btn-navy' : 'btn-outline' ?>">5. Absensi Kumpulan</a>
    <a href="?jenis=absensi_proker" class="btn <?= $jenisLaporan === 'absensi_proker' ? 'btn-navy' : 'btn-outline' ?>">6. Absensi Program Kerja</a>
    <a href="<?= BASE_URL ?>/admin/program_kerja/rekap_keseluruhan.php" class="btn btn-outline">7. Rekap Program Kerja Angkatan 2024</a>
</div>

<div class="card">
    <div class="card-body">
        <!-- Kop Surat Cetak (Hanya Tampil Saat Print) -->
        <div class="print-header">
            <h2 style="margin:0;font-size:18px;">UNIT KEGIATAN MAHASISWA (UKM) OLAHRAGA</h2>
            <h3 style="margin:4px 0;font-size:15px;"><?= e($judulCetak) ?></h3>
            <p style="margin:0;font-size:12px;">Dicetak pada: <?= format_tanggal(date('Y-m-d'), true) ?> oleh <?= e($_SESSION['nama_lengkap'] ?? 'Administrator') ?> &bull; Total Data: <?= count($rows) ?> baris</p>
        </div>

        <!-- Filter Parameter Laporan -->
        <form method="GET" action="index.php" class="filter-bar no-print">
            <input type="hidden" name="jenis" value="<?= e($jenisLaporan) ?>">

            <?php if ($jenisLaporan !== 'anggota'): ?>
                <div class="filter-group">
                    <label for="tgl_mulai">Dari Tanggal</label>
                    <input type="date" id="tgl_mulai" name="tgl_mulai" class="form-control" value="<?= e($tglMulai) ?>">
                </div>
                <div class="filter-group">
                    <label for="tgl_selesai">Sampai Tanggal</label>
                    <input type="date" id="tgl_selesai" name="tgl_selesai" class="form-control" value="<?= e($tglSelesai) ?>">
                </div>
            <?php endif; ?>

            <?php if (in_array($jenisLaporan, ['anggota', 'kegiatan', 'prestasi', 'absensi_latihan', 'absensi_kumpulan'], true)): ?>
                <div class="filter-group">
                    <label for="id_divisi">Divisi Cabang Olahraga</label>
                    <select id="id_divisi" name="id_divisi" class="form-control">
                        <option value="0">-- Semua Divisi --</option>
                        <?php foreach ($divisiOptions as $div): ?>
                            <option value="<?= (int)$div['id_divisi'] ?>" <?= $idDivisi === (int)$div['id_divisi'] ? 'selected' : '' ?>>
                                <?= e($div['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if (in_array($jenisLaporan, ['absensi_latihan', 'absensi_kumpulan', 'absensi_proker'], true)): ?>
                <div class="filter-group" style="flex:2;">
                    <label for="id_kegiatan">Filter Berdasarkan Kegiatan</label>
                    <select id="id_kegiatan" name="id_kegiatan" class="form-control">
                        <option value="0">-- Semua Kegiatan --</option>
                        <?php
                        $targetJenis = $jenisLaporan === 'absensi_latihan'
                            ? 'Latihan Rutin'
                            : ($jenisLaporan === 'absensi_kumpulan' ? 'Kumpulan' : 'Program Kerja');
                        foreach ($kegiatanOptions as $k):
                            if ($k['jenis_kegiatan'] !== $targetJenis) continue;
                        ?>
                            <option value="<?= (int)$k['id_kegiatan'] ?>" <?= $idKegiatan === (int)$k['id_kegiatan'] ? 'selected' : '' ?>>
                                [<?= format_tanggal($k['tanggal']) ?>] <?= e($k['nama_kegiatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="action-btns">
                <button type="submit" class="btn btn-navy">Tampilkan Laporan</button>
                <a href="index.php?jenis=<?= e($jenisLaporan) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <!-- Tabel Data Sesuai Jenis Laporan -->
        <div class="table-responsive">
            <?php if ($jenisLaporan === 'anggota'): ?>
                <table class="table report-table report-anggota">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Anggota</th>
                            <th>NPM</th>
                            <th>Nama Lengkap</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Angkatan</th>
                            <th>No. HP</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" style="text-align:center;">Data tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= e($r['kode_anggota']) ?></td>
                                    <td><?= e($r['npm']) ?></td>
                                    <td><strong><?= e($r['nama_lengkap']) ?></strong></td>
                                    <td><?= e($r['nama_divisi'] ?? '-') ?></td>
                                    <td><?= e($r['nama_jabatan'] ?? '-') ?></td>
                                    <td><?= e((string)$r['angkatan']) ?></td>
                                    <td><?= has_valid_no_hp($r['no_hp'] ?? '') ? e($r['no_hp']) : '-' ?></td>
                                    <td><?= e($r['status_keanggotaan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($jenisLaporan === 'kegiatan'): ?>
                <table class="table report-table report-kegiatan">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Kegiatan</th>
                            <th>Jenis</th>
                            <th>Divisi</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" style="text-align:center;">Data tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= e($r['kode_kegiatan']) ?></td>
                                    <td>
                                        <strong><?= e($r['nama_kegiatan']) ?></strong>
                                        <?php if ($jenisLaporan === 'absensi_kumpulan' && !empty($r['deskripsi_kegiatan'])): ?>
                                            <div style="font-size:11.5px;color:#64748b;"><?= e($r['deskripsi_kegiatan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($r['jenis_kegiatan']) ?></td>
                                    <td><?= e($r['nama_divisi'] ?? 'Semua Divisi') ?></td>
                                    <td><?= format_tanggal($r['tanggal']) ?></td>
                                    <td><?= substr($r['waktu_mulai'], 0, 5) ?> - <?= substr($r['waktu_selesai'], 0, 5) ?></td>
                                    <td><?= e($r['lokasi']) ?></td>
                                    <td><?= e($r['status_kegiatan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($jenisLaporan === 'prestasi'): ?>
                <table class="table report-table report-prestasi">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Prestasi</th>
                            <th>Peraih</th>
                            <th>Divisi</th>
                            <th>Nama Kompetisi</th>
                            <th>Tingkat</th>
                            <th>Peringkat</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="8" style="text-align:center;">Data tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong><?= e($r['nama_prestasi']) ?></strong></td>
                                    <td><?= e($r['nama_peraih']) ?> (<?= e($r['kategori_peraih']) ?>)</td>
                                    <td><?= e($r['nama_divisi'] ?? 'UKM Olahraga') ?></td>
                                    <td><?= e($r['nama_kompetisi']) ?></td>
                                    <td><?= e($r['tingkat_kompetisi']) ?></td>
                                    <td><strong><?= e($r['peringkat']) ?></strong></td>
                                    <td><?= format_tanggal($r['tanggal_prestasi']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <table class="table report-table report-absensi">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama Kegiatan</th>
                            <th>NPM</th>
                            <th>Nama Anggota</th>
                            <th>Divisi</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="8" style="text-align:center;">Data absensi tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= format_tanggal($r['tanggal']) ?></td>
                                    <td>
                                        <strong><?= e($r['nama_kegiatan']) ?></strong>
                                        <?php if ($jenisLaporan === 'absensi_kumpulan' && !empty($r['deskripsi_kegiatan'])): ?>
                                            <div style="font-size:11.5px;color:#64748b;"><?= e($r['deskripsi_kegiatan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($r['npm']) ?></td>
                                    <td><?= e($r['nama_lengkap']) ?></td>
                                    <td><?= e($r['nama_divisi'] ?? '-') ?></td>
                                    <td><strong><?= e($r['status_kehadiran']) ?></strong></td>
                                    <td><?= e($r['keterangan'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

