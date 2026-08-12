<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Katalog Produk - BUMDes Berkah';

$keyword     = trim($_GET['q'] ?? '');
$kategori_id = $_GET['kategori'] ?? '';
$sort        = $_GET['sort'] ?? 'terbaru';

$sql = "SELECT p.*, u.nama_umkm, k.nama_kategori,
        (SELECT AVG(rating) FROM ulasan ul WHERE ul.produk_id = p.id) AS avg_rating,
        (SELECT COUNT(id) FROM ulasan ul WHERE ul.produk_id = p.id) AS count_rating
        FROM produk p
        JOIN umkm u ON u.id = p.umkm_id
        JOIN kategori k ON k.id = p.kategori_id
        WHERE u.status = 'aktif'";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (p.nama_produk LIKE :kw OR u.nama_umkm LIKE :kw)";
    $params['kw'] = '%' . $keyword . '%';
}
if ($kategori_id !== '') {
    $sql .= " AND p.kategori_id = :kat";
    $params['kat'] = $kategori_id;
}

switch ($sort) {
    case 'murah':
        $sql .= " ORDER BY p.harga ASC";
        break;
    case 'mahal':
        $sql .= " ORDER BY p.harga DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produk_list = $stmt->fetchAll();

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

function badge_stok($status, $jumlah) {
    if ($jumlah <= 0 || $status === 'Habis') {
        return '<span class="badge badge-stok-habis">Habis</span>';
    }
    $map = ['Ready' => 'badge-stok-ready', 'Pre-Order' => 'badge-stok-preorder'];
    $class = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
      <h3 class="fw-bold mb-1 text-dark">Katalog Produk UMKM</h3>
      <p class="text-muted small mb-0">Temukan produk unggulan dan oleh-oleh khas Desa Moncongloe Lappara</p>
    </div>
    <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill mt-2 mt-md-0">
      <?= count($produk_list) ?> Produk Tersedia
    </span>
  </div>

  <!-- Filter Card Minimalist -->
  <form method="GET" class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4 bg-white">
    <div class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-semibold text-secondary">Pencarian</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
          <input type="text" name="q" class="form-control bg-light border-start-0 ps-0" placeholder="Cari nama produk atau UMKM..." value="<?= e($keyword) ?>">
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold text-secondary">Kategori</label>
        <select name="kategori" class="form-select bg-light">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategori_list as $k): ?>
            <option value="<?= (int)$k['id'] ?>" <?= ($kategori_id == $k['id']) ? 'selected' : '' ?>>
              <?= e($k['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold text-secondary">Urutkan</label>
        <select name="sort" class="form-select bg-light">
          <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
          <option value="murah" <?= $sort === 'murah' ? 'selected' : '' ?>>Harga: Terendah</option>
          <option value="mahal" <?= $sort === 'mahal' ? 'selected' : '' ?>>Harga: Tertinggi</option>
        </select>
      </div>
      <div class="col-12 d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
        <a href="katalog.php" class="btn btn-light border text-secondary btn-sm px-3 rounded-3">Reset Filter</a>
        <button type="submit" class="btn btn-bumdes btn-sm px-4 rounded-3"><i class="fa-solid fa-filter me-1"></i> Terapkan Filter</button>
      </div>
    </div>
  </form>

  <!-- Product Cards Grid -->
  <div class="row g-4">
    <?php foreach ($produk_list as $p): ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="card card-produk h-100 shadow-sm">
          <div class="position-relative">
            <img src="<?= get_foto_produk($p['foto']) ?>" class="card-img-top" style="height: 190px; object-fit: cover;" alt="<?= e($p['nama_produk']) ?>">
            <div class="position-absolute top-0 end-0 m-2">
              <?= badge_stok($p['stok_status'], $p['stok_jumlah']) ?>
            </div>
          </div>
          <div class="card-body d-flex flex-column p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-light text-secondary border small fw-normal"><?= e($p['nama_kategori']) ?></span>
              <?php if (!empty($p['avg_rating'])): ?>
                <span class="small text-warning fw-bold"><i class="fa-solid fa-star"></i> <?= round($p['avg_rating'], 1) ?></span>
              <?php endif; ?>
            </div>
            <h6 class="mb-1 fw-bold text-dark text-truncate"><?= e($p['nama_produk']) ?></h6>
            <p class="small text-muted mb-3"><i class="fa-solid fa-store me-1"></i> <?= e($p['nama_umkm']) ?></p>
            <div class="mt-auto">
              <p class="harga text-success fw-bold fs-6 mb-2"><?= format_rupiah($p['harga']) ?></p>
              <a href="<?= base_url('produk_detail.php?id=' . $p['id']) ?>" class="btn btn-outline-success btn-sm w-100 fw-semibold rounded-3 py-2">Lihat Detail</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (empty($produk_list)): ?>
      <div class="col-12 text-center text-muted py-5">
        <i class="fa-solid fa-box-open fa-3x mb-3"></i>
        <h5>Produk Tidak Ditemukan</h5>
        <p class="small">Coba ubah kata kunci atau kategori pencarian Anda.</p>
        <a href="katalog.php" class="btn btn-outline-success btn-sm">Lihat Semua Produk</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
