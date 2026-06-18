<?php
/*
 * header.php
 * Bagian atas halaman (dipakai bersama semua halaman).
 * Memuat Bootstrap, Font Awesome, dan SweetAlert2 dari CDN.
 * Menampilkan navbar dengan menu sesuai role user + info login + tombol logout.
 *
 * Variabel opsional sebelum include:
 *   $judulHalaman -> teks judul di tab browser
 *   $authPrefix -> prefix path menuju root app (default '../' untuk subfolder)
 */

// Include auth jika belum di-include (beberapa halaman mungkin include langsung)
if (!function_exists('sudahLogin')) {
    $authPrefix = $authPrefix ?? '../';
    require_once $authPrefix . 'config/auth.php';
}

$judulHalaman = $judulHalaman ?? "Apotekku";
$authPrefix = $authPrefix ?? '../';

// Proteksi: halaman hanya bisa diakses jika sudah login
wajibLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judulHalaman) ?> - Apotekku</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark" style="background-color:#0a7d5a;">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $authPrefix ?>index.php">
            <i class="fa-solid fa-prescription-bottle-medical me-1"></i> Apotekku
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuNav">
            <ul class="navbar-nav ms-auto">
                <!-- Menu Master Data (hanya admin) -->
                <?php if (isAdmin()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-database me-1"></i> Master Data
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= $authPrefix ?>obat/index.php"><i class="fa-solid fa-pills me-2"></i>Data Obat</a></li>
                            <li><a class="dropdown-item" href="<?= $authPrefix ?>kategori/index.php"><i class="fa-solid fa-tags me-2"></i>Kategori</a></li>
                            <li><a class="dropdown-item" href="<?= $authPrefix ?>supplier/index.php"><i class="fa-solid fa-truck me-2"></i>Supplier</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Menu Transaksi (admin & kasir) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-cash-register me-1"></i> Transaksi
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= $authPrefix ?>transaksi/baru.php"><i class="fa-solid fa-plus me-2"></i>Transaksi Baru</a></li>
                        <li><a class="dropdown-item" href="<?= $authPrefix ?>transaksi/index.php"><i class="fa-solid fa-history me-2"></i>Riwayat</a></li>
                    </ul>
                </li>

                <!-- Daftar Obat (hanya kasir, read-only) -->
                <?php if (isKasir()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $authPrefix ?>obat/index.php">
                            <i class="fa-solid fa-pills me-1"></i> Daftar Obat
                        </a>
                    </li>
                <?php endif; ?>

                <!-- Menu Manajemen User (hanya admin) -->
                <?php if (isAdmin()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= $authPrefix ?>user/index.php"><i class="fa-solid fa-users me-1"></i> User</a></li>
                <?php endif; ?>

                <!-- Separator -->
                <li class="nav-item">
                    <hr class="dropdown-divider d-none d-lg-block" style="margin:0.5rem 0;">
                </li>

                <!-- Menu User Profile & Logout -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-circle-user me-1"></i>
                        <?php 
                            $nama = namaUser();
                            echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
                        ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header">
                            <?php if (isAdmin()): ?>
                                <span class="badge bg-danger me-1"><i class="fa-solid fa-shield me-1"></i>Admin</span>
                            <?php elseif (isKasir()): ?>
                                <span class="badge bg-info me-1"><i class="fa-solid fa-cash-register me-1"></i>Kasir</span>
                            <?php endif; ?>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= $authPrefix ?>logout.php" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                            <i class="fa-solid fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container my-4">
