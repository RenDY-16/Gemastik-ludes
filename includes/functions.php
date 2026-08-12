<?php
/**
 * Helper & Utility Functions
 * BUMDes Berkah - Desa Moncongloe Lappara
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate CSRF Token Field
 */
function csrf_field() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            die('CSRF token validation failed. Silakan refresh halaman dan coba lagi.');
        }
    }
}

/**
 * Log Activity
 */
function log_aktivitas($pdo, $aktivitas, $user_id = null) {
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    try {
        $stmt = $pdo->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) VALUES (:uid, :act, :ip)");
        $stmt->execute([
            'uid' => $user_id,
            'act' => $aktivitas,
            'ip'  => $ip
        ]);
    } catch (Exception $e) {
        // Silently fail if log error
    }
}

/**
 * Secure File Upload Helper
 */
function upload_foto($file_input, $target_subfolder = 'produk') {
    if (!isset($_FILES[$file_input]) || $_FILES[$file_input]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Tidak ada file yang diunggah
    }

    $file = $_FILES[$file_input];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Gagal mengunggah file. Kode error: ' . $file['error']);
    }

    // Maksimum 2 MB
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('Ukuran file terlalu besar. Maksimum 2 MB.');
    }

    // Validasi ekstensi & mime type
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_types, true)) {
        throw new Exception('Format file tidak didukung. Harap unggah gambar JPG, PNG, atau WEBP.');
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $ext = strtolower($ext);
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new Exception('Ekstensi file tidak valid.');
    }

    // Buat direktori jika belum ada
    $upload_dir = __DIR__ . '/../assets/uploads/' . $target_subfolder . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $new_filename = $target_subfolder . '_' . uniqid() . '_' . time() . '.' . $ext;
    $target_file = $upload_dir . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        throw new Exception('Gagal menyimpan file yang diunggah.');
    }

    return 'assets/uploads/' . $target_subfolder . '/' . $new_filename;
}

/**
 * Get Product Image URL or Placeholder
 */
function get_foto_produk($foto_path) {
    if (!empty($foto_path) && file_exists(__DIR__ . '/../' . $foto_path)) {
        return base_url($foto_path);
    }
    return base_url('assets/images/placeholder-product.png');
}

/**
 * Get UMKM Image URL or Placeholder
 */
function get_foto_umkm($foto_path) {
    if (!empty($foto_path) && file_exists(__DIR__ . '/../' . $foto_path)) {
        return base_url($foto_path);
    }
    return base_url('assets/images/placeholder-umkm.png');
}

/**
 * Get Seller UMKM ID
 */
function get_seller_umkm_id($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT id FROM umkm WHERE user_id = :uid LIMIT 1");
    $stmt->execute(['uid' => $user_id]);
    $res = $stmt->fetch();
    return $res ? (int)$res['id'] : null;
}

/**
 * Badge Stok Helper
 */
if (!function_exists('badge_stok')) {
    function badge_stok($status, $jumlah = 1) {
        if ($jumlah <= 0 || $status === 'Habis') {
            return '<span class="badge badge-stok-habis"><i class="fa-solid fa-circle-xmark me-1"></i> Habis</span>';
        }
        $map = [
            'Ready' => 'badge-stok-ready',
            'Pre-Order' => 'badge-stok-preorder'
        ];
        $class = $map[$status] ?? 'bg-secondary';
        $icon = $status === 'Ready' ? 'fa-check-circle' : 'fa-clock';
        return '<span class="badge ' . $class . '"><i class="fa-solid ' . $icon . ' me-1"></i>' . e($status) . '</span>';
    }
}
