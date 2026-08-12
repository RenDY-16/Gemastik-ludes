<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('penjual');

$page_title = 'Profil UMKM - Penjual';

$stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = :uid");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$umkm = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_umkm = trim($_POST['nama_umkm'] ?? '');
    $pemilik   = trim($_POST['pemilik'] ?? '');
    $alamat    = trim($_POST['alamat'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama_umkm === '' || $pemilik === '') {
        $error = 'Nama UMKM dan nama pemilik wajib diisi.';
    } else {
        if ($umkm) {
            $upd = $pdo->prepare("UPDATE umkm SET nama_umkm=:n, pemilik=:p, alamat=:a, no_hp=:hp, deskripsi=:d WHERE id=:id");
            $upd->execute(['n'=>$nama_umkm,'p'=>$pemilik,'a'=>$alamat,'hp'=>$no_hp,'d'=>$deskripsi,'id'=>$umkm['id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO umkm (user_id, nama_umkm, pemilik, alamat, no_hp, deskripsi, status) VALUES (:uid,:n,:p,:a,:hp,:d,'aktif')");
            $ins->execute(['uid'=>$_SESSION['user_id'],'n'=>$nama_umkm,'p'=>$pemilik,'a'=>$alamat,'hp'=>$no_hp,'d'=>$deskripsi]);
        }
        header('Location: dashboard.php');
        exit;
    }
}

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-3">Profil UMKM</h3>

    <?php if (!$umkm && isset($_GET['setup'])): ?>
      <div class="alert alert-warning py-2"><i class="fa-solid fa-triangle-exclamation"></i> Lengkapi profil usaha Anda terlebih dahulu sebelum menambahkan produk.</div>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="card-body">
        <form method="POST">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Nama UMKM</label>
              <input type="text" name="nama_umkm" class="form-control" required value="<?= e($umkm['nama_umkm'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Nama Pemilik</label>
              <input type="text" name="pemilik" class="form-control" required value="<?= e($umkm['pemilik'] ?? $_SESSION['nama_lengkap']) ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat Usaha</label>
            <input type="text" name="alamat" class="form-control" placeholder="cth: Kawasan Kuliner Savana Lappara" value="<?= e($umkm['alamat'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($umkm['no_hp'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi Usaha</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($umkm['deskripsi'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-bumdes"><i class="fa-solid fa-floppy-disk"></i> Simpan Profil</button>
        </form>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
