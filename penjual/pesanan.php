<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();
if (!$umkm) { header('Location: profil.php?setup=1'); exit; }

$page_title = 'Pesanan Masuk - Penjual';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf();
    $pesanan_id = (int)$_POST['pesanan_id'];
    $new_status = $_POST['status'];

    $upd = $pdo->prepare("
        UPDATE pesanan ps
        JOIN produk p ON p.id = ps.produk_id
        SET ps.status = :s
        WHERE ps.id = :id AND p.umkm_id = :uid
    ");
    $upd->execute(['s' => $new_status, 'id' => $pesanan_id, 'uid' => $umkm['id']]);

    log_aktivitas($pdo, "Mengubah status pesanan #$pesanan_id menjadi $new_status");
    $msg = 'Status pesanan berhasil diperbarui.';
}

$pesanan_stmt = $pdo->prepare("
    SELECT ps.*, p.nama_produk, us.nama_lengkap AS nama_pembeli, us.no_hp AS hp_pembeli_user
    FROM pesanan ps
    JOIN produk p ON p.id = ps.produk_id
    JOIN users us ON us.id = ps.pembeli_id
    WHERE p.umkm_id = :uid
    ORDER BY ps.tanggal_pesan DESC
");
$pesanan_stmt->execute(['uid' => $umkm['id']]);
$pesanan_list = $pesanan_stmt->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-1"><i class="fa-solid fa-bag-shopping text-success me-2"></i> Pesanan Masuk Pelanggan</h3>
    <p class="text-muted mb-4">Kelola dan ubah status pesanan untuk toko UMKM: <?= e($umkm['nama_umkm']) ?></p>

    <?php if ($msg): ?>
      <div class="alert alert-success py-2 mb-4"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Pembeli &amp; Kontak</th>
              <th>Produk</th>
              <th>Jml</th>
              <th>Total &amp; Metode</th>
              <th>Pengiriman</th>
              <th>Status</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pesanan_list as $ps): ?>
              <tr>
                <td><strong>#<?= (int)$ps['id'] ?></strong></td>
                <td>
                  <strong><?= e($ps['nama_pembeli']) ?></strong>
                  <br><small class="text-muted"><i class="fa-brands fa-whatsapp text-success"></i> <?= e($ps['no_hp_pembeli'] ?: $ps['hp_pembeli_user']) ?></small>
                </td>
                <td><?= e($ps['nama_produk']) ?></td>
                <td><?= (int)$ps['jumlah'] ?> pcs</td>
                <td>
                  <strong class="text-success"><?= format_rupiah($ps['total_harga']) ?></strong>
                  <br><span class="badge bg-light text-dark border"><?= e($ps['metode_pembayaran']) ?></span>
                  <?php if ($ps['bukti_pembayaran']): ?>
                    <a href="<?= base_url($ps['bukti_pembayaran']) ?>" target="_blank" class="badge bg-info text-dark text-decoration-none ms-1">Bukti Bayar</a>
                  <?php endif; ?>
                </td>
                <td class="small">
                  <?= e($ps['alamat_pengiriman'] ?: '-') ?>
                  <?php if ($ps['catatan']): ?>
                    <br><em class="text-muted">Catatan: <?= e($ps['catatan']) ?></em>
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
                <td class="text-center">
                  <a href="<?= base_url('cetak_nota.php?id=' . $ps['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Nota">
                    <i class="fa-solid fa-print"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($pesanan_list)): ?>
              <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pesanan masuk.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
