<?php
/*
 * transaksi/index.php
 * Riwayat transaksi penjualan (READ). Menampilkan daftar transaksi
 * beserta jumlah item dan total. Bisa difilter berdasarkan tanggal.
 * Akses: admin & kasir.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();

// Filter tanggal (opsional)
$dari   = $_GET['dari']   ?? '';
$sampai = $_GET['sampai'] ?? '';

$where = "";
$params = [];
$types = "";
if ($dari !== '' && $sampai !== '') {
    $where = "WHERE DATE(t.tanggal) BETWEEN ? AND ?";
    $params = [$dari, $sampai];
    $types = "ss";
}

$sql = "SELECT t.id, t.kode_transaksi, t.tanggal, t.total, t.metode_bayar,
               u.nama AS nama_kasir,
               COUNT(d.id) AS jumlah_item,
               COALESCE(SUM(d.jumlah),0) AS total_qty
        FROM transaksi t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN detail_transaksi d ON d.transaksi_id = t.id
        $where
        GROUP BY t.id, t.kode_transaksi, t.tanggal, t.total, t.metode_bayar, u.nama
        ORDER BY t.tanggal DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== "") mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// Hitung total omzet dari hasil yang tampil
$omzet = 0;

$judulHalaman = "Riwayat Transaksi";
require_once '../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-clock-rotate-left me-2"></i>Riwayat Transaksi</h3>
    <a href="baru.php" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i> Transaksi Baru</a>
</div>

<form method="get" class="row g-2 align-items-end mb-3" style="max-width:560px;">
    <div class="col-auto">
        <label class="form-label small mb-0">Dari</label>
        <input type="date" name="dari" class="form-control form-control-sm" value="<?= bersih($dari) ?>">
    </div>
    <div class="col-auto">
        <label class="form-label small mb-0">Sampai</label>
        <input type="date" name="sampai" class="form-control form-control-sm" value="<?= bersih($sampai) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-sm btn-primary">Filter</button>
        <?php if ($dari !== '' || $sampai !== ''): ?>
            <a href="index.php" class="btn btn-sm btn-outline-danger">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th class="text-center">Item</th>
                    <th class="text-center">Metode</th>
                    <th class="text-end">Total</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($hasil) === 0): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
            <?php else: ?>
                <?php while ($t = mysqli_fetch_assoc($hasil)): $omzet += (int)$t['total']; ?>
                    <tr>
                        <td><?= bersih($t['kode_transaksi']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
                        <td><?= bersih($t['nama_kasir']) ?></td>
                        <td class="text-center"><?= (int)$t['jumlah_item'] ?> jenis / <?= (int)$t['total_qty'] ?> pcs</td>
                        <td class="text-center"><span class="badge bg-light text-dark"><?= bersih($t['metode_bayar']) ?></span></td>
                        <td class="text-end fw-semibold"><?= rupiah($t['total']) ?></td>
                        <td class="text-center">
                            <a href="struk.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-receipt me-1"></i> Struk
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
            <?php if (mysqli_num_rows($hasil) > 0): ?>
            <tfoot>
                <tr class="table-light">
                    <th colspan="5" class="text-end">Total Omzet (yang tampil)</th>
                    <th class="text-end"><?= rupiah($omzet) ?></th>
                    <th></th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
