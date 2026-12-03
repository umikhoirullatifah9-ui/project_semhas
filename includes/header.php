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
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        /* ==========================================================================
           POLINELA SPORT HUB - MASTER DASHBOARD STYLESHEET
           Tema: Midnight Navy (#0b1326), Slate (#131b2e), Royal Blue (#2563eb)
           ========================================================================== */
        :root {
            --bg-canvas: #0b1326;
            --surface-container-low: #131b2e;
            --surface-container: #171f33;
            --surface-container-high: #222a3d;
            --surface-container-highest: #2d3449;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: #38bdf8;
            --text-main: #dae2fd;
            --text-muted: #94a3b8;
            --border-glass: rgba(255, 255, 255, 0.08);
            --border-hover: rgba(59, 130, 246, 0.4);
            --sidebar-width: 260px;
            --navbar-height: 64px;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 14px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            overflow-x: clip;
        }

        body.app-body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: var(--text-main);
            background-color: var(--bg-canvas);
            -webkit-font-smoothing: antialiased;
            overflow-x: clip;
        }

        body.sidebar-open {
            overflow: hidden;
        }

        /* Dark Scrollbar Polish for Laptop & Tables */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(11, 19, 38, 0.5);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.25);
            border-radius: 999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.45);
        }

        /* STRICT SVG CONSTRAINTS TO PREVENT ICON OVERFLOW */
        svg {
            max-width: 100%;
            height: auto;
        }
        svg.nav-icon {
            width: 18px !important;
            height: 18px !important;
            min-width: 18px;
            min-height: 18px;
            flex-shrink: 0;
        }

        /* 1. LAYOUT GRID */
        .app-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
            overflow-x: clip;
        }

        /* 2. SIDEBAR */
        .app-sidebar {
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            background: #0d162b;
            border-right: 1px solid rgba(255, 255, 255, 0.07);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1000;
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-brand {
            height: var(--navbar-height);
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            background: rgba(11, 19, 38, 0.5);
        }

        .sidebar-brand-link {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #ffffff;
        }

        .sidebar-brand-text {
            display: flex;
            flex-direction: column;
        }

        .sidebar-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 800;
            font-size: 14.5px;
            letter-spacing: 0.5px;
            color: #ffffff;
            line-height: 1.2;
        }

        .sidebar-subtitle {
            font-size: 11px;
            color: #38bdf8;
            font-weight: 500;
        }

        .sidebar-close-btn {
            display: none;
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 22px;
            cursor: pointer;
            padding: 4px;
        }

        .sidebar-menu-wrap {
            flex: 1;
            overflow-y: auto;
            padding: 14px 10px;
        }

        .sidebar-menu-wrap::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-menu-wrap::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .sidebar-section-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: #64748b;
            padding: 12px 12px 6px;
            text-transform: uppercase;
        }

        .sidebar-nav {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .sidebar-item {
            margin-bottom: 3px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            border-radius: var(--radius-md);
            color: #94a3b8;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }

        .sidebar-link.active {
            background: linear-gradient(90deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
        }

        .sidebar-footer {
            padding: 12px 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            background: rgba(11, 19, 38, 0.4);
        }

        .sidebar-user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 8px 10px;
        }

        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #2563eb;
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .user-meta-small {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex: 1;
        }

        .user-name-small {
            font-size: 12.5px;
            font-weight: 600;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-sub-small {
            font-size: 10.5px;
            color: #94a3b8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .online-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
            display: inline-block;
        }

        .sidebar-logout-icon {
            color: #94a3b8;
            padding: 6px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .sidebar-logout-icon:hover {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.12);
        }

        /* 3. MAIN WRAPPER */
        .app-main {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            width: calc(100% - var(--sidebar-width));
            max-width: calc(100% - var(--sidebar-width));
            background: var(--bg-canvas);
            min-height: 100vh;
            overflow-x: clip;
        }

        /* 4. NAVBAR TOPBAR */
        .app-navbar {
            height: var(--navbar-height);
            background: rgba(13, 22, 43, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .btn-sidebar-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            width: 38px;
            height: 38px;
            padding: 0;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .btn-sidebar-toggle:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(56, 189, 248, 0.45);
        }

        .navbar-page-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .navbar-page-title {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .navbar-date {
            font-size: 11.5px;
            color: #94a3b8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tag-semester {
            color: #38bdf8;
            font-weight: 600;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .navbar-notif-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            text-decoration: none;
            flex-shrink: 0;
            transition: all 0.18s ease;
        }
        .navbar-notif-btn:hover {
            background: rgba(37, 99, 235, 0.2);
            border-color: rgba(56, 189, 248, 0.45);
            color: #ffffff;
        }
        .navbar-notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 999px;
            background: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.5);
        }

        .navbar-cabor-badge {
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .pulse-indicator {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 8px #10b981;
        }

        .role-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-pill-admin {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .role-pill-anggota {
            background: rgba(37, 99, 235, 0.18);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.35);
        }

        .user-profile-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 8px;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #38bdf8);
            color: #ffffff;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.4);
        }

        .user-meta {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
            line-height: 1.2;
        }

        .user-sub {
            font-size: 11px;
            color: #94a3b8;
        }

        /* 5. APP CONTENT */
        .app-content {
            padding: 24px;
            flex: 1;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* 6. ALERTS */
        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13.5px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #a7f3d0;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fecaca;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fde68a;
        }

        .alert-info {
            background: rgba(56, 189, 248, 0.14);
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: #bae6fd;
        }

        .alert-close {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 20px;
            cursor: pointer;
            padding: 0 6px;
        }

        /* 7. CARDS & GLASS PANELS */
        .app-body h1, .app-body h2, .app-body h3, .app-body h4, .app-body h5, .app-body h6 {
            color: #ffffff;
        }

        .card {
            background: var(--surface-container-low);
            border: 1px solid var(--border-glass);
            border-radius: var(--radius-lg);
            padding: 22px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px -6px rgba(0, 0, 0, 0.32);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: var(--text-main);
            max-width: 100%;
            min-width: 0;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-glass);
            background: transparent !important;
        }

        .card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-subtitle {
            font-size: 12.5px;
            color: #94a3b8;
            margin: 4px 0 0;
        }

        /* 8. BUTTONS */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.18s ease;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .btn:focus-visible {
            outline: 2px solid #38bdf8;
            outline-offset: 2px;
        }
        .btn:active {
            transform: translateY(0) !important;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }
        .btn-primary:hover {
            background: var(--primary-hover);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.45);
        }

        .btn-success {
            background: #059669;
            color: #ffffff;
            border-color: rgba(16, 185, 129, 0.35);
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
        }
        .btn-success:hover {
            background: #047857;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: #dc2626;
            color: #ffffff;
            border-color: rgba(239, 68, 68, 0.35);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28);
        }
        .btn-danger:hover {
            background: #b91c1c;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: #d97706;
            color: #ffffff;
            border-color: rgba(245, 158, 11, 0.4);
        }
        .btn-warning:hover {
            background: #b45309;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-outline {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-main);
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.4);
            color: #ffffff;
        }

        .btn-navy {
            background: #1e293b;
            color: #ffffff;
            border: 1px solid #334155;
        }
        .btn-navy:hover {
            background: #334155;
            color: #ffffff;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 8px;
        }

        .btn-lg {
            padding: 12px 24px;
            font-size: 14.5px;
            border-radius: 11px;
        }

        .btn-block {
            width: 100%;
        }

        /* 9. TABLES */
        .table-responsive {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: var(--radius-md);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
            background: transparent !important;
        }

        .table thead,
        .table tbody,
        .table tr {
            background: transparent !important;
        }

        .table th {
            text-align: left;
            padding: 12px 14px;
            background: rgba(11, 19, 38, 0.65) !important;
            color: #94a3b8;
            font-weight: 600;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-glass);
            white-space: nowrap;
        }

        .table td {
            padding: 13px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            color: var(--text-main);
            background: transparent !important;
            vertical-align: middle;
        }

        .table tbody tr:hover,
        .table tbody tr:hover td,
        .table tr:hover td {
            background: rgba(37, 99, 235, 0.08) !important;
        }

        .table td strong {
            color: #f8fafc;
        }

        /* 10. BADGES */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .badge-info {
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .badge-primary {
            background: rgba(37, 99, 235, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(37, 99, 235, 0.3);
        }

        .badge-secondary {
            background: rgba(148, 163, 184, 0.16);
            color: #cbd5e1;
            border: 1px solid rgba(148, 163, 184, 0.3);
        }

        /* 11. PAGE HEADER BAR & ACTION BUTTONS */
        .page-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }
        .page-header-bar h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 4px;
        }
        .page-header-bar p {
            font-size: 13.5px;
            color: #94a3b8;
            margin: 0;
        }
        .action-btns {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* 12. FORMS & INPUTS */
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
        }
        .form-control, .form-select {
            width: 100%;
            height: 44px;
            padding: 10px 14px;
            border-radius: var(--radius-md);
            background: #111a2e;
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-size: 13.5px;
            font-family: inherit;
            outline: none;
            transition: all 0.15s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
        }
        select.form-control option, .form-select option {
            background-color: #0f172a;
            color: #f8fafc;
        }
        input[type="file"].form-control {
            height: auto;
            padding: 8px 12px;
            line-height: 1.4;
        }
        input[type="file"].form-control::file-selector-button {
            background: rgba(37, 99, 235, 0.22);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 7px;
            padding: 6px 12px;
            margin-right: 12px;
            font-weight: 600;
            font-size: 12.5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        input[type="file"].form-control::file-selector-button:hover {
            background: #2563eb;
            color: #ffffff;
        }
        textarea.form-control {
            height: auto;
            min-height: 90px;
        }

        /* 13. GRID HELPERS */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--surface-container-low);
            border: 1px solid var(--border-glass);
            border-radius: var(--radius-lg);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            border-color: rgba(59, 130, 246, 0.45);
            box-shadow: 0 10px 24px -8px rgba(15, 23, 42, 0.55);
        }
        .stat-card > .stat-icon:first-child + div {
            flex: 1;
            min-width: 0;
        }
        .stat-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .stat-label {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .stat-value {
            font-family: 'Poppins', sans-serif;
            font-size: 26px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.1;
        }
        .stat-desc, .stat-sub {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 3px;
        }
        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .stat-icon-emerald, .stat-icon.green { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.28); }
        .stat-icon-blue, .stat-icon.blue       { background: rgba(37, 99, 235, 0.18); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }
        .stat-icon-amber, .stat-icon.orange    { background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.28); }
        .stat-icon-navy, .stat-icon.purple     { background: rgba(99, 102, 241, 0.18); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.3); }
        .stat-icon.red                         { background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.28); }

        /* 14. RESPONSIVE BREAKPOINTS */
        @media (max-width: 992px) {
            .app-sidebar {
                transform: translateX(-100%);
                box-shadow: 4px 0 24px rgba(0, 0, 0, 0.6);
            }
            .app-sidebar.open {
                transform: translateX(0);
            }
            .sidebar-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(11, 19, 38, 0.7);
                backdrop-filter: blur(4px);
                z-index: 998;
            }
            .sidebar-backdrop.show {
                display: block;
            }
            .sidebar-close-btn {
                display: block;
            }
            .app-main {
                margin-left: 0;
                width: 100%;
                max-width: 100%;
            }
            .btn-sidebar-toggle {
                display: inline-flex;
            }
            .navbar-cabor-badge {
                display: none;
            }
            .grid-2 {
                grid-template-columns: 1fr !important;
            }
        }

        @media (max-width: 768px) {
            .app-navbar {
                height: 60px;
                padding: 0 14px;
            }
            .navbar-page-title {
                font-size: 15px;
            }
            .navbar-date,
            .user-meta,
            .role-pill {
                display: none;
            }
            .app-content {
                padding: 14px;
            }
            .card {
                padding: 16px;
                margin-bottom: 16px;
            }
            .page-header-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                margin-bottom: 18px;
            }
            .page-header-bar h2 {
                font-size: 19px;
            }
            .page-header-bar .action-btns {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }
            .page-header-bar .action-btns .btn {
                flex: 1 1 auto;
                justify-content: center;
            }
            .form-grid {
                grid-template-columns: 1fr !important;
                gap: 14px;
            }
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
                padding: 14px;
                gap: 10px;
            }
            .filter-group {
                flex: 1 1 100% !important;
                min-width: 0 !important;
                width: 100%;
            }
            .filter-bar .action-btns {
                width: 100%;
                display: flex;
                gap: 8px;
            }
            .filter-bar .action-btns .btn {
                flex: 1;
                justify-content: center;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 12px;
            }
            .card-header {
                flex-wrap: wrap;
                gap: 10px;
            }
            .table th, .table td {
                padding: 10px 10px;
                font-size: 12.5px;
            }
            .spt-modal-box {
                max-height: 90vh;
                overflow-y: auto;
                padding: 18px !important;
            }
            .app-footer {
                flex-direction: column;
                text-align: center;
                gap: 6px;
                padding: 14px 16px !important;
            }
        }

        @media (max-width: 576px) {
            .app-content {
                padding: 12px;
            }
            .card {
                padding: 14px;
                border-radius: 14px;
            }
            .card-header {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .card-header .btn,
            .card-header form,
            .card-header select {
                width: 100%;
            }
            .page-header-bar h2 {
                font-size: 18px;
            }
            .page-header-bar .action-btns .btn {
                width: 100%;
                flex: 1 1 100%;
            }
            .stats-grid {
                grid-template-columns: 1fr !important;
                gap: 10px;
            }
            .stat-card {
                padding: 14px 16px;
            }
            .stat-value {
                font-size: 22px;
            }
            .user-profile-chip {
                padding-left: 0;
                border-left: none;
            }
            .form-control, .form-select {
                font-size: 14px;
            }
            .absensi-status-group {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 6px;
            }
            .absensi-radio-label {
                justify-content: center;
                padding: 8px 10px;
                font-size: 12px;
            }
        }

        /* 15. PRINT / CETAK PDF */
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        @media print {
            html, body, body.app-body {
                background: #ffffff !important;
                color: #000000 !important;
                overflow: visible !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 9pt !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .app-sidebar, .sidebar-backdrop, .app-navbar, .app-footer,
            .no-print, .filter-bar, .action-btns, .alert, .btn-sidebar-toggle {
                display: none !important;
            }
            .app-layout, .app-main, .app-content {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                overflow: visible !important;
            }
            .card, .card-body {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 0 10px 0 !important;
                padding: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #ffffff !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                color: #000000 !important;
                overflow: visible !important;
            }
            .card-header {
                display: block !important;
                padding: 0 0 6px 0 !important;
                margin: 0 0 8px 0 !important;
                border-bottom: 1px solid #cbd5e1 !important;
                background: #ffffff !important;
            }
            .app-body h1, .app-body h2, .app-body h3, .app-body h4, .app-body h5, .app-body h6,
            .card-title, .card-subtitle, .page-header-bar p, .print-header, .print-header * {
                color: #000000 !important;
            }
            .print-header {
                display: block !important;
                text-align: center !important;
                border-bottom: 2px solid #000000 !important;
                padding-bottom: 10px !important;
                margin-bottom: 12px !important;
            }
            .table-responsive {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow: visible !important;
            }
            .table {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
                font-size: 8.5pt !important;
                line-height: 1.3 !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            .table thead {
                display: table-header-group !important;
            }
            .table tfoot {
                display: table-footer-group !important;
            }
            .table tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                background: #ffffff !important;
            }
            .table th, .table td {
                border: 1px solid #334155 !important;
                padding: 4px 6px !important;
                color: #000000 !important;
                background: #ffffff !important;
                white-space: normal !important;
                word-wrap: break-word !important;
                overflow-wrap: anywhere !important;
                vertical-align: top !important;
                font-size: 8.5pt !important;
            }
            .table th {
                background: #e2e8f0 !important;
                color: #0f172a !important;
                font-weight: 700 !important;
                font-size: 8pt !important;
                letter-spacing: 0 !important;
            }
            .table td strong {
                color: #000000 !important;
            }
            .badge {
                display: inline !important;
                background: transparent !important;
                color: #000000 !important;
                border: none !important;
                padding: 0 !important;
                font-size: 8pt !important;
                font-weight: 600 !important;
                white-space: normal !important;
            }
            .stats-grid {
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 8px !important;
                margin-bottom: 10px !important;
            }
            .stat-card {
                background: #ffffff !important;
                border: 1px solid #94a3b8 !important;
                padding: 8px 10px !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .stat-value, .stat-label, .stat-desc {
                color: #000000 !important;
            }
            .stat-icon {
                display: none !important;
            }
        }
    </style>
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
