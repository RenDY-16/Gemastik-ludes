<?php
/**
 * Helper Autentikasi & Kontrol Akses Role
 * Role yang didukung: admin, penjual, pembeli
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) return null;
    return [
        'id'           => $_SESSION['user_id'],
        'username'     => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'role'         => $_SESSION['role'],
    ];
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function require_role($roles) {
    require_login();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles, true)) {
        header('Location: ' . base_url('login.php?error=akses_ditolak'));
        exit;
    }
}

/**
 * Mengembalikan path relatif menuju root project, agar link tetap
 * valid baik diakses dari root maupun dari sub folder (admin/penjual/pembeli).
 */
function base_url($path = '') {
    // Deteksi kedalaman folder saat ini relatif terhadap root project
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $depth  = substr_count(dirname($script), '/') ;
    // Ambil root folder project (nama folder bumdes_berkah pada document root)
    $parts = explode('/', trim($script, '/'));
    // Cari index folder admin/penjual/pembeli untuk tahu apakah kita di sub folder
    $subfolders = ['admin', 'penjual', 'pembeli'];
    $inSub = count($parts) >= 2 && in_array($parts[count($parts) - 2], $subfolders, true);
    return ($inSub ? '../' : '') . $path;
}

function redirect_by_role($role) {
    switch ($role) {
        case 'admin':
            header('Location: ' . base_url('admin/dashboard.php'));
            break;
        case 'penjual':
            header('Location: ' . base_url('penjual/dashboard.php'));
            break;
        default:
            header('Location: ' . base_url('pembeli/dashboard.php'));
            break;
    }
    exit;
}

function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
