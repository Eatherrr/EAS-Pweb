<?php
/*
 * logout.php
 * Proses logout: hapus session dan redirect ke login.php
 */

// Mulai session untuk bisa menghapusnya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hapus semua data session
session_destroy();

// Redirect ke login dengan pesan
header("Location: login.php?pesan=" . urlencode("Anda telah logout.") . "&tipe=success");
exit;
?>
