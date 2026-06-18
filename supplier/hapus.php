<?php
/*
 * supplier/hapus.php (admin only)
 * Hapus supplier (DELETE permanen).
 *
 * Foreign key obat.supplier_id REFERENCES supplier(id) ON DELETE SET NULL,
 * jadi supplier yang dihapus tidak diblokir: obat yang tadinya memakai
 * supplier ini otomatis akan punya supplier_id = NULL (tanpa supplier).
 * Karena itu tidak perlu pengecekan seperti pada kategori.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';

wajibLogin();
wajibRole('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id === 0) {
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM supplier WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: index.php?pesan=" . urlencode("Supplier berhasil dihapus.") . "&tipe=success");
} else {
    header("Location: index.php?pesan=" . urlencode("Gagal menghapus: " . mysqli_error($koneksi)) . "&tipe=error");
}
exit;
