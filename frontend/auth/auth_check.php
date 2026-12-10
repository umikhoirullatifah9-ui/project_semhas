<?php
/**
 * Middleware Proteksi Session & Hak Akses Berdasarkan Role
 */

require_once dirname(__DIR__, 2) . '/backend/config/database.php';

/**
 * Memastikan pengguna telah login
 */
function require_login(): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Memastikan hanya Admin / Pengurus yang dapat mengakses halaman
 */
function require_admin(): void
{
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        set_flash('danger', 'Akses ditolak! Halaman tersebut hanya dapat diakses oleh Admin/Pengurus.');
        header('Location: ' . BASE_URL . '/anggota/dashboard.php');
        exit;
    }
}

/**
 * Memastikan hanya Anggota (atau Admin yang terhubung ke anggota) yang dapat mengakses halaman anggota
 */
function require_anggota(): void
{
    require_login();
    if ($_SESSION['role'] !== 'anggota' && $_SESSION['role'] !== 'admin') {
        set_flash('danger', 'Akses tidak diizinkan.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

