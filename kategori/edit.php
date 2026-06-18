<?php
/*
 * kategori/edit.php (admin only)
 * Form edit kategori (UPDATE).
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
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $nama, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?pesan=" . urlencode("Kategori berhasil diperbarui.") . "&tipe=success");
            exit;
        } else {
            $error = (mysqli_errno($koneksi) === 1062)
                ? "Kategori \"$nama\" sudah ada."
                : "Gagal memperbarui: " . mysqli_error($koneksi);
        }
    }
}

// Ambil data kategori
$stmt = mysqli_prepare($koneksi, "SELECT * FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$kat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kat) {
    header("Location: index.php?pesan=" . urlencode("Kategori tidak ditemukan.") . "&tipe=error");
    exit;
}

$judulHalaman = "Edit Kategori";
require_once '../templates/header.php';
?>

<div class="d-flex align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-left"></i></a>
    <h3 class="mb-0">Edit Kategori</h3>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= bersih($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <div class="mb-3" style="max-width:480px;">
                <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                <input type="text" name="nama_kategori" class="form-control" required autofocus
                       value="<?= bersih($kat['nama_kategori']) ?>">
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan</button>
            <a href="index.php" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
