<?php
/**
 * Pengalihan Manajemen Absensi (Latihan Rutin & Program Kerja Terpisah)
 * Sistem Informasi Manajemen UKM Olahraga Politeknik Negeri Lampung
 */

require_once dirname(__DIR__) . '/auth/auth_check.php';
require_admin();

$tipe = $_GET['tipe'] ?? '';
if ($tipe === 'proker' || $tipe === 'Program Kerja') {
    header('Location: absensi/proker.php');
} else {
    header('Location: absensi/latihan.php');
}
exit;
