<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Semua Pesanan - Admin';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf();
    $pesanan_id = (int)$_POST['pesanan_id'];
    $new_status = $_POST['status'];

    $stmt = $pdo->prepare("UPDATE pesanan SET status = :s WHERE id = :id");
    $stmt->execute(['s' => $new_status, 'id' => $pesanan_id]);

    log_aktivitas($pdo, "Admin mengubah status pesanan #$pesanan_id menjadi $new_status");
    $msg = 'Status pesanan berhasil diperbarui.';
}

$pesanan_list = $pdo->query("
    SELECT ps.*, pr.nama_produk, u.nama_umkm, us.nama_lengkap AS nama_pembeli, us.no_hp AS hp_pembeli_user
    FROM pesanan ps
    JOIN produk pr ON pr.id = ps.produk_id
    JOIN umkm u ON u.id = pr.umkm_id
    JOIN users us ON us.id = ps.pembeli_id
    ORDER BY ps.tanggal_pesan DESC
")->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-1"><i class="fa-solid fa-bag-shopping text-success me-2"></i> Semua Pesanan BUMDes</h3>
    <p class="text-muted mb-4">Pantau dan kelola seluruh transaksi pemesanan dari seluruh UMKM Mitra</p>

    <?php if ($msg): ?>
      <div class="alert alert-success py-2 mb-4"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Pembeli</th>
              <th>UMKM</th>
              <th>Produk</th>
              <th>Jml</th>
              <th>Total &amp; Metode</th>
              <th>Status</th>
              <th>Tanggal</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pesanan_list as $ps): ?>
              <tr>
                <td><strong>#<?= (int)$ps['id'] ?></strong></td>
                <td>
                  <strong><?= e($ps['nama_pembeli']) ?></strong>
                  <br><small class="text-muted"><?= e($ps['no_hp_pembeli'] ?: $ps['hp_pembeli_user']) ?></small>
                </td>
                <td><?= e($ps['nama_umkm']) ?></td>
                <td><?= e($ps['nama_produk']) ?></td>
                <td><?= (int)$ps['jumlah'] ?> pcs</td>
                <td>
                  <strong class="text-success"><?= format_rupiah($ps['total_harga']) ?></strong>
                  <br><span class="badge bg-light text-dark border"><?= e($ps['metode_pembayaran']) ?></span>
                  <?php if ($ps['bukti_pembayaran']): ?>
                    <a href="<?= base_url($ps['bukti_pembayaran']) ?>" target="_blank" class="badge bg-info text-dark text-decoration-none ms-1">Bukti Bayar</a>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="POST" class="d-flex gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pesanan_id" value="<?= (int)$ps['id'] ?>">
                    <select name="status" class="form-select form-select-sm" style="width:120px;">
                      <?php foreach (['Menunggu','Diproses','Selesai','Dibatalkan'] as $s): ?>
                        <option value="<?= $s ?>" <?= $ps['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" name="update_status" value="1" class="btn btn-sm btn-bumdes"><i class="fa-solid fa-check"></i></button>
                  </form>
                </td>
                <td class="small"><?= date('d/m/Y H:i', strtotime($ps['tanggal_pesan'])) ?></td>
                <td class="text-center">
                  <a href="<?= base_url('cetak_nota.php?id=' . $ps['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Nota">
                    <i class="fa-solid fa-print"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($pesanan_list)): ?>
              <tr><td colspan="9" class="text-center text-muted py-3">Belum ada pesanan.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
