<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Manajemen Data UMKM - Admin';

// Hapus UMKM
if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM umkm WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['hapus']]);
    header('Location: umkm.php?msg=hapus');
    exit;
}

$umkm_list = $pdo->query("
    SELECT u.*, us.username, us.email,
        (SELECT COUNT(*) FROM produk p WHERE p.umkm_id = u.id) AS total_produk
    FROM umkm u
    JOIN users us ON us.id = u.user_id
    ORDER BY u.created_at DESC
")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h3 class="fw-bold mb-1">Manajemen Data UMKM</h3>
        <p class="text-muted mb-0">Kelola profil pelaku usaha lokal Desa Moncongloe Lappara</p>
      </div>
      <a href="umkm_form.php" class="btn btn-bumdes"><i class="fa-solid fa-plus"></i> Tambah UMKM</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success py-2">Data berhasil <?= $_GET['msg'] === 'hapus' ? 'dihapus' : 'disimpan' ?>.</div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-bumdes mb-0 align-middle">
          <thead>
            <tr><th>#</th><th>Nama UMKM</th><th>Pemilik</th><th>Akun</th><th>Kontak</th><th>Produk</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($umkm_list as $u): ?>
              <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['nama_umkm']) ?></td>
                <td><?= e($u['pemilik']) ?></td>
                <td><code><?= e($u['username']) ?></code></td>
                <td><?= e($u['no_hp']) ?></td>
                <td><span class="badge bg-secondary"><?= (int)$u['total_produk'] ?> produk</span></td>
                <td>
                  <span class="badge <?= $u['status'] === 'aktif' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($u['status'])) ?></span>
                </td>
                <td>
                  <a href="umkm_form.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                  <a href="umkm.php?hapus=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus UMKM ini beserta seluruh produknya?')"><i class="fa-solid fa-trash"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($umkm_list)): ?>
              <tr><td colspan="8" class="text-center text-muted py-3">Belum ada data UMKM.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
