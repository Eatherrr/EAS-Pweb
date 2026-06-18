<?php
/*
 * user/edit.php
 * Form edit user (admin only).
 * Field yang bisa diubah: nama, password (opsional), role, foto profil.
 * Username tidak bisa diubah (identitas unik).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

$error = '';
$success = '';
$userId = (int)($_GET['id'] ?? 0);

if ($userId === 0) {
    header("Location: index.php?pesan=" . urlencode("ID user tidak valid.") . "&tipe=error");
    exit;
}

// Ambil data user
$stmt = mysqli_prepare($koneksi, "SELECT id, nama, username, role, foto_profil FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    header("Location: index.php?pesan=" . urlencode("User tidak ditemukan.") . "&tipe=error");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';
    $role     = $_POST['role'] ?? 'kasir';

    // Validasi input
    if ($nama === '') {
        $error = "Nama wajib diisi.";
    } elseif (!in_array($role, ['admin', 'kasir'])) {
        $error = "Role tidak valid.";
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== '' && $password !== $konfirm) {
        $error = "Password dan konfirmasi tidak cocok.";
    } else {
        // Handle upload foto profil
        $namafoto = $user['foto_profil']; // default, tidak diubah
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            list($ok, $namafile) = uploadGambar($_FILES['foto_profil'], '../uploads/');
            if (!$ok) {
                $error = $namafile; // Pesan error dari uploadGambar()
            } else {
                // Hapus foto lama jika ada
                if ($user['foto_profil'] && file_exists('../uploads/' . $user['foto_profil'])) {
                    unlink('../uploads/' . $user['foto_profil']);
                }
                $namafoto = $namafile;
            }
        }

        // Siapkan query
        if ($error === '') {
            if ($password !== '') {
                // Update dengan password baru
                $hashPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmt = mysqli_prepare($koneksi,
                    "UPDATE users SET nama = ?, password = ?, role = ?, foto_profil = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "ssssi", $nama, $hashPassword, $role, $namafoto, $userId);
            } else {
                // Update tanpa ubah password
                $stmt = mysqli_prepare($koneksi,
                    "UPDATE users SET nama = ?, role = ?, foto_profil = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "sssi", $nama, $role, $namafoto, $userId);
            }

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?pesan=" . urlencode("User berhasil diperbarui.") . "&tipe=success");
                exit;
            } else {
                $error = "Gagal memperbarui user: " . mysqli_error($koneksi);
            }
        }
    }
}

$judulHalaman = "Edit User: " . bersih($user['nama']);
?>
<?php require_once '../templates/header.php'; ?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-8 col-lg-6 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fa-solid fa-pen-to-square me-2"></i><?= $judulHalaman ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= $error ?></div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Username (tidak bisa diubah)</label>
                            <input type="text" class="form-control" disabled value="<?= bersih($user['username']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" autofocus required
                                   value="<?= bersih($_POST['nama'] ?? $user['nama']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password Baru <span class="text-muted">(kosongkan jika tidak ingin ubah)</span></label>
                            <input type="password" name="password" class="form-control" minlength="6">
                            <small class="text-muted">Min 6 karakter.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" name="konfirm" class="form-control" minlength="6">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="kasir" <?= ($_POST['role'] ?? $user['role']) === 'kasir' ? 'selected' : '' ?>>
                                    Kasir (POS & riwayat transaksi)
                                </option>
                                <option value="admin" <?= ($_POST['role'] ?? $user['role']) === 'admin' ? 'selected' : '' ?>>
                                    Admin (akses penuh)
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto Profil</label>
                            <div class="mb-2">
                                <?php if ($user['foto_profil'] && file_exists('../uploads/' . $user['foto_profil'])): ?>
                                    <img src="../uploads/<?= bersih($user['foto_profil']) ?>" 
                                         alt="Profil" class="rounded" style="max-height:100px;object-fit:cover;">
                                    <div class="small text-muted mt-1">Foto saat ini</div>
                                <?php else: ?>
                                    <div class="alert alert-info py-2">Belum ada foto profil.</div>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto_profil" class="form-control" accept="image/*">
                            <small class="text-muted">JPG/PNG/WEBP, max 2 MB. Biarkan kosong untuk tidak mengubah.</small>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning flex-grow-1">
                                <i class="fa-solid fa-check me-1"></i> Simpan Perubahan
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
