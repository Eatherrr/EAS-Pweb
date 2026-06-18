<?php
/*
 * user/tambah.php
 * Form tambah user baru (admin only).
 * Field: nama, username, password, role, foto profil (opsional).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';
    $role     = $_POST['role'] ?? 'kasir';

    // Validasi input
    if ($nama === '') {
        $error = "Nama wajib diisi.";
    } elseif ($username === '') {
        $error = "Username wajib diisi.";
    } elseif (strlen($username) < 3) {
        $error = "Username minimal 3 karakter.";
    } elseif ($password === '') {
        $error = "Password wajib diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirm) {
        $error = "Password dan konfirmasi tidak cocok.";
    } elseif (!in_array($role, ['admin', 'kasir'])) {
        $error = "Role tidak valid.";
    } else {
        // Cek apakah username sudah terdaftar
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $cek = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($cek) {
            $error = "Username <strong>" . bersih($username) . "</strong> sudah terdaftar.";
        } else {
            // Hash password
            $hashPassword = password_hash($password, PASSWORD_BCRYPT);

            // Handle upload foto profil
            $namafoto = null;
            if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
                list($ok, $namafile) = uploadGambar($_FILES['foto_profil'], '../uploads/');
                if (!$ok) {
                    $error = $namafile; // Pesan error dari uploadGambar()
                } else {
                    $namafoto = $namafile;
                }
            }

            // Jika upload berhasil atau tidak ada file, simpan ke DB
            if ($error === '') {
                $stmt = mysqli_prepare($koneksi,
                    "INSERT INTO users (nama, username, password, role, foto_profil) VALUES (?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "sssss", $nama, $username, $hashPassword, $role, $namafoto);

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: index.php?pesan=" . urlencode("User berhasil ditambahkan.") . "&tipe=success");
                    exit;
                } else {
                    $error = "Gagal menyimpan user: " . mysqli_error($koneksi);
                }
            }
        }
    }
}

$judulHalaman = "Tambah User";
?>
<?php require_once '../templates/header.php'; ?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-8 col-lg-6 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fa-solid fa-user-plus me-2"></i><?= bersih($judulHalaman) ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= $error ?></div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" autofocus required
                                   value="<?= bersih($_POST['nama'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required
                                   pattern="[a-zA-Z0-9_]{3,}" title="3+ karakter alphanumeric/underscore"
                                   value="<?= bersih($_POST['username'] ?? '') ?>">
                            <small class="text-muted">Min 3 karakter, alphanumeric.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required
                                   minlength="6" title="Min 6 karakter">
                            <small class="text-muted">Min 6 karakter, dienkripsi bcrypt.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" name="konfirm" class="form-control" required minlength="6">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="kasir" selected>Kasir (POS & riwayat transaksi)</option>
                                <option value="admin">Admin (akses penuh)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto Profil <span class="text-muted">(opsional)</span></label>
                            <input type="file" name="foto_profil" class="form-control" accept="image/*">
                            <small class="text-muted">JPG/PNG/WEBP, max 2 MB.</small>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-grow-1">
                                <i class="fa-solid fa-check me-1"></i> Simpan
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
