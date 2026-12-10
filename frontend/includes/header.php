<?php
/**
 * Header Layout Global Dashboard (Admin & Anggota)
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 * Tema: Midnight Navy & Royal Blue Glassmorphism (Polinela Sport Hub)
 */

$pageTitle  = $pageTitle ?? 'Dashboard - UKM Olahraga';
$activeMenu = $activeMenu ?? 'dashboard';
$flash      = get_flash();
$baseUrl    = (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL : '/ukm-olahraga';
$logoUrl    = $baseUrl . '/assets/img/logo-ukm-olahraga.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | UKM Olahraga Politeknik Negeri Lampung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= function_exists('asset_url') ? asset_url('assets/css/style.css') : ($baseUrl . '/assets/css/style.css?v=1') ?>">
    <link rel="stylesheet" href="<?= function_exists('asset_url') ? asset_url('assets/css/dashboard.css') : ($baseUrl . '/assets/css/dashboard.css?v=1') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="app-body">
    <div class="app-layout" id="appLayout">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="app-main">
            <?php include __DIR__ . '/navbar.php'; ?>
            <main class="app-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" id="flashAlert">
                        <div>
                            <strong><?= $flash['type'] === 'success' ? 'Berhasil!' : ($flash['type'] === 'danger' ? 'Perhatian!' : 'Informasi:') ?></strong>
                            <span><?= e($flash['message']) ?></span>
                        </div>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                <?php endif; ?>
