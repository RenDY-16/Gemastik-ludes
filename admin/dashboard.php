<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Dashboard Admin - BUMDes Berkah';

$total_penjualan = $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM pesanan WHERE status = 'Selesai'")->fetchColumn();
$total_produk     = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_umkm       = $pdo->query("SELECT COUNT(*) FROM umkm WHERE status = 'aktif'")->fetchColumn();
$total_pesanan    = $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$pesanan_menunggu = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Menunggu'")->fetchColumn();

// Status counts for Chart
$stmt_st = $pdo->query("SELECT status, COUNT(*) as jml FROM pesanan GROUP BY status");
$status_counts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];
foreach ($stmt_st->fetchAll() as $sc) {
    $status_counts[$sc['status']] = (int)$sc['jml'];
}

// Sales per UMKM for Chart
$stmt_umkm_sales = $pdo->query("
    SELECT u.nama_umkm, COALESCE(SUM(ps.total_harga),0) as omzet
    FROM umkm u
    LEFT JOIN produk pr ON pr.umkm_id = u.id
    LEFT JOIN pesanan ps ON ps.produk_id = pr.id AND ps.status = 'Selesai'
    GROUP BY u.id
    ORDER BY omzet DESC
    LIMIT 5
")->fetchAll();

$pesanan_terbaru = $pdo->query("
    SELECT ps.*, pr.nama_produk, us.nama_lengkap AS nama_pembeli
    FROM pesanan ps
    JOIN produk pr ON pr.id = ps.produk_id
    JOIN users us ON us.id = ps.pembeli_id
    ORDER BY ps.tanggal_pesan DESC
    LIMIT 6
")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h3 class="fw-bold mb-1"><i class="fa-solid fa-gauge text-success me-2"></i> Dashboard Utama Admin</h3>
      <p class="text-muted mb-0">Ringkasan statistik &amp; kinerja BUMDes Berkah Moncongloe Lappara</p>
    </div>
    <div class="d-flex gap-2">
      <a href="laporan.php" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-chart-line me-1"></i> Laporan BUMDes</a>
      <a href="log_aktivitas.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-clock-rotate-left me-1"></i> Log Aktivitas</a>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="stat-card hijau">
        <i class="fa-solid fa-sack-dollar fa-lg mb-2"></i>
        <h3><?= format_rupiah($total_penjualan) ?></h3>
        <small>Total Penjualan BUMDes</small>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="stat-card emas">
        <i class="fa-solid fa-box fa-lg mb-2"></i>
        <h3><?= (int)$total_produk ?></h3>
        <small>Produk Terdaftar</small>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="stat-card hijau">
        <i class="fa-solid fa-store fa-lg mb-2"></i>
        <h3><?= (int)$total_umkm ?></h3>
        <small>UMKM Mitra Aktif</small>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="stat-card emas">
        <i class="fa-solid fa-bag-shopping fa-lg mb-2"></i>
        <h3><?= (int)$total_pesanan ?></h3>
        <small><?= (int)$pesanan_menunggu ?> pesanan menunggu diproses</small>
      </div>
    </div>
  </div>

    <!-- Analytics Graphs -->
    <div class="row g-4 mb-4">
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white border-0 pt-3 pb-0">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-pie text-success me-2"></i>Status Pesanan</h6>
            <p class="text-muted small mb-0">Distribusi status seluruh pesanan</p>
          </div>
          <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 280px;">
            <div style="max-width: 260px; width: 100%;">
              <canvas id="adminStatusChart"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header bg-white border-0 pt-3 pb-0">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-ranking-star text-warning me-2"></i>Top 5 Penjualan UMKM Mitra</h6>
            <p class="text-muted small mb-0">Peringkat omzet berdasarkan pesanan selesai</p>
          </div>
          <div class="card-body" style="min-height: 280px;">
            <canvas id="adminUmkmChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-clock-rotate-left me-1"></i> Pesanan Terbaru Sistem</span>
        <a href="pesanan.php" class="small text-success text-decoration-none">Kelola Semua &rarr;</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr><th>#</th><th>Pembeli</th><th>Produk</th><th>Jumlah</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
          </thead>
          <tbody>
            <?php foreach ($pesanan_terbaru as $ps): ?>
              <tr>
                <td><strong>#<?= (int)$ps['id'] ?></strong></td>
                <td><?= e($ps['nama_pembeli']) ?></td>
                <td><?= e($ps['nama_produk']) ?></td>
                <td><?= (int)$ps['jumlah'] ?></td>
                <td class="fw-bold text-success"><?= format_rupiah($ps['total_harga']) ?></td>
                <td><span class="badge bg-info text-dark"><?= e($ps['status']) ?></span></td>
                <td class="small"><?= date('d/m/Y H:i', strtotime($ps['tanggal_pesan'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($pesanan_terbaru)): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Belum ada pesanan.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
  </div>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function() {
  // ─── Chart 1: Doughnut — Status Pesanan ───
  const statusData = [
    <?= $status_counts['Menunggu'] ?>,
    <?= $status_counts['Diproses'] ?>,
    <?= $status_counts['Selesai'] ?>,
    <?= $status_counts['Dibatalkan'] ?>
  ];
  const statusTotal = statusData.reduce((a, b) => a + b, 0);

  new Chart(document.getElementById('adminStatusChart'), {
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
            padding: 16,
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
        ctx.font = 'bold 28px Segoe UI';
        ctx.fillStyle = '#1f4d36';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(statusTotal, width / 2, height / 2 - 8);
        ctx.font = '12px Segoe UI';
        ctx.fillStyle = '#6c757d';
        ctx.fillText('Total Pesanan', width / 2, height / 2 + 14);
        ctx.restore();
      }
    }]
  });

  // ─── Chart 2: Horizontal Bar — Top 5 UMKM ───
  const umkmLabels = [<?= implode(',', array_map(function($u){ return "'" . addslashes(e($u['nama_umkm'])) . "'"; }, $stmt_umkm_sales)) ?>];
  const umkmData = [<?= implode(',', array_map(function($u){ return $u['omzet']; }, $stmt_umkm_sales)) ?>];

  new Chart(document.getElementById('adminUmkmChart'), {
    type: 'bar',
    data: {
      labels: umkmLabels,
      datasets: [{
        label: 'Omzet (Rp)',
        data: umkmData,
        backgroundColor: ['#1f4d36', '#2d6a4f', '#40916c', '#d4a017', '#f0c75e'],
        borderRadius: 6,
        barPercentage: 0.6,
        categoryPercentage: 0.7
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1f4d36',
          padding: 12,
          cornerRadius: 8,
          callbacks: {
            label: function(ctx) {
              return ' Rp ' + ctx.raw.toLocaleString('id-ID');
            }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          border: { display: false },
          grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false },
          ticks: {
            font: { size: 11 },
            callback: function(val) {
              if (val >= 1000000) return 'Rp ' + (val / 1000000).toFixed(1) + ' jt';
              if (val >= 1000) return 'Rp ' + (val / 1000).toFixed(0) + ' rb';
              return 'Rp ' + val;
            }
          }
        },
        y: {
          border: { display: false },
          grid: { display: false },
          ticks: { font: { size: 12, family: "'Segoe UI', sans-serif" } }
        }
      }
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
