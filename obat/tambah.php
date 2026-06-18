<?php
/*
 * obat/tambah.php
 * Form tambah obat baru (operasi CREATE) + upload foto (admin only).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$error = '';

// Ambil daftar kategori & supplier untuk dropdown
$kategoriList = mysqli_query($koneksi, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");
$supplierList = mysqli_query($koneksi, "SELECT id, nama FROM supplier ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil & rapikan input
    $kode      = trim($_POST['kode_obat'] ?? '');
    $nama      = trim($_POST['nama'] ?? '');
    $kategori  = (int)($_POST['kategori_id'] ?? 0);
    $supplier  = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;
    $harga     = (int)($_POST['harga'] ?? 0);
    $stok      = (int)($_POST['stok'] ?? 0);
    $satuan    = trim($_POST['satuan'] ?? '');
    $tglED     = $_POST['tgl_kadaluarsa'] !== '' ? $_POST['tgl_kadaluarsa'] : null;

    // Validasi sederhana
    if ($kode === '' || $nama === '' || $kategori === 0) {
        $error = "Kode obat, nama, dan kategori wajib diisi.";
    } elseif ($harga < 0 || $stok < 0) {
        $error = "Harga dan stok tidak boleh negatif.";
    }

    // Proses upload foto (kalau tidak ada error)
    $namaFoto = null;
    if ($error === '') {
        list($okUpload, $hasilUpload) = uploadGambar($_FILES['foto'] ?? null, "../uploads/");
        if (!$okUpload) {
            $error = $hasilUpload;
        } else {
            $namaFoto = $hasilUpload;
        }
    }

    // Simpan ke database
    if ($error === '') {
        $sql = "INSERT INTO obat
                  (kode_obat, nama, kategori_id, supplier_id, harga, stok, satuan, foto, tgl_kadaluarsa)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param(
            $stmt, "ssiiiisss",
            $kode, $nama, $kategori, $supplier, $harga, $stok, $satuan, $namaFoto, $tglED
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?pesan=" . urlencode("Obat berhasil ditambahkan.") . "&tipe=success");
            exit;
        } else {
            // Kemungkinan kode_obat duplikat (UNIQUE)
            if (mysqli_errno($koneksi) === 1062) {
                $error = "Kode obat sudah dipakai. Gunakan kode lain.";
            } else {
                $error = "Gagal menyimpan: " . mysqli_error($koneksi);
            }
            // Hapus foto yang terlanjur terupload supaya tidak jadi sampah
            if ($namaFoto && file_exists("../uploads/" . $namaFoto)) {
                unlink("../uploads/" . $namaFoto);
            }
        }
    }
}

$judulHalaman = "Tambah Obat";
require_once '../templates/header.php';
?>

<div class="d-flex align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-left"></i></a>
    <h3 class="mb-0">Tambah Obat</h3>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= bersih($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Obat <span class="text-danger">*</span></label>
                    <input type="text" name="kode_obat" class="form-control" required
                           value="<?= bersih($_POST['kode_obat'] ?? '') ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Obat <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required
                           value="<?= bersih($_POST['nama'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="kategori_id" class="form-select" required>
                        <option value="">-- Pilih kategori --</option>
                        <?php while ($k = mysqli_fetch_assoc($kategoriList)): ?>
                            <option value="<?= (int)$k['id'] ?>"><?= bersih($k['nama_kategori']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Tanpa supplier --</option>
                        <?php while ($s = mysqli_fetch_assoc($supplierList)): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= bersih($s['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga (Rp)</label>
                    <input type="number" name="harga" class="form-control" min="0" value="<?= bersih($_POST['harga'] ?? '0') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stok" class="form-control" min="0" value="<?= bersih($_POST['stok'] ?? '0') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Satuan</label>
                    <input type="text" name="satuan" class="form-control" placeholder="strip / botol / box" value="<?= bersih($_POST['satuan'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Kedaluwarsa</label>
                    <input type="date" name="tgl_kadaluarsa" class="form-control" value="<?= bersih($_POST['tgl_kadaluarsa'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto Obat</label>
                    <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Format JPG/PNG/WEBP, maksimal 2 MB.</div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan</button>
                <a href="index.php" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
