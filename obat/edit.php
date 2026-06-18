<?php
/*
 * obat/edit.php
 * Form ubah data obat (operasi UPDATE) (admin only).
 * Foto bersifat opsional: kalau diisi, foto lama diganti; kalau tidak, tetap.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$id = (int)($_GET['id'] ?? 0);
if ($id === 0) {
    header("Location: index.php");
    exit;
}

$error = '';

// Dropdown kategori & supplier
$kategoriList = mysqli_query($koneksi, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");
$supplierList = mysqli_query($koneksi, "SELECT id, nama FROM supplier ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode      = trim($_POST['kode_obat'] ?? '');
    $nama      = trim($_POST['nama'] ?? '');
    $kategori  = (int)($_POST['kategori_id'] ?? 0);
    $supplier  = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;
    $harga     = (int)($_POST['harga'] ?? 0);
    $stok      = (int)($_POST['stok'] ?? 0);
    $satuan    = trim($_POST['satuan'] ?? '');
    $tglED     = $_POST['tgl_kadaluarsa'] !== '' ? $_POST['tgl_kadaluarsa'] : null;
    $fotoLama  = $_POST['foto_lama'] ?? null;

    if ($kode === '' || $nama === '' || $kategori === 0) {
        $error = "Kode obat, nama, dan kategori wajib diisi.";
    } elseif ($harga < 0 || $stok < 0) {
        $error = "Harga dan stok tidak boleh negatif.";
    }

    // Upload foto baru kalau ada
    $namaFoto = $fotoLama;
    if ($error === '') {
        list($okUpload, $hasilUpload) = uploadGambar($_FILES['foto'] ?? null, "../uploads/");
        if (!$okUpload) {
            $error = $hasilUpload;
        } elseif ($hasilUpload !== null) {
            // Ada foto baru -> pakai yang baru, hapus yang lama
            $namaFoto = $hasilUpload;
            if ($fotoLama && file_exists("../uploads/" . $fotoLama)) {
                unlink("../uploads/" . $fotoLama);
            }
        }
    }

    if ($error === '') {
        $sql = "UPDATE obat SET
                    kode_obat = ?, nama = ?, kategori_id = ?, supplier_id = ?,
                    harga = ?, stok = ?, satuan = ?, foto = ?, tgl_kadaluarsa = ?
                WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param(
            $stmt, "ssiiiisssi",
            $kode, $nama, $kategori, $supplier, $harga, $stok, $satuan, $namaFoto, $tglED, $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?pesan=" . urlencode("Data obat berhasil diperbarui.") . "&tipe=success");
            exit;
        } else {
            if (mysqli_errno($koneksi) === 1062) {
                $error = "Kode obat sudah dipakai obat lain.";
            } else {
                $error = "Gagal memperbarui: " . mysqli_error($koneksi);
            }
        }
    }
}

// Ambil data obat yang akan diedit
$stmt = mysqli_prepare($koneksi, "SELECT * FROM obat WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$obat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$obat) {
    header("Location: index.php?pesan=" . urlencode("Obat tidak ditemukan.") . "&tipe=error");
    exit;
}

$judulHalaman = "Edit Obat";
require_once '../templates/header.php';
?>

<div class="d-flex align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-left"></i></a>
    <h3 class="mb-0">Edit Obat</h3>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= bersih($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="foto_lama" value="<?= bersih($obat['foto']) ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Obat <span class="text-danger">*</span></label>
                    <input type="text" name="kode_obat" class="form-control" required value="<?= bersih($obat['kode_obat']) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Obat <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required value="<?= bersih($obat['nama']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="kategori_id" class="form-select" required>
                        <option value="">-- Pilih kategori --</option>
                        <?php while ($k = mysqli_fetch_assoc($kategoriList)): ?>
                            <option value="<?= (int)$k['id'] ?>" <?= $k['id'] == $obat['kategori_id'] ? 'selected' : '' ?>>
                                <?= bersih($k['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Tanpa supplier --</option>
                        <?php while ($s = mysqli_fetch_assoc($supplierList)): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= $s['id'] == $obat['supplier_id'] ? 'selected' : '' ?>>
                                <?= bersih($s['nama']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga (Rp)</label>
                    <input type="number" name="harga" class="form-control" min="0" value="<?= (int)$obat['harga'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stok" class="form-control" min="0" value="<?= (int)$obat['stok'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Satuan</label>
                    <input type="text" name="satuan" class="form-control" value="<?= bersih($obat['satuan']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Kedaluwarsa</label>
                    <input type="date" name="tgl_kadaluarsa" class="form-control" value="<?= bersih($obat['tgl_kadaluarsa']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto Obat</label>
                    <?php if (!empty($obat['foto']) && file_exists("../uploads/" . $obat['foto'])): ?>
                        <div class="mb-2">
                            <img src="../uploads/<?= bersih($obat['foto']) ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;">
                            <span class="text-muted small ms-1">foto saat ini</span>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Kosongkan kalau tidak ingin mengganti foto.</div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan</button>
                <a href="index.php" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
