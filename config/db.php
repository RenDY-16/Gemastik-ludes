<?php
/**
 * Konfigurasi Koneksi Database
 * BUMDes Berkah - Desa Moncongloe Lappara
 *
 * Sesuaikan DB_HOST, DB_USER, DB_PASS jika environment server berbeda
 * (contoh ini menggunakan konfigurasi default XAMPP/Laragon)
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_bumdes_berkah');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
