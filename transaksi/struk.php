<?php
/*
 * transaksi/struk.php
 * Menampilkan struk transaksi yang bisa dicetak (atau di-print ke PDF
 * lewat browser). Versi laporan PDF resmi akan dibuat pada tahap
 * Reporting PDF (minggu 15).
 * Akses: admin & kasir.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();

$id   = (int)($_GET['id'] ?? 0);
$baru = isset($_GET['baru']); // true kalau datang dari transaksi yang baru disimpan

if ($id === 0) {
    header("Location: index.php");
    exit;
}

// Ambil header transaksi + nama kasir
$stmt = mysqli_prepare($koneksi,
    "SELECT t.*, u.nama AS nama_kasir
     FROM transaksi t
     JOIN users u ON t.user_id = u.id
     WHERE t.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$trx) {
    header("Location: index.php?pesan=" . urlencode("Transaksi tidak ditemukan.") . "&tipe=error");
    exit;
}

// Ambil detail item (pakai harga_satuan yang tersimpan saat transaksi, bukan harga terbaru)
$stmt = mysqli_prepare($koneksi,
    "SELECT d.jumlah, d.harga_satuan, d.subtotal, o.nama
     FROM detail_transaksi d
     JOIN obat o ON d.obat_id = o.id
     WHERE d.transaksi_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$detail = mysqli_stmt_get_result($stmt);

$judulHalaman = "Struk " . $trx['kode_transaksi'];
require_once '../templates/header.php';
?>

<style>
/* Saat dicetak, sembunyikan elemen selain struk */
@media print {
    nav, footer, .no-print { display: none !important; }
    body { background: #fff !important; }
    .struk-box { box-shadow: none !important; border: none !important; margin: 0 !important; }
}
.struk-box { max-width: 360px; margin: 0 auto; font-family: 'Courier New', monospace; }
.struk-box hr { border-top: 1px dashed #555; }
.struk-line { display: flex; justify-content: space-between; }
</style>

<?php if ($baru): ?>
    <div class="alert alert-success no-print"><i class="fa-solid fa-circle-check me-1"></i>Transaksi berhasil disimpan. Stok sudah diperbarui.</div>
<?php endif; ?>

<div class="d-flex justify-content-center gap-2 mb-3 no-print">
    <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print me-1"></i> Cetak</button>
    <a href="baru.php" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i> Transaksi Baru</a>
    <a href="index.php" class="btn btn-outline-secondary">Riwayat</a>
</div>

<div class="card shadow-sm struk-box">
    <div class="card-body">
        <div class="text-center mb-2">
            <h5 class="mb-0">APOTEKKU</h5>
            <div class="small">Sistem Informasi Apotek</div>
        </div>
        <hr>
        <div class="small">
            <div class="struk-line"><span>No</span><span><?= bersih($trx['kode_transaksi']) ?></span></div>
            <div class="struk-line"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></span></div>
            <div class="struk-line"><span>Kasir</span><span><?= bersih($trx['nama_kasir']) ?></span></div>
        </div>
        <hr>
        <div class="small">
            <?php while ($d = mysqli_fetch_assoc($detail)): ?>
                <div class="mb-1">
                    <div><?= bersih($d['nama']) ?></div>
                    <div class="struk-line">
                        <span><?= (int)$d['jumlah'] ?> x <?= rupiah($d['harga_satuan']) ?></span>
                        <span><?= rupiah($d['subtotal']) ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <hr>
        <div class="small">
            <div class="struk-line fw-bold"><span>TOTAL</span><span><?= rupiah($trx['total']) ?></span></div>
            <div class="struk-line"><span>Bayar (<?= bersih($trx['metode_bayar']) ?>)</span><span><?= rupiah($trx['bayar']) ?></span></div>
            <div class="struk-line"><span>Kembalian</span><span><?= rupiah($trx['kembalian']) ?></span></div>
        </div>
        <hr>
        <div class="text-center small">Terima kasih atas kunjungan Anda</div>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
