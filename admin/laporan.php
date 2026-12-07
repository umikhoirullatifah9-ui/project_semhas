nyu<?php
$page_title  = 'Laporan & Rekapitulasi Data UKM Olahraga';
$active_menu = 'laporan';
require_once __DIR__ . '/header.php';

// Rekap Kehadiran per Anggota
$q_rekap_absen = mysqli_query($conn, "
    SELECT a.npm, a.nama_lengkap, d.nama_divisi, j.nama_jabatan,
           SUM(CASE WHEN ab.status_kehadiran='Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
           SUM(CASE WHEN ab.status_kehadiran='Izin' THEN 1 ELSE 0 END) AS jml_izin,
           SUM(CASE WHEN ab.status_kehadiran='Sakit' THEN 1 ELSE 0 END) AS jml_sakit,
           SUM(CASE WHEN ab.status_kehadiran='Alpa' THEN 1 ELSE 0 END) AS jml_alpa,
           COUNT(ab.id_absensi) AS total_pertemuan
    FROM anggota a
    LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
    LEFT JOIN jabatan j ON a.id_jabatan = j.id_jabatan
    LEFT JOIN absensi ab ON a.id_anggota = ab.id_anggota
    GROUP BY a.id_anggota
    ORDER BY j.urutan ASC, a.nama_lengkap ASC
");

// Rekap Prestasi
$q_prestasi = mysqli_query($conn, "
    SELECT p.*, d.nama_divisi
    FROM prestasi p
    LEFT JOIN divisi d ON p.id_divisi = d.id_divisi
    ORDER BY p.tahun DESC, p.id_prestasi ASC
");
?>

<div class="panel no-print">
    <div class="panel-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <h3 style="font-size:17px;font-weight:700;color:var(--dark);">Cetak Laporan Resmi UKM Olahraga Politeknik Negeri Lampung</h3>
            <p style="font-size:13.5px;color:var(--text-muted);">Gunakan tombol cetak di samping untuk menyimpan laporan dalam format PDF atau mencetak langsung ke printer.</p>
        </div>
        <button onclick="window.print()" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-print"></i> Cetak Laporan / Simpan PDF
        </button>
    </div>
</div>

<!-- KOP SURAT LAPORAN (TAMPIL RAPI SAAT PRINT & LAYAR) -->
<div class="panel">
    <div class="panel-body">
        <div style="text-align:center;border-bottom:3px double #0f172a;padding-bottom:16px;margin-bottom:24px;">
            <h2 style="font-size:20px;font-weight:800;text-transform:uppercase;color:#0f172a;">UNIT KEGIATAN MAHASISWA (UKM) OLAHRAGA</h2>
            <h3 style="font-size:17px;font-weight:700;color:#1d4ed8;">POLITEKNIK NEGERI LAMPUNG</h3>
            <p style="font-size:12.5px;color:#475569;line-height:1.45;margin-top:4px;">
                Alamat Jalan.Soekarno-Hata No.10 Rajabasa Bandar Lampung Telepon 0721 703995, Faxcimile 0721 787309<br>
                Laman : <a href="http://www.polinela.ac.id/" style="color:#1d4ed8;text-decoration:underline;">www.polinela.ac.id</a><br>
                Komplek Politeknik Negeri Lampung, Telp. (082178483020), Kode Pos 35144
            </p>
        </div>

        <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">I. Rekapitulasi Kehadiran (Absensi) Anggota pada Latihan Rutin &amp; Program Kerja</h3>
        <div class="table-responsive" style="margin-bottom:32px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Anggota</th>
                        <th>Divisi</th>
                        <th>Jabatan</th>
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpa</th>
                        <th>Total Tercatat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($r = mysqli_fetch_assoc($q_rekap_absen)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= h($r['npm']) ?></strong></td>
                        <td><?= h($r['nama_lengkap']) ?></td>
                        <td><?= h($r['nama_divisi']) ?></td>
                        <td><?= h($r['nama_jabatan']) ?></td>
                        <td><span class="badge badge-success"><?= (int)$r['jml_hadir'] ?></span></td>
                        <td><span class="badge badge-info"><?= (int)$r['jml_izin'] ?></span></td>
                        <td><span class="badge badge-warning"><?= (int)$r['jml_sakit'] ?></span></td>
                        <td><span class="badge badge-danger"><?= (int)$r['jml_alpa'] ?></span></td>
                        <td><strong><?= (int)$r['total_pertemuan'] ?> Kegiatan</strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">II. Rekapitulasi Capaian Prestasi UKM Olahraga</h3>
        <div class="table-responsive" style="margin-bottom:32px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tahun</th>
                        <th>Nama Kejuaraan / Lomba</th>
                        <th>Peringkat</th>
                        <th>Tingkat</th>
                        <th>Divisi</th>
                        <th>Nama Peraih / Tim</th>
                        <th>Penyelenggara</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($q_prestasi)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= h($p['tahun']) ?></td>
                        <td><strong><?= h($p['nama_lomba']) ?></strong></td>
                        <td><?= h($p['peringkat']) ?></td>
                        <td><?= h($p['tingkat']) ?></td>
                        <td><?= h($p['nama_divisi']) ?></td>
                        <td><?= h($p['nama_peraih']) ?></td>
                        <td><?= h($p['penyelenggara']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div style="display:flex;justify-content:space-between;margin-top:40px;padding:0 24px;font-size:14px;">
            <div>
                <p>Mengetahui,</p>
                <p><strong>Dosen Pembimbing Proyek Mandiri</strong></p>
                <br><br><br>
                <p><strong><u>Dewi Kania Widayanti, S.Kom., M.Kom</u></strong><br>NIP. 19720624 200501 2 002</p>
            </div>
            <div>
                <p>Bandar Lampung, <?= tgl_indo(date('Y-m-d')) ?></p>
                <p><strong>Ketua Umum UKM Olahraga</strong></p>
                <br><br><br>
                <p><strong><u>Fajri Kurniawan</u></strong><br>NPM. 24781040</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

