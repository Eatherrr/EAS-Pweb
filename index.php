<?php
/*
 * index.php (root)
 * Router halaman depan.
 * - Jika belum login -> redirect ke login.php
 * - Jika admin       -> redirect ke dashboard
 * - Jika kasir       -> redirect ke transaksi baru
 */

$authPrefix = '';
require_once 'config/auth.php';

if (!sudahLogin()) {
    header("Location: login.php");
    exit;
}

// Sudah login → arahkan sesuai role
if (isAdmin()) {
    header("Location: obat/index.php");
} else {
    header("Location: transaksi/baru.php");
}
exit;
