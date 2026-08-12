<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Beranda - BUMDes Berkah';

// Statistik singkat untuk landing page
$total_produk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_umkm = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status='aktif'")->fetchColumn();

// Ambil beberapa produk unggulan
$stmt = $pdo->query("
    SELECT p.*, u.nama_umkm, k.nama_kategori
    FROM produk p
    JOIN umkm u ON u.id = p.umkm_id
    JOIN kategori k ON k.id = p.kategori_id
    ORDER BY p.created_at DESC
    LIMIT 6
");
$produk_unggulan = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero-bumdes">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <span class="badge-emas mb-3 d-inline-block">Dari Desa, Untuk Indonesia</span>
        <h1 class="display-5 mb-3">BUMDes Berkah<br>Desa Moncongloe Lappara</h1>
        <p class="lead mb-4">Mendigitalisasi ekosistem produk UMKM lokal Kawasan Kuliner Savana Lappara (Savala) — dari
          kuliner khas, oleh-oleh, hingga kerajinan tangan — kini bisa dijangkau lebih luas melalui satu website
          terpadu.</p>
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= base_url('katalog.php') ?>" class="btn btn-emas btn-lg"><i class="fa-solid fa-store"></i> Lihat
            Katalog Produk</a>
          <a href="#tentang" class="btn btn-outline-light btn-lg">Tentang Kami</a>
        </div>
        <div class="row mt-5">
          <div class="col-6 col-sm-4">
            <h2 class="fw-bold mb-0"><?= (int) $total_produk ?>+</h2>
            <small>Produk Terdaftar</small>
          </div>
          <div class="col-6 col-sm-4">
            <h2 class="fw-bold mb-0"><?= (int) $total_umkm ?>+</h2>
            <small>UMKM Mitra Aktif</small>
          </div>
          <div class="col-6 col-sm-4 mt-3 mt-sm-0">
            <h2 class="fw-bold mb-0">1</h2>
            <small>Kawasan Kuliner (Savala)</small>
          </div>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center">
        <i class="fa-solid fa-store-alt" style="font-size: 240px; opacity:.18;"></i>
      </div>
    </div>
  </div>
</section>

<!-- TENTANG -->
<section id="tentang" class="container py-5">
  <div class="row align-items-center gy-4">
    <div class="col-lg-6">
      <h2 class="section-title">Visi &amp; Misi Kami</h2>
      <p class="mt-3">BUMDes Berkah hadir untuk menjadi wadah pemberdayaan ekonomi masyarakat Desa Moncongloe Lappara
        melalui pengelolaan potensi lokal secara profesional, transparan, dan berkelanjutan.</p>
      <ul class="list-unstyled">
        <li class="mb-2"><i class="fa-solid fa-circle-check text-success"></i> Memberdayakan pelaku UMKM lokal secara
          digital</li>
        <li class="mb-2"><i class="fa-solid fa-circle-check text-success"></i> Memperluas jangkauan pasar produk khas
          desa</li>
        <li class="mb-2"><i class="fa-solid fa-circle-check text-success"></i> Meningkatkan kesejahteraan warga Desa
          Moncongloe Lappara</li>
      </ul>
    </div>
    <div class="col-lg-6">
      <div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-sm">
        <iframe src="https://www.google.com/maps?q=Moncongloe%20Lappara%2C%20Maros%2C%20Sulawesi%20Selatan&output=embed"
          style="border:0;" allowfullscreen loading="lazy">
        </iframe>
      </div>
      <p class="small text-muted mt-2 mb-0"><i class="fa-solid fa-location-dot"></i> Kawasan Kuliner Savana Lappara
        (Savala), Desa Moncongloe Lappara</p>
    </div>
  </div>
</section>

<!-- PRODUK UNGGULAN -->
<section class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <h2 class="section-title mb-0">Produk Unggulan</h2>
    <a href="<?= base_url('katalog.php') ?>" class="btn btn-bumdes btn-sm">Lihat Semua <i
        class="fa-solid fa-arrow-right"></i></a>
  </div>
  <div class="row g-4">
    <?php foreach ($produk_unggulan as $p): ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="card card-produk h-100">
          <div class="position-relative">
            <img src="<?= get_foto_produk($p['foto']) ?>" class="card-img-top" style="height: 150px; object-fit: cover;" alt="<?= e($p['nama_produk']) ?>">
          </div>
          <div class="card-body d-flex flex-column p-3">
            <span class="badge bg-secondary-subtle text-dark small mb-1"><?= e($p['nama_kategori']) ?></span>
            <h6 class="mb-1 fw-bold text-dark text-truncate"><?= e($p['nama_produk']) ?></h6>
            <p class="small text-muted mb-2 text-truncate"><?= e($p['nama_umkm']) ?></p>
            <p class="harga text-success fw-bold mb-2 mt-auto"><?= format_rupiah($p['harga']) ?></p>
            <a href="<?= base_url('produk_detail.php?id=' . $p['id']) ?>"
              class="btn btn-outline-success btn-sm w-100">Detail</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($produk_unggulan)): ?>
      <p class="text-muted">Belum ada produk yang terdaftar.</p>
    <?php endif; ?>
  </div>
</section>

<!-- CATEGORY BANNER -->
<section class="py-5" style="background: var(--hijau-tua);">
  <div class="container text-center text-white">
    <h2 class="mb-4">Kategori Produk Kami</h2>
    <div class="row g-4">
      <div class="col-md-4">
        <i class="fa-solid fa-bowl-rice fa-2x mb-3" style="color: var(--emas-muda);"></i>
        <h5>Kuliner Basah</h5>
        <p class="small opacity-75">Jalangkote, Pisang Epe, Bakso Bakar, Jus Buah Segar dari Kawasan Savala.</p>
      </div>
      <div class="col-md-4">
        <i class="fa-solid fa-cookie-bite fa-2x mb-3" style="color: var(--emas-muda);"></i>
        <h5>Produk Kering / Oleh-oleh</h5>
        <p class="small opacity-75">Kripik Pisang, Kripik Singkong Moncongloe, dan Kue Tradisional.</p>
      </div>
      <div class="col-md-4">
        <i class="fa-solid fa-hands fa-2x mb-3" style="color: var(--emas-muda);"></i>
        <h5>Kerajinan / Kreatif</h5>
        <p class="small opacity-75">Anyaman dan suvenir khas Desa Wisata Moncongloe Lappara.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>