<?php
/*
 * obat/index.php
 * Menampilkan daftar obat (operasi READ pada CRUD).
 * Fitur: pencarian (nama/kode), thumbnail foto, penanda stok menipis
 *        dan obat yang mendekati kedaluwarsa.
 * Akses: admin (CRUD), kasir (read-only).
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();

// Parameter pencarian & filter
$q    = trim($_GET['q']    ?? '');
$katId = (int)($_GET['kat'] ?? 0);

// Ambil semua kategori untuk dropdown
$katRes  = mysqli_query($koneksi, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
$kategoriList = mysqli_fetch_all($katRes, MYSQLI_ASSOC);

// Build query dinamis berdasarkan filter aktif
$where  = ["o.is_aktif = 1"];
$params = [];
$types  = '';

if ($q !== '') {
    $where[]  = "(o.nama LIKE ? OR o.kode_obat LIKE ?)";
    $like     = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

if ($katId > 0) {
    $where[]  = "o.kategori_id = ?";
    $params[] = $katId;
    $types   .= 'i';
}

$sqlWhere = implode(' AND ', $where);
$sql = "SELECT o.*, k.nama_kategori
        FROM obat o
        JOIN kategori k ON o.kategori_id = k.id
        WHERE {$sqlWhere}
        ORDER BY o.nama ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$judulHalaman = "Data Obat";
require_once '../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-pills me-2"></i>Data Obat</h3>
    <?php if (isAdmin()): ?>
    <a href="tambah.php" class="btn btn-success">
        <i class="fa-solid fa-plus me-1"></i> Tambah Obat
    </a>
    <?php endif; ?>
</div>

<!-- Form pencarian + filter kategori -->
<form method="get" class="mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari nama atau kode obat..."
                       value="<?= bersih($q) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <select name="kat" class="form-select">
                <option value="0">-- Semua Kategori --</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int)$kat['id'] ?>" <?= $katId === (int)$kat['id'] ? 'selected' : '' ?>>
                        <?= bersih($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-success" type="submit"><i class="fa-solid fa-filter me-1"></i>Filter</button>
            <?php if ($q !== '' || $katId > 0): ?>
                <a href="index.php" class="btn btn-outline-danger">Reset</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama Obat</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga</th>
                    <th class="text-center">Stok</th>
                    <th>Kedaluwarsa</th>
                    <?php if (isAdmin()): ?>
                    <th class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($hasil) === 0): ?>
                <tr><td colspan="<?= isAdmin() ? 8 : 7 ?>" class="text-center text-muted py-4">Belum ada data obat.</td></tr>
            <?php else: ?>
                <?php while ($obat = mysqli_fetch_assoc($hasil)): ?>
                    <?php
                        // Penanda: stok menipis (<= 10) dan mendekati kedaluwarsa (<= 30 hari)
                        $stokMenipis = ((int)$obat['stok'] <= 10);
                        $mendekatiKedaluwarsa = false;
                        if (!empty($obat['tgl_kadaluarsa'])) {
                            $selisihHari = (strtotime($obat['tgl_kadaluarsa']) - time()) / 86400;
                            $mendekatiKedaluwarsa = ($selisihHari <= 30);
                        }
                    ?>
                    <tr>
                        <td>
                            <?php if (!empty($obat['foto']) && file_exists("../uploads/" . $obat['foto'])): ?>
                                <img src="../uploads/<?= bersih($obat['foto']) ?>" alt="foto"
                                     style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
                            <?php else: ?>
                                <span class="text-muted"><i class="fa-regular fa-image fa-lg"></i></span>
                            <?php endif; ?>
                        </td>
                        <td><?= bersih($obat['kode_obat']) ?></td>
                        <td><?= bersih($obat['nama']) ?></td>
                        <td><?= bersih($obat['nama_kategori']) ?></td>
                        <td class="text-end"><?= rupiah($obat['harga']) ?></td>
                        <td class="text-center">
                            <?= (int)$obat['stok'] ?> <?= bersih($obat['satuan']) ?>
                            <?php if ($stokMenipis): ?>
                                <span class="badge bg-warning text-dark" title="Stok menipis">!</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($obat['tgl_kadaluarsa'])): ?>
                                <?= date('d/m/Y', strtotime($obat['tgl_kadaluarsa'])) ?>
                                <?php if ($mendekatiKedaluwarsa): ?>
                                    <span class="badge bg-danger" title="Mendekati kedaluwarsa">ED</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <?php if (isAdmin()): ?>
                        <td class="text-center text-nowrap">
                            <a href="edit.php?id=<?= (int)$obat['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <button onclick="konfirmasiHapus('hapus.php?id=<?= (int)$obat['id'] ?>', '<?= bersih($obat['nama']) ?>')"
                                    class="btn btn-sm btn-outline-danger">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../templates/footer.php'; ?>
