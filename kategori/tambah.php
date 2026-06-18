<?php
/*
 * kategori/tambah.php (admin only)
 * Form tambah kategori (CREATE).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?pesan=" . urlencode("Kategori berhasil ditambahkan.") . "&tipe=success");
            exit;
        } else {
            // 1062 = duplikat (kolom nama_kategori UNIQUE)
            $error = (mysqli_errno($koneksi) === 1062)
                ? "Kategori \"$nama\" sudah ada."
                : "Gagal menyimpan: " . mysqli_error($koneksi);
        }
    }
}

$judulHalaman = "Tambah Kategori";
require_once '../templates/header.php';
?>

<div class="d-flex align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-left"></i></a>
    <h3 class="mb-0">Tambah Kategori</h3>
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
                       placeholder="Contoh: Obat Bebas, Vitamin, Alat Kesehatan"
                       value="<?= bersih($_POST['nama_kategori'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan</button>
            <a href="index.php" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
