<?php
/**
 * Halaman Informasi & Riwayat Absensi Pribadi Anggota
 * Hanya menampilkan data absensi milik anggota yang sedang login.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Riwayat Absensi Saya';
$activeMenu = 'riwayat_absensi';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$tipeFilter = trim($_GET['tipe'] ?? '');

$riwayatList = [];
if ($idAnggota > 0) {
    $where = ["ab.id_anggota = :id"];
    $params = [':id' => $idAnggota];

    if ($tipeFilter !== '') {
        $where[] = "ab.tipe_absensi = :tipe";
        $params[':tipe'] = $tipeFilter;
    }

    $wSql = 'WHERE ' . implode(' AND ', $where);
    $stmt = $pdo->prepare("
        SELECT ab.*, k.kode_kegiatan, k.nama_kegiatan, k.tanggal, k.lokasi, k.waktu_mulai, k.waktu_selesai
        FROM absensi ab
        INNER JOIN kegiatan k ON ab.id_kegiatan = k.id_kegiatan
        {$wSql}
        ORDER BY k.tanggal DESC, ab.id_absensi DESC
    ");
    $stmt->execute($params);
    $riwayatList = $stmt->fetchAll();
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="page-header-bar">
    <div>
        <h2>Riwayat Absensi &amp; Kehadiran Saya</h2>
        <p>Rekam jejak kehadiran Anda pada kegiatan Latihan Rutin, Kumpulan, maupun Program Kerja UKM Olahraga.</p>
    </div>
    <div class="action-btns" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="absen_latihan.php" class="btn btn-primary"><i class="fa-solid fa-person-running"></i> Buka Absen Latihan</a>
        <a href="absen_kumpulan.php" class="btn btn-outline"><i class="fa-solid fa-users-rectangle"></i> Buka Absen Kumpulan</a>
        <a href="absen_proker.php" class="btn btn-navy"><i class="fa-solid fa-clipboard-check"></i> Buka Absen Proker</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Kegiatan</th>
                    <th>Kode &amp; Nama Kegiatan</th>
                    <th>Kategori Absensi</th>
                    <th>Lokasi</th>
                    <th>Status Kehadiran</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatList)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;">Belum ada catatan riwayat absensi untuk akun Anda.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayatList as $i => $rw): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div><?= format_tanggal($rw['tanggal'], true) ?></div>
                                <div style="font-size:12px;color:#64748b;"><?= substr($rw['waktu_mulai'], 0, 5) ?> - <?= substr($rw['waktu_selesai'], 0, 5) ?> WIB</div>
                            </td>
                            <td>
                                <strong><?= e($rw['nama_kegiatan']) ?></strong>
                                <div style="font-size:12px;color:#2563eb;"><?= e($rw['kode_kegiatan']) ?></div>
                            </td>
                            <td><span class="badge badge-primary"><?= e($rw['tipe_absensi']) ?></span></td>
                            <td><?= e($rw['lokasi']) ?></td>
                            <td>
                                <?php
                                $bClass = 'badge-secondary';
                                if ($rw['status_kehadiran'] === 'Hadir') $bClass = 'badge-success';
                                elseif ($rw['status_kehadiran'] === 'Izin') $bClass = 'badge-info';
                                elseif ($rw['status_kehadiran'] === 'Sakit') $bClass = 'badge-warning';
                                elseif ($rw['status_kehadiran'] === 'Alpa') $bClass = 'badge-danger';
                                ?>
                                <span class="badge <?= $bClass ?>"><?= e($rw['status_kehadiran']) ?></span>
                            </td>
                            <td><?= e($rw['keterangan'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

