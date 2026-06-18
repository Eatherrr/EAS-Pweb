<?php
/*
 * user/hapus.php
 * Proses hapus user (admin only).
 * Menghapus hard delete dari tabel users.
 * Hapus juga foto profil jika ada.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$userId = (int)($_GET['id'] ?? 0);

if ($userId === 0) {
    header("Location: index.php?pesan=" . urlencode("ID user tidak valid.") . "&tipe=error");
    exit;
}

// Ambil data user sebelum dihapus
$stmt = mysqli_prepare($koneksi, "SELECT foto_profil FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    header("Location: index.php?pesan=" . urlencode("User tidak ditemukan.") . "&tipe=error");
    exit;
}

// Hapus user dari database
$stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);

if (mysqli_stmt_execute($stmt)) {
    // Hapus foto profil jika ada
    if ($user['foto_profil'] && file_exists('../uploads/' . $user['foto_profil'])) {
        unlink('../uploads/' . $user['foto_profil']);
    }

    header("Location: index.php?pesan=" . urlencode("User berhasil dihapus.") . "&tipe=success");
    exit;
} else {
    header("Location: index.php?pesan=" . urlencode("Gagal menghapus user: " . mysqli_error($koneksi)) . "&tipe=error");
    exit;
}
?>
