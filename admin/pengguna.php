<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Manajemen Pengguna - Admin';

if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM users WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['toggle']]);
    $u = $stmt->fetch();
    if ($u) {
        $new = $u['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $upd = $pdo->prepare("UPDATE users SET status = :s WHERE id = :id");
        $upd->execute(['s' => $new, 'id' => (int)$_GET['toggle']]);
    }
    header('Location: pengguna.php');
    exit;
}

$users_list = $pdo->query("SELECT * FROM users ORDER BY role, created_at DESC")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-1">Manajemen Pengguna</h3>
    <p class="text-muted mb-4">Seluruh akun admin, penjual (mitra UMKM), dan pembeli</p>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-bumdes mb-0 align-middle">
          <thead>
            <tr><th>#</th><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users_list as $u): ?>
              <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['nama_lengkap']) ?></td>
                <td><code><?= e($u['username']) ?></code></td>
                <td><?= e($u['email'] ?: '-') ?></td>
                <td><span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><span class="badge <?= $u['status'] === 'aktif' ? 'bg-success' : 'bg-danger' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <?php if ($u['role'] !== 'admin'): ?>
                    <a href="pengguna.php?toggle=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Ubah status akun ini?')">
                      <?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </a>
                  <?php else: ?>
                    <span class="text-muted small">-</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
