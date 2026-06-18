<?php
/*
 * transaksi/baru.php
 * Halaman kasir untuk membuat transaksi penjualan baru.
 *
 * Inti penting: proses simpan memakai MySQL TRANSACTION
 * (begin_transaction -> commit/rollback). Kalau ada satu langkah gagal
 * (misal stok tidak cukup di tengah proses), SEMUA dibatalkan (rollback)
 * sehingga stok & data transaksi tidak rusak sebagian.
 *
 * Keamanan: harga & stok TIDAK dipercaya dari browser. Server membaca
 * ulang harga & stok terbaru dari database (SELECT ... FOR UPDATE).
 *
 * Kasir diambil otomatis dari session (sudah login).
 * Akses: admin & kasir.
 */

require_once '../config/auth.php';
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';

wajibLogin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kasir otomatis dari session (sudah login)
    $kasirId    = (int)idUser();
    $metode     = trim($_POST['metode_bayar'] ?? 'tunai');
    $bayar      = (int)($_POST['bayar'] ?? 0);
    $itemObat   = $_POST['item_obat']   ?? [];
    $itemJumlah = $_POST['item_jumlah'] ?? [];

    try {
        if ($kasirId === 0)         throw new Exception("Kasir belum dipilih.");
        if (count($itemObat) === 0) throw new Exception("Keranjang masih kosong.");

        mysqli_begin_transaction($koneksi);

        // 1) Validasi tiap item + hitung total (harga diambil ULANG dari DB)
        $total = 0;
        $itemValid = [];
        for ($i = 0; $i < count($itemObat); $i++) {
            $oid = (int)$itemObat[$i];
            $qty = (int)$itemJumlah[$i];
            if ($qty <= 0) continue;

            $stmt = mysqli_prepare($koneksi, "SELECT nama, harga, stok FROM obat WHERE id = ? AND is_aktif = 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "i", $oid);
            mysqli_stmt_execute($stmt);
            $obat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$obat) throw new Exception("Ada item yang tidak ditemukan / sudah nonaktif.");
            if ($qty > (int)$obat['stok']) {
                throw new Exception("Stok \"{$obat['nama']}\" tidak cukup (sisa {$obat['stok']}).");
            }

            $harga = (int)$obat['harga'];
            $subtotal = $harga * $qty;
            $total += $subtotal;
            $itemValid[] = ['id' => $oid, 'harga' => $harga, 'qty' => $qty, 'subtotal' => $subtotal];
        }

        if (count($itemValid) === 0) throw new Exception("Tidak ada item dengan jumlah valid.");
        if ($bayar < $total) throw new Exception("Uang bayar (" . rupiah($bayar) . ") kurang dari total (" . rupiah($total) . ").");

        $kembalian = $bayar - $total;

        // 2) Simpan header transaksi (kode sementara dulu)
        $kodeSementara = "TMP" . uniqid();
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO transaksi (kode_transaksi, user_id, total, bayar, kembalian, metode_bayar)
             VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "siiiis", $kodeSementara, $kasirId, $total, $bayar, $kembalian, $metode);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Gagal menyimpan transaksi: " . mysqli_error($koneksi));
        $trxId = mysqli_insert_id($koneksi);

        // Kode transaksi rapi & unik berdasarkan id: TRX20260617-0001
        $kode = "TRX" . date("Ymd") . "-" . str_pad($trxId, 4, "0", STR_PAD_LEFT);
        $stmt = mysqli_prepare($koneksi, "UPDATE transaksi SET kode_transaksi = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $kode, $trxId);
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Gagal membuat kode transaksi.");

        // 3) Simpan detail + kurangi stok tiap item
        foreach ($itemValid as $it) {
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO detail_transaksi (transaksi_id, obat_id, jumlah, harga_satuan, subtotal)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiiii", $trxId, $it['id'], $it['qty'], $it['harga'], $it['subtotal']);
            if (!mysqli_stmt_execute($stmt)) throw new Exception("Gagal menyimpan detail transaksi.");

            $stmt = mysqli_prepare($koneksi, "UPDATE obat SET stok = stok - ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $it['qty'], $it['id']);
            if (!mysqli_stmt_execute($stmt)) throw new Exception("Gagal memperbarui stok.");
        }

        // 4) Sukses -> commit
        mysqli_commit($koneksi);

        // PRG: redirect ke struk supaya refresh tidak menyimpan 2x
        header("Location: struk.php?id=" . $trxId . "&baru=1");
        exit;

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $error = $e->getMessage();
    }
}

$obatRes   = mysqli_query($koneksi, "SELECT id, kode_obat, nama, harga, stok, satuan FROM obat WHERE is_aktif = 1 AND stok > 0 ORDER BY nama");
$obatData  = [];
while ($o = mysqli_fetch_assoc($obatRes)) $obatData[] = $o;

$judulHalaman = "Transaksi Baru";
require_once '../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-cash-register me-2"></i>Transaksi Baru</h3>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-clock-rotate-left me-1"></i> Riwayat</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= bersih($error) ?></div>
<?php endif; ?>

