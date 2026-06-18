<?php
/*
 * kategori/index.php (admin only)
 * Daftar kategori (READ). Menampilkan jumlah obat di tiap kategori
 * supaya ketahuan kategori mana yang masih dipakai (tidak bisa dihapus).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

// LEFT JOIN supaya kategori yang belum punya obat tetap tampil (jumlah 0).
// Dihitung semua obat (termasuk yang nonaktif) karena foreign key tetap
// mengikat selama baris obat ada.
$sql = "SELECT k.id, k.nama_kategori, COUNT(o.id) AS jumlah_obat
        FROM kategori k
        LEFT JOIN obat o ON o.kategori_id = k.id
        GROUP BY k.id, k.nama_kategori
        ORDER BY k.nama_kategori ASC";
$hasil = mysqli_query($koneksi, $sql);

$judulHalaman = "Kategori";
require_once '../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-tags me-2"></i>Kategori Obat</h3>
    <a href="tambah.php" class="btn btn-success">
        <i class="fa-solid fa-plus me-1"></i> Tambah Kategori
    </a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Nama Kategori</th>
                    <th class="text-center">Jumlah Item</th>
                    <th class="text-center" style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($hasil) === 0): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
            <?php else: $no = 1; ?>
                <?php while ($kat = mysqli_fetch_assoc($hasil)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= bersih($kat['nama_kategori']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary"><?= (int)$kat['jumlah_obat'] ?></span>
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="edit.php?id=<?= (int)$kat['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <?php if ((int)$kat['jumlah_obat'] > 0): ?>
                                <!-- Tidak bisa dihapus karena masih dipakai obat -->
                                <button class="btn btn-sm btn-outline-secondary" disabled
                                        title="Tidak bisa dihapus, masih dipakai <?= (int)$kat['jumlah_obat'] ?> item">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            <?php else: ?>
                                <button onclick="konfirmasiHapus('hapus.php?id=<?= (int)$kat['id'] ?>', '<?= bersih($kat['nama_kategori']) ?>')"
                                        class="btn btn-sm btn-outline-danger">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<p class="text-muted small mt-2">
    <i class="fa-solid fa-circle-info me-1"></i>
    Kategori yang masih dipakai item tidak bisa dihapus. Pindahkan dulu item-nya ke kategori lain.
</p>

<?php require_once '../templates/footer.php'; ?>
