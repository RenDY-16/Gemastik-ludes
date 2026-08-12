<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$page_title = 'Produk Saya - BUMDes Berkah';

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();
if (!$umkm) {
  header('Location: profil.php?setup=1');
  exit;
}

if (isset($_GET['hapus'])) {
  $del_id = (int)$_GET['hapus'];
  $del = $pdo->prepare("DELETE FROM produk WHERE id = :id AND umkm_id = :uid");
  $del->execute(['id' => $del_id, 'uid' => $umkm['id']]);
  log_aktivitas($pdo, "Menghapus produk #$del_id");
  header('Location: produk.php?msg=hapus');
  exit;
}

$search = trim($_GET['q'] ?? '');
$kategori_filter = (int)($_GET['kategori'] ?? 0);

$query = "
    SELECT p.*, k.nama_kategori
    FROM produk p 
    JOIN kategori k ON k.id = p.kategori_id
    WHERE p.umkm_id = :uid
";
$params = ['uid' => $umkm['id']];

if ($search !== '') {
    $query .= " AND p.nama_produk LIKE :search";
    $params['search'] = "%$search%";
}
if ($kategori_filter > 0) {
    $query .= " AND p.kategori_id = :kat";
    $params['kat'] = $kategori_filter;
}

$query .= " ORDER BY p.created_at DESC";

$produk_stmt = $pdo->prepare($query);
$produk_stmt->execute($params);
$produk_list = $produk_stmt->fetchAll();

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
  <!-- Header Bar -->
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h3 class="fw-bold mb-1"><i class="fa-solid fa-box text-success me-2"></i> Produk Saya</h3>
      <p class="text-muted mb-0">Kelola katalog &amp; stok produk milik <strong><?= e($umkm['nama_umkm']) ?></strong></p>
    </div>
    <a href="produk_form.php" class="btn btn-bumdes rounded-3 px-3 shadow-sm">
      <i class="fa-solid fa-plus me-1"></i> Tambah Produk Baru
    </a>
  </div>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
      <i class="fa-solid fa-circle-check me-2"></i>
      <?php if ($_GET['msg'] === 'hapus'): ?>
        Produk berhasil dihapus dari katalog toko Anda.
      <?php else: ?>
        Data produk berhasil diperbarui.
      <?php endif; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Search & Filter Bar -->
  <div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
      <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-6 col-lg-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" name="q" class="form-control bg-light border-start-0" placeholder="Cari nama produk Anda..." value="<?= e($search) ?>">
          </div>
        </div>
        <div class="col-md-4 col-lg-4">
          <select name="kategori" class="form-select form-select-sm bg-light" onchange="this.form.submit()">
            <option value="0">-- Semua Kategori --</option>
            <?php foreach ($kategori_list as $kat): ?>
              <option value="<?= $kat['id'] ?>" <?= $kategori_filter === (int)$kat['id'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 col-lg-3 d-flex gap-2">
          <button type="submit" class="btn btn-bumdes btn-sm px-3 flex-fill">Cari</button>
          <?php if ($search !== '' || $kategori_filter > 0): ?>
            <a href="produk.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i></a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Product Cards Grid -->
  <div class="row g-4">
    <?php foreach ($produk_list as $p): ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="card card-produk border-0 shadow-sm rounded-4 overflow-hidden h-100 position-relative">
          
          <!-- Image Section with Overlay Badges -->
          <div class="position-relative overflow-hidden bg-light" style="height: 180px;">
            <img src="<?= get_foto_produk($p['foto']) ?>" class="w-100 h-100" style="object-fit: cover; transition: transform 0.3s ease;" alt="<?= e($p['nama_produk']) ?>">
            
            <!-- Category Badge (Top Left) -->
            <div class="position-absolute top-0 start-0 m-2">
              <span class="badge bg-dark bg-opacity-75 backdrop-blur text-white small fw-normal">
                <?= e($p['nama_kategori']) ?>
              </span>
            </div>

            <!-- Stock Status Badge (Top Right) -->
            <div class="position-absolute top-0 end-0 m-2">
              <?= badge_stok($p['stok_status'], $p['stok_jumlah']) ?>
            </div>
          </div>

          <!-- Card Body -->
          <div class="card-body d-flex flex-column p-3">
            <h6 class="fw-bold text-dark text-truncate mb-1" title="<?= e($p['nama_produk']) ?>">
              <?= e($p['nama_produk']) ?>
            </h6>
            
            <div class="d-flex justify-content-between align-items-baseline mb-2">
              <span class="fs-6 fw-bold text-success"><?= format_rupiah($p['harga']) ?></span>
              <small class="text-muted" style="font-size: 0.78rem;">
                <i class="fa-solid fa-boxes-stacked me-1 text-secondary"></i>Stok: <?= (int)$p['stok_jumlah'] ?>
              </small>
            </div>

            <?php if (!empty($p['deskripsi'])): ?>
              <p class="small text-muted mb-3 flex-grow-1" style="font-size: 0.82rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                <?= e($p['deskripsi']) ?>
              </p>
            <?php else: ?>
              <div class="flex-grow-1"></div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="pt-2 mt-auto border-top d-flex gap-2">
              <a href="produk_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-success btn-sm flex-fill rounded-3 fw-semibold">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit
              </a>
              <a href="produk.php?hapus=<?= (int)$p['id'] ?>" 
                 class="btn btn-outline-danger btn-sm rounded-3 px-3"
                 onclick="return confirm('Apakah Anda yakin ingin menghapus produk <?= addslashes(e($p['nama_produk'])) ?>?')">
                <i class="fa-solid fa-trash-can"></i>
              </a>
            </div>
          </div>

        </div>
      </div>
    <?php endforeach; ?>

    <?php if (empty($produk_list)): ?>
      <div class="col-12 text-center text-muted py-5">
        <div class="p-4 bg-white rounded-4 shadow-sm d-inline-block" style="max-width: 420px; width: 100%;">
          <i class="fa-solid fa-boxes-packing fa-3x text-success opacity-50 mb-3"></i>
          <h5 class="fw-bold text-dark mb-1">Belum Ada Produk</h5>
          <p class="small text-muted mb-3">Toko Anda belum memiliki produk terdaftar. Mulai tambahkan produk unggulan Anda sekarang!</p>
          <a href="produk_form.php" class="btn btn-bumdes btn-sm px-4 rounded-3"><i class="fa-solid fa-plus me-1"></i> Tambah Produk Pertama</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>