<?php
/*
 * login.php
 * Form login multi-user. Memverifikasi username + password (bcrypt),
 * lalu menyimpan identitas user ke session dan mengarahkan sesuai role.
 *
 * Keamanan tambahan:
 *   - Login limiter: max 5 percobaan dalam 10 menit (disimpan di session)
 *   - Redirect sesuai role: admin → dashboard, kasir → transaksi baru
 *
 * Halaman ini berada di ROOT aplikasi, jadi $authPrefix dikosongkan.
 */

$authPrefix = '';
require_once 'config/auth.php';
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

// Kalau sudah login, tidak perlu lihat form login lagi.
if (sudahLogin()) {
    header("Location: index.php");
    exit;
}

// ── Login Limiter ─────────────────────────────────────────────────
// Konfigurasi: max 5 percobaan gagal dalam 10 menit.
define('LOGIN_MAX_ATTEMPT',  5);
define('LOGIN_WINDOW_SEC',  600); // 10 menit

if (!isset($_SESSION['login_attempts']))  $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_first_try'])) $_SESSION['login_first_try'] = time();

// Reset counter jika window sudah lewat
if ((time() - $_SESSION['login_first_try']) > LOGIN_WINDOW_SEC) {
    $_SESSION['login_attempts']  = 0;
    $_SESSION['login_first_try'] = time();
}

$terkunci  = ($_SESSION['login_attempts'] >= LOGIN_MAX_ATTEMPT);
$sisaDetik = max(0, LOGIN_WINDOW_SEC - (time() - $_SESSION['login_first_try']));
$sisaMenit = ceil($sisaDetik / 60);
// ─────────────────────────────────────────────────────────────────

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Cek apakah akun sedang dikunci oleh limiter
    if ($terkunci) {
        $error = "Terlalu banyak percobaan login. Coba lagi dalam {$sisaMenit} menit.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = "Username dan password wajib diisi.";
        } else {
            // Ambil user berdasarkan username (prepared statement).
            $stmt = mysqli_prepare($koneksi, "SELECT id, nama, password, role FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            // Verifikasi password dengan hash bcrypt yang tersimpan.
            if ($user && password_verify($password, $user['password'])) {
                // Reset limiter & regenerate session setelah login berhasil.
                $_SESSION['login_attempts']  = 0;
                $_SESSION['login_first_try'] = time();
                session_regenerate_id(true);

                $_SESSION['user_id']        = (int)$user['id'];
                $_SESSION['user_nama']      = $user['nama'];
                $_SESSION['user_role']      = $user['role'];
                $_SESSION['last_activity']  = time(); // untuk session timeout

                // Redirect sesuai role
                if ($user['role'] === 'admin') {
                    header("Location: obat/index.php");
                } else {
                    header("Location: transaksi/baru.php");
                }
                exit;
            } else {
                // Catat percobaan gagal
                $_SESSION['login_attempts']++;
                $sisa = LOGIN_MAX_ATTEMPT - $_SESSION['login_attempts'];
                if ($sisa > 0) {
                    $error = "Username atau password salah. Sisa percobaan: {$sisa}.";
                } else {
                    $terkunci = true;
                    $error = "Akun dikunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam {$sisaMenit} menit.";
                }
            }
        }
    }
}

$judulHalaman = "Login";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Apotekku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">

<div class="container" style="max-width:420px;">
    <div class="text-center mt-5 mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
             style="width:64px;height:64px;background:#0a7d5a;color:#fff;">
            <i class="fa-solid fa-prescription-bottle-medical fa-2x"></i>
        </div>
        <h3 class="fw-bold mb-0" style="color:#0a7d5a;">Apotekku</h3>
        <div class="text-muted small">Sistem Informasi Apotek</div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h5 class="card-title mb-3">Masuk</h5>

            <?php if ($terkunci): ?>
                <div class="alert alert-danger py-2">
                    <i class="fa-solid fa-lock me-1"></i>
                    <strong>Akses dikunci.</strong> Terlalu banyak percobaan gagal.
                    Silakan coba lagi dalam <strong><?= $sisaMenit ?> menit</strong>.
                </div>
            <?php elseif ($error !== ''): ?>
                <div class="alert alert-danger py-2">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i><?= bersih($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!$terkunci && $_SESSION['login_attempts'] > 0): ?>
                <div class="small text-muted mb-2">
                    Percobaan gagal: <strong class="text-warning"><?= (int)$_SESSION['login_attempts'] ?> / <?= LOGIN_MAX_ATTEMPT ?></strong>
                    <div class="progress mt-1" style="height:4px;">
                        <div class="progress-bar bg-warning" style="width:<?= ((int)$_SESSION['login_attempts'] / LOGIN_MAX_ATTEMPT) * 100 ?>%"></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="username" class="form-control" autofocus required
                               value="<?= bersih($_POST['username'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                </button>
            </form>
        </div>
    </div>

    <p class="text-center text-muted small mt-4">
        Apotekku &copy; <?= date('Y') ?>
    </p>
</div>

<script>
// Menampilkan notifikasi dari parameter URL ?pesan=...&tipe=...
(function () {
    const params = new URLSearchParams(window.location.search);
    const pesan = params.get('pesan');
    const tipe  = params.get('tipe') || 'info';
    if (pesan) {
        Swal.fire({ text: pesan, icon: tipe, timer: 2200, showConfirmButton: false });
    }
})();
</script>
</body>
</html>