<form method="post" id="formTransaksi">
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-3">Tambah Item</h6>
                    <div class="mb-2">
                        <label class="form-label">Item</label>
                        <select id="pilihObat" class="form-select">
                            <option value="">-- Pilih item --</option>
                            <?php foreach ($obatData as $o): ?>
                                <option value="<?= (int)$o['id'] ?>"
                                        data-nama="<?= bersih($o['nama']) ?>"
                                        data-harga="<?= (int)$o['harga'] ?>"
                                        data-stok="<?= (int)$o['stok'] ?>"
                                        data-satuan="<?= bersih($o['satuan']) ?>">
                                    <?= bersih($o['nama']) ?> (stok <?= (int)$o['stok'] ?> <?= bersih($o['satuan']) ?>) - <?= rupiah($o['harga']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-5">
                            <label class="form-label">Jumlah</label>
                            <input type="number" id="pilihJumlah" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-7">
                            <button type="button" class="btn btn-success w-100" onclick="tambahItem()">
                                <i class="fa-solid fa-plus me-1"></i> Masukkan Keranjang
                            </button>
                        </div>
                    </div>
                    <?php if (count($obatData) === 0): ?>
                        <p class="text-danger small mt-3 mb-0">Tidak ada item dengan stok tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-3">Keranjang</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center" style="width:90px;">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="keranjang">
                                <tr id="kosong"><td colspan="5" class="text-center text-muted py-3">Keranjang kosong</td></tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">TOTAL</th>
                                    <th class="text-end" id="totalText">Rp 0</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <hr>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kasir</label>
                            <input type="text" class="form-control" disabled value="<?= bersih(namaUser()) ?>">
                            <input type="hidden" name="kasir_id" value="<?= idUser() ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Metode Bayar</label>
                            <select name="metode_bayar" class="form-select">
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Uang Bayar</label>
                            <input type="number" name="bayar" id="bayar" class="form-control" min="0" value="0" oninput="hitungKembalian()">
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Kembalian:</span>
                                <strong id="kembalianText">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary w-100" id="btnSimpan" disabled>
                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan & Cetak Struk
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
let keranjang = [];

function rupiah(n){ return 'Rp ' + (n||0).toLocaleString('id-ID'); }

function tambahItem(){
    const id  = parseInt(document.getElementById('pilihObat').value);
    const qty = parseInt(document.getElementById('pilihJumlah').value);
    if(!id){ Swal.fire({text:'Pilih item dulu.', icon:'info', timer:1500, showConfirmButton:false}); return; }
    if(!qty || qty < 1){ Swal.fire({text:'Jumlah minimal 1.', icon:'info', timer:1500, showConfirmButton:false}); return; }

    const select = document.getElementById('pilihObat');
    const option = select.options[select.selectedIndex];
    const obat = {
        id: id,
        nama: option.dataset.nama,
        harga: parseInt(option.dataset.harga),
        stok: parseInt(option.dataset.stok),
        satuan: option.dataset.satuan
    };
    const adaDiKeranjang = keranjang.find(k => k.id === id);
    const qtyTotal = (adaDiKeranjang ? adaDiKeranjang.qty : 0) + qty;

    if(qtyTotal > obat.stok){
        Swal.fire({text:'Jumlah melebihi stok (sisa '+obat.stok+').', icon:'warning'}); return;
    }
    if(adaDiKeranjang){ adaDiKeranjang.qty = qtyTotal; }
    else { keranjang.push({id:id, nama:obat.nama, harga:obat.harga, stok:obat.stok, qty:qty}); }
    render();
}

function hapusItem(id){ keranjang = keranjang.filter(k => k.id !== id); render(); }

function ubahQty(id, val){
    const k = keranjang.find(x => x.id === id);
    let q = parseInt(val);
    if(!q || q < 1) q = 1;
    if(q > k.stok){ q = k.stok; Swal.fire({text:'Maksimal sesuai stok ('+k.stok+').', icon:'warning', timer:1500, showConfirmButton:false}); }
    k.qty = q; render();
}

function render(){
    const tbody = document.getElementById('keranjang');
    let total = 0;
    if(keranjang.length === 0){
        tbody.innerHTML = '<tr id="kosong"><td colspan="5" class="text-center text-muted py-3">Keranjang kosong</td></tr>';
    } else {
        tbody.innerHTML = keranjang.map(k => {
            const sub = k.harga * k.qty; total += sub;
            return '<tr>'
                + '<td>' + k.nama
                + '<input type="hidden" name="item_obat[]" value="' + k.id + '">'
                + '<input type="hidden" name="item_jumlah[]" value="' + k.qty + '"></td>'
                + '<td class="text-end">' + rupiah(k.harga) + '</td>'
                + '<td class="text-center"><input type="number" class="form-control form-control-sm text-center" style="width:70px;margin:auto;" value="' + k.qty + '" min="1" max="' + k.stok + '" onchange="ubahQty(' + k.id + ', this.value)"></td>'
                + '<td class="text-end">' + rupiah(sub) + '</td>'
                + '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusItem(' + k.id + ')"><i class="fa-solid fa-xmark"></i></button></td>'
                + '</tr>';
        }).join('');
    }
    document.getElementById('totalText').textContent = rupiah(total);
    document.getElementById('btnSimpan').disabled = (keranjang.length === 0);
    hitungKembalian();
}

function totalKeranjang(){ return keranjang.reduce((s,k)=> s + k.harga*k.qty, 0); }

function hitungKembalian(){
    const bayar = parseInt(document.getElementById('bayar').value) || 0;
    const total = totalKeranjang();
    const kembali = bayar - total;
    const el = document.getElementById('kembalianText');
    el.textContent = rupiah(kembali < 0 ? 0 : kembali);
    el.className = (bayar > 0 && bayar < total) ? 'text-danger' : '';
}

document.getElementById('formTransaksi').addEventListener('submit', function(e){
    const bayar = parseInt(document.getElementById('bayar').value) || 0;
    if(bayar < totalKeranjang()){
        e.preventDefault();
        Swal.fire({text:'Uang bayar kurang dari total.', icon:'error'});
    }
});
</script>

<?php require_once '../templates/footer.php'; ?>
