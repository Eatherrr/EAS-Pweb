<?php
/*
 * obat/hapus.php (admin only)
 * Menghapus obat dengan pola HYBRID:
 *
 *   - Jika obat BELUM pernah masuk transaksi (tidak ada di detail_transaksi):
 *     dihapus permanen (hard delete). Barisnya benar-benar hilang, sehingga
 *     hitungan di kategori ikut berkurang dan kategori bisa dihapus bila kosong.
 *
 *   - Jika obat SUDAH pernah terjual (ada di detail_transaksi):
 *     dipakai soft delete (is_aktif = 0). Datanya sengaja tidak dihapus agar
 *     riwayat & laporan penjualan tetap utuh. Foreign key detail_transaksi ->
 *     obat (ON DELETE RESTRICT) juga akan mencegah penghapusan permanen.
 *
 * Dengan pola ini, tampilan (hitungan) dan aturan database selalu konsisten.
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

// 1) Cek apakah obat ini punya riwayat transaksi
$stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jml FROM detail_transaksi WHERE obat_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$punyaTransaksi = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jml'];

if ($punyaTransaksi > 0) {
    // 2a) Sudah pernah terjual -> soft delete (jaga histori)
    $stmt = mysqli_prepare($koneksi, "UPDATE obat SET is_aktif = 0 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $pesan = "Obat dinonaktifkan. Datanya tetap disimpan karena sudah punya riwayat transaksi.";
} else {
    // 2b) Belum pernah terjual -> hard delete (hapus permanen)
    // Ambil nama file foto dulu supaya bisa ikut dihapus dari folder uploads.
    $stmt = mysqli_prepare($koneksi, "SELECT foto FROM obat WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $foto = $row['foto'] ?? null;

    $stmt = mysqli_prepare($koneksi, "DELETE FROM obat WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        // Hapus file fotonya juga supaya tidak jadi sampah
        if ($foto && file_exists("../uploads/" . $foto)) {
            unlink("../uploads/" . $foto);
        }
        $pesan = "Obat berhasil dihapus.";
    } elseif (mysqli_errno($koneksi) === 1451) {
        // Pengaman: kalau ternyata masih terikat foreign key, jatuhkan ke soft delete
        $stmt = mysqli_prepare($koneksi, "UPDATE obat SET is_aktif = 0 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $pesan = "Obat dinonaktifkan karena masih terkait data lain.";
    } else {
        header("Location: index.php?pesan=" . urlencode("Gagal menghapus: " . mysqli_error($koneksi)) . "&tipe=error");
        exit;
    }
}

header("Location: index.php?pesan=" . urlencode($pesan) . "&tipe=success");
exit;
