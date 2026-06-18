</main>

<footer class="text-center text-muted py-3 small">
    Apotekku &mdash; Sistem Informasi Apotek &copy; <?= date('Y') ?>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 (untuk konfirmasi & notifikasi) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Konfirmasi sebelum menghapus (menonaktifkan) obat
function konfirmasiHapus(url, namaObat) {
    Swal.fire({
        title: 'Hapus obat?',
        html: 'Obat <b>' + namaObat + '</b> akan dinonaktifkan dari daftar.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal'
    }).then((hasil) => {
        if (hasil.isConfirmed) {
            window.location.href = url;
        }
    });
}

// Menampilkan notifikasi dari parameter URL ?pesan=...&tipe=...
(function () {
    const params = new URLSearchParams(window.location.search);
    const pesan = params.get('pesan');
    const tipe  = params.get('tipe') || 'success';
    if (pesan) {
        Swal.fire({
            text: pesan,
            icon: tipe,
            timer: 2000,
            showConfirmButton: false
        });
    }
})();
</script>
</body>
</html>
