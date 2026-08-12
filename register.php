<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $no_hp        = trim($_POST['no_hp'] ?? '');
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi'] ?? '';
    $role         = ($_POST['role'] ?? 'pembeli') === 'penjual' ? 'penjual' : 'pembeli';
    $nama_umkm    = trim($_POST['nama_umkm'] ?? '');

    if ($nama_lengkap === '' || $username === '' || $password === '') {
        $error = 'Nama lengkap, username, dan password wajib diisi.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($role === 'penjual' && $nama_umkm === '') {
        $error = 'Nama usaha/UMKM wajib diisi untuk pendaftaran sebagai mitra UMKM.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = :u");
        $cek->execute(['u' => $username]);
        if ($cek->fetch()) {
            $error = 'Username sudah digunakan, silakan pilih username lain.';
        } else {
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, email, no_hp, role) VALUES (:u,:p,:n,:e,:hp,:r)");
                $stmt->execute([
                    'u' => $username, 'p' => $hash, 'n' => $nama_lengkap,
                    'e' => $email ?: null, 'hp' => $no_hp ?: null, 'r' => $role,
                ]);
                $user_id = $pdo->lastInsertId();

                if ($role === 'penjual') {
                    $stmt2 = $pdo->prepare("INSERT INTO umkm (user_id, nama_umkm, pemilik, alamat, no_hp, status) VALUES (:uid,:nu,:pemilik,:alamat,:hp,'aktif')");
                    $stmt2->execute([
                        'uid' => $user_id, 'nu' => $nama_umkm, 'pemilik' => $nama_lengkap,
                        'alamat' => trim($_POST['alamat'] ?? '') ?: 'Desa Moncongloe Lappara', 'hp' => $no_hp ?: null,
                    ]);
                }
                $pdo->commit();
                log_aktivitas($pdo, "Pendaftaran akun baru ($username, role: $role)", $user_id);
                $success = 'Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.';
            } catch (Exception $ex) {
                $pdo->rollBack();
                $error = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
            }
        }
    }
}

$page_title = 'Daftar Akun - BUMDes Berkah';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="card auth-card" style="max-width:560px;">
    <div class="auth-head">
      <i class="fa-solid fa-user-plus fa-2x mb-2"></i>
      <h4 class="mb-0">Daftar Akun Baru</h4>
      <p class="small mb-0 opacity-75">Sebagai pembeli atau mitra UMKM BUMDes Berkah</p>
    </div>
    <div class="card-body p-4">
      <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success py-2"><?= e($success) ?> <a href="<?= base_url('login.php') ?>">Masuk sekarang</a></div>
      <?php else: ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Daftar sebagai</label>
          <select name="role" id="roleSelect" class="form-select" onchange="document.getElementById('umkmFields').style.display = this.value === 'penjual' ? 'block' : 'none'">
            <option value="pembeli" <?= (($_POST['role'] ?? '') === 'pembeli') ? 'selected' : '' ?>>Pembeli / Konsumen</option>
            <option value="penjual" <?= (($_POST['role'] ?? '') === 'penjual') ? 'selected' : '' ?>>Mitra UMKM / Penjual</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" class="form-control" required value="<?= e($_POST['nama_lengkap'] ?? '') ?>">
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required value="<?= e($_POST['username'] ?? '') ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($_POST['no_hp'] ?? '') ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div id="umkmFields" style="display:<?= (($_POST['role'] ?? '') === 'penjual') ? 'block' : 'none' ?>">
          <hr>
          <p class="small fw-semibold text-muted mb-2">Data Usaha UMKM</p>
          <div class="mb-3">
            <label class="form-label">Nama Usaha/UMKM</label>
            <input type="text" name="nama_umkm" class="form-control" value="<?= e($_POST['nama_umkm'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat Usaha</label>
            <input type="text" name="alamat" class="form-control" placeholder="cth: Kawasan Kuliner Savana Lappara" value="<?= e($_POST['alamat'] ?? '') ?>">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="konfirmasi" class="form-control" required>
          </div>
        </div>
        <button type="submit" class="btn btn-bumdes w-100">Daftar</button>
      </form>
      <p class="text-center small text-muted mt-3 mb-0">
        Sudah punya akun? <a href="<?= base_url('login.php') ?>">Masuk di sini</a>
      </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
