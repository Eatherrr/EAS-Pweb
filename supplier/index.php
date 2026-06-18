<?php
/*
 * supplier/index.php (admin only)
 * Daftar supplier. Menampilkan jumlah obat yang memakai supplier ini.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$sql = "SELECT s.id, s.nama, s.kontak, s.alamat, COUNT(o.id) AS jumlah_obat
        FROM supplier s
        LEFT JOIN obat o ON o.supplier_id = s.id
        GROUP BY s.id, s.nama, s.kontak, s.alamat
        ORDER BY s.nama ASC";
$hasil = mysqli_query($koneksi, $sql);

$judulHalaman = "Supplier";
require_once '../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-truck me-2"></i>Data Supplier</h3>
    <a href="tambah.php" class="btn btn-success">
        <i class="fa-solid fa-plus me-1"></i> Tambah Supplier
    </a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Nama Supplier</th>
                    <th>Kontak</th>
                    <th>Alamat</th>
                    <th class="text-center">Jumlah Item</th>
                    <th class="text-center" style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($hasil) === 0): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada supplier.</td></tr>
            <?php else: $no = 1; ?>
                <?php while ($s = mysqli_fetch_assoc($hasil)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= bersih($s['nama']) ?></td>
                        <td><?= $s['kontak'] !== null && $s['kontak'] !== '' ? bersih($s['kontak']) : '<span class="text-muted">-</span>' ?></td>
                        <td><?= $s['alamat'] !== null && $s['alamat'] !== '' ? bersih($s['alamat']) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><span class="badge bg-secondary"><?= (int)$s['jumlah_obat'] ?></span></td>
                        <td class="text-center text-nowrap">
                            <a href="edit.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <button onclick="konfirmasiHapusSupplier('hapus.php?id=<?= (int)$s['id'] ?>', '<?= bersih($s['nama']) ?>', <?= (int)$s['jumlah_obat'] ?>)"
                                    class="btn btn-sm btn-outline-danger">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Supplier boleh dihapus (FK ON DELETE SET NULL), tapi kalau masih dipakai obat,
// beri tahu user bahwa obat terkait akan kehilangan supplier-nya.
function konfirmasiHapusSupplier(url, nama, jumlahObat) {
    let teks = 'Supplier <b>' + nama + '</b> akan dihapus.';
    if (jumlahObat > 0) {
        teks += '<br><span class="text-danger">' + jumlahObat + ' item akan kehilangan data supplier (jadi kosong).</span>';
    }
    Swal.fire({
        title: 'Hapus supplier?',
        html: teks,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal'
    }).then((hasil) => {
        if (hasil.isConfirmed) window.location.href = url;
    });
}
</script>

<?php require_once '../templates/footer.php'; ?>
