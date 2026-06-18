<?php
/*
 * fungsi.php
 * Kumpulan fungsi bantu yang dipakai di banyak halaman.
 */

/**
 * Format angka jadi rupiah, contoh: 5000 -> "Rp 5.000"
 */
function rupiah($angka)
{
    return "Rp " . number_format((int)$angka, 0, ',', '.');
}

/**
 * Membersihkan output supaya aman dari XSS.
 */
function bersih($teks)
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Menangani upload gambar obat.
 *
 * @param array  $file    Item dari $_FILES, misal $_FILES['foto']
 * @param string $tujuan  Folder tujuan, misal "../uploads/"
 * @return array  [bool $ok, string $namaFileAtauPesanError]
 *
 * Aturan: hanya jpg/jpeg/png/webp, maksimal 2 MB.
 * Nama file dibuat unik supaya tidak saling menimpa.
 */
function uploadGambar($file, $tujuan)
{
    // Tidak ada file yang diupload (opsional) -> bukan error
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [true, null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, "Terjadi kesalahan saat upload (kode: {$file['error']})."];
    }

    // Batas ukuran 2 MB
    $maksUkuran = 2 * 1024 * 1024;
    if ($file['size'] > $maksUkuran) {
        return [false, "Ukuran gambar maksimal 2 MB."];
    }

    // Cek tipe file berdasarkan isinya (lebih aman daripada hanya cek ekstensi)
    $ekstensiBoleh = ['jpg', 'jpeg', 'png', 'webp'];
    $mimeBoleh = ['image/jpeg', 'image/png', 'image/webp'];

    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $mimeBoleh)) {
        return [false, "File harus berupa gambar (JPG, PNG, atau WEBP)."];
    }

    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensiBoleh)) {
        return [false, "Ekstensi file tidak diizinkan."];
    }

    // Pastikan folder tujuan ada
    if (!is_dir($tujuan)) {
        mkdir($tujuan, 0777, true);
    }

    // Nama file unik: obat_<waktu>_<acak>.<ext>
    $namaBaru = "obat_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ekstensi;

    if (!move_uploaded_file($file['tmp_name'], $tujuan . $namaBaru)) {
        return [false, "Gagal menyimpan file ke server."];
    }

    return [true, $namaBaru];
}
