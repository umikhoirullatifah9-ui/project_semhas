<?php
/**
 * Halaman Notifikasi, Status Sanksi SPT & Monitoring Kehadiran (Pasal 4)
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();
require_once BACKEND_PATH . '/helpers/spt_helper.php';

$pageTitle  = 'Notifikasi & Status SPT';
$activeMenu = 'notifikasi_spt';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idUser    = (int)($_SESSION['user_id'] ?? 0);

if ($idAnggota <= 0 && $idUser > 0) {
    $stUserAgt = $pdo->prepare("SELECT id_anggota FROM users WHERE id_user = :uid LIMIT 1");
    $stUserAgt->execute([':uid' => $idUser]);
    $linkedId = (int)$stUserAgt->fetchColumn();
    if ($linkedId > 0) {
        $idAnggota = $linkedId;
        $_SESSION['id_anggota'] = $linkedId;
    }
}

// Handler Tandai Dibaca / Tandai Semua Dibaca (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($idAnggota > 0 && $action === 'mark_read') {
        $idNotif = (int)($_POST['id_notif'] ?? 0);
        if ($idNotif > 0) {
            $upd = $pdo->prepare("UPDATE notifikasi_spt SET is_read = 1 WHERE id_notif = :nid AND id_anggota = :aid");
            $upd->execute([':nid' => $idNotif, ':aid' => $idAnggota]);
            set_flash('success', 'Notifikasi SPT ditandai telah dibaca.');
        }
    } elseif ($idAnggota > 0 && $action === 'mark_all_read') {
        $updAll = $pdo->prepare("UPDATE notifikasi_spt SET is_read = 1 WHERE id_anggota = :aid AND is_read = 0");
        $updAll->execute([':aid' => $idAnggota]);
        set_flash('success', 'Semua notifikasi SPT telah ditandai dibaca.');
    }

    header('Location: notifikasi_spt.php');
    exit;
}

$profil          = null;
$notifList       = [];
$unreadCount     = 0;
$alpaProker      = 0;
$alpaLatihan     = 0;
$ketentuanPasal4 = daftar_ketentuan_spt();
$rentangEval     = rentang_setengah_periode_spt('6bulan');

if ($idAnggota > 0) {
    $stP = $pdo->prepare("
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.spt, a.no_surat,
               a.alasan_spt, a.tanggal_spt, a.status_keanggotaan, a.angkatan, d.nama_divisi
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        WHERE a.id_anggota = :id
    ");
    $stP->execute([':id' => $idAnggota]);
    $profil = $stP->fetch();

    $pelMap = hitung_pelanggaran_spt_anggota($pdo, $idAnggota, '6bulan');
    if (isset($pelMap[$idAnggota])) {
        $alpaProker  = (int)$pelMap[$idAnggota]['alpa_proker'];
        $alpaLatihan = (int)$pelMap[$idAnggota]['alpa_latihan'];
    }

    $stN = $pdo->prepare("
        SELECT *
        FROM notifikasi_spt
        WHERE id_anggota = :id
        ORDER BY is_read ASC, created_at DESC, id_notif DESC
    ");
    $stN->execute([':id' => $idAnggota]);
    $notifList = $stN->fetchAll();

    foreach ($notifList as $nItem) {
        if ((int)$nItem['is_read'] === 0) {
            $unreadCount++;
        }
    }
}

$curSpt   = ($profil && $profil['spt'] !== null) ? (int)$profil['spt'] : 0;
$curBadge = badge_spt_attrs($curSpt > 0 ? $curSpt : null);

include dirname(__DIR__) . '/includes/header.php';
?>

<style>
.spt-monitor-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 14px;
    margin-top: 16px;
}
.spt-monitor-card {
    background: rgba(15, 23, 42, 0.55);
    border: 1px solid rgba(148, 163, 184, 0.22);
    border-radius: 12px;
    padding: 16px;
}
.spt-pasal4-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-top: 16px;
}
.spt-step-box {
    background: rgba(15, 23, 42, 0.55);
    border: 1px solid rgba(148, 163, 184, 0.2);
    border-radius: 12px;
    padding: 14px 16px;
}
.spt-step-box.active-sanction-1 {
    background: rgba(245, 158, 11, 0.12);
    border-color: rgba(245, 158, 11, 0.65);
}
.spt-step-box.active-sanction-2 {
    background: rgba(249, 115, 22, 0.14);
    border-color: rgba(249, 115, 22, 0.7);
}
.spt-step-box.active-sanction-3 {
    background: rgba(239, 68, 68, 0.14);
    border-color: rgba(239, 68, 68, 0.7);
}
.notif-item-card {
    background: rgba(15, 23, 42, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 16px 18px;
    margin-bottom: 12px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
}
.notif-item-card.unread {
    background: rgba(37, 99, 235, 0.12);
    border-color: rgba(59, 130, 246, 0.55);
}
.notif-item-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 6px;
}
@media (max-width: 900px) {
    .spt-pasal4-grid {
        grid-template-columns: 1fr;
    }
    .notif-item-card {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<div class="page-header-bar">
    <div>
        <h2>Notifikasi &amp; Status Sanksi SPT</h2>
        <p>Pantau status SPT (SPT 1, SPT 2, SPT 3 / Pemecatan), catatan Alpa sesuai Pasal 4, dan pemberitahuan dari Pengurus UKM.</p>
    </div>
    <div class="action-btns">
        <?php if ($unreadCount > 0): ?>
            <form method="POST" action="notifikasi_spt.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check-double"></i> Tandai Semua Dibaca (<?= $unreadCount ?>)
                </button>
            </form>
        <?php endif; ?>
        <a href="dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>
</div>

<?php if (!$profil): ?>
    <div class="alert alert-warning">Akun Anda belum ditautkan dengan data induk anggota. Silakan hubungi Admin/Pengurus UKM.</div>
<?php else: ?>
    <!-- Kartu Status Sanksi SPT & Monitoring Kehadiran (Pasal 4) -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-scale-balanced" style="color:#38bdf8;"></i>
                <span>Status Sanksi SPT &amp; Monitoring Kehadiran (Pasal 4)</span>
            </h3>
            <div>
                <span class="badge <?= e($curBadge['class']) ?>" style="font-size:13px;padding:6px 12px;<?= e($curBadge['style']) ?>">
                    <?= e($curBadge['label']) ?>
                </span>
            </div>
        </div>
        <div class="card-body">
            <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;justify-content:space-between;">
                <div>
                    <div style="font-size:15px;font-weight:700;color:#ffffff;"><?= e($profil['nama_lengkap']) ?></div>
                    <div style="font-size:13px;color:#94a3b8;margin-top:2px;">
                        <?= e($profil['kode_anggota']) ?> &bull; NPM <?= e($profil['npm']) ?> &bull; <?= e($profil['nama_divisi'] ?? 'UKM Olahraga') ?>
                    </div>
                </div>
                <div style="text-align:left;">
                    <div style="font-size:11.5px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.4px;">No. Surat SPT</div>
                    <div style="font-family:monospace;font-size:14px;font-weight:700;color:#f8fafc;">
                        <?= !empty($profil['no_surat']) ? e($profil['no_surat']) : '-' ?>
                    </div>
                </div>
            </div>

            <?php if ($curSpt > 0): ?>
                <div style="margin-top:14px;padding:12px 14px;border-radius:10px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#fecaca;font-size:13px;">
                    <strong>Status Aktif: <?= e($curBadge['label']) ?></strong>
                    <?php if (!empty($profil['tanggal_spt'])): ?>
                        <span style="color:#fca5a5;"> &bull; Ditetapkan: <?= format_tanggal($profil['tanggal_spt']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($profil['alasan_spt'])): ?>
                        <div style="margin-top:4px;color:#f8fafc;">Alasan / Dasar Sanksi: <?= e($profil['alasan_spt']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Indikator Monitoring Alpa Program Kerja & Latihan Rutin -->
            <div class="spt-monitor-grid">
                <div class="spt-monitor-card">
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Alpa Program Kerja (1 Periode)</div>
                    <div style="display:flex;align-items:baseline;justify-content:space-between;margin-top:6px;">
                        <span style="font-size:26px;font-weight:800;color:<?= $alpaProker >= 4 ? '#f87171' : ($alpaProker >= 2 ? '#fbbf24' : '#34d399') ?>;">
                            <?= $alpaProker ?> kali
                        </span>
                        <span style="font-size:11.5px;color:#94a3b8;">Ambang: 2 (SPT 1) &bull; 3 (SPT 2) &bull; 4 (SPT 3)</span>
                    </div>
                    <div style="height:6px;border-radius:999px;background:rgba(148,163,184,0.18);margin-top:8px;overflow:hidden;">
                        <div style="height:100%;width:<?= min(100, round(($alpaProker / 4) * 100)) ?>%;background:<?= $alpaProker >= 4 ? '#ef4444' : ($alpaProker >= 2 ? '#f59e0b' : '#10b981') ?>;"></div>
                    </div>
                </div>

                <div class="spt-monitor-card">
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;">Alpa Latihan Rutin (Setengah Periode)</div>
                    <div style="display:flex;align-items:baseline;justify-content:space-between;margin-top:6px;">
                        <span style="font-size:26px;font-weight:800;color:<?= $alpaLatihan >= 10 ? '#f87171' : ($alpaLatihan >= 5 ? '#fbbf24' : '#34d399') ?>;">
                            <?= $alpaLatihan ?> kali
                        </span>
                        <span style="font-size:11.5px;color:#94a3b8;">Ambang: 5 (SPT 1) &bull; 7 (SPT 2) &bull; 10 (SPT 3)</span>
                    </div>
                    <div style="height:6px;border-radius:999px;background:rgba(148,163,184,0.18);margin-top:8px;overflow:hidden;">
                        <div style="height:100%;width:<?= min(100, round(($alpaLatihan / 10) * 100)) ?>%;background:<?= $alpaLatihan >= 10 ? '#ef4444' : ($alpaLatihan >= 5 ? '#f59e0b' : '#10b981') ?>;"></div>
                    </div>
                    <div style="font-size:11px;color:#64748b;margin-top:4px;"><?= e($rentangEval['label']) ?></div>
                </div>
            </div>

            <!-- 3 Kartu Ketentuan Resmi Pasal 4 Sanksi Anggota -->
            <div style="margin-top:18px;font-size:12.5px;font-weight:700;color:#cbd5e1;text-transform:uppercase;letter-spacing:0.4px;">
                Ketentuan Pasal 4 — Sanksi Anggota UKM Olahraga Polinela
            </div>
            <div class="spt-pasal4-grid">
                <?php foreach ($ketentuanPasal4 as $lvl => $rule): ?>
                    <?php
                    $isMySpt  = ($curSpt === $lvl);
                    $boxCls   = $isMySpt ? ('active-sanction-' . $lvl) : '';
                    $lvlBadge = badge_spt_attrs($lvl);
                    ?>
                    <div class="spt-step-box <?= e($boxCls) ?>">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                            <span class="badge <?= e($lvlBadge['class']) ?>" style="<?= e($lvlBadge['style']) ?>">
                                <?= $lvl ?>. <?= e($rule['judul']) ?>
                            </span>
                            <?php if ($isMySpt): ?>
                                <span style="font-size:11px;font-weight:700;color:#f8fafc;">Status Saat Ini</span>
                            <?php endif; ?>
                        </div>
                        <ol style="margin:0;padding-left:16px;font-size:12px;color:#cbd5e1;line-height:1.5;" type="a">
                            <?php foreach ($rule['poin'] as $subTeks): ?>
                                <li style="margin-bottom:4px;"><?= e($subTeks) ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Kotak Notifikasi SPT -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-bell" style="color:#fbbf24;"></i>
                <span>Kotak Notifikasi SPT</span>
            </h3>
            <span class="badge <?= $unreadCount > 0 ? 'badge-warning' : 'badge-secondary' ?>">
                <?= $unreadCount ?> Belum Dibaca &bull; <?= count($notifList) ?> Total
            </span>
        </div>
        <div class="card-body">
            <?php if (empty($notifList)): ?>
                <div style="text-align:center;padding:36px 16px;color:#94a3b8;">
                    <i class="fa-regular fa-bell-slash" style="font-size:36px;margin-bottom:10px;display:block;color:#64748b;"></i>
                    <strong style="display:block;color:#e2e8f0;margin-bottom:4px;">Belum ada notifikasi SPT saat ini</strong>
                    <span style="font-size:13px;">Pemberitahuan otomatis akan muncul di sini apabila terdapat pemberian sanksi SPT, pembaruan nomor surat, atau pengumuman pembinaan dari Pengurus/Admin.</span>
                </div>
            <?php else: ?>
                <?php foreach ($notifList as $n): ?>
                    <?php
                    $isUnread = (int)$n['is_read'] === 0;
                    $nSpt     = $n['spt_baru'] !== null ? (int)$n['spt_baru'] : null;
                    $nBadge   = badge_spt_attrs($nSpt);
                    ?>
                    <div class="notif-item-card <?= $isUnread ? 'unread' : '' ?>">
                        <div style="min-width:0;flex:1;">
                            <div class="notif-item-meta">
                                <?php if ($isUnread): ?>
                                    <span class="badge badge-danger">Baru</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Sudah dibaca</span>
                                <?php endif; ?>

                                <?php if ($nSpt !== null): ?>
                                    <span class="badge <?= e($nBadge['class']) ?>" style="<?= e($nBadge['style']) ?>"><?= e($nBadge['label']) ?></span>
                                <?php endif; ?>

                                <?php if (!empty($n['no_surat'])): ?>
                                    <span class="badge badge-info" style="font-family:monospace;">No. Surat: <?= e($n['no_surat']) ?></span>
                                <?php endif; ?>

                                <span style="font-size:11.5px;color:#94a3b8;">
                                    <i class="fa-regular fa-clock"></i> <?= date('d M Y, H:i', strtotime($n['created_at'])) ?> WIB
                                </span>
                            </div>
                            <h4 style="margin:0 0 6px;font-size:15px;font-weight:700;color:#ffffff;"><?= e($n['judul']) ?></h4>
                            <p style="margin:0;font-size:13.5px;color:#cbd5e1;line-height:1.55;"><?= nl2br(e($n['pesan'])) ?></p>
                        </div>

                        <?php if ($isUnread): ?>
                            <form method="POST" action="notifikasi_spt.php" style="flex-shrink:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id_notif" value="<?= (int)$n['id_notif'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline" style="white-space:nowrap;">
                                    <i class="fa-solid fa-check"></i> Tandai Dibaca
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
