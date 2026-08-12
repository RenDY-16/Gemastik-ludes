<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$page_title = 'Log Aktivitas - Admin BUMDes';
$msg = '';

if (isset($_GET['action']) && $_GET['action'] === 'clear') {
    verify_csrf();
    $pdo->query("TRUNCATE TABLE log_aktivitas");
    log_aktivitas($pdo, "Membersihkan seluruh data log aktivitas");
    header('Location: log_aktivitas.php?msg=cleared');
    exit;
}

if (isset($_GET['msg']) && $_GET['msg'] === 'cleared') {
    $msg = 'Seluruh data log aktivitas berhasil dibersihkan.';
}

$stmt = $pdo->query("
    SELECT l.*, u.username, u.role, u.nama_lengkap
    FROM log_aktivitas l
    LEFT JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC
    LIMIT 200
");
$logs = $stmt->fetchAll();

$has_sidebar = true;
require_once __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main-content-panel p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Audit Log Aktivitas Sistem</h3>
        <p class="text-muted mb-0">Pencatatan riwayat aktivitas pengguna untuk akuntabilitas &amp; pengawasan BUMDes</p>
      </div>
      <div>
        <a href="log_aktivitas.php?action=clear&csrf_token=<?= $_SESSION['csrf_token'] ?? '' ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus seluruh riwayat log?')">
          <i class="fa-solid fa-trash-can"></i> Bersihkan Log
        </a>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-success py-2 mb-4"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Role</th>
              <th>Aktivitas</th>
              <th>IP Address</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $lg): ?>
              <tr>
                <td><strong>#<?= (int)$lg['id'] ?></strong></td>
                <td class="small"><?= date('d/m/Y H:i:s', strtotime($lg['created_at'])) ?></td>
                <td>
                  <?php if ($lg['nama_lengkap']): ?>
                    <strong><?= e($lg['nama_lengkap']) ?></strong> <small class="text-muted">(<?= e($lg['username']) ?>)</small>
                  <?php else: ?>
                    <span class="text-muted">Sistem / Pengunjung</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($lg['role']): ?>
                    <span class="badge bg-<?= $lg['role'] === 'admin' ? 'danger' : ($lg['role'] === 'penjual' ? 'warning text-dark' : 'info text-dark') ?>">
                      <?= e(ucfirst($lg['role'])) ?>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-secondary">-</span>
                  <?php endif; ?>
                </td>
                <td><?= e($lg['aktivitas']) ?></td>
                <td class="small text-muted"><code><?= e($lg['ip_address']) ?></code></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat aktivitas yang tercatat.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
