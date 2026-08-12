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

require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
  <!-- Toast Notification when added to cart -->
  <?php if (isset($_GET['status']) && $_GET['status'] === 'added'): ?>
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: 'Produk berhasil masuk ke keranjang!',
          showConfirmButton: false,
          timer: 3000,
          timerProgressBar: true
        });
      });
    </script>
  <?php endif; ?>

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
        <div class="card card-produk h-100 shadow-sm border-0 rounded-4 overflow-hidden">
          <div class="position-relative">
            <img src="<?= get_foto_produk($p['foto']) ?>" class="card-img-top" style="height: 190px; object-fit: cover;" alt="<?= e($p['nama_produk']) ?>">
            <div class="position-absolute top-0 end-0 m-2">
              <?= badge_stok($p['stok_status'], $p['stok_jumlah'] ?? 10) ?>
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

              <!-- Button Tambah ke Keranjang -->
              <?php if ($p['stok_status'] === 'Habis' || ($p['stok_jumlah'] ?? 10) <= 0): ?>
                <button type="button" class="btn btn-secondary btn-sm w-100 fw-semibold rounded-3 py-2 mb-2" disabled>
                  <i class="fa-solid fa-ban me-1"></i> Stok Habis
                </button>
              <?php else: ?>
                <button type="button" class="btn btn-bumdes btn-sm w-100 fw-semibold rounded-3 py-2 mb-2 shadow-sm"
                  onclick="openModalStok({
                    id: <?= (int)$p['id'] ?>,
                    nama: '<?= addslashes(e($p['nama_produk'])) ?>',
                    harga: <?= (int)$p['harga'] ?>,
                    hargaFormatted: '<?= format_rupiah($p['harga']) ?>',
                    stok: <?= (int)($p['stok_jumlah'] ?? 10) ?>,
                    foto: '<?= get_foto_produk($p['foto']) ?>'
                  })">
                  <i class="fa-solid fa-cart-plus me-1"></i> + Tambah
                </button>
              <?php endif; ?>

              <!-- Button Lihat Detail -->
              <a href="<?= base_url('produk_detail.php?id=' . $p['id']) ?>" class="btn btn-outline-success btn-sm w-100 fw-semibold rounded-3 py-2">
                Lihat Detail
              </a>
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

<!-- Modal Pilih Jumlah Stok (Pilih Stok) -->
<div class="modal fade" id="modalPilihStok" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
      <form id="modalProdForm" method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" id="modalProdId" name="product_id" value="">
        
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="fa-solid fa-cart-plus text-success me-2"></i> Pilih Jumlah Stok</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <!-- Product Summary Header -->
          <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-4">
            <img id="modalProdImg" src="" class="rounded-3 shadow-sm" style="width: 70px; height: 70px; object-fit: cover;">
            <div class="overflow-hidden">
              <h6 id="modalProdTitle" class="fw-bold text-dark mb-1 text-truncate"></h6>
              <div id="modalProdPriceText" class="fw-bold text-success fs-6 mb-1"></div>
              <small id="modalProdStockText" class="text-muted d-block small"></small>
            </div>
          </div>

          <!-- Quantity Stepper -->
          <div class="mb-4 text-center">
            <label class="form-label fw-semibold small text-secondary d-block mb-2">Tentukan Jumlah Pesanan:</label>
            <div class="input-group input-group-lg" style="max-width: 200px; margin: 0 auto;">
              <button class="btn btn-outline-secondary px-3" type="button" id="btnQtyMinus"><i class="fa-solid fa-minus"></i></button>
              <input type="number" id="modalProdQty" name="jumlah" class="form-control text-center fw-bold fs-5 bg-white" value="1" min="1" readonly>
              <button class="btn btn-outline-secondary px-3" type="button" id="btnQtyPlus"><i class="fa-solid fa-plus"></i></button>
            </div>
          </div>

          <!-- Total Calculation Card -->
          <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border bg-white mb-2">
            <span class="text-secondary small fw-semibold">Total Pesanan:</span>
            <span id="modalProdSubtotalText" class="fw-bold text-success fs-5"></span>
          </div>
        </div>

        <div class="modal-footer border-0 pt-0 p-4">
          <button type="submit" class="btn btn-bumdes btn-lg w-100 fw-bold rounded-3 shadow-sm py-2">
            <i class="fa-solid fa-cart-shopping me-2"></i> Masukkan ke Keranjang
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let currentProd = null;

function openModalStok(prod) {
  currentProd = prod;
  document.getElementById('modalProdId').value = prod.id;
  document.getElementById('modalProdForm').action = '<?= base_url("keranjang.php?action=add&redirect=katalog&id=") ?>' + prod.id;
  document.getElementById('modalProdImg').src = prod.foto;
  document.getElementById('modalProdTitle').textContent = prod.nama;
  document.getElementById('modalProdPriceText').textContent = prod.hargaFormatted;
  document.getElementById('modalProdStockText').textContent = 'Stok tersedia: ' + prod.stok + ' pcs';
  
  const qtyInput = document.getElementById('modalProdQty');
  qtyInput.value = 1;

  const updateSubtotal = function() {
    const qty = parseInt(qtyInput.value) || 1;
    const subtotal = qty * prod.harga;
    document.getElementById('modalProdSubtotalText').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
  };

  document.getElementById('btnQtyMinus').onclick = function() {
    let val = parseInt(qtyInput.value) || 1;
    if (val > 1) {
      qtyInput.value = val - 1;
      updateSubtotal();
    }
  };

  document.getElementById('btnQtyPlus').onclick = function() {
    let val = parseInt(qtyInput.value) || 1;
    if (val < prod.stok) {
      qtyInput.value = val + 1;
      updateSubtotal();
    }
  };

  updateSubtotal();

  const modal = new bootstrap.Modal(document.getElementById('modalPilihStok'));
  modal.show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
