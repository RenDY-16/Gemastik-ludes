<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$page_title = 'Dashboard Penjual - BUMDes Berkah';

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();

if (!$umkm) {
    header('Location: profil.php?setup=1');
    exit;
}

$umkm_id = $umkm['id'];

$total_produk = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE umkm_id = :id");
$total_produk->execute(['id' => $umkm_id]);
$total_produk = $total_produk->fetchColumn();

$total_pesanan = $pdo->prepare("SELECT COUNT(*) FROM pesanan ps JOIN produk p ON p.id = ps.produk_id WHERE p.umkm_id = :id");
$total_pesanan->execute(['id' => $umkm_id]);
$total_pesanan = $total_pesanan->fetchColumn();

$pesanan_menunggu = $pdo->prepare("SELECT COUNT(*) FROM pesanan ps JOIN produk p ON p.id = ps.produk_id WHERE p.umkm_id = :id AND ps.status = 'Menunggu'");
$pesanan_menunggu->execute(['id' => $umkm_id]);
$pesanan_menunggu = $pesanan_menunggu->fetchColumn();

$total_omzet = $pdo->prepare("SELECT COALESCE(SUM(ps.total_harga),0) FROM pesanan ps JOIN produk p ON p.id = ps.produk_id WHERE p.umkm_id = :id AND ps.status = 'Selesai'");
$total_omzet->execute(['id' => $umkm_id]);
$total_omzet = $total_omzet->fetchColumn();

// Status counts for Chart
$stmt_st = $pdo->prepare("
    SELECT ps.status, COUNT(*) as jml 
    FROM pesanan ps 
    JOIN produk p ON p.id = ps.produk_id 
    WHERE p.umkm_id = :id 
    GROUP BY ps.status
");
$stmt_st->execute(['id' => $umkm_id]);
$status_counts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];
foreach ($stmt_st->fetchAll() as $sc) {
    $status_counts[$sc['status']] = (int)$sc['jml'];
}

$pesanan_terbaru = $pdo->prepare("
    SELECT ps.*, p.nama_produk, us.nama_lengkap AS nama_pembeli
    FROM pesanan ps
    JOIN produk p ON p.id = ps.produk_id
    JOIN users us ON us.id = ps.pembeli_id
    WHERE p.umkm_id = :id
    ORDER BY ps.tanggal_pesan DESC LIMIT 6
");
$pesanan_terbaru->execute(['id' => $umkm_id]);
$pesanan_terbaru = $pesanan_terbaru->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h3 class="fw-bold mb-1">Halo, <?= e($umkm['nama_umkm']) ?> 👋</h3>
        <p class="text-muted mb-0">Ringkasan statistik &amp; pesanan toko UMKM Anda</p>
      </div>
      <a href="laporan.php" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-chart-line me-1"></i> Laporan Saya</a>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card hijau"><i class="fa-solid fa-sack-dollar fa-lg mb-2"></i><h3><?= format_rupiah($total_omzet) ?></h3><small>Total Omzet (Selesai)</small></div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card emas"><i class="fa-solid fa-box fa-lg mb-2"></i><h3><?= (int)$total_produk ?></h3><small>Produk Aktif</small></div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card hijau"><i class="fa-solid fa-bag-shopping fa-lg mb-2"></i><h3><?= (int)$total_pesanan ?></h3><small>Total Pesanan</small></div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card emas"><i class="fa-solid fa-clock fa-lg mb-2"></i><h3><?= (int)$pesanan_menunggu ?></h3><small>Menunggu Diproses</small></div>
      </div>
    </div>

    <!-- Chart Section -->
    <div class="row g-4 mb-4">
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white border-0 pt-3 pb-0">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-pie text-success me-2"></i>Status Pesanan</h6>
            <p class="text-muted small mb-0">Distribusi pesanan toko Anda</p>
          </div>
          <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 260px;">
            <div style="max-width: 240px; width: 100%;">
              <canvas id="sellerStatusChart"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white border-0 pt-3 pb-0">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-store text-success me-2"></i>Informasi Toko UMKM</h6>
            <p class="text-muted small mb-0">Profil mitra UMKM Anda</p>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-sm-6">
                <div class="p-3 rounded-3 bg-light">
                  <small class="text-muted d-block mb-1">Pemilik</small>
                  <span class="fw-semibold"><?= e($umkm['pemilik']) ?></span>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="p-3 rounded-3 bg-light">
                  <small class="text-muted d-block mb-1">No. HP / WA</small>
                  <span class="fw-semibold"><?= e($umkm['no_hp']) ?></span>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="p-3 rounded-3 bg-light">
                  <small class="text-muted d-block mb-1">Alamat</small>
                  <span class="fw-semibold"><?= e($umkm['alamat']) ?></span>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="p-3 rounded-3 bg-light">
                  <small class="text-muted d-block mb-1">Status Mitra</small>
                  <span class="badge bg-success"><?= e($umkm['status']) ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-clock-rotate-left text-success me-1"></i> Pesanan Masuk Terbaru</span>
        <a href="pesanan.php" class="small text-success text-decoration-none">Lihat semua &rarr;</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead>
            <tr><th>#</th><th>Pembeli</th><th>Produk</th><th>Jumlah</th><th>Total</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($pesanan_terbaru as $ps): ?>
              <tr>
                <td><strong>#<?= (int)$ps['id'] ?></strong></td>
                <td><?= e($ps['nama_pembeli']) ?></td>
                <td><?= e($ps['nama_produk']) ?></td>
                <td><?= (int)$ps['jumlah'] ?> pcs</td>
                <td class="fw-bold text-success"><?= format_rupiah($ps['total_harga']) ?></td>
                <td><span class="badge bg-info text-dark"><?= e($ps['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($pesanan_terbaru)): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Belum ada pesanan masuk.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const statusData = [
    <?= $status_counts['Menunggu'] ?>,
    <?= $status_counts['Diproses'] ?>,
    <?= $status_counts['Selesai'] ?>,
    <?= $status_counts['Dibatalkan'] ?>
  ];
  const statusTotal = statusData.reduce((a, b) => a + b, 0);

  new Chart(document.getElementById('sellerStatusChart'), {
    type: 'doughnut',
    data: {
      labels: ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'],
      datasets: [{
        data: statusData,
        backgroundColor: ['#f0c75e', '#40916c', '#1f4d36', '#adb5bd'],
        borderWidth: 0,
        hoverOffset: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      cutout: '65%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 14,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 12, family: "'Segoe UI', sans-serif" }
          }
        },
        tooltip: {
          backgroundColor: '#1f4d36',
          titleFont: { size: 13 },
          bodyFont: { size: 12 },
          padding: 12,
          cornerRadius: 8,
          callbacks: {
            label: function(ctx) {
              const pct = statusTotal > 0 ? ((ctx.raw / statusTotal) * 100).toFixed(1) : 0;
              return ' ' + ctx.label + ': ' + ctx.raw + ' (' + pct + '%)';
            }
          }
        }
      }
    },
    plugins: [{
      id: 'centerText',
      beforeDraw(chart) {
        const { width, height, ctx } = chart;
        ctx.save();
        ctx.font = 'bold 26px Segoe UI';
        ctx.fillStyle = '#1f4d36';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(statusTotal, width / 2, height / 2 - 8);
        ctx.font = '11px Segoe UI';
        ctx.fillStyle = '#6c757d';
        ctx.fillText('Total Pesanan', width / 2, height / 2 + 14);
        ctx.restore();
      }
    }]
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
