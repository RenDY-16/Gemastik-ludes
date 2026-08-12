<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

if (empty($_SESSION['cart'])) {
    header('Location: ' . base_url('katalog.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'COD';
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $no_hp_pembeli     = trim($_POST['no_hp_pembeli'] ?? '');
    $catatan           = trim($_POST['catatan'] ?? '');

    if (empty($alamat_pengiriman) || empty($no_hp_pembeli)) {
        $error = 'Alamat pengiriman dan nomor WhatsApp / HP wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            $order_ids = [];
            foreach ($_SESSION['cart'] as $pid => $item) {
                $jumlah = (int)$item['jumlah'];
                $total_harga = $item['harga'] * $jumlah;

                $stmt = $pdo->prepare("INSERT INTO pesanan 
                    (pembeli_id, produk_id, jumlah, total_harga, metode_pembayaran, alamat_pengiriman, no_hp_pembeli, status, catatan) 
                    VALUES 
                    (:pembeli_id, :produk_id, :jumlah, :total_harga, :metode, :alamat, :hp, 'Menunggu', :catatan)");
                
                $stmt->execute([
                    'pembeli_id' => $user['id'],
                    'produk_id'  => $pid,
                    'jumlah'     => $jumlah,
                    'total_harga'=> $total_harga,
                    'metode'     => $metode_pembayaran,
                    'alamat'     => $alamat_pengiriman,
                    'hp'         => $no_hp_pembeli,
                    'catatan'    => $catatan
                ]);

                $order_id = $pdo->lastInsertId();
                $order_ids[] = $order_id;

                // Deduct stock quantity
                $stmt_stock = $pdo->prepare("UPDATE produk SET stok_jumlah = GREATEST(0, stok_jumlah - :qty) WHERE id = :pid");
                $stmt_stock->execute(['qty' => $jumlah, 'pid' => $pid]);
            }

            $pdo->commit();

            log_aktivitas($pdo, 'Pemesanan baru dibuat (Total ' . count($order_ids) . ' item, Invoice ID #' . implode(', #', $order_ids) . ')', $user['id']);

            // Clear Cart
            $_SESSION['cart'] = [];

            header('Location: ' . base_url('pembeli/dashboard.php?status=pesanan_sukses'));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Terjadi kesalahan saat memproses pesanan: ' . $e->getMessage();
        }
    }
}

// Fetch user detail for default phone/address
$stmt_u = $pdo->prepare("SELECT no_hp FROM users WHERE id = :id");
$stmt_u->execute(['id' => $user['id']]);
$user_info = $stmt_u->fetch();

$page_title = 'Checkout Pesanan - BUMDes Berkah';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
  <h3 class="fw-bold mb-4"><i class="fa-solid fa-credit-card text-success me-2"></i> Checkout Pemesanan</h3>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 mb-4"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <?= csrf_field() ?>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-success text-white">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-truck"></i> Informasi Pengiriman & Kontak</h6>
          </div>
          <div class="card-body p-4">
            <div class="mb-3">
              <label class="form-label fw-semibold">Nama Pemesan</label>
              <input type="text" class="form-control" value="<?= e($user['nama_lengkap']) ?>" readonly disabled>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Nomor WhatsApp / HP <span class="text-danger">*</span></label>
              <input type="text" name="no_hp_pembeli" class="form-control" required value="<?= e($_POST['no_hp_pembeli'] ?? $user_info['no_hp'] ?? '') ?>" placeholder="Contoh: 081234567890">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Alamat Pengiriman Lengkap <span class="text-danger">*</span></label>
              <textarea name="alamat_pengiriman" class="form-control" rows="3" required placeholder="Dusun, RT/RW, Patokan lokasi di Moncongloe Lappara / Savala"><?= e($_POST['alamat_pengiriman'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Catatan Khusus (Opsional)</label>
              <input type="text" name="catatan" class="form-control" placeholder="Contoh: Bungkus terpisah, saus dipisah, dll." value="<?= e($_POST['catatan'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="card shadow-sm border-0">
          <div class="card-header bg-success text-white">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-wallet"></i> Metode Pembayaran</h6>
          </div>
          <div class="card-body p-4">
            <div class="form-check mb-3">
              <input class="form-check-input" type="radio" name="metode_pembayaran" id="metodeCOD" value="COD" checked>
              <label class="form-check-label fw-semibold" for="metodeCOD">
                Bayar di Tempat (COD / Bayar Saat Diantar)
              </label>
              <div class="small text-muted">Pembayaran langsung saat barang sampai di lokasi Anda.</div>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="radio" name="metode_pembayaran" id="metodeTransfer" value="Transfer">
              <label class="form-check-label fw-semibold" for="metodeTransfer">
                Transfer Bank BUMDes Berkah
              </label>
              <div class="small text-muted">Bank Sulselbar: 123-456-7890 a.n BUMDes Berkah Moncongloe Lappara</div>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="radio" name="metode_pembayaran" id="metodeQRIS" value="QRIS">
              <label class="form-check-label fw-semibold" for="metodeQRIS">
                QRIS Desa / E-Wallet (Gopay/OVO/Dana)
              </label>
              <div class="small text-muted">Scan QRIS saat konfirmasi pesanan dari penjual.</div>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="metode_pembayaran" id="metodeSavala" value="Savala">
              <label class="form-check-label fw-semibold" for="metodeSavala">
                Ambil Mandiri di Lapak Savala
              </label>
              <div class="small text-muted">Ambil langsung di Kawasan Kuliner Savana Lappara (Savala).</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
          <div class="card-header bg-dark text-white">
            <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-list-check"></i> Rincian Pesanan</h6>
          </div>
          <div class="card-body p-0">
            <ul class="list-group list-group-flush">
              <?php 
              $grand_total = 0;
              foreach ($_SESSION['cart'] as $item):
                $subtotal = $item['harga'] * $item['jumlah'];
                $grand_total += $subtotal;
              ?>
                <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                  <div>
                    <h6 class="mb-0 small fw-bold"><?= e($item['nama_produk']) ?></h6>
                    <small class="text-muted"><?= $item['jumlah'] ?> x <?= format_rupiah($item['harga']) ?></small>
                  </div>
                  <span class="fw-semibold text-success"><?= format_rupiah($subtotal) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="card-footer bg-light p-4">
            <div class="d-flex justify-content-between mb-3">
              <span class="fw-bold fs-5">Total Pembayaran</span>
              <span class="fw-bold fs-5 text-success"><?= format_rupiah($grand_total) ?></span>
            </div>
            <button type="submit" class="btn btn-bumdes w-100 py-3 fw-bold fs-6 shadow-sm">
              <i class="fa-solid fa-check-circle me-1"></i> Konfirmasi &amp; Buat Pesanan
            </button>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
