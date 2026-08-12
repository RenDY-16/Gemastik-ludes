<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$produk = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $produk = $stmt->fetch();
    if (!$produk) { header('Location: produk.php'); exit; }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $umkm_id     = (int)($_POST['umkm_id'] ?? 0);
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $harga       = (float)($_POST['harga'] ?? 0);
    $stok_status = $_POST['stok_status'] ?? 'Ready';
    $stok_jumlah = (int)($_POST['stok_jumlah'] ?? 10);
    $deskripsi   = trim($_POST['deskripsi'] ?? '');

    if (!$umkm_id || !$kategori_id || $nama_produk === '' || $harga <= 0) {
        $error = 'UMKM, kategori, nama produk, dan harga wajib diisi.';
    } else {
        try {
            $foto_path = $produk['foto'] ?? null;
            $new_foto = upload_foto('foto', 'produk');
            if ($new_foto) {
                $foto_path = $new_foto;
            }

            if ($produk) {
                $stmt = $pdo->prepare("UPDATE produk SET umkm_id=:u, kategori_id=:k, nama_produk=:n, harga=:h, stok_status=:s, stok_jumlah=:sj, deskripsi=:d, foto=:f WHERE id=:id");
                $stmt->execute(['u'=>$umkm_id,'k'=>$kategori_id,'n'=>$nama_produk,'h'=>$harga,'s'=>$stok_status,'sj'=>$stok_jumlah,'d'=>$deskripsi,'f'=>$foto_path,'id'=>$id]);
                log_aktivitas($pdo, "Admin mengedit produk #$id ($nama_produk)");
            } else {
                $stmt = $pdo->prepare("INSERT INTO produk (umkm_id, kategori_id, nama_produk, harga, stok_status, stok_jumlah, deskripsi, foto) VALUES (:u,:k,:n,:h,:s,:sj,:d,:f)");
                $stmt->execute(['u'=>$umkm_id,'k'=>$kategori_id,'n'=>$nama_produk,'h'=>$harga,'s'=>$stok_status,'sj'=>$stok_jumlah,'d'=>$deskripsi,'f'=>$foto_path]);
                $new_id = $pdo->lastInsertId();
                log_aktivitas($pdo, "Admin menambah produk baru #$new_id ($nama_produk)");
            }
            header('Location: produk.php?msg=simpan');
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$umkm_list     = $pdo->query("SELECT * FROM umkm WHERE status='aktif' ORDER BY nama_umkm")->fetchAll();
$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$page_title = ($produk ? 'Edit' : 'Tambah') . ' Produk - Admin';
$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-3"><?= $produk ? 'Edit Produk' : 'Tambah Produk Baru' ?></h3>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="card-body p-4">
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">UMKM Produsen <span class="text-danger">*</span></label>
              <select name="umkm_id" class="form-select" required>
                <option value="">-- Pilih UMKM --</option>
                <?php foreach ($umkm_list as $u): ?>
                  <option value="<?= (int)$u['id'] ?>" <?= (($produk['umkm_id'] ?? 0) == $u['id']) ? 'selected' : '' ?>><?= e($u['nama_umkm']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
              <select name="kategori_id" class="form-select" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori_list as $k): ?>
                  <option value="<?= (int)$k['id'] ?>" <?= (($produk['kategori_id'] ?? 0) == $k['id']) ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" name="nama_produk" class="form-control" required value="<?= e($produk['nama_produk'] ?? '') ?>">
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
              <input type="number" step="0.01" name="harga" class="form-control" required value="<?= e($produk['harga'] ?? '') ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Status Stok</label>
              <select name="stok_status" class="form-select">
                <?php foreach (['Ready','Pre-Order','Habis'] as $s): ?>
                  <option value="<?= $s ?>" <?= (($produk['stok_status'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Jumlah Stok (Pcs)</label>
              <input type="number" name="stok_jumlah" class="form-control" value="<?= (int)($produk['stok_jumlah'] ?? 10) ?>" min="0">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Foto Produk</label>
            <?php if (!empty($produk['foto'])): ?>
              <div class="mb-2">
                <img src="<?= get_foto_produk($produk['foto']) ?>" class="rounded border" style="width: 100px; height: 100px; object-fit: cover;">
              </div>
            <?php endif; ?>
            <input type="file" name="foto" class="form-control" accept="image/*">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($produk['deskripsi'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-bumdes me-1"><i class="fa-solid fa-floppy-disk"></i> Simpan Produk</button>
          <a href="produk.php" class="btn btn-outline-secondary">Batal</a>
        </form>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
