<?php
/*
 * supplier/edit.php (admin only)
 * Form edit supplier (UPDATE).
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '') {
        $error = "Nama supplier wajib diisi.";
    } else {
        $kontakVal = $kontak !== '' ? $kontak : null;
        $alamatVal = $alamat !== '' ? $alamat : null;

        $stmt = mysqli_prepare($koneksi, "UPDATE supplier SET nama = ?, kontak = ?, alamat = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $nama, $kontakVal, $alamatVal, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?pesan=" . urlencode("Supplier berhasil diperbarui.") . "&tipe=success");
            exit;
        } else {
            $error = "Gagal memperbarui: " . mysqli_error($koneksi);
        }
    }
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM supplier WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$sup = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$sup) {
    header("Location: index.php?pesan=" . urlencode("Supplier tidak ditemukan.") . "&tipe=error");
    exit;
}

$judulHalaman = "Edit Supplier";
require_once '../templates/header.php';
?>

<div class="d-flex align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-left"></i></a>
    <h3 class="mb-0">Edit Supplier</h3>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= bersih($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <div class="row g-3" style="max-width:640px;">
                <div class="col-md-7">
                    <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required autofocus value="<?= bersih($sup['nama']) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Kontak</label>
                    <input type="text" name="kontak" class="form-control" value="<?= bersih($sup['kontak']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2"><?= bersih($sup['alamat']) ?></textarea>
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
