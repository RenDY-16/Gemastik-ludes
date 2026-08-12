<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'aktif') {
                $error = 'Akun Anda tidak aktif. Silakan hubungi admin BUMDes Berkah.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['username']      = $user['username'];
                $_SESSION['nama_lengkap']  = $user['nama_lengkap'];
                $_SESSION['role']          = $user['role'];

                log_aktivitas($pdo, 'User login ke sistem (' . $user['role'] . ')', $user['id']);

                redirect_by_role($user['role']);
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak') {
    $error = 'Anda tidak memiliki akses ke halaman tersebut.';
}

$page_title = 'Masuk - BUMDes Berkah';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="card auth-card">
    <div class="auth-head">
      <i class="fa-solid fa-leaf fa-2x mb-2"></i>
      <h4 class="mb-0">Masuk ke Akun Anda</h4>
      <p class="small mb-0 opacity-75">BUMDes Berkah - Moncongloe Lappara</p>
    </div>
    <div class="card-body p-4">
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-bumdes w-100">Masuk</button>
      </form>
      <p class="text-center small text-muted mt-3 mb-0">
        Belum punya akun? <a href="<?= base_url('register.php') ?>">Daftar sebagai pembeli / mitra UMKM</a>
      </p>
      <hr>
      <p class="small text-muted mb-1"><strong>Akun demo</strong> (password: <code>password123</code>):</p>
      <ul class="small text-muted mb-0 ps-3">
        <li>Admin &nbsp;: <code>admin</code></li>
        <li>Penjual : <code>umkm_jalangkote</code></li>
        <li>Pembeli : <code>budi_pembeli</code></li>
      </ul>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
