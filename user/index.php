<?php
/*
 * user/index.php
 * Daftar semua user (hanya untuk admin).
 * Menampilkan: id, nama, username, role, foto profil, aksi (edit/hapus).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();
wajibRole('admin');

// Ambil semua user
$query = "SELECT id, nama, username, role, foto_profil, created_at FROM users ORDER BY created_at DESC";
$result = mysqli_query($koneksi, $query);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

$judulHalaman = "Manajemen User";
?>
<?php require_once '../templates/header.php'; ?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fa-solid fa-users me-2"></i><?= bersih($judulHalaman) ?></h2>
            <p class="text-muted">Total: <strong><?= count($users) ?> user(s)</strong></p>
        </div>
        <a href="tambah.php" class="btn btn-success">
            <i class="fa-solid fa-plus me-1"></i> Tambah User
        </a>
    </div>

    <?php if (empty($users)): ?>
        <div class="alert alert-info text-center">
            <i class="fa-solid fa-circle-info me-1"></i> Belum ada user. <a href="tambah.php">Tambah user sekarang</a>.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-success">
                    <tr>
                        <th style="width:5%">#</th>
                        <th style="width:30%">Nama</th>
                        <th style="width:25%">Username</th>
                        <th style="width:15%">Role</th>
                        <th style="width:15%">Terdaftar</th>
                        <th style="width:10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $user): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($user['foto_profil'] && file_exists('../uploads/' . $user['foto_profil'])): ?>
                                        <img src="../uploads/<?= bersih($user['foto_profil']) ?>" 
                                             alt="Profil" class="rounded-circle" style="width:32px;height:32px;object-fit:cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                                             style="width:32px;height:32px;background:#ddd;color:#666;">
                                            <i class="fa-solid fa-user fa-sm"></i>
                                        </div>
                                    <?php endif; ?>
                                    <strong><?= bersih($user['nama']) ?></strong>
                                </div>
                            </td>
                            <td><code><?= bersih($user['username']) ?></code></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-shield me-1"></i>Admin</span>
                                <?php elseif ($user['role'] === 'kasir'): ?>
                                    <span class="badge bg-info"><i class="fa-solid fa-cash-register me-1"></i>Kasir</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                            <td class="text-center">
                                <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-warning"
                                   data-bs-toggle="tooltip" title="Edit user">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger"
                                        onclick="konfirmasiHapus(<?= $user['id'] ?>, '<?= bersih($user['nama']) ?>')"
                                        data-bs-toggle="tooltip" title="Hapus user">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
// Inisialisasi tooltip Bootstrap
(function () {
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(el => new bootstrap.Tooltip(el));
})();

function konfirmasiHapus(id, nama) {
    Swal.fire({
        title: 'Hapus User?',
        html: `Hapus user <strong>${escapeHtml(nama)}</strong>?<br><small class="text-danger">Aksi ini tidak dapat dibatalkan.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        confirmButtonColor: '#d33',
        cancelButtonText: 'Batal'
    }).then(result => {
        if (result.isConfirmed) {
            window.location.href = `hapus.php?id=${id}`;
        }
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php require_once '../templates/footer.php'; ?>
