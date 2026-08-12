<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('pembeli');

$page_title = 'Pesanan Saya - BUMDes Berkah';
$user_id = $_SESSION['user_id'];
$msg = '';
$error = '';

// Batalkan pesanan
if (isset($_GET['batal'])) {
    $batal_id = (int)$_GET['batal'];
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'Dibatalkan' WHERE id = :id AND pembeli_id = :uid AND status = 'Menunggu'");
    $stmt->execute(['id' => $batal_id, 'uid' => $user_id]);
    log_aktivitas($pdo, "Membatalkan pesanan #$batal_id", $user_id);
    header('Location: dashboard.php?msg=batal');
    exit;
}

// Handle Upload Bukti Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_upload_bukti'])) {
    verify_csrf();
    $pesanan_id = (int)$_POST['pesanan_id'];
    try {
        $bukti_file = upload_foto('bukti_pembayaran', 'bukti');
        if ($bukti_file) {
            $stmt = $pdo->prepare("UPDATE pesanan SET bukti_pembayaran = :bukti WHERE id = :id AND pembeli_id = :uid");
            $stmt->execute(['bukti' => $bukti_file, 'id' => $pesanan_id, 'uid' => $user_id]);
            log_aktivitas($pdo, "Mengunggah bukti pembayaran untuk pesanan #$pesanan_id", $user_id);
            $msg = 'Bukti pembayaran berhasil diunggah.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle Submit Ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_submit_ulasan'])) {
    verify_csrf();
    $pesanan_id = (int)$_POST['pesanan_id'];
    $produk_id  = (int)$_POST['produk_id'];
    $rating     = (int)($_POST['rating'] ?? 5);
    $komentar   = trim($_POST['komentar'] ?? '');

    // Ensure order belongs to user and is Selesai
    $stmt_c = $pdo->prepare("SELECT id FROM pesanan WHERE id = :id AND pembeli_id = :uid AND status = 'Selesai'");
    $stmt_c->execute(['id' => $pesanan_id, 'uid' => $user_id]);
    if ($stmt_c->fetch()) {
        $stmt_u = $pdo->prepare("INSERT INTO ulasan (pesanan_id, produk_id, pembeli_id, rating, komentar) VALUES (:psid, :prid, :uid, :rat, :kom)");
        $stmt_u->execute([
            'psid' => $pesanan_id,
            'prid' => $produk_id,
            'uid'  => $user_id,
            'rat'  => $rating,
            'kom'  => $komentar
        ]);
        log_aktivitas($pdo, "Memberikan ulasan bintang $rating pada pesanan #$pesanan_id", $user_id);
        $msg = 'Ulasan berhasil dikirim. Terima kasih!';
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'batal') {
    $msg = 'Pesanan berhasil dibatalkan.';
}
if (isset($_GET['status']) && $_GET['status'] === 'pesanan_sukses') {
    $msg = 'Pesanan Anda berhasil dibuat! Terima kasih telah berbelanja di BUMDes Berkah.';
}

$stmt = $pdo->prepare("
    SELECT ps.*, p.nama_produk, p.foto AS produk_foto, u.nama_umkm,
           (SELECT id FROM ulasan ul WHERE ul.pesanan_id = ps.id LIMIT 1) AS ulasan_id
    FROM pesanan ps
    JOIN produk p ON p.id = ps.produk_id
    JOIN umkm u ON u.id = p.umkm_id
    WHERE ps.pembeli_id = :uid
    ORDER BY ps.tanggal_pesan DESC
");
$stmt->execute(['uid' => $user_id]);
$pesanan_list = $stmt->fetchAll();

function status_badge($status) {
    $map = [
        'Menunggu'   => 'bg-warning text-dark',
        'Diproses'   => 'bg-info text-dark',
        'Selesai'    => 'bg-success',
        'Dibatalkan' => 'bg-secondary',
    ];
    return $map[$status] ?? 'bg-secondary';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-bag-shopping text-success"></i> Pesanan Saya</h3>
    <a href="<?= base_url('katalog.php') ?>" class="btn btn-bumdes"><i class="fa-solid fa-store"></i> Belanja Lagi</a>
  </div>

  <?php if ($msg): ?>
    <script>
      Swal.fire({ icon: 'success', title: 'Berhasil', text: '<?= e($msg) ?>', confirmColor: '#1e5631' });
    </script>
    <div class="alert alert-success py-2 mb-4"><?= e($msg) ?></div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 mb-4"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Produk</th>
            <th>UMKM</th>
            <th>Metode &amp; Bukti</th>
            <th>Total</th>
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
                <div class="d-flex align-items-center">
                  <img src="<?= get_foto_produk($ps['produk_foto']) ?>" class="rounded-3 me-2 shadow-sm" style="width: 44px; height: 44px; object-fit: cover;">
                  <div>
                    <strong class="text-dark d-block"><?= e($ps['nama_produk']) ?></strong>
                    <small class="text-muted"><i class="fa-solid fa-boxes-stacked me-1"></i><?= (int)$ps['jumlah'] ?> pcs</small>
                  </div>
                </div>
              </td>
              <td class="fw-semibold text-secondary"><?= e($ps['nama_umkm']) ?></td>
              <td>
                <span class="badge badge-metode me-1"><?= e($ps['metode_pembayaran']) ?></span>
                <?php if ($ps['bukti_pembayaran']): ?>
                  <a href="<?= base_url($ps['bukti_pembayaran']) ?>" target="_blank" class="badge bg-success-subtle text-success text-decoration-none">
                    <i class="fa-solid fa-image me-1"></i>Bukti
                  </a>
                <?php elseif (in_array($ps['metode_pembayaran'], ['Transfer','QRIS']) && $ps['status'] !== 'Dibatalkan'): ?>
                  <button type="button" class="btn btn-xs btn-outline-success py-1 px-2 text-nowrap" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#uploadBuktiModal<?= $ps['id'] ?>">
                    <i class="fa-solid fa-upload me-1"></i> Upload Bukti
                  </button>
                <?php endif; ?>
              </td>
              <td class="fw-bold text-success fs-6"><?= format_rupiah($ps['total_harga']) ?></td>
              <td><span class="badge <?= status_badge($ps['status']) ?>"><?= e($ps['status']) ?></span></td>
              <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($ps['tanggal_pesan'])) ?></td>
              <td class="text-center">
                <a href="<?= base_url('cetak_nota.php?id=' . $ps['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1" title="Cetak Struk">
                  <i class="fa-solid fa-print"></i>
                </a>

                <?php if ($ps['status'] === 'Menunggu'): ?>
                  <a href="dashboard.php?batal=<?= (int)$ps['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan pesanan ini?')">Batalkan</a>
                <?php elseif ($ps['status'] === 'Selesai'): ?>
                  <?php if ($ps['ulasan_id']): ?>
                    <span class="badge bg-success-subtle text-success small"><i class="fa-solid fa-check"></i> Diulas</span>
                  <?php else: ?>
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#ulasanModal<?= $ps['id'] ?>">
                      <i class="fa-solid fa-star"></i> Ulas
                    </button>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>

            <!-- Modal Upload Bukti -->
            <?php if (in_array($ps['metode_pembayaran'], ['Transfer','QRIS'])): ?>
              <div class="modal fade" id="uploadBuktiModal<?= $ps['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action_upload_bukti" value="1">
                      <input type="hidden" name="pesanan_id" value="<?= $ps['id'] ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Upload Bukti Pembayaran (#<?= $ps['id'] ?>)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <p class="small text-muted">Silakan unggah foto atau tangkapan layar bukti transfer / QRIS (Maks. 2MB, JPG/PNG/WEBP).</p>
                        <div class="mb-3">
                          <label class="form-label">Pilih File Foto</label>
                          <input type="file" name="bukti_pembayaran" class="form-control" required accept="image/*">
                        </div>
                      </div>
                      <div class="modal-header bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm">Simpan Bukti</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <!-- Modal Beri Ulasan -->
            <?php if ($ps['status'] === 'Selesai' && !$ps['ulasan_id']): ?>
              <div class="modal fade" id="ulasanModal<?= $ps['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="POST">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action_submit_ulasan" value="1">
                      <input type="hidden" name="pesanan_id" value="<?= $ps['id'] ?>">
                      <input type="hidden" name="produk_id" value="<?= $ps['produk_id'] ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Berikan Rating &amp; Ulasan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <h6 class="fw-bold mb-2"><?= e($ps['nama_produk']) ?></h6>
                        <div class="mb-3">
                          <label class="form-label fw-semibold">Penilaian Bintang</label>
                          <select name="rating" class="form-select">
                            <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Memuaskan)</option>
                            <option value="4">⭐⭐⭐⭐ (4 - Bagus / Enak)</option>
                            <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                            <option value="2">⭐⭐ (2 - Kurang)</option>
                            <option value="1">⭐ (1 - Kecewa)</option>
                          </select>
                        </div>
                        <div class="mb-3">
                          <label class="form-label fw-semibold">Komentar / Ulasan Anda</label>
                          <textarea name="komentar" class="form-control" rows="3" required placeholder="Bagaimana pengalaman Anda dengan rasa, kemasan, atau rasa produk ini?"></textarea>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning text-dark font-bold btn-sm">Kirim Ulasan</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endif; ?>

          <?php endforeach; ?>
          <?php if (empty($pesanan_list)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Anda belum memiliki pesanan. <a href="<?= base_url('katalog.php') ?>">Mulai belanja sekarang</a>.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
