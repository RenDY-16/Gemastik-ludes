<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();
if (!$umkm) { header('Location: profil.php?setup=1'); exit; }

$id = (int)($_GET['id'] ?? 0);
$produk = null;
if ($id) {
    $s = $pdo->prepare("SELECT * FROM produk WHERE id = :id AND umkm_id = :uid");
    $s->execute(['id' => $id, 'uid' => $umkm['id']]);
    $produk = $s->fetch();
    if (!$produk) { header('Location: produk.php'); exit; }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $harga       = (float)($_POST['harga'] ?? 0);
    $stok_status = $_POST['stok_status'] ?? 'Ready';
    $stok_jumlah = (int)($_POST['stok_jumlah'] ?? 10);
    $deskripsi   = trim($_POST['deskripsi'] ?? '');

    if (!$kategori_id || $nama_produk === '' || $harga <= 0) {
        $error = 'Kategori, nama produk, dan harga wajib diisi dengan benar.';
    } else {
        try {
            $foto_path = $produk['foto'] ?? null;
            $new_foto = upload_foto('foto', 'produk');
            if ($new_foto) {
                $foto_path = $new_foto;
            }

            if ($produk) {
                $upd = $pdo->prepare("UPDATE produk SET kategori_id=:k, nama_produk=:n, harga=:h, stok_status=:s, stok_jumlah=:sj, deskripsi=:d, foto=:f WHERE id=:id AND umkm_id=:uid");
                $upd->execute(['k'=>$kategori_id,'n'=>$nama_produk,'h'=>$harga,'s'=>$stok_status,'sj'=>$stok_jumlah,'d'=>$deskripsi,'f'=>$foto_path,'id'=>$id,'uid'=>$umkm['id']]);
                log_aktivitas($pdo, "Mengedit produk #$id ($nama_produk)");
            } else {
                $ins = $pdo->prepare("INSERT INTO produk (umkm_id, kategori_id, nama_produk, harga, stok_status, stok_jumlah, deskripsi, foto) VALUES (:uid,:k,:n,:h,:s,:sj,:d,:f)");
                $ins->execute(['uid'=>$umkm['id'],'k'=>$kategori_id,'n'=>$nama_produk,'h'=>$harga,'s'=>$stok_status,'sj'=>$stok_jumlah,'d'=>$deskripsi,'f'=>$foto_path]);
                $new_id = $pdo->lastInsertId();
                log_aktivitas($pdo, "Menambah produk baru #$new_id ($nama_produk)");
            }
            header('Location: produk.php?msg=simpan');
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$page_title = ($produk ? 'Edit' : 'Tambah') . ' Produk - Penjual';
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
          <div class="mb-3">
            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
            <select name="kategori_id" class="form-select" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($kategori_list as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= (($produk['kategori_id'] ?? 0) == $k['id']) ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
            <input type="text" name="nama_produk" class="form-control" required value="<?= e($produk['nama_produk'] ?? '') ?>" placeholder="Contoh: Jalangkote Isi Sayur">
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
              <input type="number" step="0.01" name="harga" class="form-control" required value="<?= e($produk['harga'] ?? '') ?>" placeholder="5000">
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
            <small class="text-muted">Format: JPG, PNG, WEBP. Maks 2MB.</small>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Deskripsi Produk</label>
            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan keunggulan dan rasa produk..."><?= e($produk['deskripsi'] ?? '') ?></textarea>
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
