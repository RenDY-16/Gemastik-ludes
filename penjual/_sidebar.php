<?php
$current = basename($_SERVER['SCRIPT_NAME']);
function nav_active_p($file, $current) { return $file === $current ? 'active' : ''; }
?>
<!-- Desktop Fixed Sidebar -->
<aside class="sidebar-bumdes d-none d-lg-block">
  <div class="p-3 border-bottom border-light border-opacity-25 mb-2">
    <strong class="fs-6"><i class="fa-solid fa-store me-2"></i> Panel Penjual</strong>
  </div>
  <a href="dashboard.php" class="<?= nav_active_p('dashboard.php', $current) ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
  <a href="produk.php" class="<?= nav_active_p('produk.php', $current) ?>"><i class="fa-solid fa-box"></i> Produk Saya</a>
  <a href="pesanan.php" class="<?= nav_active_p('pesanan.php', $current) ?>"><i class="fa-solid fa-bag-shopping"></i> Pesanan Masuk</a>
  <a href="laporan.php" class="<?= nav_active_p('laporan.php', $current) ?>"><i class="fa-solid fa-chart-line"></i> Laporan Saya</a>
  <a href="profil.php" class="<?= nav_active_p('profil.php', $current) ?>"><i class="fa-solid fa-id-card"></i> Profil UMKM</a>
  <hr class="mx-3 border-light opacity-25">
  <a href="../index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Website</a>
</aside>

<!-- Mobile Horizontal Panel Navigation -->
<div class="d-lg-none bg-white border-bottom shadow-sm mb-3 sticky-top" style="top: var(--navbar-height); z-index: 1010;">
  <div class="d-flex overflow-auto mobile-panel-nav p-2 gap-1 container-fluid">
    <a href="dashboard.php" class="btn btn-sm <?= nav_active_p('dashboard.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
    <a href="produk.php" class="btn btn-sm <?= nav_active_p('produk.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-box me-1"></i> Produk</a>
    <a href="pesanan.php" class="btn btn-sm <?= nav_active_p('pesanan.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-bag-shopping me-1"></i> Pesanan</a>
    <a href="laporan.php" class="btn btn-sm <?= nav_active_p('laporan.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-chart-line me-1"></i> Laporan</a>
    <a href="profil.php" class="btn btn-sm <?= nav_active_p('profil.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-id-card me-1"></i> Profil</a>
  </div>
</div>
