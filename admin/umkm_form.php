<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$umkm = null;
$user_akun = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM umkm WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $umkm = $stmt->fetch();
    if (!$umkm) { header('Location: umkm.php'); exit; }

    $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id = :uid");
    $stmt2->execute(['uid' => $umkm['user_id']]);
    $user_akun = $stmt2->fetch();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama_umkm = trim($_POST['nama_umkm'] ?? '');
    $pemilik   = trim($_POST['pemilik'] ?? '');
    $alamat    = trim($_POST['alamat'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $status    = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

    if ($nama_umkm === '' || $pemilik === '') {
        $error = 'Nama UMKM dan nama pemilik wajib diisi.';
    } else {
        try {
            $foto_path = $umkm['foto'] ?? null;
            $new_foto = upload_foto('foto', 'umkm');
            if ($new_foto) {
                $foto_path = $new_foto;
            }

            if ($umkm) {
                // UPDATE
                $stmt = $pdo->prepare("UPDATE umkm SET nama_umkm=:nu, pemilik=:pm, alamat=:al, no_hp=:hp, deskripsi=:ds, status=:st, foto=:f WHERE id=:id");
                $stmt->execute([
                    'nu' => $nama_umkm, 'pm' => $pemilik, 'al' => $alamat,
                    'hp' => $no_hp, 'ds' => $deskripsi, 'st' => $status, 'f' => $foto_path, 'id' => $id,
                ]);
                log_aktivitas($pdo, "Admin mengedit UMKM #$id ($nama_umkm)");
                header('Location: umkm.php?msg=update');
                exit;
            } else {
                // INSERT baru: butuh buat akun penjual baru
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($username === '' || $password === '') {
                    $error = 'Username dan password akun penjual wajib diisi untuk UMKM baru.';
                } else {
                    $cek = $pdo->prepare("SELECT id FROM users WHERE username = :u");
                    $cek->execute(['u' => $username]);
                    if ($cek->fetch()) {
                        $error = 'Username sudah digunakan.';
                    } else {
                        $pdo->beginTransaction();
                        try {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmtU = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, no_hp, role) VALUES (:u,:p,:n,:hp,'penjual')");
                            $stmtU->execute(['u' => $username, 'p' => $hash, 'n' => $pemilik, 'hp' => $no_hp ?: null]);
                            $user_id = $pdo->lastInsertId();

                            $stmtM = $pdo->prepare("INSERT INTO umkm (user_id, nama_umkm, pemilik, alamat, no_hp, deskripsi, status, foto) VALUES (:uid,:nu,:pm,:al,:hp,:ds,:st,:f)");
                            $stmtM->execute([
                                'uid' => $user_id, 'nu' => $nama_umkm, 'pm' => $pemilik,
                                'al' => $alamat, 'hp' => $no_hp, 'ds' => $deskripsi, 'st' => $status, 'f' => $foto_path,
                            ]);
                            $pdo->commit();
                            log_aktivitas($pdo, "Admin membuat UMKM baru ($nama_umkm) dan akun penjual ($username)");
                            header('Location: umkm.php?msg=tambah');
                            exit;
                        } catch (Exception $ex) {
                            $pdo->rollBack();
                            $error = 'Gagal menyimpan data: ' . $ex->getMessage();
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$page_title = ($umkm ? 'Edit' : 'Tambah') . ' UMKM - Admin';
$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <h3 class="fw-bold mb-3"><?= $umkm ? 'Edit UMKM' : 'Tambah UMKM Baru' ?></h3>

    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="card-body p-4">
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Nama UMKM <span class="text-danger">*</span></label>
              <input type="text" name="nama_umkm" class="form-control" required value="<?= e($umkm['nama_umkm'] ?? $_POST['nama_umkm'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Nama Pemilik <span class="text-danger">*</span></label>
              <input type="text" name="pemilik" class="form-control" required value="<?= e($umkm['pemilik'] ?? $_POST['pemilik'] ?? '') ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Alamat Lapak / Usaha</label>
            <input type="text" name="alamat" class="form-control" value="<?= e($umkm['alamat'] ?? $_POST['alamat'] ?? '') ?>">
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">No. HP / WA</label>
              <input type="text" name="no_hp" class="form-control" value="<?= e($umkm['no_hp'] ?? $_POST['no_hp'] ?? '') ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Status Mitra</label>
              <select name="status" class="form-select">
                <option value="aktif" <?= (($umkm['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= (($umkm['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Foto Profil UMKM</label>
              <?php if (!empty($umkm['foto'])): ?>
                <div class="mb-2">
                  <img src="<?= get_foto_umkm($umkm['foto']) ?>" class="rounded border" style="width: 80px; height: 80px; object-fit: cover;">
                </div>
              <?php endif; ?>
              <input type="file" name="foto" class="form-control" accept="image/*">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Deskripsi UMKM</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($umkm['deskripsi'] ?? $_POST['deskripsi'] ?? '') ?></textarea>
          </div>

          <?php if (!$umkm): ?>
            <hr>
            <p class="small fw-semibold text-muted mb-2">Akun Login untuk Mitra UMKM (role: penjual)</p>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required>
              </div>
            </div>
          <?php else: ?>
            <hr>
            <p class="small text-muted">Akun login mitra: <code><?= e($user_akun['username'] ?? '-') ?></code> (role: penjual)</p>
          <?php endif; ?>

          <button type="submit" class="btn btn-bumdes me-1"><i class="fa-solid fa-floppy-disk"></i> Simpan Data UMKM</button>
          <a href="umkm.php" class="btn btn-outline-secondary">Batal</a>
        </form>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
