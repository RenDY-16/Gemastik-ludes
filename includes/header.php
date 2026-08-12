<?php
/**
 * Header / Navbar
 * Variabel opsional yang bisa di-set sebelum include:
 * $page_title
 */
if (!isset($page_title)) $page_title = 'BUMDes Berkah - Moncongloe Lappara';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100<?= !empty($has_sidebar) ? ' has-sidebar' : '' ?>">

<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= base_url('index.php') ?>">
      <i class="fa-solid fa-leaf"></i> BUMDes Berkah
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="<?= base_url('index.php') ?>">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= base_url('katalog.php') ?>">Katalog Produk</a></li>
        <?php $cart_count = count($_SESSION['cart'] ?? []); ?>
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= base_url('keranjang.php') ?>">
            <i class="fa-solid fa-cart-shopping"></i> Keranjang
            <?php if ($cart_count > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= $cart_count ?>
              </span>
            <?php endif; ?>
          </a>
        </li>

        <?php if (!$user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= base_url('login.php') ?>">Masuk</a></li>
          <li class="nav-item">
            <a class="btn btn-light btn-sm fw-semibold" href="<?= base_url('register.php') ?>">Daftar</a>
          </li>
        <?php else: ?>
          <?php if ($user['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('admin/dashboard.php') ?>"><i class="fa-solid fa-gauge"></i> Dashboard Admin</a></li>
          <?php elseif ($user['role'] === 'penjual'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('penjual/dashboard.php') ?>"><i class="fa-solid fa-store"></i> Dashboard Penjual</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= base_url('pembeli/dashboard.php') ?>"><i class="fa-solid fa-bag-shopping"></i> Pesanan Saya</a></li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
              <i class="fa-solid fa-circle-user"></i> <?= e($user['nama_lengkap']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><span class="dropdown-item-text text-muted small">Role: <?= e(ucfirst($user['role'])) ?></span></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= base_url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="flex-grow-1">
