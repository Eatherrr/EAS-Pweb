<?php
/*
 * config/auth.php
 * Proteksi halaman berbasis session + role (RBAC).
 *
 * Cara pakai: include di PALING ATAS setiap halaman yang perlu login,
 * SEBELUM ada output HTML apa pun (karena memakai session & header()).
 *
 *   require_once '../config/auth.php';
 *   wajibLogin();            // halaman untuk semua user yang sudah login
 *   wajibRole('admin');      // halaman khusus admin
 *   wajibRole(['admin','kasir']);  // beberapa role sekaligus
 *
 * Konvensi session yang dipakai di seluruh aplikasi:
 *   $_SESSION['user_id']   -> id user
 *   $_SESSION['user_nama'] -> nama lengkap
 *   $_SESSION['user_role'] -> 'admin' atau 'kasir'
 *
 * Path relatif:
 *   Mayoritas halaman ada di subfolder (obat/, transaksi/, user/, dsb),
 *   jadi default prefix ke root aplikasi adalah '../'. Halaman yang berada
 *   di root (mis. index.php) cukup menetapkan $authPrefix = ''; sebelum
 *   meng-include file ini.
 */

// Mulai session sekali saja (aman kalau halaman lain sudah memulainya).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prefix path menuju root aplikasi (lihat keterangan di atas).
$authPrefix = $authPrefix ?? '../';

// Durasi timeout sesi: 2 jam tidak aktif = auto logout
define('SESSION_TIMEOUT_SEC', 7200);

/** Apakah user sudah login dan sesinya masih aktif? */
function sudahLogin()
{
    if (!isset($_SESSION['user_id'])) return false;

    // Cek session timeout
    if (isset($_SESSION['last_activity'])) {
        if ((time() - $_SESSION['last_activity']) > SESSION_TIMEOUT_SEC) {
            // Sesi sudah kedaluwarsa — hapus semua data session
            session_unset();
            session_destroy();
            return false;
        }
    }
    // Perbarui waktu aktivitas terakhir
    $_SESSION['last_activity'] = time();
    return true;
}

/** Role user yang sedang login, atau null kalau belum login. */
function roleUser()
{
    return $_SESSION['user_role'] ?? null;
}

/** ID user yang sedang login, atau null kalau belum login. */
function idUser()
{
    return $_SESSION['user_id'] ?? null;
}

/** Nama user yang sedang login, atau null kalau belum login. */
function namaUser()
{
    return $_SESSION['user_nama'] ?? null;
}

/** Helper cepat untuk pengecekan role di tampilan (mis. sembunyikan tombol). */
function isAdmin()
{
    return roleUser() === 'admin';
}

function isKasir()
{
    return roleUser() === 'kasir';
}

/**
 * Wajib sudah login. Kalau belum, alihkan ke halaman login.
 */
function wajibLogin()
{
    global $authPrefix;
    if (!sudahLogin()) {
        header("Location: {$authPrefix}login.php?pesan=" . urlencode("Silakan login terlebih dahulu.") . "&tipe=info");
        exit;
    }
}

/**
 * Wajib login DAN memiliki role tertentu.
 *
 * @param string|array $role  role yang diizinkan, mis. 'admin' atau ['admin','kasir']
 */
function wajibRole($role)
{
    global $authPrefix;

    // Harus login dulu.
    wajibLogin();

    $izin = is_array($role) ? $role : [$role];
    if (!in_array(roleUser(), $izin, true)) {
        // Sudah login tapi role-nya tidak berhak -> tolak & kembalikan ke beranda.
        header("Location: {$authPrefix}index.php?pesan=" . urlencode("Akses ditolak. Halaman ini khusus " . implode('/', $izin) . ".") . "&tipe=error");
        exit;
    }
}
