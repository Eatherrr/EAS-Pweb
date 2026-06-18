<?php
/*
 * koneksi.php
 * File koneksi ke database MySQL "apotekku".
 * Dipanggil (require) di setiap halaman yang butuh akses database.
 *
 * Sesuaikan $user / $pass kalau setup XAMPP kamu berbeda.
 * Default XAMPP: user "root", password kosong.
 */

$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "apotekku";

/*
 * PHP 8.1+ membuat mysqli otomatis "melempar" exception saat ada error
 * database. Di proyek ini kita menangani error lewat pengecekan
 * mysqli_errno() (misal mendeteksi kode obat duplikat = error 1062),
 * jadi mode exception dimatikan agar penanganan error berjalan rapi
 * tanpa membuat halaman langsung crash.
 */
mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = mysqli_connect($host, $user, $pass, $dbname);

if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// Pakai utf8mb4 supaya karakter/emoji aman
mysqli_set_charset($koneksi, "utf8mb4");
