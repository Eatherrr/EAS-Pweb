<?php
/*
 * kategori/hapus.php (admin only)
 * Hapus kategori (DELETE - permanen, bukan soft delete).
 *
 * Kategori dilindungi foreign key: obat.kategori_id REFERENCES kategori(id)
 * dengan ON DELETE RESTRICT. Jadi kategori yang masih dipakai obat TIDAK
 * boleh dihapus. Di sini kita cek dulu jumlah obatnya sebelum menghapus,
 * dan tetap menangkap error 1451 sebagai pengaman terakhir.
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

// Cek apakah kategori masih dipakai obat
$stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jml FROM obat WHERE kategori_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ((int)$row['jml'] > 0) {
    header("Location: index.php?pesan=" . urlencode("Kategori tidak bisa dihapus karena masih dipakai {$row['jml']} obat.") . "&tipe=error");
    exit;
}

// Aman untuk dihapus
$stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: index.php?pesan=" . urlencode("Kategori berhasil dihapus.") . "&tipe=success");
} else {
    // 1451 = foreign key constraint (pengaman terakhir)
    $pesan = (mysqli_errno($koneksi) === 1451)
        ? "Kategori tidak bisa dihapus karena masih dipakai obat."
        : "Gagal menghapus: " . mysqli_error($koneksi);
    header("Location: index.php?pesan=" . urlencode($pesan) . "&tipe=error");
}
exit;
