<?php
/**
 * Proses Logout Pengguna
 */

require_once dirname(__DIR__, 2) . '/backend/config/database.php';

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

session_start();
set_flash('success', 'Anda telah berhasil keluar dari sistem.');
header('Location: ' . BASE_URL . '/auth/login.php');
exit;

