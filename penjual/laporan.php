<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$page_title = 'Laporan Penjualan - Panel Penjual';

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();

if (!$umkm) {
    header('Location: profil.php');
    exit;
}

$umkm_id = $umkm['id'];

$tgl_mulai  = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-t');

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt_exp = $pdo->prepare("
        SELECT ps.id, ps.tanggal_pesan, pb.nama_lengkap AS nama_pembeli, p.nama_produk, ps.jumlah, ps.total_harga, ps.metode_pembayaran, ps.status
        FROM pesanan ps
        JOIN produk p ON p.id = ps.produk_id
        JOIN users pb ON pb.id = ps.pembeli_id
        WHERE p.umkm_id = :id AND DATE(ps.tanggal_pesan) BETWEEN :t1 AND :t2
        ORDER BY ps.tanggal_pesan DESC
    ");
    $stmt_exp->execute(['id' => $umkm_id, 't1' => $tgl_mulai, 't2' => $tgl_selesai]);
    $data_exp = $stmt_exp->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Penjualan_' . $umkm['nama_umkm'] . '_' . $tgl_mulai . '_sd_' . $tgl_selesai . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID Pesanan', 'Tanggal', 'Nama Pembeli', 'Produk', 'Jumlah', 'Total Harga', 'Metode Bayar', 'Status']);

    foreach ($data_exp as $row) {
        fputcsv($output, [
            '#' . $row['id'],
            $row['tanggal_pesan'],
            $row['nama_pembeli'],
            $row['nama_produk'],
            $row['jumlah'],
            $row['total_harga'],
            $row['metode_pembayaran'],
            $row['status']
        ]);
    }
    fclose($output);
    exit;
}

// Fetch report data
$stmt = $pdo->prepare("
    SELECT ps.*, p.nama_produk, pb.nama_lengkap AS nama_pembeli
    FROM pesanan ps
    JOIN produk p ON p.id = ps.produk_id
    JOIN users pb ON pb.id = ps.pembeli_id
    WHERE p.umkm_id = :id AND DATE(ps.tanggal_pesan) BETWEEN :t1 AND :t2
    ORDER BY ps.tanggal_pesan DESC
");
$stmt->execute(['id' => $umkm_id, 't1' => $tgl_mulai, 't2' => $tgl_selesai]);
$laporan_list = $stmt->fetchAll();

$total_omzet = 0;
$total_item  = 0;
$total_selesai = 0;

foreach ($laporan_list as $l) {
    if ($l['status'] === 'Selesai') {
        $total_omzet += $l['total_harga'];
        $total_item  += $l['jumlah'];
        $total_selesai++;
    }
}

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h3 class="fw-bold mb-1"><i class="fa-solid fa-chart-line text-success me-2"></i> Laporan Penjualan Saya</h3>
          <p class="text-muted mb-0">UMKM: <?= e($umkm['nama_umkm']) ?></p>
        </div>
        <div>
          <a href="laporan.php?tgl_mulai=<?= e($tgl_mulai) ?>&tgl_selesai=<?= e($tgl_selesai) ?>&export=csv" class="btn btn-outline-success btn-sm me-1">
            <i class="fa-solid fa-file-csv"></i> Ekspor CSV
          </a>
          <button onclick="window.print()" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-print"></i> Cetak Laporan
          </button>
        </div>
      </div>

      <div class="card card-body bg-light border-0 mb-4 shadow-sm">
        <form method="GET" class="row g-2 align-items-end">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Mulai</label>
            <input type="date" name="tgl_mulai" class="form-control" value="<?= e($tgl_mulai) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Selesai</label>
            <input type="date" name="tgl_selesai" class="form-control" value="<?= e($tgl_selesai) ?>">
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-bumdes w-100"><i class="fa-solid fa-filter"></i> Filter Laporan</button>
          </div>
        </form>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="card bg-success text-white p-3 border-0 shadow-sm">
            <small class="opacity-75">Total Omzet (Selesai)</small>
            <h3 class="fw-bold mb-0"><?= format_rupiah($total_omzet) ?></h3>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card bg-primary text-white p-3 border-0 shadow-sm">
            <small class="opacity-75">Pesanan Selesai</small>
            <h3 class="fw-bold mb-0"><?= $total_selesai ?> Transaksi</h3>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card bg-dark text-white p-3 border-0 shadow-sm">
            <small class="opacity-75">Total Barang Terjual</small>
            <h3 class="fw-bold mb-0"><?= $total_item ?> Pcs</h3>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Tanggal</th>
                <th>Pembeli</th>
                <th>Produk</th>
                <th>Jumlah</th>
                <th>Total Harga</th>
                <th>Metode</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($laporan_list as $l): ?>
                <tr>
                  <td><strong>#<?= (int)$l['id'] ?></strong></td>
                  <td class="small"><?= date('d/m/Y H:i', strtotime($l['tanggal_pesan'])) ?></td>
                  <td><?= e($l['nama_pembeli']) ?></td>
                  <td><?= e($l['nama_produk']) ?></td>
                  <td><?= (int)$l['jumlah'] ?></td>
                  <td class="fw-bold text-success"><?= format_rupiah($l['total_harga']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= e($l['metode_pembayaran']) ?></span></td>
                  <td><span class="badge bg-<?= $l['status'] === 'Selesai' ? 'success' : ($l['status'] === 'Diproses' ? 'info' : ($l['status'] === 'Menunggu' ? 'warning' : 'secondary')) ?>"><?= e($l['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($laporan_list)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data transaksi pada periode ini.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
