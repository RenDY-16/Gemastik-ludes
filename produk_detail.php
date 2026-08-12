<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, u.nama_umkm, u.pemilik, u.no_hp AS umkm_hp, u.alamat, k.nama_kategori
    FROM produk p
    JOIN umkm u ON u.id = p.umkm_id
    JOIN kategori k ON k.id = p.kategori_id
    WHERE p.id = :id
");
$stmt->execute(['id' => $id]);
$produk = $stmt->fetch();

if (!$produk) {
    header('Location: ' . base_url('katalog.php'));
    exit;
}

// Fetch Reviews & Average Rating
$stmt_rev = $pdo->prepare("
    SELECT ul.*, us.nama_lengkap
    FROM ulasan ul
    JOIN users us ON ul.pembeli_id = us.id
    WHERE ul.produk_id = :pid
    ORDER BY ul.created_at DESC
");
$stmt_rev->execute(['pid' => $id]);
$reviews = $stmt_rev->fetchAll();

$avg_rating = 0;
if (count($reviews) > 0) {
    $sum_rating = array_sum(array_column($reviews, 'rating'));
    $avg_rating = round($sum_rating / count($reviews), 1);
}

// Format WhatsApp message link
$clean_hp = preg_replace('/[^0-9]/', '', $produk['umkm_hp']);
if (strpos($clean_hp, '0') === 0) {
    $clean_hp = '62' . substr($clean_hp, 1);
}
$wa_text = rawurlencode("Halo " . $produk['nama_umkm'] . ", saya ingin bertanya / memesan produk *" . $produk['nama_produk'] . "* (" . format_rupiah($produk['harga']) . ") via BUMDes Berkah.");
$wa_link = "https://wa.me/" . $clean_hp . "?text=" . $wa_text;

$page_title = $produk['nama_produk'] . ' - BUMDes Berkah';
$user = current_user();

require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= base_url('katalog.php') ?>">Katalog</a></li>
      <li class="breadcrumb-item active"><?= e($produk['nama_produk']) ?></li>
    </ol>
  </nav>

  <?php if (isset($_GET['sukses'])): ?>
    <div class="alert alert-success py-2"><i class="fa-solid fa-circle-check"></i> Pesanan berhasil dikirim! Silakan cek status pesanan Anda di menu "Pesanan Saya".</div>
  <?php endif; ?>

  <div class="row g-4 mb-5">
    <div class="col-lg-5">
      <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
        <img src="<?= get_foto_produk($produk['foto']) ?>" class="card-img-top" style="height: 350px; object-fit: cover;" alt="<?= e($produk['nama_produk']) ?>">
      </div>
    </div>
    <div class="col-lg-7">
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="badge bg-secondary-subtle text-dark"><?= e($produk['nama_kategori']) ?></span>
        <?php if ($avg_rating > 0): ?>
          <span class="badge bg-warning text-dark"><i class="fa-solid fa-star me-1"></i> <?= $avg_rating ?> (<?= count($reviews) ?> ulasan)</span>
        <?php endif; ?>
      </div>
      
      <h2 class="fw-bold"><?= e($produk['nama_produk']) ?></h2>
      <h3 class="harga text-success fw-bold mb-3"><?= format_rupiah($produk['harga']) ?></h3>

      <p class="text-muted"><?= nl2br(e($produk['deskripsi'])) ?></p>

      <div class="card bg-light border-0 mb-4">
        <div class="card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted" style="width: 140px;">Status Stok</td><td>: <span class="badge bg-<?= $produk['stok_status'] === 'Ready' ? 'success' : ($produk['stok_status'] === 'Pre-Order' ? 'warning' : 'danger') ?>"><?= e($produk['stok_status']) ?> (<?= (int)$produk['stok_jumlah'] ?> unit)</span></td></tr>
            <tr><td class="text-muted">UMKM Produsen</td><td>: <strong><?= e($produk['nama_umkm']) ?></strong></td></tr>
            <tr><td class="text-muted">Pemilik</td><td>: <?= e($produk['pemilik']) ?></td></tr>
            <tr><td class="text-muted">Lokasi Lapak</td><td>: <?= e($produk['alamat']) ?></td></tr>
            <tr><td class="text-muted">Kontak HP/WA</td><td>: <?= e($produk['umkm_hp']) ?></td></tr>
          </table>
        </div>
      </div>

      <?php if ($produk['stok_status'] !== 'Habis' && $produk['stok_jumlah'] > 0): ?>
        <form action="<?= base_url('keranjang.php?action=add&id=' . $produk['id']) ?>" method="POST" class="row g-2 align-items-center mb-3">
          <?= csrf_field() ?>
          <div class="col-auto">
            <label class="form-label small mb-0 fw-semibold">Jumlah</label>
            <input type="number" name="jumlah" value="1" min="1" max="<?= (int)$produk['stok_jumlah'] ?>" class="form-control" style="width:100px" required>
          </div>
          <div class="col-auto flex-grow-1">
            <button type="submit" class="btn btn-bumdes btn-lg w-100">
              <i class="fa-solid fa-cart-plus me-1"></i> Tambah ke Keranjang
            </button>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-danger py-2 mb-3"><i class="fa-solid fa-circle-xmark"></i> Stok produk saat ini habis.</div>
      <?php endif; ?>

      <a href="<?= $wa_link ?>" target="_blank" class="btn btn-outline-success btn-lg w-100">
        <i class="fa-brands fa-whatsapp fa-lg me-1"></i> Pesan / Tanya Langsung via WhatsApp
      </a>
    </div>
  </div>

  <!-- RATINGS & REVIEWS SECTION -->
  <div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-comments text-warning me-2"></i> Ulasan Pembeli (<?= count($reviews) ?>)</h5>
    </div>
    <div class="card-body">
      <?php if (empty($reviews)): ?>
        <p class="text-muted my-3 text-center">Belum ada ulasan untuk produk ini.</p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($reviews as $rev): ?>
            <div class="col-12 border-bottom pb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold"><i class="fa-solid fa-user-circle text-secondary me-1"></i> <?= e($rev['nama_lengkap']) ?></span>
                <small class="text-muted"><?= date('d M Y H:i', strtotime($rev['created_at'])) ?></small>
              </div>
              <div class="text-warning mb-2">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <i class="fa-<?= $i <= $rev['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                <?php endfor; ?>
              </div>
              <p class="mb-0 text-dark"><?= nl2br(e($rev['komentar'])) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
