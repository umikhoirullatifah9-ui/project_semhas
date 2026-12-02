<?php
/**
 * Halaman Notifikasi & Status SPT Anggota UKM Olahraga
 * Menampilkan progres tingkatan SPT pribadi (SPT 1 -> SPT 2 -> SPT 3),
 * nomor surat resmi, serta daftar notifikasi perubahan dan pengumuman SPT.
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_anggota();

$pageTitle  = 'Notifikasi & Status SPT';
$activeMenu = 'notifikasi_spt';

$idAnggota = (int)($_SESSION['id_anggota'] ?? 0);
$idUser    = (int)($_SESSION['user_id'] ?? 0);

// Fallback penautan id_anggota dari tabel users bila sesi belum menyimpannya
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

$profil = null;
$notifList = [];
$unreadCount = 0;

if ($idAnggota > 0) {
    $stP = $pdo->prepare("
        SELECT a.id_anggota, a.kode_anggota, a.npm, a.nama_lengkap, a.spt, a.no_surat, a.angkatan, d.nama_divisi
        FROM anggota a
        LEFT JOIN divisi d ON a.id_divisi = d.id_divisi
        WHERE a.id_anggota = :id
    ");
    $stP->execute([':id' => $idAnggota]);
    $profil = $stP->fetch();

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

$curSpt = ($profil && $profil['spt'] !== null) ? (int)$profil['spt'] : 0;

include dirname(__DIR__) . '/includes/header.php';
?>

<style>
.spt-progress-wrap {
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
    display: flex;
    align-items: center;
    gap: 12px;
}
.spt-step-box.passed {
    background: rgba(16, 185, 129, 0.12);
    border-color: rgba(16, 185, 129, 0.45);
}
.spt-step-box.current {
    background: rgba(37, 99, 235, 0.18);
    border-color: rgba(59, 130, 246, 0.7);
    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.25);
}
.spt-step-num {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 14px;
    flex-shrink: 0;
    background: rgba(148, 163, 184, 0.15);
    color: #94a3b8;
}
.spt-step-box.passed .spt-step-num {
    background: #10b981;
    color: #ffffff;
}
.spt-step-box.current .spt-step-num {
    background: #2563eb;
    color: #ffffff;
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
    transition: border-color 0.18s ease, background 0.18s ease;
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
@media (max-width: 768px) {
    .spt-progress-wrap {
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
        <h2>Notifikasi &amp; Status SPT Saya</h2>
        <p>Pantau progres tingkatan SPT (SPT 1 – SPT 3), nomor surat resmi, serta pemberitahuan dari Pengurus UKM.</p>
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
    <!-- Kartu Status & Progres SPT Saya -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-award" style="color:#38bdf8;"></i>
                <span>Status &amp; Progres SPT Pribadi</span>
            </h3>
            <div>
                <?php if ($curSpt > 0): ?>
                    <?php $sptCls = $curSpt === 3 ? 'badge-success' : ($curSpt === 2 ? 'badge-info' : 'badge-warning'); ?>
                    <span class="badge <?= $sptCls ?>" style="font-size:13px;padding:6px 12px;">SPT <?= $curSpt ?> Aktif</span>
                <?php else: ?>
                    <span class="badge badge-secondary" style="font-size:13px;padding:6px 12px;">Belum SPT</span>
                <?php endif; ?>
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
                        <?= !empty($profil['no_surat']) ? e($profil['no_surat']) : 'Belum diterbitkan' ?>
                    </div>
                </div>
            </div>

            <div class="spt-progress-wrap">
                <?php
                $stepsInfo = [
                    1 => ['label' => 'SPT 1 (Dasar)', 'desc' => 'Tahap awal kaderisasi anggota'],
                    2 => ['label' => 'SPT 2 (Lanjut)', 'desc' => 'Pengukuhan anggota aktif lanjutan'],
                    3 => ['label' => 'SPT 3 (Penuh)', 'desc' => 'Sertifikasi & nomor surat penuh'],
                ];
                foreach ($stepsInfo as $lvl => $info):
                    $stepCls = '';
                    $stepStatus = 'Belum dicapai';
                    if ($curSpt > $lvl) {
                        $stepCls = 'passed';
                        $stepStatus = 'Selesai';
                    } elseif ($curSpt === $lvl) {
                        $stepCls = 'current';
                        $stepStatus = 'Tingkat saat ini';
                    }
                ?>
                    <div class="spt-step-box <?= $stepCls ?>">
                        <div class="spt-step-num">
                            <?php if ($curSpt > $lvl): ?>
                                <i class="fa-solid fa-check"></i>
                            <?php else: ?>
                                <?= $lvl ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div style="font-weight:700;color:#ffffff;font-size:13.5px;"><?= e($info['label']) ?></div>
                            <div style="font-size:12px;color:#94a3b8;"><?= e($info['desc']) ?></div>
                            <div style="font-size:11px;margin-top:3px;font-weight:600;color:<?= $curSpt >= $lvl ? '#34d399' : '#64748b' ?>;">
                                <?= e($stepStatus) ?>
                            </div>
                        </div>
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
                    <span style="font-size:13px;">Pemberitahuan otomatis akan muncul di sini setiap kali Pengurus/Admin memperbarui status SPT, menerbitkan nomor surat, atau mengirim pengumuman SPT.</span>
                </div>
            <?php else: ?>
                <?php foreach ($notifList as $n): ?>
                    <?php $isUnread = (int)$n['is_read'] === 0; ?>
                    <div class="notif-item-card <?= $isUnread ? 'unread' : '' ?>">
                        <div style="min-width:0;flex:1;">
                            <div class="notif-item-meta">
                                <?php if ($isUnread): ?>
                                    <span class="badge badge-danger">Baru</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Sudah dibaca</span>
                                <?php endif; ?>

                                <?php if ($n['spt_baru'] !== null): ?>
                                    <span class="badge badge-primary">SPT <?= (int)$n['spt_baru'] ?></span>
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
