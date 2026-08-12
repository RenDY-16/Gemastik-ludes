<?php
$current = basename($_SERVER['SCRIPT_NAME']);
function nav_active($file, $current) { return $file === $current ? 'active' : ''; }
?>
<!-- Desktop Fixed Sidebar -->
<aside class="sidebar-bumdes d-none d-lg-block">
  <div class="p-3 border-bottom border-light border-opacity-25 mb-2">
    <strong class="fs-6"><i class="fa-solid fa-gauge me-2"></i> Panel Admin</strong>
  </div>
  <a href="dashboard.php" class="<?= nav_active('dashboard.php', $current) ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
  <a href="umkm.php" class="<?= nav_active('umkm.php', $current) ?>"><i class="fa-solid fa-store"></i> Data UMKM</a>
  <a href="produk.php" class="<?= nav_active('produk.php', $current) ?>"><i class="fa-solid fa-box"></i> Katalog Produk</a>
  <a href="pesanan.php" class="<?= nav_active('pesanan.php', $current) ?>"><i class="fa-solid fa-bag-shopping"></i> Semua Pesanan</a>
  <a href="laporan.php" class="<?= nav_active('laporan.php', $current) ?>"><i class="fa-solid fa-chart-line"></i> Laporan Penjualan</a>
  <a href="log_aktivitas.php" class="<?= nav_active('log_aktivitas.php', $current) ?>"><i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas</a>
  <a href="pengguna.php" class="<?= nav_active('pengguna.php', $current) ?>"><i class="fa-solid fa-users"></i> Manajemen Pengguna</a>
  <hr class="mx-3 border-light opacity-25">
  <a href="../index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Website</a>
</aside>

<!-- Mobile Horizontal Panel Navigation -->
<div class="d-lg-none bg-white border-bottom shadow-sm mb-3 sticky-top" style="top: var(--navbar-height); z-index: 1010;">
  <div class="d-flex overflow-auto mobile-panel-nav p-2 gap-1 container-fluid">
    <a href="dashboard.php" class="btn btn-sm <?= nav_active('dashboard.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
    <a href="umkm.php" class="btn btn-sm <?= nav_active('umkm.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-store me-1"></i> UMKM</a>
    <a href="produk.php" class="btn btn-sm <?= nav_active('produk.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-box me-1"></i> Produk</a>
    <a href="pesanan.php" class="btn btn-sm <?= nav_active('pesanan.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-bag-shopping me-1"></i> Pesanan</a>
    <a href="laporan.php" class="btn btn-sm <?= nav_active('laporan.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-chart-line me-1"></i> Laporan</a>
    <a href="log_aktivitas.php" class="btn btn-sm <?= nav_active('log_aktivitas.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-clock-rotate-left me-1"></i> Log</a>
    <a href="pengguna.php" class="btn btn-sm <?= nav_active('pengguna.php', $current) ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap"><i class="fa-solid fa-users me-1"></i> Pengguna</a>
  </div>
</div>
