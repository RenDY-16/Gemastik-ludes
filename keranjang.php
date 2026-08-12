<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle Cart Actions
$action = $_GET['action'] ?? '';
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'add' && $product_id > 0) {
    $qty = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : 1;
    if ($qty < 1) $qty = 1;

    // Check if product exists
    $stmt = $pdo->prepare("SELECT p.*, u.nama_umkm FROM produk p JOIN umkm u ON p.umkm_id = u.id WHERE p.id = :id");
    $stmt->execute(['id' => $product_id]);
    $prod = $stmt->fetch();

    if ($prod) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['jumlah'] += $qty;
        } else {
            $_SESSION['cart'][$product_id] = [
                'id' => $prod['id'],
                'nama_produk' => $prod['nama_produk'],
                'harga' => $prod['harga'],
                'foto' => $prod['foto'],
                'nama_umkm' => $prod['nama_umkm'],
                'jumlah' => $qty
            ];
        }
    }
    if (isset($_GET['redirect']) && $_GET['redirect'] === 'katalog') {
        header('Location: ' . base_url('katalog.php?status=added'));
    } else {
        header('Location: ' . base_url('keranjang.php?status=added'));
    }
    exit;
} elseif ($action === 'remove' && $product_id > 0) {
    unset($_SESSION['cart'][$product_id]);
    header('Location: ' . base_url('keranjang.php?status=removed'));
    exit;
} elseif ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['jumlah_cart']) && is_array($_POST['jumlah_cart'])) {
        foreach ($_POST['jumlah_cart'] as $pid => $new_qty) {
            $pid = (int)$pid;
            $new_qty = (int)$new_qty;
            if (isset($_SESSION['cart'][$pid])) {
                if ($new_qty > 0) {
                    $_SESSION['cart'][$pid]['jumlah'] = $new_qty;
                } else {
                    unset($_SESSION['cart'][$pid]);
                }
            }
        }
    }
    header('Location: ' . base_url('keranjang.php?status=updated'));
    exit;
} elseif ($action === 'clear') {
    $_SESSION['cart'] = [];
    header('Location: ' . base_url('keranjang.php?status=cleared'));
    exit;
}

$page_title = 'Keranjang Belanja - BUMDes Berkah';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <h3 class="fw-bold mb-4"><i class="fa-solid fa-cart-shopping text-success me-2"></i> Keranjang Belanja Anda</h3>

  <?php if (empty($_SESSION['cart'])): ?>
    <div class="card text-center py-5 shadow-sm border-0">
      <div class="card-body">
        <i class="fa-solid fa-basket-shopping text-muted fa-4x mb-3"></i>
        <h5 class="fw-bold">Keranjang Belanja Masih Kosong</h5>
        <p class="text-muted">Jelajahi berbagai produk olahan lokal dan kerajinan BUMDes Berkah.</p>
        <a href="<?= base_url('katalog.php') ?>" class="btn btn-bumdes">Lihat Katalog Produk</a>
      </div>
    </div>
  <?php else: ?>
    <form method="POST" action="<?= base_url('keranjang.php?action=update') ?>">
      <?= csrf_field() ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card shadow-sm border-0">
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="ps-3">Produk</th>
                      <th>Harga</th>
                      <th style="width: 120px;">Jumlah</th>
                      <th class="text-end">Subtotal</th>
                      <th class="text-center pe-3">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $grand_total = 0;
                    foreach ($_SESSION['cart'] as $pid => $item): 
                      $subtotal = $item['harga'] * $item['jumlah'];
                      $grand_total += $subtotal;
                    ?>
                      <tr>
                        <td class="ps-3 py-3">
                          <div class="d-flex align-items-center">
                            <img src="<?= get_foto_produk($item['foto']) ?>" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                            <div>
                              <h6 class="mb-0 fw-semibold"><?= e($item['nama_produk']) ?></h6>
                              <small class="text-muted"><i class="fa-solid fa-store"></i> <?= e($item['nama_umkm']) ?></small>
                            </div>
                          </div>
                        </td>
                        <td><?= format_rupiah($item['harga']) ?></td>
                        <td>
                          <input type="number" name="jumlah_cart[<?= $pid ?>]" value="<?= (int)$item['jumlah'] ?>" min="1" class="form-control form-control-sm text-center">
                        </td>
                        <td class="text-end fw-bold text-success"><?= format_rupiah($subtotal) ?></td>
                        <td class="text-center pe-3">
                          <a href="<?= base_url('keranjang.php?action=remove&id=' . $pid) ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus produk ini dari keranjang?')">
                            <i class="fa-solid fa-trash"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between py-3">
              <a href="<?= base_url('keranjang.php?action=clear') ?>" class="btn btn-outline-secondary btn-sm" onclick="return confirm('Kosongkan seluruh keranjang?')">
                <i class="fa-solid fa-trash-can"></i> Kosongkan Keranjang
              </a>
              <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-rotate"></i> Update Jumlah
              </button>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card shadow-sm border-0">
            <div class="card-body">
              <h5 class="fw-bold mb-3">Ringkasan Belanja</h5>
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Total Item</span>
                <span class="fw-semibold"><?= array_sum(array_column($_SESSION['cart'], 'jumlah')) ?> barang</span>
              </div>
              <hr>
              <div class="d-flex justify-content-between mb-3">
                <span class="fw-bold fs-5">Total Harga</span>
                <span class="fw-bold fs-5 text-success"><?= format_rupiah($grand_total) ?></span>
              </div>

              <?php if (is_logged_in()): ?>
                <a href="<?= base_url('checkout.php') ?>" class="btn btn-bumdes w-100 py-2 fw-bold">
                  Lanjut ke Checkout <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
              <?php else: ?>
                <div class="alert alert-warning py-2 small mb-3">
                  Silakan login terlebih dahulu untuk melakukan pemesanan checkout.
                </div>
                <a href="<?= base_url('login.php') ?>" class="btn btn-bumdes w-100 py-2 fw-bold">
                  Login untuk Checkout
                </a>
              <?php endif; ?>

              <a href="<?= base_url('katalog.php') ?>" class="btn btn-link text-decoration-none w-100 mt-2 small text-muted text-center">
                <i class="fa-solid fa-arrow-left"></i> Tambah Produk Lain
              </a>
            </div>
          </div>
        </div>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
