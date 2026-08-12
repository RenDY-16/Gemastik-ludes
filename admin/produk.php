<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Manajemen Katalog Produk - Admin';

if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['hapus']]);
    header('Location: produk.php?msg=hapus');
    exit;
}

$produk_list = $pdo->query("
    SELECT p.*, u.nama_umkm, k.nama_kategori
    FROM produk p
    JOIN umkm u ON u.id = p.umkm_id
    JOIN kategori k ON k.id = p.kategori_id
    ORDER BY p.created_at DESC
")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h3 class="fw-bold mb-1">Manajemen Katalog Produk</h3>
        <p class="text-muted mb-0">Seluruh produk dari semua mitra UMKM</p>
      </div>
      <a href="produk_form.php" class="btn btn-bumdes"><i class="fa-solid fa-plus"></i> Tambah Produk</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success py-2">Data berhasil diproses.</div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-bumdes mb-0 align-middle">
          <thead>
            <tr><th>#</th><th>Produk</th><th>Kategori</th><th>UMKM</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($produk_list as $p): ?>
              <tr>
                <td>
                  <img src="<?= get_foto_produk($p['foto']) ?>" width="40" height="40" class="rounded me-2" style="object-fit: cover;" alt="<?= e($p['nama_produk']) ?>">
                  <?= e($p['nama_produk']) ?>
                </td>
                <td><?= e($p['nama_kategori']) ?></td>
                <td><?= e($p['nama_umkm']) ?></td>
                <td><?= format_rupiah($p['harga']) ?></td>
                <td><span class="badge bg-info-subtle text-dark"><?= e($p['stok_status']) ?></span></td>
                <td>
                  <a href="produk_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                  <a href="produk.php?hapus=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus produk ini?')"><i class="fa-solid fa-trash"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($produk_list)): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Belum ada produk.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
