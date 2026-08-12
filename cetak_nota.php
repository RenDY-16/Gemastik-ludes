<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, 
           pr.nama_produk, pr.harga, pr.foto,
           u.nama_umkm, u.pemilik AS umkm_pemilik, u.no_hp AS umkm_hp,
           pb.nama_lengkap AS nama_pembeli, pb.email AS email_pembeli, pb.no_hp AS hp_pembeli_user
    FROM pesanan p
    JOIN produk pr ON p.produk_id = pr.id
    JOIN umkm u ON pr.umkm_id = u.id
    JOIN users pb ON p.pembeli_id = pb.id
    WHERE p.id = :id
");
$stmt->execute(['id' => $id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

// Check authorization: Pembeli only sees their own, Penjual only sees their UMKM's, Admin sees all
if ($user['role'] === 'pembeli' && $pesanan['pembeli_id'] != $user['id']) {
    die("Akses ditolak. Anda tidak berhak melihat nota pesanan ini.");
}

if ($user['role'] === 'penjual') {
    $seller_umkm_id = get_seller_umkm_id($pdo, $user['id']);
    if ($pesanan['umkm_id'] != $seller_umkm_id) {
        die("Akses ditolak. Pesanan ini bukan produk dari UMKM Anda.");
    }
}

$page_title = 'Nota Pesanan #' . $pesanan['id'] . ' - BUMDes Berkah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
  .invoice-card { background: #fff; max-width: 800px; margin: 30px auto; padding: 40px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
  @media print {
    body { background: #fff; }
    .invoice-card { box-shadow: none; padding: 0; margin: 0; max-width: 100%; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>

<div class="container">
  <div class="invoice-card">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom no-print">
      <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
      <button onclick="window.print()" class="btn btn-success btn-sm"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
    </div>

    <!-- Header Invoice -->
    <div class="row align-items-center mb-4">
      <div class="col-8">
        <h3 class="fw-bold text-success mb-1"><i class="fa-solid fa-leaf"></i> BUMDes Berkah</h3>
        <p class="small text-muted mb-0">Sistem Informasi Pemasaran Produk Lokal Berbasis Website<br>Desa Moncongloe Lappara, Kec. Moncongloe, Kab. Maros</p>
      </div>
      <div class="col-4 text-end">
        <h5 class="fw-bold mb-1">STRUK PESANAN</h5>
        <span class="badge bg-secondary">#INV-<?= str_pad($pesanan['id'], 5, '0', STR_PAD_LEFT) ?></span>
      </div>
    </div>

    <hr class="my-4">

    <!-- Information Grid -->
    <div class="row g-4 mb-4">
      <div class="col-6">
        <h6 class="fw-bold text-dark mb-2">Informasi Pemesan:</h6>
        <p class="small mb-1"><strong>Nama:</strong> <?= e($pesanan['nama_pembeli']) ?></p>
        <p class="small mb-1"><strong>No. HP/WA:</strong> <?= e($pesanan['no_hp_pembeli'] ?: $pesanan['hp_pembeli_user']) ?></p>
        <p class="small mb-1"><strong>Alamat Pengiriman:</strong><br><?= nl2br(e($pesanan['alamat_pengiriman'] ?: '-')) ?></p>
      </div>
      <div class="col-6 text-end">
        <h6 class="fw-bold text-dark mb-2">Detail Transaksi:</h6>
        <p class="small mb-1"><strong>Tanggal:</strong> <?= date('d F Y, H:i', strtotime($pesanan['tanggal_pesan'])) ?> WITA</p>
        <p class="small mb-1"><strong>Status Pesanan:</strong> <span class="badge bg-<?= $pesanan['status'] === 'Selesai' ? 'success' : ($pesanan['status'] === 'Diproses' ? 'info' : ($pesanan['status'] === 'Menunggu' ? 'warning' : 'danger')) ?>"><?= e($pesanan['status']) ?></span></p>
        <p class="small mb-1"><strong>Metode Pembayaran:</strong> <?= e($pesanan['metode_pembayaran']) ?></p>
        <p class="small mb-1"><strong>Mitra UMKM:</strong> <?= e($pesanan['nama_umkm']) ?> (<?= e($pesanan['umkm_hp']) ?>)</p>
      </div>
    </div>

    <!-- Items Table -->
    <table class="table table-bordered align-middle mb-4">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Nama Produk</th>
          <th class="text-center">Jumlah</th>
          <th class="text-end">Harga Satuan</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>1</td>
          <td>
            <strong><?= e($pesanan['nama_produk']) ?></strong>
            <?php if ($pesanan['catatan']): ?>
              <br><small class="text-muted">Catatan: <?= e($pesanan['catatan']) ?></small>
            <?php endif; ?>
          </td>
          <td class="text-center"><?= (int)$pesanan['jumlah'] ?></td>
          <td class="text-end"><?= format_rupiah($pesanan['harga']) ?></td>
          <td class="text-end fw-bold"><?= format_rupiah($pesanan['total_harga']) ?></td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" class="text-end fw-bold">TOTAL PEMBAYARAN</td>
          <td class="text-end fw-bold fs-6 text-success"><?= format_rupiah($pesanan['total_harga']) ?></td>
        </tr>
      </tfoot>
    </table>

    <div class="row mt-5 text-center">
      <div class="col-6">
        <small class="text-muted d-block mb-4">Pembeli / Pemesan</small>
        <br><br>
        <p class="fw-bold border-top d-inline-block px-4 pt-1"><?= e($pesanan['nama_pembeli']) ?></p>
      </div>
      <div class="col-6">
        <small class="text-muted d-block mb-4">Pengurus BUMDes / Mitra UMKM</small>
        <br><br>
        <p class="fw-bold border-top d-inline-block px-4 pt-1"><?= e($pesanan['nama_umkm']) ?></p>
      </div>
    </div>

    <div class="text-center mt-4 pt-3 border-top small text-muted">
      Terima kasih telah berbelanja dan mendukung UMKM lokal Desa Moncongloe Lappara!
    </div>
  </div>
</div>

</body>
</html>
